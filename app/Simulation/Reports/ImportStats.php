<?php

namespace App\Simulation\Reports;

use App\Enums\ImportRowStatus;
use App\Enums\ImportStatus;
use App\Enums\ServiceUnitType;
use App\Models\ReferenceCode;
use App\Models\Simulation\SimImport;
use App\Models\Simulation\SimImportRow;
use App\Models\Simulation\SimPatient;
use App\Models\Simulation\SimPayer;
use App\Models\Simulation\SimServiceUnit;
use App\Simulation\Imports\ImportDateTime;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Penghitung angka U-03 dari data impor yang sudah final (pasangan OperationalStats).
 *
 * Rekap, laporan, cetak, ekspor rekap, Data Sumber, dan ekspor data memakai kelas ini dengan
 * saringan yang sama, jadi jumlah baris ekspor data pasti sama dengan total rekap (uji penerimaan
 * U-03, dokumen Bu Arum). Hanya baris Diterima dan Dikoreksi yang dihitung; baris Dibuang tidak.
 * Bekerja di dalam workspace aktif (WorkspaceScope).
 *
 * @phpstan-type ImportedVisit array{row_number: int, status: ImportRowStatus, data: array<string, string>,
 *     registered_at: CarbonImmutable, served_at: ?CarbonImmutable, wait: ?int, unit: string, payer: string, diagnosis: string, rm: string}
 */
final class ImportStats
{
    private const QUEUE_UNIT_TYPES = [ServiceUnitType::OutpatientClinic, ServiceUnitType::Emergency];

    private ?SimImport $import;

    /** @var Collection<int, ImportedVisit>|null */
    private ?Collection $rows = null;

    public function __construct(public readonly ReportFilters $filters)
    {
        $this->import = $filters->importId !== null
            ? SimImport::query()->where('status', ImportStatus::Final->value)->find($filters->importId)
            : null;
    }

    /** Impor final yang menjadi sumber data (null bila tidak ada atau belum final). */
    public function import(): ?SimImport
    {
        return $this->import;
    }

    /**
     * Baris yang dihitung: baris Diterima/Dikoreksi dengan waktu daftar di dalam periode,
     * sesuai unit dan penjamin (dicocokkan lewat kode_unit dan kode_penjamin). Urut nomor baris berkas.
     *
     * @return Collection<int, ImportedVisit>
     */
    public function rows(): Collection
    {
        if ($this->rows !== null) {
            return $this->rows;
        }

        if ($this->import === null) {
            return $this->rows = collect();
        }

        $unitCode = $this->filters->unitId !== null ? mb_strtoupper((string) SimServiceUnit::query()->whereKey($this->filters->unitId)->value('code')) : null;
        $payerCode = $this->filters->payerId !== null ? mb_strtoupper((string) SimPayer::query()->whereKey($this->filters->payerId)->value('code')) : null;

        $rows = collect();
        $records = $this->import->rows()
            ->whereIn('status', ImportRowStatus::usableValues())
            ->orderBy('row_number')
            ->get(['id', 'row_number', 'status', 'data']);

        foreach ($records as $record) {
            /** @var SimImportRow $record */
            $value = fn (string $key): string => trim((string) ($record->data[$key] ?? ''));
            $registered = ImportDateTime::parse($value('waktu_daftar'));

            if ($registered === null || $registered->lessThan($this->filters->start()) || $registered->greaterThan($this->filters->end())) {
                continue;
            }

            $unit = mb_strtoupper($value('kode_unit'));
            $payer = mb_strtoupper($value('kode_penjamin'));

            if (($unitCode !== null && $unit !== $unitCode) || ($payerCode !== null && $payer !== $payerCode)) {
                continue;
            }

            $served = $value('waktu_dilayani') !== '' ? ImportDateTime::parse($value('waktu_dilayani')) : null;

            $rows->push([
                'row_number' => $record->row_number,
                'status' => $record->status,
                'data' => array_map(fn ($v) => (string) $v, $record->data),
                'registered_at' => $registered,
                'served_at' => $served,
                'wait' => $served !== null ? max(0, intdiv($served->getTimestamp() - $registered->getTimestamp(), 60)) : null,
                'unit' => $unit,
                'payer' => $payer,
                'diagnosis' => mb_strtoupper($value('kode_diagnosis')),
                'rm' => mb_strtoupper($value('no_rm')),
            ]);
        }

        return $this->rows = $rows->values();
    }

    /**
     * Unit poli & IGD dari Data Induk (urut seperti paket data), mengikuti saringan unit.
     *
     * @return Collection<int, SimServiceUnit>
     */
    public function queueUnits(): Collection
    {
        return SimServiceUnit::query()
            ->whereIn('type', array_map(fn (ServiceUnitType $t) => $t->value, self::QUEUE_UNIT_TYPES))
            ->when($this->filters->unitId, fn (Builder $q, int $id) => $q->whereKey($id))
            ->orderBy('id')
            ->get(['id', 'code', 'name']);
    }

    /**
     * @return array{total: int, patients: int,
     *     by_unit: list<array{code: string, name: string, total: int}>,
     *     by_payer: list<array{code: string, name: string, total: int}>,
     *     by_sex: list<array{label: string, total: int}>}
     */
    public function visitSummary(): array
    {
        $rows = $this->rows();

        $byUnit = [];
        $known = [];
        foreach ($this->queueUnits() as $unit) {
            $code = mb_strtoupper($unit->code);
            $known[] = $code;
            $byUnit[] = ['code' => $code, 'name' => $unit->name, 'total' => $rows->where('unit', $code)->count()];
        }
        // Kode yang sudah tidak ada di Data Induk tetap dihitung agar total cocok.
        foreach ($rows->map(fn (array $r) => $r['unit'])->unique()->diff($known) as $code) {
            $byUnit[] = ['code' => $code, 'name' => "Kode {$code} (tidak ada di Data Induk)", 'total' => $rows->where('unit', $code)->count()];
        }

        $byPayer = SimPayer::query()
            ->when($this->filters->payerId, fn (Builder $q, int $id) => $q->whereKey($id))
            ->orderBy('id')
            ->get(['id', 'code', 'name'])
            ->map(fn (SimPayer $payer) => ['code' => mb_strtoupper($payer->code), 'name' => $payer->name, 'total' => $rows->where('payer', mb_strtoupper($payer->code))->count()]);

        // Jenis kelamin diambil dari Indeks Pasien lewat no_rm (relasi baris impor ke data pasien).
        $sexByRm = SimPatient::query()
            ->whereIn('rm_number', $rows->pluck('rm')->unique()->values()->all())
            ->get(['rm_number', 'sex'])
            ->mapWithKeys(fn (SimPatient $p) => [mb_strtoupper($p->rm_number) => $p->sex->label()]);

        $bySex = $rows
            ->groupBy(fn (array $r) => $sexByRm[$r['rm']] ?? 'Tidak diketahui')
            ->map(fn (Collection $group, string $label) => ['label' => $label, 'total' => $group->count()])
            ->sortBy('label');

        return [
            'total' => $rows->count(),
            'patients' => $rows->pluck('rm')->unique()->count(),
            'by_unit' => $byUnit,
            'by_payer' => array_values($byPayer->all()),
            'by_sex' => array_values($bySex->all()),
        ];
    }

    /**
     * Waktu tunggu = waktu_dilayani − waktu_daftar (menit), hanya baris yang punya waktu dilayani.
     *
     * @return array{count: int, median: ?float, average: ?float, max: ?int, over_60: int, without_service_time: int,
     *     by_unit: list<array{code: string, name: string, count: int, median: ?float, average: ?float, max: ?int}>}
     */
    public function waitTimes(): array
    {
        $rows = $this->rows();
        $served = $rows->whereNotNull('wait');

        $byUnit = $this->queueUnits()->map(function (SimServiceUnit $unit) use ($served) {
            $values = array_values($served->where('unit', mb_strtoupper($unit->code))->pluck('wait')->map(fn ($m) => (int) $m)->all());

            return ['code' => mb_strtoupper($unit->code), 'name' => $unit->name, ...OperationalStats::describe($values)];
        });

        $all = array_values($served->pluck('wait')->map(fn ($m) => (int) $m)->all());

        return [
            ...OperationalStats::describe($all),
            'over_60' => count(array_filter($all, fn (int $m) => $m > 60)),
            'without_service_time' => $rows->count() - $served->count(),
            'by_unit' => array_values($byUnit->all()),
        ];
    }

    /**
     * Diagnosis per kode_diagnosis (satu baris impor = satu diagnosis utama).
     *
     * @return array{coded: int, rows: list<array{code: string, description: string, total: int, percent: float}>}
     */
    public function topDiagnoses(int $limit = 10): array
    {
        $rows = $this->rows()->filter(fn (array $r) => $r['diagnosis'] !== '');
        $coded = $rows->count();

        $descriptions = ReferenceCode::query()
            ->where('system', 'diagnosis_practice')
            ->get(['code', 'description'])
            ->mapWithKeys(fn (ReferenceCode $c) => [mb_strtoupper($c->code) => $c->description]);

        $result = $rows
            ->groupBy('diagnosis')
            ->map(fn (Collection $group, string $code) => [
                'code' => $code,
                'description' => (string) ($descriptions[$code] ?? 'Kode tidak ada di daftar kode latihan'),
                'total' => $group->count(),
                'percent' => $coded > 0 ? round($group->count() / $coded * 100, 1) : 0.0,
            ])
            ->sortBy([['total', 'desc'], ['code', 'asc']])
            ->take($limit);

        return ['coded' => $coded, 'rows' => array_values($result->all())];
    }
}
