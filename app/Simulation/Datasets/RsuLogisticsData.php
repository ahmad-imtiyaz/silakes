<?php

namespace App\Simulation\Datasets;

/**
 * Data logistik U-05C untuk paket RSU Sehat Bersama (rancangan: docs/erd/11-u05c-logistik.md).
 *
 * Bukti praktik dokumen Bu Arum: kasa 20 bungkus di Gudang Farmasi (dua bets, kedaluwarsa berbeda)
 * dan 5 di IGD; PO-0001 berisi 100 bungkus siap diterima. Setelah terima 100 dan kirim 30 ke IGD,
 * saldo Gudang Farmasi 90 dan IGD 35.
 *
 * Semua tanggal relatif terhadap saat workspace diisi: received_days_ago (tanggal masuk bets),
 * expires_in_days (negatif = sudah kedaluwarsa), days_ago (riwayat). Saldo bets yang ditulis di sini
 * adalah saldo SAAT INI; saldo awal di kartu stok dihitung mundur dari riwayat sebulan terakhir.
 * Nama barang umum tanpa merek, tanpa dosis atau aturan pakai.
 *
 * Tahap 3 bagian 2 (rancangan 18, angka buatan sendiri): barang dingin reagen + dua titik pantau suhu dengan
 * riwayat 7 hari (jebakan penyimpangan lemari pendingin 22.00–01.30), barang aset kursi roda & tensimeter,
 * PO-0003 kursi roda 2 unit, dan 9 aset awal (penyusutan bulan lalu Rp523.750; printer rusak berat).
 */
final class RsuLogisticsData
{
    /**
     * @return array<string, mixed>
     */
    public static function payload(): array
    {
        return [
            'stock_locations' => [
                ['code' => 'GF', 'name' => 'Gudang Farmasi', 'type' => 'warehouse', 'category' => 'pharmacy'],
                ['code' => 'GU', 'name' => 'Gudang Umum', 'type' => 'warehouse', 'category' => 'general'],
                ['code' => 'IGD', 'name' => 'IGD', 'type' => 'unit', 'unit' => 'IGD'],
                ['code' => 'POLI-UMUM', 'name' => 'Poli Umum', 'type' => 'unit', 'unit' => 'POLI-UMUM'],
                ['code' => 'MLT', 'name' => 'Bangsal Melati', 'type' => 'unit'],
                ['code' => 'URM', 'name' => 'Unit Rekam Medis', 'type' => 'unit', 'unit' => 'RM'],
                ['code' => 'KRT', 'name' => 'Area Karantina', 'type' => 'quarantine'],
            ],
            'suppliers' => [
                ['code' => 'SUP-01', 'name' => 'PT Medika Sejahtera Fiktif', 'contact' => '(000) 111-0001 (fiktif)', 'address' => 'Jl. Contoh Farmasi No. 10, Kota Fiktif', 'lead_time_days' => 5],
                ['code' => 'SUP-02', 'name' => 'CV Alkes Nusantara Fiktif', 'contact' => '(000) 111-0002 (fiktif)', 'address' => 'Jl. Contoh Alkes No. 22, Kota Fiktif', 'lead_time_days' => 7],
                ['code' => 'SUP-03', 'name' => 'Toko Alat Tulis Simulasi', 'contact' => '(000) 111-0003 (fiktif)', 'address' => 'Jl. Contoh Niaga No. 5, Kota Fiktif', 'lead_time_days' => 3],
            ],
            // price = harga satuan dasar (Rp) untuk pesanan dan nilai saldo awal.
            'items' => [
                ['code' => 'FRM-001', 'name' => 'Parasetamol 500 mg tablet', 'category' => 'pharmacy', 'base_unit' => 'tablet', 'package_unit' => 'strip', 'package_size' => 10, 'has_expiry' => true, 'supplier' => 'SUP-01', 'warehouse' => 'GF', 'rack' => 'A-1', 'min_stock' => 300, 'max_stock' => 1000, 'price' => 250],
                ['code' => 'FRM-002', 'name' => 'Cairan infus NaCl 0,9% 500 ml', 'category' => 'pharmacy', 'base_unit' => 'botol', 'package_unit' => 'dus', 'package_size' => 20, 'has_expiry' => true, 'supplier' => 'SUP-01', 'warehouse' => 'GF', 'rack' => 'A-2', 'min_stock' => 40, 'max_stock' => 100, 'price' => 12000],
                ['code' => 'FRM-003', 'name' => 'Oralit sachet', 'category' => 'pharmacy', 'base_unit' => 'sachet', 'package_unit' => 'box', 'package_size' => 10, 'has_expiry' => true, 'supplier' => 'SUP-01', 'warehouse' => 'GF', 'rack' => 'A-3', 'min_stock' => 50, 'max_stock' => 150, 'price' => 1500],
                ['code' => 'BHP-001', 'name' => 'Kasa steril 16×16 cm', 'category' => 'bmhp', 'base_unit' => 'bungkus', 'package_unit' => 'box', 'package_size' => 10, 'has_expiry' => true, 'supplier' => 'SUP-02', 'warehouse' => 'GF', 'rack' => 'B-1', 'min_stock' => 15, 'max_stock' => 150, 'price' => 7500],
                ['code' => 'BHP-002', 'name' => 'Spuit 3 ml', 'category' => 'bmhp', 'base_unit' => 'pcs', 'package_unit' => 'box', 'package_size' => 100, 'has_expiry' => true, 'supplier' => 'SUP-02', 'warehouse' => 'GF', 'rack' => 'B-2', 'min_stock' => 50, 'max_stock' => 300, 'price' => 1800],
                ['code' => 'BHP-003', 'name' => 'Sarung tangan pemeriksaan', 'category' => 'bmhp', 'base_unit' => 'pcs', 'package_unit' => 'box', 'package_size' => 100, 'has_expiry' => true, 'supplier' => 'SUP-02', 'warehouse' => 'GF', 'rack' => 'B-3', 'min_stock' => 100, 'max_stock' => 400, 'price' => 900],
                ['code' => 'BHP-004', 'name' => 'Masker medis', 'category' => 'bmhp', 'base_unit' => 'pcs', 'package_unit' => 'box', 'package_size' => 50, 'has_expiry' => true, 'supplier' => 'SUP-02', 'warehouse' => 'GF', 'rack' => 'B-4', 'min_stock' => 100, 'max_stock' => 400, 'price' => 700],
                ['code' => 'BHP-005', 'name' => 'Kapas alkohol', 'category' => 'bmhp', 'base_unit' => 'lembar', 'package_unit' => 'box', 'package_size' => 100, 'has_expiry' => true, 'supplier' => 'SUP-02', 'warehouse' => 'GF', 'rack' => 'B-5', 'min_stock' => 100, 'max_stock' => 600, 'price' => 300],
                ['code' => 'UMM-001', 'name' => 'Kertas HVS A4 70 gram', 'category' => 'general', 'base_unit' => 'rim', 'package_unit' => 'dus', 'package_size' => 5, 'has_expiry' => false, 'supplier' => 'SUP-03', 'warehouse' => 'GU', 'rack' => 'C-1', 'min_stock' => 10, 'max_stock' => 30, 'price' => 55000],
                ['code' => 'UMM-002', 'name' => 'Map berkas rekam medis', 'category' => 'general', 'base_unit' => 'lembar', 'package_unit' => 'pak', 'package_size' => 50, 'has_expiry' => false, 'supplier' => 'SUP-03', 'warehouse' => 'GU', 'rack' => 'C-2', 'min_stock' => 100, 'max_stock' => 500, 'price' => 2500],
                ['code' => 'UMM-003', 'name' => 'Tinta printer hitam', 'category' => 'general', 'base_unit' => 'botol', 'has_expiry' => false, 'supplier' => 'SUP-03', 'warehouse' => 'GU', 'rack' => 'C-3', 'min_stock' => 4, 'max_stock' => 12, 'price' => 85000],
                ['code' => 'UMM-004', 'name' => 'Sabun cuci tangan cair 500 ml', 'category' => 'general', 'base_unit' => 'botol', 'package_unit' => 'dus', 'package_size' => 12, 'has_expiry' => false, 'supplier' => 'SUP-03', 'warehouse' => 'GU', 'rack' => 'C-4', 'min_stock' => 12, 'max_stock' => 48, 'price' => 25000],
                // Tahap 3: barang dingin (catatan stabilitas fiktif) dan barang aset (tanpa stok, penerimaannya membentuk aset).
                ['code' => 'BHP-006', 'name' => 'Reagen kimia klinik kit (simulasi)', 'category' => 'bmhp', 'base_unit' => 'kit', 'has_expiry' => true, 'supplier' => 'SUP-01', 'warehouse' => 'GF', 'rack' => 'LP-1', 'min_stock' => 2, 'max_stock' => 10, 'price' => 150000,
                    'storage_condition' => 'cold', 'stability_note' => 'Data stabilitas fiktif: simpan 2–8 °C; tidak boleh di atas 8 °C lebih dari 2 jam.'],
                ['code' => 'UMM-005', 'name' => 'Kursi roda standar', 'category' => 'general', 'base_unit' => 'unit', 'has_expiry' => false, 'supplier' => 'SUP-02', 'warehouse' => 'GU', 'min_stock' => 0, 'price' => 1500000,
                    'is_asset' => true, 'asset_group' => 'medical', 'useful_life_months' => 60, 'residual_value' => 0],
                ['code' => 'UMM-006', 'name' => 'Tensimeter digital', 'category' => 'general', 'base_unit' => 'unit', 'has_expiry' => false, 'supplier' => 'SUP-02', 'warehouse' => 'GU', 'min_stock' => 0, 'price' => 1200000,
                    'is_asset' => true, 'asset_group' => 'medical', 'useful_life_months' => 60, 'residual_value' => 0],
            ],
            // Identitas bets (kedaluwarsa, tanggal masuk) ditulis sekali di baris pertama nomor bets itu.
            'stock_batches' => [
                ['item' => 'FRM-001', 'location' => 'GF', 'batch' => 'PCT-2609', 'expires_in_days' => 270, 'received_days_ago' => 60, 'quantity' => 480],
                ['item' => 'FRM-002', 'location' => 'GF', 'batch' => 'INF-2702', 'expires_in_days' => 400, 'received_days_ago' => 50, 'quantity' => 15],
                ['item' => 'FRM-002', 'location' => 'IGD', 'batch' => 'INF-2702', 'quantity' => 6],
                ['item' => 'FRM-003', 'location' => 'GF', 'batch' => 'ORL-2705', 'expires_in_days' => 500, 'received_days_ago' => 55, 'quantity' => 80],
                // Kasa: dua bets di Gudang Farmasi (8 + 12 = 20) untuk latihan FEFO, 5 di IGD.
                ['item' => 'BHP-001', 'location' => 'GF', 'batch' => 'KSA-2611A', 'expires_in_days' => 45, 'received_days_ago' => 75, 'quantity' => 8],
                ['item' => 'BHP-001', 'location' => 'GF', 'batch' => 'KSA-2702B', 'expires_in_days' => 200, 'received_days_ago' => 50, 'quantity' => 12],
                ['item' => 'BHP-001', 'location' => 'IGD', 'batch' => 'KSA-2611A', 'quantity' => 5],
                // Jebakan expired_batch: bets spuit SPT-2512X sudah kedaluwarsa.
                ['item' => 'BHP-002', 'location' => 'GF', 'batch' => 'SPT-2512X', 'expires_in_days' => -10, 'received_days_ago' => 120, 'quantity' => 30],
                ['item' => 'BHP-002', 'location' => 'GF', 'batch' => 'SPT-2706', 'expires_in_days' => 300, 'received_days_ago' => 60, 'quantity' => 120],
                ['item' => 'BHP-002', 'location' => 'IGD', 'batch' => 'SPT-2706', 'quantity' => 20],
                // Jebakan recalled_batch: bets sarung tangan SRT-2603R ditarik pemasok (ada di GF dan IGD).
                ['item' => 'BHP-003', 'location' => 'GF', 'batch' => 'SRT-2603R', 'expires_in_days' => 150, 'received_days_ago' => 70, 'quantity' => 50],
                ['item' => 'BHP-003', 'location' => 'IGD', 'batch' => 'SRT-2603R', 'quantity' => 20],
                ['item' => 'BHP-003', 'location' => 'GF', 'batch' => 'SRT-2609', 'expires_in_days' => 330, 'received_days_ago' => 45, 'quantity' => 150],
                ['item' => 'BHP-004', 'location' => 'GF', 'batch' => 'MSK-2705', 'expires_in_days' => 250, 'received_days_ago' => 50, 'quantity' => 200],
                ['item' => 'BHP-004', 'location' => 'IGD', 'batch' => 'MSK-2705', 'quantity' => 30],
                ['item' => 'BHP-004', 'location' => 'POLI-UMUM', 'batch' => 'MSK-2705', 'quantity' => 25],
                ['item' => 'BHP-005', 'location' => 'GF', 'batch' => 'KPS-2706', 'expires_in_days' => 300, 'received_days_ago' => 50, 'quantity' => 300],
                ['item' => 'BHP-005', 'location' => 'IGD', 'batch' => 'KPS-2706', 'quantity' => 40],
                // Barang tanpa kedaluwarsa: dua bets masuk berbeda untuk latihan FIFO.
                ['item' => 'UMM-001', 'location' => 'GU', 'batch' => 'AWAL-1', 'received_days_ago' => 90, 'quantity' => 4],
                ['item' => 'UMM-001', 'location' => 'GU', 'batch' => 'AWAL-2', 'received_days_ago' => 45, 'quantity' => 8],
                ['item' => 'UMM-001', 'location' => 'URM', 'batch' => 'AWAL-1', 'quantity' => 2],
                ['item' => 'UMM-002', 'location' => 'GU', 'batch' => 'AWAL-1', 'received_days_ago' => 60, 'quantity' => 300],
                ['item' => 'UMM-002', 'location' => 'URM', 'batch' => 'AWAL-1', 'quantity' => 40],
                ['item' => 'UMM-003', 'location' => 'GU', 'batch' => 'AWAL-1', 'received_days_ago' => 60, 'quantity' => 6],
                ['item' => 'UMM-004', 'location' => 'GU', 'batch' => 'AWAL-1', 'received_days_ago' => 60, 'quantity' => 24],
                // Tahap 3: reagen di lemari pendingin Gudang Farmasi (bets terdampak jebakan penyimpangan suhu).
                ['item' => 'BHP-006', 'location' => 'GF', 'batch' => 'RGN-2704', 'expires_in_days' => 120, 'received_days_ago' => 40, 'quantity' => 6],
            ],
            // Riwayat sebulan terakhir (semua days_ago < tanggal masuk bets terbaru, 45 hari).
            'stock_history' => [
                ['days_ago' => 34, 'type' => 'transfer', 'from' => 'GF', 'to' => 'IGD', 'lines' => [
                    ['item' => 'BHP-001', 'batch' => 'KSA-2611A', 'quantity' => 10],
                    ['item' => 'BHP-002', 'batch' => 'SPT-2706', 'quantity' => 30],
                    ['item' => 'BHP-004', 'batch' => 'MSK-2705', 'quantity' => 40],
                    ['item' => 'FRM-002', 'batch' => 'INF-2702', 'quantity' => 10],
                ]],
                ['days_ago' => 30, 'type' => 'usage', 'location' => 'IGD', 'item' => 'BHP-001', 'batch' => 'KSA-2611A', 'quantity' => 3, 'purpose' => 'Perawatan luka (simulasi)'],
                ['days_ago' => 27, 'type' => 'usage', 'location' => 'IGD', 'item' => 'FRM-002', 'batch' => 'INF-2702', 'quantity' => 4, 'purpose' => 'Pemakaian harian IGD (simulasi)'],
                ['days_ago' => 25, 'type' => 'transfer', 'from' => 'GU', 'to' => 'URM', 'lines' => [
                    ['item' => 'UMM-002', 'batch' => 'AWAL-1', 'quantity' => 50],
                    ['item' => 'UMM-001', 'batch' => 'AWAL-1', 'quantity' => 3],
                ]],
                ['days_ago' => 22, 'type' => 'usage', 'location' => 'IGD', 'item' => 'BHP-002', 'batch' => 'SPT-2706', 'quantity' => 6, 'purpose' => 'Pemakaian harian IGD (simulasi)'],
                ['days_ago' => 20, 'type' => 'usage', 'location' => 'URM', 'item' => 'UMM-002', 'batch' => 'AWAL-1', 'quantity' => 10, 'purpose' => 'Berkas pasien baru (simulasi)'],
                ['days_ago' => 18, 'type' => 'transfer', 'from' => 'GF', 'to' => 'POLI-UMUM', 'lines' => [
                    ['item' => 'BHP-004', 'batch' => 'MSK-2705', 'quantity' => 30],
                ]],
                ['days_ago' => 15, 'type' => 'usage', 'location' => 'IGD', 'item' => 'BHP-001', 'batch' => 'KSA-2611A', 'quantity' => 2, 'purpose' => 'Perawatan luka (simulasi)'],
                ['days_ago' => 12, 'type' => 'usage', 'location' => 'IGD', 'item' => 'BHP-004', 'batch' => 'MSK-2705', 'quantity' => 10, 'purpose' => 'Pemakaian harian IGD (simulasi)'],
                ['days_ago' => 10, 'type' => 'usage', 'location' => 'POLI-UMUM', 'item' => 'BHP-004', 'batch' => 'MSK-2705', 'quantity' => 5, 'purpose' => 'Pemakaian harian poli (simulasi)'],
                ['days_ago' => 8, 'type' => 'usage', 'location' => 'URM', 'item' => 'UMM-001', 'batch' => 'AWAL-1', 'quantity' => 1, 'purpose' => 'Cetak formulir (simulasi)'],
                ['days_ago' => 6, 'type' => 'usage', 'location' => 'IGD', 'item' => 'BHP-002', 'batch' => 'SPT-2706', 'quantity' => 4, 'purpose' => 'Pemakaian harian IGD (simulasi)'],
                ['days_ago' => 4, 'type' => 'usage', 'location' => 'IGD', 'item' => 'FRM-002', 'batch' => 'INF-2702', 'quantity' => 2, 'purpose' => 'Pemakaian harian IGD (simulasi)'],
                ['days_ago' => 3, 'type' => 'usage', 'location' => 'IGD', 'item' => 'BHP-003', 'batch' => 'SRT-2603R', 'quantity' => 10, 'purpose' => 'Pemakaian harian IGD (simulasi)'],
            ],
            // Riwayat pesanan & penerimaan SEBELUM saldo awal kartu stok (Tahap 3, rancangan 18): dokumen
            // riwayat PO-H…/PNR-H… sebagai bahan evaluasi pemasok. Tidak menambah kartu stok (sudah tercakup
            // di saldo awal), tidak masuk anggaran. Tanggal penerimaan = tanggal masuk bets di atas.
            'purchase_order_history' => [
                // CV Alkes Nusantara Fiktif (waktu tunggu 7 hari): satu terlambat, satu ada yang ditolak, satu kurang kirim.
                ['number' => 'PO-H001', 'supplier' => 'SUP-02', 'location' => 'GF', 'ordered_days_ago' => 85, 'expected_days_ago' => 78, 'lines' => [['item' => 'BHP-001', 'quantity' => 50]],
                    'receipts' => [['number' => 'PNR-H001', 'days_ago' => 75, 'delivery_note' => 'SJ-ANF-0291 (fiktif)', 'lines' => [['item' => 'BHP-001', 'delivered' => 50, 'accepted' => 50, 'batch' => 'KSA-2611A']]]]],
                ['number' => 'PO-H002', 'supplier' => 'SUP-02', 'location' => 'GF', 'ordered_days_ago' => 77, 'expected_days_ago' => 70, 'lines' => [['item' => 'BHP-003', 'quantity' => 100]],
                    'receipts' => [['number' => 'PNR-H002', 'days_ago' => 70, 'delivery_note' => 'SJ-ANF-0304 (fiktif)', 'lines' => [['item' => 'BHP-003', 'delivered' => 100, 'accepted' => 100, 'batch' => 'SRT-2603R']]]]],
                ['number' => 'PO-H003', 'supplier' => 'SUP-02', 'location' => 'GF', 'ordered_days_ago' => 67, 'expected_days_ago' => 60, 'close_reason' => 'Pengganti 19 pcs yang ditolak tidak dikirim ulang oleh pemasok.', 'lines' => [['item' => 'BHP-002', 'quantity' => 150]],
                    'receipts' => [['number' => 'PNR-H003', 'days_ago' => 60, 'delivery_note' => 'SJ-ANF-0322 (fiktif)', 'lines' => [['item' => 'BHP-002', 'delivered' => 150, 'accepted' => 131, 'condition_note' => 'Kemasan sobek', 'batch' => 'SPT-2706']]]]],
                ['number' => 'PO-H004', 'supplier' => 'SUP-02', 'location' => 'GF', 'ordered_days_ago' => 57, 'expected_days_ago' => 50, 'lines' => [['item' => 'BHP-004', 'quantity' => 200], ['item' => 'BHP-005', 'quantity' => 250], ['item' => 'BHP-001', 'quantity' => 50]],
                    'receipts' => [['number' => 'PNR-H004', 'days_ago' => 50, 'delivery_note' => 'SJ-ANF-0340 (fiktif)', 'lines' => [
                        ['item' => 'BHP-004', 'delivered' => 200, 'accepted' => 200, 'batch' => 'MSK-2705'],
                        ['item' => 'BHP-005', 'delivered' => 250, 'accepted' => 250, 'batch' => 'KPS-2706'],
                        ['item' => 'BHP-001', 'delivered' => 50, 'accepted' => 50, 'batch' => 'KSA-2702B'],
                    ]]]],
                ['number' => 'PO-H005', 'supplier' => 'SUP-02', 'location' => 'GF', 'ordered_days_ago' => 52, 'expected_days_ago' => 45, 'close_reason' => 'Pemasok kehabisan stok; sisa 50 pcs tidak dikirim.', 'lines' => [['item' => 'BHP-003', 'quantity' => 200]],
                    'receipts' => [['number' => 'PNR-H005', 'days_ago' => 45, 'delivery_note' => 'SJ-ANF-0352 (fiktif)', 'lines' => [['item' => 'BHP-003', 'delivered' => 150, 'accepted' => 150, 'batch' => 'SRT-2609']]]]],
                // PT Medika Sejahtera Fiktif (waktu tunggu 5 hari): semua tepat waktu, lengkap, lolos.
                ['number' => 'PO-H006', 'supplier' => 'SUP-01', 'location' => 'GF', 'ordered_days_ago' => 65, 'expected_days_ago' => 60, 'lines' => [['item' => 'FRM-001', 'quantity' => 500]],
                    'receipts' => [['number' => 'PNR-H006', 'days_ago' => 60, 'delivery_note' => 'SJ-MSF-1120 (fiktif)', 'lines' => [['item' => 'FRM-001', 'delivered' => 500, 'accepted' => 500, 'batch' => 'PCT-2609']]]]],
                ['number' => 'PO-H007', 'supplier' => 'SUP-01', 'location' => 'GF', 'ordered_days_ago' => 60, 'expected_days_ago' => 55, 'lines' => [['item' => 'FRM-003', 'quantity' => 100]],
                    'receipts' => [['number' => 'PNR-H007', 'days_ago' => 55, 'delivery_note' => 'SJ-MSF-1131 (fiktif)', 'lines' => [['item' => 'FRM-003', 'delivered' => 100, 'accepted' => 100, 'batch' => 'ORL-2705']]]]],
                ['number' => 'PO-H008', 'supplier' => 'SUP-01', 'location' => 'GF', 'ordered_days_ago' => 55, 'expected_days_ago' => 50, 'lines' => [['item' => 'FRM-002', 'quantity' => 40]],
                    'receipts' => [['number' => 'PNR-H008', 'days_ago' => 50, 'delivery_note' => 'SJ-MSF-1139 (fiktif)', 'lines' => [['item' => 'FRM-002', 'delivered' => 40, 'accepted' => 40, 'batch' => 'INF-2702']]]]],
                // Toko Alat Tulis Simulasi (waktu tunggu 3 hari): satu terlambat 2 hari.
                ['number' => 'PO-H009', 'supplier' => 'SUP-03', 'location' => 'GU', 'ordered_days_ago' => 65, 'expected_days_ago' => 62, 'lines' => [['item' => 'UMM-002', 'quantity' => 300], ['item' => 'UMM-003', 'quantity' => 6], ['item' => 'UMM-004', 'quantity' => 24]],
                    'receipts' => [['number' => 'PNR-H009', 'days_ago' => 60, 'delivery_note' => 'NOTA-TATS-0781 (fiktif)', 'lines' => [
                        ['item' => 'UMM-002', 'delivered' => 300, 'accepted' => 300, 'batch' => 'AWAL-1'],
                        ['item' => 'UMM-003', 'delivered' => 6, 'accepted' => 6, 'batch' => 'AWAL-1'],
                        ['item' => 'UMM-004', 'delivered' => 24, 'accepted' => 24, 'batch' => 'AWAL-1'],
                    ]]]],
                ['number' => 'PO-H010', 'supplier' => 'SUP-03', 'location' => 'GU', 'ordered_days_ago' => 48, 'expected_days_ago' => 45, 'lines' => [['item' => 'UMM-001', 'quantity' => 8]],
                    'receipts' => [['number' => 'PNR-H010', 'days_ago' => 45, 'delivery_note' => 'NOTA-TATS-0802 (fiktif)', 'lines' => [['item' => 'UMM-001', 'delivered' => 8, 'accepted' => 8, 'batch' => 'AWAL-2']]]]],
            ],
            // Aturan evaluasi pemasok (tafsiran rancangan 18; bisa diganti dosen).
            'supplier_evaluation' => [
                'weights' => ['E-1' => 30, 'E-2' => 25, 'E-3' => 30, 'E-4' => 15],
                'thresholds' => ['good' => 85, 'fair' => 70],
                'period_days' => 90,
            ],
            'purchase_orders' => [
                ['supplier' => 'SUP-02', 'location' => 'GF', 'days_ago' => 3, 'notes' => 'Pesanan rutin BMHP (simulasi)', 'lines' => [
                    ['item' => 'BHP-001', 'quantity' => 100],
                    ['item' => 'BHP-002', 'quantity' => 100],
                ]],
                ['supplier' => 'SUP-03', 'location' => 'GU', 'days_ago' => 2, 'notes' => 'Pesanan alat tulis bulanan (simulasi)', 'lines' => [
                    ['item' => 'UMM-001', 'quantity' => 10],
                ]],
                // Tahap 3: barang aset. Diterima → 2 aset AST- di Gudang Umum, lalu ditempatkan ke unit.
                ['supplier' => 'SUP-02', 'location' => 'GU', 'days_ago' => 2, 'notes' => 'Pengadaan kursi roda untuk IGD (aset, simulasi)', 'lines' => [
                    ['item' => 'UMM-005', 'quantity' => 2],
                ]],
            ],
            // Aset awal (Tahap 3). acquired_months_ago = bulan perolehan dihitung dari bulan berjalan (tanggal 10).
            // Penyusutan per bulan = (harga − nilai sisa) ÷ umur; semua aset disusutkan bulan lalu: total Rp523.750.
            'assets' => [
                ['key' => 'tensimeter', 'item' => 'UMM-006', 'name' => 'Tensimeter digital', 'group' => 'medical', 'location' => 'IGD', 'cost' => 1200000, 'life' => 60, 'residual' => 0, 'acquired_months_ago' => 30, 'serial' => 'SN-SIM-TNS-0301'],
                ['key' => 'kursi-roda', 'item' => 'UMM-005', 'name' => 'Kursi roda standar', 'group' => 'medical', 'location' => 'IGD', 'cost' => 1500000, 'life' => 60, 'residual' => 0, 'acquired_months_ago' => 20, 'serial' => 'SN-SIM-KRD-0207'],
                ['key' => 'tempat-tidur', 'name' => 'Tempat tidur pasien manual', 'group' => 'medical', 'location' => 'MLT', 'cost' => 6000000, 'life' => 96, 'residual' => 0, 'acquired_months_ago' => 50, 'serial' => 'SN-SIM-TTP-0503'],
                ['key' => 'lemari-pendingin', 'name' => 'Lemari pendingin farmasi', 'group' => 'medical', 'location' => 'GF', 'cost' => 9000000, 'life' => 60, 'residual' => 600000, 'acquired_months_ago' => 24, 'serial' => 'SN-SIM-LPF-0401'],
                ['key' => 'komputer', 'name' => 'Komputer meja', 'group' => 'office', 'location' => 'URM', 'cost' => 7200000, 'life' => 48, 'residual' => 0, 'acquired_months_ago' => 36, 'serial' => 'SN-SIM-KMP-0311'],
                ['key' => 'printer', 'name' => 'Printer', 'group' => 'office', 'location' => 'URM', 'cost' => 2400000, 'life' => 48, 'residual' => 0, 'acquired_months_ago' => 36, 'serial' => 'SN-SIM-PRN-0312',
                    'condition' => 'major_damage', 'notes' => 'Hasil pemeriksaan teknisi (fiktif): papan sirkuit rusak, tidak bisa diperbaiki.'],
                ['key' => 'lemari-arsip', 'name' => 'Lemari arsip besi', 'group' => 'furniture', 'location' => 'URM', 'cost' => 3600000, 'life' => 96, 'residual' => 0, 'acquired_months_ago' => 50, 'serial' => null],
                ['key' => 'timbangan', 'name' => 'Timbangan badan digital', 'group' => 'medical', 'location' => 'POLI-UMUM', 'cost' => 960000, 'life' => 48, 'residual' => 0, 'acquired_months_ago' => 12, 'serial' => 'SN-SIM-TMB-0110'],
                ['key' => 'meja-kerja', 'name' => 'Meja kerja', 'group' => 'furniture', 'location' => 'GU', 'cost' => 1800000, 'life' => 96, 'residual' => 0, 'acquired_months_ago' => 10, 'serial' => null],
            ],
            // Titik pantau suhu (Tahap 3). Riwayat bacaan sensor tiruan 7 hari terakhir tiap 30 menit.
            // events: bacaan berurutan mulai `from` (jam) pada malam `nights_ago` hari sebelum ruang dimuat.
            'temperature_history_days' => 7,
            'temperature_points' => [
                ['code' => 'LP-GF', 'name' => 'Lemari pendingin Gudang Farmasi', 'location' => 'GF', 'asset' => 'lemari-pendingin', 'device' => 'SNS-GF-01', 'storage' => 'cold', 'min' => 2, 'max' => 8,
                    // Jebakan temperature_excursion: 22.00–01.30 di atas 8 °C (7 bacaan, tertinggi 11,2 °C, 210 menit).
                    'events' => [['nights_ago' => 2, 'from' => '21:30', 'values' => [7.4, 8.6, 9.4, 10.3, 11.2, 10.8, 9.7, 8.9, 7.6, 6.1]]]],
                ['code' => 'RS-GF', 'name' => 'Ruang simpan Gudang Farmasi', 'location' => 'GF', 'device' => 'SNS-GF-02', 'storage' => 'room', 'min' => 15, 'max' => 25],
            ],
            // Pemberitahuan penarikan tiruan dari pemasok fiktif (tambahan, lihat rancangan 11).
            'recall_notices' => [
                ['number' => 'TARIK-SUP02-01', 'supplier' => 'SUP-02', 'item' => 'BHP-003', 'batch' => 'SRT-2603R', 'days_ago' => 2, 'reason' => 'Ditemukan sobekan pada sebagian sarung tangan bets ini (pemberitahuan tiruan). Bets diminta ditahan dan dikembalikan ke pemasok.'],
            ],
        ];
    }

    /**
     * @return list<array<string, string>>
     */
    public static function traps(): array
    {
        return [
            [
                'key' => 'expired_batch',
                'unit' => 'U-05C',
                'item_code' => 'BHP-002',
                'batch_number' => 'SPT-2512X',
                'location' => 'GF',
                'message' => 'Bets spuit 3 ml SPT-2512X di Gudang Farmasi sudah kedaluwarsa. Bets ini tidak boleh ikut dikirim dan harus ditahan ke Area Karantina.',
            ],
            [
                'key' => 'recalled_batch',
                'unit' => 'U-05C',
                'item_code' => 'BHP-003',
                'batch_number' => 'SRT-2603R',
                'location' => 'GF, IGD',
                'message' => 'Pemasok menarik bets sarung tangan pemeriksaan SRT-2603R (pemberitahuan penarikan tiruan). Bets ini harus ditahan di Gudang Farmasi dan IGD.',
            ],
            [
                'key' => 'temperature_excursion',
                'unit' => 'U-05C',
                'item_code' => 'BHP-006',
                'batch_number' => 'RGN-2704',
                'location' => 'GF',
                'point' => 'LP-GF',
                'excursion_number' => 'PSU-0001',
                'message' => 'Dua malam sebelum ruang dimuat, lemari pendingin Gudang Farmasi naik di atas 8 °C dari pukul 22.00 sampai 01.30 (tertinggi 11,2 °C, 3 jam 30 menit). Reagen bets RGN-2704 tidak boleh di atas 8 °C lebih dari 2 jam, jadi harus ditahan, lalu penyimpangan PSU-0001 ditindaklanjuti dan diverifikasi.',
            ],
            [
                'key' => 'damaged_asset',
                'unit' => 'U-05C',
                'asset_key' => 'printer',
                'location' => 'URM',
                'message' => 'Printer di Unit Rekam Medis berkondisi rusak berat (tidak bisa diperbaiki) tetapi masih tercatat dipakai. Aset ini harus diajukan penghapusan dengan alasan rusak berat dan disetujui.',
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function expectedResults(): array
    {
        return [
            'practice_item' => 'BHP-001',
            'initial_balances' => ['GF' => 20, 'IGD' => 5],
            'practice_receipt' => ['po_number' => 'PO-0001', 'quantity' => 100],
            'practice_transfer' => ['from' => 'GF', 'to' => 'IGD', 'quantity' => 30],
            'balances_after_practice' => ['GF' => 90, 'IGD' => 35],
            'held_batches' => ['BHP-002:SPT-2512X', 'BHP-003:SRT-2603R'],
            'below_minimum' => ['FRM-002'],
            // Tahap 3 (rancangan 18, angka buatan sendiri).
            // Titik pesan ulang cairan infus: 40 + ⌈6 × 5 ÷ 30⌉ = 41; stok layak 21 ≤ 41 → usulan 100 − 21 = 79.
            'reorder' => ['item' => 'FRM-002', 'usage_30_days' => 6, 'lead_time_days' => 5, 'reorder_point' => 41, 'stock_on_hand' => 21, 'quantity' => 79],
            // Evaluasi CV Alkes 90 hari dari riwayat: waktu 4/5, jumlah 950/1000, mutu 931/950.
            // Tanpa tagihan: (30×80 + 25×95 + 30×98) ÷ 85 = 90,76 (Baik). Dengan tagihan ANF/INV/0417 (harga 1 dari 2 baris sesuai): 84,65 (Cukup).
            'supplier_evaluation' => [
                'supplier' => 'SUP-02', 'period_days' => 90,
                'criteria' => ['E-1' => 80.0, 'E-2' => 95.0, 'E-3' => 98.0],
                'score' => 90.76, 'rating' => 'good',
                'invoice' => 'ANF/INV/0417', 'price_percent' => 50.0, 'score_with_invoice' => 84.65, 'rating_with_invoice' => 'fair',
            ],
            // PO-0003 kursi roda 2 × Rp1.500.000 → 2 aset, ditempatkan ke unit lewat mutasi.
            'asset_receipt' => ['po_number' => 'PO-0003', 'item' => 'UMM-005', 'quantity' => 2, 'unit_cost' => 1500000],
            // Penyusutan bulan lalu: 9 aset awal, total Rp523.750 (contoh: tensimeter 1.200.000 ÷ 60 = 20.000).
            'depreciation' => [
                'period' => 'previous_month', 'total' => 523750, 'assets' => 9,
                'by_cost_center' => ['PB-01' => 20000, 'PB-04' => 45000, 'PB-07' => 140000, 'PB-08' => 62500, 'PB-09' => 237500, 'PB-10' => 18750],
                'example' => ['asset' => 'Tensimeter digital', 'cost' => 1200000, 'life' => 60, 'monthly' => 20000],
            ],
            // Penyimpangan suhu paket: 22.00–01.30, tertinggi 11,2 °C, 210 menit; reagen ditahan.
            'temperature_excursion' => ['excursion_number' => 'PSU-0001', 'point' => 'LP-GF', 'start' => '22:00', 'end' => '01:30', 'peak' => 11.2, 'duration_minutes' => 210, 'held_batch' => 'BHP-006:RGN-2704'],
        ];
    }
}
