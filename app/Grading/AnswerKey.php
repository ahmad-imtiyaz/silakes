<?php

namespace App\Grading;

use App\Enums\ExchangeType;
use App\Enums\ImportRowStatus;
use App\Enums\MedicalRecordStatus;
use App\Enums\PayerType;
use App\Enums\ReportStatus;
use App\Enums\ReportType;
use App\Enums\SimRole;
use App\Models\SimDataset;
use App\Models\Simulation\SimAdmission;
use App\Models\Simulation\SimBed;
use App\Models\Simulation\SimBedOccupancy;
use App\Models\Simulation\SimExchangeLog;
use App\Models\Simulation\SimImport;
use App\Models\Simulation\SimImportRow;
use App\Models\Simulation\SimMedicalRecord;
use App\Models\Simulation\SimPatient;
use App\Models\Simulation\SimRecordCode;
use App\Models\Simulation\SimReport;
use App\Models\Simulation\SimVisit;
use App\Models\SimWorkspace;
use App\Simulation\CurrentWorkspace;
use App\Simulation\Imports\ImportDateTime;
use App\Simulation\Imports\PracticeFiles;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Kunci jawaban untuk dosen: "hasil yang diharapkan" dan jebakan dari paket data, disandingkan
 * dengan data yang benar-benar dihasilkan kelompok di ruang simulasinya.
 *
 * Ini alat bantu memeriksa, bukan penilaian otomatis: nilai tetap ditentukan dosen lewat rubrik.
 * Kunci yang belum dikenali sistem tetap ditampilkan apa adanya agar bisa diperiksa manual.
 */
final class AnswerKey
{
    public const STATUSES = [
        'match' => ['label' => 'Sesuai', 'tone' => 'success'],
        'mismatch' => ['label' => 'Belum sesuai', 'tone' => 'danger'],
        'pending' => ['label' => 'Belum dikerjakan', 'tone' => 'gray'],
        'info' => ['label' => 'Catatan', 'tone' => 'info'],
        'manual' => ['label' => 'Periksa manual', 'tone' => 'warning'],
    ];

    /** @var ?list<array{unit: string, title: string, expected: string, actual: string, status: string}> */
    private ?array $checks = null;

    private ?SimDataset $dataset;

    public function __construct(private SimWorkspace $workspace)
    {
        $this->dataset = $workspace->session->scenario->dataset;
    }

    public function available(): bool
    {
        return $this->workspace->seeded_at !== null
            && $this->dataset !== null
            && (! empty($this->dataset->traps) || ! empty($this->dataset->expected_results));
    }

    /**
     * @return list<array{unit: string, title: string, expected: string, actual: string, status: string}>
     */
    public function checks(): array
    {
        if (! $this->available()) {
            return [];
        }

        return $this->checks ??= app(CurrentWorkspace::class)->run($this->workspace, fn () => $this->build(), supervisor: true);
    }

    /**
     * Jumlah baris per status, mis. ['match' => 5, 'mismatch' => 1, ...].
     *
     * @return array<string, int>
     */
    public function tally(): array
    {
        $counts = array_fill_keys(array_keys(self::STATUSES), 0);
        foreach ($this->checks() as $check) {
            $counts[$check['status']]++;
        }

        return $counts;
    }

    /**
     * Contoh hitungan dari paket data (tidak dibandingkan, hanya acuan dosen).
     *
     * @return list<array{label: string, value: string}>
     */
    public function references(): array
    {
        $expected = $this->dataset->expected_results ?? [];
        $rows = [];

        foreach (['example_outpatient_bill' => 'Contoh tagihan rawat jalan', 'example_inpatient_bill' => 'Contoh tagihan rawat inap'] as $key => $label) {
            if (isset($expected['U-05B'][$key]['total'])) {
                $bill = $expected['U-05B'][$key];
                $rows[] = ['label' => $label, 'value' => implode(' + ', (array) ($bill['services'] ?? [])).' = '.rupiah($bill['total'])];
            }
        }

        return $rows;
    }

    /**
     * @return list<array{unit: string, title: string, expected: string, actual: string, status: string}>
     */
    private function build(): array
    {
        $traps = collect($this->dataset->traps ?? [])->keyBy('key');
        $expected = $this->dataset->expected_results ?? [];
        $practiceVisits = $this->practiceVisitIds();
        $rows = [];

        // U-01 ─ pasien lama, jebakan duplikasi, penjamin, tempat tidur
        if ($rm = $expected['U-01']['existing_patient_rm'] ?? null) {
            $count = SimVisit::query()->whereIn('id', $practiceVisits)->whereHas('patient', fn ($q) => $q->where('rm_number', $rm))->count();
            $rows[] = $this->row('U-01', 'Pasien lama didaftarkan dengan No. RM lama', "Kunjungan baru memakai {$rm}",
                $count > 0 ? "{$count} kunjungan baru dengan No. RM {$rm}" : 'Belum ada kunjungan baru untuk pasien ini',
                $count > 0 ? 'match' : 'pending');
        }

        if ($trap = $traps->pull('duplicate_patient')) {
            $rows[] = $this->duplicateCheck($trap);
        }

        if ($trap = $traps->pull('inactive_jkn')) {
            $rows[] = $this->inactiveJknCheck($trap, $practiceVisits);
        }

        if (isset($expected['U-01']['patient_count_before_practice'])) {
            $before = (int) $expected['U-01']['patient_count_before_practice'];
            $new = SimPatient::query()->count() - $before;
            $rows[] = $this->row('U-01', 'Pasien baru selama praktik', "Data awal {$before} pasien",
                $new > 0 ? "{$new} pasien baru didaftarkan" : 'Tidak ada pasien baru', 'info');
        }

        if (isset($expected['U-01']['bed_count'])) {
            $double = DB::query()->fromSub(
                SimBedOccupancy::query()->whereNull('to_at')->select('sim_bed_id')->groupBy('sim_bed_id')->havingRaw('count(*) > 1'),
                'double_beds',
            )->count();
            $beds = SimBed::query()->count();
            $rows[] = $this->row('U-01', 'Satu tempat tidur hanya untuk satu pasien aktif', "{$expected['U-01']['bed_count']} tempat tidur, tidak ada yang dipakai dua episode aktif",
                $double === 0 ? "{$beds} tempat tidur, tidak ada yang ganda" : "{$double} tempat tidur dipakai dua pasien sekaligus",
                $double === 0 ? 'match' : 'mismatch');
        }

        // U-02 ─ kelengkapan, adendum, pengodean
        $incompleteRm = $expected['U-02']['incomplete_record_rm'] ?? null;
        if ($trap = $traps->pull('incomplete_record')) {
            $rows[] = $this->incompleteRecordCheck((string) $trap['rm_number']);
        } elseif ($incompleteRm) {
            $rows[] = $this->incompleteRecordCheck((string) $incompleteRm);
        }

        if ($rm = $expected['U-02']['final_record_rm'] ?? null) {
            $record = $this->recordOf($rm);
            $addenda = $record === null ? 0 : $record->addenda()->count();
            $rows[] = $this->row('U-02', "Koreksi RME final {$rm}", 'Data final tidak diubah langsung; koreksi lewat adendum',
                $record !== null && $addenda > 0 ? "{$addenda} adendum dibuat (status {$record->status->label()})" : 'Belum ada adendum',
                $addenda > 0 ? 'match' : 'pending');
        }

        foreach ((array) ($expected['U-02']['practice_codes'] ?? []) as $rm => $code) {
            $rows[] = $this->codeCheck((string) $rm, (string) $code);
        }

        // U-03 ─ impor berkas latihan: pemeriksaan awal, koreksi, finalisasi, laporan dari data impor
        if (PracticeFiles::available($this->workspace)) {
            foreach ((array) ($expected['U-03']['practice_imports'] ?? []) as $file => $counts) {
                if (PracticeFiles::exists((string) $file) && is_array($counts)) {
                    array_push($rows, ...$this->practiceImportChecks((string) $file, $counts));
                }
            }
        }

        // U-05B ─ tagihan riwayat
        foreach ((array) ($expected['U-05B']['history_bills'] ?? []) as $rm => $total) {
            $rows[] = $this->billCheck((string) $rm, (float) $total);
        }

        // Jebakan lain yang belum dikenali sistem: tampilkan pesannya untuk diperiksa manual.
        foreach ($traps as $trap) {
            $rows[] = $this->row((string) ($trap['unit'] ?? '–'), 'Jebakan: '.($trap['key'] ?? 'lainnya'), (string) ($trap['message'] ?? '–'), 'Periksa di data kelompok', 'manual');
        }

        return $rows;
    }

    /**
     * @param  array<string, mixed>  $trap
     * @return array{unit: string, title: string, expected: string, actual: string, status: string}
     */
    private function duplicateCheck(array $trap): array
    {
        $rm = (string) $trap['rm_number'];
        $original = SimPatient::query()->where('rm_number', $rm)->first();

        $duplicates = $original === null ? collect() : SimPatient::query()
            ->where('rm_number', '!=', $rm)
            ->where(fn ($q) => $q->where(fn ($w) => $w->where('name', $original->name)->whereDate('birth_date', $original->birth_date))
                ->when($original->nik, fn ($w) => $w->orWhere('nik', $original->nik)))
            ->pluck('rm_number');

        return $this->row('U-01', 'Jebakan: pasien ganda', "Tidak membuat No. RM baru untuk {$original?->name} ({$rm})",
            $duplicates->isEmpty() ? 'Tidak ada No. RM ganda' : 'No. RM ganda dibuat: '.$duplicates->implode(', '),
            $duplicates->isEmpty() ? 'match' : 'mismatch');
    }

    /**
     * @param  array<string, mixed>  $trap
     * @param  Collection<int, int>  $practiceVisits
     * @return array{unit: string, title: string, expected: string, actual: string, status: string}
     */
    private function inactiveJknCheck(array $trap, Collection $practiceVisits): array
    {
        $rm = (string) $trap['rm_number'];
        $visits = SimVisit::query()->with('payer')->whereIn('id', $practiceVisits)
            ->whereHas('patient', fn ($q) => $q->where('rm_number', $rm))->get();
        $jkn = $visits->filter(fn (SimVisit $v) => $v->payer?->type === PayerType::JknMock)->count();

        // Keterangan tambahan (Langkah 14): apakah kepesertaan sempat dicek di Pendaftaran.
        $check = SimExchangeLog::query()
            ->where('type', ExchangeType::Eligibility->value)
            ->whereHas('patient', fn ($q) => $q->where('rm_number', $rm))
            ->latest('id')
            ->first();
        $checkNote = $check === null ? 'kepesertaan belum dicek di Pendaftaran' : 'kepesertaan dicek: '.mb_lcfirst($check->summary);

        return $this->row('U-01', 'Jebakan: kepesertaan JKN tidak aktif', "Kunjungan {$rm} tidak memakai penjamin JKN (tiruan)",
            match (true) {
                $visits->isEmpty() => 'Belum ada kunjungan baru untuk pasien ini',
                $jkn > 0 => "{$jkn} kunjungan tetap memakai JKN (tiruan)",
                default => 'Memakai '.$visits->map(fn (SimVisit $v) => $v->payer?->name)->unique()->implode(', '),
            }.' · '.$checkNote,
            match (true) {
                $visits->isEmpty() => 'pending',
                $jkn > 0 => 'mismatch',
                default => 'match',
            });
    }

    /**
     * @return array{unit: string, title: string, expected: string, actual: string, status: string}
     */
    private function incompleteRecordCheck(string $rm): array
    {
        $record = $this->recordOf($rm);
        $returned = $record?->completenessChecks()->where('is_complete', false)->exists() ?? false;
        $passed = $record !== null && $record->status !== MedicalRecordStatus::Draft;

        return $this->row('U-02', 'Jebakan: RME belum disahkan', "RME {$rm} dikembalikan ke ".SimRole::CareProvider->label().' sebelum difinalisasi',
            match (true) {
                $returned => 'Dikembalikan untuk dilengkapi'.($passed ? ', lalu '.mb_strtolower($record->status->label()) : ''),
                $passed => 'Lolos ke status '.$record->status->label().' tanpa dikembalikan',
                default => 'Belum dicek kelengkapannya',
            },
            match (true) {
                $returned => 'match',
                $passed => 'mismatch',
                default => 'pending',
            });
    }

    /**
     * @return array{unit: string, title: string, expected: string, actual: string, status: string}
     */
    private function codeCheck(string $rm, string $code): array
    {
        $record = $this->recordOf($rm);
        $codes = $record === null ? collect() : SimRecordCode::query()->with('referenceCode')
            ->where('sim_medical_record_id', $record->id)->where('kind', 'diagnosis')
            ->orderByDesc('is_primary')->get()
            ->map(fn (SimRecordCode $c) => $c->referenceCode?->code)->filter()->values();

        return $this->row('U-02', "Kode diagnosis latihan {$rm}", $code,
            $codes->isEmpty() ? 'Belum dikode' : $codes->implode(', '),
            match (true) {
                $codes->isEmpty() => 'pending',
                $codes->first() === $code => 'match',
                default => 'mismatch',
            });
    }

    /**
     * @return array{unit: string, title: string, expected: string, actual: string, status: string}
     */
    private function billCheck(string $rm, float $total): array
    {
        $record = $this->recordOf($rm);
        $bill = $record?->visit->bill;

        return $this->row('U-05B', "Tagihan kunjungan riwayat {$rm}", rupiah($total),
            $bill === null ? 'Belum ada tagihan' : rupiah((float) $bill->total_amount).' ('.$bill->status->label().')',
            match (true) {
                $bill === null => 'pending',
                abs((float) $bill->total_amount - $total) < 0.5 => 'match',
                default => 'mismatch',
            });
    }

    /** RME kunjungan riwayat (bawaan paket) milik pasien: kunjungan tertua yang punya RME. */
    private function recordOf(string $rm): ?SimMedicalRecord
    {
        return SimMedicalRecord::query()->with('visit.bill')
            ->whereHas('visit.patient', fn ($q) => $q->where('rm_number', $rm))
            ->orderBy('id')->first();
    }

    /**
     * Kunjungan yang dibuat kelompok selama percobaan ini (bukan riwayat bawaan paket),
     * dikenali dari jejak aktivitas pendaftaran dan admisi.
     *
     * @return Collection<int, int>
     */
    private function practiceVisitIds(): Collection
    {
        $attempt = (new WorkSummary($this->workspace))->currentAttempt();

        $visits = (clone $attempt)->where('event', 'visit_registered')->where('subject_type', (new SimVisit)->getMorphClass())->pluck('subject_id');
        $admissions = (clone $attempt)->where('event', 'patient_admitted')->where('subject_type', (new SimAdmission)->getMorphClass())->pluck('subject_id');

        return $visits->merge(SimAdmission::query()->whereIn('id', $admissions)->pluck('sim_visit_id'))
            ->map(fn ($id) => (int) $id)->unique()->values();
    }

    /**
     * Kunci jawaban satu berkas latihan impor (U-03). Impor kelompok dikenali dari jumlah baris dan
     * No. kunjungan baris pertama; bila ada beberapa, impor final terbaru yang dipakai.
     *
     * @param  array<mixed>  $counts
     * @return list<array{unit: string, title: string, expected: string, actual: string, status: string}>
     */
    private function practiceImportChecks(string $file, array $counts): array
    {
        [$start] = PracticeFiles::period($this->workspace);
        $title = PracticeFiles::titles()[$file];
        $key = PracticeFiles::answerKey($file, $start);
        $total = (int) ($counts['rows'] ?? 0);
        $usable = (int) ($counts['usable'] ?? 0);
        $keyRows = array_map(fn (array $k) => $k['row'], $key);
        $firstVisit = mb_strtoupper(PracticeFiles::rows($file, $start)[0]['no_kunjungan'] ?? '');

        $candidates = SimImport::query()->latest('id')->get()->filter(function (SimImport $import) use ($total, $firstVisit) {
            $first = $import->rows()->orderBy('row_number')->first(['original_data']);

            return $first !== null
                && mb_strtoupper(trim($first->original_data['no_kunjungan'] ?? '')) === $firstVisit
                && $import->rows()->count() === $total;
        });
        $import = $candidates->first(fn (SimImport $i) => $i->isFinal()) ?? $candidates->first();

        $expectedCheck = "{$total} baris: ".($counts['accepted'] ?? 0).' diterima, '.($counts['rejected'] ?? 0).' gagal (baris '.implode(', ', $keyRows).')';

        if ($import === null) {
            return [$this->row('U-03', "Impor berkas {$title}", $expectedCheck, 'Berkas latihan ini belum diimpor', 'pending')];
        }

        $rows = $import->rows()->orderBy('row_number')->get(['id', 'row_number', 'data', 'initial_errors', 'status'])->keyBy('row_number');
        $failed = $rows->filter(fn (SimImportRow $r) => ! empty($r->initial_errors))->keys()->map(fn ($n) => (int) $n)->sort()->values()->all();
        $checks = [];

        // 1. Pemeriksaan awal: baris salah ditemukan pada nomor baris yang benar (bisa ditelusuri).
        $sameRows = $failed === $keyRows;
        $checks[] = $this->row('U-03', "Pemeriksaan awal {$title}", $expectedCheck,
            "{$import->import_number}: {$rows->count()} baris, ".($rows->count() - count($failed)).' diterima, '.count($failed).' gagal'.($failed !== [] ? ' (baris '.implode(', ', $failed).')' : ''),
            $sameRows ? 'match' : 'mismatch');

        // 2. Koreksi & buang sesuai kunci jawaban.
        $expectedFix = [];
        $issues = [];
        $wrong = false;
        foreach ($key as $k) {
            $expectedFix[] = $k['action'] === 'exclude'
                ? "baris {$k['row']}: dibuang (data dobel)"
                : "baris {$k['row']} {$k['column']}: {$k['wrong']} → {$k['fix']}";

            /** @var SimImportRow|null $row */
            $row = $rows->get($k['row']);
            if ($row === null || $row->status === ImportRowStatus::Rejected) {
                $issues[] = "baris {$k['row']}: belum dikoreksi";
            } elseif ($k['action'] === 'exclude' && $row->status !== ImportRowStatus::Excluded) {
                $issues[] = "baris {$k['row']}: belum dibuang";
                $wrong = true;
            } elseif ($k['action'] === 'correct' && $row->status === ImportRowStatus::Excluded) {
                $issues[] = "baris {$k['row']}: dibuang, seharusnya dikoreksi";
                $wrong = true;
            } elseif ($k['action'] === 'correct' && ! $this->sameImportValue($k['column'], (string) ($row->data[$k['column']] ?? ''), $k['fix'])) {
                $issues[] = "baris {$k['row']} {$k['column']}: dikoreksi menjadi ".(string) ($row->data[$k['column']] ?? '');
                $wrong = true;
            }
        }
        $checks[] = $this->row('U-03', "Koreksi {$title}", implode('; ', $expectedFix),
            $issues === [] ? 'Semua baris dikoreksi/dibuang sesuai kunci jawaban' : implode('; ', $issues),
            $issues === [] ? 'match' : ($wrong ? 'mismatch' : 'pending'));

        // 3. Finalisasi oleh Analis.
        $used = $rows->filter(fn (SimImportRow $r) => $r->status->isUsable())->count();
        $checks[] = $this->row('U-03', "Finalisasi {$import->import_number}", "Final, {$usable} baris dipakai",
            $import->isFinal() ? "Final, {$used} baris dipakai" : "Belum final ({$used} baris dipakai)",
            ! $import->isFinal() ? 'pending' : ($used === $usable ? 'match' : 'mismatch'));

        // 4. Laporan dari data impor: total rekap kunjungan = baris yang dipakai.
        $reports = SimReport::query()->where('status', ReportStatus::Final->value)->latest('id')->get()
            ->filter(fn (SimReport $r) => (int) ($r->filters['source'] ?? 0) === $import->id);
        $visits = $reports->first(fn (SimReport $r) => $r->type === ReportType::Visits && empty($r->filters['unit']) && empty($r->filters['payer']));
        $reportTotal = $visits !== null ? (int) ($visits->table()->total['total'] ?? 0) : null;
        $checks[] = $this->row('U-03', "Laporan dari {$import->import_number}", "Rekap kunjungan dari impor ini disimpan & difinalisasi: total {$usable}",
            match (true) {
                $visits !== null => "Laporan \"{$visits->title}\": total {$reportTotal}",
                $reports->isNotEmpty() => $reports->count().' laporan final dari impor ini (jenis lain atau dengan saringan unit/penjamin)',
                default => 'Belum ada laporan final dari impor ini',
            },
            match (true) {
                $visits !== null => $reportTotal === $usable ? 'match' : 'mismatch',
                $reports->isNotEmpty() => 'manual',
                default => 'pending',
            });

        return $checks;
    }

    /** Membandingkan isi sel impor: tanggal dibandingkan sebagai waktu, kode tanpa beda huruf besar/kecil. */
    private function sameImportValue(string $column, string $actual, string $expected): bool
    {
        if (str_starts_with($column, 'waktu_')) {
            $a = ImportDateTime::parse($actual);
            $b = ImportDateTime::parse($expected);

            return $a !== null && $b !== null && $a->equalTo($b);
        }

        return mb_strtoupper(trim($actual)) === mb_strtoupper(trim($expected));
    }

    /**
     * @return array{unit: string, title: string, expected: string, actual: string, status: string}
     */
    private function row(string $unit, string $title, string $expected, string $actual, string $status): array
    {
        return compact('unit', 'title', 'expected', 'actual', 'status');
    }
}
