<?php

namespace App\Simulation\Datasets;

/**
 * Data keuangan U-05B lanjutan untuk paket RSU Sehat Bersama (rancangan docs/erd/12).
 * Semua kode akun, pusat biaya, nomor tagihan, dan pemasok FIKTIF (bukan bagan akun resmi).
 *
 * Bukti praktik: pesanan awal PO-0001 (BMHP, Gudang Farmasi) langsung menjadi komitmen
 * Rp930.000 pada anggaran BMHP Instalasi Farmasi (pagu Rp12.000.000). Tagihan masuk tiruan
 * dari CV Alkes Nusantara Fiktif menagih kasa Rp8.000 padahal harga pesanan Rp7.500
 * (jebakan invoice_price_mismatch) sehingga harus dikembalikan, sedangkan tagihan Toko Alat
 * Tulis Simulasi untuk PO-0002 cocok setelah barangnya diterima lalu dibayar (BKK-0001).
 *
 * Biaya layanan (bukti praktik "biaya langsung Rp8.000.000 + alokasi Rp2.000.000, volume 100 →
 * Rp100.000"): kasus lembar biaya pemeriksaan darah lengkap di Laboratorium bulan lalu, tarif
 * Rp90.000 sehingga selisihnya −Rp10.000. Jebakan duplicate_payment: tagihan riwayat SIM-000014
 * dibayar tunai dua kali (lihat record_history paket utama).
 */
final class RsuFinanceData
{
    /**
     * @return array<string, mixed>
     */
    public static function payload(): array
    {
        return [
            'accounts' => [
                ['code' => '1.1.01', 'name' => 'Kas', 'type' => 'cash'],
                ['code' => '1.1.02', 'name' => 'Bank (simulasi)', 'type' => 'cash'],
                ['code' => '1.2.01', 'name' => 'Piutang pasien', 'type' => 'receivable'],
                ['code' => '1.2.02', 'name' => 'Piutang penjamin', 'type' => 'receivable'],
                ['code' => '1.3.01', 'name' => 'Aset tetap – peralatan', 'type' => 'fixed_asset'],
                ['code' => '1.3.02', 'name' => 'Akumulasi penyusutan peralatan', 'type' => 'fixed_asset', 'normal_balance' => 'credit'],
                ['code' => '2.1.01', 'name' => 'Utang pemasok', 'type' => 'payable'],
                // Tahap 3 (rancangan 20): akun jurnal berpasangan, penggajian, dan klaim.
                ['code' => '2.1.02', 'name' => 'Utang gaji', 'type' => 'payable'],
                ['code' => '2.1.03', 'name' => 'Utang potongan gaji', 'type' => 'payable'],
                ['code' => '3.1.01', 'name' => 'Ekuitas', 'type' => 'equity'],
                ['code' => '4.1.01', 'name' => 'Pendapatan jasa rawat jalan', 'type' => 'revenue'],
                ['code' => '4.1.02', 'name' => 'Pendapatan jasa IGD', 'type' => 'revenue'],
                ['code' => '4.1.03', 'name' => 'Pendapatan jasa penunjang', 'type' => 'revenue'],
                ['code' => '4.1.04', 'name' => 'Pendapatan jasa rawat inap', 'type' => 'revenue'],
                ['code' => '4.1.05', 'name' => 'Pendapatan administrasi', 'type' => 'revenue'],
                ['code' => '4.1.06', 'name' => 'Selisih klaim penjamin', 'type' => 'revenue'],
                ['code' => '5.1.01', 'name' => 'Belanja obat', 'type' => 'expense'],
                ['code' => '5.1.02', 'name' => 'Belanja BMHP', 'type' => 'expense'],
                ['code' => '5.1.03', 'name' => 'Belanja barang umum', 'type' => 'expense'],
                ['code' => '5.2.01', 'name' => 'Beban pegawai', 'type' => 'expense'],
                ['code' => '5.2.02', 'name' => 'Beban listrik, air & kebersihan', 'type' => 'expense'],
                ['code' => '5.2.03', 'name' => 'Beban pemeliharaan alat', 'type' => 'expense'],
                ['code' => '5.2.04', 'name' => 'Beban penyusutan', 'type' => 'expense'],
                ['code' => '5.3.01', 'name' => 'Belanja modal peralatan', 'type' => 'expense'],
                ['code' => '5.4.01', 'name' => 'Beban piutang tak tertagih', 'type' => 'expense'],
                ['code' => '5.4.02', 'name' => 'Kerugian penghapusan aset', 'type' => 'expense'],
            ],
            // Pemetaan akun jurnal (rancangan 20 bagian A): kunci JournalAccountKey => kode akun.
            'journal_mappings' => [
                'cash' => '1.1.01', 'bank' => '1.1.02',
                'patient_receivable' => '1.2.01', 'payer_receivable' => '1.2.02',
                'fixed_asset' => '1.3.01', 'accumulated_depreciation' => '1.3.02',
                'supplier_payable' => '2.1.01', 'salary_payable' => '2.1.02', 'deduction_payable' => '2.1.03',
                'equity' => '3.1.01',
                'default_revenue' => '4.1.05', 'claim_difference' => '4.1.06',
                'salary_expense' => '5.2.01', 'depreciation_expense' => '5.2.04', 'disposal_loss' => '5.4.02',
            ],
            // Saldo awal hari pertama bulan lalu (tafsiran bawaan 4): kas & bank fiktif; piutang, utang, aset tetap,
            // dan akumulasi penyusutan dihitung dari data paket per tanggal itu; ekuitas = penyeimbang.
            'opening_balances' => ['date' => 'previous_month_start', 'cash' => 25000000, 'bank' => 450000000],
            // Transaksi tanpa dokumen di aplikasi → latihan jurnal umum (kasus buatan sendiri, angka fiktif).
            'general_journal_cases' => [
                ['key' => 'utilities', 'title' => 'Tagihan listrik, air & kebersihan bulan lalu (tiruan)', 'document' => 'UTL-SIM-0001',
                    'month' => 'previous', 'day' => 20, 'amount' => 4800000, 'debit' => '5.2.02', 'credit' => '1.1.02', 'cost_center' => 'PB-10',
                    'note' => 'Tagihan utilitas gedung bulan lalu sudah dibayar lewat bank (simulasi) pada tanggal 20. Dokumennya tidak ada di aplikasi, jadi dicatat dengan jurnal umum dan dibebankan ke Bagian Umum.'],
            ],
            'cost_centers' => [
                ['code' => 'PB-01', 'name' => 'Poli Umum', 'type' => 'revenue', 'unit' => 'POLI-UMUM'],
                ['code' => 'PB-02', 'name' => 'Poli Anak', 'type' => 'revenue', 'unit' => 'POLI-ANAK'],
                ['code' => 'PB-03', 'name' => 'Poli Penyakit Dalam', 'type' => 'revenue', 'unit' => 'POLI-PD'],
                ['code' => 'PB-04', 'name' => 'IGD', 'type' => 'revenue', 'unit' => 'IGD'],
                ['code' => 'PB-05', 'name' => 'Laboratorium', 'type' => 'revenue', 'unit' => 'LAB'],
                ['code' => 'PB-06', 'name' => 'Radiologi', 'type' => 'revenue', 'unit' => 'RAD'],
                ['code' => 'PB-07', 'name' => 'Instalasi Farmasi', 'type' => 'revenue', 'unit' => 'FARM'],
                ['code' => 'PB-08', 'name' => 'Rawat Inap', 'type' => 'revenue'],
                ['code' => 'PB-09', 'name' => 'Rekam Medis', 'type' => 'support', 'unit' => 'RM'],
                ['code' => 'PB-10', 'name' => 'Bagian Umum', 'type' => 'support'],
                ['code' => 'PB-11', 'name' => 'Keuangan & Kasir', 'type' => 'administrative', 'unit' => 'KASIR'],
                ['code' => 'PB-12', 'name' => 'Direksi & Administrasi Umum', 'type' => 'administrative'],
            ],
            // Jenis layanan → akun pendapatan (+ pusat biaya bila jelas).
            'service_type_finance' => [
                ['service' => 'REG', 'account' => '4.1.05'],
                ['service' => 'KONS-UMUM', 'account' => '4.1.01', 'cost_center' => 'PB-01'],
                ['service' => 'KONS-SPES', 'account' => '4.1.01'],
                ['service' => 'IGD-TRIASE', 'account' => '4.1.02', 'cost_center' => 'PB-04'],
                ['service' => 'LAB-DL', 'account' => '4.1.03', 'cost_center' => 'PB-05'],
                ['service' => 'LAB-GDS', 'account' => '4.1.03', 'cost_center' => 'PB-05'],
                ['service' => 'RAD-THX', 'account' => '4.1.03', 'cost_center' => 'PB-06'],
                ['service' => 'FARM-RESEP', 'account' => '4.1.03', 'cost_center' => 'PB-07'],
                ['service' => 'KMR', 'account' => '4.1.04', 'cost_center' => 'PB-08'],
                ['service' => 'ADM-RI', 'account' => '4.1.05', 'cost_center' => 'PB-08'],
            ],
            // Barang → akun belanja menurut kategori.
            'item_category_accounts' => ['pharmacy' => '5.1.01', 'bmhp' => '5.1.02', 'general' => '5.1.03'],
            // Barang aset (Tahap 3) → akun belanja modal (menimpa akun kategori).
            'item_accounts' => ['UMM-005' => '5.3.01', 'UMM-006' => '5.3.01'],
            // Lokasi stok → pusat biaya (Area Karantina tidak).
            'location_cost_centers' => ['GF' => 'PB-07', 'GU' => 'PB-10', 'IGD' => 'PB-04', 'POLI-UMUM' => 'PB-01', 'MLT' => 'PB-08', 'URM' => 'PB-09'],
            // Anggaran disetujui untuk tahun berjalan (dan tahun pesanan awal bila berbeda).
            'budgets' => [
                ['cost_center' => 'PB-07', 'notes' => 'Anggaran belanja persediaan Instalasi Farmasi (simulasi)', 'lines' => [
                    ['account' => '5.1.01', 'description' => 'Belanja obat rutin', 'volume' => 12, 'unit' => 'bulan', 'unit_price' => 1500000, 'funding_source' => 'service_revenue'],
                    ['account' => '5.1.02', 'description' => 'Belanja BMHP rutin', 'volume' => 12, 'unit' => 'bulan', 'unit_price' => 1000000, 'funding_source' => 'service_revenue'],
                ]],
                ['cost_center' => 'PB-10', 'notes' => 'Anggaran belanja barang umum Bagian Umum (simulasi)', 'lines' => [
                    ['account' => '5.1.03', 'description' => 'Belanja alat tulis & barang umum', 'volume' => 12, 'unit' => 'bulan', 'unit_price' => 600000, 'funding_source' => 'service_revenue'],
                    // Tahap 3: pagu belanja modal untuk PO-0003 (kursi roda).
                    ['account' => '5.3.01', 'description' => 'Belanja modal peralatan (kursi roda)', 'volume' => 1, 'unit' => 'paket', 'unit_price' => 5000000, 'funding_source' => 'service_revenue'],
                ]],
            ],
            // Kasus latihan lembar biaya (angka dari dosen, bukan data nyata); periode = bulan lalu.
            'cost_case' => [
                'service' => 'LAB-DL',
                'cost_center' => 'PB-05',
                'period' => 'previous_month',
                'volume' => 100,
                'volume_note' => 'Kasus latihan: 100 pemeriksaan darah lengkap bulan lalu.',
                'direct' => [
                    ['account' => '5.1.02', 'description' => 'Reagen & BMHP pemeriksaan darah', 'amount' => 5000000],
                    ['account' => '5.2.01', 'description' => 'Jasa petugas laboratorium', 'amount' => 3000000],
                ],
                'shared' => [
                    ['account' => '5.2.02', 'description' => 'Listrik, air & kebersihan gedung', 'amount' => 10000000,
                        'allocation_base' => 'Luas ruangan (m²)', 'base_value' => 20, 'base_total' => 100],
                ],
            ],
            // Tagihan masuk tiruan dari pemasok fiktif (✅ Keputusan 4 rancangan 12).
            'supplier_invoices' => [
                ['number' => 'ANF/INV/0417', 'supplier' => 'SUP-02', 'po' => 'PO-0001', 'days_ago' => 1, 'due_in_days' => 30,
                    'notes' => 'Tagihan tiruan untuk pesanan BMHP rutin.', 'lines' => [
                        ['item' => 'BHP-001', 'quantity' => 100, 'unit_price' => 8000],
                        ['item' => 'BHP-002', 'quantity' => 100, 'unit_price' => 1800],
                    ]],
                ['number' => 'TATS-0092', 'supplier' => 'SUP-03', 'po' => 'PO-0002', 'days_ago' => 1, 'due_in_days' => 30,
                    'notes' => 'Tagihan tiruan untuk pesanan alat tulis bulanan.', 'lines' => [
                        ['item' => 'UMM-001', 'quantity' => 10, 'unit_price' => 55000],
                    ]],
            ],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function traps(): array
    {
        return [
            [
                'key' => 'invoice_price_mismatch',
                'unit' => 'U-05B',
                'po_number' => 'PO-0001',
                'supplier_invoice_number' => 'ANF/INV/0417',
                'item_code' => 'BHP-001',
                'invoice_price' => 8000,
                'order_price' => 7500,
                'message' => 'Tagihan CV Alkes Nusantara Fiktif ANF/INV/0417 menagih kasa steril Rp8.000 per bungkus, padahal harga di pesanan PO-0001 Rp7.500. Tagihan tidak cocok (C-1) dan harus dikembalikan ke pemasok, bukan dibayar.',
            ],
            [
                'key' => 'duplicate_payment',
                'unit' => 'U-05B',
                'rm_number' => 'SIM-000014',
                'amount' => 100000,
                'message' => 'Tagihan kunjungan riwayat pasien SIM-000014 (Rp100.000) tercatat dibayar tunai dua kali dalam 2 menit sehingga kelebihan Rp100.000. Temukan lewat rekonsiliasi (pembayaran ganda dan kelebihan bayar), lalu koreksi salah satu kuitansi dengan persetujuan.',
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function expectedResults(): array
    {
        return [
            'budget_pharmacy_bmhp' => ['cost_center' => 'PB-07', 'account' => '5.1.02', 'ceiling' => 12000000, 'initial_commitment' => 930000, 'order' => 'PO-0001'],
            'budget_general' => ['cost_center' => 'PB-10', 'account' => '5.1.03', 'ceiling' => 7200000, 'initial_commitment' => 550000, 'order' => 'PO-0002'],
            'supplier_invoices' => [
                'returned' => ['supplier_invoice_number' => 'ANF/INV/0417', 'po_number' => 'PO-0001'],
                'paid' => ['supplier_invoice_number' => 'TATS-0092', 'po_number' => 'PO-0002', 'amount' => 550000, 'realization_cost_center' => 'PB-10'],
            ],
            // Biaya per layanan = (8.000.000 + 2.000.000) ÷ 100 = 100.000; tarif 90.000 → selisih −10.000.
            'cost_sheet' => [
                'service' => 'LAB-DL', 'cost_center' => 'PB-05', 'direct' => 8000000, 'allocated' => 2000000,
                'volume' => 100, 'unit_cost' => 100000, 'tariff' => 90000, 'difference' => -10000,
            ],
            // Setelah satu kuitansi ganda dikoreksi: dibayar 100.000, sisa 0, status Lunas.
            'duplicate_payment' => ['rm_number' => 'SIM-000014', 'total' => 100000, 'paid_before' => 200000, 'paid_after' => 100000, 'balance_after' => 0],
            // Jurnal berpasangan (Tahap 3, rancangan 20): saldo awal, jurnal penyusutan bulan lalu, jurnal umum utilitas.
            'ledger' => [
                'opening' => ['number' => 'SA-0001', 'date' => 'previous_month_start', 'cash' => 25000000, 'bank' => 450000000],
                'depreciation_journal' => ['period' => 'previous_month', 'debit' => '5.2.04', 'credit' => '1.3.02', 'amount' => 523750],
                'general_journal' => ['case' => 'utilities', 'debit' => '5.2.02', 'credit' => '1.1.02', 'cost_center' => 'PB-10', 'amount' => 4800000],
            ],
        ];
    }
}
