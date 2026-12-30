<?php

namespace App\Lab\Quality;

/**
 * Isi bawaan mutu lab: tujuh indikator Bab 9.1, butir audit kelayakan Lampiran 1 (kalimat dipisah per titik koma),
 * daftar dokumen pengelolaan wajib (tafsiran dari Lampiran 1 aspek B, E, F dan Bab 8.2–8.3), dan templat survei.
 */
final class LabQualityDefaults
{
    /**
     * @var list<array{code: string, name: string, target_value: float, unit_label: string, target_text: string, source_text: string}>
     */
    public const INDICATORS = [
        ['code' => 'IML-1', 'name' => 'Ketersediaan dokumen pengelolaan wajib', 'target_value' => 100, 'unit_label' => '%', 'target_text' => '100% dokumen yang ditetapkan', 'source_text' => 'Daftar kendali dokumen'],
        ['code' => 'IML-2', 'name' => 'Kesesuaian alat dengan kebutuhan praktikum prioritas', 'target_value' => 80, 'unit_label' => '%', 'target_text' => 'Minimal 80% pada tahap awal; ditingkatkan bertahap', 'source_text' => 'Matriks alat-CPMK'],
        ['code' => 'IML-3', 'name' => 'Kesiapan alat sebelum praktikum', 'target_value' => 95, 'unit_label' => '%', 'target_text' => 'Minimal 95% alat terjadwal siap digunakan', 'source_text' => 'Checklist kesiapan'],
        ['code' => 'IML-4', 'name' => 'Pelaksanaan praktikum sesuai jadwal', 'target_value' => 90, 'unit_label' => '%', 'target_text' => 'Minimal 90% dari jadwal yang direncanakan', 'source_text' => 'Jadwal dan logbook'],
        ['code' => 'IML-5', 'name' => 'Pemeliharaan terencana', 'target_value' => 100, 'unit_label' => '%', 'target_text' => '100% kegiatan pemeliharaan terjadwal terlaksana atau ada alasan/RTL', 'source_text' => 'Log pemeliharaan'],
        ['code' => 'IML-6', 'name' => 'Evaluasi kepuasan pengguna', 'target_value' => 1, 'unit_label' => 'kali', 'target_text' => 'Minimal 1 kali per semester', 'source_text' => 'Survei dan laporan'],
        ['code' => 'IML-7', 'name' => 'Tindak lanjut temuan audit', 'target_value' => 100, 'unit_label' => '%', 'target_text' => '100% temuan memiliki PIC dan target penyelesaian', 'source_text' => 'Rencana tindak lanjut'],
    ];

    /**
     * Lampiran 1: aspek => [judul, butir pemeriksaan].
     *
     * @var array<string, array{0: string, 1: list<string>}>
     */
    public const AUDIT_ASPECTS = [
        'A' => ['Ruang dan prasarana', [
            'Ruang praktik memadai untuk jumlah peserta',
            'Tata letak memungkinkan pengawasan',
            'Sirkulasi aman',
            'Pencahayaan dan ventilasi memadai',
            'Listrik dan internet aman',
            'Area penyimpanan tersedia',
        ]],
        'B' => ['Organisasi dan SDM', [
            'SK pengelola tersedia',
            'Uraian tugas tersedia',
            'Kepala laboratorium ditetapkan',
            'Laboran/teknisi tersedia sesuai analisis beban kerja',
            'Pembimbing praktik ditetapkan',
        ]],
        'C' => ['Sarana dan inventaris', [
            'Daftar alat tersedia',
            'Alat sesuai kebutuhan CPMK',
            'Jumlah/rasio dihitung',
            'Kondisi alat dicatat',
            'Lokasi dan penanggung jawab alat ditetapkan',
        ]],
        'D' => ['Layanan dan pembelajaran', [
            'Jadwal praktikum tersedia',
            'Modul dan skenario tersedia',
            'Daftar hadir dan rubrik penilaian tersedia',
            'Logbook penggunaan tersedia',
        ]],
        'E' => ['Dokumen dan sistem informasi', [
            'Pedoman dan SOP tersedia',
            'Peminjaman/pengembalian tercatat',
            'Pemeliharaan tercatat',
            'Sistem informasi inventaris dan jadwal tersedia',
        ]],
        'F' => ['Keselamatan dan etika', [
            'APAR dan P3K tersedia sesuai kebutuhan',
            'Jalur evakuasi dan rambu tersedia',
            'Prosedur darurat tersedia',
            'Data simulasi digunakan',
            'Akses perangkat dikendalikan',
        ]],
        'G' => ['Evaluasi dan tindak lanjut', [
            'Evaluasi semester dilakukan',
            'Audit internal dilakukan',
            'Temuan memiliki PIC dan tenggat',
            'Tindak lanjut diverifikasi',
        ]],
    ];

    /**
     * @var list<array{code: string, title: string, type: string}>
     */
    public const REQUIRED_DOCUMENTS = [
        ['code' => 'DOK-LAB-001', 'title' => 'Pedoman Standar Minimal Laboratorium Administrasi Kesehatan', 'type' => 'policy'],
        ['code' => 'DOK-LAB-002', 'title' => 'SK Pengelola Laboratorium', 'type' => 'sk'],
        ['code' => 'DOK-LAB-003', 'title' => 'Uraian Tugas Pengelola Laboratorium', 'type' => 'job_description'],
        ['code' => 'DOK-LAB-004', 'title' => 'Tata Tertib Laboratorium', 'type' => 'policy'],
        ['code' => 'DOK-LAB-005', 'title' => 'SOP Peminjaman dan Pengembalian Alat', 'type' => 'sop'],
        ['code' => 'DOK-LAB-006', 'title' => 'SOP Pemeliharaan Alat dan Perangkat', 'type' => 'sop'],
        ['code' => 'DOK-LAB-007', 'title' => 'SOP Keselamatan dan Prosedur Darurat', 'type' => 'sop'],
        ['code' => 'DOK-LAB-008', 'title' => 'SOP Penggunaan Aplikasi dan Perlindungan Data Simulasi', 'type' => 'sop'],
    ];

    /**
     * @var list<array{key: string, text: string, type: string}>
     */
    public const SURVEY_QUESTIONS = [
        ['key' => 'q1', 'text' => 'Kebersihan dan kenyamanan ruang praktik', 'type' => 'scale'],
        ['key' => 'q2', 'text' => 'Kesiapan alat dan komputer saat praktikum', 'type' => 'scale'],
        ['key' => 'q3', 'text' => 'Kemudahan meminjam alat', 'type' => 'scale'],
        ['key' => 'q4', 'text' => 'Ketepatan jadwal praktikum', 'type' => 'scale'],
        ['key' => 'q5', 'text' => 'Bantuan dan keramahan laboran', 'type' => 'scale'],
        ['key' => 'q6', 'text' => 'Kemudahan memakai aplikasi SILAKES', 'type' => 'scale'],
        ['key' => 'q7', 'text' => 'Kejelasan tata tertib dan informasi keselamatan', 'type' => 'scale'],
        ['key' => 'q8', 'text' => 'Kepuasan keseluruhan terhadap layanan laboratorium', 'type' => 'scale'],
        ['key' => 'saran', 'text' => 'Saran untuk perbaikan layanan laboratorium', 'type' => 'text'],
    ];

    /** Label skala 1–5. */
    public const SCALE = [1 => 'Sangat tidak puas', 2 => 'Tidak puas', 3 => 'Cukup', 4 => 'Puas', 5 => 'Sangat puas'];

    public static function aspectTitle(string $aspect): string
    {
        return self::AUDIT_ASPECTS[$aspect][0] ?? $aspect;
    }
}
