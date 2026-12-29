<?php

namespace App\Simulation\Hr;

use App\Enums\HrRequestStatus;
use App\Models\Simulation\SimLeaveRequest;
use App\Models\Simulation\SimOvertimeRequest;
use App\Models\Simulation\SimServiceUnit;
use App\Simulation\Finance\FinanceReportSection;
use App\Simulation\Finance\FinanceReportTable;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Laporan SDM U-05A dalam bentuk tabel yang sama dengan laporan keuangan (layar = cetak = ekspor):
 * - rekap hadir, cuti, dan lembur per periode (keluaran "Kehadiran, cuti, dan lembur");
 * - laporan SDM per periode (keluaran "Dasbor ketenagaan").
 */
class HrReports
{
    public function __construct(
        private AttendanceBook $attendance,
        private HrDashboard $dashboard,
    ) {}

    public function attendance(CarbonInterface $from, CarbonInterface $to, HrSettings $settings, ?int $unitId = null, ?CarbonInterface $now = null): FinanceReportTable
    {
        $from = CarbonImmutable::parse($from->format('Y-m-d'));
        $to = CarbonImmutable::parse($to->format('Y-m-d'));
        $unit = $unitId !== null ? SimServiceUnit::query()->find($unitId) : null;
        $inUnit = fn ($query) => $query->when($unitId !== null, fn ($q) => $q->whereHas('employee', fn ($e) => $e->withTrashed()->where('sim_service_unit_id', $unitId)));

        $recap = $this->attendance->recap($from, $to, $settings, $unitId, $now);
        $rows = [];
        $total = array_fill(0, 7, 0);
        $hours = 0.0;
        $amount = 0.0;

        foreach ($recap as $row) {
            $rows[] = [
                $row->employee->employee_number, $row->employee->name, $row->employee->serviceUnit->name ?? '–', $row->employee->profession,
                $row->scheduled, $row->present, $row->late, $row->early, $row->incomplete, $row->absent, $row->leaveDays,
                round($row->overtimeHours, 2), round($row->overtimeAmount, 2),
            ];
            foreach ([$row->scheduled, $row->present, $row->late, $row->early, $row->incomplete, $row->absent, $row->leaveDays] as $i => $value) {
                $total[$i] += $value;
            }
            $hours += $row->overtimeHours;
            $amount += $row->overtimeAmount;
        }

        $leaves = SimLeaveRequest::query()->with('employee')->tap($inUnit)
            ->whereDate('start_date', '<=', $to->toDateString())->whereDate('end_date', '>=', $from->toDateString())
            ->orderBy('start_date')->orderBy('leave_number')->get();

        $overtime = SimOvertimeRequest::query()->with(['employee', 'recap'])->tap($inUnit)
            ->whereDate('work_date', '>=', $from->toDateString())->whereDate('work_date', '<=', $to->toDateString())
            ->orderBy('work_date')->orderBy('overtime_number')->get();

        return new FinanceReportTable(
            'kehadiran',
            'Rekap Hadir, Cuti, dan Lembur',
            'Kehadiran dicocokkan dengan jadwal dinas (hanya shift yang sudah selesai), hari cuti disetujui di dalam periode, dan lembur disetujui beserta biayanya (jam × tarif lembur fiktif yang dibekukan saat disetujui).',
            [
                'Periode' => $from->translatedFormat('d M Y').' – '.$to->translatedFormat('d M Y'),
                'Unit' => $unit->name ?? 'Semua unit',
                'Toleransi terlambat' => $settings->lateToleranceMinutes.' menit',
            ],
            [
                new FinanceReportSection(
                    'Rekap per pegawai',
                    ['No. pegawai', 'Nama', 'Unit', 'Profesi', 'Jadwal', 'Hadir', 'Terlambat', 'Pulang cepat', 'Presensi tidak lengkap', 'Tidak hadir', 'Hari cuti', 'Jam lembur', 'Biaya lembur'],
                    $rows,
                    money: [12],
                    footer: $rows === [] ? null : ['Jumlah', '', '', '', ...$total, round($hours, 2), round($amount, 2)],
                    empty: 'Tidak ada jadwal, cuti, atau lembur pada periode ini.',
                ),
                new FinanceReportSection(
                    'Cuti',
                    ['Nomor', 'Pegawai', 'Jenis', 'Mulai', 'Selesai', 'Hari', 'Status', 'Diputuskan'],
                    array_values($leaves->map(fn (SimLeaveRequest $leave) => [
                        $leave->leave_number, $leave->employee->employee_number.' '.$leave->employee->name, $leave->leave_type->label(),
                        $leave->start_date->translatedFormat('d M Y'), $leave->end_date->translatedFormat('d M Y'), $leave->days,
                        $leave->status->label(), $leave->decided_at?->translatedFormat('d M Y H:i') ?? '–',
                    ])->all()),
                    empty: 'Tidak ada pengajuan cuti pada periode ini.',
                ),
                new FinanceReportSection(
                    'Lembur',
                    ['Nomor', 'Pegawai', 'Tanggal', 'Jam', 'Lama (jam)', 'Status', 'Biaya', 'Rekap'],
                    array_values($overtime->map(fn (SimOvertimeRequest $request) => [
                        $request->overtime_number, $request->employee->employee_number.' '.$request->employee->name, $request->work_date->translatedFormat('d M Y'),
                        $request->timeRange(), (float) $request->hours, $request->status->label(),
                        $request->status === HrRequestStatus::Approved ? (float) $request->amount : null,
                        $request->recap->recap_number ?? ($request->status === HrRequestStatus::Approved ? 'belum diteruskan' : '–'),
                    ])->all()),
                    money: [6],
                    empty: 'Tidak ada pengajuan lembur pada periode ini.',
                ),
            ],
            'rekap-sdm',
        );
    }

    /**
     * Laporan SDM per periode (bulan), dari angka dasbor ketenagaan.
     */
    public function monthly(CarbonInterface $month, HrSettings $settings, ?CarbonInterface $now = null): FinanceReportTable
    {
        $data = $this->dashboard->for($month, $settings, $now);
        $start = $data['period']['start'];

        $spread = [];
        foreach ($data['employees']['units'] as $unit) {
            foreach ($unit['professions'] as $profession => $count) {
                $spread[] = [$unit['unit'], $profession, $count];
            }
        }

        $attendance = $data['attendance'];
        $leave = $data['leave'];
        $documents = $data['documents'];
        $cycle = $data['lifecycle'];

        return new FinanceReportTable(
            'bulanan',
            'Laporan SDM per Periode',
            'Rekap sebaran pegawai, kebutuhan dan kekurangan tenaga, cuti, kehadiran, dokumen yang memerlukan tindak lanjut (keluaran Dasbor Ketenagaan), dan siklus pegawai (pengembangan U-05A).',
            [
                'Periode' => $start->translatedFormat('F Y'),
                'Sebaran & dokumen' => 'keadaan per '.now()->translatedFormat('d M Y'),
                'Kebutuhan tenaga' => 'lembar ABK final terbaru per unit dan profesi',
            ],
            [
                new FinanceReportSection(
                    'Sebaran pegawai aktif per unit dan profesi',
                    ['Unit', 'Profesi', 'Pegawai aktif'],
                    $spread,
                    footer: $spread === [] ? null : ['Jumlah', $data['employees']['inactive'].' pegawai tidak aktif tidak dihitung', $data['employees']['active']],
                ),
                new FinanceReportSection(
                    'Kebutuhan dan kekurangan tenaga',
                    ['Unit', 'Profesi', 'Lembar ABK', 'Kebutuhan', 'Tersedia (saat final)', 'Selisih', 'Pegawai aktif saat ini'],
                    array_map(fn (array $row) => [
                        $row['unit'], $row['profession'], $row['analysis']->analysis_number.' ('.$row['analysis']->year.')',
                        $row['required'], $row['available'], $row['gap'] < 0 ? $row['gap'].' (kurang)' : ($row['gap'] > 0 ? '+'.$row['gap'].' (lebih)' : '0 (cukup)'), $row['current'],
                    ], $data['workforce']),
                    empty: 'Belum ada lembar ABK final. Susun dan finalisasi di menu Analisis Beban Kerja.',
                ),
                new FinanceReportSection(
                    'Pegawai aktif per jenis hubungan kerja',
                    ['Jenis hubungan kerja', 'Pegawai aktif'],
                    array_map(fn (string $label, int $count) => [$label, $count], array_keys($data['employees']['employment']), $data['employees']['employment']),
                ),
                new FinanceReportSection(
                    'Dokumen yang memerlukan tindak lanjut',
                    ['Keterangan', 'Jumlah'],
                    [
                        ['Kedaluwarsa', $documents['expired']],
                        ['Segera berakhir (≤ '.$settings->reminderDays.' hari)', $documents['expiring']],
                        ['Menunggu verifikasi', $documents['pending']],
                        ['Pegawai aktif dengan dokumen wajib belum ada', $documents['missing']],
                    ],
                ),
                new FinanceReportSection(
                    'Cuti',
                    ['Keterangan', 'Jumlah'],
                    [
                        ['Pengajuan menunggu persetujuan', $leave['submitted']],
                        ['Pengajuan disetujui', $leave['approved']],
                        ['Pengajuan ditolak', $leave['rejected']],
                        ['Hari cuti disetujui dalam bulan ini', $leave['approved_days']],
                        ...array_map(fn (string $label, int $days) => ['· '.$label.' (hari)', $days], array_keys($leave['by_type']), $leave['by_type']),
                    ],
                ),
                new FinanceReportSection(
                    'Kehadiran (shift yang sudah selesai)',
                    ['Keterangan', 'Jumlah'],
                    [
                        ['Jadwal', $attendance['scheduled']],
                        ['Hadir', $attendance['present']],
                        ['Terlambat', $attendance['late']],
                        ['Pulang cepat', $attendance['early']],
                        ['Presensi tidak lengkap', $attendance['incomplete']],
                        ['Tidak hadir', $attendance['absent']],
                        ['Cuti', $attendance['on_leave']],
                        ['Persen hadir (hadir ÷ (jadwal − cuti))', $attendance['rate'] === null ? '–' : angka($attendance['rate']).'%'],
                    ],
                ),
                new FinanceReportSection(
                    'Siklus pegawai',
                    ['Keterangan', 'Jumlah'],
                    [
                        ['Lowongan terbuka (permintaan tenaga)', $cycle['open_requests']],
                        ['Pelamar pada lowongan terbuka', $cycle['applicants']],
                        ['Pegawai baru mulai kerja dalam bulan ini', $cycle['new_hires']],
                        ['Pegawai dalam masa orientasi', $cycle['in_orientation']],
                        ['SPK berlaku', $cycle['spk']['valid']],
                        ['SPK segera berakhir (≤ '.$settings->reminderDays.' hari)', $cycle['spk']['expiring']],
                        ['Tenaga kesehatan tanpa SPK berlaku', $cycle['spk']['missing']],
                        ['Rata-rata jam pelatihan 12 bulan (jam)', angka($cycle['training_average'], 1)],
                        ...array_map(fn (string $label, int $count) => ['Predikat kinerja terakhir · '.$label, $count], array_keys($cycle['ratings']), $cycle['ratings']),
                        ['Mutasi berlaku dalam bulan ini', $cycle['transfers']],
                        ['Pegawai keluar (hari kerja terakhir dalam bulan ini)', $cycle['leavers']],
                        ['Pegawai aktif awal bulan', $cycle['active_start']],
                        ['Pegawai aktif akhir bulan', $cycle['active_end']],
                        ['Angka pergantian pegawai (keluar ÷ rata-rata pegawai aktif × 100)', $cycle['turnover'] === null ? '–' : angka($cycle['turnover'], 2).'%'],
                    ],
                ),
            ],
            'laporan-sdm',
        );
    }
}
