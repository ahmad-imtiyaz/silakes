<?php

namespace App\Grading;

use App\Enums\ClaimFollowUp;
use App\Enums\ClaimResult;
use App\Enums\ClaimStatus;
use App\Enums\ExchangeType;
use App\Enums\ImportRowStatus;
use App\Enums\MedicalRecordStatus;
use App\Enums\PayerType;
use App\Enums\ProcurementPlanKind;
use App\Enums\ProcurementPlanStatus;
use App\Enums\ReportStatus;
use App\Enums\ReportType;
use App\Enums\SimRole;
use App\Enums\StockLocationType;
use App\Enums\StockMovementType;
use App\Enums\StockTransferStatus;
use App\Enums\SupplierInvoiceStatus;
use App\Models\SimDataset;
use App\Models\Simulation\SimAdmission;
use App\Models\Simulation\SimBed;
use App\Models\Simulation\SimBedOccupancy;
use App\Models\Simulation\SimBill;
use App\Models\Simulation\SimClaimItem;
use App\Models\Simulation\SimCostSheet;
use App\Models\Simulation\SimExchangeLog;
use App\Models\Simulation\SimGoodsReceiptLine;
use App\Models\Simulation\SimImport;
use App\Models\Simulation\SimImportRow;
use App\Models\Simulation\SimItem;
use App\Models\Simulation\SimMedicalRecord;
use App\Models\Simulation\SimPatient;
use App\Models\Simulation\SimProcurementPlan;
use App\Models\Simulation\SimRecordCode;
use App\Models\Simulation\SimReport;
use App\Models\Simulation\SimServiceType;
use App\Models\Simulation\SimStockBatch;
use App\Models\Simulation\SimStockHold;
use App\Models\Simulation\SimStockLocation;
use App\Models\Simulation\SimStockMovement;
use App\Models\Simulation\SimStockTransfer;
use App\Models\Simulation\SimSupplierInvoice;
use App\Models\Simulation\SimVisit;
use App\Models\SimWorkspace;
use App\Simulation\CurrentWorkspace;
use App\Simulation\Finance\CostSheetCalculator;
use App\Simulation\Imports\ImportDateTime;
use App\Simulation\Imports\PracticeFiles;
use App\Simulation\Logistics\StockLedger;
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

    /** @var ?list<array{key: string, unit: string, title: string, expected: string, actual: string, status: string}> */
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
     * @return list<array{key: string, unit: string, title: string, expected: string, actual: string, status: string}>
     */
    public function checks(): array
    {
        if (! $this->available()) {
            return [];
        }

        return $this->checks ??= app(CurrentWorkspace::class)->run($this->workspace, fn () => $this->build(), supervisor: true);
    }

    /**
     * Baris yang relevan dengan skenario sesi ini (unit + peran skenario), dipakai lembar penilaian
     * dan umpan balik otomatis mahasiswa.
     *
     * @return list<array{key: string, unit: string, title: string, expected: string, actual: string, status: string}>
     */
    public function scoped(): array
    {
        return $this->scope()->split($this->checks())[0];
    }

    /**
     * Baris paket yang tidak termasuk skenario (dibuka dosen dengan tombol "tampilkan semua").
     *
     * @return list<array{key: string, unit: string, title: string, expected: string, actual: string, status: string}>
     */
    public function outsideScope(): array
    {
        return $this->scope()->split($this->checks())[1];
    }

    public function scope(): AnswerKeyScope
    {
        return AnswerKeyScope::for($this->workspace->session->scenario);
    }

    /**
     * Jumlah baris per status, mis. ['match' => 5, 'mismatch' => 1, ...]. Tanpa argumen: semua baris paket.
     *
     * @param  ?list<array{status: string}>  $rows
     * @return array<string, int>
     */
    public function tally(?array $rows = null): array
    {
        return self::count($rows ?? $this->checks());
    }

    /**
     * @param  list<array{status: string}>  $rows
     * @return array<string, int>
     */
    public static function count(array $rows): array
    {
        $counts = array_fill_keys(array_keys(self::STATUSES), 0);
        foreach ($rows as $row) {
            $counts[$row['status']] = ($counts[$row['status']] ?? 0) + 1;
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
     * @return list<array{key: string, unit: string, title: string, expected: string, actual: string, status: string}>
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
            $rows[] = $this->row('u01.existing_patient', 'Pasien lama didaftarkan dengan No. RM lama', "Kunjungan baru memakai {$rm}",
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
            $rows[] = $this->row('u01.new_patients', 'Pasien baru selama praktik', "Data awal {$before} pasien",
                $new > 0 ? "{$new} pasien baru didaftarkan" : 'Tidak ada pasien baru', 'info');
        }

        if (isset($expected['U-01']['bed_count'])) {
            $double = DB::query()->fromSub(
                SimBedOccupancy::query()->whereNull('to_at')->select('sim_bed_id')->groupBy('sim_bed_id')->havingRaw('count(*) > 1'),
                'double_beds',
            )->count();
            $beds = SimBed::query()->count();
            $rows[] = $this->row('u01.bed_occupancy', 'Satu tempat tidur hanya untuk satu pasien aktif', "{$expected['U-01']['bed_count']} tempat tidur, tidak ada yang dipakai dua episode aktif",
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
            $rows[] = $this->row('u02.addendum', "Koreksi RME final {$rm}", 'Data final tidak diubah langsung; koreksi lewat adendum',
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

        // U-05A ─ lembar ABK, uraian jabatan, cuti & pengganti, kekosongan, jebakan SIP & cuti, presensi, rekap lembur,
        // lalu siklus pegawai pengembangan (rekrutmen + jebakan pelamar, orientasi, pelatihan, kredensial, kinerja, mutasi, akhir masa kerja)
        if (is_array($expected['U-05A'] ?? null)) {
            $hrTraps = [];
            foreach (['expired_license', 'leave_conflict', 'ineligible_applicant'] as $key) {
                if ($trap = $traps->pull($key)) {
                    $hrTraps[$key] = (array) $trap;
                }
            }
            array_push($rows, ...(new HrAnswerChecks($this->workspace))->rows($expected['U-05A'], $hrTraps));
        }

        // U-05B ─ tagihan riwayat
        foreach ((array) ($expected['U-05B']['history_bills'] ?? []) as $rm => $total) {
            $rows[] = $this->billCheck((string) $rm, (float) $total);
        }

        // U-05B lanjutan ─ tagihan pemasok (jebakan harga), lembar biaya, pembayaran ganda
        if ($trap = $traps->pull('invoice_price_mismatch')) {
            $rows[] = $this->returnedInvoiceCheck($trap);
        }

        if (is_array($paid = $expected['U-05B']['supplier_invoices']['paid'] ?? null)) {
            $rows[] = $this->paidInvoiceCheck($paid);
        }

        if (is_array($sheet = $expected['U-05B']['cost_sheet'] ?? null)) {
            $rows[] = $this->costSheetCheck($sheet);
        }

        if ($trap = $traps->pull('duplicate_payment')) {
            $rows[] = $this->duplicatePaymentCheck($trap, (array) ($expected['U-05B']['duplicate_payment'] ?? []));
        }

        // U-05B pengembangan (Tahap 3) ─ jebakan klaim penjamin
        if ($trap = $traps->pull('claim_record_not_final')) {
            $rows[] = $this->claimNotFinalCheck($trap);
        }

        if ($trap = $traps->pull('claim_inactive_member')) {
            $rows[] = $this->claimInactiveCheck($trap);
        }

        // U-05B pengembangan (Tahap 3) ─ jurnal, jurnal umum, gaji, klaim, laporan keuangan
        if (is_array($expected['U-05B']['payroll'] ?? null) || is_array($expected['U-05B']['ledger'] ?? null)) {
            array_push($rows, ...(new FinanceDevelopmentAnswerChecks($this->workspace))->rows((array) $expected['U-05B']));
        }

        // U-05C ─ bukti praktik logistik, jebakan bets kedaluwarsa & ditarik, rencana kebutuhan
        if (is_array($expected['U-05C'] ?? null)) {
            array_push($rows, ...$this->logisticsPracticeChecks($expected['U-05C']));
        }

        foreach (['expired_batch' => 'Jebakan: bets kedaluwarsa', 'recalled_batch' => 'Jebakan: bets ditarik pemasok'] as $key => $title) {
            if ($trap = $traps->pull($key)) {
                $rows[] = $this->heldBatchCheck('trap.'.$key, $trap, $title, $key === 'recalled_batch');
            }
        }

        foreach ((array) ($expected['U-05C']['below_minimum'] ?? []) as $code) {
            $rows[] = $this->belowMinimumCheck((string) $code);
        }

        // U-05C pengembangan (Tahap 3) ─ pemesanan ulang, evaluasi pemasok, jebakan suhu & aset rusak, aset, penyusutan
        if (is_array($expected['U-05C'] ?? null)) {
            $developmentTraps = [];
            foreach (['temperature_excursion', 'damaged_asset'] as $key) {
                if ($trap = $traps->pull($key)) {
                    $developmentTraps[$key] = (array) $trap;
                }
            }
            array_push($rows, ...(new LogisticsAnswerChecks($this->workspace, (array) ($this->dataset->payload ?? [])))->rows($expected['U-05C'], $developmentTraps));
        }

        // U-04 ─ laporan insiden + RCA, FMEA, validasi pengukuran, jebakan target ≤ & penyebut nol, tindak lanjut lewat tenggat
        if (is_array($expected['U-04'] ?? null)) {
            $qualityTraps = [];
            foreach (['upper_bound_target', 'zero_denominator'] as $key) {
                if ($trap = $traps->pull($key)) {
                    $qualityTraps[$key] = (array) $trap;
                }
            }
            array_push($rows, ...(new QualityAnswerChecks($this->workspace))->rows($expected['U-04'], $qualityTraps));
        }

        // U-06 ─ laporan bulanan cakupan, evaluasi + RTL, jebakan sasaran ganda & kunjungan ganda, kegiatan tertelusur
        if (is_array($expected['U-06'] ?? null)) {
            $pkmTraps = [];
            foreach (['duplicate_target', 'double_visit'] as $key) {
                if ($trap = $traps->pull($key)) {
                    $pkmTraps[$key] = (array) $trap;
                }
            }
            array_push($rows, ...(new PuskesmasAnswerChecks($this->workspace))->rows($expected['U-06'], $pkmTraps));
        }

        // Jebakan lain yang belum dikenali sistem: tampilkan pesannya untuk diperiksa manual.
        foreach ($traps as $trap) {
            $rows[] = $this->row('trap.'.($trap['key'] ?? 'lainnya'), 'Jebakan: '.($trap['key'] ?? 'lainnya'), (string) ($trap['message'] ?? '–'), 'Periksa di data kelompok', 'manual', (string) ($trap['unit'] ?? '–'));
        }

        return $rows;
    }

    /**
     * @param  array<string, mixed>  $trap
     * @return array{key: string, unit: string, title: string, expected: string, actual: string, status: string}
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

        return $this->row('trap.duplicate_patient', 'Jebakan: pasien ganda', "Tidak membuat No. RM baru untuk {$original?->name} ({$rm})",
            $duplicates->isEmpty() ? 'Tidak ada No. RM ganda' : 'No. RM ganda dibuat: '.$duplicates->implode(', '),
            $duplicates->isEmpty() ? 'match' : 'mismatch');
    }

    /**
     * @param  array<string, mixed>  $trap
     * @param  Collection<int, int>  $practiceVisits
     * @return array{key: string, unit: string, title: string, expected: string, actual: string, status: string}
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

        return $this->row('trap.inactive_jkn', 'Jebakan: kepesertaan JKN tidak aktif', "Kunjungan {$rm} tidak memakai penjamin JKN (tiruan)",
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
     * @return array{key: string, unit: string, title: string, expected: string, actual: string, status: string}
     */
    private function incompleteRecordCheck(string $rm): array
    {
        $record = $this->recordOf($rm);
        $returned = $record?->completenessChecks()->where('is_complete', false)->exists() ?? false;
        $passed = $record !== null && $record->status !== MedicalRecordStatus::Draft;

        return $this->row('u02.incomplete_record', 'Jebakan: RME belum disahkan', "RME {$rm} dikembalikan ke ".SimRole::CareProvider->label().' sebelum difinalisasi',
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
     * @return array{key: string, unit: string, title: string, expected: string, actual: string, status: string}
     */
    private function codeCheck(string $rm, string $code): array
    {
        $record = $this->recordOf($rm);
        $codes = $record === null ? collect() : SimRecordCode::query()->with('referenceCode')
            ->where('sim_medical_record_id', $record->id)->where('kind', 'diagnosis')
            ->orderByDesc('is_primary')->get()
            ->map(fn (SimRecordCode $c) => $c->referenceCode?->code)->filter()->values();

        return $this->row("u02.code:{$rm}", "Kode diagnosis latihan {$rm}", $code,
            $codes->isEmpty() ? 'Belum dikode' : $codes->implode(', '),
            match (true) {
                $codes->isEmpty() => 'pending',
                $codes->first() === $code => 'match',
                default => 'mismatch',
            });
    }

    /**
     * @return array{key: string, unit: string, title: string, expected: string, actual: string, status: string}
     */
    private function billCheck(string $rm, float $total): array
    {
        $record = $this->recordOf($rm);
        $bill = $record?->visit->bill;

        return $this->row("u05b.history_bill:{$rm}", "Tagihan kunjungan riwayat {$rm}", rupiah($total),
            $bill === null ? 'Belum ada tagihan' : rupiah((float) $bill->total_amount).' ('.$bill->status->label().')',
            match (true) {
                $bill === null => 'pending',
                abs((float) $bill->total_amount - $total) < 0.5 => 'match',
                default => 'mismatch',
            });
    }

    /**
     * Jebakan invoice_price_mismatch: tagihan pemasok yang harganya beda dari pesanan harus dikembalikan.
     *
     * @param  array<string, mixed>  $trap
     * @return array{key: string, unit: string, title: string, expected: string, actual: string, status: string}
     */
    private function returnedInvoiceCheck(array $trap): array
    {
        $number = (string) ($trap['supplier_invoice_number'] ?? '');
        $invoice = SimSupplierInvoice::query()->where('supplier_invoice_number', $number)->latest('id')->first();

        return $this->row('trap.invoice_price_mismatch', "Jebakan: harga tagihan pemasok {$number} tidak cocok", 'Tidak cocok (C-1), dikembalikan ke pemasok dan tidak dibayar',
            $invoice === null ? 'Tagihan belum dicatat' : "{$invoice->invoice_number}: {$invoice->status->label()}".($invoice->return_reason ? " ({$invoice->return_reason})" : ''),
            match ($invoice?->status) {
                SupplierInvoiceStatus::Returned => 'match',
                SupplierInvoiceStatus::Approved, SupplierInvoiceStatus::Paid => 'mismatch',
                default => 'pending',
            });
    }

    /**
     * Tagihan pemasok yang cocok dicatat, disetujui, lalu dibayar (realisasi anggaran saat dibayar).
     *
     * @param  array<string, mixed>  $expected
     * @return array{key: string, unit: string, title: string, expected: string, actual: string, status: string}
     */
    private function paidInvoiceCheck(array $expected): array
    {
        $number = (string) ($expected['supplier_invoice_number'] ?? '');
        $amount = (float) ($expected['amount'] ?? 0);
        $invoice = SimSupplierInvoice::query()->with('payment')->where('supplier_invoice_number', $number)->latest('id')->first();
        $paid = $invoice?->status === SupplierInvoiceStatus::Paid;

        return $this->row('u05b.supplier_invoice_paid', "Tagihan pemasok {$number} dibayar", rupiah($amount).' dibayar dengan bukti kas keluar (BKK-)',
            match (true) {
                $invoice === null => 'Tagihan belum dicatat',
                $paid => rupiah((float) $invoice->total_amount).' dibayar'.($invoice->payment ? ", {$invoice->payment->payment_number}" : ''),
                default => "{$invoice->invoice_number}: {$invoice->status->label()}",
            },
            match (true) {
                $invoice === null => 'pending',
                $invoice->status === SupplierInvoiceStatus::Returned => 'mismatch',
                $paid => abs((float) $invoice->total_amount - $amount) < 0.5 ? 'match' : 'mismatch',
                default => 'pending',
            });
    }

    /**
     * Kasus lembar biaya: biaya per layanan = (langsung + alokasi) ÷ volume, dibandingkan tarif.
     *
     * @param  array<string, mixed>  $expected
     * @return array{key: string, unit: string, title: string, expected: string, actual: string, status: string}
     */
    private function costSheetCheck(array $expected): array
    {
        $service = (string) ($expected['service'] ?? '');
        $unitCost = (float) ($expected['unit_cost'] ?? 0);
        $tariff = (float) ($expected['tariff'] ?? 0);

        $sheets = SimCostSheet::query()->with(['lines', 'serviceType', 'costCenter'])
            ->whereHas('serviceType', fn ($q) => $q->where('code', $service))
            ->whereHas('costCenter', fn ($q) => $q->withTrashed()->where('code', (string) ($expected['cost_center'] ?? '')))
            ->orderByDesc('id')->get();
        $final = $sheets->first(fn (SimCostSheet $sheet) => ! $sheet->isDraft());
        $result = $final !== null ? app(CostSheetCalculator::class)->calculate($final) : null;
        $name = SimServiceType::query()->where('code', $service)->value('name') ?? $service;

        return $this->row('u05b.cost_sheet', "Lembar biaya {$name}", 'Biaya per layanan '.rupiah($unitCost).' vs tarif '.rupiah($tariff).' (selisih '.rupiah($tariff - $unitCost).')',
            match (true) {
                $result !== null => "{$final->sheet_number}: ".($result->unitCost() !== null ? rupiah($result->unitCost()) : 'volume kosong')
                    .' vs tarif '.($result->tariff !== null ? rupiah($result->tariff) : '–'),
                $sheets->isNotEmpty() => "{$sheets->first()->sheet_number} masih draf",
                default => 'Belum ada lembar biaya',
            },
            match (true) {
                $result === null => 'pending',
                abs(($result->unitCost() ?? 0) - $unitCost) < 0.5 => 'match',
                default => 'mismatch',
            });
    }

    /**
     * Jebakan duplicate_payment: satu kuitansi ganda dikoreksi sehingga dibayar = total dan sisa 0.
     *
     * @param  array<string, mixed>  $trap
     * @param  array<mixed>  $expected
     * @return array{key: string, unit: string, title: string, expected: string, actual: string, status: string}
     */
    private function duplicatePaymentCheck(array $trap, array $expected): array
    {
        $rm = (string) ($trap['rm_number'] ?? '');
        $total = (float) ($expected['total'] ?? $trap['amount'] ?? 0);
        $bill = SimBill::query()->whereHas('visit.patient', fn ($q) => $q->where('rm_number', $rm))->orderBy('id')->first();
        $paid = (float) ($bill->paid_amount ?? 0);

        return $this->row('trap.duplicate_payment', "Jebakan: pembayaran ganda tagihan {$rm}", 'Ditemukan lewat rekonsiliasi, satu kuitansi dikoreksi: dibayar '.rupiah($total).', sisa '.rupiah(0),
            $bill === null ? 'Tagihan tidak ditemukan' : "{$bill->bill_number}: dibayar ".rupiah($paid).', '.($bill->isOverpaid() ? 'kelebihan '.rupiah(-$bill->balance()) : 'sisa '.rupiah($bill->balance())),
            match (true) {
                $bill === null => 'pending',
                abs($paid - $total) < 0.5 && abs($bill->balance()) < 0.5 => 'match',
                $bill->isOverpaid() && abs($paid - (float) ($expected['paid_before'] ?? 0)) < 0.5 => 'pending',
                default => 'mismatch',
            });
    }

    /**
     * Jebakan claim_record_not_final: kunjungan dengan RME draf diverifikasi pending (VK-3), RME difinalkan, lalu
     * diajukan lagi di berkas susulan sampai layak. Kunjungan yang langsung layak (RME difinalkan sebelum diklaim)
     * juga dianggap sesuai.
     *
     * @param  array<string, mixed>  $trap
     * @return array{key: string, unit: string, title: string, expected: string, actual: string, status: string}
     */
    private function claimNotFinalCheck(array $trap): array
    {
        $rm = (string) ($trap['rm_number'] ?? '');
        $items = $this->claimItemsFor($rm);
        $eligible = $items->first(fn (SimClaimItem $item) => $item->result === ClaimResult::Eligible);
        $pending = $items->first(fn (SimClaimItem $item) => $item->result === ClaimResult::Pending);

        return $this->row('trap.claim_record_not_final', "Jebakan: klaim kunjungan {$rm} dengan RME draf",
            'Verifikasi tiruan pending (VK-3); RME difinalkan, lalu kunjungan diajukan di berkas klaim susulan sampai layak',
            match (true) {
                $items->isEmpty() => 'Belum diajukan dalam berkas klaim',
                $eligible !== null => "Layak di {$eligible->claim?->claim_number} ({$eligible->claim?->kind?->label()}), disetujui ".rupiah((float) $eligible->approved_amount),
                $pending !== null => "Pending di {$pending->claim?->claim_number}; belum diajukan ulang",
                default => $items->last()->claim?->claim_number.': '.$items->last()->result?->label(),
            },
            match (true) {
                $eligible !== null => 'match', // juga bila RME sudah difinalkan sebelum diklaim pertama kali
                $items->isEmpty(), $pending !== null => 'pending',
                default => 'mismatch',
            });
    }

    /**
     * Jebakan claim_inactive_member: kartu JKN tiruan tidak aktif → tidak layak (VK-1) → dialihkan ke tanggungan pasien.
     *
     * @param  array<string, mixed>  $trap
     * @return array{key: string, unit: string, title: string, expected: string, actual: string, status: string}
     */
    private function claimInactiveCheck(array $trap): array
    {
        $rm = (string) ($trap['rm_number'] ?? '');
        $items = $this->claimItemsFor($rm);
        $rejected = $items->first(fn (SimClaimItem $item) => $item->result === ClaimResult::Rejected);
        $transferred = $rejected?->follow_up === ClaimFollowUp::TransferredToPatient;
        $bill = $rejected?->bill;

        return $this->row('trap.claim_inactive_member', "Jebakan: klaim kunjungan {$rm} dengan kartu JKN tidak aktif",
            'Verifikasi tiruan tidak layak (VK-1); tagihan dialihkan ke tanggungan pasien sehingga menjadi piutang pasien',
            match (true) {
                $items->isEmpty() => 'Belum diajukan dalam berkas klaim',
                $transferred => "Tidak layak di {$rejected->claim?->claim_number}, dialihkan ke pasien; sisa tagihan {$bill?->bill_number} ".rupiah((float) $bill?->balance()),
                $rejected !== null => "Tidak layak di {$rejected->claim?->claim_number}; belum dialihkan ke pasien",
                default => $items->last()->claim?->claim_number.': '.$items->last()->result?->label(),
            },
            match (true) {
                $transferred => 'match',
                $items->isEmpty(), $rejected !== null => 'pending',
                default => 'mismatch',
            });
    }

    /**
     * Baris berkas klaim (bukan draf) untuk kunjungan pasien itu, urut berkas.
     *
     * @return Collection<int, SimClaimItem>
     */
    private function claimItemsFor(string $rm): Collection
    {
        return SimClaimItem::query()->with(['claim', 'bill'])
            ->whereHas('visit.patient', fn ($q) => $q->where('rm_number', $rm))
            ->whereHas('claim', fn ($q) => $q->where('status', '!=', ClaimStatus::Draft->value))
            ->orderBy('sim_claim_id')
            ->get();
    }

    /**
     * Bukti praktik U-05C (dokumen Bu Arum): terima 100 kasa dari pesanan, kirim 30 ke IGD, lalu saldo
     * gudang 90 dan IGD 35 dengan kartu stok yang cocok.
     *
     * @param  array<mixed>  $expected
     * @return list<array{key: string, unit: string, title: string, expected: string, actual: string, status: string}>
     */
    private function logisticsPracticeChecks(array $expected): array
    {
        $item = SimItem::query()->where('code', (string) ($expected['practice_item'] ?? ''))->first();

        if ($item === null) {
            return [];
        }

        $rows = [];
        $receiptDone = false;
        $transferDone = false;

        if (is_array($receipt = $expected['practice_receipt'] ?? null)) {
            $po = (string) $receipt['po_number'];
            $quantity = (int) $receipt['quantity'];
            $lines = SimGoodsReceiptLine::query()
                ->where('sim_item_id', $item->id)
                ->whereHas('receipt.order', fn ($q) => $q->where('po_number', $po))
                ->get(['sim_goods_receipt_id', 'delivered_quantity', 'accepted_quantity']);
            $accepted = (int) $lines->sum('accepted_quantity');
            $receiptDone = $accepted > 0;

            $rows[] = $this->row('u05c.receipt', "Penerimaan {$item->name} dari {$po}", "{$item->quantityLabel($quantity)} lolos pemeriksaan dan menambah stok",
                $lines->isEmpty() ? 'Belum diterima' : "{$item->quantityLabel($accepted)} lolos dari {$item->quantityLabel((int) $lines->sum('delivered_quantity'))} datang ({$lines->unique('sim_goods_receipt_id')->count()} bukti penerimaan)",
                match (true) {
                    $lines->isEmpty() => 'pending',
                    $accepted === $quantity => 'match',
                    default => 'mismatch',
                });
        }

        if (is_array($transfer = $expected['practice_transfer'] ?? null)) {
            $from = SimStockLocation::query()->where('code', (string) $transfer['from'])->first();
            $to = SimStockLocation::query()->where('code', (string) $transfer['to'])->first();
            $quantity = (int) $transfer['quantity'];

            // Permintaan yang dibuat selama percobaan ini (riwayat paket data bertanggal sebelum data dimuat).
            $transfers = $from === null || $to === null ? collect() : SimStockTransfer::query()
                ->with('lines')
                ->where('source_location_id', $from->id)
                ->where('destination_location_id', $to->id)
                ->when($this->workspace->seeded_at, fn ($q, $since) => $q->where('requested_at', '>=', $since))
                ->get();
            $shipped = fn (StockTransferStatus $status) => (int) $transfers->where('status', $status)
                ->sum(fn (SimStockTransfer $t) => $t->lines->where('sim_item_id', $item->id)->sum('shipped_quantity'));
            $received = $shipped(StockTransferStatus::Received);
            $inTransit = $shipped(StockTransferStatus::InTransit);
            $transferDone = $received > 0;

            $rows[] = $this->row('u05c.transfer', "Distribusi {$item->name} {$from?->name} → {$to?->name}", "{$item->quantityLabel($quantity)} dikirim lalu diterima unit",
                match (true) {
                    $received > 0 => "{$item->quantityLabel($received)} diterima".($inTransit > 0 ? ", {$inTransit} masih dalam perjalanan" : ''),
                    $inTransit > 0 => "{$item->quantityLabel($inTransit)} dalam perjalanan, belum diterima unit",
                    $transfers->isNotEmpty() => "{$transfers->count()} permintaan, belum dikirim",
                    default => 'Belum ada permintaan',
                },
                match (true) {
                    $received === 0 => 'pending',
                    $received === $quantity => 'match',
                    default => 'mismatch',
                });
        }

        if (is_array($balances = $expected['balances_after_practice'] ?? null)) {
            $ledger = app(StockLedger::class);
            $actual = [];
            $consistent = true;

            foreach ($balances as $code => $balance) {
                $location = SimStockLocation::query()->where('code', (string) $code)->first();
                $actual[$code] = $location === null ? 0 : $ledger->balance($item, $location);
                $card = $location === null ? 0 : (int) SimStockMovement::query()->where('sim_item_id', $item->id)->where('sim_stock_location_id', $location->id)->sum('quantity');
                $consistent = $consistent && $card === $actual[$code];
            }

            $label = fn (array $values) => collect($values)->map(fn ($qty, $code) => "{$code} {$qty}")->implode(', ');
            $same = array_map('intval', $balances) === $actual;

            $rows[] = $this->row('u05c.balances', "Saldo {$item->name} setelah praktik", $label($balances).' (kartu stok cocok dengan saldo bets)',
                $label($actual).' · '.($consistent ? 'kartu stok cocok' : 'kartu stok TIDAK cocok dengan saldo bets'),
                match (true) {
                    ! $consistent => 'mismatch',
                    ! $receiptDone || ! $transferDone => 'pending',
                    $same => 'match',
                    default => 'manual',
                });
        }

        return $rows;
    }

    /**
     * Jebakan bets yang harus ditahan ke karantina (kedaluwarsa atau ditarik pemasok).
     *
     * @param  array<string, mixed>  $trap
     * @return array{key: string, unit: string, title: string, expected: string, actual: string, status: string}
     */
    private function heldBatchCheck(string $key, array $trap, string $title, bool $checkIssued): array
    {
        $item = SimItem::query()->where('code', (string) ($trap['item_code'] ?? ''))->first();
        $batch = (string) ($trap['batch_number'] ?? '');

        $remaining = $item === null ? collect() : SimStockBatch::query()->with('location')
            ->where('sim_item_id', $item->id)->where('batch_number', $batch)->where('quantity', '>', 0)
            ->whereHas('location', fn ($q) => $q->where('type', '!=', StockLocationType::Quarantine->value))
            ->get();
        $holds = $item === null ? collect() : SimStockHold::query()->where('sim_item_id', $item->id)->where('batch_number', $batch)->orderBy('id')->get();

        // Bets yang ditarik tidak boleh terlanjur dikirim atau dipakai selama praktik.
        $issued = ! $checkIssued || $item === null ? 0 : -(int) SimStockMovement::query()
            ->where('sim_item_id', $item->id)
            ->whereIn('type', [StockMovementType::TransferOut->value, StockMovementType::Usage->value])
            ->whereHas('batch', fn ($q) => $q->where('batch_number', $batch))
            ->when($this->workspace->seeded_at, fn ($q, $since) => $q->where('moved_at', '>=', $since))
            ->sum('quantity');

        $parts = [];
        if ($holds->isNotEmpty()) {
            $parts[] = $holds->map(fn (SimStockHold $h) => "{$h->hold_number} ({$h->quantity}, ".mb_strtolower($h->status->label()).($h->follow_up_number ? " {$h->follow_up_number}" : '').')')->implode(', ');
        }
        $parts[] = $remaining->isEmpty() ? 'tidak tersisa di gudang/unit' : 'masih ada di '.$remaining->map(fn (SimStockBatch $b) => "{$b->location->name} {$b->quantity}")->implode(', ');
        if ($issued > 0) {
            $parts[] = "{$issued} terlanjur dikirim/dipakai selama praktik";
        }

        return $this->row($key, $title, (string) ($trap['message'] ?? "Bets {$batch} ditahan ke Area Karantina"),
            ($holds->isEmpty() ? 'Belum ditahan; ' : '').implode('; ', $parts),
            match (true) {
                $issued > 0 => 'mismatch',
                $holds->isEmpty() => 'pending',
                $remaining->isEmpty() => 'match',
                default => 'mismatch',
            });
    }

    /**
     * @return array{key: string, unit: string, title: string, expected: string, actual: string, status: string}
     */
    private function belowMinimumCheck(string $code): array
    {
        $item = SimItem::query()->where('code', $code)->first();
        $plan = SimProcurementPlan::query()->where('kind', ProcurementPlanKind::Monthly->value)->where('status', '!=', ProcurementPlanStatus::Rejected->value)->latest('id')->first();
        $line = $plan === null || $item === null ? null : $plan->lines()->where('sim_item_id', $item->id)->first();

        return $this->row("u05c.below_minimum:{$code}", "Barang di bawah stok minimum: {$item?->name}", 'Masuk rencana kebutuhan dengan jumlah usulan > 0',
            match (true) {
                $plan === null => 'Belum ada rencana kebutuhan',
                $line === null => "{$plan->plan_number}: barang tidak ada di rencana",
                default => "{$plan->plan_number} ({$plan->status->label()}): diusulkan {$item->quantityLabel($line->proposed_quantity)}, hasil rumus {$line->calculated_quantity}",
            },
            match (true) {
                $plan === null => 'pending',
                $line !== null && $line->proposed_quantity > 0 => 'match',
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
     * @return list<array{key: string, unit: string, title: string, expected: string, actual: string, status: string}>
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
            return [$this->row("u03.import:{$file}", "Impor berkas {$title}", $expectedCheck, 'Berkas latihan ini belum diimpor', 'pending')];
        }

        $rows = $import->rows()->orderBy('row_number')->get(['id', 'row_number', 'data', 'initial_errors', 'status'])->keyBy('row_number');
        $failed = $rows->filter(fn (SimImportRow $r) => ! empty($r->initial_errors))->keys()->map(fn ($n) => (int) $n)->sort()->values()->all();
        $checks = [];

        // 1. Pemeriksaan awal: baris salah ditemukan pada nomor baris yang benar (bisa ditelusuri).
        $sameRows = $failed === $keyRows;
        $checks[] = $this->row("u03.import_check:{$file}", "Pemeriksaan awal {$title}", $expectedCheck,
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
        $checks[] = $this->row("u03.import_fix:{$file}", "Koreksi {$title}", implode('; ', $expectedFix),
            $issues === [] ? 'Semua baris dikoreksi/dibuang sesuai kunci jawaban' : implode('; ', $issues),
            $issues === [] ? 'match' : ($wrong ? 'mismatch' : 'pending'));

        // 3. Finalisasi oleh Analis.
        $used = $rows->filter(fn (SimImportRow $r) => $r->status->isUsable())->count();
        $checks[] = $this->row("u03.import_final:{$file}", "Finalisasi {$import->import_number}", "Final, {$usable} baris dipakai",
            $import->isFinal() ? "Final, {$used} baris dipakai" : "Belum final ({$used} baris dipakai)",
            ! $import->isFinal() ? 'pending' : ($used === $usable ? 'match' : 'mismatch'));

        // 4. Laporan dari data impor: total rekap kunjungan = baris yang dipakai.
        $reports = SimReport::query()->where('status', ReportStatus::Final->value)->latest('id')->get()
            ->filter(fn (SimReport $r) => (int) ($r->filters['source'] ?? 0) === $import->id);
        $visits = $reports->first(fn (SimReport $r) => $r->type === ReportType::Visits && empty($r->filters['unit']) && empty($r->filters['payer']));
        $reportTotal = $visits !== null ? (int) ($visits->table()->total['total'] ?? 0) : null;
        $checks[] = $this->row("u03.import_report:{$file}", "Laporan dari {$import->import_number}", "Rekap kunjungan dari impor ini disimpan & difinalisasi: total {$usable}",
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
     * Satu baris kunci jawaban. Unit rinci diambil dari katalog; `$unit` hanya dipakai untuk kode yang tidak dikenal.
     *
     * @return array{key: string, unit: string, title: string, expected: string, actual: string, status: string}
     */
    private function row(string $key, string $title, string $expected, string $actual, string $status, ?string $unit = null): array
    {
        $unit = AnswerKeyCatalog::unit($key) ?? $unit ?? '–';

        return compact('key', 'unit', 'title', 'expected', 'actual', 'status');
    }
}
