# 11 — U-05C Manajemen Logistik (Tahap 2)

> Langkah 15. Acuan: dokumen Bu Arum (bagian **U-05C Manajemen Logistik**: paragraf pembuka, tabel 8 fitur, peran, bukti praktik, pengembangan; tabel aliran **U-05C ke U-05B**; uji penerimaan **U-05**), `AGENT.md` §5.5 (U-05C).
> Status: **disepakati user 28 Des 2026**. Tiga keputusan (✅): **dua peran gudang** (Farmasi dan Umum); rumus rencana kebutuhan memakai **saldo, konsumsi, dan usulan unit**; semua persetujuan oleh **satu peran Pemberi Persetujuan**.
> Pembangunan: **selesai (15-2 sampai 15-5)**. Lihat *Catatan pembangunan* 15-2, 15-3, 15-4, 15-5 di bawah. Berikutnya U-05B lanjutan.

## Gambaran singkat

Mahasiswa mengelola persediaan rumah sakit fiktif: **perbekalan farmasi, bahan medis habis pakai (BMHP), dan logistik umum**. Barang dipesan ke pemasok fiktif, diterima di gudang, disimpan per **bets** (nomor produksi + tanggal kedaluwarsa), lalu dikirim ke unit pemakai (IGD, poli, bangsal) dan dipakai di sana. Setiap gerakan barang tercatat di **kartu stok**, jadi saldo selalu bisa ditelusuri dan dihitung ulang.

**Analogi:** kartu stok itu seperti **buku tabungan**. Saldo tidak pernah diubah langsung; setiap uang masuk dan keluar ditulis satu baris, dan saldo akhir adalah hasil penjumlahan semua baris. Bets itu seperti **lembaran uang dengan tanggal kedaluwarsa**: yang paling cepat kedaluwarsa dipakai lebih dulu (FEFO).

**Bukti praktik (dokumen Bu Arum):** dengan **20 bungkus kasa di gudang dan 5 di IGD**, terima **100 bungkus**, lalu kirim **30 ke IGD**. Setelah serah terima, saldo gudang **90** dan saldo IGD **35**. Cocokkan kartu stok kedua lokasi. Paket data menyiapkan kondisi awal ini persis (lihat *Paket data*).

## Pencocokan dengan teks dokumen Bu Arum

| Teks Bu Arum | Di SILAKES | Catatan |
|---|---|---|
| "Alur logistik mencakup perbekalan farmasi, bahan medis habis pakai, dan logistik umum." | Kategori barang: **Farmasi**, **BMHP**, **Umum** | — |
| "Pisahkan lokasi stok dan kewenangan petugas untuk gudang farmasi, gudang umum, dan unit pemakai." | Lokasi stok bertipe **gudang** (Gudang Farmasi, Gudang Umum), **unit pemakai** (IGD, Poli Umum, Bangsal Melati, Unit Rekam Medis), dan **karantina**. Kewenangan petugas mengikuti tipe lokasi | ✅ Keputusan 1: dua peran gudang |
| **Data barang dan pemasok**: "Catat kode, kategori, satuan dan konversi kemasan, pemasok, gudang, lokasi rak, dan batas stok minimum." · Keluaran: "Daftar barang dan pemasok." | Data barang: kode, nama, kategori, **satuan dasar** + **satuan kemasan** + isi per kemasan, pemasok utama, gudang, lokasi rak, stok minimum, berkedaluwarsa atau tidak. Data pemasok: kode, nama fiktif, kontak fiktif | Semua jumlah disimpan dalam satuan dasar; formulir boleh diisi per kemasan lalu dikonversi |
| **Perencanaan dan pengadaan**: "Gunakan saldo, konsumsi, dan usulan unit untuk merencanakan kebutuhan. Catat persetujuan, pesanan, kuantitas, harga, dan status pemenuhan." · Keluaran: "Usulan kebutuhan dan pesanan." | **Usulan unit** (unit pemakai mengusulkan kebutuhan per barang per bulan) → **Rencana kebutuhan** (saldo + konsumsi bulan lalu + usulan unit → jumlah usulan) → **persetujuan** → **Pesanan** per pemasok (kuantitas, harga, status: dipesan, diterima sebagian, selesai, ditutup) | ✅ Keputusan 2: rumus di *Aturan perhitungan* |
| **Penerimaan barang**: "Cocokkan barang dengan pesanan. Verifikasi kuantitas dan kondisi. Catat bets dan kedaluwarsa jika berlaku. Tambah stok hanya untuk jumlah yang diterima dan lolos." · Keluaran: "Bukti penerimaan dan sisa pesanan." | Penerimaan selalu dari pesanan. Per baris: jumlah datang, jumlah **lolos**, jumlah ditolak + kondisi, bets, kedaluwarsa (wajib bila barang berkedaluwarsa). **Stok bertambah hanya sebesar jumlah lolos.** Cetak **bukti penerimaan** yang memuat **sisa pesanan** | Satu baris pesanan boleh diterima dalam beberapa bets |
| **Penyimpanan dan stok**: "Tampilkan saldo per lokasi dan bets. Dahulukan stok layak dengan kedaluwarsa terdekat (FEFO). Untuk barang tanpa kedaluwarsa, dahulukan yang masuk lebih awal (FIFO)." · Keluaran: "Kartu stok dan peringatan." | Halaman **Stok**: saldo per lokasi dan bets, chip peringatan (di bawah minimum, kosong, mendekati kedaluwarsa ≤ 90 hari, sudah kedaluwarsa, tertahan). **Kartu stok** per barang per lokasi. Pengeluaran (kirim, pakai) memilih bets otomatis: FEFO, lalu FIFO | "Layak" = tidak kedaluwarsa dan tidak di karantina |
| **Permintaan dan distribusi**: "Catat permintaan dan persetujuan. Kurangi saldo sumber saat dikirim, lacak barang dalam perjalanan, dan tambah saldo tujuan saat diterima. Catat pemakaian di unit." · Keluaran: "Bukti serah terima dan mutasi." | **Permintaan** unit ke satu gudang → **persetujuan** (jumlah disetujui boleh lebih kecil) → gudang **kirim** (saldo gudang berkurang, status *dalam perjalanan*) → unit **terima** (saldo unit bertambah) → cetak **bukti serah terima**. **Pemakaian** di unit mengurangi saldo unit (FEFO) | ✅ Keputusan 3: Pemberi Persetujuan |
| **Stok opname**: "Bandingkan hitungan fisik dan saldo sistem. Simpan alasan selisih, persetujuan koreksi, dan saldo setelah koreksi." · Keluaran: "Berita acara dan koreksi stok." | Opname per lokasi: saldo sistem per bets dibekukan sebagai angka pembanding, petugas mengisi hitungan fisik, **alasan wajib** untuk setiap selisih, **persetujuan** koreksi, lalu kartu stok mendapat baris koreksi dan **saldo setelah koreksi**. Cetak **berita acara** | Koreksi = transaksi baru, saldo lama tidak diubah (AGENT.md §2 butir 6) |
| **Retur dan penarikan**: "Blokir pengeluaran stok rusak, kedaluwarsa, atau ditarik. Simpan nomor bets, penyebab, lokasi tujuan, dan bukti retur atau pemusnahan." · Keluaran: "Daftar stok tertahan dan tindak lanjut." | **Tahan stok**: bets yang rusak/kedaluwarsa/ditarik dipindah ke **Area Karantina** (tidak bisa dikirim atau dipakai). Tindak lanjut: **retur ke pemasok** atau **pemusnahan**, masing-masing dengan nomor bukti dan dokumen cetak. Stok kedaluwarsa juga otomatis dilewati FEFO walau belum ditahan | Tambahan: **pemberitahuan penarikan tiruan** dari pemasok (lihat *Tambahan*) |
| **Dasbor persediaan**: "Sajikan barang masuk dan keluar, saldo per gudang, stok minimum atau kosong, kedaluwarsa, dan distribusi per unit." · Keluaran: "Laporan persediaan bulanan." | **Dasbor Persediaan** per bulan + **Laporan persediaan bulanan** (saldo awal, masuk, keluar, saldo akhir per barang per gudang) yang bisa dicetak dan diekspor | Dihitung dari kartu stok, tanpa tabel rekap terpisah |
| **Peran**: "Petugas gudang atau farmasi, unit pemakai, pengadaan, keuangan, dan pemberi persetujuan." | Lihat *Peran dan hak akses* | Keuangan memakai peran **Bagian Keuangan** yang sudah ada |
| **U-05C ke U-05B**: "Pesanan, penerimaan, dan tagihan terkait untuk pencocokan belanja. Catatan pemakaian mendukung perhitungan biaya unit." | Pesanan dan penerimaan menyimpan **harga**; setiap bets menyimpan **harga satuan**, jadi pemakaian punya nilai rupiah per unit. Bagian Keuangan bisa **melihat** pesanan, penerimaan, dan nilai pemakaian | Tagihan pemasok, pencocokan belanja, dan biaya unit dibangun di **U-05B lanjutan** (langkah berikutnya), memakai nomor pesanan, penerimaan, dan kode barang ini |
| **Uji penerimaan U-05**: "Pengiriman dan penerimaan menghasilkan saldo yang tepat." | Feature test bukti praktik (90 dan 35) + kartu stok kedua lokasi cocok dengan saldo bets | — |
| **Pengembangan**: kode batang, usulan pemesanan ulang, evaluasi pemasok, pemantauan suhu digital, integrasi aset | **Tidak dibuat** (Tahap 3) | — |

## Peran dan hak akses

| Peran simulasi (baru kecuali disebut) | Yang boleh dilakukan |
|---|---|
| **Petugas Gudang Farmasi** `pharmacy_warehouse` | Ubah data barang Farmasi & BMHP; terima barang ke Gudang Farmasi; kirim distribusi dari Gudang Farmasi; opname & tahan stok di Gudang Farmasi; retur/pemusnahan barang Farmasi & BMHP |
| **Petugas Gudang Umum** `general_warehouse` | Sama, untuk Gudang Umum dan barang Umum |
| **Unit Pemakai** `requesting_unit` | Usulan kebutuhan unit; permintaan ke gudang; terima kiriman; catat pemakaian; opname & tahan stok di lokasi unit. Lokasi unit dipilih di formulir (IGD, Poli Umum, Bangsal Melati, Unit Rekam Medis) |
| **Petugas Pengadaan** `procurement` | Ubah data pemasok; susun rencana kebutuhan; buat dan tutup pesanan |
| **Pemberi Persetujuan** `approver` | Setujui/tolak rencana kebutuhan, permintaan unit, koreksi opname, dan pemusnahan |
| **Bagian Keuangan** `finance_officer` (sudah ada) | Melihat pesanan, penerimaan, nilai stok dan pemakaian (bahan U-05B lanjutan) |
| **Pimpinan** `executive` (sudah ada) | Melihat Dasbor Persediaan dan laporan bulanan (ringkasan) |
| Dosen pengampu | Membaca semua halaman |

Semua peran logistik bisa **melihat** saldo stok dan kartu stok. Peran U-01/U-02/U-03 tidak melihat menu logistik.

**✅ Keputusan 1 — peran gudang (user, 28 Des 2026): dua peran.** Teks menulis "pisahkan ... kewenangan petugas untuk gudang farmasi, gudang umum, dan unit pemakai", sedangkan daftar perannya menulis "petugas gudang atau farmasi". Dipilih **dua peran gudang** (Farmasi dan Umum) supaya pemisahan kewenangan terlihat jelas. Pada mode individu mahasiswa bisa memegang keduanya dan berganti lewat "Bertugas sebagai".

**✅ Keputusan 3 — pemberi persetujuan (user, 28 Des 2026): satu peran.** Semua persetujuan U-05C (rencana kebutuhan, permintaan unit, koreksi opname, pemusnahan) oleh **Pemberi Persetujuan**, supaya yang mencatat tidak menyetujui transaksinya sendiri (pemisahan tugas, sama dengan pola Operator Data vs Analis di U-03).

## Aturan perhitungan

- **Saldo** barang di suatu lokasi = jumlah semua baris kartu stok barang itu di lokasi itu. Saldo per bets disimpan di `sim_stock_batches.quantity` dan selalu sama dengan jumlah baris kartu stok bets itu (dijaga test).
- **Stok layak** = bets dengan saldo > 0, lokasinya bukan karantina, dan belum kedaluwarsa (tanggal kedaluwarsa > hari ini).
- **Urutan pengeluaran** (kirim dan pakai): barang berkedaluwarsa → kedaluwarsa terdekat dulu (**FEFO**), bila sama → yang masuk lebih awal; barang tanpa kedaluwarsa → yang masuk lebih awal dulu (**FIFO**). Bila stok layak kurang dari jumlah yang diminta, transaksi ditolak dengan pesan berapa yang tersedia.
- **Dalam perjalanan** = jumlah yang sudah dikirim gudang tetapi belum diterima unit. Tidak dihitung di saldo gudang maupun unit; tampil sebagai baris tersendiri di halaman Stok.
- **Sisa pesanan** = jumlah dipesan − jumlah lolos yang sudah diterima.
- **Konversi kemasan**: misalnya kasa, 1 box = 10 bungkus. Formulir bisa diisi "10 box", disimpan sebagai 100 bungkus.
- **Nilai rupiah** = jumlah × harga satuan bets (harga dari pesanan, dibekukan saat diterima).
- **✅ Keputusan 2 — rumus rencana kebutuhan (user, 28 Des 2026)** (teks: "gunakan saldo, konsumsi, dan usulan unit"):
  - perkiraan pemakaian = nilai **terbesar** antara konsumsi bulan lalu (pemakaian di semua unit) dan total usulan unit untuk bulan yang direncanakan;
  - kebutuhan = perkiraan pemakaian + stok minimum − saldo semua lokasi (bila hasilnya negatif → 0);
  - Petugas Pengadaan boleh mengubah jumlah usulan dengan alasan; Pemberi Persetujuan menyetujui.

  Contoh: konsumsi bulan lalu 25, usulan unit 30, stok minimum 20, saldo 25 → 30 + 20 − 25 = **25** (dijadikan test).

## Tabel baru

> Semua tabel punya `sim_workspace_id` (tidak digambar): setiap kelompok punya gudangnya sendiri, ikut diarsipkan dan di-reset. Transaksi juga menyimpan `sim_facility_id`. Status/jenis disimpan sebagai string + enum PHP.

```mermaid
erDiagram
    sim_suppliers ||--o{ sim_items : "pemasok utama"
    sim_stock_locations ||--o{ sim_items : "gudang"
    sim_items ||--o{ sim_stock_batches : ""
    sim_stock_locations ||--o{ sim_stock_batches : ""
    sim_stock_batches ||--o{ sim_stock_movements : "kartu stok"
    sim_procurement_plans ||--o{ sim_procurement_plan_lines : ""
    sim_procurement_plans ||--o{ sim_purchase_orders : "dasar pesanan"
    sim_purchase_orders ||--o{ sim_purchase_order_lines : ""
    sim_purchase_orders ||--o{ sim_goods_receipts : ""
    sim_goods_receipts ||--o{ sim_goods_receipt_lines : ""
    sim_purchase_order_lines ||--o{ sim_goods_receipt_lines : ""
    sim_stock_transfers ||--o{ sim_stock_transfer_lines : ""
    sim_stock_opnames ||--o{ sim_stock_opname_lines : ""

    sim_suppliers {
        string code UK "SUP-01"
        string name "nama fiktif"
        string contact "kontak fiktif"
        softDeletes deleted_at
    }
    sim_stock_locations {
        string code UK "GF, GU, IGD, KRT"
        string name
        enum type "warehouse | unit | quarantine"
        enum category "pharmacy | general | null (gudang)"
        bigint sim_service_unit_id FK "unit pemakai, nullable"
    }
    sim_items {
        string code UK "BHP-001"
        string name
        enum category "pharmacy | bmhp | general"
        string base_unit "bungkus"
        string package_unit "box"
        int package_size "10"
        bool has_expiry
        bigint default_supplier_id FK
        bigint warehouse_id FK "Gudang Farmasi / Gudang Umum"
        string rack "rak A-2"
        int min_stock "satuan dasar"
        bool is_active
    }
    sim_stock_batches {
        bigint sim_item_id FK
        bigint sim_stock_location_id FK
        string batch_number "nomor bets; barang tanpa kedaluwarsa memakai nomor penerimaan"
        date expires_on "nullable"
        decimal unit_cost "harga satuan saat diterima"
        datetime received_at "untuk FIFO"
        int quantity "saldo bets di lokasi ini"
    }
    sim_stock_movements {
        bigint sim_item_id FK
        bigint sim_stock_location_id FK
        bigint sim_stock_batch_id FK
        enum type "opening | receipt | transfer_out | transfer_in | usage | adjustment | hold_out | hold_in | return | disposal"
        int quantity "+ masuk, - keluar"
        int balance_after "saldo barang di lokasi setelah baris ini"
        decimal unit_cost
        string reference "PNR-0001, PMT-0003, OPN-0001, ..."
        string note
        datetime moved_at
        bigint user_id FK
        string sim_role
    }
    sim_procurement_plans {
        string plan_number UK "RKB-0001"
        date period "bulan yang direncanakan"
        enum status "draft | submitted | approved | rejected"
        bigint prepared_by FK
        bigint approved_by FK
        string decision_note
    }
    sim_procurement_plan_lines {
        bigint sim_item_id FK
        int stock_on_hand "saldo semua lokasi saat dihitung"
        int consumption "pemakaian bulan lalu"
        int unit_proposal "total usulan unit"
        int min_stock
        int calculated_qty "hasil rumus"
        int proposed_qty "diusulkan pengadaan"
        string adjust_reason "wajib bila beda dari hasil rumus"
        decimal unit_price "perkiraan harga"
    }
    sim_purchase_orders {
        string po_number UK "PO-0001"
        bigint sim_supplier_id FK
        bigint sim_procurement_plan_id FK "nullable"
        bigint sim_stock_location_id FK "gudang tujuan"
        enum status "ordered | partial | completed | closed"
        datetime ordered_at
        string close_reason
    }
    sim_purchase_order_lines {
        bigint sim_item_id FK
        int quantity "dipesan"
        decimal unit_price
        int received_quantity "lolos, kumulatif"
    }
    sim_goods_receipts {
        string receipt_number UK "PNR-0001"
        bigint sim_purchase_order_id FK
        string delivery_note "no. surat jalan pemasok (fiktif)"
        datetime received_at
        bigint received_by FK
    }
    sim_goods_receipt_lines {
        bigint sim_purchase_order_line_id FK
        int delivered_quantity
        int accepted_quantity "masuk stok"
        int rejected_quantity
        string condition_note "wajib bila ada yang ditolak"
        string batch_number
        date expires_on
    }
    sim_stock_transfers {
        string transfer_number UK "PMT-0001"
        bigint source_location_id FK "gudang"
        bigint destination_location_id FK "unit pemakai"
        enum status "submitted | approved | rejected | in_transit | received | cancelled"
        bigint requested_by FK
        bigint approved_by FK
        bigint shipped_by FK
        bigint received_by FK
    }
    sim_stock_transfer_lines {
        bigint sim_item_id FK
        int requested_quantity
        int approved_quantity
        int shipped_quantity
    }
    sim_stock_usages {
        string usage_number UK "PKI-0001"
        bigint sim_stock_location_id FK "unit"
        bigint sim_item_id FK
        int quantity
        string purpose "keterangan pemakaian"
    }
    sim_demand_proposals {
        bigint sim_stock_location_id FK "unit"
        bigint sim_item_id FK
        date period
        int quantity
        string note
    }
    sim_stock_opnames {
        string opname_number UK "OPN-0001"
        bigint sim_stock_location_id FK
        enum status "counting | submitted | approved | rejected"
        bigint counted_by FK
        bigint approved_by FK
    }
    sim_stock_opname_lines {
        bigint sim_stock_batch_id FK
        int system_quantity "saldo saat opname dibuat"
        int physical_quantity
        string difference_reason "wajib bila selisih"
        int quantity_after "saldo setelah koreksi"
    }
    sim_stock_holds {
        string hold_number UK "TTH-0001"
        bigint sim_item_id FK
        string batch_number
        bigint source_location_id FK
        bigint quarantine_location_id FK "lokasi tujuan"
        int quantity
        enum reason "damaged | expired | recalled"
        string cause "penyebab"
        enum status "held | returned | disposed | released"
        string follow_up_number "RTR-0001 / MUS-0001"
        string follow_up_note
    }
```

Penomoran per workspace lewat `SimNumberGenerator`: `RKB-`, `PO-`, `PNR-`, `PMT-` (permintaan/mutasi), `PKI-` (pemakaian), `OPN-`, `TTH-` (tahan), `RTR-` (retur), `MUS-` (pemusnahan).

## Paket data (RSU Sehat Bersama)

- **Lokasi**: Gudang Farmasi (GF), Gudang Umum (GU), IGD, Poli Umum, Bangsal Melati, Unit Rekam Medis, Area Karantina (KRT).
- **Pemasok fiktif**: PT Medika Sejahtera Fiktif (farmasi), CV Alkes Nusantara Fiktif (BMHP), Toko Alat Tulis Simulasi (umum).
- **Barang (±12)**: Farmasi (mis. parasetamol 500 mg tablet, cairan infus NaCl 0,9% 500 ml), BMHP (**kasa steril 16×16 cm**: bungkus, box isi 10; spuit 3 ml; sarung tangan pemeriksaan; masker medis), Umum (kertas HVS A4, map berkas rekam medis, tinta printer). Hanya nama barang umum, tanpa merek, tanpa dosis atau aturan pakai.
- **Saldo awal** (dengan riwayat sebulan terakhir di kartu stok supaya "konsumsi bulan lalu" punya angka):
  - **Kasa: Gudang Farmasi 20 bungkus** (dua bets, kedaluwarsa berbeda, untuk latihan FEFO), **IGD 5 bungkus**.
  - Satu barang di bawah stok minimum (cairan infus) → muncul di peringatan dan rencana kebutuhan.
- **Pesanan awal**: `PO-0001` ke CV Alkes Nusantara Fiktif berisi **kasa 100 bungkus** (+ spuit), status *dipesan*, siap diterima. `PO-0002` kertas HVS ke Toko Alat Tulis Simulasi.
- **Jebakan** (`traps`):
  1. `expired_batch`: satu bets spuit di Gudang Farmasi **sudah kedaluwarsa**. Diharapkan: tidak ikut terkirim (FEFO melewatinya) dan ditahan ke karantina.
  2. `recalled_batch`: satu bets sarung tangan **ditarik pemasok** (ada di Gudang Farmasi dan IGD). Diharapkan: ditahan di kedua lokasi.
- **Hasil yang diharapkan** (`expected_results['U-05C']`): saldo kasa **Gudang Farmasi 90**, **IGD 35** setelah terima 100 dan kirim 30; kedua bets jebakan berstatus tertahan; cairan infus masuk rencana kebutuhan. Disandingkan di **kunci jawaban dosen**.

## Tambahan di luar teks (disebut terang-terangan)

| Tambahan | Alasan |
|---|---|
| **Area Karantina** sebagai lokasi stok | Teks meminta "lokasi tujuan" untuk stok tertahan; karantina membuat stok itu terpisah dan pasti tidak bisa dikeluarkan |
| **Pemberitahuan penarikan tiruan** dari pemasok (di halaman Retur & Penarikan, dari paket data) | Supaya jebakan "bets ditarik" terlihat oleh mahasiswa di aplikasi, tidak hanya di lembar kasus (pelajaran dari jebakan JKN di Tahap 1) |
| **Tutup pesanan** dengan alasan (sisa tidak akan dikirim) | Supaya status pemenuhan pesanan bisa selesai walau pemasok tidak mengirim penuh |
| Kartu **Hasil kerja**: "Barang diterima (U-05C)", "Distribusi diterima unit (U-05C)", "Koreksi stok disetujui (U-05C)" | Pola yang sama dengan unit lain |

## Halaman

Grup menu baru **Logistik (U-05C)** di ruang simulasi (urutan mengikuti tabel fitur di dokumen Bu Arum):

| Menu | Isi | Bisa mengubah |
|---|---|---|
| **Data Barang & Pemasok** (`logistik/barang`) | Tab Barang, Pemasok, Lokasi stok | Gudang (barang kategorinya), Pengadaan (pemasok) |
| **Perencanaan & Pengadaan** (`logistik/pengadaan`) | Tab Usulan unit, Rencana kebutuhan, Pesanan; cetak usulan kebutuhan & pesanan | Unit Pemakai (usulan), Pengadaan (rencana, pesanan), Pemberi Persetujuan |
| **Penerimaan** (`logistik/penerimaan`) | Pesanan menunggu, formulir terima per pesanan, daftar bukti penerimaan; cetak bukti penerimaan + sisa pesanan | Gudang |
| **Stok** (`logistik/stok`) | Saldo per lokasi & bets, dalam perjalanan, chip peringatan; klik barang → **Kartu Stok** (per lokasi, cetak) | — (hanya lihat) |
| **Permintaan & Distribusi** (`logistik/distribusi`) | Tab Permintaan (ajukan → setujui → kirim → terima), Pemakaian; cetak bukti serah terima | Unit Pemakai, Pemberi Persetujuan, Gudang |
| **Stok Opname** (`logistik/opname`) | Buat, hitung, ajukan, setujui; cetak berita acara | Gudang/Unit Pemakai (lokasinya), Pemberi Persetujuan |
| **Retur & Penarikan** (`logistik/retur`) | Daftar stok tertahan, pemberitahuan penarikan tiruan, tahan stok, tindak lanjut retur/pemusnahan; cetak bukti | Gudang/Unit Pemakai (tahan), Gudang (retur), Pemberi Persetujuan (pemusnahan) |
| **Dasbor Persediaan** (`logistik/dasbor`) | Per bulan: masuk & keluar, saldo per gudang, minimum/kosong, kedaluwarsa, distribusi per unit; **Laporan persediaan bulanan** (cetak & ekspor) | — |

Semua layar di layout simulasi (banner label). Semua cetak dan ekspor memuat `DATA SIMULASI – BUKAN DATA PASIEN NYATA`. Jejak aktivitas (log `sim`) untuk penerimaan, persetujuan, kirim, terima, pemakaian, **koreksi saldo opname**, tahan, retur, dan pemusnahan.

## Yang sengaja **tidak** dibuat

- Fitur "Pengembangan": kode batang, usulan pemesanan ulang otomatis, evaluasi pemasok, pemantauan suhu, integrasi aset.
- Tagihan pemasok, utang, pencocokan belanja, dan biaya unit: itu menu U-05B (**U-05B lanjutan**), yang akan memakai data pesanan, penerimaan, dan pemakaian dari sini.
- Pengurangan stok otomatis dari order farmasi U-01 (teks tidak menyebutnya; pemakaian dicatat unit pemakai).
- Mutasi antargudang, retur dari unit ke gudang, dan penerimaan sebagian di unit tujuan (kiriman selalu diterima utuh).
- Unggah lampiran bukti retur/pemusnahan (bukti berupa dokumen bernomor yang dicetak dari aplikasi).
- Logistik Puskesmas (menyusul bersama U-06).

## Uji (Pest) yang harus lolos

- **Bukti praktik**: gudang 20 + terima 100 − kirim 30 = **90**; IGD 5 + 30 = **35** setelah diterima; selama dalam perjalanan IGD masih 5. Kartu stok kedua lokasi berakhir di angka yang sama dengan saldo bets.
- Penerimaan: stok bertambah hanya sebesar jumlah lolos; sisa pesanan dan status (diterima sebagian/selesai) benar; barang berkedaluwarsa wajib bets + tanggal.
- FEFO: kirim memakai bets kedaluwarsa terdekat; bets kedaluwarsa dan bets di karantina dilewati; barang tanpa kedaluwarsa memakai FIFO; stok layak kurang → ditolak.
- Konversi kemasan: 10 box kasa = 100 bungkus.
- Opname: alasan wajib untuk selisih; koreksi hanya setelah disetujui; kartu stok mendapat baris koreksi; saldo setelah koreksi = hitungan fisik.
- Tahan stok: bets tertahan pindah ke karantina dan tidak bisa dikirim/dipakai; retur dan pemusnahan mengeluarkannya dari karantina dengan nomor bukti.
- Rencana kebutuhan: konsumsi 25, usulan unit 30, minimum 20, saldo 25 → **25**; hasil negatif menjadi 0; jumlah berbeda dari rumus wajib beralasan.
- Hak akses: Petugas Gudang Farmasi tidak bisa menerima/mengirim barang Gudang Umum (dan sebaliknya); yang mencatat permintaan/opname/rencana tidak bisa menyetujuinya kecuali memegang peran Pemberi Persetujuan; peran U-01 tidak bisa membuka menu logistik; Pimpinan hanya dasbor; dosen hanya membaca.
- Laporan persediaan bulanan: saldo awal + masuk − keluar = saldo akhir, sama dengan kartu stok.
- Isolasi kelompok, arsip, dan reset memulihkan saldo awal.

## Catatan pembangunan 15-2 (backend inti)

- **Tabel** (migrasi `2026_12_28_000400_create_sim_logistics_tables`): `sim_suppliers`, `sim_stock_locations`, `sim_items`, `sim_purchase_orders` + `_lines`, `sim_goods_receipts` + `_lines`, `sim_stock_batches`, `sim_stock_transfers` + `_lines`, `sim_stock_usages`, `sim_stock_movements`. Tabel rencana kebutuhan, usulan unit, opname, dan stok tertahan menyusul di 15-4 (termasuk kolom `sim_purchase_orders.sim_procurement_plan_id`). Di `sim_stock_transfers` persetujuan/penolakan disimpan di `decided_by`/`decided_at`/`decision_note` (pengganti `approved_by` di diagram), ditambah `ship_note`, `cancelled_at`, `cancel_reason`. Kartu stok menyimpan rujukan dokumen sebagai `reference_type` + `reference_id` + `reference_number`.
- **Kode**: enum `StockLocationType`, `WarehouseCategory`, `ItemCategory`, `StockMovementType`, `PurchaseOrderStatus`, `StockTransferStatus`; peran `pharmacy_warehouse`, `general_warehouse`, `requesting_unit`, `procurement`, `approver` (grup U-05); izin `view_stock`, `manage_pharmacy_stock`, `manage_general_stock`, `request_stock`, `manage_procurement`, `approve_logistics` (Bagian Keuangan mendapat `view_stock`, dosen membaca lewat `view_stock`). `App\Simulation\Logistics\StockLedger` adalah satu-satunya jalan mengubah saldo (FEFO lalu FIFO, kedaluwarsa & karantina dilewati, `inTransit()`), `LogisticsDataCopier` menyalin paket data. Action di `app/Actions/Simulation/Logistics`: `SaveSupplier`, `SaveItem`, `ReceiveGoods`, `RequestStock`, `DecideStockRequest` (setujui/tolak), `CancelStockRequest`, `ShipStock`, `ReceiveStockTransfer`, `RecordStockUsage`. Penomoran `SimNumberGenerator::logisticsNumber()` (`PO-`, `PNR-`, `PMT-`, `PKI-`, dst.).
- **Paket data**: `App\Simulation\Datasets\RsuLogisticsData` (digabung ke paket RSU Sehat Bersama dan Data Sebulan). Saldo bets di paket = saldo saat ini; saldo awal dihitung mundur dari riwayat 34 hari terakhir (3 distribusi `PMT-0001`–`0003`, 11 pemakaian `PKI-0001`–`0011`), lalu penyalin memastikan saldo akhir sama dengan paket. Pesanan `PO-0001` (kasa 100 + spuit 100 ke Gudang Farmasi) dan `PO-0002` (HVS 10 rim ke Gudang Umum) berstatus *dipesan*. Pemberitahuan penarikan tiruan disimpan di `recall_notices` (ditampilkan di 15-5).
- **Aturan kecil yang ditambahkan saat membangun** (tafsiran operasional, bukan fitur baru):
  1. Jumlah disetujui yang **lebih kecil** dari permintaan wajib diberi alasan.
  2. Gudang boleh **mengirim lebih kecil** dari jumlah disetujui (mis. stok habis), wajib dengan alasan, supaya permintaan tidak macet.
  3. Unit pemakai bisa **membatalkan** permintaan yang belum dikirim, dengan alasan.
  4. Barang **kedaluwarsa tidak boleh lolos** saat penerimaan; kelebihan kiriman dicatat sebagai **ditolak** (stok tidak boleh melebihi sisa pesanan).
  5. Bets yang sama datang lagi dengan harga berbeda: harga satuan bets menjadi **rata-rata tertimbang** (setiap baris kartu stok tetap menyimpan harganya sendiri).
  6. Setelah barang punya kartu stok, **satuan dasar, berkedaluwarsa/tidak, dan gudang** tidak bisa diubah (supaya arti saldo tidak berubah).
  7. Saat dikirim ke unit, bets **membawa identitasnya** (nomor, kedaluwarsa, harga, tanggal masuk), jadi FEFO/FIFO di unit tetap benar.
- **Uji**: `tests/Feature/Simulation/U05C/StockFlowTest.php` (bukti praktik 90/35 + dalam perjalanan, FEFO, kedaluwarsa & karantina dilewati, FIFO, penerimaan & sisa pesanan, aturan penerimaan, konversi kemasan, alur permintaan, kirim sebagian, pemakaian, kewenangan, data barang & pemasok) dan `LogisticsDatasetTest.php` (kondisi awal, kartu stok konsisten, keselarasan jebakan, isolasi + arsip + reset).

## Catatan pembangunan 15-3 (tampilan inti)

- **Menu** grup sidebar "Logistik (U-05C)" (tampil untuk semua peran logistik + Bagian Keuangan, izin `view_stock`; dosen pengampu hanya membaca): **Data Barang & Pemasok** (`logistik/barang`: tab Barang, Pemasok, Lokasi stok), **Stok** (`logistik/stok`, kartu stok per barang per lokasi `logistik/stok/{id}?lokasi=`), **Penerimaan** (`logistik/penerimaan`, formulir terima per pesanan `logistik/penerimaan/pesanan/{id}`), **Permintaan & Distribusi** (`logistik/distribusi`: tab Permintaan dan Pemakaian di unit; detail `logistik/distribusi/{id}`). Pimpinan dan peran U-01/U-02 tidak bisa membuka (403).
- **Cetak** (semua memuat label simulasi atas-bawah): kartu stok (`…/stok/{id}/cetak`), bukti penerimaan + **sisa pesanan setelah bukti itu** (`…/penerimaan/{id}/cetak`), **bukti serah terima** gudang → unit dengan rincian bets dan tiga kolom tanda tangan (`…/distribusi/{id}/cetak`, hanya setelah barang dikirim).
- **Tombol mengikuti kewenangan**: Petugas Gudang Farmasi/Umum hanya mengubah barang & menerima pesanan gudangnya, Petugas Pengadaan mengubah pemasok, Unit Pemakai mengajukan/membatalkan/menerima/mencatat pemakaian, Pemberi Persetujuan menyetujui/menolak. Formulir (modal) hanya dirender untuk peran yang berhak.
- **Isian satuan kemasan**: jumlah di formulir terima, permintaan, dan pemakaian boleh diisi dalam satuan dasar atau kemasan (mis. 3 box = 30 bungkus); yang disimpan selalu satuan dasar.
- **Tambahan kecil tampilan** (bantuan baca, bukan aturan baru): kartu ringkasan Stok (di bawah minimum, kosong, kedaluwarsa ≤ 90 hari, ada bets kedaluwarsa, dalam perjalanan) yang bisa diklik sebagai saringan; nilai rupiah stok dan pemakaian (dari harga bets); stok layak gudang ditampilkan saat memilih barang di formulir permintaan dan persetujuan.
- **Uji**: `tests/Feature/Ui/LogisticsPagesTest.php` (menu & ubah barang per gudang, pemasok oleh Pengadaan, stok + peringatan + kartu stok, terima per kemasan + cetak bukti & sisa pesanan, alur minta → setujui → kirim → terima lewat layar sampai gudang 90 / IGD 35 + cetak serah terima, pemakaian, pembatasan peran & dosen hanya membaca). Dicek juga di browser dengan data paket.

## Catatan pembangunan 15-4 (backend lanjutan)

- **Tabel** (migrasi `2026_12_28_000500_create_sim_logistics_advanced_tables`): `sim_demand_proposals`, `sim_procurement_plans` + `_lines`, kolom `sim_purchase_orders.sim_procurement_plan_id`, `sim_stock_opnames` + `_lines`, `sim_stock_holds`. Nama kolom mengikuti diagram dengan sedikit penyesuaian: `calculated_quantity`/`proposed_quantity` (bukan `_qty`), keputusan di `decided_by`/`decided_at`/`decision_note`, rencana menyimpan `consumption_month`; stok tertahan menyimpan `quarantine_batch_id`, `expires_on`, pemasok retur, serta data pengajuan pemusnahan.
- **Kode**: enum `ProcurementPlanStatus`, `StockOpnameStatus`, `StockHoldReason`, `StockHoldStatus`; layanan `ProcurementPlanner` (rumus, saldo layak, konsumsi, usulan unit, perkiraan harga, usulan pesanan per pemasok + gudang) dan `InventoryReport` (laporan bulanan, masuk/keluar per jenis, distribusi per unit, saldo per gudang, angka dasbor); action `SaveDemandProposal`, `PrepareProcurementPlan`, `ReviseProcurementPlan` (ubah, hitung ulang, ajukan), `DecideProcurementPlan`, `CreatePurchaseOrder`, `ClosePurchaseOrder`, `StartStockOpname`, `CountStockOpname` (isi hitungan, ajukan, batalkan), `DecideStockOpname`, `HoldStock`, `ResolveStockHold` (retur, ajukan/setujui/tolak pemusnahan). Nomor baru: `RKB-`, `OPN-`, `TTH-`, `RTR-`, `MUS-`. Izin baru `view_inventory_dashboard` (semua peran logistik, Bagian Keuangan, Pimpinan, dosen) supaya Pimpinan bisa membuka dasbor tanpa melihat stok.
- **Tafsiran operasional** (bukan fitur baru; disebut supaya bisa dikoreksi):
  1. **Saldo** di rumus rencana = **stok layak** di semua gudang dan unit (tanpa karantina dan bets kedaluwarsa), karena stok itu tidak bisa dipakai.
  2. **Konsumsi bulan lalu** = pemakaian di semua unit pada **bulan kalender sebelum bulan saat rencana dihitung** (dicatat di `consumption_month`).
  3. Rencana memuat **semua barang aktif**; jumlah usulan awal = hasil rumus. Satu bulan hanya satu rencana, kecuali rencana sebelumnya ditolak (rencana ditolak tidak bisa diubah lagi; susun rencana baru). Usulan unit bulan itu **terkunci** setelah rencananya diajukan.
  4. **Pesanan baru dibuat dari rencana yang disetujui**: satu pesanan = satu pemasok + satu gudang tujuan, dan jumlahnya tidak boleh melebihi sisa rencana yang belum dipesan. Pesanan dari paket data (`PO-0001`, `PO-0002`) tidak punya rencana.
  5. **Opname** membekukan saldo semua bets bersaldo di lokasi itu (termasuk yang kedaluwarsa). Koreksi hanya bisa disetujui bila saldo sistem **belum berubah** sejak opname dibuat; bila ada transaksi baru, opname ditolak lalu diulang. Ada status tambahan **Dibatalkan** (dengan alasan).
  6. **Tahan stok** boleh sebagian dari saldo bets; penyebab "Kedaluwarsa" hanya untuk bets yang memang sudah kedaluwarsa. Status tambahan **Pemusnahan diajukan**, karena pemusnahan perlu persetujuan Pemberi Persetujuan (ditolak → kembali tertahan). Status "dilepas" di diagram **tidak dibuat** (teks tidak menyebutnya).
  7. **Retur** dilakukan petugas gudang sesuai kategori barang, juga untuk stok tertahan yang asalnya dari unit.
  8. **Laporan bulanan** bawaannya per gudang dan bisa untuk lokasi lain. Di dasbor, "keluar" = pemakaian + retur + pemusnahan (barang meninggalkan fasilitas); distribusi gudang → unit ditampilkan terpisah per unit.
- **Uji**: `tests/Feature/Simulation/U05C/ProcurementTest.php` (rumus 25 dan hasil negatif → 0, usulan unit, rencana dari paket data: cairan infus 35 + 40 − 21 = **54**, alasan wajib, hitung ulang, ajukan → setujui → pesanan per pemasok, sisa rencana, tolak, tutup pesanan, izin dasbor), `OpnameHoldTest.php` (alasan selisih, koreksi setelah disetujui = hitungan fisik, saldo berubah → tolak, tahan jebakan `expired_batch` dan `recalled_batch` ke karantina, retur `RTR-`, pemusnahan `MUS-` dengan persetujuan), `InventoryReportTest.php` (saldo awal + masuk − keluar = saldo akhir = kartu stok; saldo akhir Januari = saldo awal Februari; angka dasbor), dan test reset di `LogisticsDatasetTest.php` diperluas ke tabel 15-4.

## Catatan pembangunan 15-5 (tampilan lanjutan)

- **Menu** "Logistik (U-05C)" sekarang berisi 8 menu dengan **urutan sama seperti tabel fitur di dokumen Bu Arum**: Data Barang & Pemasok, **Perencanaan & Pengadaan** (`logistik/pengadaan`: tab Usulan unit, Rencana kebutuhan, Pesanan; detail rencana `logistik/pengadaan/rencana/{id}`), Penerimaan, Stok, Permintaan & Distribusi, **Stok Opname** (`logistik/opname`, detail `logistik/opname/{id}`), **Retur & Penarikan** (`logistik/retur`), **Dasbor Persediaan** (`logistik/dasbor`). Pimpinan hanya melihat menu Dasbor Persediaan (izin `view_inventory_dashboard`); halaman stok dan lainnya tetap 403 baginya. Dosen pengampu membaca semua tanpa tombol ubah.
- **Cetak dan ekspor** (semua memuat label simulasi atas-bawah): **usulan kebutuhan** (rencana + usulan unit bulan itu + tanda tangan penyusun dan pemberi persetujuan), **surat pesanan** (dasar rencana bila ada, diterima/sisa per baris), **berita acara stok opname** (saldo sistem, fisik, selisih, alasan, saldo setelah koreksi), **daftar stok tertahan dan tindak lanjut**, **bukti retur** (`RTR-`) / **berita acara pemusnahan** (`MUS-`; hanya untuk stok yang sudah ditindaklanjuti), **laporan persediaan bulanan** (cetak, `.xlsx`, `.csv`, per gudang atau semua gudang, total nilai di baris akhir).
- **Kunci jawaban dosen** (`App\Grading\AnswerKey`, unit U-05C): penerimaan kasa dari `PO-0001` (100), distribusi Gudang Farmasi → IGD (30), saldo setelah praktik (gudang 90, IGD 35, dan kartu stok harus cocok dengan saldo bets), jebakan **bets kedaluwarsa** (sudah ditahan dan tidak tersisa di gudang/unit), jebakan **bets ditarik pemasok** (ditahan di Gudang Farmasi dan IGD; belum sesuai bila masih tersisa atau terlanjur dikirim/dipakai selama praktik), dan **barang di bawah stok minimum** (masuk rencana kebutuhan dengan jumlah usulan > 0). Nilai tetap lewat rubrik.
- **Hasil kerja**: kartu "Barang diterima (U-05C)", "Distribusi diterima unit (U-05C)", "Koreksi stok disetujui (U-05C)".
- **Tambahan kecil tampilan** (bantuan baca, bukan aturan baru; disebut supaya bisa dikoreksi):
  1. Petunjuk rumus per baris rencana, mis. `max(0, 35) + 40 − 21`, dan saklar **"Hanya barang yang perlu dipesan"** (barang dengan hasil rumus 0 disembunyikan, bisa ditampilkan).
  2. **Usulan pesanan** di rencana yang disetujui: sisa rencana dikelompokkan per pemasok utama + gudang, lalu tombol "Buat pesanan" mengisi formulir (jumlah dan harga masih bisa diubah).
  3. Di opname: tombol **"Isi yang kosong = saldo sistem"** (mempercepat bets yang tidak berselisih) dan peringatan bila saldo sistem sudah berubah sejak opname dimulai (koreksi akan ditolak; opname perlu diulang).
  4. Di Retur & Penarikan: daftar **"Bets kedaluwarsa yang belum ditahan"** dengan tombol Tahan, dan tombol Tahan per lokasi di kartu pemberitahuan penarikan. Formulir tahan terisi otomatis (penyebab "Ditarik pemasok" + nomor pemberitahuan, atau "Kedaluwarsa"). Pemasok retur terisi dari pemberitahuan penarikan atau pemasok utama barang.
  5. Di dasbor: peringatan stok (di bawah minimum, kosong, kedaluwarsa ≤ 90 hari, ada bets kedaluwarsa) memakai **keadaan hari ini**, sedangkan angka lain mengikuti bulan yang dipilih. "Barang keluar dari fasilitas" = pemakaian + retur + pemusnahan; distribusi gudang → unit ditampilkan sendiri. Kartu peringatan bisa diklik ke halaman Stok (hanya untuk peran yang boleh membuka Stok).
- **Uji**: `tests/Feature/Ui/LogisticsAdvancedPagesTest.php` (urutan menu & Pimpinan hanya dasbor; usulan → rencana → alasan wajib → ajukan → setujui → pesanan dari usulan → cetak usulan & pesanan → tutup pesanan lewat layar; opname lewat layar sampai saldo 18 + berita acara; pemberitahuan penarikan, tahan gudang & IGD, retur, pemusnahan dengan persetujuan, bukti cetak & daftar; laporan bulanan = kartu stok di tabel, cetak, `.csv`, `.xlsx`; kunci jawaban U-05C dari belum dikerjakan sampai semua sesuai; kartu hasil kerja; dosen hanya membaca). Dicek juga di browser dengan data paket (pengadaan, opname, retur, dasbor sebagai Pimpinan, semua cetak, panel kunci jawaban dosen).

## Pembagian langkah

| Langkah | Isi |
|---|---|
| 15-1 ✅ | Rancangan ini |
| 15-2 ✅ | Backend inti: data barang/pemasok/lokasi, bets & kartu stok, FEFO/FIFO, penerimaan dari pesanan, permintaan → persetujuan → kirim → terima, pemakaian, paket data, test bukti praktik |
| 15-3 ✅ | Tampilan inti: Data Barang & Pemasok, Stok + Kartu Stok, Penerimaan, Permintaan & Distribusi (+ cetak) |
| 15-4 ✅ | Backend lanjutan: usulan unit, rencana kebutuhan, pesanan, stok opname, tahan/retur/pemusnahan, dasbor & laporan bulanan |
| 15-5 ✅ | Tampilan lanjutan + kunci jawaban dosen + hasil kerja |

[← Daftar ERD](README.md)
