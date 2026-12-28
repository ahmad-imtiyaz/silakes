<?php

namespace App\Simulation\Datasets;

/**
 * Paket data simulasi "Puskesmas Sukamaju – Program Gizi Balita" (U-06, rancangan docs/erd/14-u06-puskesmas.md).
 *
 * SEMUA DATA FIKTIF. NIK berawalan 9999, no. RM berawalan SIM-, nama pegawai, desa, Posyandu, dan
 * balita sasaran dibuat sendiri. Isi klinis hanyalah teks latihan administrasi, bukan acuan medis;
 * penimbangan hanya dicatat "dilayani" tanpa penilaian status gizi.
 *
 * Bukti praktik dokumen Bu Arum: pada bulan lalu Desa A menimbang 45 dari 50 balita sasaran dan
 * Desa B 33 dari 50 → cakupan 90,0% dan 66,0%, gabungan 78,0% (target latihan 85%).
 * Jebakan: satu balita Desa B terdaftar dua kali (penyebut tampak 51) dan satu balita Desa A ditimbang
 * dua kali bulan lalu (46 kunjungan, 45 orang). Tanggal kegiatan relatif terhadap saat data dimuat.
 */
class PuskesmasSukamajuDataset
{
    public const NAME = 'Puskesmas Sukamaju – Program Gizi Balita';

    public const LABEL = 'DATA SIMULASI – BUKAN DATA PASIEN NYATA';

    /** Balita Desa A yang tidak ditimbang bulan lalu (5 orang → 45 dari 50). */
    private const UNSERVED_A = [10, 20, 30, 40, 50];

    /** Balita Desa B yang tidak ditimbang bulan lalu (17 orang → 33 dari 50). */
    private const UNSERVED_B = [2, 5, 8, 11, 14, 17, 20, 23, 26, 29, 32, 35, 38, 41, 44, 47, 50];

    /**
     * @return array<string, mixed>
     */
    public static function payload(): array
    {
        return [
            'version' => 1,
            'label' => self::LABEL,
            // Petugas pemeriksa di pendaftaran selain dokter (Poli KIA-KB dilayani bidan).
            'examiner_professions' => ['Bidan', 'Perawat'],
            'puskesmas_settings' => [
                'target_groups' => [
                    ['code' => 'balita', 'name' => 'Balita', 'note' => 'umur 0–59 bulan'],
                    ['code' => 'bayi', 'name' => 'Bayi', 'note' => 'umur 0–11 bulan'],
                    ['code' => 'ibu_hamil', 'name' => 'Ibu hamil', 'note' => null],
                    ['code' => 'lansia', 'name' => 'Lansia', 'note' => 'umur 60 tahun ke atas'],
                ],
                // Istilah latihan; sesuaikan bila dosen memakai daftar klaster lain.
                'clusters' => [
                    'Klaster 1 – Manajemen',
                    'Klaster 2 – Ibu dan Anak',
                    'Klaster 3 – Usia Dewasa dan Lanjut Usia',
                    'Klaster 4 – Penanggulangan Penyakit Menular',
                    'Klaster 5 – Lintas Klaster',
                ],
            ],
            'facilities' => [[
                'code' => 'PKM-SKM',
                'type' => 'puskesmas',
                'name' => 'Puskesmas Sukamaju',
                'address' => 'Jl. Simulasi Raya No. 7, Kecamatan Sukamaju, Kabupaten Fiktif',
                'profile' => [
                    'district' => 'Kecamatan Sukamaju (fiktif)',
                    'regency' => 'Kabupaten Fiktif',
                    'category' => 'Puskesmas non-rawat inap',
                    'head_employee' => 'PKM-001',
                    'phone' => '0800-0000-0707 (fiktif)',
                    'area_km2' => 18.5,
                    'data_source' => 'Profil Puskesmas Sukamaju (fiktif)',
                ],
            ]],
            'service_units' => [
                ['facility' => 'PKM-SKM', 'code' => 'POLI-UMUM', 'name' => 'Poli Umum', 'type' => 'outpatient_clinic'],
                ['facility' => 'PKM-SKM', 'code' => 'POLI-KIA', 'name' => 'Poli KIA-KB', 'type' => 'outpatient_clinic'],
                ['facility' => 'PKM-SKM', 'code' => 'POLI-GIGI', 'name' => 'Poli Gigi', 'type' => 'outpatient_clinic'],
                ['facility' => 'PKM-SKM', 'code' => 'LAB', 'name' => 'Laboratorium', 'type' => 'laboratory'],
                ['facility' => 'PKM-SKM', 'code' => 'FARM', 'name' => 'Ruang Farmasi', 'type' => 'pharmacy'],
                ['facility' => 'PKM-SKM', 'code' => 'RM', 'name' => 'Pendaftaran & Rekam Medis', 'type' => 'medical_records'],
                ['facility' => 'PKM-SKM', 'code' => 'KASIR', 'name' => 'Kasir', 'type' => 'cashier'],
            ],
            'employees' => self::employees(),
            // Jadwal petugas pemeriksa (hari: 1 = Senin … 7 = Minggu). Poli Umum juga buka Minggu (latihan).
            'doctor_schedules' => [
                ['doctor' => 'PKM-002', 'unit' => 'POLI-UMUM', 'days' => [1, 2, 3, 4, 5, 6], 'start' => '07:30', 'end' => '14:00', 'quota' => 40],
                ['doctor' => 'PKM-001', 'unit' => 'POLI-UMUM', 'days' => [7], 'start' => '08:00', 'end' => '12:00', 'quota' => 15],
                ['doctor' => 'PKM-003', 'unit' => 'POLI-GIGI', 'days' => [1, 2, 3, 4, 5, 6], 'start' => '08:00', 'end' => '13:00', 'quota' => 20],
                ['doctor' => 'PKM-004', 'unit' => 'POLI-KIA', 'days' => [1, 3, 5, 7], 'start' => '08:00', 'end' => '14:00', 'quota' => 30],
                ['doctor' => 'PKM-005', 'unit' => 'POLI-KIA', 'days' => [2, 4, 6], 'start' => '08:00', 'end' => '14:00', 'quota' => 30],
            ],
            'payers' => [
                ['code' => 'UMUM', 'name' => 'Umum (bayar sendiri)', 'type' => 'self_pay'],
                ['code' => 'JKN', 'name' => 'JKN (tiruan)', 'type' => 'jkn_mock'],
            ],
            'service_types' => [
                ['code' => 'REG', 'name' => 'Karcis pendaftaran', 'category' => 'registration'],
                ['code' => 'KONS-UMUM', 'name' => 'Pemeriksaan umum', 'category' => 'consultation'],
                ['code' => 'PEM-GIGI', 'name' => 'Pemeriksaan gigi dan mulut', 'category' => 'consultation'],
                ['code' => 'KIA', 'name' => 'Pelayanan KIA-KB', 'category' => 'consultation'],
                ['code' => 'LAB-HB', 'name' => 'Pemeriksaan hemoglobin', 'category' => 'ancillary'],
                ['code' => 'LAB-GDS', 'name' => 'Pemeriksaan gula darah sewaktu', 'category' => 'ancillary'],
                ['code' => 'FARM-RESEP', 'name' => 'Pelayanan resep', 'category' => 'ancillary'],
            ],
            // Retribusi fiktif (bukan tarif daerah mana pun).
            'tariffs' => [
                ['service' => 'REG', 'amount' => 10000],
                ['service' => 'KONS-UMUM', 'amount' => 15000],
                ['service' => 'PEM-GIGI', 'amount' => 20000],
                ['service' => 'KIA', 'amount' => 15000],
                ['service' => 'LAB-HB', 'amount' => 15000],
                ['service' => 'LAB-GDS', 'amount' => 15000],
                ['service' => 'FARM-RESEP', 'amount' => 5000],
            ],
            'tariff_valid_from' => '2026-01-01',
            'patients' => self::patients(),
            'record_history' => self::recordHistory(),
            'ancillary_results' => [
                'LAB-HB' => 'Hasil contoh (fiktif): Hb 11,8 g/dL.',
                'LAB-GDS' => 'Hasil contoh (fiktif): GDS 214 mg/dL.',
                'FARM-RESEP' => 'Resep diserahkan sesuai daftar obat simulasi (fiktif).',
            ],
            // U-06: wilayah kerja, jejaring, tabel sasaran, register sasaran, program, rencana, kegiatan.
            'regions' => [
                ['code' => 'DS-A', 'name' => 'Desa A', 'type' => 'village', 'population' => 3250, 'households' => 910, 'data_source' => 'Data kependudukan desa (fiktif)'],
                ['code' => 'DS-B', 'name' => 'Desa B', 'type' => 'village', 'population' => 2980, 'households' => 845, 'data_source' => 'Data kependudukan desa (fiktif)'],
            ],
            'network_units' => [
                ['region' => 'DS-A', 'type' => 'posyandu', 'code' => 'PSY-A1', 'name' => 'Posyandu Melati 1', 'address' => 'Dusun Krajan, Desa A', 'cadre_count' => 5],
                ['region' => 'DS-A', 'type' => 'posyandu', 'code' => 'PSY-A2', 'name' => 'Posyandu Melati 2', 'address' => 'Dusun Sidomulyo, Desa A', 'cadre_count' => 5],
                ['region' => 'DS-A', 'type' => 'poskesdes', 'code' => 'PKD-A', 'name' => 'Poskesdes Desa A', 'address' => 'Balai Desa A'],
                ['region' => 'DS-B', 'type' => 'posyandu', 'code' => 'PSY-B1', 'name' => 'Posyandu Anggrek 1', 'address' => 'Dusun Ngasem, Desa B', 'cadre_count' => 4],
                ['region' => 'DS-B', 'type' => 'posyandu', 'code' => 'PSY-B2', 'name' => 'Posyandu Anggrek 2', 'address' => 'Dusun Karanganyar, Desa B', 'cadre_count' => 5],
                ['region' => 'DS-B', 'type' => 'pustu', 'code' => 'PST-B', 'name' => 'Puskesmas Pembantu Desa B', 'address' => 'Jl. Desa B No. 2'],
            ],
            'target_estimates' => [
                ['region' => 'DS-A', 'group' => 'balita', 'count' => 50, 'source' => 'Pendataan kader Posyandu (fiktif)'],
                ['region' => 'DS-A', 'group' => 'bayi', 'count' => 12, 'source' => 'Pendataan kader Posyandu (fiktif)'],
                ['region' => 'DS-A', 'group' => 'ibu_hamil', 'count' => 14, 'source' => 'Pendataan bidan desa (fiktif)'],
                ['region' => 'DS-A', 'group' => 'lansia', 'count' => 380, 'source' => 'Data kependudukan desa (fiktif)'],
                ['region' => 'DS-B', 'group' => 'balita', 'count' => 50, 'source' => 'Pendataan kader Posyandu (fiktif)'],
                ['region' => 'DS-B', 'group' => 'bayi', 'count' => 11, 'source' => 'Pendataan kader Posyandu (fiktif)'],
                ['region' => 'DS-B', 'group' => 'ibu_hamil', 'count' => 13, 'source' => 'Pendataan bidan desa (fiktif)'],
                ['region' => 'DS-B', 'group' => 'lansia', 'count' => 350, 'source' => 'Data kependudukan desa (fiktif)'],
            ],
            'program_targets' => self::programTargets(),
            'programs' => [[
                'code' => 'PRG-01',
                'name' => 'Pemantauan Pertumbuhan Balita',
                'cluster' => 'Klaster 2 – Ibu dan Anak',
                'priority_problem' => 'Masih ada balita sasaran yang tidak ditimbang setiap bulan sehingga pertumbuhannya tidak terpantau (masalah prioritas fiktif).',
                'target_group' => 'balita',
                'regions' => [],
                'activity_kinds' => [
                    ['code' => 'weighing', 'name' => 'Penimbangan balita'],
                    ['code' => 'nutrition_counseling', 'name' => 'Penyuluhan gizi'],
                ],
                'pic' => 'PKM-004',
                'indicators' => [[
                    'code' => 'IND-01',
                    'name' => 'Cakupan balita ditimbang (D/S)',
                    'definition' => 'Persentase balita sasaran yang ditimbang paling sedikit sekali dalam bulan berjalan.',
                    'numerator' => 'Jumlah balita sasaran (orang, bukan kunjungan) yang ditimbang di bulan itu (D).',
                    'denominator' => 'Jumlah balita sasaran terdaftar di desa itu (S).',
                    'denominator_source' => 'registered',
                    'counted_kinds' => ['weighing'],
                    'target_percent' => 85,
                    'frequency' => 'monthly',
                    'verification_source' => 'Register kegiatan Posyandu dan register sasaran (simulasi)',
                ]],
            ]],
            'activity_plans' => self::activityPlans(),
            'program_activities' => self::programActivities(),
        ];
    }

    /**
     * Kesalahan yang sengaja ditanam untuk umpan balik dan kunci jawaban dosen.
     *
     * @return list<array<string, string>>
     */
    public static function traps(): array
    {
        return [
            [
                'key' => 'duplicate_target',
                'unit' => 'U-06',
                'target_number' => 'SAS-0101',
                'original_target_number' => 'SAS-0057',
                'message' => 'Balita SAS-0101 di Desa B adalah orang yang sama dengan SAS-0057 (nama, tanggal lahir, dan orang tua sama) karena didata dua kali di Posyandu berbeda. Penyebut Desa B tampak 51; nonaktifkan duplikatnya agar cakupan menjadi 33/50 = 66,0%.',
            ],
            [
                'key' => 'double_visit',
                'unit' => 'U-06',
                'rm_number' => 'SIM-000011',
                'target_number' => 'SAS-0003',
                'message' => 'Balita SAS-0003 (pasien SIM-000011) ditimbang di Posyandu Melati 1 dan lagi di Poli KIA-KB pada bulan yang sama: Desa A tercatat 46 kunjungan tetapi 45 orang. Cakupan memakai jumlah orang (45), bukan kunjungan.',
            ],
        ];
    }

    /**
     * Kunci hasil yang diharapkan (untuk dosen dan pemeriksaan otomatis).
     *
     * @return array<string, mixed>
     */
    public static function expectedResults(): array
    {
        return [
            'U-06' => [
                'coverage_case' => [
                    'program' => 'PRG-01',
                    'indicator' => 'IND-01',
                    'months_ago' => 1,
                    'target_percent' => 85,
                    'regions' => [
                        'DS-A' => ['numerator' => 45, 'denominator' => 50, 'coverage' => 90.0],
                        'DS-B' => ['numerator' => 33, 'denominator' => 50, 'coverage' => 66.0],
                    ],
                    'total' => ['numerator' => 78, 'denominator' => 100, 'coverage' => 78.0],
                    'follow_up_region' => 'DS-B',
                ],
                'visits_vs_people' => ['region' => 'DS-A', 'visits' => 46, 'people' => 45],
                // Satu kegiatan bulan ini dicatat pada baris RPK dan bisa ditelusuri sampai laporan (uji penerimaan U-06).
                'traced_activity' => true,
            ],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function employees(): array
    {
        $rows = [
            // [nomor, unit, nama, profesi, jabatan, hubungan kerja, mulai kerja]
            ['PKM-001', 'POLI-UMUM', 'dr. Rahmat Hidayat (fiktif)', 'Dokter umum', 'Kepala Puskesmas', 'permanent', '2016-04-01'],
            ['PKM-002', 'POLI-UMUM', 'dr. Anisa Fitriani (fiktif)', 'Dokter umum', 'Dokter Poli Umum', 'permanent', '2020-02-03'],
            ['PKM-003', 'POLI-GIGI', 'drg. Galuh Pertiwi (fiktif)', 'Dokter gigi', 'Dokter Gigi', 'permanent', '2019-07-01'],
            ['PKM-004', 'POLI-KIA', 'Sri Wahyuningsih, A.Md.Keb. (fiktif)', 'Bidan', 'Bidan Koordinator', 'permanent', '2012-03-01'],
            ['PKM-005', 'POLI-KIA', 'Endang Lestari, A.Md.Keb. (fiktif)', 'Bidan', 'Bidan Desa A', 'permanent', '2017-09-01'],
            ['PKM-006', 'POLI-KIA', 'Ratih Purnamasari, A.Md.Keb. (fiktif)', 'Bidan', 'Bidan Desa B', 'contract', '2024-01-02'],
            ['PKM-007', 'POLI-UMUM', 'Agus Setiawan, S.Kep. (fiktif)', 'Perawat', 'Perawat Poli Umum', 'permanent', '2018-05-02'],
            ['PKM-008', 'POLI-KIA', 'Nurul Hikmah, S.Gz. (fiktif)', 'Nutrisionis', 'Tenaga Gizi', 'permanent', '2021-03-01'],
            ['PKM-009', 'LAB', 'Wawan Kurniadi (fiktif)', 'Analis laboratorium', 'Petugas Laboratorium', 'permanent', '2019-01-02'],
            ['PKM-010', 'FARM', 'Desi Ariyani (fiktif)', 'Tenaga teknis kefarmasian', 'Petugas Farmasi', 'contract', '2023-08-01'],
            ['PKM-011', 'RM', 'Bambang Riyadi (fiktif)', 'Administrasi umum', 'Petugas Pendaftaran', 'permanent', '2015-06-01'],
            ['PKM-012', 'RM', 'Tika Andriani (fiktif)', 'Perekam medis', 'Pengelola Data Puskesmas', 'permanent', '2020-10-01'],
        ];

        return array_values(array_map(fn (array $row) => [
            'employee_number' => $row[0],
            'facility' => 'PKM-SKM',
            'unit' => $row[1],
            'name' => $row[2],
            'profession' => $row[3],
            'position' => $row[4],
            'employment_type' => $row[5],
            'started_on' => $row[6],
            'is_active' => true,
        ], $rows));
    }

    /**
     * 15 pasien fiktif; SIM-000011 sampai SIM-000013 balita yang juga terdaftar sebagai sasaran program.
     * Umur balita ditulis relatif ('birth_months_ago') agar tetap balita kapan pun data dimuat.
     *
     * @return list<array<string, mixed>>
     */
    private static function patients(): array
    {
        $rows = [
            // [nama, tanggal lahir atau umur dalam bulan, jenis kelamin, penjamin, desa]
            ['Sutrisno', '1968-02-14', 'male', 'JKN', 'A'],
            ['Wartini', '1972-09-03', 'female', 'JKN', 'B'],
            ['Darmaji', '1959-11-21', 'male', 'UMUM', 'A'],
            ['Siti Khotimah', '1990-04-12', 'female', 'JKN', 'B'],
            ['Rudi Hermawan', '1986-07-30', 'male', 'UMUM', 'A'],
            ['Lilis Suryani', '1995-01-08', 'female', 'JKN', 'A'],
            ['Yuliana Safitri', '1998-12-19', 'female', 'JKN', 'B'],
            ['Paijo Wiyono', '1950-05-05', 'male', 'JKN', 'B'],
            ['Anton Prabowo', '2006-03-23', 'male', 'UMUM', 'A'],
            ['Ningsih Rahayu', '1979-10-10', 'female', 'JKN', 'A'],
            ['Kenzo Aditya', 30, 'male', 'JKN', 'A'],
            ['Nayla Putri Anggraini', 18, 'female', 'JKN', 'B'],
            ['Fathan Ramadhan', 44, 'male', 'UMUM', 'A'],
            ['Eka Wulandari', '2001-06-27', 'female', 'UMUM', 'B'],
            ['Slamet Riyanto', '1964-08-17', 'male', 'JKN', 'B'],
        ];

        $patients = [];
        foreach ($rows as $index => [$name, $birth, $sex, $payer, $village]) {
            $seq = str_pad((string) ($index + 1), 6, '0', STR_PAD_LEFT);
            $patients[] = [
                'rm_number' => 'SIM-'.$seq,
                'name' => $name,
                'nik' => '9999010000'.$seq,
                ...(is_int($birth) ? ['birth_months_ago' => $birth] : ['birth_date' => $birth]),
                'sex' => $sex,
                'address' => 'RT 0'.(($index % 4) + 1).' RW 0'.(($index % 3) + 1).", Desa {$village}, Kecamatan Sukamaju (fiktif)",
                'phone' => '0800010'.str_pad((string) ($index + 1), 5, '0', STR_PAD_LEFT),
                'payer' => $payer,
                'jkn_number' => $payer === 'JKN' ? '9999010'.$seq : null,
            ];
        }

        return $patients;
    }

    /**
     * Kunjungan bulan lalu (register kunjungan & rujukan), termasuk balita SIM-000011 yang ditimbang
     * lagi di Poli KIA-KB (jebakan double_visit) dan satu rujukan keluar.
     *
     * @return list<array<string, mixed>>
     */
    private static function recordHistory(): array
    {
        $record = fn (string $status, string $complaint, string $exam, string $diagnosis, string $plan, string $provider, array $codes = []) => [
            'status' => $status,
            'form' => [
                'complaint' => $complaint,
                'examination' => $exam,
                'diagnosis_text' => $diagnosis,
                'procedure_text' => 'Wawancara dan pemeriksaan (teks latihan).',
                'plan' => $plan,
                'provider_name' => $provider,
                'signed' => $status !== 'draft',
            ],
            'codes' => $codes,
        ];

        return [
            [
                'rm_number' => 'SIM-000001', 'unit' => 'POLI-UMUM', 'doctor' => 'PKM-002', 'payer' => 'JKN',
                'visit_type' => 'outpatient', 'months_ago' => 1, 'day' => 8,
                'services' => ['REG', 'KONS-UMUM', 'FARM-RESEP'],
                'record' => $record('final', 'Batuk pilek 3 hari (fiktif).', 'Keadaan umum baik (teks latihan).', 'Infeksi saluran pernapasan atas (teks latihan).', 'Edukasi istirahat; kontrol bila keluhan menetap (teks latihan).', 'dr. Anisa Fitriani (fiktif)', [['code' => 'J06.9', 'primary' => true]]),
            ],
            [
                // Rujukan keluar (register rujukan).
                'rm_number' => 'SIM-000002', 'unit' => 'POLI-UMUM', 'doctor' => 'PKM-002', 'payer' => 'JKN',
                'visit_type' => 'outpatient', 'months_ago' => 1, 'day' => 9,
                'services' => ['REG', 'KONS-UMUM', 'LAB-GDS'],
                'referral' => ['destination' => 'RSU Sehat Bersama (fiktif) – Poli Penyakit Dalam', 'reason' => 'Gula darah tinggi berulang, perlu pemeriksaan dokter spesialis (teks latihan).'],
                'record' => $record('final', 'Sering haus dan mudah lelah (fiktif).', 'GDS 214 mg/dL (teks latihan).', 'Diabetes melitus tipe 2 (teks latihan).', 'Dirujuk ke rumah sakit (teks latihan).', 'dr. Anisa Fitriani (fiktif)', [['code' => 'E11.9', 'primary' => true]]),
            ],
            [
                'rm_number' => 'SIM-000005', 'unit' => 'POLI-GIGI', 'doctor' => 'PKM-003', 'payer' => 'UMUM',
                'visit_type' => 'outpatient', 'months_ago' => 1, 'day' => 15,
                'services' => ['REG', 'PEM-GIGI'],
                'record' => $record('draft', 'Gigi geraham kanan bawah ngilu (fiktif).', 'Tampak lubang pada gigi (teks latihan).', 'Karies gigi (teks latihan).', 'Kontrol satu minggu (teks latihan).', 'drg. Galuh Pertiwi (fiktif)'),
            ],
            [
                'rm_number' => 'SIM-000007', 'unit' => 'POLI-KIA', 'doctor' => 'PKM-005', 'payer' => 'JKN',
                'visit_type' => 'outpatient', 'months_ago' => 1, 'day' => 18,
                'services' => ['REG', 'KIA', 'LAB-HB'],
                'record' => $record('draft', 'Kunjungan pemeriksaan kehamilan (fiktif).', 'Keadaan umum baik (teks latihan).', 'Pemeriksaan kehamilan rutin (teks latihan).', 'Kunjungan ulang bulan depan (teks latihan).', 'Endang Lestari, A.Md.Keb. (fiktif)'),
            ],
            [
                // JEBAKAN double_visit: balita SAS-0003 ditimbang lagi di Poli KIA-KB pada bulan yang sama.
                'rm_number' => 'SIM-000011', 'unit' => 'POLI-KIA', 'doctor' => 'PKM-004', 'payer' => 'JKN',
                'visit_type' => 'outpatient', 'months_ago' => 1, 'day' => 20,
                'services' => ['REG', 'KIA'],
                'record' => $record('draft', 'Orang tua ingin menimbang ulang dan konsultasi makan anak (fiktif).', 'Penimbangan dilakukan (teks latihan).', 'Konsultasi tumbuh kembang (teks latihan).', 'Lanjut penimbangan rutin di Posyandu (teks latihan).', 'Sri Wahyuningsih, A.Md.Keb. (fiktif)'),
            ],
            [
                'rm_number' => 'SIM-000003', 'unit' => 'POLI-UMUM', 'doctor' => 'PKM-002', 'payer' => 'UMUM',
                'visit_type' => 'outpatient', 'days_ago' => 3,
                'services' => ['REG', 'KONS-UMUM', 'FARM-RESEP'],
                'record' => $record('draft', 'Diare 2 hari (fiktif).', 'Keadaan umum baik (teks latihan).', 'Diare (teks latihan).', 'Edukasi cairan (teks latihan).', 'dr. Anisa Fitriani (fiktif)'),
            ],
        ];
    }

    /**
     * Register sasaran: 50 balita Desa A (A01–A50) dan 50 balita Desa B (B01–B50), masing-masing 25 per
     * Posyandu, + B51 = duplikat B07 yang didata ulang di Posyandu lain (jebakan duplicate_target).
     * Pengenal SAS- dibuat berurutan: A01 = SAS-0001 … B50 = SAS-0100, B51 = SAS-0101.
     *
     * @return list<array<string, mixed>>
     */
    private static function programTargets(): array
    {
        $boys = ['Arka', 'Bima', 'Dafa', 'Fathan', 'Gibran', 'Hafiz', 'Ilham', 'Kenzo', 'Raffa', 'Rayyan', 'Zidan', 'Alif', 'Azka', 'Farel', 'Naufal', 'Satria', 'Yusuf', 'Rizky', 'Fadil', 'Haikal', 'Danu', 'Elang', 'Kevin', 'Arsya', 'Zaki'];
        $girls = ['Aira', 'Alya', 'Cahaya', 'Dinda', 'Elsa', 'Fara', 'Gita', 'Hana', 'Intan', 'Kirana', 'Laras', 'Mira', 'Nayla', 'Qeela', 'Rania', 'Salsa', 'Tiara', 'Vania', 'Wulan', 'Zahra', 'Keisha', 'Nadia', 'Syifa', 'Luna', 'Bunga'];
        $mothers = ['Siti', 'Rina', 'Dewi', 'Yanti', 'Wati', 'Ani', 'Tutik', 'Sri', 'Eni', 'Lina', 'Ratna', 'Umi', 'Nur', 'Ida', 'Tari', 'Rini', 'Yuni', 'Endah', 'Ika', 'Mega', 'Asih', 'Puji', 'Lestari', 'Indah', 'Ningrum'];
        $surnames = [
            'A' => ['Pratama', 'Saputra', 'Wijaya', 'Nugroho', 'Santoso'],
            'B' => ['Ramadhan', 'Hidayat', 'Kurniawan', 'Setiawan', 'Firmansyah'],
        ];
        $networks = ['A' => ['PSY-A1', 'PSY-A2'], 'B' => ['PSY-B1', 'PSY-B2']];

        $targets = [];
        foreach (['A', 'B'] as $village) {
            for ($i = 1; $i <= 50; $i++) {
                $boy = $i % 2 === 1;
                $first = $boy ? $boys[intdiv($i - 1, 2) % 25] : $girls[intdiv($i - 1, 2) % 25];
                $surname = $surnames[$village][$i % 5];
                $key = $village.str_pad((string) $i, 2, '0', STR_PAD_LEFT);

                $targets[] = [
                    'key' => $key,
                    'group' => 'balita',
                    'name' => "{$first} {$surname}",
                    'sex' => $boy ? 'male' : 'female',
                    'birth_months_ago' => (($i * 7 + ($village === 'B' ? 3 : 0)) % 54) + 3,
                    'birth_day_offset' => $i % 20,
                    'guardian' => 'Ny. '.$mothers[($i + ($village === 'B' ? 7 : 0)) % 25].' (fiktif)',
                    'address' => 'RT 0'.(($i % 5) + 1)." Desa {$village}",
                    'region' => "DS-{$village}",
                    'network' => $networks[$village][$i <= 25 ? 0 : 1],
                    'registered_months_ago' => 6 + ($i % 12),
                ];
            }
        }

        // Balita pasien yang juga sasaran: SIM-000011 = A03, SIM-000012 = B02, SIM-000013 = A26.
        $linked = ['A03' => ['SIM-000011', 'Kenzo Aditya', 'male', 30], 'B02' => ['SIM-000012', 'Nayla Putri Anggraini', 'female', 18], 'A26' => ['SIM-000013', 'Fathan Ramadhan', 'male', 44]];
        foreach ($targets as &$target) {
            if (isset($linked[$target['key']])) {
                [$rm, $name, $sex, $months] = $linked[$target['key']];
                $target = [...$target, 'patient' => $rm, 'name' => $name, 'sex' => $sex, 'birth_months_ago' => $months, 'birth_day_offset' => 0];
            }
        }
        unset($target);

        // JEBAKAN duplicate_target: B07 didata lagi oleh kader Posyandu Anggrek 2 dua bulan lalu.
        $original = $targets[50 + 6];
        $targets[] = [...$original, 'key' => 'B51', 'network' => 'PSY-B2', 'registered_months_ago' => 2];

        return $targets;
    }

    /**
     * RUK tahun berjalan (penimbangan bulanan di 4 Posyandu + penyuluhan gizi) dan RPK yang disusun
     * darinya. RPK hanya memuat jadwal bulan lalu (sudah terlaksana) dan beberapa hari ke depan.
     *
     * @return list<array<string, mixed>>
     */
    private static function activityPlans(): array
    {
        $months = range(1, 12);
        $posyandu = [
            ['R1', 'PSY-A1', 'Posyandu Melati 1', 'DS-A', 'PKM-005'],
            ['R2', 'PSY-A2', 'Posyandu Melati 2', 'DS-A', 'PKM-005'],
            ['R3', 'PSY-B1', 'Posyandu Anggrek 1', 'DS-B', 'PKM-006'],
            ['R4', 'PSY-B2', 'Posyandu Anggrek 2', 'DS-B', 'PKM-006'],
        ];

        $rukLines = [];
        foreach ($posyandu as [$key, $network, $name, $region, $executor]) {
            $rukLines[] = [
                'key' => $key, 'kind' => 'weighing', 'name' => "Penimbangan balita {$name}",
                'objective' => 'Memantau pertumbuhan balita sasaran setiap bulan.',
                'target_value' => 25, 'target_unit' => 'balita', 'region' => $region, 'network' => $network,
                'location' => $name, 'months' => $months, 'executor' => $executor, 'cost' => 1200000,
                'notes' => 'Biaya fiktif: makanan tambahan penyuluhan dan transport kader.',
            ];
        }
        $rukLines[] = [
            'key' => 'R5', 'kind' => 'nutrition_counseling', 'name' => 'Penyuluhan gizi ibu balita Desa B',
            'objective' => 'Meningkatkan kehadiran balita di Posyandu.', 'target_value' => 20, 'target_unit' => 'ibu balita',
            'region' => 'DS-B', 'location' => 'Balai Desa B', 'months' => $months, 'executor' => 'PKM-008', 'cost' => 600000,
        ];

        $rpkLines = [
            ['key' => 'P1', 'ruk' => 'R1', 'kind' => 'weighing', 'name' => 'Penimbangan balita Posyandu Melati 1', 'region' => 'DS-A', 'network' => 'PSY-A1', 'location' => 'Posyandu Melati 1', 'date' => ['months_ago' => 1, 'day' => 5], 'executor' => 'PKM-005', 'target_value' => 25, 'target_unit' => 'balita', 'cost' => 100000],
            ['key' => 'P2', 'ruk' => 'R2', 'kind' => 'weighing', 'name' => 'Penimbangan balita Posyandu Melati 2', 'region' => 'DS-A', 'network' => 'PSY-A2', 'location' => 'Posyandu Melati 2', 'date' => ['months_ago' => 1, 'day' => 6], 'executor' => 'PKM-005', 'target_value' => 25, 'target_unit' => 'balita', 'cost' => 100000],
            ['key' => 'P3', 'ruk' => 'R3', 'kind' => 'weighing', 'name' => 'Penimbangan balita Posyandu Anggrek 1', 'region' => 'DS-B', 'network' => 'PSY-B1', 'location' => 'Posyandu Anggrek 1', 'date' => ['months_ago' => 1, 'day' => 12], 'executor' => 'PKM-006', 'target_value' => 25, 'target_unit' => 'balita', 'cost' => 100000],
            ['key' => 'P4', 'ruk' => 'R4', 'kind' => 'weighing', 'name' => 'Penimbangan balita Posyandu Anggrek 2', 'region' => 'DS-B', 'network' => 'PSY-B2', 'location' => 'Posyandu Anggrek 2', 'date' => ['months_ago' => 1, 'day' => 13], 'executor' => 'PKM-006', 'target_value' => 25, 'target_unit' => 'balita', 'cost' => 100000],
            ['key' => 'P5', 'ruk' => 'R5', 'kind' => 'nutrition_counseling', 'name' => 'Penyuluhan gizi ibu balita Desa B', 'region' => 'DS-B', 'location' => 'Balai Desa B', 'date' => ['months_ago' => 1, 'day' => 13], 'executor' => 'PKM-008', 'target_value' => 20, 'target_unit' => 'ibu balita', 'cost' => 50000],
            ['key' => 'P6', 'ruk' => 'R1', 'kind' => 'weighing', 'name' => 'Penimbangan balita Posyandu Melati 1', 'region' => 'DS-A', 'network' => 'PSY-A1', 'location' => 'Posyandu Melati 1', 'date' => ['days_from_now' => 2], 'executor' => 'PKM-005', 'target_value' => 25, 'target_unit' => 'balita', 'cost' => 100000],
            ['key' => 'P7', 'ruk' => 'R2', 'kind' => 'weighing', 'name' => 'Penimbangan balita Posyandu Melati 2', 'region' => 'DS-A', 'network' => 'PSY-A2', 'location' => 'Posyandu Melati 2', 'date' => ['days_from_now' => 3], 'executor' => 'PKM-005', 'target_value' => 25, 'target_unit' => 'balita', 'cost' => 100000],
            ['key' => 'P8', 'ruk' => 'R3', 'kind' => 'weighing', 'name' => 'Penimbangan balita Posyandu Anggrek 1', 'region' => 'DS-B', 'network' => 'PSY-B1', 'location' => 'Posyandu Anggrek 1', 'date' => ['days_from_now' => 9], 'executor' => 'PKM-006', 'target_value' => 25, 'target_unit' => 'balita', 'cost' => 100000],
            ['key' => 'P9', 'ruk' => 'R4', 'kind' => 'weighing', 'name' => 'Penimbangan balita Posyandu Anggrek 2', 'region' => 'DS-B', 'network' => 'PSY-B2', 'location' => 'Posyandu Anggrek 2', 'date' => ['days_from_now' => 10], 'executor' => 'PKM-006', 'target_value' => 25, 'target_unit' => 'balita', 'cost' => 100000],
        ];

        return [
            ['key' => 'RUK', 'type' => 'ruk', 'program' => 'PRG-01', 'status' => 'approved', 'approved_day_of_year' => 10, 'lines' => $rukLines],
            ['key' => 'RPK', 'type' => 'rpk', 'program' => 'PRG-01', 'source' => 'RUK', 'status' => 'approved', 'approved_day_of_year' => 20, 'lines' => $rpkLines],
        ];
    }

    /**
     * Kegiatan bulan lalu: penimbangan di 4 Posyandu (45 balita Desa A, 33 balita Desa B), penyuluhan
     * gizi, dan penimbangan ulang SIM-000011 di Poli KIA-KB (jebakan double_visit).
     *
     * @return list<array<string, mixed>>
     */
    private static function programActivities(): array
    {
        $served = function (string $village, int $from, int $to, array $unserved): array {
            $keys = [];
            for ($i = $from; $i <= $to; $i++) {
                if (! in_array($i, $unserved, true)) {
                    $keys[] = $village.str_pad((string) $i, 2, '0', STR_PAD_LEFT);
                }
            }

            return $keys;
        };

        $anggrek1 = $served('B', 1, 25, self::UNSERVED_B);
        $anggrek1[array_search('B04', $anggrek1, true)] = [
            'target' => 'B04', 'referred' => true, 'destination' => 'Poli KIA-KB Puskesmas Sukamaju',
            'note' => 'Dirujuk untuk pemeriksaan lanjutan (catatan latihan).', 'follow_up' => 'Bidan desa memantau kunjungan ke Poli KIA-KB.',
        ];

        return [
            [
                'program' => 'PRG-01', 'plan_line' => 'P1', 'kind' => 'weighing', 'setting' => 'outside', 'date' => ['months_ago' => 1, 'day' => 5],
                'region' => 'DS-A', 'network' => 'PSY-A1', 'executor' => 'PKM-005',
                'result' => '23 balita ditimbang (catatan latihan).', 'follow_up' => 'Kader mengunjungi rumah balita yang tidak hadir.',
                'participants' => $served('A', 1, 25, self::UNSERVED_A),
            ],
            [
                'program' => 'PRG-01', 'plan_line' => 'P2', 'kind' => 'weighing', 'setting' => 'outside', 'date' => ['months_ago' => 1, 'day' => 6],
                'region' => 'DS-A', 'network' => 'PSY-A2', 'executor' => 'PKM-005',
                'result' => '22 balita ditimbang (catatan latihan).', 'follow_up' => 'Kader mengunjungi rumah balita yang tidak hadir.',
                'participants' => $served('A', 26, 50, self::UNSERVED_A),
            ],
            [
                'program' => 'PRG-01', 'plan_line' => 'P3', 'kind' => 'weighing', 'setting' => 'outside', 'date' => ['months_ago' => 1, 'day' => 12],
                'region' => 'DS-B', 'network' => 'PSY-B1', 'executor' => 'PKM-006',
                'result' => '17 balita ditimbang, 1 dirujuk ke Poli KIA-KB (catatan latihan).', 'follow_up' => 'Jadwal Posyandu bentrok dengan musim panen; usulkan jadwal sore (catatan latihan).',
                'participants' => $anggrek1,
            ],
            [
                'program' => 'PRG-01', 'plan_line' => 'P4', 'kind' => 'weighing', 'setting' => 'outside', 'date' => ['months_ago' => 1, 'day' => 13],
                'region' => 'DS-B', 'network' => 'PSY-B2', 'executor' => 'PKM-006',
                'result' => '16 balita ditimbang (catatan latihan).', 'follow_up' => 'Kader kekurangan satu orang; perlu kader pengganti (catatan latihan).',
                'participants' => $served('B', 26, 50, self::UNSERVED_B),
            ],
            [
                'program' => 'PRG-01', 'plan_line' => 'P5', 'kind' => 'nutrition_counseling', 'setting' => 'outside', 'date' => ['months_ago' => 1, 'day' => 13],
                'region' => 'DS-B', 'executor' => 'PKM-008',
                'result' => 'Penyuluhan gizi diikuti ibu balita (catatan latihan).', 'follow_up' => null,
                'participants' => [
                    ['name' => 'Ny. Tutik (fiktif)'],
                    ['name' => 'Ny. Endah (fiktif)'],
                    ['name' => 'Ny. Asih (fiktif)'],
                ],
            ],
            [
                // JEBAKAN double_visit: kegiatan dalam gedung dari kunjungan Poli KIA-KB (di luar RPK).
                'program' => 'PRG-01', 'kind' => 'weighing', 'setting' => 'inside', 'date' => ['months_ago' => 1, 'day' => 20],
                'unit' => 'POLI-KIA', 'executor' => 'PKM-004',
                'result' => 'Penimbangan ulang atas permintaan orang tua (catatan latihan).', 'follow_up' => null,
                'participants' => [['target' => 'A03', 'visit' => ['rm' => 'SIM-000011', 'unit' => 'POLI-KIA']]],
            ],
        ];
    }
}
