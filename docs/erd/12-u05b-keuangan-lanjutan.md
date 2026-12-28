# 12 — U-05B Manajemen Keuangan lanjutan (Tahap 2)

> Langkah 16. Acuan: dokumen Bu Arum (bagian **U-05B Manajemen Keuangan**: paragraf pembuka, tabel 7 fitur, peran, bukti praktik, pengembangan; tabel aliran **U-01/U-05A/U-05C ke U-05B**; uji penerimaan **U-05**), `AGENT.md` §5.5 (U-05B), rancangan Tahap 1 `06-u05b-tagihan-u03-laporan.md`, rancangan logistik `11-u05c-logistik.md`.
> Status: **disetujui user 28 Des 2026** (empat keputusan ✅). Keputusan: komponen tagihan = **per jenis layanan**; petugas unit = peran **Unit Pemakai** yang sudah ada; realisasi anggaran = **saat dibayar**; tagihan pemasok latihan = **tagihan tiruan di aplikasi**.
> Pembangunan: **selesai** (16-2 backend inti, 16-3 tampilan inti, 16-4 backend lanjutan, 16-5 tampilan lanjutan). Lihat *Catatan pembangunan 16-2* sampai *16-5* di bawah. Berikutnya U-05A SDM (Langkah 17).

## Gambaran singkat

Tahap 1 sudah membuat sisi **pendapatan**: layanan selesai → tagihan → kasir → kuitansi → rekap kas. Langkah ini melengkapi sisi **pengeluaran dan pengendalian**: rumah sakit fiktif punya **anggaran** per pusat biaya, **membayar pemasok** untuk barang dari logistik, **menghitung biaya per layanan**, lalu **mencocokkan** semua angka dalam rekonsiliasi dan laporan.

Inti pelajarannya (kalimat pembuka Bu Arum): mahasiswa **membedakan tarif yang ditagihkan kepada pasien dari biaya yang dikeluarkan rumah sakit**. Contohnya di paket data: biaya pemeriksaan darah lengkap ternyata Rp100.000 per pemeriksaan, sedangkan tarifnya Rp90.000.

**Analogi:** anggaran itu seperti **uang saku bulanan yang sudah disetujui orang tua** (pagu). Saat kamu memesan barang online, uangnya belum keluar tetapi sudah "terikat" (komitmen). Saat kamu membayar, baru benar-benar terpakai (realisasi). Sisa = uang saku − yang terikat − yang terpakai.

## Pencocokan dengan teks dokumen Bu Arum

| Teks Bu Arum | Di SILAKES | Catatan |
|---|---|---|
| "Mahasiswa berlatih menyusun anggaran, mencatat penerimaan dan belanja, serta membedakan tarif yang ditagihkan kepada pasien dari biaya yang dikeluarkan rumah sakit." | Anggaran (baru), penerimaan (Tahap 1: kasir), belanja (baru: tagihan & pembayaran pemasok), **lembar biaya dengan perbandingan tarif** (baru) | — |
| **Akun, pusat biaya, dan tarif**: "Catat kode akun, unit atau pusat biaya, jenis penjamin, dan tarif layanan menurut periode berlaku. Simpan nilai tarif pada waktu transaksi." · Keluaran: "Daftar akun, pusat biaya, dan tarif." | **Baru:** daftar **akun** (kode, nama, jenis: kas, piutang, utang, pendapatan, belanja/beban) dan **pusat biaya** (kode, nama, jenis, unit layanan terkait). Akun dipasangkan ke jenis layanan (akun pendapatan) dan barang (akun belanja); pusat biaya dipasangkan ke jenis layanan dan lokasi stok. **Sudah ada (Tahap 1):** tarif per jenis layanan, **penjamin**, kelas, dan **periode berlaku**; harga dibekukan saat layanan dicatat | Menu baru "Akun, Pusat Biaya & Tarif" dengan tiga tab; tab Tarif memakai daftar & formulir tarif Tahap 1 |
| **Rencana anggaran**: "Isi usulan per unit dan periode, volume, harga satuan, sumber dana, serta persetujuan. Tampilkan pagu, komitmen pesanan, realisasi, dan sisa." · Keluaran: "Anggaran dan ringkasan realisasi." | **Usulan anggaran** per **pusat biaya** dan **tahun anggaran**; tiap baris: akun belanja, uraian, **volume**, satuan, **harga satuan**, jumlah (= volume × harga), **sumber dana** → ajukan → **persetujuan**. Ringkasan per pusat biaya & akun: **pagu** (baris disetujui), **komitmen pesanan** (pesanan logistik yang belum dibayar), **realisasi** (tagihan pemasok yang sudah dibayar), **sisa** | ✅ Keputusan 2 (Unit Pemakai), ✅ Keputusan 3 (realisasi saat dibayar). Cara pesanan dibebankan ke anggaran: lihat *Aturan perhitungan* |
| **Tagihan layanan**: "Tarik layanan yang selesai dari U-01. Hitung tagihan per kunjungan, pisahkan komponen bila diperlukan, dan catat koreksi melalui transaksi yang dapat dilacak." · Keluaran: "Rincian tagihan dan piutang simulasi." | **Sudah ada (Tahap 1):** tarik layanan selesai, satu tagihan per kunjungan. **Dilengkapi:** (1) rincian dikelompokkan **per jenis layanan** dengan subtotal (layar, kuitansi, cetak); (2) **koreksi rincian tagihan** untuk tagihan yang sudah final: baris koreksi bernomor dengan alasan dan persetujuan, rincian lama tetap tersimpan; (3) **daftar piutang** (sisa tagihan pasien + jaminan penjamin) dengan umur piutang | ✅ Keputusan 1. Tiga hal ini belum ada di Tahap 1 (Tahap 1 hanya punya koreksi **pembayaran**); disebut di sini supaya menu ini benar-benar lengkap |
| **Kasir dan penerimaan**: "Catat pembayaran tunai atau non-tunai simulasi, pembayaran sebagian, saldo terutang, dan koreksi berotorisasi. Buat kuitansi dan rekap kas." · Keluaran: "Kuitansi dan ringkasan penerimaan." | **Sudah ada (Tahap 1)**: tunai/non-tunai/dijamin penjamin, bayar sebagian, sisa, koreksi baris negatif dengan persetujuan, kuitansi, rekap kas | Tidak diubah, kecuali koreksi pembayaran kini juga bisa disetujui **Pemberi Persetujuan** (lihat *Peran*) |
| **Belanja dan utang pemasok**: "Cocokkan pesanan dan penerimaan dari logistik dengan tagihan pemasok. Catat utang, persetujuan pembayaran, dan bukti transaksi." · Keluaran: "Register belanja, utang, dan jatuh tempo." | **Tagihan pemasok** dicatat per pesanan logistik (no. tagihan pemasok, tanggal, **jatuh tempo**, baris jumlah × harga) → **pencocokan tiga arah** per baris: pesanan (harga, jumlah) vs penerimaan (jumlah lolos) vs tagihan → bila cocok diajukan → **persetujuan pembayaran** → **pembayaran** dengan **bukti kas keluar** (`BKK-`). Register: tagihan & statusnya, **utang** (belum dibayar) dengan **jatuh tempo**, **belanja** (sudah dibayar) | ✅ Keputusan 4: tagihan pemasok masuk (tiruan) dari paket data |
| **Biaya layanan dan unit**: "Catat biaya langsung, biaya bersama, dasar alokasi, periode, serta volume layanan. Hitung biaya per layanan dari total biaya yang relevan dibagi volumenya." · Keluaran: "Lembar biaya dan perbandingan tarif." | **Lembar biaya** per layanan, pusat biaya, dan periode (bulan): baris **biaya langsung**, baris **biaya bersama** dengan **dasar alokasi** (nama dasar, nilai unit ini, total) → alokasi, **volume layanan** (diambil dari U-01 atau diisi untuk kasus latihan) → **biaya per layanan = (biaya langsung + alokasi biaya bersama) ÷ volume**, dibandingkan dengan **tarif** yang berlaku | Biaya pemakaian barang bisa ditarik dari logistik (aliran U-05C → U-05B) |
| **Rekonsiliasi dan laporan**: "Cocokkan kasir, tagihan, dan pembayaran serta periksa transaksi ganda atau kosong. Sajikan anggaran terhadap realisasi, kas, piutang, dan biaya per unit." · Keluaran: "Laporan realisasi dan rekonsiliasi." | **Rekonsiliasi** per periode: total tagihan vs pembayaran vs kas kasir, saldo per kunjungan, dan pemeriksaan otomatis (**pembayaran ganda**, **tagihan kosong/Rp0**, layanan selesai yang belum ditagih, kelebihan bayar, ketidakcocokan jumlah). Hasilnya bisa difinalisasi sebagai **berita rekonsiliasi** (`REK-`). **Laporan**: realisasi anggaran, kas (masuk dari kasir, keluar ke pemasok), piutang, biaya per unit; cetak & ekspor | — |
| **Peran**: "Petugas unit, kasir, pengadaan, bagian keuangan, dan pejabat pemberi persetujuan." | Lihat *Peran dan hak akses* | ✅ Keputusan 2 |
| **Bukti praktik**: "Dengan biaya langsung Rp8 juta dan alokasi biaya bersama Rp2 juta untuk 100 layanan pada periode yang sama, biaya latihan menjadi Rp100.000 per layanan. Cocokkan tagihan, pembayaran, dan saldo kunjungan." | Kasus biaya latihan di paket data (pemeriksaan darah lengkap) → lembar biaya **Rp100.000**; tabel **saldo per kunjungan** di rekonsiliasi (tagihan, dibayar, sisa) | Dijadikan test |
| **U-01 ke U-05B**: "Layanan yang tercatat selesai menjadi rincian tagihan sesuai tarif yang berlaku." | Sudah ada (Tahap 1) | — |
| **U-05A ke U-05B**: "Rekap lembur atau biaya tenaga yang disetujui menjadi bahan perhitungan biaya dan pembebanan unit." | Lembar biaya menyediakan jenis sumber baris **"lembur disetujui (U-05A)"**; tombol tariknya dibuat saat U-05A dibangun. Sampai saat itu biaya tenaga diisi manual | U-05A belum dibangun (urutan Tahap 2) |
| **U-05C ke U-05B**: "Pesanan, penerimaan, dan tagihan terkait untuk pencocokan belanja. Catatan pemakaian mendukung perhitungan biaya unit." | Tagihan pemasok menunjuk **nomor pesanan** dan dicocokkan dengan **penerimaan** per **kode barang**; lembar biaya bisa **menarik nilai pemakaian barang** unit dari kartu stok (nomor `PKI-` tercatat sebagai rujukan) | — |
| **Uji penerimaan U-05**: "Tagihan cocok dengan transaksi." | Test: tagihan = layanan × tarif (Tahap 1) **+** koreksi rincian; rekonsiliasi tanpa temuan setelah pembayaran ganda dikoreksi; tagihan pemasok = pesanan = penerimaan | — |
| **Pengembangan**: "Jurnal berpasangan, buku besar, laporan keuangan, penggajian, dan pengelolaan klaim dalam simulasi." | **Tidak dibuat** (Tahap 3). Akun hanya dipakai untuk mengelompokkan angka, bukan jurnal | — |

## Peran dan hak akses

| Peran simulasi | Yang boleh dilakukan di U-05B lanjutan |
|---|---|
| **Bagian Keuangan** `finance_officer` (sudah ada) | Ubah akun, pusat biaya, dan tarif; susun usulan anggaran; catat & cocokkan tagihan pemasok, ajukan pembayaran, kembalikan tagihan ke pemasok, catat pembayaran (BKK); susun & finalisasi lembar biaya; rekonsiliasi & laporan |
| **Unit Pemakai** `requesting_unit` (sudah ada, U-05C) | **Usulan anggaran** untuk pusat biaya unitnya (dipilih di formulir); melihat ringkasan realisasi |
| **Kasir** `cashier` (sudah ada) | Tagihan & kasir (Tahap 1); **ajukan koreksi rincian tagihan**; melihat daftar piutang dan rekonsiliasi |
| **Petugas Pengadaan** `procurement` (sudah ada) | **Melihat** ringkasan anggaran (sisa sebelum memesan) dan register tagihan pemasok (menindaklanjuti tagihan yang dikembalikan ke pemasok) |
| **Pemberi Persetujuan** `approver` (sudah ada) | Setujui/tolak **anggaran**, **pembayaran tagihan pemasok**, dan **koreksi rincian tagihan**; juga boleh menyetujui **koreksi pembayaran** kasir |
| **Pimpinan** `executive` (sudah ada) | Tetap menyetujui koreksi pembayaran (Tahap 1). Tidak ada akses baru (Pimpinan tidak disebut di peran U-05B) |
| Dosen pengampu | Membaca semua halaman |

**✅ Keputusan 2 — petugas unit (user, 28 Des 2026): pakai Unit Pemakai.** Petugas unit yang meminta barang di logistik juga mengusulkan anggaran unitnya, jadi tidak ada peran baru yang harus dibagi dosen.

**Pemisahan tugas** (pola yang sama dengan U-05C): yang mencatat tidak menyetujui transaksinya sendiri. Usulan anggaran, tagihan pemasok, dan koreksi rincian tagihan disetujui **Pemberi Persetujuan**.

**Tafsiran (bukan fitur baru; bisa dikoreksi):** Tahap 1 memberi persetujuan koreksi pembayaran kepada **Pimpinan**, karena saat itu belum ada peran Pemberi Persetujuan. Karena teks U-05B menyebut "pejabat pemberi persetujuan", **Pemberi Persetujuan** juga diberi izin itu. Pimpinan tetap bisa, jadi sesi lama tidak berubah.

## Aturan perhitungan

- **Tahun anggaran** = tahun kalender. Satu usulan anggaran = satu pusat biaya + satu tahun. Boleh ada beberapa usulan untuk pasangan yang sama (mis. anggaran tambahan); **pagu** = jumlah semua baris yang **disetujui**. Usulan yang sudah disetujui tidak bisa diubah lagi; perubahan dilakukan lewat usulan baru.
- **Pesanan dibebankan ke anggaran secara otomatis** (tafsiran, tanpa mengubah layar logistik): pusat biaya = pusat biaya **gudang tujuan** pesanan (Gudang Farmasi → Instalasi Farmasi, Gudang Umum → Bagian Umum); akun = **akun belanja barang** (menurut kategori: obat, BMHP, barang umum); tahun = tahun tanggal pesanan. Daftar nomor pesanan tampil di ringkasan, jadi asal angkanya bisa ditelusuri.
- **Komitmen pesanan** per baris pesanan = nilai yang dipesan (jumlah × harga; untuk pesanan yang **ditutup** hanya jumlah yang diterima) − nilai yang sudah **dibayar**. Pesanan dibatalkan tidak dihitung.
- **✅ Keputusan 3 — realisasi (user, 28 Des 2026): saat dibayar.** Realisasi = jumlah baris tagihan pemasok yang **sudah dibayar** (punya bukti kas keluar `BKK-`) pada tahun itu.
- **Sisa anggaran** = pagu − komitmen − realisasi. Bila negatif, ditandai **melebihi pagu** (hanya peringatan; pesanan tidak diblokir).
- **Pencocokan tagihan pemasok** (per baris tagihan, terhadap baris pesanan yang sama):
  - **C-1 Harga** = harga satuan di pesanan.
  - **C-2 Jumlah** ≤ jumlah lolos yang sudah diterima − jumlah yang sudah ditagih di tagihan lain (yang tidak dikembalikan).
  - **C-3 Pemasok** tagihan = pemasok pesanan (dipaksa oleh formulir).
  - Tagihan **cocok** bila semua baris lolos. Hanya tagihan cocok yang bisa diajukan untuk dibayar. Tagihan tidak cocok **dikembalikan ke pemasok** dengan alasan; pemasok fiktif dianggap mengirim tagihan perbaikan yang dicatat sebagai tagihan baru.
- **Utang pemasok** = tagihan yang sudah dicatat dan belum dibayar (tidak termasuk yang dikembalikan). **Jatuh tempo** dari tagihan; lewat jatuh tempo ditandai merah.
- **Pembayaran pemasok** sekali lunas per tagihan (jumlah = total tagihan), dengan nomor **BKK-** dan rujukan transfer fiktif.
- **✅ Keputusan 1 — komponen tagihan (user, 28 Des 2026): per jenis layanan.** Rincian tagihan dikelompokkan menurut kategori jenis layanan (pendaftaran, konsultasi, tindakan/IGD, penunjang, kamar, administrasi) dengan subtotal. Hanya tampilan; data dan total tidak berubah.
- **Koreksi rincian tagihan**: hanya untuk tagihan **final** (termasuk yang sudah dibayar sebagian atau lunas). Berupa baris bernilai + atau − (mis. jumlah hari kamar salah) dengan alasan → disetujui → total tagihan = jumlah rincian + jumlah koreksi disetujui. Bila setelah koreksi yang dibayar melebihi total, tagihan ditandai **kelebihan bayar** dan kasir mengoreksi pembayaran lewat alur Tahap 1.
- **Piutang simulasi** per tagihan final: **piutang pasien** = sisa tagihan (total − dibayar) bila > 0; **piutang penjamin** = pembayaran metode "dijamin penjamin" (uangnya belum diterima rumah sakit; penagihan klaim = Pengembangan). Umur piutang dihitung dari tanggal tagihan final: 0–30, 31–60, > 60 hari.
- **Lembar biaya**:
  - biaya langsung = jumlah baris langsung;
  - alokasi tiap baris biaya bersama = biaya bersama × nilai dasar unit ini ÷ total dasar (dibulatkan ke rupiah);
  - **biaya per layanan = (biaya langsung + jumlah alokasi) ÷ volume**;
  - **perbandingan tarif** = tarif berlaku (penjamin umum) − biaya per layanan, dalam rupiah dan persen.

  Contoh bukti praktik: (8.000.000 + 2.000.000) ÷ 100 = **Rp100.000** (dijadikan test). Kasus di paket data: alokasi listrik, air & kebersihan Rp10.000.000 × 20 m² ÷ 100 m² = Rp2.000.000.
- **Volume layanan** di lembar biaya: tombol **"Ambil dari U-01"** menghitung layanan jenis itu yang **selesai** pada periode tersebut, atau diisi manual (mis. angka kasus latihan) dengan keterangan sumber.
- **Tarik pemakaian dari logistik**: nilai pemakaian barang di lokasi milik pusat biaya pada periode itu (jumlah × harga bets) menjadi satu baris biaya langsung, dengan rujukan jumlah transaksi `PKI-`.
- **Rekonsiliasi** per periode (rentang tanggal):
  - **R-1 Pembayaran ganda**: dua pembayaran atau lebih pada tagihan yang sama dengan jumlah dan metode sama dalam selang ≤ 10 menit, dan belum dikoreksi.
  - **R-2 Tagihan kosong**: tagihan tanpa rincian atau bertotal Rp0.
  - **R-3 Layanan selesai belum ditagih**: kunjungan selesai yang punya layanan selesai tetapi belum masuk tagihan.
  - **R-4 Kelebihan bayar**: dibayar > total tagihan.
  - **R-5 Jumlah tidak cocok**: kolom "sudah dibayar" ≠ jumlah baris pembayaran (pemeriksaan keutuhan data).
  - **R-6 Kas kasir**: jumlah penerimaan per hari di rekap kas = jumlah kuitansi hari itu.

  Ditampilkan juga **saldo per kunjungan** (no. kunjungan, total tagihan, dibayar, sisa) untuk bukti praktik.

## Tabel baru dan kolom tambahan

> Semua tabel punya `sim_workspace_id` (tidak digambar), ikut diarsipkan dan di-reset. Transaksi juga menyimpan `sim_facility_id`. Status/jenis disimpan sebagai string + enum PHP. Nomor dibuat `SimNumberGenerator` per workspace.

```mermaid
erDiagram
    sim_accounts ||--o{ sim_service_types : "akun pendapatan"
    sim_accounts ||--o{ sim_items : "akun belanja"
    sim_cost_centers ||--o{ sim_service_types : "pusat biaya layanan"
    sim_cost_centers ||--o{ sim_stock_locations : "pusat biaya lokasi"
    sim_cost_centers ||--o{ sim_budgets : ""
    sim_budgets ||--|{ sim_budget_lines : ""
    sim_accounts ||--o{ sim_budget_lines : ""
    sim_suppliers ||--o{ sim_supplier_invoices : ""
    sim_purchase_orders ||--o{ sim_supplier_invoices : "dicocokkan"
    sim_supplier_invoices ||--|{ sim_supplier_invoice_lines : ""
    sim_purchase_order_lines ||--o{ sim_supplier_invoice_lines : ""
    sim_supplier_invoices ||--o| sim_supplier_payments : "dibayar"
    sim_cost_centers ||--o{ sim_cost_sheets : ""
    sim_service_types ||--o{ sim_cost_sheets : ""
    sim_cost_sheets ||--|{ sim_cost_sheet_lines : ""
    sim_bills ||--o{ sim_bill_adjustments : "koreksi rincian"
    sim_bill_items ||--o{ sim_bill_adjustments : ""

    sim_accounts {
        string code UK "5.1.02"
        string name "Belanja BMHP"
        enum type "cash | receivable | payable | revenue | expense"
        bool is_active
        softDeletes deleted_at
    }
    sim_cost_centers {
        string code UK "PB-07"
        string name "Instalasi Farmasi"
        enum type "revenue | support | administrative"
        bigint sim_service_unit_id FK "nullable"
        bool is_active
        softDeletes deleted_at
    }
    sim_budgets {
        string budget_number UK "ANG-0001"
        bigint sim_cost_center_id FK
        int fiscal_year "2027"
        enum status "draft | submitted | approved | rejected"
        bigint proposed_by FK "users"
        string proposer_sim_role
        datetime submitted_at
        bigint decided_by FK "users"
        datetime decided_at
        text decision_note
        text notes
    }
    sim_budget_lines {
        bigint sim_budget_id FK
        bigint sim_account_id FK "akun belanja"
        string description "uraian kegiatan/belanja"
        decimal volume
        string unit "bulan, paket, rim"
        decimal unit_price
        decimal amount "volume x harga"
        enum funding_source "service_revenue | government_subsidy | grant"
    }
    sim_supplier_invoices {
        string invoice_number UK "TPM-0001 (register)"
        string supplier_invoice_number "nomor dari pemasok fiktif"
        bigint sim_supplier_id FK
        bigint sim_purchase_order_id FK
        date invoice_date
        date due_date
        decimal total_amount
        enum status "recorded | submitted | approved | returned | paid"
        bigint recorded_by FK
        datetime submitted_at
        bigint decided_by FK
        datetime decided_at
        text decision_note
        text return_reason
    }
    sim_supplier_invoice_lines {
        bigint sim_supplier_invoice_id FK
        bigint sim_purchase_order_line_id FK
        int quantity "satuan dasar"
        decimal unit_price
        decimal amount
    }
    sim_supplier_payments {
        string payment_number UK "BKK-0001"
        bigint sim_supplier_invoice_id FK,UK
        decimal amount
        enum method "transfer | cash"
        string reference "no. transfer fiktif"
        datetime paid_at
        bigint paid_by FK
    }
    sim_cost_sheets {
        string sheet_number UK "LBY-0001"
        bigint sim_cost_center_id FK
        bigint sim_service_type_id FK
        date period_start
        date period_end
        int volume
        enum volume_source "services | manual"
        string volume_note
        decimal tariff_amount "dibekukan saat final"
        enum status "draft | final"
        bigint prepared_by FK
        datetime finalized_at
    }
    sim_cost_sheet_lines {
        bigint sim_cost_sheet_id FK
        enum kind "direct | shared"
        bigint sim_account_id FK "nullable"
        string description
        decimal amount "langsung: nilai; bersama: total biaya bersama"
        string allocation_base "bersama: mis. luas ruangan (m2)"
        decimal base_value "bersama: nilai unit ini"
        decimal base_total "bersama: total dasar"
        decimal allocated_amount "langsung = amount"
        enum source "manual | stock_usage | overtime"
        json source_meta "rujukan PKI-, periode"
    }
    sim_bill_adjustments {
        string adjustment_number UK "KTG-0001"
        bigint sim_bill_id FK
        bigint sim_bill_item_id FK "nullable"
        string description
        decimal amount "+ atau -"
        text reason
        enum status "requested | approved | rejected"
        bigint requested_by FK
        string requester_sim_role
        bigint decided_by FK
        string decider_sim_role
        datetime decided_at
        text decision_note
    }
    sim_reconciliations {
        string reconciliation_number UK "REK-0001"
        date period_start
        date period_end
        json summary "total tagihan, pembayaran, kas, piutang"
        json findings "hasil R-1 sampai R-6 saat final"
        text notes
        bigint prepared_by FK
        datetime finalized_at
    }
```

**Kolom tambahan di tabel yang sudah ada** (semua boleh kosong):

| Tabel | Kolom | Untuk apa |
|---|---|---|
| `sim_service_types` | `sim_account_id` | Akun pendapatan layanan (laporan penerimaan per akun) |
| `sim_service_types` | `sim_cost_center_id` | Pusat biaya yang menghasilkan layanan (saran di lembar biaya) |
| `sim_items` | `sim_account_id` | Akun belanja barang (pembebanan pesanan ke anggaran) |
| `sim_stock_locations` | `sim_cost_center_id` | Pusat biaya lokasi (gudang untuk anggaran, unit untuk tarik pemakaian) |

**Beda dengan rencana kasar di `AGENT.md` §5.5:** di sana tertulis `sim_cost_entries (direct|shared, allocation_base, period)`. Di rancangan ini isinya sama, tetapi disimpan sebagai **baris lembar biaya** (`sim_cost_sheet_lines`) di bawah lembar biaya per layanan dan periode. Dengan begitu satu lembar = satu perhitungan yang bisa dicetak dan dinilai, seperti keluaran "lembar biaya" di teks. `sim_bill_adjustments`, `sim_supplier_invoice_lines`, `sim_supplier_payments`, `sim_cost_sheets`, dan `sim_reconciliations` adalah tabel tambahan untuk koreksi rincian, pencocokan per baris, bukti kas keluar, lembar biaya, dan berita rekonsiliasi.

## Paket data (RSU Sehat Bersama)

- **Akun (±16)**: Kas, Bank, Piutang pasien, Piutang penjamin, Utang pemasok; Pendapatan jasa rawat jalan, IGD, penunjang, rawat inap, administrasi; Belanja obat, Belanja BMHP, Belanja barang umum; Beban pegawai, Beban listrik, air & kebersihan, Beban pemeliharaan alat. Kode sederhana bergaya 1.1.01, 4.1.01, 5.1.02 (fiktif, bukan bagan akun resmi).
- **Pusat biaya (12)**: Poli Umum, Poli Anak, Poli Penyakit Dalam, IGD, Laboratorium, Radiologi, **Instalasi Farmasi** (termasuk Gudang Farmasi), Rawat Inap, Rekam Medis, **Bagian Umum** (termasuk Gudang Umum), Keuangan & Kasir, Direksi & Administrasi Umum. Jenis: pusat pendapatan, penunjang, administrasi.
- **Pemasangan**: setiap jenis layanan → akun pendapatan (+ pusat biaya bila jelas); setiap barang → akun belanja menurut kategori; setiap lokasi stok → pusat biaya (Area Karantina tidak).
- **Anggaran disetujui** tahun berjalan (plus tahun sebelumnya bila riwayat paket melewati pergantian tahun):
  - `ANG-0001` Instalasi Farmasi: Belanja obat 12 bulan × Rp1.500.000 = Rp18.000.000; Belanja BMHP 12 bulan × Rp1.000.000 = **Rp12.000.000**;
  - `ANG-0002` Bagian Umum: Belanja barang umum 12 bulan × Rp600.000 = Rp7.200.000.

  Pesanan awal logistik langsung tampil sebagai **komitmen**: `PO-0001` Rp930.000 (BMHP, Instalasi Farmasi), `PO-0002` Rp550.000 (barang umum, Bagian Umum).
- **Tagihan pemasok masuk (tiruan)** (`supplier_invoices`, ✅ Keputusan 4; tampil di menu Belanja & Utang Pemasok, seperti pemberitahuan penarikan di logistik):
  1. CV Alkes Nusantara Fiktif untuk `PO-0001`: kasa 100 × **Rp8.000** (harga pesanan Rp7.500) + spuit 100 × Rp1.800, jatuh tempo 30 hari → **jebakan `invoice_price_mismatch`**. Diharapkan: tidak cocok (C-1) → dikembalikan ke pemasok, tidak dibayar.
  2. Toko Alat Tulis Simulasi untuk `PO-0002`: HVS 10 rim × Rp55.000 = Rp550.000 → **cocok** setelah barangnya diterima → ajukan → setujui → bayar (`BKK-0001`) → realisasi Bagian Umum Rp550.000.
- **Riwayat tagihan dengan jebakan `duplicate_payment`**: kunjungan riwayat 4 hari lalu pasien **SIM-000014** (Umum, Poli Umum, REG + KONS-UMUM = Rp100.000), tagihan final, dibayar tunai **dua kali** Rp100.000 berselang 2 menit (dua kuitansi). Diharapkan: muncul di rekonsiliasi (R-1, R-4), lalu satu pembayaran dikoreksi dengan persetujuan.
- **Kasus biaya latihan** (`cost_case`, tampil di menu Biaya Layanan & Unit): pemeriksaan darah lengkap (`LAB-DL`), pusat biaya Laboratorium, bulan lalu; biaya langsung reagen & BMHP laboratorium Rp5.000.000 + jasa petugas laboratorium Rp3.000.000; biaya bersama listrik, air & kebersihan Rp10.000.000 dengan dasar luas ruangan (Laboratorium 20 m² dari 100 m²); volume **100** pemeriksaan; tarif Rp90.000.
- **Hasil yang diharapkan** (`expected_results['U-05B']`, ditambahkan ke yang sudah ada): biaya per layanan kasus latihan **Rp100.000** (selisih tarif −Rp10.000); pembayaran ganda SIM-000014 dikoreksi sehingga saldo kunjungan Rp0; tagihan pemasok `PO-0001` dikembalikan dan tidak dibayar; tagihan `PO-0002` dibayar Rp550.000; ringkasan awal Instalasi Farmasi BMHP: pagu Rp12.000.000, komitmen Rp930.000. Disandingkan di **kunci jawaban dosen**.

## Tambahan di luar teks (disebut terang-terangan)

| Tambahan | Alasan |
|---|---|
| **Tagihan pemasok masuk (tiruan)** di aplikasi (✅ Keputusan 4) | Supaya pencocokan tagihan bisa dilatih tanpa lembar terpisah, dan jebakan harga terlihat di aplikasi |
| **Kasus biaya latihan** ditampilkan di menu Biaya | Angka bukti praktik (Rp8 juta, Rp2 juta, 100 layanan) tersedia di aplikasi |
| **Tagihan dikembalikan ke pemasok** (status `returned`) | Tindak lanjut tagihan yang tidak cocok; teks hanya meminta pencocokan |
| **Berita rekonsiliasi** bernomor (`REK-`) yang difinalisasi | Keluaran "laporan rekonsiliasi" tersimpan dan tidak berubah lagi, seperti laporan final U-03 |
| Peringatan **melebihi pagu** | Bantuan baca; pesanan tidak diblokir |
| Kartu **Hasil kerja**: "Anggaran disetujui (U-05B)", "Tagihan pemasok dibayar (U-05B)", "Lembar biaya final (U-05B)", "Rekonsiliasi final (U-05B)" | Pola yang sama dengan unit lain |

## Halaman

Grup menu **Keuangan (U-05B)** di ruang simulasi, urutannya mengikuti tabel fitur Bu Arum:

| Menu | Isi | Bisa mengubah |
|---|---|---|
| **Akun, Pusat Biaya & Tarif** (`keuangan/akun`, baru) | Tab Akun, Pusat biaya (+ pemasangan ke layanan, barang, lokasi), Tarif (daftar & formulir Tahap 1) | Bagian Keuangan |
| **Rencana Anggaran** (`keuangan/anggaran`, baru) | Ringkasan per tahun: pagu, komitmen (dengan nomor pesanan), realisasi (dengan nomor BKK), sisa; daftar usulan; detail usulan (baris volume × harga, sumber dana, ajukan, setujui/tolak); cetak usulan & ringkasan realisasi | Unit Pemakai & Bagian Keuangan (usulan), Pemberi Persetujuan |
| **Tagihan & Kasir** (`keuangan/tagihan`, sudah ada) | + rincian per jenis layanan dengan subtotal; + **koreksi rincian tagihan** (`KTG-`); + tab **Piutang** (pasien & penjamin, umur piutang, cetak) | Kasir (ajukan koreksi), Pemberi Persetujuan |
| **Rekap Kas** (`keuangan/rekap-kas`, sudah ada) | Tidak berubah | — |
| **Belanja & Utang Pemasok** (`keuangan/belanja`, baru) | Tagihan pemasok masuk (tiruan); register tagihan; tab **Utang & jatuh tempo**; tab **Belanja** (sudah dibayar); detail tagihan dengan tabel pencocokan pesanan vs penerimaan vs tagihan; cetak bukti kas keluar & register | Bagian Keuangan, Pemberi Persetujuan |
| **Biaya Layanan & Unit** (`keuangan/biaya`, baru) | Kasus biaya latihan; daftar lembar biaya; detail: baris langsung & bersama (dasar alokasi), tarik pemakaian logistik, volume dari U-01/manual, biaya per layanan vs tarif; cetak lembar biaya | Bagian Keuangan |
| **Rekonsiliasi & Laporan** (`keuangan/rekonsiliasi`, baru) | Tab Rekonsiliasi (periode, temuan R-1 sampai R-6, saldo per kunjungan, finalisasi `REK-`), Realisasi anggaran, Kas, Piutang, Biaya per unit; cetak & ekspor `.xlsx`/`.csv` | Bagian Keuangan |

Semua layar di layout simulasi (banner label). Semua cetak dan ekspor memuat `DATA SIMULASI – BUKAN DATA PASIEN NYATA`. Jejak aktivitas (log `sim`) untuk usulan & persetujuan anggaran, pencatatan/pengembalian/persetujuan/pembayaran tagihan pemasok, koreksi rincian tagihan, finalisasi lembar biaya, dan finalisasi rekonsiliasi.

## Yang sengaja **tidak** dibuat

- Fitur "Pengembangan": jurnal berpasangan, buku besar, laporan keuangan (neraca, laba rugi), penggajian, pengelolaan klaim JKN/asuransi.
- Pembayaran tagihan pemasok sebagian atau bertahap (satu tagihan dibayar sekali lunas).
- Tagihan pemasok tanpa pesanan (mis. listrik); biaya seperti itu dicatat sebagai baris biaya bersama di lembar biaya.
- Revisi anggaran yang sudah disetujui (diganti usulan tambahan).
- Pemblokiran pesanan saat anggaran habis (hanya peringatan).
- Alokasi biaya bertingkat (step-down/double distribution); lembar biaya memakai alokasi langsung per baris.
- Penarikan lembur dari U-05A (dibuat bersama U-05A).
- Keuangan Puskesmas (menyusul bersama U-06).

## Uji (Pest) yang harus lolos

- **Bukti praktik**: lembar biaya (8.000.000 + 2.000.000) ÷ 100 = **Rp100.000**; alokasi 10.000.000 × 20 ÷ 100 = 2.000.000; perbandingan dengan tarif Rp90.000 = −Rp10.000.
- Anggaran: jumlah baris = volume × harga; pagu hanya dari yang disetujui; komitmen dari pesanan gudang (PO-0001 Rp930.000) turun menjadi realisasi setelah tagihan dibayar; pesanan ditutup hanya menghitung yang diterima; sisa = pagu − komitmen − realisasi.
- Tagihan pemasok: harga beda → tidak cocok (C-1); jumlah melebihi penerimaan atau sudah ditagih → tidak cocok (C-2); hanya tagihan cocok yang bisa diajukan; utang & jatuh tempo; bayar → `BKK-` dan status lunas.
- Koreksi rincian tagihan: hanya pada tagihan final, wajib alasan, total berubah setelah disetujui, rincian lama tetap; kelebihan bayar terdeteksi.
- Piutang: sisa pasien dan jaminan penjamin dihitung benar, umur piutang benar.
- Rekonsiliasi: pembayaran ganda SIM-000014 terdeteksi (R-1, R-4) dan hilang setelah dikoreksi; tagihan Rp0 (R-2); layanan selesai belum ditagih (R-3); saldo per kunjungan = tagihan − pembayaran; angka laporan = angka layar = ekspor.
- Hak akses: Unit Pemakai hanya mengusulkan anggaran; yang mencatat tidak bisa menyetujui; Pengadaan hanya melihat; peran U-01/U-02/U-03 tidak membuka menu baru; dosen hanya membaca.
- Isolasi kelompok, arsip, dan reset memulihkan data awal (termasuk tabel baru dan kolom pemasangan).

## Catatan pembangunan 16-2 (backend inti)

- **Tabel** (migrasi `2026_12_28_000600_create_sim_finance_tables`): `sim_accounts`, `sim_cost_centers`, `sim_budgets` + `_lines`, `sim_supplier_invoices` + `_lines`, `sim_supplier_payments`, ditambah kolom pemasangan `sim_service_types.sim_account_id` + `sim_cost_center_id`, `sim_items.sim_account_id`, `sim_stock_locations.sim_cost_center_id`. Di `sim_supplier_invoices` ditambah `recorder_sim_role`, `returned_at`, dan `notes`. Tabel lembar biaya, koreksi rincian tagihan, dan rekonsiliasi menyusul di 16-4. Semua tabel baru ikut arsip & reset (`SimTables`; akun dan pusat biaya diletakkan sebelum `sim_service_types` karena dirujuk).
- **Kode**: enum `AccountType`, `CostCenterType`, `BudgetStatus`, `FundingSource`, `SupplierInvoiceStatus`, `SupplierPaymentMethod`. Izin baru: `view_finance` (Bagian Keuangan, Unit Pemakai, Pengadaan, Pemberi Persetujuan; dosen membaca lewat izin ini), `manage_finance_setup` (Bagian Keuangan), `propose_budget` (Bagian Keuangan, Unit Pemakai), `manage_supplier_invoices` (Bagian Keuangan), `approve_finance` (Pemberi Persetujuan). Pemberi Persetujuan juga mendapat `approve_payment_correction` (tafsiran di atas; Pimpinan tetap). Action di `app/Actions/Simulation/Finance`: `SaveAccount`, `SaveCostCenter`, `LinkFinanceCodes` (layanan/barang/lokasi), `SaveBudget` (+ hapus draf), `SubmitBudget`, `DecideBudget`, `RecordSupplierInvoice`, `SubmitSupplierInvoice`, `DecideSupplierInvoice`, `ReturnSupplierInvoice`, `PaySupplierInvoice`. Penghitung di `app/Simulation/Finance`: `BudgetReport` (ringkasan per pusat biaya × akun, dengan nomor `ANG-`/`PO-`/`BKK-` asal angkanya), `InvoiceMatcher` (C-1–C-3), `SupplierPayables` (utang & lewat jatuh tempo), `IncomingSupplierInvoices` (tagihan masuk tiruan), `FinanceDataCopier`. Penomoran `SimNumberGenerator::financeNumber()` (`ANG-`, `TPM-`, `BKK-`).
- **Paket data**: `App\Simulation\Datasets\RsuFinanceData` (digabung ke paket RSU Sehat Bersama dan Data Sebulan): 16 akun, 12 pusat biaya, pemasangan, anggaran `ANG-0001` Instalasi Farmasi (Rp30.000.000, BMHP Rp12.000.000) dan `ANG-0002` Bagian Umum (Rp7.200.000), dua tagihan masuk tiruan (`ANF/INV/0417` untuk PO-0001 dengan jebakan `invoice_price_mismatch`, `TATS-0092` untuk PO-0002), dan `expected_results['U-05B']` untuk anggaran & tagihan pemasok. Tagihan masuk tiruan **tidak disalin** ke workspace; dibaca dari paket (tanggal = tanggal workspace disiapkan − `days_ago`, jatuh tempo +30 hari) sampai dicatat, seperti pemberitahuan penarikan di logistik.
- **Aturan kecil yang ditambahkan saat membangun** (tafsiran operasional, bukan fitur baru):
  1. **Tahun komitmen = tahun tanggal pesanan; tahun realisasi = tahun pembayaran** (realisasi saat dibayar, Keputusan 3). Pesanan Desember yang dibayar Januari keluar dari komitmen tahun lalu dan masuk realisasi tahun ini.
  2. Paket data membuat anggaran untuk **tahun berjalan** (`ANG-0001`/`0002`), ditambah tahun pesanan awal bila berbeda (sesi awal Januari), supaya pesanan awal selalu punya pagu.
  3. Tahun anggaran usulan dibatasi **tahun berjalan ± 1** (mencegah salah ketik). Draf boleh dihapus; usulan yang **ditolak tetap tercatat**, perbaikan dibuat sebagai usulan baru (sama dengan rencana kebutuhan logistik).
  4. Baris anggaran hanya memakai akun **belanja/beban**; jenis layanan hanya dipasang ke akun **pendapatan**; barang ke akun **belanja**; Area Karantina tidak dipasang ke pusat biaya. Jenis akun yang **sudah dipakai** tidak bisa diganti.
  5. **C-2 dihitung simetris**: bila dua tagihan menagih barang yang sama melebihi penerimaan, keduanya ditandai tidak cocok sampai salah satunya dikembalikan ke pemasok.
  6. Nomor tagihan pemasok yang sama dari pemasok yang sama **tidak boleh dicatat dua kali** (kecuali yang lama sudah dikembalikan). Tagihan masuk tiruan dianggap sudah dicatat bila ada di register dengan status apa pun.
  7. Pemberi Persetujuan yang **menolak** pembayaran mengembalikan tagihan ke status *dicatat* dengan catatan penolakan. Pengembalian ke pemasok hanya dari status *dicatat*.
  8. Rujukan transfer (fiktif) saat membayar boleh dikosongkan.
- **Uji**: `tests/Feature/Simulation/U05B/FinanceCoreTest.php` (paket data & pemasangan, ringkasan awal pagu/komitmen, usulan → ajukan → setujui/tolak, jebakan harga C-1 + C-2 + pengembalian + tagihan perbaikan, alur cocok → setujui → bayar `BKK-0001` dengan komitmen berpindah ke realisasi, penolakan pembayaran, C-2 sudah ditagih, pesanan ditutup, jatuh tempo, akun & pemasangan, hak akses per peran + dosen, reset + isolasi, sesi awal Januari).

## Catatan pembangunan 16-3 (tampilan inti)

- **Menu** grup *Keuangan (U-05B)*, urut tabel fitur Bu Arum: **Akun, Pusat Biaya & Tarif** (`keuangan/akun`) · **Rencana Anggaran** (`keuangan/anggaran`, detail `keuangan/anggaran/{id}`, susun `keuangan/anggaran/baru`) · Tagihan & Kasir · Rekap Kas · **Belanja & Utang Pemasok** (`keuangan/belanja`, detail `keuangan/belanja/{id}`). *Biaya Layanan & Unit* dan *Rekonsiliasi & Laporan* menyusul di 16-5. Ketiga menu baru terbuka bagi peran ber-izin `view_finance` dan dosen pengampu (hanya baca); Petugas Loket, Kasir, dan peran lain mendapat 403. Komponen di `app/Livewire/Simulation/Finance`, gerbang halaman `App\Simulation\Finance\FinanceAccess`.
- **Akun, Pusat Biaya & Tarif**: tab Akun (jenis, dipakai di berapa layanan/barang/baris anggaran, ubah/tambah), Pusat Biaya (jenis, unit layanan, jumlah pemakaian), **Pemasangan** (jenis layanan → akun pendapatan & pusat biaya, barang → akun belanja, lokasi stok → pusat biaya; diubah langsung dari pilihan di tabel), Tarif. Peran selain Bagian Keuangan melihat dalam *mode lihat*.
- **Tafsiran tab Tarif**: rancangan menulis "daftar & formulir Tahap 1". Supaya aturan tarif (periode berlaku, riwayat per penjamin & kelas) tidak punya dua formulir yang bisa berbeda, tab Tarif menampilkan **tarif umum yang berlaku hari ini** beserta akun pendapatan & pusat biayanya, lalu tombol **Kelola tarif** menuju formulir Tahap 1 di *Data Induk & Tarif › Layanan & Tarif* (tetap satu-satunya tempat menetapkan tarif).
- **Rencana Anggaran**: kartu pagu/komitmen/realisasi/sisa, tab *Ringkasan realisasi* (saringan tahun & pusat biaya, nomor `ANG-`/`PO-`/`BKK-` di bawah angka, tanda melebihi pagu, bilah terpakai) dan tab *Usulan anggaran* (saringan status). Halaman usulan dipakai untuk menyusun (pusat biaya, tahun, baris akun/uraian/volume/satuan/harga/sumber dana, jumlah dihitung langsung), simpan draf, ajukan, hapus draf, serta setujui/tolak (dengan catatan/alasan).
- **Belanja & Utang Pemasok**: kartu utang, lewat jatuh tempo, menunggu persetujuan, belanja dibayar tahun ini; tab *Tagihan masuk* (dokumen tiruan + status sudah/belum dicatat), *Register tagihan* (saringan status, hasil pencocokan), *Utang & jatuh tempo* (sisa hari/lewat berapa hari), *Belanja (dibayar)* (daftar `BKK-`). Detail tagihan: tabel pencocokan per barang (dipesan, harga pesanan, diterima lolos, ditagih di tagihan lain, ditagih, harga tagihan, C-1, C-2) + C-3 + daftar "yang tidak cocok", lalu Ajukan, Kembalikan ke pemasok (alasan), Setujui/Tolak (Pemberi Persetujuan), Bayar (cara bayar + rujukan fiktif).
- **Cetak** (`SimFinanceController`, semua berlabel simulasi): usulan anggaran (dengan kolom tanda tangan pengusul & penyetuju), ringkasan realisasi anggaran (ikut saringan tahun & pusat biaya), bukti kas keluar, register tagihan / daftar utang pemasok.
- **Tambahan tampilan** (bukan fitur baru, disebut terang-terangan): (1) tombol **Catat tagihan** pada tagihan masuk mengisi formulir persis seperti dokumen pemasok, termasuk harga yang salah, supaya mahasiswa menemukan jebakan lewat pencocokan; (2) **Catat tagihan lain** untuk tagihan di luar paket (pilih pesanan → baris terisi jumlah diterima & harga pesanan); (3) kartu **Posisi anggaran** pusat biaya & tahun yang sama di halaman usulan; (4) pemberitahuan jumlah tagihan menunggu persetujuan untuk Pemberi Persetujuan; (5) tombol **Ajukan pembayaran** hanya muncul bila tagihan cocok (aturan di backend tetap menolak); (6) hasil pencocokan ditampilkan untuk semua status di register.
- **Tata letak**: kartu statistik berisi rupiah dibuat dua kolom sampai layar sangat lebar agar nilai ratusan juta tetap muat di laptop 1366 px; baris usulan anggaran berbentuk blok dua baris (akun · uraian · sumber dana, lalu volume · satuan · harga · jumlah) supaya tidak perlu digeser ke samping.
- **Uji**: `tests/Feature/Ui/FinancePagesTest.php` (urutan menu & hak akses per peran, ubah akun & pemasangan + mode lihat, usulan lewat layar → ajukan → setujui + ringkasan + cetak, jebakan harga dikembalikan lalu tagihan cocok → ajukan → setujui → bayar `BKK-0001` + cetak, dosen hanya membaca). Dicek juga di browser (1366 px) dengan semua peran.

## Catatan pembangunan 16-4 (backend lanjutan)

- **Tabel** (migrasi `2026_12_28_000700_create_sim_finance_advanced_tables`): `sim_bill_adjustments` (koreksi rincian `KTG-`), `sim_cost_sheets` + `sim_cost_sheet_lines` (lembar biaya `LBY-`), `sim_reconciliations` (berita rekonsiliasi `REK-`). Semua ikut arsip & reset (`SimTables`). Nama indeks unik dipendekkan karena MySQL/MariaDB membatasi 64 karakter (SQLite di test tidak), dan ditambah test penjaga `tests/Feature/Foundation/IndexNameLengthTest.php` untuk semua indeks & foreign key.
- **Izin baru**: `request_bill_adjustment` (Kasir), `manage_cost_sheets` dan `manage_reconciliation` (Bagian Keuangan), `view_reconciliation` (Kasir, Bagian Keuangan, dosen pengampu). Keputusan koreksi rincian memakai `approve_finance` (Pemberi Persetujuan). Halaman lembar biaya nanti dibuka dengan `view_finance`, tab Piutang di Tagihan & Kasir untuk peran yang sudah membuka menu itu.
- **Perbaikan status tagihan Tahap 1**: koreksi pembayaran dulu menentukan status hanya dari "masih ada yang dibayar atau tidak", sehingga mengoreksi satu dari dua pembayaran ganda membuat tagihan berstatus *dibayar sebagian* padahal sisanya sudah melunasi. Sekarang satu aturan `SimBill::settledStatus()` dipakai pembayaran, koreksi pembayaran, dan koreksi rincian: dibayar ≥ total → Lunas, dibayar > 0 → Dibayar sebagian, selain itu Final. **Kelebihan bayar** tetap berstatus Lunas dan ditandai `isOverpaid()`.
- **Koreksi rincian tagihan** (`RequestBillAdjustment`, `DecideBillAdjustment` di `app/Actions/Simulation/Billing`): hanya tagihan final/dibayar sebagian/lunas (tagihan terbuka diarahkan memperbarui rinciannya langsung); uraian wajib, nilai ≠ 0, alasan ≥ 5 karakter; total + koreksi yang masih diajukan + koreksi baru tidak boleh negatif; bila menunjuk satu rincian, pengurangannya tidak boleh melebihi nilai rincian itu (setelah koreksi lain yang diajukan/disetujui). Disetujui → total = jumlah rincian + jumlah koreksi disetujui, status dihitung ulang; rincian lama tidak diubah. Jejak `bill_adjustment_requested/approved/rejected` mencatat total sebelum & sesudah.
- **Komponen tagihan** (`App\Simulation\Billing\BillComponents`): rincian dikelompokkan per kategori jenis layanan dengan urutan pendaftaran, konsultasi, penunjang, kamar, tindakan, administrasi; subtotal berjumlah sama dengan total rincian.
- **Piutang** (`ReceivablesReport`): sesuai aturan rancangan, dengan tanggal acuan yang bisa dipilih (untuk melihat umur piutang). Tagihan lunas atau kelebihan bayar tidak masuk daftar piutang pasien.
- **Lembar biaya** (`SaveCostSheet`, `FinalizeCostSheet`, `CostSheetCalculator`, `CostSheetSources`):
  - **Tafsiran periode**: satu lembar = satu pusat biaya + satu jenis layanan + **satu bulan kalender** (teks hanya menyebut "periode"); tidak boleh bulan yang akan datang; pasangan yang sama tidak boleh dobel.
  - Volume: **ambil dari U-01** = jumlah (qty) layanan jenis itu yang selesai pada bulan itu, atau **manual** dengan keterangan sumber wajib. Draf boleh tanpa volume; finalisasi mewajibkannya.
  - Baris **pemakaian barang** dihitung ulang dari kartu stok setiap kali disimpan (nilai isian diabaikan), paling banyak satu baris, selalu biaya langsung; rujukan nomor `PKI-` dan nama lokasi disimpan di baris. Sumber "lembur disetujui (U-05A)" ditolak dengan pesan sampai modul SDM dibuat.
  - Akun di baris boleh kosong; bila diisi harus akun belanja/beban. Baris bersama wajib dasar alokasi, nilai dasar unit ini, dan total dasar (nilai ≤ total).
  - **Tarif pembanding** = tarif penjamin Umum yang berlaku di akhir periode (kamar: kelas 3). Pada draf dihitung langsung; saat **final dibekukan** di lembar biaya sehingga perubahan tarif sesudahnya tidak mengubah perbandingan.
- **Rekonsiliasi** (`ReconciliationChecker`, `FinalizeReconciliation`):
  - **Tafsiran cakupan periode**: tagihan yang diperiksa = tagihan milik kunjungan yang **selesai** dalam rentang tanggal (selaras dengan R-3); pemeriksaan kas (R-6) dan ringkasan kas = kuitansi **bertanggal** dalam rentang. Rentang paling panjang satu tahun dan tidak melewati hari ini.
  - R-1 membandingkan setiap pasangan pembayaran positif yang belum dikoreksi; R-3 memakai aturan yang sama dengan pembuatan tagihan (layanan selesai yang belum menjadi rincian tagihan mana pun); R-5 dan R-6 adalah pemeriksaan keutuhan data (normalnya selalu nol).
  - **Tafsiran finalisasi**: bila masih ada temuan, catatan tindak lanjut wajib diisi (≥ 5 karakter); bila bersih, catatan boleh kosong. Berita `REK-` menyalin ringkasan, temuan, dan saldo per kunjungan saat itu dan tidak berubah lagi.
- **Laporan kas** (`CashFlowSummary`): kas masuk kasir (tunai + non-tunai, bersih setelah koreksi), jaminan penjamin dipisah (bukan kas; menjadi piutang penjamin), kas keluar ke pemasok (`BKK-`).
- **Paket data**: riwayat SIM-000014 ditaruh **paling akhir** di `record_history` agar nomor kunjungan riwayat lain tidak bergeser. Tagihan dan dua kuitansinya ditulis langsung oleh pengisi workspace (tanpa aturan kasir) supaya kesalahannya bisa ada. Akibatnya nomor kuitansi bulan riwayat itu berlanjut dari `KW-…-0003`, dan jumlah kunjungan riwayat paket dasar menjadi 6 (test lama disesuaikan). `cost_case` ada di `RsuFinanceData::payload()`; `expected_results['U-05B']` ditambah `cost_sheet` dan `duplicate_payment`; jebakan `duplicate_payment` ditambahkan. Kunci jawaban otomatis kedua jebakan U-05B dibuat di 16-5.
- **Uji**: `tests/Feature/Simulation/U05B/FinanceAdvancedTest.php` (18 test): jebakan SIM-000014 terdeteksi R-1 & R-4 lalu hilang setelah koreksi (status Lunas, saldo 0); perbaikan status koreksi pembayaran; komponen per jenis layanan; koreksi rincian (persetujuan, total, kelebihan bayar, sisa, aturan penolakan, pemisahan tugas); piutang pasien & penjamin + umur; bukti praktik Rp100.000 (alokasi Rp2.000.000, selisih −Rp10.000, −11,1%); tarif dibekukan saat final; tarik volume U-01 & pemakaian kartu stok U-05C; validasi lembar biaya; R-2/R-3/R-5; finalisasi `REK-` + salinan tetap; laporan kas; peta izin; reset & isolasi. Migrasi juga dicoba naik-turun-naik di MariaDB, dan pengisian workspace dicoba di MariaDB (lalu dibatalkan).

## Catatan pembangunan 16-5 (tampilan lanjutan)

- **Menu** grup *Keuangan (U-05B)* kini lengkap urut tabel fitur Bu Arum: Akun, Pusat Biaya & Tarif · Rencana Anggaran · Tagihan & Kasir · Rekap Kas · Belanja & Utang Pemasok · **Biaya Layanan & Unit** (`keuangan/biaya`, susun `keuangan/biaya/baru`, detail `keuangan/biaya/{id}`) · **Rekonsiliasi & Laporan** (`keuangan/rekonsiliasi`).
- **Hak buka**: Biaya Layanan & Unit memakai `view_finance` (hanya Bagian Keuangan yang menyusun/memfinalisasi; Pengadaan, Unit Pemakai, Pemberi Persetujuan, dan dosen hanya melihat). Rekonsiliasi & Laporan memakai `view_reconciliation` (Kasir, Bagian Keuangan, dosen); tab *Realisasi anggaran* dan *Biaya per layanan* hanya untuk peran ber-`view_finance`, jadi Kasir melihat tab Rekonsiliasi, Kas, dan Piutang. Bagian Keuangan kini juga bisa membuka Tagihan & Kasir (hanya baca) lewat `view_reconciliation`, karena temuan rekonsiliasi menautkan nomor tagihan.
- **Tagihan & Kasir**:
  - Rincian layanan dikelompokkan **per jenis layanan** dengan subtotal; bila ada koreksi disetujui, kaki tabel menampilkan jumlah rincian, koreksi disetujui, dan total.
  - Kartu **Koreksi rincian tagihan**: Kasir mengajukan (rincian yang dikoreksi opsional, kurangi/tambah, nilai, uraian, alasan); Pemberi Persetujuan menyetujui (catatan opsional) atau menolak (alasan). Ringkasan menampilkan **Kelebihan bayar** dengan peringatan bila dibayar melebihi total.
  - Tab baru **Koreksi rincian** (yang diajukan tampil paling atas, bisa dicari) dan **Piutang** (umur piutang + rincian per tagihan, tombol *Cetak daftar piutang*). Pemberi Persetujuan mendapat pemberitahuan jumlah koreksi yang menunggu keputusan.
- **Biaya Layanan & Unit**: kartu statistik (final, draf, tarif di bawah biaya), kartu **Kasus latihan dari paket data** dengan tombol *Susun dari kasus latihan* (mengisi pusat biaya, layanan, bulan lalu, volume, dan baris biaya persis seperti kasus), daftar lembar biaya (biaya per layanan, tarif, selisih). Halaman lembar biaya: isian pusat biaya/layanan/bulan, baris biaya langsung & bersama (nilai alokasi per baris dihitung langsung), tombol *Tarik pemakaian barang (U-05C)*, volume dari U-01 atau manual, panel **Hasil hitung** (rumus yang sama dengan backend), simpan draf, finalisasi, hapus draf, cetak. Lembar final atau peran tanpa izin menyusun tampil sebagai tabel baca.
- **Rekonsiliasi & Laporan**: lima tab (Rekonsiliasi, Realisasi anggaran, Kas, Piutang, Biaya per layanan) dengan rentang tanggal (*Bulan ini*, *Bulan lalu*; rentang tidak sah ditampilkan bulan berjalan disertai pesan). Tab Rekonsiliasi: kartu ringkasan, enam kotak pemeriksaan R-1–R-6 (cocok/jumlah temuan), rincian temuan dengan tautan ke tagihan, **Saldo per kunjungan**, finalisasi berita `REK-` (catatan tindak lanjut), dan riwayat berita final.
- **Satu sumber angka**: layar, cetak, dan ekspor .xlsx/.csv dibangun dari `App\Simulation\Finance\FinanceReports` (tabel `FinanceReportTable` → bagian `FinanceReportSection`), jadi angkanya pasti sama (diuji). Berita `REK-` dicetak dari salinannya, bukan dihitung ulang.
- **Cetak** (`SimFinanceReportController`, semua berlabel simulasi): lembar biaya (dengan rumus & kolom tanda tangan), berita rekonsiliasi, setiap laporan tab, daftar piutang; ekspor .xlsx/.csv setiap laporan.
- **Kunci jawaban dosen** (`AnswerKey`): jebakan *harga tagihan pemasok tidak cocok* (sesuai bila dikembalikan, belum sesuai bila disetujui/dibayar), *tagihan pemasok TATS-0092 dibayar Rp550.000*, *lembar biaya pemeriksaan darah lengkap* (sesuai bila lembar final menghasilkan Rp100.000), dan jebakan *pembayaran ganda SIM-000014* (sesuai bila dibayar Rp100.000 dan sisa 0). Kedua jebakan U-05B tidak lagi tampil sebagai "periksa manual".
- **Hasil kerja**: kartu baru *Anggaran disetujui*, *Tagihan pemasok dibayar*, *Koreksi rincian tagihan disetujui*, *Lembar biaya final*, dan *Rekonsiliasi final* (U-05B).
- **Tambahan tampilan** (bukan fitur baru, disebut terang-terangan): (1) tombol *Susun dari kasus latihan*; (2) pemberitahuan koreksi menunggu keputusan untuk Pemberi Persetujuan; (3) tombol *Tarik pemakaian barang* langsung memberi tahu bila kartu stok tidak mencatat pemakaian di lokasi milik pusat biaya pada bulan itu, sehingga tidak ada baris kosong yang nanti ditolak saat disimpan; (4) tabel laporan lebih dari 15 baris digulir di dalam kartu dengan judul kolom dan baris jumlah tetap terlihat (cetak & ekspor tetap memuat semua baris).
- **Uji**: `tests/Feature/Ui/FinanceAdvancedPagesTest.php` (urutan menu & hak buka per peran, koreksi rincian lewat layar sampai disetujui, kelebihan bayar & piutang layar = cetak, lembar biaya dari kasus → final → cetak + laporan biaya + hasil kerja, validasi & mode lihat, rekonsiliasi SIM-000014 → `REK-0001` → cetak & ekspor = layar → koreksi pembayaran menghilangkan temuan, tab laporan & periode tidak sah, kunci jawaban). Dicek juga di browser (1366 px) sebagai Kasir, Pemberi Persetujuan, dan Bagian Keuangan.

## Pembagian langkah

| Langkah | Isi |
|---|---|
| 16-1 ✅ | Rancangan ini |
| 16-2 ✅ | Backend inti: akun & pusat biaya + pemasangan, anggaran & ringkasan realisasi, tagihan pemasok (pencocokan, persetujuan, pembayaran, utang), paket data, test |
| 16-3 ✅ | Tampilan inti: Akun, Pusat Biaya & Tarif; Rencana Anggaran; Belanja & Utang Pemasok (+ cetak) |
| 16-4 ✅ | Backend lanjutan: komponen & koreksi rincian tagihan, piutang, lembar biaya (tarik pemakaian & volume U-01), rekonsiliasi & laporan, jebakan pembayaran ganda |
| 16-5 ✅ | Tampilan lanjutan + kunci jawaban dosen + hasil kerja |

[← Daftar ERD](README.md)
