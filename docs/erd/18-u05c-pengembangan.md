# 18 · U-05C Pengembangan (Langkah 22)

> Acuan: dokumen Bu Arum, bagian **U-05C Manajemen Logistik** baris *Pengembangan*: "Kode batang, usulan pemesanan ulang, evaluasi pemasok, pemantauan suhu digital, dan integrasi aset." Juga baris *Peran* U-05C, tabel aliran **U-05C ke U-05B**, dan kalimat urutan pengembangan "Tambahkan integrasi sandbox dan otomasi lanjutan setelah seluruh latihan inti dapat dijalankan". Melanjutkan rancangan [11 · U-05C Logistik](11-u05c-logistik.md).
> Status: **rancangan disepakati** (empat keputusan user 29 Des 2026); **backend 22-2 selesai** (lihat *Catatan pembangunan 22-2*). Rencana sub-langkah: 22-1 rancangan, 22-2 backend pemesanan ulang + evaluasi pemasok + kode batang, 22-3 tampilannya, 22-4 backend suhu + aset + penyusutan, 22-5 tampilannya + kunci jawaban + hasil kerja.

## Gambaran singkat

Teks Bu Arum untuk pengembangan U-05C **hanya berisi lima nama fitur**, tanpa rincian fungsi, keluaran, atau bukti praktik. Jadi hampir semua isi rancangan ini adalah **tafsiran**, termasuk kasus latihan dan angka kunci jawabannya (dibuat sendiri, ditandai *buatan sendiri*). Kelima fitur dipasang di atas logistik Tahap 2 yang sudah ada (kartu stok, bets, pesanan, penerimaan, karantina) tanpa mengubah aturannya.

| Fitur | Isi singkat | Analogi |
|---|---|---|
| **A. Kode batang** | Cetak label berkode batang untuk barang, bets, dan aset. Pindai label (alat pemindai USB atau ketik kode) untuk mencari data, mencocokkan barang saat penerimaan, memilih bets saat pemakaian, dan menghitung saat opname | Seperti kasir minimarket: pindai, data langsung muncul, tidak salah ketik |
| **B. Usulan pemesanan ulang** | Aplikasi menandai barang yang stoknya sudah mencapai **titik pesan ulang** dan menghitung jumlah usulan sampai **stok maksimum**. Usulan disetujui, lalu menjadi pesanan | Seperti lampu bensin di mobil: menyala sebelum benar-benar habis, dengan jarak cukup untuk sampai ke pom bensin (waktu tunggu pemasok) |
| **C. Evaluasi pemasok** | Nilai pemasok per periode dihitung dari transaksi: ketepatan waktu, ketepatan jumlah, mutu barang, dan kesesuaian harga tagihan. Hasilnya kategori + rekomendasi yang disetujui | Seperti rapor pemasok, nilainya diambil dari catatan nyata, bukan perasaan |
| **D. Pemantauan suhu digital** | Pencatat suhu (sensor) **tiruan** di lemari pendingin dan ruang Gudang Farmasi mengirim bacaan tiap 30 menit. Bacaan di luar batas menjadi **penyimpangan** yang wajib ditindaklanjuti dan diverifikasi | Seperti termometer kulkas vaksin yang bisa "melapor sendiri" |
| **E. Integrasi aset** | Register aset (alat & peralatan fiktif) berlabel kode batang. Barang bertanda aset yang diterima dari pesanan otomatis menjadi aset, ditempatkan ke unit lewat mutasi, disusutkan per bulan, dan dihapus dengan persetujuan. Penyusutan yang ditetapkan menjadi bahan **lembar biaya U-05B** (dan jurnal di Langkah 24) | Aset itu seperti motor kantor: dibeli sekali, dipakai bertahun-tahun, nilainya turun sedikit tiap bulan |

## Pencocokan dengan teks dokumen Bu Arum

| Teks Bu Arum | Di SILAKES | Catatan |
|---|---|---|
| "Kode batang" | Label kode batang **Code 128** untuk barang (kode barang), bets (kode barang/nomor bets), dan aset (nomor aset). Halaman **Pindai Kode Batang** + kolom pindai di Penerimaan, Pemakaian, dan Stok Opname | Tafsiran: tanpa kamera (lihat *Tafsiran bawaan*) |
| "usulan pemesanan ulang" | Tab **Pemesanan ulang** di Perencanaan & Pengadaan: daftar barang yang mencapai titik pesan ulang + jumlah usulan, lalu **Susun usulan pemesanan ulang** (`RPU-`) → persetujuan → pesanan | ✅ Keputusan 1. Memakai alur rencana kebutuhan Tahap 2 (jenis rencana baru) |
| "evaluasi pemasok" | Menu **Evaluasi Pemasok**: lembar evaluasi `EVP-` per pemasok per periode, empat kriteria otomatis, nilai berbobot, kategori, rekomendasi, persetujuan | ✅ Keputusan 2 |
| "pemantauan suhu digital" | Menu **Pemantauan Suhu**: titik pantau + sensor tiruan + catatan manual, grafik, penyimpangan `PSU-` dengan tindak lanjut dan verifikasi, kartu suhu cetak | ✅ Keputusan 3. Sensor tiruan = respons palsu yang selalu sama (AGENT.md §2 butir 4), tidak ada perangkat sungguhan |
| "integrasi aset" | Menu **Aset & Penyusutan**: register aset `AST-`, aset otomatis dari penerimaan pesanan, mutasi `MTA-`, penghapusan `PHA-`, penyusutan bulanan `PSY-` → tombol **Tarik penyusutan** di lembar biaya U-05B | ✅ Keputusan 4 |
| Peran U-05C: "Petugas gudang atau farmasi, unit pemakai, pengadaan, keuangan, dan pemberi persetujuan." | **Tidak ada peran baru.** Pembagian tugas di *Peran dan hak akses* | Tafsiran bawaan 2 |
| Aliran **U-05C ke U-05B**: "Pesanan, penerimaan, dan tagihan terkait untuk pencocokan belanja. Catatan pemakaian mendukung perhitungan biaya unit." | Tagihan pemasok U-05B (hasil pencocokan harga C-1) menjadi kriteria **kesesuaian harga** di evaluasi pemasok; penyusutan aset bisa ditarik ke lembar biaya U-05B, sama seperti pemakaian barang dan lembur | Penyusutan sebagai biaya unit adalah perluasan wajar dari kalimat "perhitungan biaya unit" |
| Urutan pengembangan: "Tambahkan integrasi sandbox dan otomasi lanjutan setelah seluruh latihan inti dapat dijalankan." | Usulan pemesanan ulang otomatis dan sensor suhu tiruan termasuk "otomasi lanjutan". Sandbox eksternal tetap tidak dibangun | — |

## Keputusan user (29 Des 2026)

1. ✅ **Pemesanan ulang memakai titik pesan ulang.** Barang diusulkan bila stok layak + jumlah dalam proses ≤ titik pesan ulang; jumlah usulan = stok maksimum − (stok layak + jumlah dalam proses). Perlu isian baru **waktu tunggu pemasok** dan **stok maksimum**. Usulan disetujui Pemberi Persetujuan lalu menjadi pesanan lewat alur rencana kebutuhan yang sudah ada.
2. ✅ **Evaluasi pemasok dihitung otomatis dari transaksi.** Empat kriteria (waktu, jumlah, mutu, harga), nilai berbobot 0–100, kategori Baik/Cukup/Kurang. Petugas Pengadaan menambah catatan dan rekomendasi, Pemberi Persetujuan menyetujui.
3. ✅ **Suhu dari sensor tiruan + catatan manual.** Riwayat 7 hari dari paket data dan tombol **Ambil data sensor** sampai jam sekarang (hasilnya selalu sama). Penyimpangan wajib ditindaklanjuti. Jebakan: satu penyimpangan semalam di lemari pendingin.
4. ✅ **Integrasi aset sampai U-05B.** Register + label, aset otomatis dari penerimaan, mutasi, penyusutan garis lurus, penghapusan dengan persetujuan, penyusutan ditarik ke lembar biaya U-05B (jurnal menyusul di Langkah 24). Pemeliharaan dan kalibrasi aset **tidak** dibuat.

## Tafsiran bawaan (bisa dikoreksi user)

1. **Kode batang tanpa kamera.** Pemindaian lewat kolom isian: alat pemindai USB bekerja seperti papan ketik (mengetik kode lalu Enter), dan kode juga bisa diketik manual. Komputer lab belum tentu punya pemindai, jadi label contoh di layar bisa diklik untuk mensimulasikan pindai. Pemindaian lewat kamera tidak dibangun (dukungan peramban di Windows belum merata).
2. **Tanpa peran baru**, mengikuti daftar peran di teks: aset dipegang **Petugas Gudang Umum**, pemantauan suhu oleh **Petugas Gudang Farmasi**, pemesanan ulang dan evaluasi pemasok oleh **Petugas Pengadaan**, penetapan penyusutan oleh **Bagian Keuangan**, semua persetujuan oleh **Pemberi Persetujuan**.

## Peran dan hak akses

| Peran simulasi | Tambahan kewenangan |
|---|---|
| **Petugas Gudang Farmasi** `pharmacy_warehouse` | Catat suhu manual, ambil data sensor, dan tangani penyimpangan di titik pantau Gudang Farmasi (termasuk menahan bets terdampak). Cetak label barang & bets Farmasi/BMHP. Pindai di penerimaan & opname gudangnya |
| **Petugas Gudang Umum** `general_warehouse` | **Kelola aset**: ubah data aset, tempatkan/mutasi, ajukan penghapusan, cetak label aset. Terima barang aset dari pesanan (Gudang Umum). Cetak label barang & bets Umum |
| **Unit Pemakai** `requesting_unit` | Pindai bets saat mencatat pemakaian dan saat opname di unitnya. Melihat aset di unitnya |
| **Petugas Pengadaan** `procurement` | Susun usulan pemesanan ulang; isi waktu tunggu pemasok; isi tanggal janji datang di pesanan; susun evaluasi pemasok (catatan + rekomendasi) |
| **Pemberi Persetujuan** `approver` | Setujui/tolak usulan pemesanan ulang, evaluasi pemasok, verifikasi penanganan penyimpangan suhu, dan penghapusan aset |
| **Bagian Keuangan** `finance_officer` | **Tetapkan penyusutan bulanan**; melihat evaluasi pemasok dan register aset (nilai buku) |
| **Pimpinan** `executive` | Tetap hanya Dasbor Persediaan; dasbor mendapat ringkasan baru (penyimpangan suhu terbuka, nilai buku aset) |
| Dosen pengampu | Membaca semua halaman |

Izin baru (enum `SimAbility`): `manage_assets` (Gudang Umum), `monitor_temperature` (Gudang Farmasi; dipakai sesuai jenis lokasi titik pantau), `manage_supplier_evaluations` (Pengadaan), `post_depreciation` (Bagian Keuangan). Pemesanan ulang memakai `manage_procurement`, semua persetujuan memakai `approve_logistics`. Semua peran logistik + Bagian Keuangan bisa **melihat** halaman baru (izin `view_stock`).

## Aturan perhitungan

### B. Titik pesan ulang (✅ Keputusan 1)

- **Stok layak** = definisi Tahap 2 (semua gudang dan unit, tanpa karantina dan bets kedaluwarsa).
- **Dalam proses** = sisa pesanan terbuka (dipesan − lolos diterima, pesanan belum ditutup) + jumlah di rencana kebutuhan/pemesanan ulang berstatus *diajukan* atau *disetujui* yang belum dijadikan pesanan. Tujuannya agar barang tidak dipesan dua kali.
- **Pemakaian rata-rata per hari** = pemakaian di semua unit dalam **30 hari terakhir** ÷ 30 (tafsiran: jendela 30 hari, sama dengan kebiasaan "konsumsi bulanan").
- **Titik pesan ulang (TPU)** = stok minimum + pemakaian rata-rata per hari × waktu tunggu pemasok utama (hari), **dibulatkan ke atas**.
- Barang **diusulkan** bila stok layak + dalam proses ≤ TPU.
- **Jumlah usulan** = stok maksimum − (stok layak + dalam proses), minimal 0. Petugas Pengadaan boleh mengubahnya dengan **alasan wajib** (aturan yang sama dengan rencana kebutuhan Tahap 2).
- Barang tanpa stok maksimum tidak dihitung dan ditandai "stok maksimum belum diisi". Barang aset tidak ikut.
- Contoh (dijadikan test): stok minimum 40, stok maksimum 100, pemakaian 30 hari 6 (0,2 per hari), waktu tunggu 5 hari → TPU = ⌈40 + 1⌉ = **41**; stok layak 21, dalam proses 0 → 21 ≤ 41 → usulan 100 − 21 = **79**. Angka ini sama dengan cairan infus di paket data (lihat *Paket data*).

### C. Evaluasi pemasok (✅ Keputusan 2)

Periode dipilih bebas (bawaan **90 hari terakhir**). Kriteria dihitung per pemasok:

| Kode | Kriteria | Rumus | Bobot |
|---|---|---|---|
| **E-1** | Ketepatan waktu | bukti penerimaan yang datang ≤ **tanggal janji datang** pesanannya ÷ semua bukti penerimaan pemasok itu dalam periode | 30 |
| **E-2** | Ketepatan jumlah | Σ jumlah datang (paling banyak sebesar jumlah dipesan per baris) ÷ Σ jumlah dipesan, untuk pesanan yang tanggal janjinya dalam periode **dan** sudah selesai, ditutup, atau tanggal janjinya sudah lewat | 25 |
| **E-3** | Mutu barang | Σ jumlah lolos ÷ Σ jumlah datang pada bukti penerimaan dalam periode | 30 |
| **E-4** | Kesesuaian harga | baris tagihan pemasok (U-05B) yang lolos pencocokan harga **C-1** ÷ semua baris tagihan pemasok itu dalam periode | 15 |

- **Nilai** = Σ (persentase × bobot) ÷ Σ bobot kriteria yang punya data. **Kriteria tanpa data tidak ikut dihitung** dan bobotnya dibagi ke kriteria lain secara proporsional (misalnya ruang yang tidak mempraktikkan U-05B tidak punya tagihan pemasok).
- **Kategori**: Baik ≥ 85 · Cukup 70 sampai < 85 · Kurang < 70 (tafsiran).
- **Saran rekomendasi** dari kategori: Baik → *Lanjutkan kerja sama* · Cukup → *Pembinaan pemasok* · Kurang → *Pertimbangkan pemasok lain*. Rekomendasi lain boleh dipilih dengan alasan.
- Lembar evaluasi bisa **dihitung ulang** selama draf, lalu **angkanya dibekukan saat diajukan**. Penarikan bets oleh pemasok dalam periode ditampilkan sebagai informasi (tidak dinilai).
- Bobot dan batas kategori disimpan di paket data (`supplier_evaluation`), jadi dosen bisa menggantinya tanpa mengubah kode.

### D. Suhu penyimpanan (✅ Keputusan 3)

- **Titik pantau** terpasang di satu lokasi stok, punya batas bawah–atas (mis. lemari pendingin 2–8 °C, ruang simpan 15–25 °C) dan **kondisi simpan** yang dilayaninya. Barang mendapat isian kondisi simpan: *suhu ruang* atau *dingin 2–8 °C*. **Bets terdampak** = bets bersaldo di lokasi titik itu yang kondisi simpan barangnya sama dengan titik itu.
- **Sensor tiruan** (`MockTemperatureSensor`, di balik antarmuka `TemperatureSensor`, pola sama dengan penerima pertukaran data tiruan U-03) menghasilkan bacaan tiap 30 menit dari rumus tetap (pola harian + variasi kecil dari nilai acak tetap) ditambah **kejadian** yang ditulis di paket data. Bacaan yang sama selalu keluar untuk jam yang sama. **Ambil data sensor** mengisi bacaan dari bacaan terakhir sampai jam sekarang (paling jauh 7 hari ke belakang).
- **Catatan manual** (petugas, jam, suhu, catatan) tetap bisa diisi, misalnya pemeriksaan pagi dan sore atau saat sensor dianggap mati.
- **Penyimpangan** = rangkaian bacaan berurutan di luar batas pada satu titik. Mulai = bacaan pertama di luar batas; selesai = bacaan pertama yang kembali normal (bila belum ada, status *masih berlangsung*). Disimpan: suhu tertinggi/terendah, lama penyimpangan, dan daftar bets terdampak saat terdeteksi. Satu bacaan manual di luar batas tanpa bacaan sesudahnya → lama "belum diketahui".
- **Tindak lanjut** (Petugas Gudang Farmasi): dugaan penyebab, tindakan segera, dan keputusan **per bets terdampak**: *tahan* (membuat stok tertahan baru dengan penyebab baru **Suhu menyimpang**, lewat aturan tahan stok Tahap 2) atau *tetap dipakai* dengan alasan. Lalu **verifikasi** oleh Pemberi Persetujuan (setujui atau kembalikan).
- Aplikasi **tidak memutuskan** apakah barang masih layak. Paket data memberi catatan *data stabilitas fiktif* per barang (mis. "tidak boleh di atas 8 °C lebih dari 2 jam"), dan mahasiswa yang memutuskan. Ini keputusan administrasi logistik, bukan keputusan klinis.

### E. Aset dan penyusutan (✅ Keputusan 4)

- **Barang aset**: barang dengan tanda *aset* (+ kelompok aset, umur manfaat bulan, nilai sisa bawaan). Barang aset tidak punya stok minimum/maksimum, tidak masuk kartu stok, dan tidak ikut rencana kebutuhan maupun pemesanan ulang.
- **Dari penerimaan**: jumlah lolos N untuk barang aset → **N aset** (`AST-`), satu per unit barang, berstatus *di gudang* di Gudang Umum. Harga perolehan = harga satuan pesanan, tanggal perolehan = tanggal penerimaan. Tanpa bets dan kedaluwarsa.
- **Mutasi** (`MTA-`): penempatan dari gudang ke unit (status *dipakai*), pindah antarunit, atau kembali ke gudang. Ada berita acara serah terima aset.
- **Penyusutan garis lurus**: per bulan = (harga perolehan − nilai sisa) ÷ umur manfaat (bulan). **Mulai bulan berikutnya setelah bulan perolehan** dan dihitung penuh per bulan (tafsiran penyederhanaan). Berhenti saat nilai buku = nilai sisa atau setelah bulan penghapusan. Akumulasi dan nilai buku dihitung dari jadwal ini.
- **Penetapan penyusutan bulanan** (`PSY-2026-11`, Bagian Keuangan): hanya untuk bulan yang sudah lewat, satu kali per bulan. Baris per aset dibekukan: penyusutan bulan itu, akumulasi, nilai buku, dan **pusat biaya** (dari lokasi aset saat ditetapkan, lewat pemasangan lokasi → pusat biaya U-05B). Penetapan inilah yang dipakai lembar biaya dan nanti jurnal.
- **Penghapusan** (`PHA-`): Petugas Gudang Umum mengajukan dengan alasan (*rusak berat*, *hilang*, *usang*), Pemberi Persetujuan menyetujui/menolak. Nilai buku saat dihapus dibekukan, status aset *dihapus*.
- **Lembar biaya U-05B**: tombol **Tarik penyusutan (U-05C)** menambah baris biaya langsung sebesar jumlah penyusutan yang ditetapkan untuk pusat biaya dan bulan lembar itu (pola sama dengan *Tarik lembur*).

### A. Format kode batang

- Barang: kode barang, mis. `BHP-001`. Bets: `kode barang/nomor bets`, mis. `BHP-001/KSA-2702B`. Aset: nomor aset, mis. `AST-0004`.
- Simbol **Code 128** (SVG) dari pustaka PHP kecil berlisensi MIT, ditambahkan lewat Composer saat 22-2.
- **Pembaca kode** (`BarcodeResolver`) mencari di ruang simulasi yang aktif: aset dulu, lalu bets (bila ada `/`), lalu barang. Kode yang tidak dikenal → pesan "kode tidak ditemukan di ruang ini".
- Pemakaian kode di halaman:
  - **Penerimaan**: pindai kode barang → baris pesanan barang itu disorot. Bila barang tidak ada di pesanan, muncul peringatan, sesuai teks Tahap 2 "cocokkan barang dengan pesanan".
  - **Pemakaian di unit**: pindai label bets → barang terisi. Bila bets itu bukan bets yang akan diambil menurut FEFO/FIFO, muncul peringatan dengan nomor bets yang seharusnya dipakai.
  - **Stok opname**: setiap pindai menambah hitungan fisik bets itu 1 satuan dasar, atau 1 kemasan bila dipilih.
  - **Pindai Kode Batang**: menampilkan data barang (saldo per lokasi), bets (lokasi, saldo, kedaluwarsa, tertahan, penarikan), atau aset (lokasi, kondisi, nilai buku).
- Setiap lembar label memuat label simulasi di atas dan bawah halaman, dan setiap stiker memuat tulisan kecil "SIMULASI".

## Tabel baru dan kolom tambahan

> Semua tabel punya `sim_workspace_id` (tidak digambar), ikut diarsipkan, di-reset, dan dicadangkan. Status/jenis disimpan sebagai string + enum PHP.

**Kolom tambahan** di tabel yang sudah ada:

| Tabel | Kolom | Kegunaan |
|---|---|---|
| `sim_suppliers` | `lead_time_days` (int) | Waktu tunggu pemasok (B) dan tanggal janji bawaan |
| `sim_items` | `max_stock` (int, nullable) | Stok maksimum (B) |
| `sim_items` | `storage_condition` (`room` \| `cold`) | Kondisi simpan (D) |
| `sim_items` | `stability_note` (string, nullable) | Catatan data stabilitas fiktif (D) |
| `sim_items` | `is_asset`, `asset_group`, `useful_life_months`, `residual_value` | Barang aset dan nilai bawaan aset (E) |
| `sim_purchase_orders` | `expected_at` (date) | Tanggal janji datang (C). Bawaan = tanggal pesan + waktu tunggu pemasok; bisa diubah |
| `sim_procurement_plans` | `kind` (`monthly` \| `reorder`) | Jenis rencana (B); aturan "satu rencana per bulan" hanya untuk `monthly` |
| `sim_stock_holds` | penyebab baru `temperature` | Tahan stok karena suhu menyimpang (D) |

```mermaid
erDiagram
    sim_suppliers ||--o{ sim_supplier_evaluations : "dievaluasi"
    sim_stock_locations ||--o{ sim_temperature_points : "lokasi"
    sim_temperature_points ||--o{ sim_temperature_readings : ""
    sim_temperature_points ||--o{ sim_temperature_excursions : ""
    sim_items ||--o{ sim_assets : "barang aset"
    sim_goods_receipt_lines ||--o{ sim_assets : "asal perolehan"
    sim_stock_locations ||--o{ sim_assets : "lokasi aset"
    sim_assets ||--o{ sim_asset_movements : "mutasi"
    sim_assets ||--o{ sim_asset_disposals : "penghapusan"
    sim_depreciation_runs ||--o{ sim_asset_depreciations : ""
    sim_assets ||--o{ sim_asset_depreciations : ""

    sim_supplier_evaluations {
        string evaluation_number UK "EVP-0001"
        bigint sim_supplier_id FK
        date period_start
        date period_end
        json criteria "E-1..E-4: pembilang, penyebut, persen, bobot, ikut dihitung"
        decimal score "0-100"
        string category "good | fair | poor"
        string recommendation "continue | coach | replace"
        text recommendation_reason "wajib bila beda dari saran"
        text notes
        string status "draft | submitted | approved | rejected"
        bigint prepared_by FK
        bigint decided_by FK
        text decision_note
    }
    sim_temperature_points {
        string code UK "LP-GF"
        string name "Lemari pendingin Gudang Farmasi"
        bigint sim_stock_location_id FK
        bigint sim_asset_id FK "alat yang dipantau, nullable"
        string device_code "SNS-GF-01 (fiktif)"
        string storage_condition "room | cold"
        decimal min_temp
        decimal max_temp
        int interval_minutes "30"
    }
    sim_temperature_readings {
        bigint sim_temperature_point_id FK
        datetime read_at
        decimal temperature "satu desimal"
        string source "sensor | manual"
        bigint recorded_by FK "manual"
        string note
    }
    sim_temperature_excursions {
        string excursion_number UK "PSU-0001"
        bigint sim_temperature_point_id FK
        datetime started_at
        datetime ended_at "null = masih berlangsung"
        decimal peak_temp
        int duration_minutes
        json affected_batches "dibekukan saat terdeteksi"
        text suspected_cause
        text immediate_action
        json batch_decisions "per bets: hold | keep + alasan + nomor TTH"
        string status "open | handled | verified"
        bigint handled_by FK
        bigint verified_by FK
        text verification_note
    }
    sim_assets {
        string asset_number UK "AST-0001 (= kode batang)"
        bigint sim_item_id FK
        string name
        string asset_group "medical | office | furniture"
        string serial_number "fiktif, nullable"
        bigint sim_stock_location_id FK "lokasi sekarang"
        bigint sim_goods_receipt_line_id FK "nullable (aset awal paket)"
        date acquired_on
        decimal acquisition_cost
        int useful_life_months
        decimal residual_value
        string condition "good | minor_damage | major_damage"
        string status "in_storage | in_use | disposed"
    }
    sim_asset_movements {
        string movement_number UK "MTA-0001"
        bigint sim_asset_id FK
        bigint from_location_id FK
        bigint to_location_id FK
        datetime moved_at
        string reason
        bigint moved_by FK
    }
    sim_asset_disposals {
        string disposal_number UK "PHA-0001"
        bigint sim_asset_id FK
        string reason "major_damage | lost | obsolete"
        text explanation
        decimal book_value "dibekukan saat disetujui"
        string status "submitted | approved | rejected"
        bigint requested_by FK
        bigint decided_by FK
        text decision_note
    }
    sim_depreciation_runs {
        string run_number UK "PSY-2026-11"
        date period "bulan"
        decimal total
        bigint posted_by FK
        datetime posted_at
    }
    sim_asset_depreciations {
        bigint sim_depreciation_run_id FK
        bigint sim_asset_id FK
        bigint sim_cost_center_id FK "dari lokasi aset saat ditetapkan"
        decimal amount
        decimal accumulated
        decimal book_value
    }
```

Nomor baru per ruang lewat `SimNumberGenerator`: `RPU-` (usulan pemesanan ulang), `EVP-`, `PSU-`, `AST-`, `MTA-`, `PHA-`, `PSY-tahun-bulan`.

## Paket data (tambahan, RSU Sehat Bersama)

Semua angka **buatan sendiri** (teks Bu Arum tidak memberi kasus).

- **Waktu tunggu pemasok**: PT Medika Sejahtera Fiktif 5 hari, CV Alkes Nusantara Fiktif 7 hari, Toko Alat Tulis Simulasi 3 hari. `PO-0001` dan `PO-0002` mendapat tanggal janji (pesan + waktu tunggu), jadi penerimaan saat praktik tepat waktu.
- **Stok maksimum** untuk semua barang persediaan. Cairan infus: minimum 40, maksimum 100.
- **Riwayat pesanan** sebelum saldo awal kartu stok (45–85 hari lalu): `PO-H001` sampai `PO-H010` + bukti penerimaan `PNR-H001` dan seterusnya. Awalan `H` menandai **dokumen riwayat sebelum saldo awal**. Dokumen ini tidak menambah baris kartu stok karena sudah tercakup di saldo awal, tetapi menjadi bahan evaluasi pemasok. Tanggal penerimaannya disamakan dengan tanggal masuk bets di paket.
  - **CV Alkes Nusantara Fiktif** (5 pesanan): satu datang **terlambat 3 hari**; satu kiriman spuit 150 dengan **19 ditolak** (kemasan sobek); satu pesanan sarung tangan 200 hanya datang **150**, sisanya ditutup. Bets sarung tangan yang nanti ditarik (`SRT-2603R`) juga berasal dari pemasok ini.
  - **PT Medika Sejahtera Fiktif** (3 pesanan): semua tepat waktu, lengkap, lolos.
  - **Toko Alat Tulis Simulasi** (2 pesanan): satu terlambat 2 hari, lengkap, lolos.
- **Barang dingin baru**: *Reagen kimia klinik kit (simulasi)*, kondisi simpan 2–8 °C, satu bets di Gudang Farmasi (6 kit), catatan stabilitas fiktif "tidak boleh di atas 8 °C lebih dari 2 jam".
- **Titik pantau**: *Lemari pendingin Gudang Farmasi* (2–8 °C, terhubung ke aset lemari pendingin) dan *Ruang simpan Gudang Farmasi* (15–25 °C). Riwayat bacaan 7 hari, setiap 30 menit.
- **Jebakan `temperature_excursion`**: dua malam sebelum ruang dimuat, lemari pendingin naik di atas 8 °C dari **22.00 sampai 01.30** (7 bacaan, tertinggi **11,2 °C**, lama **3 jam 30 menit**). Penyimpangan `PSU-0001` sudah terdeteksi dan berstatus *terbuka*. Diharapkan: ditangani, bets reagen **ditahan** (lebih dari 2 jam), lalu diverifikasi.
- **Barang aset** (Gudang Umum): *Kursi roda standar*, *Tensimeter digital*. **`PO-0003`** ke CV Alkes Nusantara Fiktif: kursi roda **2 unit × Rp1.500.000**, status dipesan. Pemasangan akun baru: *1.3.01 Aset tetap – peralatan*, *1.3.02 Akumulasi penyusutan*, *5.2.04 Beban penyusutan*, *5.3.01 Belanja modal peralatan* + baris anggaran belanja modal di anggaran Bagian Umum (supaya komitmen `PO-0003` punya pagu).
- **Aset awal** (9 aset, diperoleh 10–50 bulan lalu), penyusutan per bulan:

  | Aset | Lokasi | Harga perolehan | Umur | Nilai sisa | Per bulan |
  |---|---|---|---|---|---|
  | Tensimeter digital | IGD | Rp1.200.000 | 60 bln | 0 | Rp20.000 |
  | Kursi roda standar | IGD | Rp1.500.000 | 60 bln | 0 | Rp25.000 |
  | Tempat tidur pasien manual | Bangsal Melati | Rp6.000.000 | 96 bln | 0 | Rp62.500 |
  | Lemari pendingin farmasi | Gudang Farmasi | Rp9.000.000 | 60 bln | Rp600.000 | Rp140.000 |
  | Komputer meja | Unit Rekam Medis | Rp7.200.000 | 48 bln | 0 | Rp150.000 |
  | Printer | Unit Rekam Medis | Rp2.400.000 | 48 bln | 0 | Rp50.000 |
  | Lemari arsip besi | Unit Rekam Medis | Rp3.600.000 | 96 bln | 0 | Rp37.500 |
  | Timbangan badan digital | Poli Umum | Rp960.000 | 48 bln | 0 | Rp20.000 |
  | Meja kerja | Gudang Umum | Rp1.800.000 | 96 bln | 0 | Rp18.750 |

  Total penyusutan satu bulan = **Rp523.750**. Per pusat biaya: IGD Rp45.000 · Rawat Inap Rp62.500 · Instalasi Farmasi Rp140.000 · Rekam Medis Rp237.500 · Poli Umum Rp20.000 · Bagian Umum Rp18.750.
- **Jebakan `damaged_asset`**: *Printer* di Unit Rekam Medis berkondisi **rusak berat** tetapi masih tercatat dipakai. Diharapkan: diajukan penghapusan (rusak berat) dan disetujui.

## Bukti praktik buatan sendiri → kunci jawaban dosen

| Kode kunci | Yang diharapkan | Pelaku |
|---|---|---|
| `reorder_plan` | Cairan infus masuk **usulan pemesanan ulang yang disetujui**, jumlah > 0 (di paket: TPU 41, usulan **79**) | Pengadaan + Pemberi Persetujuan |
| `supplier_evaluation` | Evaluasi **CV Alkes Nusantara Fiktif** periode 90 hari disetujui dengan rekomendasi. Dari riwayat paket: waktu **80%**, jumlah **95%**, mutu **98%** → tanpa tagihan **90,76 (Baik)**; bila tagihan ANF/INV/0417 (jebakan harga U-05B) sudah didaftarkan, harga **50%** → **84,65 (Cukup)**. Dosen membandingkan angka beku dengan hitung ulang pada tanggal yang sama | Pengadaan + Pemberi Persetujuan |
| `trap.temperature_excursion` | `PSU-0001` ditangani dan **diverifikasi**, bets reagen **ditahan** dengan penyebab suhu menyimpang | Gudang Farmasi + Pemberi Persetujuan |
| `asset_receipt` | `PO-0003` diterima → **2 aset** kursi roda terbentuk dan **ditempatkan** ke unit lewat mutasi | Gudang Umum |
| `trap.damaged_asset` | Printer rusak berat **dihapus** (penghapusan disetujui) | Gudang Umum + Pemberi Persetujuan |
| `depreciation_posted` | Penyusutan **bulan lalu** ditetapkan, total **Rp523.750**. Contoh rumus: tensimeter Rp1.200.000 ÷ 60 = **Rp20.000/bulan** | Bagian Keuangan |

Kode batang tidak punya baris kunci jawaban karena ia alat bantu, bukan keluaran. Baris kunci memakai saringan unit + peran dari Langkah 21 (unit rinci U-05C).

## Tambahan di luar teks (disebut terang-terangan)

| Tambahan | Alasan |
|---|---|
| Dokumen **riwayat pesanan & penerimaan** (`PO-H…`, `PNR-H…`) di paket data | Evaluasi pemasok perlu riwayat. Tanpa riwayat, nilai hanya berasal dari satu-dua transaksi saat praktik |
| **Tanggal janji datang** di pesanan | Tanpa tanggal janji, ketepatan waktu tidak bisa dihitung |
| **Barang dingin** (reagen) dan **catatan stabilitas fiktif** | Supaya penyimpangan suhu punya barang terdampak dan dasar keputusan yang bisa diperiksa |
| Titik pantau terhubung ke **aset** lemari pendingin | Menunjukkan integrasi aset dengan pemantauan suhu (data yang sama dipakai ulang) |
| Penyebab tahan stok baru **Suhu menyimpang** | Tiga penyebab Tahap 2 (rusak, kedaluwarsa, ditarik) tidak menggambarkan kasus suhu |
| Kartu **Hasil kerja**: "Usulan pemesanan ulang disetujui", "Evaluasi pemasok disetujui", "Penyimpangan suhu diverifikasi", "Aset ditempatkan", "Penyusutan ditetapkan" (semua U-05C) | Pola yang sama dengan unit lain |
| Ringkasan baru di **Dasbor Persediaan**: barang mencapai titik pesan ulang, penyimpangan suhu terbuka, jumlah & nilai buku aset | Pimpinan hanya membuka dasbor; ringkasan ini membuat fitur baru terlihat olehnya |

## Halaman

Menu baru ditambahkan **setelah delapan menu Tahap 2**, mengikuti urutan nama fitur di teks Bu Arum:

| Menu | Isi | Bisa mengubah |
|---|---|---|
| **Pindai Kode Batang** (`logistik/pindai`) | Kolom pindai + hasil (barang/bets/aset), label contoh yang bisa diklik, tautan cetak label | — (cari) |
| *Perencanaan & Pengadaan* → tab baru **Pemesanan ulang** | Daftar barang ≤ TPU dengan rincian rumus per baris, **Susun usulan pemesanan ulang**, daftar usulan `RPU-`. Detail usulan memakai halaman rencana yang sudah ada (ajukan, setujui, buat pesanan) | Pengadaan, Pemberi Persetujuan |
| **Evaluasi Pemasok** (`logistik/evaluasi-pemasok`, detail `/{id}`) | Daftar evaluasi, susun evaluasi (pemasok + periode), rincian E-1–E-4 dengan daftar transaksi asal angka, catatan, rekomendasi, ajukan → setujui/tolak; cetak lembar evaluasi | Pengadaan, Pemberi Persetujuan |
| **Pemantauan Suhu** (`logistik/suhu`) | Kartu per titik (bacaan terakhir, status), grafik 24 jam/7 hari dengan pita batas, **Ambil data sensor**, catatan manual, tab Penyimpangan (detail `logistik/suhu/penyimpangan/{id}`: bets terdampak, tindak lanjut, verifikasi); cetak **kartu suhu** per titik per bulan dan laporan penyimpangan | Gudang Farmasi, Pemberi Persetujuan |
| **Aset & Penyusutan** (`logistik/aset`, detail `/{id}`) | Tab Register (saringan lokasi/kelompok/status, nilai buku), Mutasi, Penghapusan, **Penyusutan** (pratinjau per bulan + **Tetapkan penyusutan**); cetak label aset, berita acara serah terima, berita acara penghapusan, daftar penyusutan (+ `.xlsx`/`.csv`) | Gudang Umum, Pemberi Persetujuan, Bagian Keuangan (penyusutan) |

Perubahan di halaman lama:
- **Data Barang & Pemasok**: isian baru (stok maksimum, kondisi simpan, catatan stabilitas, tanda aset, waktu tunggu pemasok), tombol **Cetak label barang**.
- **Stok**: kartu peringatan "Mencapai titik pesan ulang" dan tombol **Cetak label bets**.
- **Penerimaan, Pemakaian, Stok Opname**: kolom pindai.
- **Penerimaan**: barang aset tidak meminta bets/kedaluwarsa, dan bukti penerimaan mencantumkan nomor aset yang terbentuk.
- **Pesanan**: tanggal janji datang.
- **Lembar biaya U-05B**: tombol **Tarik penyusutan (U-05C)**.
- **Retur & Penarikan**: penyebab **Suhu menyimpang**.

Semua layar memakai layout simulasi (banner). Semua cetak, label, dan ekspor memuat `DATA SIMULASI – BUKAN DATA PASIEN NYATA`. Jejak aktivitas (log `sim`): usulan & keputusan pemesanan ulang, evaluasi & keputusan, ambil data sensor, catatan manual, penanganan & verifikasi penyimpangan, aset terbentuk, mutasi, penghapusan, penetapan penyusutan.

## Yang sengaja **tidak** dibuat

- Pemindaian lewat kamera, RFID, dan simbol GS1 (DataMatrix/GS1-128).
- Perangkat sensor sungguhan, IoT, dan notifikasi surel/WhatsApp. Peringatan hanya tampil di aplikasi.
- EOQ dan biaya simpan/biaya pesan (keputusan 1).
- Penilaian pemasok manual skala 1–5 dan kuesioner (keputusan 2).
- Pemeliharaan dan kalibrasi aset (keputusan 4; pemeliharaan alat lab pilar C tetap terpisah karena itu alat lab sungguhan, bukan aset fiktif).
- Revaluasi aset, metode saldo menurun, dan penyusutan sebagian bulan.
- Jurnal penyusutan dan buku besar: menyusul di **Langkah 24** (U-05B pengembangan), memakai `sim_depreciation_runs` ini.
- Logistik Puskesmas.

## Uji (Pest) yang harus lolos

- **Titik pesan ulang**: contoh 41 / **79**; dalam proses (sisa pesanan + rencana diajukan/disetujui) mencegah usulan ganda; barang tanpa stok maksimum dan barang aset dilewati; usulan → setujui → pesanan; alasan wajib bila jumlah diubah; rencana bulanan tetap satu per bulan.
- **Evaluasi pemasok**: riwayat paket CV Alkes → 80 / 95 / 98 → **90,76 Baik**; dengan tagihan ANF/INV/0417 terdaftar → harga 50 → **84,65 Cukup**; kriteria tanpa data tidak dihitung; angka beku saat diajukan; rekomendasi beda dari saran wajib beralasan; penerimaan terlambat menurunkan E-1.
- **Kode batang**: barang, bets, dan aset dikenali di ruangnya; kode ruang lain tidak dikenali; peringatan barang di luar pesanan dan bets bukan urutan FEFO; pindai di opname menambah hitungan.
- **Suhu**: sensor tiruan memberi bacaan yang sama untuk jam yang sama; ambil data sensor tidak menggandakan bacaan; penyimpangan paket = 22.00–01.30, tertinggi 11,2 °C, 210 menit; bacaan manual di luar batas membuat penyimpangan; tindak lanjut "tahan" membuat stok tertahan penyebab suhu; verifikasi hanya oleh Pemberi Persetujuan.
- **Aset**: terima `PO-0003` → 2 aset dengan harga & tanggal perolehan benar, tanpa kartu stok; mutasi mengubah lokasi + status; penyusutan Rp20.000/bulan mulai bulan berikutnya; nilai buku tidak turun di bawah nilai sisa; penghapusan menghentikan penyusutan; penetapan bulan lalu = **Rp523.750** dengan pusat biaya benar; tidak bisa ditetapkan dua kali atau untuk bulan berjalan; lembar biaya menarik penyusutan per pusat biaya.
- **Hak akses**: Gudang Umum mengelola aset, Gudang Farmasi tidak; Gudang Farmasi menangani suhu, Gudang Umum tidak; hanya Bagian Keuangan menetapkan penyusutan; yang mengajukan tidak menyetujui sendiri kecuali memegang peran Pemberi Persetujuan; peran U-01 tidak bisa membuka; Pimpinan hanya dasbor; dosen hanya membaca.
- **Paket data**: kartu stok tetap konsisten, bukti praktik Tahap 2 (90/35) tetap lolos, isolasi kelompok, arsip, reset, dan cadangan memulihkan semua tabel baru.

## Catatan pembangunan 22-2 (backend pemesanan ulang, evaluasi pemasok, kode batang)

- **Kolom & tabel** (migrasi `2026_12_29_000600`): `sim_suppliers.lead_time_days` (bawaan 7), `sim_items.max_stock`, `sim_purchase_orders.expected_at` + `is_history`, `sim_procurement_plans.kind` (`monthly`/`reorder`), baris rencana `in_process`/`lead_time_days`/`reorder_point`/`max_stock` (angka saat disusun), tabel `sim_supplier_evaluations` (`EVP-`, kriteria + sumber disimpan sebagai JSON).
- **Pemesanan ulang**: `ReorderPlanner` (TPU = stok minimum + ⌈pemakaian 30 hari × waktu tunggu ÷ 30⌉; dalam proses = sisa pesanan terbuka non-riwayat + baris rencana diajukan/disetujui yang belum dipesan) + `ReorderFigures`. Action `PrepareReorderPlan` (izin `manage_procurement`, satu usulan draf pada satu waktu, ditolak bila tidak ada barang yang mencapai TPU). Usulan memakai alur rencana kebutuhan yang sama: `ReviseProcurementPlan` (hitung ulang mengikuti jenis rencana), `DecideProcurementPlan`, `CreatePurchaseOrder`. Rencana bulanan tetap satu per bulan dan tidak terganggu usulan `RPU-`.
- **Tanggal janji datang**: `CreatePurchaseOrder` menerima tanggal janji (bawaan hari ini + waktu tunggu pemasok; antara hari ini dan satu tahun ke depan). Pesanan paket `PO-0001`/`PO-0002` diberi tanggal janji = tanggal pesan + waktu tunggu.
- **Evaluasi pemasok**: `SupplierEvaluator` (E-1–E-4 + daftar dokumen sumber tiap kriteria), `SupplierEvaluationSettings` (bobot, batas, periode bawaan dari paket `supplier_evaluation`), action `PrepareSupplierEvaluation` (periode sah: awal ≤ akhir ≤ hari ini, paling panjang 1 tahun; satu evaluasi terbuka per pemasok), `ReviseSupplierEvaluation` (catatan + rekomendasi; rekomendasi beda dari saran wajib beralasan; hitung ulang; ajukan = hitung sekali lagi lalu beku; nilai kosong tidak bisa diajukan), `DecideSupplierEvaluation` (Pemberi Persetujuan, tolak wajib alasan ≥ 5 karakter). Izin baru `manage_supplier_evaluations` (Petugas Pengadaan). Rekomendasi yang belum diubah petugas ikut saran kategori terbaru saat dihitung ulang.
- **Riwayat paket**: `purchase_order_history` (PO-H001–H010 + PNR-H001–H010) ditulis apa adanya dengan `is_history = true`, tanpa baris kartu stok (sudah tercakup saldo awal), tanggal penerimaan = tanggal masuk bets. Riwayat **dikeluarkan** dari komitmen & tahun anggaran (`BudgetReport`, `FinanceDataCopier`), pilihan pesanan di Belanja & Utang Pemasok, dan `RecordSupplierInvoice` (ditolak). Penerimaan/penutupan otomatis tertolak karena statusnya selesai/ditutup. Hasil kerja tidak terpengaruh (dihitung dari jejak aktivitas).
- **Kode batang**: `picqer/php-barcode-generator` ^3.4; `App\Support\Barcode::svg()` (Code 128 SVG sebaris, `aria-label`, tanpa deklarasi XML); `BarcodeResolver` (kode barang, kode bets `KODE/BETS`, dirapikan: spasi/karakter kendali dibuang, huruf besar; hanya ruang aktif) + `BarcodeMatch`; `SimItem::barcode()`, `SimStockBatch::barcode()`. Kode aset menyusul di 22-4.
- **Kunci jawaban** (`expected_results['U-05C']`): `reorder` (FRM-002: TPU 41, stok 21, usulan 79) dan `supplier_evaluation` (SUP-02: 80/95/98 → 90,76 Baik; dengan ANF/INV/0417 → E-4 50% → 84,65 Cukup). Baris lembar penilaian dibuat di 22-5. Angka pemasok lain dari riwayat: SUP-01 = 100 (Baik), SUP-03 = E-1 50% → 82,35 (Cukup).
- **Untuk 22-3/22-4**: daftar pesanan & penerimaan perlu tanda *Riwayat* untuk PO-H…/PNR-H…; informasi penarikan bets dalam periode evaluasi (tidak dinilai) ditampilkan di layar; aturan "barang aset tidak ikut pemesanan ulang" dipasang bersama kategori aset di 22-4.
- **Uji**: `ReorderSupplierTest` (13) + `BarcodeTest` (3); `LogisticsDatasetTest` & `ModelTablesTest` (130) disesuaikan.

## Catatan pembangunan 22-3 (tampilan pemesanan ulang, evaluasi pemasok, kode batang)

- **Menu**: **Pindai Kode Batang** (`logistik/pindai`) dan **Evaluasi Pemasok** (`logistik/evaluasi-pemasok`, detail `/{id}`, cetak `/{id}/cetak`) ditambahkan setelah Dasbor Persediaan, hanya di ruang RS, untuk peran yang boleh melihat stok (izin `view_stock`) + dosen (baca). Pimpinan tetap hanya Dasbor Persediaan.
- **Perencanaan & Pengadaan → tab Pemesanan ulang**: kartu rumus, kartu jumlah barang yang mencapai TPU (+ tautan ke usulan draf), tabel **Titik pesan ulang per barang** (stok layak, dalam proses, pemakaian 30 hari + waktu tunggu, TPU dengan rincian angka, stok maksimum, status *Mencapai titik pesan ulang* / *Sudah dalam proses* / *Aman*, usulan = maks. − (stok + proses)), lalu daftar usulan `RPU-`. Tombol **Susun usulan pemesanan ulang** hanya untuk Petugas Pengadaan bila belum ada draf. Tab Rencana kebutuhan hanya memuat `RKB-`; detail & cetak rencana menyesuaikan jenis (judul *Usulan Pemesanan Ulang*, kolom TPU, tanpa tabel usulan unit).
- **Perbaikan terkait**: kunci usulan unit (`SaveDemandProposal`) dan pemeriksaan "barang di bawah minimum" di kunci jawaban (`AnswerKey`) kini hanya membaca rencana **bulanan**, agar usulan `RPU-` tidak mengunci usulan unit atau terbaca sebagai rencana kebutuhan.
- **Pesanan**: formulir pesanan memuat pemasok + waktu tunggunya dan isian **Janji datang** (bawaan hari ini + waktu tunggu, ikut berubah saat pemasok diganti). Janji datang tampil di tab Pesanan, daftar Penerimaan (merah *terlambat* bila pesanan masih terbuka dan lewat janji), halaman terima, dan Surat Pesanan; *Dasar* di Surat Pesanan menyebut jenis rencana (*Rencana kebutuhan RKB-…* / *Usulan pemesanan ulang RPU-…*). Dokumen riwayat paket (PO-H…/PNR-H…) diberi chip **Riwayat**.
- **Evaluasi Pemasok**: kartu kriteria & bobot, **pratinjau 90 hari terakhir** per pemasok (dihitung saat dibuka, tidak tersimpan; menyebut evaluasi disetujui terakhir), daftar lembar `EVP-` + saringan status, formulir susun (pemasok + periode bawaan paket). Detail: nilai + kategori + rekomendasi saran, rincian E-1–E-4 dengan sumbangan ke nilai, **Dokumen asal angka** per kriteria (buka-tutup), info pemberitahuan penarikan dalam periode (tidak dinilai, tambahan), isian catatan & rekomendasi (alasan wajib bila beda dari saran), Simpan/Hitung ulang/Ajukan, setujui/tolak oleh Pemberi Persetujuan; cetak lembar evaluasi dengan daftar dokumen asal + tanda tangan.
- **Pindai Kode Batang**: kolom pindai (fokus otomatis, Enter), contoh label yang bisa diklik (tanpa kode ganda), riwayat pindai di halaman. Hasil barang: identitas, kode batang, gudang, pemasok, stok min./maks., TPU (+ chip *Tercapai*), saldo per lokasi & bets (bets bisa diklik). Hasil bets: lokasi, saldo, kedaluwarsa, keadaan (layak/kedaluwarsa/tertahan di karantina), pemberitahuan penarikan. Kode tak dikenal: "tidak ditemukan di ruang ini". Hanya mencari, tidak mengubah data.
- **Cetak label** (`logistik/label/barang` dan `logistik/label/bets`): lembar stiker 3 kolom, tiap stiker bertuliskan **SIMULASI** + nama + kode batang Code 128 + kode; label bets menambah nomor bets, kedaluwarsa, dan kode lokasi. Saringan `?kategori=`, `?barang=`, `?lokasi=`, `?bets=`. *Tafsiran*: semua peran yang boleh melihat stok (dan dosen) boleh mencetak label, karena label tidak mengubah data. Tombol ada di halaman Pindai, Data Barang (label barang), dan Stok (label bets, mengikuti saringan lokasi).
- **Kolom pindai di halaman lama**: (1) *Penerimaan*: formulir **Cocokkan** terpisah di atas formulir terima; baris pesanan barang itu disorot, label bets mengisi nomor bets pada isian kosong pertama (hanya barang berkedaluwarsa), peringatan bila barang tidak ada di pesanan atau sudah diterima seluruhnya. (2) *Pemakaian di unit*: label bets/barang memilih barang; peringatan bila bets bukan giliran pertama FEFO/FIFO (sistem tetap mengeluarkan bets giliran pertama), bila bets tidak tercatat di unit itu, atau bila barang tidak punya stok layak. **Tambahan dari cek browser**: peringatan merah bila bets yang dipindai atau bets giliran pertama punya pemberitahuan penarikan. (3) *Stok Opname*: setiap pindai menambah hitungan fisik 1 satuan dasar (atau 1 kemasan bila dicentang); label barang hanya dipakai bila barang itu satu bets di lokasi opname; kode di luar daftar opname diberi saran mencatatnya di catatan; hitungan baru tersimpan lewat tombol Simpan/Ajukan. Hanya petugas yang boleh menghitung yang melihat kolom ini.
- **Data Barang & Pemasok**: isian **Stok maksimum** (kosong = TPU tidak dihitung) dan **Waktu tunggu (hari)** pemasok, kolom stok min./maks. dan waktu tunggu di tabel, tombol **Cetak label barang**. Isian kondisi simpan, catatan stabilitas, dan tanda aset menyusul di 22-4 bersama kolomnya.
- **Stok**: kartu **Mencapai titik pesan ulang** (tautan ke tab Pemesanan ulang) dan tombol **Cetak label bets**; kartu angka jadi 3 kolom di laptop (6 kolom di layar ≥ 1536 px) agar tidak sempit.
- **Uji**: `LogisticsDevelopmentPagesTest` (11: menu & akses, tab pemesanan ulang → `RPU-` 41/79 + cetak, janji datang pesanan, evaluasi lewat layar → 90,76 + cetak, pindai barang/bets/penarikan/salah, label + saringan, pindai di penerimaan/pemakaian/opname, isian stok maks. & waktu tunggu, dosen tanpa tombol ubah); `LogisticsAdvancedPagesTest` menyesuaikan teks *Dasar* Surat Pesanan. Cek browser di salinan basis data (ruang RSU dimuat ulang) untuk semua halaman di atas.

## Catatan pembangunan 22-4 (backend pemantauan suhu, aset, penyusutan)

- **Tabel & kolom**: migrasi `2026_12_29_000700`: kolom barang `storage_condition`, `stability_note`, `is_asset`, `asset_group`, `useful_life_months`, `residual_value` + 8 tabel (`sim_assets`, `sim_asset_movements`, `sim_asset_disposals`, `sim_depreciation_runs`, `sim_asset_depreciations`, `sim_temperature_points`, `sim_temperature_readings`, `sim_temperature_excursions`), semua terdaftar di `SimTables` (arsip, reset, cadangan). **Kolom tambahan dari ERD di atas**: tanggal hapus + catatan aset, peran pelaku di mutasi/penetapan/catatan manual/tindak lanjut, jumlah aset + bulan ke- + lokasi di baris penyusutan, `sensor_events` (kejadian paket dengan waktu mutlak) + `is_active` di titik pantau, arah (atas/bawah), jumlah bacaan, dan waktu terdeteksi/ditangani/diverifikasi di penyimpangan.
- **Izin**: `monitor_temperature` (Petugas Gudang Farmasi), `manage_assets` (Petugas Gudang Umum), `post_depreciation` (Bagian Keuangan); verifikasi penyimpangan & penghapusan aset memakai `approve_logistics`. Tanpa peran baru.
- **Sensor tiruan** (`TemperatureSensor` → `MockTemperatureSensor`, di-bind di AppServiceProvider): titik tengah batas ± 12% lebar batas (paling hangat 12.00, paling dingin 00.00) + variasi −0,3…+0,3 °C dari crc32 kode titik + jam. Kejadian paket menimpa rumus pada slot yang sama. Paket memuat riwayat dari 7 hari lalu sampai jam ruang dimuat (48 bacaan × 7 hari per titik). **Ambil data sensor** (`FetchSensorReadings`) mengisi dari bacaan sensor terakhir sampai sekarang (maks. 7 hari), `insertOrIgnore` + indeks unik titik + sumber + jam sehingga tidak ganda.
- **Catatan manual** (`RecordManualTemperature`, *tafsiran*): hanya 7 hari terakhir, tidak di masa depan, −30…60 °C, satu catatan manual per titik per menit, catatan opsional.
- **Deteksi** (`ExcursionDetector`): bacaan sensor & manual digabung urut waktu. Penyimpangan yang sudah tercatat hanya diperbarui (selesai, puncak, lama) selama masih berlangsung dan terbuka; tidak dibuat dua kali. Bets terdampak dibekukan saat pertama terdeteksi.
- **Tindak lanjut** (`HandleTemperatureExcursion`): ditolak selama masih berlangsung. *Tahan* menahan **seluruh saldo bets saat itu** lewat `HoldStock` penyebab baru `temperature` (*Suhu menyimpang*); penyebab tahan diisi otomatis (nomor PSU, titik, puncak, lama) + alasan petugas. *Tetap dipakai* wajib alasan. Bila dikembalikan Pemberi Persetujuan (`VerifyTemperatureExcursion`), status kembali terbuka; bets yang sudah ditahan tetap tertahan dan tidak ditahan dua kali.
- **Aset dari penerimaan** (`AssetRegistrar` dipanggil `ReceiveGoods`): jumlah lolos barang aset → aset `AST-` satu per unit (maks. 100 per baris), baris penerimaan tanpa bets, tanpa kartu stok. **Barang aset** hanya kategori Umum (*tafsiran*, karena dikelola Gudang Umum); isian kemasan, kedaluwarsa, stok min./maks. dikosongkan; tanda aset tidak bisa diubah setelah barang punya kartu stok atau aset. Saringan `SimItem::stockable()` mengeluarkan barang aset dari rencana kebutuhan, usulan unit, permintaan, pemesanan ulang, halaman Stok, contoh pindai, dan label barang.
- **Mutasi** (`MoveAsset`, `MTA-`): tujuan gudang → *di gudang*, tujuan unit → *dipakai*; karantina ditolak; aset yang sedang diajukan penghapusan tidak bisa dimutasi. *Tafsiran*: aset awal paket yang berada di gudang (meja kerja Gudang Umum, lemari pendingin Gudang Farmasi) berstatus *dipakai* karena itu aset kerja gudang itu sendiri.
- **Ubah data aset** (`SaveAsset`): nama, nomor seri, kondisi, catatan. Harga, tanggal perolehan, umur, dan nilai sisa tidak bisa diubah karena menentukan penyusutan.
- **Penyusutan** (`DepreciationSchedule`): bulan terakhir umur manfaat menyerap selisih pembulatan. Nilai buku yang dibekukan saat penghapusan disetujui (`DecideAssetDisposal`) = sesudah penyusutan bulan penghapusan (bulan itu masih disusutkan). **Penetapan** (`PostDepreciation`, `PSY-tahun-bulan`, satu per bulan, hanya bulan yang sudah lewat) memakai `DepreciationPreview`: semua aset dengan penyusutan > 0 bulan itu, pusat biaya dari lokasi aset saat ditetapkan.
- **Lembar biaya U-05B**: sumber baris baru `depreciation` (`CostSheetSources::depreciation`, satu baris biaya langsung = Σ baris penetapan bulan lembar untuk pusat biaya itu, meta: nomor PSY + nomor aset). Tombol di layar menyusul 22-5.
- **Kode batang**: nomor aset dibaca terpisah lewat `BarcodeResolver::resolveAsset()` (termasuk aset terhapus); tidak dikenali sebagai barang di penerimaan, pemakaian, atau opname.
- **Paket data**: barang dingin `BHP-006` reagen (6 kit bets `RGN-2704` di Gudang Farmasi, Rp150.000/kit), barang aset `UMM-005` kursi roda & `UMM-006` tensimeter, `PO-0003` (pesanan dari rencana saat praktik kini mulai `PO-0004`), 9 aset awal `AST-0001`–`0009` (tanggal 10 pada bulan perolehan), titik `LP-GF` (terhubung aset lemari pendingin) & `RS-GF`, kejadian 21.30–02.00 sehingga 7 bacaan di atas 8 °C (22.00–01.00), selesai 01.30. Keuangan: jenis akun baru **Aset tetap** (`fixed_asset`) untuk 1.3.01/1.3.02, akun 5.2.04 & 5.3.01, pemasangan per barang `item_accounts` (barang aset → 5.3.01), pagu belanja modal Rp5.000.000 di anggaran Bagian Umum (pagu awal jadi Rp42.200.000, komitmen awal Rp4.480.000). Jebakan `temperature_excursion` & `damaged_asset` + `expected_results` U-05C (`asset_receipt`, `depreciation`, `temperature_excursion`).
- **Kunci jawaban**: kode `trap.temperature_excursion` & `trap.damaged_asset` sudah terdaftar di `AnswerKeyCatalog` (unit U-05C + peran). Sampai 22-5 keduanya tampil sebagai baris umum "Jebakan: …" (periksa manual); baris pemeriksaan khusus + reorder/evaluasi/aset/penyusutan dibuat di 22-5.
- **Uji**: `TemperatureAssetTest` (13: paket suhu & aset, sensor sama untuk jam yang sama + ambil data tanpa ganda, manual di luar batas → penyimpangan berlangsung → selesai, tindak lanjut tahan + kembalikan + verifikasi, PO-0003 → 2 aset + mutasi, rumus penyusutan & nilai sisa, penghapusan printer, penetapan Rp523.750 per pusat biaya + tarik ke lembar biaya, barang aset dikecualikan + pindai aset, isian barang, daftar tabel, arsip + reset). Test lama disesuaikan: nomor pesanan dari rencana `PO-0004`, jumlah barang 15 (13 persediaan), akun 20, pagu & komitmen anggaran baru. Dicoba dengan MariaDB (isi ruang ±1 dtk, 672 bacaan, PSU-0001 22.00–01.30, pratinjau bulan lalu Rp523.750).

## Catatan pembangunan 22-5 (tampilan pemantauan suhu, aset & penyusutan, dasbor, kunci jawaban)

- **Menu** (setelah Evaluasi Pemasok, hanya ruang RS, izin `view_stock`): **Pemantauan Suhu** (`logistik/suhu`: kartu titik pantau dgn suhu terakhir + chip status, grafik 24 jam/7 hari dgn rentang batas, bacaan di luar batas, catatan manual, garis bantu + keterangan saat kursor diarahkan atau tombol panah ditekan; tabel bacaan 24 jam atau ringkasan per hari 7 hari; tab Penyimpangan; *Ambil data sensor* & *Catat suhu manual* hanya Petugas Gudang Farmasi; cetak **kartu suhu bulanan**) dan **Aset & Penyusutan** (`logistik/aset`: tab register dgn saringan lokasi/kelompok/status/cari, mutasi, penghapusan, penyusutan; detail aset `logistik/aset/{id}` dgn ubah data, mutasi, ajukan penghapusan, keputusan Pemberi Persetujuan, riwayat, penyusutan yang ditetapkan; cetak label aset, berita acara serah terima `MTA-`, berita acara penghapusan `PHA-`, daftar penyusutan + ekspor .xlsx/.csv).
- **Halaman penyimpangan** `logistik/suhu/penyimpangan/{id}`: grafik 6 jam sebelum mulai sampai 6 jam sesudah selesai, bets terdampak dgn catatan stabilitas fiktif, keputusan per bets + alasan, dugaan penyebab & tindakan segera (Petugas Gudang Farmasi, hanya setelah suhu kembali normal), verifikasi/kembalikan (Pemberi Persetujuan), cetak laporan penyimpangan. Bets yang ditahan tercatat di Retur & Penarikan dgn penyebab *Suhu menyimpang*; penyebab ini tetap bisa dipilih manual di sana.
- **Tafsiran tampilan**: Unit Pemakai dan peran logistik lain melihat seluruh register aset (bisa disaring per lokasi), bukan hanya asetnya sendiri; daftar penyusutan bulan yang belum ditetapkan tampil sebagai pratinjau dari jadwal garis lurus, angka dibekukan saat Bagian Keuangan menekan *Tetapkan penyusutan* (hanya bulan yang sudah lewat); pilihan bulan bawaan = bulan lalu.
- **Aliran ke U-05B**: lembar biaya punya tombol **Tarik penyusutan (U-05C)** (satu baris per lembar, nilai = jumlah baris penetapan `PSY-` untuk pusat biaya + bulan lembar; bila belum ditetapkan muncul pemberitahuan).
- **Tambahan di halaman lama**: Penerimaan menandai barang aset (tanpa bets; setiap unit lolos jadi aset `AST-` di gudang penerima; riwayat & bukti penerimaan memuat nomor aset); Data Barang: kondisi simpan, catatan stabilitas, tanda barang aset (hanya kategori Umum) + kelompok, umur manfaat, nilai sisa; Pindai Kode Batang membaca nomor aset (lokasi, status, kondisi, nilai buku) + tombol cetak label aset; Dasbor Persediaan: baris kedua *Mencapai titik pesan ulang*, *Penyimpangan suhu belum selesai*, *Aset aktif*, *Nilai buku aset* (keadaan hari ini; Pimpinan melihat angka tanpa tautan).
- **Kunci jawaban U-05C pengembangan** (`LogisticsAnswerChecks`, 6 baris): usulan pemesanan ulang disetujui memuat infus (`u05c.reorder_plan`), evaluasi CV Alkes disetujui dgn rekomendasi (90,76 atau 84,65 sesuai; angka lain = periksa manual karena periodenya berbeda), jebakan `temperature_excursion` (PSU-0001 diverifikasi + bets RGN-2704 ditahan; *tetap dipakai* = belum sesuai), aset PO-0003 diterima 2 dan ditempatkan (`u05c.asset_receipt`), jebakan `damaged_asset` (printer dikenali dari nama + nomor seri paket; penghapusan disetujui dgn alasan rusak berat), penyusutan bulan lalu (relatif tanggal muat) ditetapkan Rp523.750. Saringan unit + peran di `AnswerKeyCatalog`.
- **Hasil kerja**: 5 kartu baru (usulan pemesanan ulang disetujui, evaluasi pemasok disetujui, penyimpangan suhu diverifikasi, aset ditempatkan = semua mutasi aset, penyusutan ditetapkan). Persetujuan rencana jenis pemesanan ulang kini dicatat dgn jejak sendiri (`reorder_plan_approved`/`_rejected`) agar tidak tercampur kartu rencana kebutuhan bulanan.
- **Perbaikan saat cek di browser**: `<template x-if>` tidak berlaku di dalam SVG, jadi garis bantu grafik memakai `x-show` + titik aman; satuan °C dipindah ke atas sumbu agar tidak menempel ke angka teratas.

## Pembagian langkah

| Langkah | Isi |
|---|---|
| 22-1 | Rancangan ini |
| 22-2 | Backend: kolom tambahan, rencana jenis pemesanan ulang + rumus TPU, evaluasi pemasok + riwayat paket, tanggal janji pesanan, pembaca & pembuat kode batang |
| 22-3 | Tampilan: tab Pemesanan ulang, Evaluasi Pemasok, Pindai Kode Batang, label cetak, kolom pindai di Penerimaan/Pemakaian/Opname |
| 22-4 | Backend: titik pantau, sensor tiruan, penyimpangan + tindak lanjut, aset dari penerimaan, mutasi, penghapusan, penetapan penyusutan, tarik penyusutan ke lembar biaya |
| 22-5 | Tampilan: Pemantauan Suhu, Aset & Penyusutan, ringkasan dasbor, kunci jawaban dosen, kartu hasil kerja |

[← Daftar ERD](README.md)
