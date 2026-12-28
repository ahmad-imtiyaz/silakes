<?php

namespace App\Simulation\Datasets;

/**
 * Data SDM U-05A untuk paket RSU Sehat Bersama (rancangan docs/erd/13-u05a-sdm.md).
 * Semua pegawai, nomor dokumen, dan angka beban kerja FIKTIF.
 *
 * Bukti praktik "bandingkan kebutuhan tenaga dengan pegawai aktif": kasus ABK perekam medis di Unit
 * Rekam Medis menghasilkan kebutuhan 5,00 orang (pola ABK Kes), sedangkan perekam medis aktif hanya 3
 * (PGW-022 tidak aktif karena tugas belajar) → kurang 2. Uraian jabatan Perekam Medis Pelaksana belum
 * ada (disusun mahasiswa); contoh lengkap yang sudah disetujui: Perawat Pelaksana IGD.
 *
 * Jebakan expired_license: SIP perawat IGD Fitri Handayani (PGW-017) sudah kedaluwarsa 10 hari, tetapi ia
 * masih terjadwal. Jebakan leave_conflict: cuti Hadi Susanto (PGW-018) sudah disetujui, tetapi jadwalnya
 * belum diperbarui. Bukti praktik cuti: cuti tahunan 2 hari Bagus Prakoso (PGW-014) menunggu persetujuan,
 * dengan 2 shift Malam pada tanggal itu.
 *
 * Tanggal ditulis relatif terhadap saat data workspace dimuat: dokumen (issued_days_ago, expires_in_days),
 * jadwal dinas 4 minggu (day = selisih hari dari tanggal muat, -14 sampai +13), cuti (start_day/end_day),
 * presensi tiruan (dibuat untuk shift yang sudah dimulai), dan lembur (bulan lalu / hari ke-n dari tanggal muat).
 */
final class RsuHrData
{
    /** Jadwal dinas: 2 minggu sebelum sampai 2 minggu sesudah tanggal muat (28 hari). */
    public const ROSTER_FROM_DAY = -14;

    public const ROSTER_DAYS = 28;

    /** Perawat IGD (7 orang, 6 bertugas per hari: 2 Pagi, 2 Siang, 2 Malam, 1 libur bergilir). */
    private const IGD_NURSES = ['PGW-013', 'PGW-014', 'PGW-015', 'PGW-016', 'PGW-017', 'PGW-018', 'PGW-019'];

    private const NURSE_PATTERN = ['P', 'P', 'S', 'S', 'M', 'M', null];

    /** Dokter jaga IGD (3 orang, satu per shift, urutan Pagi → Malam → Siang agar tidak sambung Malam → Pagi). */
    private const IGD_DOCTORS = ['PGW-005', 'PGW-011', 'PGW-012'];

    /**
     * Perekam medis yang dijadwalkan di Unit Rekam Medis (Pagi/Siang bergantian). PGW-021 belum dijadwalkan
     * karena SIP-nya masih menunggu verifikasi; PGW-022 tidak aktif.
     */
    private const RM_STAFF = ['PGW-008', 'PGW-020'];

    /** Contoh daftar kekosongan: shift Malam IGD hari ke-2 sengaja kurang satu perawat. */
    private const VACANCY = ['day' => 2, 'unit' => 'IGD', 'shift' => 'M', 'employee' => 'PGW-016'];

    /** Profesi yang wajib STR & SIP. */
    private const LICENSED = ['Dokter umum', 'Dokter spesialis anak', 'Dokter spesialis penyakit dalam', 'Perawat', 'Perekam medis', 'Analis laboratorium', 'Radiografer', 'Apoteker', 'Tenaga teknis kefarmasian'];

    /** Tarif lembur per jam (fiktif, penyederhanaan latihan biaya; bukan rumus upah lembur resmi). */
    private const OVERTIME_RATES = [
        'Dokter umum' => 100000, 'Dokter spesialis anak' => 150000, 'Dokter spesialis penyakit dalam' => 150000,
        'Perawat' => 35000, 'Perekam medis' => 30000, 'Analis laboratorium' => 35000, 'Radiografer' => 35000,
        'Apoteker' => 50000, 'Tenaga teknis kefarmasian' => 25000, 'Administrasi keuangan' => 25000,
    ];

    /**
     * Pegawai fiktif. PGW-001 sampai PGW-010 sama dengan Tahap 1 (dipakai jadwal dokter & kunjungan).
     *
     * @return list<array<string, mixed>>
     */
    public static function employees(): array
    {
        $rows = [
            // [nomor, unit, nama, profesi, jabatan, hubungan kerja, mulai kerja, aktif, pusat biaya khusus]
            ['PGW-001', 'POLI-UMUM', 'dr. Andika Pratama (fiktif)', 'Dokter umum', 'Dokter Poli Umum', 'permanent', '2017-03-01'],
            ['PGW-002', 'POLI-UMUM', 'dr. Ratna Kusuma (fiktif)', 'Dokter umum', 'Dokter Poli Umum', 'permanent', '2019-08-01'],
            ['PGW-003', 'POLI-ANAK', 'dr. Bayu Saputra, Sp.A (fiktif)', 'Dokter spesialis anak', 'Dokter Poli Anak', 'partner', '2020-01-15'],
            ['PGW-004', 'POLI-PD', 'dr. Lestari Wulan, Sp.PD (fiktif)', 'Dokter spesialis penyakit dalam', 'Dokter Poli Penyakit Dalam', 'partner', '2021-05-03'],
            ['PGW-005', 'IGD', 'dr. Fajar Nugroho (fiktif)', 'Dokter umum', 'Dokter Jaga IGD', 'permanent', '2018-11-01'],
            ['PGW-006', 'POLI-UMUM', 'Sinta Maharani (fiktif)', 'Perawat', 'Perawat Poli', 'permanent', '2016-02-01'],
            ['PGW-007', 'ADM', 'Yoga Permana (fiktif)', 'Perawat', 'Perawat Bangsal', 'permanent', '2018-06-01', true, 'PB-08'],
            ['PGW-008', 'RM', 'Dina Puspita (fiktif)', 'Perekam medis', 'Perekam Medis Pelaksana', 'permanent', '2015-09-01'],
            ['PGW-009', 'KASIR', 'Rudi Hartono (fiktif)', 'Administrasi keuangan', 'Kasir', 'permanent', '2017-01-02'],
            ['PGW-010', 'LAB', 'Maya Anggraini (fiktif)', 'Analis laboratorium', 'Petugas Laboratorium', 'permanent', '2019-04-01'],
            // Tambahan U-05A: tenaga IGD untuk jadwal dinas tiga shift, perekam medis untuk kasus ABK.
            ['PGW-011', 'IGD', 'dr. Hendra Wijaya (fiktif)', 'Dokter umum', 'Dokter Jaga IGD', 'permanent', '2020-07-01'],
            ['PGW-012', 'IGD', 'dr. Nurul Aini (fiktif)', 'Dokter umum', 'Dokter Jaga IGD', 'contract', '2025-07-01'],
            ['PGW-013', 'IGD', 'Rina Oktaviani (fiktif)', 'Perawat', 'Kepala Ruang IGD', 'permanent', '2014-03-01'],
            ['PGW-014', 'IGD', 'Bagus Prakoso (fiktif)', 'Perawat', 'Perawat Pelaksana IGD', 'permanent', '2018-02-01'],
            ['PGW-015', 'IGD', 'Wulan Sari (fiktif)', 'Perawat', 'Perawat Pelaksana IGD', 'permanent', '2019-10-01'],
            ['PGW-016', 'IGD', 'Teguh Santoso (fiktif)', 'Perawat', 'Perawat Pelaksana IGD', 'permanent', '2020-03-02'],
            ['PGW-017', 'IGD', 'Fitri Handayani (fiktif)', 'Perawat', 'Perawat Pelaksana IGD', 'permanent', '2017-08-01'],
            ['PGW-018', 'IGD', 'Hadi Susanto (fiktif)', 'Perawat', 'Perawat Pelaksana IGD', 'permanent', '2021-01-04'],
            ['PGW-019', 'IGD', 'Nita Ramadhani (fiktif)', 'Perawat', 'Perawat Pelaksana IGD', 'contract', '2025-04-01'],
            ['PGW-020', 'RM', 'Eko Saputro (fiktif)', 'Perekam medis', 'Perekam Medis Pelaksana', 'permanent', '2019-01-02'],
            ['PGW-021', 'RM', 'Laras Wening (fiktif)', 'Perekam medis', 'Perekam Medis Pelaksana', 'contract', '2025-09-01'],
            ['PGW-022', 'RM', 'Yusuf Hidayat (fiktif)', 'Perekam medis', 'Perekam Medis Pelaksana', 'permanent', '2016-05-02', false],
            ['PGW-023', 'LAB', 'Ika Permatasari (fiktif)', 'Analis laboratorium', 'Petugas Laboratorium', 'permanent', '2021-08-02'],
            ['PGW-024', 'RAD', 'Galih Ramadhan (fiktif)', 'Radiografer', 'Radiografer', 'permanent', '2020-02-03'],
            ['PGW-025', 'FARM', 'apt. Sari Rahayu (fiktif)', 'Apoteker', 'Apoteker Penanggung Jawab', 'permanent', '2016-10-03'],
            ['PGW-026', 'FARM', 'Dimas Ardiansyah (fiktif)', 'Tenaga teknis kefarmasian', 'Petugas Farmasi', 'honorary', '2024-01-02'],
            ['PGW-027', 'KASIR', 'Melati Kusumawati (fiktif)', 'Administrasi keuangan', 'Kasir', 'contract', '2025-02-03'],
            ['PGW-028', 'POLI-ANAK', 'Ayu Lestari (fiktif)', 'Perawat', 'Perawat Poli', 'permanent', '2022-04-01'],
        ];

        return array_values(array_map(fn (array $row) => array_filter([
            'facility' => 'RSSB',
            'unit' => $row[1],
            'employee_number' => $row[0],
            'name' => $row[2],
            'profession' => $row[3],
            'position' => $row[4],
            'employment_type' => $row[5],
            'started_on' => $row[6],
            'is_active' => $row[7] ?? true,
            'overtime_rate' => self::OVERTIME_RATES[$row[3]],
            'cost_center' => $row[8] ?? null,
        ], fn (mixed $value) => $value !== null), $rows));
    }

    /**
     * @return array<string, mixed>
     */
    public static function payload(): array
    {
        return [
            // Angka latihan, bisa diubah dosen lewat paket data.
            'hr_settings' => [
                'annual_leave_days' => 12,
                'late_tolerance_minutes' => 15,
                'document_reminder_days' => 90,
            ],
            'shift_types' => [
                ['code' => 'P', 'name' => 'Pagi', 'starts_at' => '07:00', 'ends_at' => '14:00'],
                ['code' => 'S', 'name' => 'Siang', 'starts_at' => '14:00', 'ends_at' => '21:00'],
                ['code' => 'M', 'name' => 'Malam', 'starts_at' => '21:00', 'ends_at' => '07:00'],
            ],
            'shift_requirements' => self::shiftRequirements(),
            'shift_roster' => self::roster(),
            'leave_requests' => [
                // Riwayat: cuti tahunan yang sudah diambil (mengurangi sisa jatah tahun itu).
                ['employee' => 'PGW-015', 'type' => 'annual', 'start_day' => -45, 'end_day' => -43, 'status' => 'approved', 'reason' => 'Cuti tahunan bersama keluarga (fiktif).'],
                // Jebakan leave_conflict: sudah disetujui, tetapi jadwal hari itu belum diperbarui (B-2).
                ['employee' => 'PGW-018', 'type' => 'important', 'start_day' => 6, 'end_day' => 6, 'status' => 'approved', 'reason' => 'Menghadiri pernikahan saudara kandung (fiktif).'],
                // Bukti praktik: menunggu persetujuan Kepala Unit; 2 shift Malam pada tanggal itu.
                ['employee' => 'PGW-014', 'type' => 'annual', 'start_day' => 3, 'end_day' => 4, 'status' => 'submitted', 'reason' => 'Acara keluarga di luar kota (fiktif).'],
            ],
            // Presensi "mesin" tiruan: semua shift yang sudah dimulai tercatat tepat waktu, kecuali yang di bawah.
            'attendance_exceptions' => [
                ['employee' => 'PGW-019', 'day' => -3, 'kind' => 'late', 'minutes' => 25],
                ['employee' => 'PGW-011', 'day' => -6, 'kind' => 'late', 'minutes' => 40],
                ['employee' => 'PGW-020', 'day' => -2, 'kind' => 'late', 'minutes' => 20],
                ['employee' => 'PGW-013', 'day' => -5, 'kind' => 'early', 'minutes' => 45],
                ['employee' => 'PGW-008', 'day' => -2, 'kind' => 'no_clock_out'],
                ['employee' => 'PGW-016', 'day' => -7, 'kind' => 'absent'],
            ],
            'overtime_requests' => [
                // Bulan lalu: sudah disetujui, rekapnya belum diteruskan (IGD → PB-04; bukan Laboratorium).
                ['employee' => 'PGW-014', 'month' => 'previous', 'day' => 5, 'start' => '14:00', 'end' => '17:00', 'status' => 'approved', 'reason' => 'Menangani lonjakan pasien IGD (fiktif).'],
                ['employee' => 'PGW-016', 'month' => 'previous', 'day' => 9, 'start' => '21:00', 'end' => '23:00', 'status' => 'approved', 'reason' => 'Menunggu perawat pengganti shift Malam (fiktif).'],
                ['employee' => 'PGW-005', 'month' => 'previous', 'day' => 12, 'start' => '07:00', 'end' => '09:30', 'status' => 'approved', 'reason' => 'Menyelesaikan penanganan pasien rujukan (fiktif).'],
                // Kemarin: menunggu persetujuan Kepala Unit (setelah shift Pagi PGW-015).
                ['employee' => 'PGW-015', 'day_offset' => -1, 'start' => '14:00', 'end' => '16:00', 'status' => 'submitted', 'reason' => 'Membantu serah terima pasien rujukan (fiktif).'],
            ],
            'professions' => array_map(fn (string $name) => [
                'name' => $name,
                'requires_license' => in_array($name, self::LICENSED, true),
                'documents' => in_array($name, self::LICENSED, true) ? ['diploma', 'str', 'sip'] : ['diploma'],
            ], array_keys(self::OVERTIME_RATES)),
            'employee_documents' => self::documents(),
            'job_descriptions' => [
                [
                    'position' => 'Perawat Pelaksana IGD',
                    'unit' => 'IGD',
                    'effective' => 'year_start',
                    'purpose' => 'Memberikan pelayanan keperawatan di Instalasi Gawat Darurat sesuai standar dan SOP rumah sakit (simulasi).',
                    'duties' => [
                        'Menerima pasien IGD dan melakukan triase awal sesuai SOP.',
                        'Melaksanakan tindakan keperawatan sesuai instruksi dan SOP.',
                        'Mendokumentasikan asuhan keperawatan di rekam medis.',
                        'Melakukan serah terima pasien antar-shift.',
                    ],
                    'responsibilities' => [
                        'Ketepatan dan kelengkapan dokumentasi keperawatan.',
                        'Kesiapan alat dan bahan di ruang IGD selama shift.',
                        'Kerahasiaan informasi pasien.',
                    ],
                    'outputs' => [
                        'Catatan asuhan keperawatan yang lengkap.',
                        'Lembar serah terima shift.',
                    ],
                    'competencies' => [
                        'Sertifikat BTCLS yang masih berlaku.',
                        'Komunikasi efektif dan kerja tim.',
                    ],
                    'qualifications' => [
                        'Pendidikan minimal D3 Keperawatan.',
                        'STR dan SIP perawat yang berlaku.',
                        'Pengalaman kerja minimal 1 tahun (diutamakan).',
                    ],
                ],
            ],
            // Kasus latihan ABK (angka fiktif dari dosen). Hasil pola ABK Kes: 5,00 orang.
            'workload_case' => [
                'unit' => 'RM',
                'profession' => 'Perekam medis',
                'assumptions' => [
                    'working_days' => 260,
                    'annual_leave_days' => 12,
                    'holiday_days' => 18,
                    'training_days' => 5,
                    'other_absence_days' => 5,
                    'effective_hours_per_day' => 6,
                ],
                'activities' => [
                    ['kind' => 'main', 'name' => 'Penyediaan dan pengembalian berkas rekam medis', 'volume' => 31680, 'output_unit' => 'berkas', 'minutes_per_unit' => 5],
                    ['kind' => 'main', 'name' => 'Assembling dan analisis kelengkapan', 'volume' => 9900, 'output_unit' => 'berkas', 'minutes_per_unit' => 8],
                    ['kind' => 'main', 'name' => 'Pengodean diagnosis dan tindakan', 'volume' => 15840, 'output_unit' => 'berkas', 'minutes_per_unit' => 5],
                    ['kind' => 'support', 'name' => 'Rapat koordinasi unit', 'volume' => 48, 'output_unit' => 'kali', 'minutes_per_unit' => 120],
                    ['kind' => 'support', 'name' => 'Penyusunan laporan bulanan', 'volume' => 12, 'output_unit' => 'kali', 'minutes_per_unit' => 840],
                ],
                'note' => 'Kasus latihan: volume setahun dan norma waktu perekam medis Unit Rekam Medis (angka fiktif dari dosen).',
            ],
        ];
    }

    /**
     * Kebutuhan shift: IGD tiap shift 2 perawat bersertifikat BTCLS + 1 dokter umum; Unit Rekam Medis
     * Pagi dan Siang masing-masing 1 perekam medis.
     *
     * @return list<array<string, mixed>>
     */
    private static function shiftRequirements(): array
    {
        $rows = [];
        foreach (['P', 'S', 'M'] as $shift) {
            $rows[] = ['unit' => 'IGD', 'shift' => $shift, 'profession' => 'Perawat', 'count' => 2, 'competency' => 'BTCLS'];
            $rows[] = ['unit' => 'IGD', 'shift' => $shift, 'profession' => 'Dokter umum', 'count' => 1];
        }

        foreach (['P', 'S'] as $shift) {
            $rows[] = ['unit' => 'RM', 'shift' => $shift, 'profession' => 'Perekam medis', 'count' => 1];
        }

        return $rows;
    }

    /**
     * Jadwal dinas 28 hari (day = selisih hari dari tanggal muat). Perawat IGD bergilir P, P, S, S, M, M,
     * libur; dokter jaga IGD bergilir Pagi → Malam → Siang; perekam medis Pagi/Siang bergantian.
     *
     * @return list<array{day: int, unit: string, shift: string, employee: string}>
     */
    public static function roster(): array
    {
        $rows = [];

        for ($index = 0; $index < self::ROSTER_DAYS; $index++) {
            $day = self::ROSTER_FROM_DAY + $index;

            foreach (self::IGD_NURSES as $k => $number) {
                $shift = self::NURSE_PATTERN[($k + $index) % 7];
                $skip = $day === self::VACANCY['day'] && $shift === self::VACANCY['shift'] && $number === self::VACANCY['employee'];

                if ($shift !== null && ! $skip) {
                    $rows[] = ['day' => $day, 'unit' => 'IGD', 'shift' => $shift, 'employee' => $number];
                }
            }

            foreach (self::IGD_DOCTORS as $j => $number) {
                $rows[] = ['day' => $day, 'unit' => 'IGD', 'shift' => ['P', 'S', 'M'][(($j - $index) % 3 + 3) % 3], 'employee' => $number];
            }

            foreach (self::RM_STAFF as $j => $number) {
                $rows[] = ['day' => $day, 'unit' => 'RM', 'shift' => ($index + $j) % 2 === 0 ? 'P' : 'S', 'employee' => $number];
            }
        }

        return $rows;
    }

    /**
     * Register dokumen: ijazah semua pegawai; STR (tanpa tanggal akhir) & SIP untuk profesi berizin;
     * kontrak kerja untuk pegawai bukan tetap; sertifikat BTCLS perawat IGD. Pengecualian sengaja:
     * SIP PGW-017 kedaluwarsa (jebakan), SIP PGW-015 & BTCLS PGW-016 segera berakhir, SIP PGW-021 belum
     * diverifikasi, kontrak PGW-027 segera berakhir, kontrak PGW-019 belum tercatat (dokumen wajib belum ada).
     *
     * @return list<array<string, mixed>>
     */
    private static function documents(): array
    {
        $documents = [];

        foreach (self::employees() as $employee) {
            $number = $employee['employee_number'];
            $seq = substr($number, -3);
            $profession = $employee['profession'];

            $documents[] = ['employee' => $number, 'type' => 'diploma', 'name' => 'Ijazah', 'number' => "IJZ-FIKTIF/{$seq}", 'issued_days_ago' => 3650];

            if (in_array($profession, self::LICENSED, true)) {
                $documents[] = ['employee' => $number, 'type' => 'str', 'name' => 'STR', 'number' => "STR-FIKTIF/{$seq}", 'issued_days_ago' => 2900];

                $sip = ['employee' => $number, 'type' => 'sip', 'name' => 'SIP', 'number' => "SIP-FIKTIF/RSSB/{$seq}", 'issued_days_ago' => 700, 'expires_in_days' => 1125];
                $sip = match ($number) {
                    'PGW-017' => [...$sip, 'issued_days_ago' => 1835, 'expires_in_days' => -10, 'notes' => 'Perpanjangan SIP belum diserahkan.'],
                    'PGW-015' => [...$sip, 'issued_days_ago' => 1780, 'expires_in_days' => 45],
                    'PGW-021' => [...$sip, 'issued_days_ago' => 20, 'expires_in_days' => 1805, 'verified' => false],
                    default => $sip,
                };
                $documents[] = $sip;
            }

            if ($employee['unit'] === 'IGD' && $profession === 'Perawat') {
                $documents[] = ['employee' => $number, 'type' => 'certificate', 'name' => 'Sertifikat BTCLS', 'number' => "BTCLS-FIKTIF/{$seq}",
                    'issued_days_ago' => 400, 'expires_in_days' => $number === 'PGW-016' ? 30 : 330];
            }

            if ($employee['employment_type'] !== 'permanent' && $number !== 'PGW-019') {
                $documents[] = ['employee' => $number, 'type' => 'contract', 'name' => 'Kontrak kerja', 'number' => "PKS-FIKTIF/{$seq}",
                    'issued_days_ago' => 300, 'expires_in_days' => $number === 'PGW-027' ? 50 : 400];
            }
        }

        return $documents;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function traps(): array
    {
        return [
            [
                'key' => 'expired_license',
                'unit' => 'U-05A',
                'employee_number' => 'PGW-017',
                'document_type' => 'sip',
                'message' => 'SIP perawat IGD Fitri Handayani (PGW-017) sudah kedaluwarsa 10 hari. Ia tidak boleh dijadwalkan bertugas sampai SIP baru dicatat dan diverifikasi Bagian SDM.',
            ],
            [
                'key' => 'leave_conflict',
                'unit' => 'U-05A',
                'employee_number' => 'PGW-018',
                'day' => 6,
                'message' => 'Cuti Hadi Susanto (PGW-018) pada hari ke-6 sudah disetujui, tetapi jadwal shift Malam IGD hari itu belum diperbarui. Shift itu harus ditandai benturan B-2 dan diisi pengganti.',
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function expectedResults(): array
    {
        return [
            // Pola ABK Kes: WKT 79.200 menit, beban pokok 4,00 orang, FTP 20%, STP 1,25 → 5,00 = 5 orang.
            'workload' => [
                'unit' => 'RM', 'profession' => 'Perekam medis', 'available_minutes' => 79200, 'main_need' => 4.0,
                'support_factor' => 0.2, 'support_standard' => 1.25, 'required' => 5.0, 'required_rounded' => 5,
                'available' => 3, 'gap' => -2,
            ],
            'job_description' => ['position' => 'Perekam Medis Pelaksana', 'unit' => 'RM'],
            'employees' => ['total' => 28, 'active' => 27],
            // Bukti praktik cuti: setelah disetujui, 2 shift Malam PGW-014 menjadi "perlu pengganti".
            'leave_case' => ['employee_number' => 'PGW-014', 'leave_type' => 'annual', 'start_day' => 3, 'end_day' => 4, 'days' => 2, 'shifts' => 2, 'unit' => 'IGD'],
            'vacancy' => ['day' => self::VACANCY['day'], 'unit' => 'IGD', 'shift' => 'M', 'profession' => 'Perawat', 'missing' => 1],
            // Lembur bulan lalu: 3 jam × Rp35.000 + 2 jam × Rp35.000 + 2,5 jam × Rp100.000.
            'overtime_recap' => ['month' => 'previous', 'cost_center' => 'PB-04', 'requests' => 3, 'hours' => 7.5, 'amount' => 425000],
            'attendance' => ['late' => 3, 'early' => 1, 'incomplete' => 1, 'absent' => 1],
        ];
    }
}
