<?php

namespace App\Simulation\Reports;

use App\Enums\PaymentMethod;
use App\Enums\ReportType;
use App\Exceptions\BusinessRuleException;
use App\Simulation\Puskesmas\ProgramCoverageReport;

/**
 * Menyusun tabel laporan dari OperationalStats. Satu jenis laporan = satu tabel, dipakai untuk
 * layar, cetak/PDF, ekspor Excel/CSV, dan salinan final. Angka tidak pernah dihitung di tempat lain.
 */
final class ReportBuilder
{
    public function build(ReportType $type, ReportFilters $filters): ReportTable
    {
        // Cakupan program U-06 (ruang Puskesmas): dihitung dari register sasaran & peserta kegiatan.
        if ($type === ReportType::ProgramCoverage) {
            $table = ProgramCoverageReport::table($filters);

            return new ReportTable($table->title, $table->columns, $table->rows, $table->total, $table->summary, [...$table->notes, ...IndicatorCatalog::notes($type->indicators())]);
        }

        if ($filters->fromImport()) {
            return $this->buildFromImport($type, $filters);
        }

        $stats = new OperationalStats($filters);

        $table = match ($type) {
            ReportType::Visits => $this->visits($stats),
            ReportType::WaitTime => $this->waitTime($stats),
            ReportType::BedIndicators => $this->bedIndicators($stats),
            ReportType::TopDiagnoses => $this->topDiagnoses($stats),
            ReportType::Revenue => $this->revenue($stats),
            ReportType::RecordCompleteness => $this->recordCompleteness($stats),
        };

        $notes = IndicatorCatalog::notes($type->indicators());
        if (! $type->usesUnitAndPayerFilters()) {
            $notes[] = 'Saringan unit dan penjamin tidak berlaku: indikator ini menggambarkan seluruh tempat tidur fasilitas.';
        }

        return new ReportTable($table->title, $table->columns, $table->rows, $table->total, $table->summary, [...$table->notes, ...$notes]);
    }

    /**
     * Rekap dari impor U-03 yang sudah final (docs/erd/09-u03-impor-validasi.md, pilihan A).
     * Hanya jenis yang datanya ada di berkas impor kunjungan.
     */
    private function buildFromImport(ReportType $type, ReportFilters $filters): ReportTable
    {
        if (! $type->supportsImport()) {
            throw new BusinessRuleException(ReportType::IMPORT_UNSUPPORTED);
        }

        $stats = new ImportStats($filters);
        $import = $stats->import();
        $source = $import === null
            ? 'Sumber data: impor tidak ditemukan atau belum final, jadi tidak ada baris yang dihitung.'
            : "Sumber data: impor {$import->import_number} (berkas {$import->original_filename}, periode laporan {$import->periodLabel()}). Hanya baris Diterima dan Dikoreksi yang dihitung; baris Dibuang tidak.";

        $table = match ($type) {
            ReportType::WaitTime => $this->importWaitTime($stats),
            ReportType::TopDiagnoses => $this->importTopDiagnoses($stats),
            default => $this->importVisits($stats),
        };

        return new ReportTable($table->title, $table->columns, $table->rows, $table->total, $table->summary, [$source, ...$table->notes]);
    }

    private function importVisits(ImportStats $stats): ReportTable
    {
        $data = $stats->visitSummary();
        $percent = fn (int $n) => $data['total'] > 0 ? round($n / $data['total'] * 100, 1) : null;
        $visits = IndicatorCatalog::get('visits');

        return new ReportTable(
            title: 'Rekap kunjungan per unit (data impor)',
            columns: [
                ['key' => 'unit', 'label' => 'Unit', 'format' => 'text'],
                ['key' => 'total', 'label' => 'Jumlah kunjungan', 'format' => 'int'],
                ['key' => 'percent', 'label' => '% dari total', 'format' => 'percent'],
            ],
            rows: array_map(fn (array $u) => ['unit' => $u['name'], 'total' => $u['total'], 'percent' => $percent($u['total'])], $data['by_unit']),
            total: ['unit' => 'Total', 'total' => $data['total'], 'percent' => $data['total'] > 0 ? 100.0 : null],
            summary: [
                ['label' => 'Jumlah kunjungan', 'value' => $data['total'], 'format' => 'int'],
                ['label' => 'Jumlah pasien berbeda (No. RM)', 'value' => $data['patients'], 'format' => 'int'],
                ...array_map(fn (array $p) => ['label' => 'Penjamin '.$p['name'], 'value' => $p['total'], 'format' => 'int'], $data['by_payer']),
                ...array_map(fn (array $s) => ['label' => 'Jenis kelamin '.mb_strtolower($s['label']), 'value' => $s['total'], 'format' => 'int'], $data['by_sex']),
            ],
            notes: [
                "{$visits['name']} ({$visits['unit']}): hitung baris impor dengan waktu_daftar di dalam periode, per kode_unit.",
                'Jenis kelamin diambil dari Indeks Pasien lewat no_rm (relasi baris impor ke data pasien).',
                'Pasien baru/lama dan rawat inap tidak ditampilkan: berkas impor kunjungan tidak memuat data itu.',
            ],
        );
    }

    private function importWaitTime(ImportStats $stats): ReportTable
    {
        $data = $stats->waitTimes();
        $wait = IndicatorCatalog::get('median_wait');

        return new ReportTable(
            title: 'Waktu tunggu poli & IGD (data impor)',
            columns: [
                ['key' => 'unit', 'label' => 'Unit', 'format' => 'text'],
                ['key' => 'count', 'label' => 'Kunjungan dengan waktu dilayani', 'format' => 'int'],
                ['key' => 'median', 'label' => 'Median (menit)', 'format' => 'number'],
                ['key' => 'average', 'label' => 'Rata-rata (menit)', 'format' => 'number'],
                ['key' => 'max', 'label' => 'Terlama (menit)', 'format' => 'int'],
            ],
            rows: array_map(fn (array $u) => ['unit' => $u['name'], 'count' => $u['count'], 'median' => $u['median'], 'average' => $u['average'], 'max' => $u['max']], $data['by_unit']),
            total: ['unit' => 'Semua poli & IGD', 'count' => $data['count'], 'median' => $data['median'], 'average' => $data['average'], 'max' => $data['max']],
            summary: [
                ['label' => 'Median waktu tunggu', 'value' => $data['median'], 'format' => 'minutes'],
                ['label' => 'Kunjungan menunggu lebih dari 60 menit', 'value' => $data['over_60'], 'format' => 'int'],
                ['label' => 'Baris tanpa waktu dilayani (tidak dihitung)', 'value' => $data['without_service_time'], 'format' => 'int'],
            ],
            notes: [
                "{$wait['name']} ({$wait['unit']}): urutkan (waktu_dilayani − waktu_daftar) semua baris yang punya waktu dilayani, ambil nilai tengahnya.".($wait['reference'] !== null ? " Nilai acuan: {$wait['reference']}." : ''),
            ],
        );
    }

    private function importTopDiagnoses(ImportStats $stats): ReportTable
    {
        $data = $stats->topDiagnoses();
        $top = IndicatorCatalog::get('top_diagnoses');
        $rows = [];

        foreach ($data['rows'] as $index => $r) {
            $rows[] = ['rank' => $index + 1, 'code' => $r['code'], 'description' => $r['description'], 'total' => $r['total'], 'percent' => $r['percent']];
        }

        return new ReportTable(
            title: '10 besar diagnosis (data impor)',
            columns: [
                ['key' => 'rank', 'label' => 'Peringkat', 'format' => 'int'],
                ['key' => 'code', 'label' => 'Kode', 'format' => 'text'],
                ['key' => 'description', 'label' => 'Diagnosis (daftar kode latihan)', 'format' => 'text'],
                ['key' => 'total', 'label' => 'Jumlah kasus', 'format' => 'int'],
                ['key' => 'percent', 'label' => '% dari semua diagnosis', 'format' => 'percent'],
            ],
            rows: $rows,
            total: ['rank' => null, 'code' => '', 'description' => 'Semua diagnosis', 'total' => $data['coded'], 'percent' => $data['coded'] > 0 ? 100.0 : null],
            summary: [['label' => 'Baris impor dengan kode diagnosis', 'value' => $data['coded'], 'format' => 'int']],
            notes: ["{$top['name']} ({$top['unit']}): hitung baris impor per kode_diagnosis, urutkan dari yang terbanyak."],
        );
    }

    private function visits(OperationalStats $stats): ReportTable
    {
        $data = $stats->visitSummary();
        $percent = fn (int $n) => $data['total'] > 0 ? round($n / $data['total'] * 100, 1) : null;

        return new ReportTable(
            title: 'Rekap kunjungan per unit',
            columns: [
                ['key' => 'unit', 'label' => 'Unit', 'format' => 'text'],
                ['key' => 'total', 'label' => 'Jumlah kunjungan', 'format' => 'int'],
                ['key' => 'new', 'label' => 'Pasien baru', 'format' => 'int'],
                ['key' => 'returning', 'label' => 'Pasien lama', 'format' => 'int'],
                ['key' => 'admitted', 'label' => 'Dirawat inap', 'format' => 'int'],
                ['key' => 'percent', 'label' => '% dari total', 'format' => 'percent'],
            ],
            rows: array_map(fn (array $u) => [
                'unit' => $u['name'],
                'total' => $u['total'],
                'new' => $u['new'],
                'returning' => $u['total'] - $u['new'],
                'admitted' => $u['admitted'],
                'percent' => $percent($u['total']),
            ], $data['by_unit']),
            total: [
                'unit' => 'Total',
                'total' => $data['total'],
                'new' => $data['new_patients'],
                'returning' => $data['returning'],
                'admitted' => $data['admitted'],
                'percent' => $data['total'] > 0 ? 100.0 : null,
            ],
            summary: [
                ['label' => 'Jumlah kunjungan', 'value' => $data['total'], 'format' => 'int'],
                ['label' => 'Kunjungan pasien baru', 'value' => $data['new_patients'], 'format' => 'int'],
                ...array_map(fn (array $p) => ['label' => 'Penjamin '.$p['name'], 'value' => $p['total'], 'format' => 'int'], $data['by_payer']),
                ['label' => 'Kunjungan batal (tidak dihitung)', 'value' => $data['cancelled'], 'format' => 'int'],
            ],
        );
    }

    private function waitTime(OperationalStats $stats): ReportTable
    {
        $data = $stats->waitTimes();

        return new ReportTable(
            title: 'Waktu tunggu poli & IGD (daftar sampai mulai dilayani)',
            columns: [
                ['key' => 'unit', 'label' => 'Unit', 'format' => 'text'],
                ['key' => 'count', 'label' => 'Kunjungan dilayani', 'format' => 'int'],
                ['key' => 'median', 'label' => 'Median (menit)', 'format' => 'number'],
                ['key' => 'average', 'label' => 'Rata-rata (menit)', 'format' => 'number'],
                ['key' => 'max', 'label' => 'Terlama (menit)', 'format' => 'int'],
            ],
            rows: array_map(fn (array $u) => [
                'unit' => $u['name'],
                'count' => $u['count'],
                'median' => $u['median'],
                'average' => $u['average'],
                'max' => $u['max'],
            ], $data['by_unit']),
            total: ['unit' => 'Semua poli & IGD', 'count' => $data['count'], 'median' => $data['median'], 'average' => $data['average'], 'max' => $data['max']],
            summary: [
                ['label' => 'Median waktu tunggu', 'value' => $data['median'], 'format' => 'minutes'],
                ['label' => 'Kunjungan menunggu lebih dari 60 menit', 'value' => $data['over_60'], 'format' => 'int'],
            ],
        );
    }

    private function bedIndicators(OperationalStats $stats): ReportTable
    {
        $d = $stats->bedIndicators();
        $row = fn (string $key, ?float $value, string $basis) => [
            'indicator' => IndicatorCatalog::get($key)['name'],
            'value' => $value,
            'unit' => IndicatorCatalog::get($key)['unit'],
            'basis' => $basis,
            'reference' => IndicatorCatalog::get($key)['reference'],
        ];

        $number = fn (int|float $n) => ReportTable::number((float) $n);

        return new ReportTable(
            title: 'Indikator pemakaian tempat tidur',
            columns: [
                ['key' => 'indicator', 'label' => 'Indikator', 'format' => 'text'],
                ['key' => 'value', 'label' => 'Nilai', 'format' => 'number'],
                ['key' => 'unit', 'label' => 'Satuan', 'format' => 'text'],
                ['key' => 'basis', 'label' => 'Perhitungan', 'format' => 'text'],
                ['key' => 'reference', 'label' => 'Nilai acuan', 'format' => 'text'],
            ],
            rows: [
                $row('bor', $d['bor'], "{$number($d['patient_days'])} hari perawatan ÷ ({$d['beds']} TT × {$d['days']} hari) × 100%"),
                $row('alos', $d['alos'], "{$number($d['los_days'])} hari dirawat ÷ {$d['discharges']} pasien keluar"),
                $row('bto', $d['bto'], "{$d['discharges']} pasien keluar ÷ {$d['beds']} TT".($d['bto'] !== null && $d['days'] > 0
                    ? ' (setara ±'.ReportTable::number($d['bto'] * 365 / $d['days'], 0).' kali per tahun)'
                    : '')),
                $row('toi', $d['toi'], "(({$d['beds']} TT × {$d['days']} hari) − {$number($d['patient_days'])} hari perawatan) ÷ {$d['discharges']} pasien keluar"),
            ],
            summary: [
                ['label' => 'Jumlah tempat tidur (TT)', 'value' => $d['beds'], 'format' => 'int'],
                ['label' => 'Jumlah hari periode', 'value' => $d['days'], 'format' => 'int'],
                ['label' => 'Hari perawatan', 'value' => $d['patient_days'], 'format' => 'int'],
                ['label' => 'Pasien keluar (pulang)', 'value' => $d['discharges'], 'format' => 'int'],
                ['label' => 'Jumlah lama dirawat pasien keluar', 'value' => $d['los_days'], 'format' => 'int'],
            ],
            notes: ['Hari perawatan dihitung per tanggal pasien menempati tempat tidur; tanggal pulang tidak dihitung, kecuali masuk dan pulang di hari yang sama (1 hari).'],
        );
    }

    private function topDiagnoses(OperationalStats $stats): ReportTable
    {
        $data = $stats->topDiagnoses();
        $rows = [];

        foreach ($data['rows'] as $index => $r) {
            $rows[] = ['rank' => $index + 1, 'code' => $r['code'], 'description' => $r['description'], 'total' => $r['total'], 'percent' => $r['percent']];
        }

        return new ReportTable(
            title: '10 besar diagnosis utama',
            columns: [
                ['key' => 'rank', 'label' => 'Peringkat', 'format' => 'int'],
                ['key' => 'code', 'label' => 'Kode', 'format' => 'text'],
                ['key' => 'description', 'label' => 'Diagnosis (daftar kode latihan)', 'format' => 'text'],
                ['key' => 'total', 'label' => 'Jumlah kasus', 'format' => 'int'],
                ['key' => 'percent', 'label' => '% dari semua diagnosis utama', 'format' => 'percent'],
            ],
            rows: $rows,
            total: ['rank' => null, 'code' => '', 'description' => 'Semua diagnosis utama', 'total' => $data['coded'], 'percent' => $data['coded'] > 0 ? 100.0 : null],
            summary: [['label' => 'RME final dengan diagnosis utama', 'value' => $data['coded'], 'format' => 'int']],
        );
    }

    private function revenue(OperationalStats $stats): ReportTable
    {
        $data = $stats->revenue();
        $columns = [['key' => 'payer', 'label' => 'Penjamin', 'format' => 'text']];
        foreach (PaymentMethod::cases() as $method) {
            $columns[] = ['key' => $method->value, 'label' => $method->label(), 'format' => 'money'];
        }
        $columns[] = ['key' => 'corrections', 'label' => 'Koreksi', 'format' => 'money'];
        $columns[] = ['key' => 'net', 'label' => 'Total bersih', 'format' => 'money'];

        $total = ['payer' => 'Total', ...$data['by_method'], 'corrections' => $data['corrections'], 'net' => $data['net']];

        return new ReportTable(
            title: 'Penerimaan kasir per penjamin dan cara bayar',
            columns: $columns,
            rows: array_map(fn (array $p) => ['payer' => $p['name'], ...$p['methods'], 'corrections' => $p['corrections'], 'net' => $p['net']], $data['by_payer']),
            total: $total,
            summary: [
                ['label' => 'Jumlah kuitansi', 'value' => $data['receipts'], 'format' => 'int'],
                ['label' => 'Penerimaan kotor', 'value' => $data['gross'], 'format' => 'money'],
                ['label' => 'Koreksi', 'value' => $data['corrections'], 'format' => 'money'],
                ['label' => 'Penerimaan bersih', 'value' => $data['net'], 'format' => 'money'],
            ],
        );
    }

    private function recordCompleteness(OperationalStats $stats): ReportTable
    {
        $data = $stats->recordCompleteness();
        $map = fn (string $label, array $r) => [
            'unit' => $label,
            'done' => $r['done'],
            'checked' => $r['checked'],
            'first_pass' => $r['first_pass'],
            'first_pass_percent' => $r['first_pass_percent'],
            'final' => $r['final'],
            'final_percent' => $r['final_percent'],
        ];

        return new ReportTable(
            title: 'Kelengkapan RME per unit',
            columns: [
                ['key' => 'unit', 'label' => 'Unit', 'format' => 'text'],
                ['key' => 'done', 'label' => 'Kunjungan selesai', 'format' => 'int'],
                ['key' => 'checked', 'label' => 'RME diperiksa', 'format' => 'int'],
                ['key' => 'first_pass', 'label' => 'Lengkap saat cek pertama', 'format' => 'int'],
                ['key' => 'first_pass_percent', 'label' => '% lengkap cek pertama', 'format' => 'percent'],
                ['key' => 'final', 'label' => 'RME final', 'format' => 'int'],
                ['key' => 'final_percent', 'label' => '% RME final', 'format' => 'percent'],
            ],
            rows: array_map(fn (array $u) => $map($u['name'], $u), $data['by_unit']),
            total: $map('Total', $data),
            summary: [
                ['label' => 'Kelengkapan RME saat cek pertama', 'value' => $data['first_pass_percent'], 'format' => 'percent'],
                ['label' => 'RME final', 'value' => $data['final_percent'], 'format' => 'percent'],
            ],
        );
    }
}
