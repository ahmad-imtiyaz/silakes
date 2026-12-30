<?php

namespace App\Support;

use App\Enums\AppRole;

/**
 * Menu sidebar per peran aplikasi. Hanya halaman yang sudah jadi yang dicantumkan
 * (AGENT.md §2.9: jangan tampilkan halaman setengah jadi).
 */
final class Navigation
{
    /**
     * @return list<array{label: string, route: string, icon: string, active: string}>
     */
    public static function for(AppRole $role): array
    {
        return match ($role) {
            AppRole::Mahasiswa => [
                ['label' => 'Beranda', 'route' => 'student.home', 'icon' => 'home', 'active' => 'student.home'],
                ['label' => 'Praktikum', 'route' => 'student.practicum.index', 'icon' => 'beaker', 'active' => 'student.practicum.*'],
                ['label' => 'Nilai', 'route' => 'student.grades', 'icon' => 'academic-cap', 'active' => 'student.grades'],
                ['label' => 'Pinjam Alat', 'route' => 'student.loans', 'icon' => 'hand-raised', 'active' => 'student.loans'],
                ['label' => 'Survei Layanan Lab', 'route' => 'student.surveys', 'icon' => 'chat-bubble-left-right', 'active' => 'student.surveys'],
                ['label' => 'Lapor Kerusakan', 'route' => 'damage.report', 'icon' => 'exclamation-triangle', 'active' => 'damage.report'],
            ],
            AppRole::Dosen => [
                ['label' => 'Beranda', 'route' => 'lecturer.home', 'icon' => 'home', 'active' => 'lecturer.home'],
                ['label' => 'Kelas', 'route' => 'lecturer.classes.index', 'icon' => 'user-group', 'active' => 'lecturer.classes.*'],
                ['label' => 'Sesi Praktikum', 'route' => 'lecturer.sessions.index', 'icon' => 'calendar-days', 'active' => 'lecturer.sessions.*'],
                ['label' => 'Pantau Sesi', 'route' => 'lecturer.monitor.index', 'icon' => 'signal', 'active' => 'lecturer.monitor.*'],
                ['label' => 'Skenario', 'route' => 'lecturer.scenarios.index', 'icon' => 'document-text', 'active' => 'lecturer.scenarios.*'],
                ['label' => 'Templat Rubrik', 'route' => 'lecturer.rubrics.index', 'icon' => 'clipboard-document-list', 'active' => 'lecturer.rubrics.*'],
                ['label' => 'Penilaian', 'route' => 'lecturer.grading.index', 'icon' => 'clipboard-document-check', 'active' => 'lecturer.grading.*'],
                ['label' => 'Pemakaian Ruang', 'route' => 'lecturer.bookings', 'icon' => 'building-office-2', 'active' => 'lecturer.bookings'],
                ['label' => 'Pinjam Alat', 'route' => 'lecturer.loans', 'icon' => 'hand-raised', 'active' => 'lecturer.loans'],
                ['label' => 'Logbook Lab', 'route' => 'lecturer.logbook', 'icon' => 'book-open', 'active' => 'lecturer.logbook'],
                ['label' => 'Survei Layanan Lab', 'route' => 'lecturer.surveys', 'icon' => 'chat-bubble-left-right', 'active' => 'lecturer.surveys'],
                ['label' => 'Lapor Kerusakan', 'route' => 'damage.report', 'icon' => 'exclamation-triangle', 'active' => 'damage.report'],
                ['label' => 'Data Induk', 'route' => 'lecturer.academic', 'icon' => 'circle-stack', 'active' => 'lecturer.academic'],
            ],
            AppRole::Laboran => [
                ['label' => 'Beranda', 'route' => 'lab.home', 'icon' => 'home', 'active' => 'lab.home'],
                ['label' => 'Jadwal Ruang', 'route' => 'lab.schedule', 'icon' => 'calendar-days', 'active' => 'lab.schedule'],
                ['label' => 'Inventaris', 'route' => 'lab.inventory.index', 'icon' => 'computer-desktop', 'active' => 'lab.inventory.*'],
                ['label' => 'Peminjaman', 'route' => 'lab.loans', 'icon' => 'hand-raised', 'active' => 'lab.loans'],
                ['label' => 'Kerusakan', 'route' => 'lab.damage', 'icon' => 'exclamation-triangle', 'active' => 'lab.damage'],
                ['label' => 'Pemeliharaan', 'route' => 'lab.maintenance', 'icon' => 'wrench-screwdriver', 'active' => 'lab.maintenance'],
                ['label' => 'Checklist', 'route' => 'lab.checklist', 'icon' => 'clipboard-document-check', 'active' => 'lab.checklist'],
                ['label' => 'Logbook', 'route' => 'lab.logbook', 'icon' => 'book-open', 'active' => 'lab.logbook'],
                ['label' => 'Laporan Kegiatan', 'route' => 'lab.report', 'icon' => 'document-chart-bar', 'active' => 'lab.report'],
                ['label' => 'RTL Saya', 'route' => 'lab.actions', 'icon' => 'clipboard-document-list', 'active' => 'lab.actions'],
                ['label' => 'Dokumen Lab', 'route' => 'lab.documents', 'icon' => 'document-text', 'active' => 'lab.documents'],
                ['label' => 'Data Induk', 'route' => 'lab.academic', 'icon' => 'circle-stack', 'active' => 'lab.academic'],
            ],
            AppRole::KepalaLab => [
                ['label' => 'Beranda', 'route' => 'admin.home', 'icon' => 'home', 'active' => 'admin.home'],
                ['label' => 'Pengguna', 'route' => 'admin.users.index', 'icon' => 'users', 'active' => 'admin.users.*'],
                ['label' => 'Kelas', 'route' => 'admin.classes.index', 'icon' => 'user-group', 'active' => 'admin.classes.*'],
                ['label' => 'Jadwal Ruang', 'route' => 'admin.schedule', 'icon' => 'calendar-days', 'active' => 'admin.schedule'],
                ['label' => 'Inventaris', 'route' => 'admin.inventory.index', 'icon' => 'computer-desktop', 'active' => 'admin.inventory.*'],
                ['label' => 'Peminjaman', 'route' => 'admin.loans', 'icon' => 'hand-raised', 'active' => 'admin.loans'],
                ['label' => 'Kerusakan', 'route' => 'admin.damage', 'icon' => 'exclamation-triangle', 'active' => 'admin.damage'],
                ['label' => 'Pemeliharaan', 'route' => 'admin.maintenance', 'icon' => 'wrench-screwdriver', 'active' => 'admin.maintenance'],
                ['label' => 'Checklist', 'route' => 'admin.checklist', 'icon' => 'clipboard-document-check', 'active' => 'admin.checklist'],
                ['label' => 'Logbook', 'route' => 'admin.logbook', 'icon' => 'book-open', 'active' => 'admin.logbook'],
                ['label' => 'Laporan', 'route' => 'admin.report', 'icon' => 'document-chart-bar', 'active' => 'admin.report*'],
                ['label' => 'Indikator Mutu Lab', 'route' => 'admin.quality.indicators', 'icon' => 'presentation-chart-line', 'active' => 'admin.quality.indicators*'],
                ['label' => 'Audit Kelayakan', 'route' => 'admin.quality.audits', 'icon' => 'clipboard-document-check', 'active' => 'admin.quality.audit*'],
                ['label' => 'RTL Temuan', 'route' => 'admin.quality.actions', 'icon' => 'clipboard-document-list', 'active' => 'admin.quality.actions*'],
                ['label' => 'Survei Kepuasan', 'route' => 'admin.quality.surveys', 'icon' => 'chat-bubble-left-right', 'active' => 'admin.quality.survey*'],
                ['label' => 'Dokumen Terkendali', 'route' => 'admin.quality.documents', 'icon' => 'document-text', 'active' => 'admin.quality.documents*'],
                ['label' => 'Data Induk', 'route' => 'admin.academic', 'icon' => 'circle-stack', 'active' => 'admin.academic'],
                ['label' => 'Tampilan', 'route' => 'admin.appearance', 'icon' => 'photo', 'active' => 'admin.appearance'],
                ['label' => 'Galeri', 'route' => 'admin.gallery', 'icon' => 'film', 'active' => 'admin.gallery'],
                ['label' => 'Cadangan & Pemulihan', 'route' => 'admin.backups.index', 'icon' => 'archive-box-arrow-down', 'active' => 'admin.backups.*'],
            ],
        };
    }
}
