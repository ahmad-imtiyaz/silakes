<?php

namespace App\Simulation\Datasets;

/**
 * Data latihan penggajian dan klaim penjamin RSU Sehat Bersama (Tahap 3, docs/erd/20-u05b-pengembangan.md
 * bagian E–F). Semua angka fiktif buatan sendiri: gaji per profesi, tunjangan per jabatan, persentase potongan
 * latihan, tarif paket latihan JKN tiruan (bukan INA-CBG), dan tujuh kunjungan klaim bulan lalu.
 */
final class RsuPayrollClaimData
{
    /** Gaji pokok fiktif per profesi (kelompok gaji). Dokter spesialis mitra tidak digaji. */
    private const BASE_SALARIES = [
        'Dokter umum' => 6000000,
        'Apoteker' => 5000000,
        'Perawat' => 3500000,
        'Analis laboratorium' => 3400000,
        'Radiografer' => 3400000,
        'Perekam medis' => 3200000,
        'Administrasi keuangan' => 3000000,
        'Tenaga teknis kefarmasian' => 3000000,
    ];

    /** Tunjangan tetap per jabatan; jabatan lain memakai tunjangan bawaan. */
    private const POSITION_ALLOWANCES = [
        'Dokter Poli Umum' => 750000,
        'Dokter Jaga IGD' => 1000000,
        'Apoteker Penanggung Jawab' => 1250000,
        'Kepala Ruang IGD' => 1500000,
    ];

    private const DEFAULT_ALLOWANCE = 500000;

    private const HONORARIUM = 2500000;

    /**
     * Kolom gaji pegawai paket: mitra tidak digaji, honorer honor tetap tanpa tunjangan, lainnya gaji pokok
     * per profesi + tunjangan per jabatan.
     *
     * @return array{payroll_group: string, base_salary?: int, allowance?: int}
     */
    public static function salaryFields(string $profession, ?string $position, string $employmentType): array
    {
        return match ($employmentType) {
            'partner' => ['payroll_group' => 'none'],
            'honorary' => ['payroll_group' => 'honorarium', 'base_salary' => self::HONORARIUM, 'allowance' => 0],
            default => [
                'payroll_group' => 'salary',
                'base_salary' => self::BASE_SALARIES[$profession] ?? 0,
                'allowance' => self::POSITION_ALLOWANCES[$position ?? ''] ?? self::DEFAULT_ALLOWANCE,
            ],
        };
    }

    /**
     * @return array<string, mixed>
     */
    public static function payload(): array
    {
        return [
            // Angka latihan, bukan aturan pajak atau iuran resmi; dibekukan di daftar gaji saat disusun.
            'payroll_settings' => [
                'contribution_rate' => 3,
                'tax_rate' => 5,
                'tax_threshold' => 4500000,
                'default_allowance' => self::DEFAULT_ALLOWANCE,
                'honorarium' => self::HONORARIUM,
                'base_salaries' => self::BASE_SALARIES,
                'position_allowances' => self::POSITION_ALLOWANCES,
            ],
            // Tarif paket latihan JKN tiruan per kelompok kasus (bukan tarif INA-CBG). Kelas VIP dibayar tarif kelas 1.
            'claim_tariffs' => [
                ['code' => 'RJ-01', 'name' => 'Infeksi saluran napas & demam', 'care_type' => 'outpatient', 'diagnosis_codes' => ['J06.9', 'J18.9', 'R50.9'], 'amount' => 120000],
                ['code' => 'RJ-02', 'name' => 'Gangguan pencernaan', 'care_type' => 'outpatient', 'diagnosis_codes' => ['A09', 'K29.7'], 'amount' => 130000],
                ['code' => 'RJ-03', 'name' => 'Kontrol penyakit kronis', 'care_type' => 'outpatient', 'diagnosis_codes' => ['I10', 'E11.9'], 'amount' => 180000],
                ['code' => 'RJ-04', 'name' => 'Nyeri punggung & otot', 'care_type' => 'outpatient', 'diagnosis_codes' => ['M54.5'], 'amount' => 150000],
                ['code' => 'RI-01', 'name' => 'Demam & infeksi', 'care_type' => 'inpatient', 'diagnosis_codes' => ['A91', 'R50.9', 'J18.9'],
                    'amounts' => ['class_3' => 900000, 'class_2' => 1080000, 'class_1' => 1260000]],
                ['code' => 'RI-02', 'name' => 'Gangguan pencernaan', 'care_type' => 'inpatient', 'diagnosis_codes' => ['A09', 'K29.7'],
                    'amounts' => ['class_3' => 800000, 'class_2' => 960000, 'class_1' => 1120000]],
            ],
        ];
    }

    /**
     * Tujuh kunjungan bulan lalu yang tagihannya sudah final dan dialihkan ke penjamin di kasir (siap diklaim).
     * Ditaruh di AKHIR riwayat paket agar nomor kunjungan, tagihan, dan kuitansi riwayat lama tidak bergeser.
     *
     * @return list<array<string, mixed>>
     */
    public static function claimHistory(): array
    {
        $visit = fn (string $rm, string $unit, string $doctor, string $payer, int $day, array $services, int $total, string $status, string $code, array $form, array $extra = []) => [
            'rm_number' => $rm, 'unit' => $unit, 'doctor' => $doctor, 'payer' => $payer,
            'visit_type' => $extra['visit_type'] ?? 'outpatient', 'months_ago' => 1, 'day' => $day,
            ...(isset($extra['admission']) ? ['admission' => $extra['admission']] : []),
            'services' => $services,
            'bill' => ['payments' => [['method' => 'guarantor', 'amount' => $total, 'minutes_after' => 10]]],
            'record' => [
                'status' => $status,
                'form' => [...$form, 'signed' => $status !== 'draft'],
                'codes' => [['code' => $code, 'primary' => true]],
            ],
        ];

        return [
            $visit('SIM-000006', 'POLI-UMUM', 'PGW-001', 'JKN', 4, ['REG', 'KONS-UMUM', 'FARM-RESEP'], 115000, 'final', 'J06.9', [
                'complaint' => 'Demam ringan dan nyeri tenggorokan 2 hari (fiktif).',
                'examination' => 'Keadaan umum baik (teks latihan).',
                'diagnosis_text' => 'Infeksi saluran pernapasan atas (teks latihan).',
                'procedure_text' => 'Pemeriksaan fisik umum.',
                'plan' => 'Obat sesuai resep simulasi; kontrol bila keluhan menetap (teks latihan).',
                'provider_name' => 'dr. Andika Pratama (fiktif)',
            ]),
            $visit('SIM-000007', 'POLI-UMUM', 'PGW-002', 'JKN', 6, ['REG', 'KONS-UMUM', 'FARM-RESEP'], 115000, 'final', 'K29.7', [
                'complaint' => 'Nyeri ulu hati dan mual sejak kemarin (fiktif).',
                'examination' => 'Nyeri tekan ulu hati ringan (teks latihan).',
                'diagnosis_text' => 'Gastritis (teks latihan).',
                'procedure_text' => 'Pemeriksaan fisik umum.',
                'plan' => 'Edukasi pola makan; obat sesuai resep simulasi (teks latihan).',
                'provider_name' => 'dr. Ratna Kusuma (fiktif)',
            ]),
            $visit('SIM-000010', 'POLI-PD', 'PGW-004', 'JKN', 9, ['REG', 'KONS-SPES', 'LAB-GDS'], 210000, 'final', 'E11.9', [
                'complaint' => 'Kontrol gula darah bulanan (fiktif).',
                'examination' => 'Keadaan umum baik (teks latihan).',
                'diagnosis_text' => 'Diabetes melitus tipe 2 (teks latihan).',
                'procedure_text' => 'Pemeriksaan gula darah sewaktu.',
                'plan' => 'Kontrol rutin bulan depan (teks latihan).',
                'provider_name' => 'dr. Lestari Wulan, Sp.PD (fiktif)',
            ]),
            $visit('SIM-000017', 'IGD', 'PGW-005', 'JKN', 11,
                ['REG', 'IGD-TRIASE', 'LAB-DL', 'ADM-RI', ['code' => 'KMR', 'qty' => 3, 'bed_class' => 'class_3']], 740000, 'final', 'A91', [
                    'complaint' => 'Demam tinggi 4 hari disertai lemas (fiktif).',
                    'examination' => 'Keadaan umum lemah saat masuk; membaik selama perawatan (teks latihan).',
                    'diagnosis_text' => 'Demam berdarah dengue (teks latihan).',
                    'procedure_text' => 'Pemasangan infus; pemeriksaan darah lengkap (teks latihan).',
                    'plan' => 'Kontrol ke poli 3 hari setelah pulang (teks latihan).',
                    'discharge_summary' => 'Dirawat 3 hari di Bangsal Melati kelas 3, pulang dalam keadaan membaik (teks latihan).',
                    'provider_name' => 'dr. Fajar Nugroho (fiktif)',
                ], ['visit_type' => 'inpatient', 'admission' => ['bed' => 'MLT-02', 'days' => 3, 'discharge_status' => 'recovered']]),
            // JEBAKAN claim_record_not_final: RME masih draf (belum disahkan) → verifikasi klaim pending (VK-3).
            $visit('SIM-000019', 'POLI-UMUM', 'PGW-001', 'JKN', 16, ['REG', 'KONS-UMUM'], 100000, 'draft', 'J06.9', [
                'complaint' => 'Batuk dan pilek 3 hari (fiktif).',
                'examination' => 'Keadaan umum baik (teks latihan).',
                'diagnosis_text' => 'Infeksi saluran pernapasan atas (teks latihan).',
                'procedure_text' => 'Pemeriksaan fisik umum.',
                'plan' => 'Istirahat dan minum cukup (teks latihan).',
                'provider_name' => 'dr. Andika Pratama (fiktif)',
            ]),
            // JEBAKAN claim_inactive_member: kartu JKN tiruan 9999000000012 tidak aktif → tidak layak (VK-1).
            $visit('SIM-000012', 'POLI-UMUM', 'PGW-002', 'JKN', 18, ['REG', 'KONS-UMUM'], 100000, 'final', 'M54.5', [
                'complaint' => 'Nyeri punggung bawah setelah mengangkat barang (fiktif).',
                'examination' => 'Nyeri tekan otot punggung bawah (teks latihan).',
                'diagnosis_text' => 'Nyeri punggung bawah (teks latihan).',
                'procedure_text' => 'Pemeriksaan fisik umum.',
                'plan' => 'Edukasi posisi tubuh; kontrol bila keluhan menetap (teks latihan).',
                'provider_name' => 'dr. Ratna Kusuma (fiktif)',
            ]),
            $visit('SIM-000008', 'POLI-PD', 'PGW-004', 'ASR', 21, ['REG', 'KONS-SPES'], 175000, 'final', 'I10', [
                'complaint' => 'Kontrol tekanan darah (fiktif).',
                'examination' => 'Keadaan umum baik (teks latihan).',
                'diagnosis_text' => 'Hipertensi (teks latihan).',
                'procedure_text' => 'Wawancara dan pemeriksaan fisik umum.',
                'plan' => 'Kontrol rutin bulan depan (teks latihan).',
                'provider_name' => 'dr. Lestari Wulan, Sp.PD (fiktif)',
            ]),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function traps(): array
    {
        return [
            [
                'key' => 'claim_record_not_final',
                'unit' => 'U-05B',
                'rm_number' => 'SIM-000019',
                'message' => 'Kunjungan JKN bulan lalu pasien SIM-000019 sudah ditagihkan ke penjamin, tetapi RME-nya masih draf. Verifikasi klaim memberi hasil pending (VK-3); finalkan RME di Rekam Medis, lalu ajukan lagi di berkas klaim susulan.',
            ],
            [
                'key' => 'claim_inactive_member',
                'unit' => 'U-05B',
                'rm_number' => 'SIM-000012',
                'card_number' => '9999000000012',
                'message' => 'Kartu JKN tiruan pasien SIM-000012 tidak aktif, tetapi kunjungannya bulan lalu tetap dialihkan ke penjamin. Verifikasi klaim memberi hasil tidak layak (VK-1); alihkan tagihannya ke tanggungan pasien lewat koreksi pembayaran jaminan.',
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function expectedResults(): array
    {
        return [
            // Daftar gaji bulan lalu: 25 pegawai (tanpa dua dokter mitra, PGW-022 nonaktif, dan PGW-029 yang baru
            // mulai bulan ini); lembur dari rekap RLB- bulan lalu yang diteruskan di U-05A.
            'payroll' => [
                'month' => 'previous', 'employees' => 25,
                'salary' => 114050000, 'overtime' => 425000, 'gross' => 114475000,
                'contribution' => 3346500, 'tax' => 725000, 'net' => 110403500,
                'examples' => [
                    'PGW-016' => ['gross' => 4070000, 'contribution' => 120000, 'tax' => 0, 'net' => 3950000],
                    'PGW-005' => ['gross' => 7250000, 'contribution' => 210000, 'tax' => 137500, 'net' => 6902500],
                ],
            ],
            'claim_jkn' => [
                'month' => 'previous', 'payer' => 'JKN', 'visits' => 6, 'bill_amount' => 1380000,
                'eligible' => 4, 'eligible_bill_amount' => 1180000, 'approved_amount' => 1330000, 'difference' => 150000,
                'pending' => ['SIM-000019'], 'rejected' => ['SIM-000012'],
            ],
            'claim_resubmission' => ['rm_number' => 'SIM-000019', 'tariff' => 'RJ-01', 'approved_amount' => 120000],
            'claim_rejected_transfer' => ['rm_number' => 'SIM-000012', 'patient_receivable' => 100000],
            'claim_insurance' => ['month' => 'previous', 'payer' => 'ASR', 'rm_number' => 'SIM-000008', 'approved_amount' => 175000, 'difference' => 0],
        ];
    }
}
