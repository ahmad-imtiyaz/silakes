# 17 · Pembelajaran Lanjutan (Langkah 21)

> Status: **selesai dibangun** (21-1 – 21-5, 29 Des 2026). Rancangan disepakati dengan empat keputusan user 29 Des 2026 (Tahap 3 tidak memakai pilihan otomatis). Rencana sub-langkah: 21-1 rancangan, 21-2 backend umpan balik, 21-3 tampilan umpan balik, 21-4 backend analitik & laporan, 21-5 tampilan analitik & laporan.

## Gambaran singkat

Langkah pertama Tahap 3 melengkapi pilar B (pembelajaran praktikum) dengan empat bagian:

| Bagian | Isi | Untuk siapa |
|---|---|---|
| **A. Kunci jawaban per unit skenario** | Lembar penilaian hanya menampilkan pemeriksaan untuk unit (dan peran) yang dipraktikkan di skenario. Pemeriksaan lainnya tetap bisa dibuka dengan satu tombol | Dosen |
| **B. Umpan balik otomatis** | Hasil pencocokan data kelompok dengan hasil yang diharapkan paket data: sesuai, belum sesuai, atau belum dikerjakan | Mahasiswa |
| **C. Analitik nilai per CPMK + rekap kelas** | Grafik rata-rata nilai per CPMK di beranda dosen, tab **Nilai & CPMK** di halaman kelas (mahasiswa × sesi + rata-rata + per CPMK), ekspor Excel/CSV dan cetak | Dosen (kelasnya), Kepala Lab (lihat) |
| **D. Laporan semester** | Satu laporan per semester akademik untuk Prodi/Fakultas: pelaksanaan praktikum, kehadiran, nilai, capaian per CPMK, unit praktik yang dipakai, ditambah ringkasan kegiatan lab | Kepala Lab |

Semua angka dihitung dari tabel yang sudah ada (pengumpulan, nilai rubrik, presensi, sesi, skenario ↔ CPMK). Tabel baru tidak diperlukan; hanya ada dua kolom tambahan (lihat *Perubahan tabel*).

## Pencocokan dengan sumber acuan

| Sumber | Teks | Di SILAKES |
|---|---|---|
| Dokumen Bu Arum, "Paket yang disiapkan untuk setiap kelas" | "Akun pengguna, data awal, lembar kasus, instruksi per peran, **hasil yang diharapkan**, dan **salinan keluaran untuk penilaian**." | Hasil yang diharapkan sudah ada sebagai kunci jawaban dosen (26 Des 2026). Bagian B memakainya untuk mahasiswa, dan cuplikan saat dikumpulkan menjadi salinan keluaran yang tidak berubah lagi. |
| Dokumen Bu Arum, "Urutan pengembangan" butir 4 | "Uji setiap unit dengan data yang dapat dihitung ulang. Tambahkan integrasi sandbox dan **otomasi lanjutan** setelah seluruh latihan inti dapat dijalankan." | Umpan balik otomatis = salah satu otomasi lanjutan. Sandbox tidak dibangun (keputusan user 29 Des 2026). |
| Deck hal. 10 (Contoh Simulasi U-01) | "Umpan balik otomatis: Dosen bisa memasang 'jebakan' pada data kasus (misalnya data tidak cocok) untuk melatih ketelitian." Contoh pesan: "Tanggal lahir tidak cocok dengan kartu JKN pada kasus #12. Periksa kembali sebelum menyimpan." | Bagian B: jebakan dan hasil yang diharapkan dari paket data dicocokkan dengan data kelompok. Tampil **setelah sesi ditutup** (Keputusan 1). |
| Deck hal. 7 (Beranda dosen) | "Rata-rata nilai per CPMK … Grafik nilai per CPMK membantu dosen melihat capaian pembelajaran yang masih lemah." | Bagian C: kartu grafik di beranda dosen untuk kelas miliknya di semester aktif. |
| Deck hal. 8 (Penyusun skenario) | "Tiap skenario wajib menautkan CPMK, sehingga nilai bisa direkap per capaian pembelajaran untuk keperluan akreditasi." | Penautan skenario ↔ CPMK sudah ada sejak Tahap 1. Bagian C memakainya; dihitung **per skenario** (Keputusan 3). |
| Deck hal. 13 (Penilaian) | "Rekap kelas 4A: 12 dinilai · 3 belum · rata-rata 79,2 · Ekspor Excel · Unduh PDF" dan "Rekap per kelas atau per CPMK bisa diunduh ke Excel/PDF untuk dimasukkan ke SIAKAD atau dokumen akreditasi." | Bagian C: tab **Nilai & CPMK** di halaman kelas + ekspor .xlsx/.csv + cetak/PDF. Rekap per sesi (Tahap 1) tetap ada. |
| Deck hal. 15 (Kepala Lab) | "Laporan semester untuk Prodi, Fakultas, dan LPM bisa diunduh sekali klik." | Bagian D. Di deck, kalimat ini menempel di halaman indikator mutu lab yang **ditunda**, jadi laporan semester ini **tanpa** indikator mutu, audit, dan survei. |
| Deck hal. 17 (Tahap 3) | "analitik nilai per CPMK" | Bagian C. |
| Temuan saat menyusun Modul Tahap 2 (AGENT.md §0) | Kunci jawaban menampilkan semua pemeriksaan paket (paket RSU dipakai banyak unit). | Bagian A. Disaring **otomatis dari unit + peran skenario** (Keputusan 4). |

## A. Kunci jawaban per unit skenario

**Masalah sekarang.** Paket "RSU Sehat Bersama" dipakai skenario U-01, U-02, U-03, U-05, dan lintas unit. Akibatnya lembar penilaian skenario U-01 juga memuat pemeriksaan logistik, keuangan, dan SDM yang semuanya berstatus "Belum dikerjakan".

**Rancangan (Keputusan 4: otomatis dari unit + peran).**

1. Setiap baris kunci jawaban diberi tiga data tambahan:
   - `key`: kode tetap pemeriksaan, mis. `u01.existing_patient`, `trap.duplicate_patient`, `u05b.cost_sheet`;
   - unit rinci: `U-01`, `U-02`, `U-03`, `U-05A`, `U-05B`, `U-05C`, `U-06`;
   - **peran pelaku**: peran simulasi yang mengerjakan pemeriksaan itu. Contoh: tagihan riwayat → Kasir; tagihan pemasok → Bagian Keuangan & Pemberi Persetujuan; penerimaan barang → Gudang Farmasi/Umum.
2. **Aturan saring:**
   - Baris tampil bila unitnya termasuk unit skenario (`U-05A/B/C` dihitung sebagai `U-05`).
   - Bila skenario memilih peran untuk unit itu, peran pelaku baris harus ada di antara peran skenario.
   - Bila skenario tidak memilih peran apa pun untuk unit itu, semua baris unit itu tampil.
   - Jebakan yang belum dikenali sistem disaring berdasarkan unitnya saja.
3. Lembar penilaian dosen menampilkan baris hasil saringan, lalu tombol **Tampilkan semua pemeriksaan paket (n lainnya)**. Baris di luar saringan diberi tanda "di luar skenario".
4. Saringan yang sama dipakai untuk umpan balik mahasiswa (bagian B), jadi yang dilihat dosen sama dengan yang dilihat mahasiswa.

Contoh hasil: skenario lintas unit (U-01, U-02, U-03, U-05; peran Petugas Loket, Petugas Pelayanan, Kasir, Analis) tetap menampilkan tagihan riwayat dan jebakan pembayaran ganda. Tagihan pemasok, lembar biaya, logistik, dan SDM tidak lagi tampil.

## B. Umpan balik otomatis ke mahasiswa

**Isi kartu "Umpan balik otomatis"** di halaman praktikum mahasiswa dan halaman **Nilai**:

- Ringkasan, mis. "4 sesuai · 1 belum sesuai · 2 belum dikerjakan".
- Satu baris per pemeriksaan hasil saringan bagian A: unit, judul, status, dan **hasil kelompokmu**. Kolom **yang diharapkan** ikut tampil (Keputusan 2).
- Label status untuk mahasiswa: *Sesuai*, *Belum sesuai*, *Belum dikerjakan*, *Catatan*, dan *Diperiksa dosen* (pengganti "Periksa manual").
- Kalimat tetap: "Umpan balik ini dibuat otomatis dengan mencocokkan data kelompokmu dengan hasil yang diharapkan paket data. Nilai tetap ditentukan dosen lewat rubrik."

**Cuplikan saat dikumpulkan.**
- Saat hasil kerja dikumpulkan (oleh kelompok, atau otomatis saat sesi ditutup), sistem menyimpan cuplikan kunci jawaban yang sudah disaring ke `submissions.auto_feedback`.
- Saat dikembalikan dosen untuk diperbaiki atau saat ruang di-reset, cuplikan dihapus. Saat dikumpulkan lagi, cuplikan dibuat ulang.
- Manfaatnya: mahasiswa melihat hasil yang sama dengan yang dinilai dosen, halaman ringan karena tidak menghitung ulang, dan cuplikan ini menjadi "salinan keluaran untuk penilaian" (teks Bu Arum).
- Lembar penilaian dosen tetap menghitung langsung, karena ruang sudah terkunci setelah dikumpulkan sehingga hasilnya sama.

**Kapan tampil** (Keputusan 1): otomatis **setelah sesi ditutup**. Dengan begitu kunci jawaban tidak bocor ke kelompok lain yang masih bekerja di sesi yang sama, dan mahasiswa tidak perlu menunggu nilai. Wizard skenario (langkah *Rubrik*) mendapat isian **Umpan balik otomatis ke mahasiswa: Tampilkan / Jangan tampilkan** (bawaan: tampilkan). Dosen bisa mematikannya, misalnya bila paket yang sama dipakai kelas lain di hari berbeda.

Pesan yang muncul **selama praktik** seperti contoh deck hal. 10 sudah ada untuk kasus JKN (tombol *Cek kepesertaan (tiruan)*, Langkah 14). Pesan semacam itu tidak ditambahkan untuk jebakan lain, karena jebakan dibuat untuk melatih ketelitian.

## C. Analitik nilai per CPMK + rekap kelas

**Sumber angka.** Hanya hasil kerja berstatus *Dinilai*. Nilai per mahasiswa = nilai akhirnya di sesi itu, termasuk penyesuaian nilai per anggota (`Submission::scoreFor`). Nilai masuk ke CPMK **per skenario** (Keputusan 3): nilai akhir sesi dihitung untuk setiap CPMK yang ditautkan skenarionya.

**Rumus.**
- Rata-rata CPMK pada suatu cakupan (kelas, MK di satu semester, atau semua kelas dosen) = rata-rata semua pasangan (mahasiswa, sesi) yang dinilai, di mana skenario sesi itu menautkan CPMK tersebut. Ditampilkan juga jumlah mahasiswa dan jumlah sesi pembentuknya.
- Nilai praktikum mahasiswa di satu kelas = rata-rata nilai sesi yang sudah dinilai, **tanpa bobot**. Sesi yang belum dinilai atau tidak diikuti tidak dihitung dan ditulis "–".
- Contoh uji: mahasiswa A mendapat 80 di sesi 1 (CPMK-1, CPMK-2) dan 70 di sesi 2 (CPMK-2), sedangkan mahasiswa B mendapat 90 di sesi 1. Hasilnya: CPMK-1 = (80 + 90) ÷ 2 = **85**; CPMK-2 = (80 + 70 + 90) ÷ 3 = **80**; nilai praktikum A = (80 + 70) ÷ 2 = **75**.

**Tampilan.**
1. **Beranda dosen**: kartu "Rata-rata nilai per CPMK" (grafik batang `x-chart.bars`) untuk kelas milik dosen di semester aktif, dikelompokkan per MK, dengan tautan ke rekap kelas. Bila belum ada nilai, kartu menampilkan state kosong.
2. **Halaman kelas** (dipakai dosen dan Kepala Lab): tab baru **Nilai & CPMK** berisi
   - angka utama: mahasiswa, sesi dinilai, rata-rata kelas, tertinggi/terendah;
   - tabel mahasiswa × sesi (nilai akhir per sesi), nilai praktikum, dan kolom rata-rata per CPMK per mahasiswa;
   - tabel ringkas per CPMK: kode, deskripsi, sesi terkait, mahasiswa dinilai, rata-rata, grafik.
3. **Ekspor** .xlsx/.csv (satu sumber dengan layar) dan **cetak/PDF**, mengikuti pola rekap per sesi (`GradeRecap`/`GradeExporter`). Data ini bukan data simulasi, jadi tanpa label simulasi.
4. Halaman Penilaian mendapat tautan "Rekap kelas & CPMK" per kelas.

## D. Laporan semester

**Tempat (tafsiran, tidak ditanyakan; mudah dipindah bila user mau).** Halaman **Laporan** Kepala Lab mendapat tab kedua **Laporan semester**, di samping laporan kegiatan bulan/semester yang sudah ada. Isinya:
- pemilih semester akademik (bawaan: semester aktif);
- tombol **Cetak/PDF** dan **Unduh Excel**.

Laboran tidak mendapat tab ini karena tabel §4.1 tidak memberi laboran akses ke nilai.

**Isi laporan.**
1. Identitas: nama semester, rentang tanggal, waktu cetak.
2. **Ringkasan**: MK yang berpraktikum, kelas, mahasiswa (dihitung sekali), dosen, skenario dipakai, sesi terlaksana / terencana, rata-rata kehadiran (%), hasil kerja dinilai / seluruhnya, rata-rata nilai.
3. **Per mata kuliah**: kelas, dosen, mahasiswa, sesi terlaksana, kehadiran %, dinilai, rata-rata, terendah–tertinggi.
4. **Capaian per CPMK** per MK: kode, deskripsi, sesi terkait, mahasiswa dinilai, rata-rata. CPMK yang belum pernah ditautkan ke skenario ditandai "belum dilatih".
5. **Unit praktik yang dipakai**: per unit U-01 … U-06, jumlah sesi terlaksana dan mahasiswa hadir. Sesi lintas unit dihitung di setiap unitnya.
6. **Ringkasan kegiatan lab** pada rentang semester yang sama, memakai `ActivityReport` yang sudah ada (ruang, booking, alat, kerusakan, pemeliharaan, logbook), supaya Prodi cukup mengunduh satu dokumen.
7. Tanda tangan Kepala Lab.

Rumus kehadiran: Σ presensi ÷ Σ (mahasiswa kelas × sesi terlaksana) × 100%. Sesi terlaksana = berstatus ditutup atau dinilai.

## Perubahan tabel

| Tabel | Kolom baru | Keterangan |
|---|---|---|
| `submissions` | `auto_feedback` JSON nullable | Cuplikan umpan balik: `{taken_at, rows: [{key, unit, title, expected, actual, status}]}` |
| `scenarios` | `show_auto_feedback` boolean default `true` | Isian wizard "Umpan balik otomatis ke mahasiswa" |

Tidak ada tabel baru. Analitik dan laporan dihitung dari tabel yang ada.

## Hak akses

- Umpan balik otomatis: hanya anggota ruang itu (Policy yang sama dengan halaman praktikum). Dosen pengampu melihat kunci jawaban lengkap di lembar penilaian seperti sekarang.
- Rekap kelas & CPMK: dosen pengampu kelas. Kepala Lab hanya melihat lewat Kelas › detail (§4.1 "Penilaian & rekap: kepala_lab rekap"). Laboran dan mahasiswa tidak bisa membuka.
- Grafik CPMK beranda: dosen, hanya kelas miliknya.
- Laporan semester: Kepala Lab.

## Keputusan user (29 Des 2026)

1. **Umpan balik tampil setelah sesi ditutup**, otomatis untuk semua kelompok sesi itu. Dosen bisa mematikannya per skenario lewat isian wizard. Pilihan lain yang tidak dipakai: setelah dinilai, langsung setelah mengumpulkan, petunjuk saat praktik.
2. **Tampil lengkap**: status + hasil kelompok + yang diharapkan.
3. **CPMK dihitung per skenario**: nilai akhir sesi masuk ke setiap CPMK yang ditautkan skenarionya. Rubrik tidak diubah.
4. **Saringan otomatis dari unit + peran skenario**, dengan tombol "tampilkan semua pemeriksaan paket" untuk dosen.

## Tafsiran dan tambahan (disebut terang-terangan)

- **Nilai praktikum kelas tanpa bobot** antarsesi. Format bobot standar Prodi masih terbuka (AGENT.md §13).
- **Batas capaian CPMK** (mis. % mahasiswa ≥ 70) **tidak** dibuat. Sumber acuan hanya menyebut rata-rata, dan batas standar Prodi belum ada.
- **Ringkasan kegiatan lab di laporan semester**: tambahan agar "sekali klik" (deck hal. 15) benar-benar satu dokumen.
- **Cuplikan umpan balik di `submissions`**: tambahan teknis yang dibaca sebagai "salinan keluaran untuk penilaian".
- **Kode `key` dan peran pelaku** di setiap baris kunci jawaban: tambahan teknis untuk saringan.

## Yang sengaja tidak dibuat

- Penilaian otomatis (nilai tetap lewat rubrik dosen).
- Laporan mutu lab (7 indikator Bab 9.1, audit kelayakan, RTL, survei kepuasan): ditunda.
- Ekspor dalam format SIAKAD tertentu (format belum diketahui; .xlsx/.csv umum dulu).
- Halaman analitik untuk mahasiswa (nilai per CPMK milik sendiri) dan untuk Prodi/Fakultas sebagai peran baru: mereka menerima berkas laporan.

## Rencana sub-langkah

| Langkah | Isi |
|---|---|
| **21-2** backend umpan balik | kolom `submissions.auto_feedback` + `scenarios.show_auto_feedback`, `key`/unit rinci/peran pelaku di `AnswerKey`, `HrAnswerChecks`, `PuskesmasAnswerChecks`, saringan `AnswerKeyScope`, cuplikan di `SubmitWork` / `CloseSession` / `ReopenSubmission` / reset, aturan tampil, test |
| **21-3** tampilan umpan balik | lembar penilaian (saringan + tombol tampilkan semua), kartu Umpan balik otomatis di halaman praktikum & Nilai mahasiswa, isian wizard, test & cek browser |
| **21-4** backend analitik & laporan | layanan `CpmkAnalytics`, `ClassGradeRecap` (+ ekspor), `SemesterReport` (+ ekspor), test rumus (contoh 85/80/75) |
| **21-5** tampilan analitik & laporan | kartu CPMK beranda dosen, tab Nilai & CPMK di halaman kelas + cetak/ekspor, tautan di Penilaian, tab Laporan semester Kepala Lab + cetak/ekspor, test & cek browser |

## Catatan pembangunan 21-2 (backend umpan balik)

- **Migrasi** `2026_12_29_000500_add_auto_feedback_columns`: `submissions.auto_feedback` (JSON, nullable) dan `scenarios.show_auto_feedback` (boolean, bawaan `true`). Model `Submission` (cast `array`) dan `Scenario` (cast `boolean`) diperbarui.
- **Katalog pemeriksaan** `App\Grading\AnswerKeyCatalog`: 38 kode dasar (`u01.existing_patient`, `trap.duplicate_patient`, `u05b.cost_sheet`, …) → unit rinci + **tindakan pelaku** (`SimAbility`). Peran pelaku diturunkan dari `SimRole::abilities()`, jadi peta peran tetap satu sumber. Kode yang memuat data boleh berakhiran `:keterangan` (mis. `u02.code:SIM-000001`, `u03.import_check:{berkas}`).
- **Baris kunci jawaban** (`AnswerKey`, `HrAnswerChecks`, `PuskesmasAnswerChecks`) kini membawa `key`. Unit diambil dari katalog; hanya jebakan yang tidak dikenal memakai unit dari paket.
- **Saringan** `App\Grading\AnswerKeyScope::for($scenario)`, dipakai lewat `AnswerKey::scoped()` / `outsideScope()`:
  - unit utama baris (U-05A/B/C → U-05) harus termasuk unit skenario;
  - bila skenario memilih peran untuk unit itu, harus ada irisan dengan peran pelaku;
  - unit tanpa peran pilihan memuat semua barisnya;
  - skenario tanpa unit tidak menyaring.
  `AnswerKey::checks()` tetap mengembalikan semua baris. `tally()` menerima baris pilihan, dan `AnswerKey::count()` menghitung baris cuplikan.
- **Umpan balik** `App\Grading\AutoFeedback`:
  - `capture()` membekukan baris hasil saringan (`key`, `unit`, `title`, `expected`, `actual`, `status`) + `taken_at`. Paket tanpa kunci jawaban → `rows: []`. Kegagalan menghitung dicatat ke log dan **tidak** menggagalkan pengumpulan.
  - `clear()` menghapus cuplikan.
  - `released()`: skenario tidak mematikannya + sesi ditutup/dinilai + hasil kerja dikumpulkan/dinilai.
  - `for()` mengembalikan baris + jumlah per status untuk mahasiswa; hasil kerja lama tanpa cuplikan dibekukan saat pertama kali dibuka.
  - Label status mahasiswa ada di `AutoFeedback::STUDENT_STATUSES` ("Periksa manual" → "Diperiksa dosen").
- **Kaitan ke alur**:
  - `SubmitWork` membekukan cuplikan;
  - `CloseSession` membekukan cuplikan untuk semua hasil kerja sesi yang belum punya (termasuk yang dikumpulkan otomatis);
  - `ReopenSubmission` dan `ArchiveAndResetWorkspace` menghapusnya.
- **Action** `SaveScenarioFeedbackSetting`: hanya pemilik skenario, tetap boleh walau skenario terkunci karena dipakai sesi (pengaturan tampil, bukan isi skenario), tercatat di jejak `app` (`section: umpan_balik`). `DuplicateScenario` ikut menyalin nilainya (`replicate`).
- **Test** `tests/Feature/Grading/AutoFeedbackTest.php` (13 test):
  - katalog & peran pelaku; semua baris paket RS, data sebulan, dan Puskesmas punya kode yang dikenal;
  - saringan U-01 + Petugas Loket, lintas unit, unit tanpa peran, skenario tanpa unit, jebakan tak dikenal;
  - cuplikan saat dikumpulkan dan saat sesi ditutup; dihapus saat dikembalikan/di-reset;
  - pengaturan mati, cuplikan malas untuk data lama, paket tanpa kunci jawaban;
  - hak ubah pengaturan.
  Seluruh test: 664 lolos.
- **Dicoba pada DB dev (MariaDB, di-rollback)**: skenario U-01 dari 35 pemeriksaan paket menjadi 5, skenario dasbor U-03 menjadi 2.
- **Keterbatasan saringan otomatis (Keputusan 4)**: saringan tidak membaca langkah skenario. Contohnya, skenario dasbor U-03 tetap memuat 2 pemeriksaan impor berkas latihan (berstatus "belum dikerjakan" bila tidak diimpor). Dosen bisa mematikan umpan balik per skenario.

## Catatan pembangunan 21-3 (tampilan umpan balik)

- **Lembar penilaian dosen** (`GradingShow`):
  - kartu *Kunci jawaban & pembanding* kini hanya memuat baris hasil saringan (unit + peran skenario), dengan jumlah per status dari baris itu;
  - tombol **Tampilkan semua pemeriksaan paket (n lainnya)** membuka sisa baris paket, ditandai chip "Di luar skenario" (bisa disembunyikan lagi);
  - satu baris keterangan menyebut apakah baris di atas **sudah tampil** ke kelompok (sesi ditutup), **akan tampil** setelah sesi ditutup, atau umpan balik **dimatikan** di skenario.
- **Mahasiswa**: komponen bersama `<x-practicum.auto-feedback>` (judul, jumlah per status, kalimat tetap "Umpan balik ini dibuat otomatis … Nilai tetap ditentukan dosen lewat rubrik.", waktu cuplikan, baris *Hasil kelompok* + *Yang diharapkan*):
  - halaman praktikum: kartu terbuka di bawah *Hasil kerja & refleksi*; selama sesi belum ditutup, kartu hasil kerja yang sudah dikumpulkan memberi tahu bahwa umpan balik tampil setelah dosen menutup sesi;
  - halaman **Nilai**: kartu dilipat di bawah setiap praktikum, termasuk yang belum dinilai (umpan balik tidak menunggu nilai rubrik).
- **Wizard skenario**, langkah Rubrik: sakelar **Umpan balik otomatis ke mahasiswa**. Sakelar ini sengaja ditaruh di luar isian rubrik agar tetap bisa diubah walau skenario sudah dipakai sesi; perubahan langsung disimpan lewat `SaveScenarioFeedbackSetting` (notifikasi, tidak membuat status "belum disimpan"). Detail skenario menampilkan pengaturannya di kartu paket data.
- **Test** `tests/Feature/Ui/AutoFeedbackPagesTest.php` (4 test): saringan + tombol tampilkan semua + tiga keadaan keterangan, kartu mahasiswa sebelum/sesudah sesi ditutup, halaman Nilai + pengaturan mati, sakelar wizard pada skenario terkunci. Seluruh test: 668 lolos.
- **Dicek di browser** (salinan DB dev): skenario U-01 dengan peran loket/admisi/kasir → mahasiswa melihat 5 pemeriksaan (3 sesuai, 1 belum sesuai "kepesertaan JKN tidak aktif", 1 catatan); dosen melihat 5 baris + 30 baris lain lewat tombol; sakelar wizard tersimpan.

## Catatan pembangunan 21-4 (backend analitik & laporan)

- **`App\Grading\GradedScores`**: pasangan (mahasiswa, sesi) yang dinilai, satu kueri untuk sekumpulan sesi. Nilai = `Submission::scoreFor` (termasuk penyesuaian per anggota). Hanya anggota ruang yang **masih terdaftar** di kelas sesi itu, sama dengan rekap per sesi. Setiap pasangan membawa CPMK skenarionya. Saringan `forClass`, `forCpmk`, `forStudent`; `practicumScores()` = nilai praktikum per mahasiswa per kelas (rata-rata tanpa bobot).
- **`CpmkAnalytics`**:
  - `rows()` per CPMK: sesi terkait (sesi dalam cakupan yang skenarionya menautkan CPMK itu), mahasiswa dinilai, jumlah pasangan, rata-rata;
  - `forLecturer()` untuk kartu beranda: kelas milik dosen di semester aktif (semua kelasnya bila belum ada semester aktif), per mata kuliah.
- **`ClassGradeRecap`** + `ClassGradeExporter`: mahasiswa × sesi (semua sesi kelas, urut tanggal), nilai praktikum, rata-rata per CPMK per mahasiswa, ringkasan per CPMK. Ekspor .xlsx dua lembar (*Nilai mahasiswa*, *Rata-rata CPMK*) atau .csv satu berkas. Unduhan `…/kelas/{kelas}/nilai/ekspor/{xlsx|csv}` untuk dosen pengampu dan Kepala Lab (Policy `view`), tercatat di jejak `app` (`class_grades_exported`).
- **`SemesterReport`** + `SemesterReportExporter`: ringkasan, per mata kuliah, CPMK per mata kuliah (keterangan "Belum dilatih" / "Belum ada nilai"), unit praktik (unit yang bisa dipilih di wizard, tanpa U-04), dan ringkasan kegiatan lab `ActivityReport` pada rentang semester. Ekspor .xlsx lima lembar di `admin/laporan/semester/ekspor?semester=` (bawaan semester aktif), Gate baru `view-semester-report` (Kepala Lab saja), jejak `semester_report_exported`.
- **`App\Support\SheetDownload`**: unduhan .xlsx (banyak lembar) dan .csv untuk tabel non-simulasi; `GradeExporter` (rekap per sesi) ikut memakainya.
- **Tafsiran kecil saat membangun**:
  - Rata-rata kelas, tertinggi, dan terendah dihitung dari **nilai praktikum mahasiswa**, bukan dari pasangan (mahasiswa, sesi), karena yang dibandingkan adalah mahasiswa. Rata-rata CPMK tetap dari pasangan sesuai rumus rancangan. Contoh uji: rata-rata kelas (75 + 90) ÷ 2 = 82,5.
  - Laporan semester hanya memakai **sesi terlaksana** untuk nilai, kehadiran, dan jumlah hasil kerja. Rekap kelas memakai semua sesi kelas, karena dosen perlu melihat sesi yang baru dinilai.
  - Cakupan semester = kelas milik semester itu (`academic_term_id`); bagian kegiatan lab memakai rentang tanggal semester.
- **Test** `tests/Feature/Grading/CpmkAnalyticsTest.php` (7 test): contoh rancangan 85/80/75, penyesuaian per anggota dan mahasiswa keluar kelas, kartu beranda per dosen dan semester, laporan semester (kehadiran 75%, 4 hasil kerja/3 dinilai, CPMK belum dilatih, unit lintas unit), angka ekspor = layar, hak unduh. Seluruh test: 675 lolos.
- **Dicoba pada DB dev**: rekap kelas 9 kueri, kartu beranda 10 kueri, laporan semester 30 kueri (±50 ms, termasuk laporan kegiatan lab). Jumlah kueri tidak bertambah per mahasiswa atau per sesi.

## Catatan pembangunan 21-5 (tampilan analitik & laporan)

- **Beranda dosen**: bagian *Rata-rata nilai per CPMK* (deck hal. 7), satu kartu per mata kuliah untuk kelas milik dosen di semester aktif. Komponen baru `x-chart.score-columns` (kolom 0–100, angka di atas kolom). Kolom terendah diberi warna `primary-300` seperti mockup deck, hanya sebagai perbandingan antarkolom, bukan batas lulus. Tiap kartu punya tombol *Rekap kelas …*. Dosen tanpa kelas tidak melihat bagian ini.
- **Halaman kelas** (dosen & Kepala Lab): tab keempat **Nilai & CPMK** berisi angka utama (mahasiswa dinilai, sesi dinilai, rata-rata kelas, tertinggi · terendah), tabel per CPMK dengan batang rata-rata ("Belum dilatih di kelas ini" / "Belum ada nilai"), dan tabel mahasiswa × sesi (S1, S2, … + keterangan sesi), nilai praktikum, rata-rata per CPMK. Tombol *Cetak / PDF*, *Excel*, *CSV*. Rekap hanya dihitung saat tab dibuka. Tautan memakai rute area pembuka (`lecturer.` / `admin.`), disimpan saat halaman dibuka.
- **Cetak** rekap kelas `…/kelas/{id}/nilai/cetak` (lanskap, tanda tangan dosen pengampu) dan **laporan semester** `admin/laporan/semester/cetak?semester=` (lanskap, tanda tangan Kepala Laboratorium). Layar dan cetak memakai partial yang sama (`grading/_class-recap`, `grading/_semester-report`).
- **Penilaian**: baris *Rekap kelas & CPMK* berisi tautan ke tab Nilai & CPMK setiap kelas yang punya sesi.
- **Laporan Kepala Lab**: menu "Laporan Kegiatan" menjadi **Laporan** dengan dua tab, *Kegiatan lab* (halaman lama) dan **Laporan semester** (`admin/laporan/semester`, komponen `Admin\SemesterReportPage`). Isinya: pemilih semester (bawaan aktif), angka utama, bagian A Ringkasan, B Per mata kuliah, C Capaian per CPMK, D Unit praktik, dan E Kegiatan laboratorium (partial laporan kegiatan lab). Tombol *Unduh Excel* dan *Cetak / PDF*. Laboran tetap hanya melihat laporan kegiatan, tanpa tab.
- **Perbaikan setelah cek browser**:
  - label "Mata kuliah berpraktikum" menjadi **"Mata kuliah dengan kelas praktikum"**, karena angkanya menghitung mata kuliah yang punya kelas di semester itu;
  - bagian E diberi catatan bahwa laporan kegiatan lab ikut menghitung sesi yang sedang berjalan, sedangkan bagian A–D hanya sesi ditutup/dinilai (angka bisa berbeda bila ada sesi berjalan).
- **Test** `tests/Feature/Ui/GradeAnalyticsPagesTest.php` (5 test): kartu beranda + dosen tanpa kelas, tab Nilai & CPMK untuk dosen dan Kepala Lab (tab lain tidak menghitung), cetak + hak akses, tautan Penilaian, laporan semester (ganti semester, cetak, tab hanya untuk Kepala Lab). Pembantu data uji `analyticsSession`/`analyticsWork` dipindah ke `tests/Pest.php`. Seluruh test: 680 lolos.
- **Dicek di browser** (salinan DB dev, 20 mahasiswa kelas 4A dinilai): beranda, tab Nilai & CPMK, cetak rekap kelas, Penilaian, Laporan (dua tab, menu aktif), laporan semester + cetak, tab Nilai & CPMK dari sisi Kepala Lab.
