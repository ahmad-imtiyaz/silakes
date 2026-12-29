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
 *
 * Pengembangan U-05A (rancangan docs/erd/19-u05a-pengembangan.md, angka buatan sendiri): syarat rekrutmen per
 * profesi, 6 lamaran fiktif perekam medis (masuk saat lowongan dibuka; benar diterima PLM-0001 & PLM-0004),
 * pegawai baru PGW-029 (perawat IGD masa orientasi ORT-0001, belum BTCLS), templat orientasi, dan riwayat
 * pelatihan PLT-H01/PLT-H02.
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

    /** Pegawai baru masa orientasi: mulai kerja sekian hari sebelum tanggal muat. */
    public const NEW_HIRE = 'PGW-029';

    public const NEW_HIRE_DAYS_AGO = 7;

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
            // Pengembangan U-05A: perawat IGD baru (kontrak) yang masih menjalani orientasi; belum dijadwalkan.
            [self::NEW_HIRE, 'IGD', 'Putri Anggraeni (fiktif)', 'Perawat', 'Perawat Pelaksana IGD', 'contract', null, true, null, self::NEW_HIRE_DAYS_AGO],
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
            'started_days_ago' => $row[9] ?? null, // pengganti started_on: relatif terhadap tanggal muat
            'is_active' => $row[7] ?? true,
            'overtime_rate' => self::OVERTIME_RATES[$row[3]],
            'cost_center' => $row[8] ?? null,
            // Gaji fiktif (Tahap 3, rancangan 20 bagian E).
            ...RsuPayrollClaimData::salaryFields($row[3], $row[4], $row[5]),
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
                // Pengembangan U-05A: lembur Eko (PGW-020) 3 hari lalu, disetujui, belum direkap (bahan daftar periksa
                // keluar). `same_month` menjaga tanggalnya tetap di bulan berjalan agar rekap bulan lalu tidak berubah.
                ['employee' => 'PGW-020', 'day_offset' => -3, 'same_month' => true, 'start' => '14:00', 'end' => '16:00', 'status' => 'approved', 'reason' => 'Menyelesaikan pengembalian berkas rekam medis rawat inap (fiktif).'],
            ],
            'professions' => array_map(fn (string $name) => [
                'name' => $name,
                'requires_license' => in_array($name, self::LICENSED, true),
                'documents' => in_array($name, self::LICENSED, true) ? ['diploma', 'str', 'sip'] : ['diploma'],
                'overtime_rate' => self::OVERTIME_RATES[$name], // tarif lembur pegawai baru hasil rekrutmen
            ], array_keys(self::OVERTIME_RATES)),
            ...self::development(),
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

            $newHire = $number === self::NEW_HIRE;
            $documents[] = ['employee' => $number, 'type' => 'diploma', 'name' => 'Ijazah', 'number' => "IJZ-FIKTIF/{$seq}", 'issued_days_ago' => $newHire ? 1100 : 3650];

            if (in_array($profession, self::LICENSED, true)) {
                $documents[] = ['employee' => $number, 'type' => 'str', 'name' => 'STR', 'number' => "STR-FIKTIF/{$seq}", 'issued_days_ago' => $newHire ? 330 : 2900];

                $sip = ['employee' => $number, 'type' => 'sip', 'name' => 'SIP', 'number' => "SIP-FIKTIF/RSSB/{$seq}", 'issued_days_ago' => 700, 'expires_in_days' => 1125];
                $sip = match ($number) {
                    'PGW-017' => [...$sip, 'issued_days_ago' => 1835, 'expires_in_days' => -10, 'notes' => 'Perpanjangan SIP belum diserahkan.'],
                    'PGW-015' => [...$sip, 'issued_days_ago' => 1780, 'expires_in_days' => 45],
                    'PGW-021' => [...$sip, 'issued_days_ago' => 20, 'expires_in_days' => 1805, 'verified' => false],
                    self::NEW_HIRE => [...$sip, 'issued_days_ago' => self::NEW_HIRE_DAYS_AGO + 3, 'expires_in_days' => 1815],
                    default => $sip,
                };
                $documents[] = $sip;
            }

            if ($employee['unit'] === 'IGD' && $profession === 'Perawat' && ! $newHire) { // PGW-029 belum ikut BTCLS
                $documents[] = ['employee' => $number, 'type' => 'certificate', 'name' => 'Sertifikat BTCLS', 'number' => "BTCLS-FIKTIF/{$seq}",
                    'issued_days_ago' => 400, 'expires_in_days' => $number === 'PGW-016' ? 30 : 330];
            }

            if ($employee['employment_type'] !== 'permanent' && $number !== 'PGW-019') {
                $documents[] = ['employee' => $number, 'type' => 'contract', 'name' => 'Kontrak kerja', 'number' => "PKS-FIKTIF/{$seq}",
                    'issued_days_ago' => $newHire ? self::NEW_HIRE_DAYS_AGO : 300,
                    'expires_in_days' => match ($number) {
                        'PGW-027' => 50, self::NEW_HIRE => 365 - self::NEW_HIRE_DAYS_AGO - 1, default => 400
                    }];
            }
        }

        return $documents;
    }

    /**
     * Data pengembangan U-05A (rancangan 19): aturan latihan, syarat rekrutmen, lamaran fiktif, templat
     * orientasi, orientasi PGW-029, dan riwayat pelatihan. Semua nama, nilai, dan teks FIKTIF.
     *
     * @return array<string, mixed>
     */
    private static function development(): array
    {
        $rmik = 'Rekam Medis dan Informasi Kesehatan';
        $applicant = fn (string $code, string $name, string $sex, string $level, string $field, ?string $str, int $years, float $test, float $interview, string $profile, string $brief) => [
            'code' => $code, 'name' => "{$name} (fiktif)", 'sex' => $sex, 'profession' => 'Perekam medis',
            'education_level' => $level, 'education_field' => $field, 'str_profession' => $str,
            'str_number' => $str !== null ? 'STR-FIKTIF/'.$code : null, 'experience_years' => $years, 'test_score' => $test,
            'interview_reference' => $interview, 'profile_note' => $profile,
            'interview_brief' => $brief.' Nilai rujukan lembar kasus: '.(int) $interview.'.',
        ];

        return [
            // Angka latihan buatan sendiri: bobot tes 40% + wawancara 60%, nilai minimal 70; mulai kerja paling
            // lambat 30 hari; kontrak pegawai baru 1 tahun; orientasi direncanakan 30 hari; target 20 jam pelatihan/tahun.
            'hr_development' => [
                'test_weight' => 40,
                'interview_weight' => 60,
                'pass_score' => 70,
                'max_start_days' => 30,
                'contract_years' => 1,
                'orientation_days' => 30,
                'training_hours_target' => 20,
                // Kredensial jadi syarat jadwal (B-5), SPK berlaku 3 tahun; pemberitahuan pengunduran diri 30 hari.
                'credentials_required' => true,
                'credential_valid_years' => 3,
                'resignation_notice_days' => 30,
                'performance' => [
                    'weights' => ['S' => 60, 'H' => 20, 'L' => 10, 'D' => 10],
                    'ratings' => ['very_good' => 90, 'good' => 76, 'fair' => 61],
                    'default_period_months' => 3,
                    'max_goals' => 6,
                ],
            ],
            // Butir kewenangan per profesi: teks fiktif administratif untuk latihan, bukan standar kompetensi klinis.
            'credential_privileges' => [
                'Dokter umum' => ['Pelayanan medis umum di unit penempatan (teks latihan)', 'Pelayanan kegawatdaruratan dasar sesuai kompetensi (teks latihan)', 'Penulisan resume dan surat keterangan medis latihan (teks latihan)'],
                'Dokter spesialis anak' => ['Pelayanan spesialis anak rawat jalan (teks latihan)', 'Konsultasi spesialis anak untuk unit lain (teks latihan)'],
                'Dokter spesialis penyakit dalam' => ['Pelayanan spesialis penyakit dalam rawat jalan (teks latihan)', 'Konsultasi spesialis penyakit dalam untuk unit lain (teks latihan)'],
                'Perawat' => ['Asuhan keperawatan dasar di unit penempatan (teks latihan)', 'Tindakan keperawatan kegawatdaruratan sesuai sertifikat kompetensi (teks latihan)', 'Edukasi pasien dan keluarga (teks latihan)'],
                'Perekam medis' => ['Penyediaan, penyimpanan, dan pengembalian berkas rekam medis (teks latihan)', 'Pengodean diagnosis dan tindakan latihan (teks latihan)', 'Pelepasan informasi rekam medis sesuai prosedur (teks latihan)'],
                'Analis laboratorium' => ['Pengambilan dan penanganan sampel latihan (teks latihan)', 'Pemeriksaan laboratorium rutin latihan (teks latihan)'],
                'Radiografer' => ['Pemeriksaan radiografi dasar latihan (teks latihan)', 'Pengelolaan keselamatan radiasi unit (teks latihan)'],
                'Apoteker' => ['Pengelolaan sediaan farmasi (teks latihan)', 'Pelayanan informasi obat latihan (teks latihan)'],
                'Tenaga teknis kefarmasian' => ['Penyiapan sediaan farmasi di bawah supervisi apoteker (teks latihan)', 'Pencatatan stok sediaan farmasi (teks latihan)'],
            ],
            // SPK pegawai lama (riwayat): semua tenaga kesehatan aktif kecuali PGW-021 (SIP belum diverifikasi) dan
            // PGW-029 (masa orientasi). Terbit 1–2 tahun lalu, berlaku 3 tahun; SPK PGW-005 berakhir 45 hari lagi.
            'credentials' => self::credentialHistory(),
            'exit_checklist' => [
                ['key' => 'handover', 'title' => 'Serah terima tugas kepada pegawai lain di unit yang sama', 'role' => 'unit_head'],
                ['key' => 'return_items', 'title' => 'Pengembalian kartu identitas, kunci, dan seragam (fiktif)', 'role' => 'hr_officer'],
                ['key' => 'exit_interview', 'title' => 'Wawancara keluar', 'role' => 'hr_officer', 'kinds' => ['resignation']],
                ['key' => 'settlement', 'title' => 'Penyelesaian hak: sisa cuti tahunan dan lembur yang sudah disetujui', 'role' => 'hr_officer'],
            ],
            'recruitment_requirements' => [
                ['profession' => 'Perekam medis', 'education_level' => 'd3', 'education_fields' => [$rmik, 'Manajemen Informasi Kesehatan'], 'min_experience_years' => 0],
                ['profession' => 'Perawat', 'education_level' => 'd3', 'education_fields' => ['Keperawatan', 'Ners'], 'min_experience_years' => 1],
                ['profession' => 'Analis laboratorium', 'education_level' => 'd3', 'education_fields' => ['Teknologi Laboratorium Medis'], 'min_experience_years' => 0],
                ['profession' => 'Administrasi keuangan', 'education_level' => 'd3', 'education_fields' => ['Akuntansi', 'Manajemen Keuangan', 'Administrasi Kesehatan'], 'min_experience_years' => 0],
            ],
            // Lamaran perekam medis (masuk saat lowongan dibuka). Nilai akhir 40/60: 83,80 · 76,80 · 89,60 · 81,20 · 82,00 · 69,20.
            // Jebakan: PLM-0003 bernilai tertinggi tetapi belum punya STR; PLM-0005 berijazah D3 Keperawatan.
            'applicants' => [
                $applicant('PLM-0001', 'Anisa Rahmawati', 'P', 'd3', $rmik, 'Perekam medis', 2, 82, 85,
                    'Lulusan D3 RMIK, 2 tahun bekerja di bagian rekam medis klinik pratama.',
                    'Menjelaskan alur penyediaan dan pengembalian berkas dengan runtut; terbiasa memakai aplikasi rekam medis elektronik.'),
                $applicant('PLM-0002', 'Bima Aryasena', 'L', 'd3', $rmik, 'Perekam medis', 0, 75, 78,
                    'Lulusan baru D3 RMIK, praktik kerja lapangan di rumah sakit tipe C.',
                    'Memahami kerahasiaan rekam medis; masih ragu saat ditanya pengodean kasus gabungan.'),
                $applicant('PLM-0003', 'Citra Ayuningtyas', 'P', 'd3', $rmik, null, 0, 92, 88,
                    'Lulusan baru D3 RMIK dengan nilai tes tertinggi; STR masih dalam proses pengurusan.',
                    'Jawaban pengodean sangat baik; menyatakan STR baru terbit sekitar dua bulan lagi.'),
                $applicant('PLM-0004', 'Dani Kurniawan', 'L', 'd4', 'Manajemen Informasi Kesehatan', 'Perekam medis', 3, 80, 82,
                    'Lulusan D4 MIK, 3 tahun bekerja sebagai petugas pengodean di rumah sakit lain.',
                    'Berpengalaman menyusun laporan kelengkapan rekam medis; siap bekerja dalam shift Pagi dan Siang.'),
                $applicant('PLM-0005', 'Eka Fitriyani', 'P', 'd3', 'Keperawatan', 'Perawat', 1, 85, 80,
                    'Lulusan D3 Keperawatan, 1 tahun bekerja sebagai perawat; ingin pindah ke bidang rekam medis.',
                    'Komunikatif dan teliti; belum pernah mendapat pendidikan rekam medis dan informasi kesehatan.'),
                $applicant('PLM-0006', 'Fajar Hidayatullah', 'L', 'd3', $rmik, 'Perekam medis', 1, 68, 70,
                    'Lulusan D3 RMIK, 1 tahun bekerja paruh waktu di puskesmas.',
                    'Cukup memahami tugas penyimpanan berkas; kurang lancar menjelaskan analisis kelengkapan.'),
            ],
            'orientation_template' => [
                ['category' => 'general', 'title' => 'Visi, misi, struktur organisasi, dan tata tertib rumah sakit (simulasi)'],
                ['category' => 'general', 'title' => 'Keselamatan dan kesehatan kerja (K3) serta tanggap darurat'],
                ['category' => 'general', 'title' => 'Pencegahan dan pengendalian infeksi dasar'],
                ['category' => 'general', 'title' => 'Sasaran keselamatan pasien'],
                ['category' => 'general', 'title' => 'Sistem informasi rumah sakit dan kerahasiaan data'],
                ['category' => 'unit', 'title' => 'Alur kerja dan pembagian tugas di unit'],
                ['category' => 'unit', 'title' => 'SOP utama unit'],
                ['category' => 'unit', 'title' => 'Pengenalan ruang, alat, dan perlengkapan unit'],
                ['category' => 'unit', 'title' => 'Praktik kerja terdampingi bersama pendamping'],
            ],
            // ORT-0001: PGW-029 sudah menyelesaikan 4 kegiatan umum; pendamping belum ditunjuk.
            'orientations' => [
                ['employee' => self::NEW_HIRE, 'done' => 4],
            ],
            'training_history' => [
                ['number' => 'PLT-H01', 'title' => 'Pencegahan dan Pengendalian Infeksi Dasar', 'kind' => 'internal', 'organizer' => 'Komite PPI RSU Sehat Bersama (fiktif)',
                    'days_ago' => 40, 'hours' => 4, 'participants' => self::numbersOf(fn (array $e) => $e['profession'] === 'Perawat')],
                ['number' => 'PLT-H02', 'title' => 'Komunikasi Efektif dalam Pelayanan', 'kind' => 'internal', 'organizer' => 'Bagian SDM RSU Sehat Bersama (fiktif)',
                    'days_ago' => 60, 'hours' => 3, 'participants' => self::numbersOf(fn (array $e) => in_array($e['profession'], ['Perekam medis', 'Administrasi keuangan'], true))],
            ],
        ];
    }

    /**
     * Riwayat SPK pegawai lama: hari terbit 365–730 hari sebelum tanggal muat (bergilir per pegawai, angka tetap).
     *
     * @return list<array{employee: string, issued_days_ago?: int, expires_in_days?: int}>
     */
    private static function credentialHistory(): array
    {
        $numbers = self::numbersOf(fn (array $e) => in_array($e['profession'], self::LICENSED, true) && $e['employee_number'] !== 'PGW-021');

        return array_values(array_map(fn (string $number, int $index) => $number === 'PGW-005'
            ? ['employee' => $number, 'expires_in_days' => 45]
            : ['employee' => $number, 'issued_days_ago' => 365 + ($index * 47) % 366], $numbers, array_keys($numbers)));
    }

    /**
     * Nomor pegawai aktif lama (bukan pegawai baru) yang memenuhi syarat.
     *
     * @param  callable(array<string, mixed>): bool  $filter
     * @return list<string>
     */
    private static function numbersOf(callable $filter): array
    {
        return array_values(array_map(fn (array $e) => $e['employee_number'], array_filter(self::employees(),
            fn (array $e) => $e['employee_number'] !== self::NEW_HIRE && ($e['is_active'] ?? true) && $filter($e))));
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
            [
                // Pengembangan U-05A (rancangan 19, buatan sendiri): lamaran masuk saat lowongan perekam medis dibuka.
                'key' => 'ineligible_applicant',
                'unit' => 'U-05A',
                'applicants' => ['PLM-0003', 'PLM-0005'],
                'message' => 'Citra Ayuningtyas (PLM-0003) bernilai tes tertinggi tetapi belum punya STR, dan Eka Fitriyani (PLM-0005) berijazah D3 Keperawatan. Keduanya tidak memenuhi syarat jabatan perekam medis, jadi harus tidak lolos seleksi administrasi.',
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
            'employees' => ['total' => 29, 'active' => 28],
            // Bukti praktik cuti: setelah disetujui, 2 shift Malam PGW-014 menjadi "perlu pengganti".
            'leave_case' => ['employee_number' => 'PGW-014', 'leave_type' => 'annual', 'start_day' => 3, 'end_day' => 4, 'days' => 2, 'shifts' => 2, 'unit' => 'IGD'],
            'vacancy' => ['day' => self::VACANCY['day'], 'unit' => 'IGD', 'shift' => 'M', 'profession' => 'Perawat', 'missing' => 1],
            // Lembur bulan lalu: 3 jam × Rp35.000 + 2 jam × Rp35.000 + 2,5 jam × Rp100.000.
            'overtime_recap' => ['month' => 'previous', 'cost_center' => 'PB-04', 'requests' => 3, 'hours' => 7.5, 'amount' => 425000],
            'attendance' => ['late' => 3, 'early' => 1, 'incomplete' => 1, 'absent' => 1],
            // Pengembangan U-05A (rancangan 19, kasus & angka buatan sendiri; "hari ke-n" dari tanggal muat).
            'recruitment' => ['unit' => 'RM', 'position' => 'Perekam Medis Pelaksana', 'quantity' => 2, 'accepted' => ['PLM-0001', 'PLM-0004'], 'reserve' => ['PLM-0002']],
            'orientation' => ['orientation_number' => 'ORT-0001', 'employee_number' => 'PGW-029'],
            'training' => ['topic' => 'BTCLS', 'employees' => ['PGW-016', 'PGW-029'], 'hours' => 16, 'valid_years' => 2],
            'credential' => ['employee_number' => 'PGW-021', 'unit' => 'RM'],
            'recredential' => ['employee_number' => 'PGW-005', 'expires_in_days' => 45],
            // Teguh: S (120/108, 60/60) = 95; H, L, D dari data aplikasi → 93,33 Sangat baik bila dimuat 15 Feb 2027.
            'performance' => ['employee_number' => 'PGW-016', 'goals' => [[120, 108], [60, 60]], 'goal_score' => 95, 'score' => 93.33, 'rating' => 'very_good'],
            'transfer' => ['employee_number' => 'PGW-019', 'kind' => 'rotation', 'to_unit' => 'POLI-ANAK', 'effective_day' => 10, 'released_shifts' => 4],
            'ending' => ['employee_number' => 'PGW-020', 'kind' => 'resignation', 'last_day' => 9, 'released_shifts' => 4, 'overtime' => 'LB-0005'],
        ];
    }
}
