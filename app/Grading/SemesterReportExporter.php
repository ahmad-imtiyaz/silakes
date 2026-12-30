<?php

namespace App\Grading;

use App\Support\SheetDownload;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Ekspor laporan semester ke .xlsx (lima lembar). Semua angka dibaca dari `SemesterReport`, sama dengan
 * layar dan cetak. Bukan data simulasi, jadi tanpa label simulasi.
 */
final class SemesterReportExporter
{
    /**
     * @return list<list<string|int|float|null>>
     */
    public static function summaryLines(SemesterReport $report): array
    {
        $s = $report->summary;

        return [
            ['Laporan semester praktikum laboratorium'],
            ['Semester', $report->term->name],
            ['Periode', $report->period()],
            ['Diunduh', now()->translatedFormat('d M Y H:i')],
            [],
            ['Ringkasan', 'Nilai'],
            ['Mata kuliah dengan kelas praktikum', $s['courses']],
            ['Kelas praktikum', $s['classes']],
            ['Mahasiswa', $s['students']],
            ['Dosen', $s['lecturers']],
            ['Skenario dipakai', $s['scenarios']],
            ['Sesi terlaksana', $s['sessions_held']],
            ['Sesi terencana', $s['sessions_planned']],
            ['Rata-rata kehadiran (%)', $s['attendance']],
            ['Hasil kerja dinilai', $s['graded']],
            ['Hasil kerja seluruhnya', $s['submissions']],
            ['Rata-rata nilai praktikum', $s['average']],
            [],
            ['Sesi terlaksana = berstatus Ditutup atau Dinilai. Kehadiran = Σ presensi ÷ Σ (mahasiswa kelas × sesi terlaksana) × 100%.'],
            ['Nilai praktikum = rata-rata nilai sesi yang dinilai per mahasiswa per kelas, tanpa bobot. Rata-rata CPMK = rata-rata pasangan (mahasiswa, sesi) pada sesi yang skenarionya menautkan CPMK itu.'],
        ];
    }

    /**
     * @return list<list<string|int|float|null>>
     */
    public static function courseLines(SemesterReport $report): array
    {
        $lines = [
            ['Per mata kuliah · '.$report->term->name],
            ['Kode', 'Mata kuliah', 'Kelas', 'Dosen', 'Mahasiswa', 'Sesi terlaksana', 'Kehadiran (%)', 'Hasil kerja dinilai', 'Hasil kerja seluruhnya', 'Rata-rata', 'Terendah', 'Tertinggi'],
        ];

        foreach ($report->courses as $row) {
            $lines[] = [
                $row['course']->code, $row['course']->name, implode(', ', $row['classes']), implode(', ', $row['lecturers']),
                $row['students'], $row['sessions_held'], $row['attendance'], $row['graded'], $row['submissions'],
                $row['average'], $row['min'], $row['max'],
            ];
        }

        return $lines;
    }

    /**
     * @return list<list<string|int|float|null>>
     */
    public static function cpmkLines(SemesterReport $report): array
    {
        $lines = [
            ['Capaian per CPMK · '.$report->term->name],
            ['Kode MK', 'Mata kuliah', 'Kode CPMK', 'Deskripsi', 'Sesi terkait', 'Mahasiswa dinilai', 'Rata-rata', 'Keterangan'],
        ];

        foreach ($report->cpmks as $group) {
            foreach ($group['rows'] as $row) {
                $lines[] = [
                    $group['course']->code, $group['course']->name, $row['cpmk']->code, $row['cpmk']->description,
                    $row['sessions'], $row['students'], $row['average'], self::cpmkNote($row),
                ];
            }
        }

        return $lines;
    }

    /**
     * @param  array{sessions: int, entries: int}  $row
     */
    public static function cpmkNote(array $row): string
    {
        return match (true) {
            $row['sessions'] === 0 => 'Belum dilatih',
            $row['entries'] === 0 => 'Belum ada nilai',
            default => '',
        };
    }

    /**
     * @return list<list<string|int|float|null>>
     */
    public static function unitLines(SemesterReport $report): array
    {
        $lines = [
            ['Unit praktik yang dipakai · '.$report->term->name],
            ['Kode', 'Unit', 'Sesi terlaksana', 'Kehadiran mahasiswa'],
        ];

        foreach ($report->units as $row) {
            $lines[] = [$row['unit']->code, $row['unit']->name, $row['sessions'], $row['attendance']];
        }

        $lines[] = [];
        $lines[] = ['Sesi lintas unit dihitung di setiap unitnya.'];

        return $lines;
    }

    /**
     * @return list<list<string|int|float|null>>
     */
    public static function labLines(SemesterReport $report): array
    {
        $r = $report->lab;

        $lines = [
            ['Ringkasan kegiatan lab · '.$r->label().' (hitungan laporan kegiatan lab: sesi yang sedang berjalan ikut dihitung terlaksana)'],
            ['Butir', 'Jumlah'],
            ['Sesi dijadwalkan', $r->get('sessions.planned')],
            ['Sesi terlaksana', $r->get('sessions.held')],
            ['Kehadiran mahasiswa', $r->get('sessions.attendance')],
            ['Pemesanan ruang di luar praktikum disetujui', $r->get('bookings.approved')],
            ['Sesi dengan checklist kesiapan', $r->get('checklists.readiness')],
            ['Sesi dengan checklist penutupan', $r->get('checklists.closing')],
            ['Pemeriksaan K3 ruang', $r->get('checklists.k3')],
            ['Isian logbook', $r->get('logbook.entries')],
            ['Isian logbook diparaf', $r->get('logbook.signed')],
            ['Permintaan peminjaman alat', $r->get('loans.requested')],
            ['Peminjaman dikembalikan', $r->get('loans.returned')],
            ['Laporan kerusakan masuk', $r->get('damage.reported')],
            ['Kerusakan selesai ditangani', $r->get('damage.resolved')],
            ['Pemeliharaan berkala terlaksana', $r->get('maintenance.routine')],
            ['Perbaikan', $r->get('maintenance.repair')],
            ['Biaya pemeliharaan tercatat (Rp)', $r->get('maintenance.cost')],
            [],
            ['Ruang', 'Sesi praktikum', 'Pemesanan disetujui', 'Total jam'],
        ];

        foreach ($r->get('rooms') as $room) {
            $lines[] = [$room['name'], $room['sessions'], $room['bookings'], (float) $room['hours']];
        }

        return $lines;
    }

    /**
     * @return list<list<string|int|float|null>>
     */
    public static function qualityLines(SemesterReport $report): array
    {
        $q = $report->quality;
        $lines = [
            ['Mutu laboratorium · '.$report->term->name.' · '.($q['snapshot'] ? 'capaian ditetapkan '.$q['snapshot']->set_at->translatedFormat('d M Y') : 'capaian belum ditetapkan (dihitung langsung)')],
            ['No.', 'Indikator (Bab 9.1)', 'Target', 'Capaian', 'Pembilang', 'Penyebut', 'Status'],
        ];
        foreach ($q['rows'] as $row) {
            $lines[] = [$row['indicator']->position, $row['indicator']->name, $row['indicator']->target_text, $row['result']->result,
                $row['result']->numerator, $row['result']->denominator, $row['result']->outcome->label()];
        }
        $lines[] = [];
        $lines[] = ['Audit kelayakan', 'Tanggal', 'Status', '% sesuai', 'Butir belum sesuai'];
        foreach ($q['audits'] as $a) {
            $lines[] = [$a['number'], $a['audited_on'], $a['status'], $a['percent'], $a['nonconforming']];
        }
        $lines[] = [];
        $lines[] = ['RTL', 'Total', 'Selesai', 'Menunggu verifikasi', 'Terbuka', 'Lewat target'];
        $lines[] = ['Semester ini', $q['actions']['total'], $q['actions']['done'], $q['actions']['awaiting'], $q['actions']['open'], $q['actions']['overdue']];
        $lines[] = [];
        $lines[] = ['Survei kepuasan', 'Status', 'Jawaban', 'Rata-rata (1–5)'];
        foreach ($q['surveys'] as $sv) {
            $lines[] = [$sv['title'], $sv['status'], $sv['responses'], $sv['average']];
        }
        $lines[] = [];
        $lines[] = ['Dokumen wajib berlaku', $q['documents']['active'].' dari '.$q['documents']['required']];

        return $lines;
    }

    public static function xlsx(SemesterReport $report): BinaryFileResponse
    {
        $lab = self::labLines($report);

        return SheetDownload::xlsx([
            'Ringkasan' => ['lines' => self::summaryLines($report), 'bold' => [5]],
            'Mata kuliah' => ['lines' => self::courseLines($report), 'bold' => [1]],
            'CPMK' => ['lines' => self::cpmkLines($report), 'bold' => [1]],
            'Unit praktik' => ['lines' => self::unitLines($report), 'bold' => [1]],
            'Kegiatan lab' => ['lines' => $lab, 'bold' => [1, 19]],
            ...($report->quality === [] ? [] : ['Mutu lab' => ['lines' => self::qualityLines($report), 'bold' => [1, 2]]]),
        ], $report->fileName('xlsx'));
    }
}
