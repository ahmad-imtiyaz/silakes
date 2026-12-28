<?php

namespace App\Simulation\Datasets;

/**
 * Paket data simulasi "RSU Sehat Bersama – Poli Umum & Rawat Inap".
 *
 * SEMUA DATA FIKTIF. NIK berawalan 9999, no. kartu JKN berawalan 9999, no. RM berawalan SIM-.
 * Isi klinis dan hasil penunjang hanyalah teks latihan administrasi, bukan acuan medis.
 * Isinya tetap (tidak acak) agar dosen bisa menyusun kunci jawaban yang sama setiap sesi.
 */
class RsuSehatBersamaDataset
{
    public const NAME = 'RSU Sehat Bersama – Poli Umum & Rawat Inap';

    public const LABEL = 'DATA SIMULASI – BUKAN DATA PASIEN NYATA';

    /** Paket yang sama ditambah riwayat 30 hari, untuk latihan rekap, dasbor, dan laporan (U-03). */
    public const MONTH_NAME = 'RSU Sehat Bersama – Data Sebulan (Latihan Laporan)';

    /**
     * @return array<string, mixed>
     */
    public static function payload(): array
    {
        return [
            'version' => 1,
            'label' => self::LABEL,
            // U-03: paket ini menyediakan berkas latihan impor (App\Simulation\Imports\PracticeFiles).
            'import_practice' => true,
            // Data milik penerima tiruan (App\Simulation\Exchange\MockExchangeReceiver), bukan milik RS:
            // kartu JKN tiruan yang kepesertaannya tidak aktif. 9999000000012 = pasien SIM-000012,
            // selaras dengan jebakan inactive_jkn.
            'mock_services' => [
                'jkn_inactive' => [
                    ['card_number' => '9999000000012', 'reason' => 'Iuran peserta tertunggak (tiruan)'],
                ],
            ],
            // U-05C logistik: lokasi stok, pemasok, barang, bets, riwayat, pesanan (RsuLogisticsData).
            ...RsuLogisticsData::payload(),
            ...RsuFinanceData::payload(),
            'facilities' => [
                ['code' => 'RSSB', 'type' => 'hospital', 'name' => 'RSU Sehat Bersama', 'address' => 'Jl. Simulasi No. 1, Kota Fiktif'],
            ],
            'service_units' => [
                ['facility' => 'RSSB', 'code' => 'POLI-UMUM', 'name' => 'Poli Umum', 'type' => 'outpatient_clinic'],
                ['facility' => 'RSSB', 'code' => 'POLI-ANAK', 'name' => 'Poli Anak', 'type' => 'outpatient_clinic'],
                ['facility' => 'RSSB', 'code' => 'POLI-PD', 'name' => 'Poli Penyakit Dalam', 'type' => 'outpatient_clinic'],
                ['facility' => 'RSSB', 'code' => 'IGD', 'name' => 'Instalasi Gawat Darurat', 'type' => 'emergency'],
                ['facility' => 'RSSB', 'code' => 'LAB', 'name' => 'Laboratorium', 'type' => 'laboratory'],
                ['facility' => 'RSSB', 'code' => 'RAD', 'name' => 'Radiologi', 'type' => 'radiology'],
                ['facility' => 'RSSB', 'code' => 'FARM', 'name' => 'Farmasi', 'type' => 'pharmacy'],
                ['facility' => 'RSSB', 'code' => 'RM', 'name' => 'Unit Rekam Medis', 'type' => 'medical_records'],
                ['facility' => 'RSSB', 'code' => 'KASIR', 'name' => 'Kasir', 'type' => 'cashier'],
                ['facility' => 'RSSB', 'code' => 'ADM', 'name' => 'Admisi Rawat Inap', 'type' => 'admission'],
            ],
            'wards' => [
                ['facility' => 'RSSB', 'code' => 'MLT', 'name' => 'Bangsal Melati'],
                ['facility' => 'RSSB', 'code' => 'MWR', 'name' => 'Bangsal Mawar'],
            ],
            'beds' => [
                ['ward' => 'MLT', 'code' => 'MLT-01', 'room_name' => 'Melati 1', 'bed_class' => 'class_3'],
                ['ward' => 'MLT', 'code' => 'MLT-02', 'room_name' => 'Melati 1', 'bed_class' => 'class_3'],
                ['ward' => 'MLT', 'code' => 'MLT-03', 'room_name' => 'Melati 1', 'bed_class' => 'class_3'],
                ['ward' => 'MLT', 'code' => 'MLT-04', 'room_name' => 'Melati 1', 'bed_class' => 'class_3'],
                ['ward' => 'MLT', 'code' => 'MLT-05', 'room_name' => 'Melati 2', 'bed_class' => 'class_2'],
                ['ward' => 'MLT', 'code' => 'MLT-06', 'room_name' => 'Melati 2', 'bed_class' => 'class_2'],
                ['ward' => 'MWR', 'code' => 'MWR-01', 'room_name' => 'Mawar 1', 'bed_class' => 'class_1'],
                ['ward' => 'MWR', 'code' => 'MWR-02', 'room_name' => 'Mawar 1', 'bed_class' => 'class_1'],
                ['ward' => 'MWR', 'code' => 'MWR-03', 'room_name' => 'Mawar VIP A', 'bed_class' => 'vip'],
                ['ward' => 'MWR', 'code' => 'MWR-04', 'room_name' => 'Mawar VIP B', 'bed_class' => 'vip'],
            ],
            'employees' => [
                ['facility' => 'RSSB', 'unit' => 'POLI-UMUM', 'employee_number' => 'PGW-001', 'name' => 'dr. Andika Pratama (fiktif)', 'profession' => 'Dokter umum', 'position' => 'Dokter Poli Umum'],
                ['facility' => 'RSSB', 'unit' => 'POLI-UMUM', 'employee_number' => 'PGW-002', 'name' => 'dr. Ratna Kusuma (fiktif)', 'profession' => 'Dokter umum', 'position' => 'Dokter Poli Umum'],
                ['facility' => 'RSSB', 'unit' => 'POLI-ANAK', 'employee_number' => 'PGW-003', 'name' => 'dr. Bayu Saputra, Sp.A (fiktif)', 'profession' => 'Dokter spesialis anak', 'position' => 'Dokter Poli Anak'],
                ['facility' => 'RSSB', 'unit' => 'POLI-PD', 'employee_number' => 'PGW-004', 'name' => 'dr. Lestari Wulan, Sp.PD (fiktif)', 'profession' => 'Dokter spesialis penyakit dalam', 'position' => 'Dokter Poli Penyakit Dalam'],
                ['facility' => 'RSSB', 'unit' => 'IGD', 'employee_number' => 'PGW-005', 'name' => 'dr. Fajar Nugroho (fiktif)', 'profession' => 'Dokter umum', 'position' => 'Dokter Jaga IGD'],
                ['facility' => 'RSSB', 'unit' => 'POLI-UMUM', 'employee_number' => 'PGW-006', 'name' => 'Sinta Maharani (fiktif)', 'profession' => 'Perawat', 'position' => 'Perawat Poli'],
                ['facility' => 'RSSB', 'unit' => 'ADM', 'employee_number' => 'PGW-007', 'name' => 'Yoga Permana (fiktif)', 'profession' => 'Perawat', 'position' => 'Perawat Bangsal'],
                ['facility' => 'RSSB', 'unit' => 'RM', 'employee_number' => 'PGW-008', 'name' => 'Dina Puspita (fiktif)', 'profession' => 'Perekam medis', 'position' => 'Petugas Rekam Medis'],
                ['facility' => 'RSSB', 'unit' => 'KASIR', 'employee_number' => 'PGW-009', 'name' => 'Rudi Hartono (fiktif)', 'profession' => 'Administrasi keuangan', 'position' => 'Kasir'],
                ['facility' => 'RSSB', 'unit' => 'LAB', 'employee_number' => 'PGW-010', 'name' => 'Maya Anggraini (fiktif)', 'profession' => 'Analis laboratorium', 'position' => 'Petugas Laboratorium'],
            ],
            // Jadwal praktik (hari: 1 = Senin … 7 = Minggu). Poli Umum buka setiap hari agar praktikum selalu bisa berjalan.
            'doctor_schedules' => [
                ['doctor' => 'PGW-001', 'unit' => 'POLI-UMUM', 'days' => [1, 2, 3, 4, 5, 6], 'start' => '07:00', 'end' => '14:00', 'quota' => 30],
                ['doctor' => 'PGW-002', 'unit' => 'POLI-UMUM', 'days' => [1, 2, 3, 4, 5, 6, 7], 'start' => '14:00', 'end' => '21:00', 'quota' => 30],
                ['doctor' => 'PGW-003', 'unit' => 'POLI-ANAK', 'days' => [1, 3, 5], 'start' => '08:00', 'end' => '12:00', 'quota' => 20],
                ['doctor' => 'PGW-003', 'unit' => 'POLI-ANAK', 'days' => [2, 4, 6], 'start' => '13:00', 'end' => '16:00', 'quota' => 20],
                ['doctor' => 'PGW-004', 'unit' => 'POLI-PD', 'days' => [1, 2, 3, 4, 5], 'start' => '09:00', 'end' => '13:00', 'quota' => 20],
                ['doctor' => 'PGW-004', 'unit' => 'POLI-PD', 'days' => [6], 'start' => '09:00', 'end' => '12:00', 'quota' => 15],
            ],
            'payers' => [
                ['code' => 'UMUM', 'name' => 'Umum (bayar sendiri)', 'type' => 'self_pay'],
                ['code' => 'JKN', 'name' => 'JKN (tiruan)', 'type' => 'jkn_mock'],
                ['code' => 'ASR', 'name' => 'Asuransi Sehat Sentosa (tiruan)', 'type' => 'insurance'],
            ],
            'service_types' => [
                ['code' => 'REG', 'name' => 'Pendaftaran pasien', 'category' => 'registration'],
                ['code' => 'KONS-UMUM', 'name' => 'Konsultasi dokter umum', 'category' => 'consultation'],
                ['code' => 'KONS-SPES', 'name' => 'Konsultasi dokter spesialis', 'category' => 'consultation'],
                ['code' => 'IGD-TRIASE', 'name' => 'Pelayanan IGD', 'category' => 'procedure'],
                ['code' => 'LAB-DL', 'name' => 'Pemeriksaan darah lengkap', 'category' => 'ancillary'],
                ['code' => 'LAB-GDS', 'name' => 'Pemeriksaan gula darah sewaktu', 'category' => 'ancillary'],
                ['code' => 'RAD-THX', 'name' => 'Rontgen thorax', 'category' => 'ancillary'],
                ['code' => 'FARM-RESEP', 'name' => 'Pelayanan resep', 'category' => 'ancillary'],
                ['code' => 'KMR', 'name' => 'Kamar rawat inap (per hari)', 'category' => 'room'],
                ['code' => 'ADM-RI', 'name' => 'Administrasi rawat inap', 'category' => 'administration'],
            ],
            'tariffs' => [
                ['service' => 'REG', 'amount' => 25000],
                ['service' => 'KONS-UMUM', 'amount' => 75000],
                ['service' => 'KONS-SPES', 'amount' => 150000],
                ['service' => 'IGD-TRIASE', 'amount' => 125000],
                ['service' => 'LAB-DL', 'amount' => 90000],
                ['service' => 'LAB-GDS', 'amount' => 35000],
                ['service' => 'RAD-THX', 'amount' => 175000],
                ['service' => 'FARM-RESEP', 'amount' => 15000],
                ['service' => 'KMR', 'bed_class' => 'class_3', 'amount' => 150000],
                ['service' => 'KMR', 'bed_class' => 'class_2', 'amount' => 250000],
                ['service' => 'KMR', 'bed_class' => 'class_1', 'amount' => 400000],
                ['service' => 'KMR', 'bed_class' => 'vip', 'amount' => 750000],
                ['service' => 'ADM-RI', 'amount' => 50000],
            ],
            'tariff_valid_from' => '2026-01-01',
            'patients' => self::patients(),
            'case_notes' => self::caseNotes(),
            'record_history' => self::recordHistory(),
            'ancillary_results' => [
                'LAB-DL' => 'Hasil contoh (fiktif): Hb 13,2 g/dL; leukosit 11.800/µL; trombosit 245.000/µL.',
                'LAB-GDS' => 'Hasil contoh (fiktif): GDS 182 mg/dL.',
                'RAD-THX' => 'Hasil contoh (fiktif): tampak infiltrat di lapang bawah paru kanan.',
                'FARM-RESEP' => 'Resep diserahkan sesuai daftar obat simulasi (fiktif).',
            ],
        ];
    }

    /**
     * Paket dasar + 40 pasien riwayat (SIM-000021 dst.) + riwayat pelayanan 30 hari yang sudah
     * tuntas. Dipakai untuk latihan U-03 agar dasbor dan laporan punya data yang cukup.
     *
     * @return array<string, mixed>
     */
    public static function monthPayload(): array
    {
        $history = (new MonthlyHistory)->generate();
        $payload = self::payload();

        $payload['patients'] = [
            ...$payload['patients'],
            ...array_map(fn (array $patient) => array_diff_key($patient, ['is_child' => true]), $history['patients']),
        ];
        $payload['bulk_history'] = $history['visits'];

        return $payload;
    }

    /**
     * Kesalahan yang sengaja ditanam untuk umpan balik otomatis.
     *
     * @return list<array<string, string>>
     */
    public static function traps(): array
    {
        return [
            [
                'key' => 'duplicate_patient',
                'unit' => 'U-01',
                'rm_number' => 'SIM-000007',
                'message' => 'Pasien "Siti Rahmawati" sudah terdaftar dengan No. RM SIM-000007. Cari pasien lama dulu; jangan membuat No. RM baru.',
            ],
            [
                'key' => 'inactive_jkn',
                'unit' => 'U-01',
                'rm_number' => 'SIM-000012',
                'message' => 'Status kepesertaan JKN (tiruan) pasien SIM-000012 tidak aktif. Penjamin harus diganti menjadi Umum atau ditunda sesuai SOP.',
            ],
            [
                'key' => 'incomplete_record',
                'unit' => 'U-02',
                'rm_number' => 'SIM-000003',
                'checklist_item' => 'signature',
                'message' => 'RME rawat inap pasien SIM-000003 belum disahkan (tanda tangan petugas simulasi). Berkas harus dikembalikan ke Petugas Pelayanan untuk dilengkapi.',
            ],
            ...RsuLogisticsData::traps(),
            ...RsuFinanceData::traps(),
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
            'U-01' => [
                'existing_patient_rm' => 'SIM-000007',
                'patient_count_before_practice' => 20,
                'bed_count' => 10,
            ],
            'U-02' => [
                'incomplete_record_rm' => 'SIM-000003',
                'final_record_rm' => 'SIM-000004',
                // Kunci jawaban pengodean latihan per pasien (dari catatan kasus).
                'practice_codes' => collect(self::caseNotes())->pluck('practice_code', 'rm_number')->all(),
            ],
            'U-03' => [
                // Hasil pemeriksaan awal berkas latihan impor. Rincian baris salah & koreksinya
                // dihitung dari PracticeFiles::answerKey() karena tanggalnya mengikuti periode workspace.
                'practice_imports' => [
                    'basic' => ['rows' => 20, 'accepted' => 18, 'rejected' => 2, 'usable' => 20],
                    'complete' => ['rows' => 30, 'accepted' => 23, 'rejected' => 7, 'usable' => 29],
                ],
            ],
            'U-05B' => [
                'example_outpatient_bill' => [
                    'services' => ['REG', 'KONS-UMUM', 'LAB-DL'],
                    'total' => 190000,
                ],
                'example_inpatient_bill' => [
                    'services' => ['REG', 'IGD-TRIASE', 'ADM-RI', 'KMR class_3 x 3 hari'],
                    'total' => 650000,
                ],
                // Total tagihan kunjungan riwayat (layanan × tarif yang berlaku).
                'history_bills' => [
                    'SIM-000001' => 100000,
                    'SIM-000002' => 190000,
                    'SIM-000003' => 650000,
                    'SIM-000004' => 210000,
                    'SIM-000013' => 175000,
                ],
                // Keuangan lanjutan (Tahap 2): anggaran & tagihan pemasok.
                ...RsuFinanceData::expectedResults(),
            ],
            'U-05C' => RsuLogisticsData::expectedResults(),
        ];
    }

    /**
     * 20 pasien fiktif. Kolom: rm, nama, NIK fiktif, tgl lahir, jenis kelamin, alamat, penjamin.
     *
     * @return list<array<string, string|null>>
     */
    private static function patients(): array
    {
        $rows = [
            ['Ahmad Fauzi', '1985-03-12', 'male', 'JKN'],
            ['Budi Santoso', '1978-07-25', 'male', 'UMUM'],
            ['Citra Lestari', '1992-11-02', 'female', 'JKN'],
            ['Dewi Anggraeni', '1969-01-18', 'female', 'ASR'],
            ['Eko Prasetyo', '2001-05-30', 'male', 'UMUM'],
            ['Fitri Handayani', '1995-09-14', 'female', 'JKN'],
            ['Siti Rahmawati', '1988-04-21', 'female', 'JKN'],
            ['Hendra Wijaya', '1974-12-09', 'male', 'ASR'],
            ['Indah Permatasari', '2018-06-03', 'female', 'JKN'],
            ['Joko Susilo', '1960-08-17', 'male', 'JKN'],
            ['Kartika Sari', '1999-02-27', 'female', 'UMUM'],
            ['Lukman Hakim', '1983-10-05', 'male', 'JKN'],
            ['Mega Utami', '2020-01-15', 'female', 'JKN'],
            ['Nur Hidayat', '1971-03-29', 'male', 'UMUM'],
            ['Oktaviani Putri', '1997-10-10', 'female', 'ASR'],
            ['Putra Ramadhan', '2015-07-08', 'male', 'JKN'],
            ['Rina Marlina', '1980-05-19', 'female', 'JKN'],
            ['Sigit Purnomo', '1966-11-23', 'male', 'UMUM'],
            ['Tri Wahyuni', '1990-12-31', 'female', 'JKN'],
            ['Wahyu Kurniawan', '1987-06-16', 'male', 'ASR'],
        ];

        $patients = [];

        foreach ($rows as $index => [$name, $birthDate, $sex, $payer]) {
            $seq = str_pad((string) ($index + 1), 6, '0', STR_PAD_LEFT);
            $patients[] = [
                'rm_number' => 'SIM-'.$seq,
                'name' => $name,
                'nik' => '9999000000'.$seq,
                'birth_date' => $birthDate,
                'sex' => $sex,
                'address' => 'Jl. Contoh No. '.($index + 1).', Kel. Fiktif, Kota Simulasi',
                'phone' => '0800000'.str_pad((string) ($index + 1), 5, '0', STR_PAD_LEFT),
                'payer' => $payer,
                'jkn_number' => $payer === 'JKN' ? '9999000'.$seq : null,
            ];
        }

        return $patients;
    }

    /**
     * Catatan kasus fiktif untuk latihan pengisian RME (bukan acuan medis).
     *
     * @return list<array<string, string>>
     */
    private static function caseNotes(): array
    {
        return [
            ['rm_number' => 'SIM-000001', 'complaint' => 'Batuk dan pilek 4 hari (fiktif).', 'practice_code' => 'J06.9'],
            ['rm_number' => 'SIM-000003', 'complaint' => 'Demam tinggi 3 hari, rawat inap 3 hari lalu pulang (fiktif).', 'practice_code' => 'A91'],
            ['rm_number' => 'SIM-000004', 'complaint' => 'Kontrol tekanan darah rutin (fiktif).', 'practice_code' => 'I10'],
            ['rm_number' => 'SIM-000007', 'complaint' => 'Nyeri ulu hati sejak kemarin (fiktif).', 'practice_code' => 'K29.7'],
            ['rm_number' => 'SIM-000010', 'complaint' => 'Kontrol gula darah (fiktif).', 'practice_code' => 'E11.9'],
            ['rm_number' => 'SIM-000013', 'complaint' => 'Diare sejak pagi (fiktif).', 'practice_code' => 'A09'],
        ];
    }

    /**
     * Riwayat kunjungan lampau beserta RME-nya, agar latihan U-02 bisa dimulai tanpa
     * mengerjakan U-01 dulu. Isi formulir hanyalah teks latihan fiktif (AGENT.md §2.3).
     * Tanggal dihitung mundur dari saat workspace diisi (days_ago).
     *
     * @return list<array<string, mixed>>
     */
    private static function recordHistory(): array
    {
        return [
            [
                // Draf lengkap: siap dicek kelengkapan, dikode, diverifikasi, lalu difinalisasi.
                'rm_number' => 'SIM-000001', 'unit' => 'POLI-UMUM', 'doctor' => 'PGW-001', 'payer' => 'JKN',
                'visit_type' => 'outpatient', 'days_ago' => 6,
                'services' => ['REG', 'KONS-UMUM'],
                'record' => [
                    'status' => 'draft',
                    'form' => [
                        'complaint' => 'Batuk dan pilek 4 hari (fiktif).',
                        'examination' => 'Keadaan umum baik. Tenggorokan tampak kemerahan (teks latihan).',
                        'diagnosis_text' => 'Infeksi saluran pernapasan atas (teks latihan).',
                        'procedure_text' => 'Wawancara dan pemeriksaan fisik umum.',
                        'plan' => 'Edukasi istirahat cukup; kontrol bila keluhan menetap (teks latihan).',
                        'provider_name' => 'dr. Andika Pratama (fiktif)',
                        'signed' => true,
                    ],
                ],
            ],
            [
                // JEBAKAN incomplete_record: rawat inap, ringkasan pulang ada, tetapi belum disahkan.
                'rm_number' => 'SIM-000003', 'unit' => 'IGD', 'doctor' => 'PGW-005', 'payer' => 'JKN',
                'visit_type' => 'inpatient', 'days_ago' => 5,
                'admission' => ['bed' => 'MLT-04', 'days' => 3, 'discharge_status' => 'recovered'],
                'services' => ['REG', 'IGD-TRIASE', 'ADM-RI', ['code' => 'KMR', 'qty' => 3, 'bed_class' => 'class_3']],
                'record' => [
                    'status' => 'draft',
                    'form' => [
                        'complaint' => 'Demam tinggi 3 hari, rawat inap 3 hari lalu pulang (fiktif).',
                        'examination' => 'Keadaan umum lemah saat masuk; membaik selama perawatan (teks latihan).',
                        'diagnosis_text' => 'Demam berdarah dengue (teks latihan).',
                        'procedure_text' => 'Pemasangan infus; pemeriksaan darah berkala (teks latihan).',
                        'plan' => 'Kontrol ke poli 3 hari setelah pulang (teks latihan).',
                        'discharge_summary' => 'Pasien dirawat 3 hari di Bangsal Melati, pulang dalam keadaan membaik (teks latihan).',
                        'provider_name' => 'dr. Fajar Nugroho (fiktif)',
                        'signed' => false,
                    ],
                ],
            ],
            [
                // Sudah final: untuk latihan koreksi lewat adendum dan permintaan salinan.
                'rm_number' => 'SIM-000004', 'unit' => 'POLI-PD', 'doctor' => 'PGW-004', 'payer' => 'ASR',
                'visit_type' => 'outpatient', 'days_ago' => 10,
                'services' => ['REG', 'KONS-SPES', 'LAB-GDS'],
                'record' => [
                    'status' => 'final',
                    'form' => [
                        'complaint' => 'Kontrol tekanan darah rutin (fiktif).',
                        'examination' => 'Keadaan umum baik (teks latihan).',
                        'diagnosis_text' => 'Hipertensi (teks latihan).',
                        'procedure_text' => 'Wawancara dan pemeriksaan fisik umum.',
                        'plan' => 'Kontrol rutin bulan depan (teks latihan).',
                        'provider_name' => 'dr. Lestari Wulan, Sp.PD (fiktif)',
                        'signed' => true,
                    ],
                    'codes' => [
                        ['code' => 'I10', 'primary' => true],
                        ['code' => '89.7'],
                    ],
                ],
            ],
            [
                // Draf yang belum selesai diisi: latihan Petugas Pelayanan melengkapi formulir.
                'rm_number' => 'SIM-000013', 'unit' => 'POLI-ANAK', 'doctor' => 'PGW-003', 'payer' => 'JKN',
                'visit_type' => 'outpatient', 'days_ago' => 2,
                'services' => ['REG', 'KONS-SPES'],
                'record' => [
                    'status' => 'draft',
                    'form' => [
                        'complaint' => 'Diare sejak pagi (fiktif).',
                        'provider_name' => 'dr. Bayu Saputra, Sp.A (fiktif)',
                        'signed' => false,
                    ],
                ],
            ],
            [
                // Pasien Umum (bayar sendiri): latihan kasir menerima pembayaran tunai/non-tunai.
                'rm_number' => 'SIM-000002', 'unit' => 'POLI-UMUM', 'doctor' => 'PGW-002', 'payer' => 'UMUM',
                'visit_type' => 'outpatient', 'days_ago' => 1,
                'services' => ['REG', 'KONS-UMUM', 'LAB-DL'],
                'record' => [
                    'status' => 'final',
                    'form' => [
                        'complaint' => 'Batuk berdahak dan demam ringan 3 hari (fiktif).',
                        'examination' => 'Keadaan umum baik (teks latihan).',
                        'diagnosis_text' => 'Infeksi saluran pernapasan atas (teks latihan).',
                        'procedure_text' => 'Pemeriksaan fisik umum; pemeriksaan darah lengkap.',
                        'plan' => 'Edukasi minum cukup; kontrol bila keluhan menetap (teks latihan).',
                        'provider_name' => 'dr. Ratna Kusuma (fiktif)',
                        'signed' => true,
                    ],
                    'codes' => [
                        ['code' => 'J06.9', 'primary' => true],
                    ],
                ],
            ],
            [
                // JEBAKAN duplicate_payment (U-05B): tagihan Rp100.000 sudah lunas, tetapi kasir
                // mencatat pembayaran tunai dua kali dalam 2 menit. Ditemukan saat rekonsiliasi (R-1, R-4)
                // lalu dikoreksi lewat koreksi pembayaran yang disetujui. Ditaruh paling akhir agar
                // nomor kunjungan riwayat lain tidak bergeser.
                'rm_number' => 'SIM-000014', 'unit' => 'POLI-UMUM', 'doctor' => 'PGW-001', 'payer' => 'UMUM',
                'visit_type' => 'outpatient', 'days_ago' => 4,
                'services' => ['REG', 'KONS-UMUM'],
                'bill' => [
                    'payments' => [
                        ['method' => 'cash', 'amount' => 100000, 'minutes_after' => 15],
                        ['method' => 'cash', 'amount' => 100000, 'minutes_after' => 17],
                    ],
                ],
                'record' => [
                    'status' => 'final',
                    'form' => [
                        'complaint' => 'Nyeri ulu hati sejak 2 hari (fiktif).',
                        'examination' => 'Keadaan umum baik (teks latihan).',
                        'diagnosis_text' => 'Gastritis (teks latihan).',
                        'procedure_text' => 'Wawancara dan pemeriksaan fisik umum.',
                        'plan' => 'Edukasi pola makan teratur (teks latihan).',
                        'provider_name' => 'dr. Andika Pratama (fiktif)',
                        'signed' => true,
                    ],
                    'codes' => [
                        ['code' => 'K29.7', 'primary' => true],
                    ],
                ],
            ],
        ];
    }
}
