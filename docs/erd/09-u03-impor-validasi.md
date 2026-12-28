# 09 — U-03 Impor, Kamus Data, Validasi & Koreksi (Tahap 2)

> Langkah 13. Acuan: dokumen Bu Arum (U-03, baris "Impor dan kamus data" dan "Validasi dan koreksi data"), `AGENT.md` §5.5.
> Status: **disepakati user 28 Des 2026** (setelah dicocokkan baris per baris dengan teks dokumen Bu Arum; pilihan A untuk rekap).

## Gambaran singkat

Mahasiswa menerima data dari luar aplikasi, misalnya **register kunjungan manual satu bulan** dalam bentuk Excel. Tugasnya:

1. **Impor** berkas ke *area pemeriksaan awal*.
2. Aplikasi **memeriksa setiap baris** dan menandai yang salah.
3. Mahasiswa **mengoreksi** baris yang salah (atau membuangnya dengan alasan).
4. Analis **memverifikasi** lalu menerima impor (final).
5. Impor yang sudah final dipilih sebagai **sumber data** di halaman **Rekap & Indikator**, **Laporan**, dan **Data Sumber** yang sudah ada sejak Tahap 1, lalu direkap dan diekspor. Total ekspor harus sama dengan rekap.

Alurnya mengikuti urutan tabel U-03 di dokumen Bu Arum: **Impor & kamus data → Validasi & koreksi → Pengolahan & rekap → Pelaporan & ekspor** (pilihan A, disetujui user 28 Des 2026).

**Analogi:** area pemeriksaan awal itu seperti **meja sortir surat**. Semua surat masuk ditaruh di meja dulu, belum masuk lemari arsip. Yang alamatnya salah disisihkan dan dibetulkan. Setelah semua beres dan diperiksa atasan, baru tumpukan itu dianggap resmi.

**Bukti praktik (dokumen Bu Arum):** impor 20 baris dengan satu tanggal keliru dan satu kode tidak valid → 18 baris diterima → perbaiki kedua kesalahan → cocokkan total ekspor dengan rekap pada periode yang sama.

## Tabel baru

> Kedua tabel punya `sim_workspace_id` (tidak digambar), jadi setiap kelompok punya data impornya sendiri, ikut diarsipkan dan di-reset.

```mermaid
erDiagram
    sim_facilities {
        bigint id PK
    }
    users {
        bigint id PK
    }
    sim_imports {
        bigint id PK
        bigint sim_facility_id FK
        string import_number UK "IMP-0001, unik per workspace"
        enum template "visits (templat lain menyusul, mis. kegiatan Puskesmas)"
        date period_start "periode laporan"
        date period_end
        string original_filename
        enum status "review, final"
        bigint uploaded_by FK "users.id"
        string uploaded_role "peran simulasi saat mengunggah"
        bigint finalized_by FK "users.id, boleh kosong"
        datetime finalized_at
        text notes
    }
    sim_import_rows {
        bigint id PK
        bigint sim_import_id FK
        int row_number "nomor baris di berkas Excel"
        json original_data "isi asli dari berkas, tidak pernah diubah"
        json data "isi terkini, setelah koreksi"
        json errors "kesalahan terkini: kolom, jenis, pesan"
        json initial_errors "kesalahan saat pertama diunggah (untuk daftar kesalahan)"
        enum status "accepted, rejected, corrected, excluded"
        bigint corrected_by FK "users.id, boleh kosong"
        datetime corrected_at
        text correction_note "alasan koreksi terakhir"
        text exclusion_note "alasan dibuang"
    }

    sim_facilities ||--o{ sim_imports : "milik fasilitas"
    users ||--o{ sim_imports : "diunggah / difinalisasi"
    sim_imports ||--|{ sim_import_rows : "berisi baris"
    users ||--o{ sim_import_rows : "dikoreksi"
```

## Penjelasan tiap tabel

| Tabel | Untuk apa | Aturan penting |
|---|---|---|
| `sim_imports` | Satu kali impor (satu berkas) | Status `review` = masih di area pemeriksaan awal. Status `final` = sudah diverifikasi Analis, **terkunci** (tidak bisa dikoreksi atau dihapus) |
| `sim_import_rows` | Satu baris data dari berkas | `row_number` sama dengan nomor baris di Excel, jadi kesalahan bisa ditelusuri ("baris 9 salah"). Isi asli (`original_data`) **disimpan terpisah** dari hasil koreksi (`data`), jadi dosen bisa melihat apa yang diubah |

### Status baris

| Status | Arti | Ikut rekap? |
|---|---|---|
| `accepted` (Diterima) | Lolos pemeriksaan tanpa diubah | Ya |
| `rejected` (Gagal) | Masih ada kesalahan | Tidak |
| `corrected` (Dikoreksi) | Pernah salah, sudah dibetulkan dan sekarang lolos | Ya |
| `excluded` (Dibuang) | Sengaja tidak dipakai, wajib ada alasan (mis. baris dobel) | Tidak |

Status dihitung ulang otomatis setiap ada perubahan: dibuang tetap dibuang; selain itu, masih ada kesalahan → Gagal; isi berbeda dari aslinya → Dikoreksi; sisanya → Diterima.

### Yang sengaja **tidak** dibuat

- **Tabel `sim_data_dictionary`** (rencana awal di AGENT.md §5.5) **tidak dibuat**. Kamus data dibaca langsung dari definisi templat di kode, yaitu **definisi yang sama yang dipakai pemeriksa baris**. Jadi kamus dan aturan pemeriksaan tidak mungkin berbeda.
- **Berkas asli tidak disimpan**, hanya isinya (baris per baris). Tidak ada berkas yang perlu dibersihkan saat reset.
- **Data impor tidak disalin ke tabel transaksi** (`sim_visits` dan seterusnya). Kalau disalin, daftar kerja RME, tagihan, dan antrean Tahap 1 akan penuh kunjungan yang tidak punya RME atau tagihan, dan angkanya tercampur dengan paket "Data Sebulan". Sebagai gantinya, data impor menjadi **pilihan sumber data** di halaman rekap dan laporan (lihat bagian "Pengolahan, rekap, dan laporan").
- **Dasbor Operasional tetap** menghitung transaksi aplikasi saja, karena dasbor menggambarkan pelayanan yang sedang berjalan.

## Templat pertama: "Kunjungan Rawat Jalan & IGD" (`visits`)

Satu baris = satu kunjungan. Templat lain bisa ditambah tanpa mengubah tabel (mis. "Kegiatan Program Puskesmas" saat U-06).

| Kolom | Wajib | Arti | Format | Aturan pemeriksaan |
|---|---|---|---|---|
| `no_kunjungan` | ya | Nomor kunjungan dari sumber data (**pengenal unik**) | teks, maks. 30 karakter | Tidak boleh sama dengan baris lain di berkas, dan tidak boleh sudah ada di impor lain yang sudah final |
| `no_rm` | ya | Nomor rekam medis pasien | `SIM-000000` | Harus ada di Indeks Pasien kelompok (relasi ke data pasien) |
| `nama_pasien` | tidak | Nama pasien, untuk membantu mencocokkan | teks | Tidak diperiksa (hanya keterangan) |
| `waktu_daftar` | ya | Tanggal dan jam pasien mendaftar | `HH/BB/TTTT JJ:MM` (05/01/2027 08:40) atau `TTTT-BB-HH JJ:MM`, atau sel tanggal Excel | Tanggal harus benar (30/02 ditolak) dan **di dalam periode laporan** |
| `waktu_dilayani` | tidak | Tanggal dan jam pasien mulai dilayani | sama dengan `waktu_daftar` | **Tidak boleh lebih awal** dari `waktu_daftar` (urutan tanggal). Boleh beda hari, mis. pasien IGD yang daftar 23:50 dan dilayani 00:10 |
| `kode_unit` | ya | Unit layanan tujuan | kode, mis. `POLI-UMUM` | Harus ada di Data Induk (poli atau IGD) |
| `kode_penjamin` | ya | Penjamin biaya | `UMUM`, `JKN`, `ASR` | Harus ada di Data Induk |
| `kode_diagnosis` | ya | Diagnosis utama (kode latihan) | mis. `J06.9` | Harus ada di daftar kode referensi latihan |

Judul kolom boleh sedikit berbeda (huruf besar/kecil, spasi, "No. RM"): aplikasi mengenali beberapa variasi, seperti impor pengguna.

### Jenis kesalahan (sesuai daftar dokumen Bu Arum)

| Jenis | Contoh pesan | Dari dokumen Bu Arum |
|---|---|---|
| Data kosong | "Kode penjamin wajib diisi." | data kosong |
| Pengenal ganda | "No. kunjungan sama dengan baris 7." / "sudah ada di impor IMP-0001." | pengenal ganda |
| Kode salah | "Kode diagnosis J069 tidak ada di daftar kode referensi." | kode salah |
| Format salah | "Tanggal 30/02/2027 tidak valid." / "No. RM harus berpola SIM-000000." | (format tanggal) |
| Di luar periode | "Waktu daftar 05/01/2207 di luar periode laporan (Januari 2027)." | (periode laporan) |
| Urutan tanggal keliru | "Waktu dilayani (04/01/2027 09:10) lebih awal dari waktu daftar (05/01/2027 08:40)." | urutan tanggal keliru |
| Relasi putus | "No. RM SIM-000210 tidak ditemukan di Indeks Pasien." | relasi yang putus |

Satu baris boleh punya lebih dari satu kesalahan; semuanya ditampilkan sekaligus, dan sel yang salah diberi warna.

## Alur dan hak akses

```mermaid
flowchart LR
    A["Unduh templat<br/>atau berkas latihan"] --> B["Unggah berkas<br/>(pilih templat & periode)"]
    B --> C{"Pemeriksaan<br/>setiap baris"}
    C -->|lolos| D["Diterima"]
    C -->|salah| E["Gagal"]
    E -->|koreksi + alasan| C
    E -->|buang + alasan| F["Dibuang"]
    D --> G{"Masih ada<br/>yang gagal?"}
    G -->|tidak| H["Analis memfinalisasi<br/>(terkunci)"]
    H --> I["Rekap & Indikator<br/>sumber = impor"]
    I --> J["Laporan draf → final"]
    I --> K["Data Sumber + ekspor data<br/>(jumlah baris = total rekap)"]
```

| Tindakan | Operator Data | Analis | Pimpinan | Dosen sesi |
|---|---|---|---|---|
| Lihat kamus data, unduh templat & berkas latihan | ✓ | ✓ | ✓ | ✓ |
| Unggah, koreksi, buang/kembalikan baris, periksa ulang, hapus impor yang belum final | ✓ | – | – | lihat |
| Finalisasi impor (verifikasi) | – | ✓ | – | lihat |
| Lihat baris data (tingkat pasien), termasuk Data Sumber & ekspor data | ✓ | ✓ | – | ✓ |
| Lihat jumlah per status dan Rekap & Indikator dengan sumber impor | ✓ | ✓ | ✓ | ✓ |
| Simpan & finalisasi laporan dari sumber impor | ✓ | ✓ | – | lihat |

- **Pemisahan tugas:** yang memasukkan dan membetulkan data (Operator) berbeda dengan yang memverifikasi (Analis). Pada mode individu, satu mahasiswa boleh memegang keduanya lewat pemilih "Bertugas sebagai".
- **Pimpinan hanya melihat angka agregat**, tidak melihat baris per pasien (sesuai "pimpinan dengan akses agregat").
- Izin baru di `SimAbility`: `import_data` (Operator Data) dan `verify_import` (Analis). Izin lain memakai yang sudah ada: lihat baris = `view_source_data`, lihat rekap = `view_reports`, simpan laporan = `manage_reports`.

### Aturan bisnis

1. Berkas `.xlsx` atau `.csv`, maks. **2 MB** dan **1.000 baris**. Hanya lembar pertama yang dibaca (lembar "Kamus Data" di templat diabaikan).
2. Koreksi dan buang baris **wajib ada alasan** dan hanya bisa saat status `review`.
3. Finalisasi hanya bisa bila **tidak ada baris gagal** dan minimal satu baris diterima. Sebelum final, semua baris diperiksa ulang (Data Induk atau Indeks Pasien bisa berubah sejak diunggah).
4. Impor `final` **tidak bisa diubah atau dihapus** (sama seperti RME final).
5. Tombol **Periksa ulang**: misalnya setelah pasien yang hilang didaftarkan di U-01, baris "relasi putus" bisa lolos tanpa diubah.
6. Semua langkah tercatat di **jejak aktivitas** (log `sim`): unggah, koreksi (isi sebelum dan sesudah + alasan), buang/kembalikan, periksa ulang, finalisasi, hapus.

## Pengolahan, rekap, dan laporan (pilihan A)

Data impor **tidak punya halaman rekap sendiri**. Halaman U-03 yang sudah ada sejak Tahap 1 mendapat satu saringan baru, **Sumber data**:

| Pilihan sumber data | Isi |
|---|---|
| Transaksi aplikasi (bawaan) | Seperti sekarang: kunjungan, RME, tagihan yang dicatat mahasiswa di U-01, U-02, U-05B |
| Impor IMP-0001, IMP-0002, … | Hanya impor berstatus **final** (sudah diverifikasi Analis), dan hanya baris **Diterima** + **Dikoreksi** |

Saat sumber impor dipilih, periode otomatis diisi periode laporan impor itu. Saringan unit dan penjamin tetap bisa dipakai (dicocokkan lewat `kode_unit` dan `kode_penjamin`).

### Halaman yang disesuaikan

| Halaman (sudah ada) | Perubahan |
|---|---|
| **Rekap & Indikator** | Pemilih sumber data. Jenis rekap yang bisa dihitung dari data impor kunjungan: **Kunjungan**, **Waktu tunggu**, **10 besar diagnosis**. Jenis lain (BOR/ALOS, Pendapatan, Kelengkapan RME) dinonaktifkan dengan keterangan "data impor kunjungan tidak memuat tempat tidur, pembayaran, atau RME" |
| **Laporan** | Laporan bisa disimpan dari sumber impor (draf → final seperti biasa). Sumber data tercatat di laporan, di cetakan, dan di ekspor. Ini sesuai permintaan Bu Arum: laporan memuat "tanggal pembuatan, **sumber**, dan status draf atau final" |
| **Data Sumber** | Pemilih sumber data. Untuk sumber impor, tab Kunjungan menampilkan baris impor yang dihitung (nomor baris berkas, no. kunjungan, no. RM, waktu, unit, penjamin, diagnosis, status). Tombol baru **Ekspor data** (Excel/CSV) dengan saringan yang sama |
| **Dasbor Operasional** | Tidak berubah (tetap transaksi aplikasi) |

### Isi rekap untuk sumber impor

| Jenis rekap | Isi | Definisi singkat |
|---|---|---|
| Kunjungan | jumlah + persentase per unit; ringkasan per penjamin, per jenis kelamin, dan jumlah pasien berbeda | jenis kelamin diambil dari Indeks Pasien lewat `no_rm` (contoh pemakaian **relasi**) |
| Waktu tunggu | jumlah, median, rata-rata, terlama per unit (menit) | `waktu_dilayani − waktu_daftar`, hanya baris yang punya waktu dilayani |
| 10 besar diagnosis | jumlah + persentase per kode | per `kode_diagnosis` |

Setiap tabel tetap menampilkan **definisi, satuan, dan periode** (kamus indikator yang sudah ada), ditambah catatan sumber: "Impor IMP-0001, berkas …, hanya baris Diterima/Dikoreksi".

### Satu penghitung, angka pasti sama

Untuk sumber impor dibuat penghitung `ImportStats`, pasangan dari `OperationalStats` yang sudah ada. Rekap, laporan, cetak, ekspor rekap, Data Sumber, dan ekspor data **semuanya memanggil `ImportStats` dengan saringan yang sama**. Karena itu jumlah baris di ekspor data **pasti sama** dengan total di rekap (uji penerimaan U-03).

Secara teknis: `ReportFilters` mendapat isian baru `importId` (kosong = transaksi aplikasi). Di laporan tersimpan, isian ini ikut disimpan di kolom `filters` (JSON) yang sudah ada, jadi **tabel `sim_reports` tidak perlu diubah**.

Catatan pelaksanaan (13-4):

- Parameter URL `?sumber={id}` di Rekap, Data Sumber, ekspor, dan cetak. Impor yang belum final atau milik kelompok lain diabaikan (dianggap transaksi aplikasi) dan ditolak saat disimpan sebagai laporan.
- Laporan final yang dibuat sebelum ada pilihan ini dibaca sebagai "Transaksi aplikasi".
- Isi rekap impor sengaja tidak memuat pasien baru/lama dan rawat inap, karena berkas impor kunjungan tidak memuat data itu. Hal ini juga dicatat di bagian "Definisi & sumber" tabel.
- Kode unit/penjamin di berkas yang sudah tidak ada di Data Induk tetap dihitung (baris "tidak ada di Data Induk") agar total selalu cocok.

### Ekspor

| Ekspor | Dari halaman | Isi |
|---|---|---|
| Ekspor rekap / laporan (Excel, CSV, cetak/PDF) | Rekap & Indikator, Laporan | Sudah ada; sekarang mencantumkan baris "Sumber data" |
| **Ekspor data** (Excel, CSV) | Data Sumber | Baris yang dihitung, dengan saringan yang sama. Jumlah barisnya dicocokkan dengan total rekap. Kepala berkas: label, sumber data, periode, unit, penjamin, **jumlah baris**. Hanya Operator Data, Analis, dan dosen (data tingkat pasien); Pimpinan tidak |
| **Daftar kesalahan** (Excel) | Pemeriksaan awal | Semua baris gagal/dikoreksi/dibuang beserta pesan kesalahan, isi asli, isi koreksi, dan alasan. Ini keluaran "Daftar kesalahan per baris" |

Semua ekspor memuat label `DATA SIMULASI – BUKAN DATA PASIEN NYATA`.

### Contoh alur bukti praktik di aplikasi

1. **Kamus Data** → unduh berkas latihan dasar (20 baris).
2. **Impor & Validasi** → unggah, pilih templat Kunjungan dan periode (mis. Januari 2027) → **18 diterima, 2 gagal** (baris tanggal keliru dan kode tidak valid).
3. Operator mengoreksi kedua baris (dengan alasan) → 20 dipakai. Unduh daftar kesalahan sebagai bukti.
4. Analis memfinalisasi impor.
5. **Rekap & Indikator** → sumber IMP-0001, periode Januari 2027 → Kunjungan: total **20** → simpan sebagai laporan → finalisasi → ekspor.
6. **Data Sumber** → sumber dan periode yang sama → ekspor data: **20 baris**, sama dengan total rekap.

## Kamus data (halaman baru)

Satu halaman `sim-data/kamus` dengan tiga bagian:

1. **Kolom templat**: tabel kolom di atas (arti, wajib, format, aturan), plus penjelasan pengenal unik, format tanggal, dan periode laporan.
2. **Kode referensi**: daftar kode unit layanan, penjamin, dan kode diagnosis latihan yang berlaku di kelompok itu (dibaca dari Data Induk dan daftar kode referensi).
3. Tautan ke **definisi indikator** yang sudah ada di Rekap & Indikator › Kamus.

Unduhan: templat kosong `.xlsx` (lembar "Data" berisi label simulasi + judul kolom, lembar "Kamus Data" berisi arti kolom, **contoh isi**, catatan, dan kode referensi) dan `.csv` (label + judul kolom). Contoh isi sengaja hanya di lembar "Kamus Data", bukan sebagai baris di lembar "Data", agar tidak ikut terimpor bila templat diunggah tanpa diubah.

Susunan halaman mengikuti urutan teks dokumen: 1 Templat, 2 Definisi kolom, 3 Kode referensi, 4 Pengenal unik, 5 Format tanggal, 6 Periode laporan, ditambah 7 Jenis kesalahan (penjelasan tiap jenis) dan tautan ke definisi indikator.

## Berkas latihan (paket data)

Dibangkitkan oleh kode dengan isi tetap (seperti "Data Sebulan"), jadi dosen bisa menyusun kunci jawaban. Periodenya **bulan sebelum workspace diisi** ("rekap bulan lalu"). Pasien memakai No. RM yang ada di paket RSU Sehat Bersama.

| Berkas | Isi | Hasil yang diharapkan |
|---|---|---|
| **Latihan dasar** (sesuai bukti praktik Bu Arum) | 20 baris: 1 tanggal keliru (tahun salah ketik, `waktu_dilayani` dikosongkan agar hanya muncul satu kesalahan), 1 kode diagnosis tidak valid | 18 diterima, 2 gagal → setelah koreksi 20 diterima |
| **Latihan lengkap** | 30 baris berisi **ketujuh** jenis kesalahan di atas, termasuk satu baris dobel yang seharusnya dibuang | 23 diterima, 7 gagal → 6 dikoreksi + 1 dibuang = 29 dipakai |

Tombol unduh berkas latihan tampil di halaman impor bila paket datanya menyediakan (penanda di `payload`). **Kunci jawaban** (baris mana yang salah dan apa koreksinya) ditambahkan ke `expected_results` dan muncul di lembar penilaian dosen (`AnswerKey`), bukan untuk mahasiswa.

Pelaksanaan (13-4): `expected_results['U-03']['practice_imports']` menyimpan jumlah yang diharapkan per berkas (baris, diterima, gagal, dipakai). Rincian baris salah dan koreksinya dihitung dari `PracticeFiles::answerKey()`, karena tanggal di berkas mengikuti periode workspace sehingga tidak bisa ditulis tetap di paket data. Impor kelompok dikenali dari jumlah baris dan No. kunjungan baris pertama. Per berkas, lembar penilaian menampilkan:

| Baris kunci jawaban | Sesuai bila |
|---|---|
| Pemeriksaan awal | baris yang gagal saat diunggah = baris di kunci (mis. baris 9 dan 15) |
| Koreksi | setiap baris dikoreksi ke isi yang benar (tanggal dibandingkan sebagai waktu, kode tanpa beda huruf besar/kecil) atau dibuang bila dobel |
| Finalisasi | impor final dengan jumlah baris dipakai sesuai |
| Laporan dari impor (**tambahan**) | ada laporan Kunjungan final dari impor itu, tanpa saringan unit/penjamin, dengan total = baris dipakai. Ini langkah 5 bukti praktik di atas, ditambahkan agar dosen tidak perlu membuka ruang simulasi |

Bila berkas belum diimpor, hanya satu baris "Belum dikerjakan".

## Halaman

| Alamat | Isi |
|---|---|
| `/simulasi/ws/{ws}/sim-data/impor` | Daftar impor (nomor, templat, periode, nama berkas, jumlah baris per status, status). Tombol **Impor berkas**, unduh templat & berkas latihan. State kosong bergambar |
| `/simulasi/ws/{ws}/sim-data/impor/{impor}` | **Pemeriksaan awal**: kartu jumlah (total, diterima, gagal, dikoreksi, dibuang), tab *Baris gagal* / *Semua baris* / *Dikoreksi & dibuang* (tab ketiga **tambahan**, agar Analis mudah memeriksa hasil koreksi sebelum finalisasi). Koreksi lewat jendela kecil (sel salah ditandai, alasan wajib); sel yang dikoreksi ditandai dengan isi asli dicoret. Tombol finalisasi untuk Analis (nonaktif selama masih ada baris gagal). Ekspor **daftar kesalahan per baris** (.xlsx: kesalahan awal, isi asli, isi koreksi, alasan, pengoreksi, waktu). Pimpinan hanya melihat kartu jumlah. Setelah final (langkah 13-4): tombol **Olah di Rekap & Indikator** (langsung membuka rekap dengan sumber dan periode impor ini) |
| `/simulasi/ws/{ws}/sim-data/kamus` | Kamus data + kode referensi + unduh templat |
| Rekap & Indikator, Laporan, Data Sumber (sudah ada) | Saringan **Sumber data** + ekspor data di Data Sumber (lihat bagian di atas) |

Menu baru di grup **Sistem Informasi (U-03)**: "Impor & Validasi" dan "Kamus Data".

## Uji (Pest) yang harus lolos

- **Uji penerimaan U-03 (dokumen Bu Arum):** berkas latihan dasar → 20 baris, 18 diterima, 2 gagal dengan nomor baris yang benar (bisa ditelusuri) → koreksi → 20 diterima → final → rekap sumber impor periode yang sama: **total rekap = total laporan final = jumlah baris ekspor data**, juga dengan saringan unit/penjamin.
- Impor yang belum final tidak muncul sebagai pilihan sumber data; jenis rekap yang tidak berlaku (BOR, pendapatan, RME) ditolak untuk sumber impor.
- Laporan dari sumber impor menyimpan sumbernya, dan angka laporan final tidak berubah.
- Rekap transaksi aplikasi (Tahap 1) tidak berubah: test lama tetap lolos.
- Ketujuh jenis kesalahan terdeteksi, termasuk 30/02, waktu dilayani sebelum waktu daftar, dan No. RM yang tidak ada.
- Koreksi menyimpan isi asli, wajib alasan, dan tercatat di jejak aktivitas.
- Finalisasi ditolak bila masih ada baris gagal, ditolak untuk Operator Data, berhasil untuk Analis.
- Impor final terkunci (tidak bisa dikoreksi atau dihapus).
- Pengenal ganda antarimpor terdeteksi.
- Hak akses: Petugas Loket tidak bisa membuka halaman impor; Pimpinan melihat rekap tetapi tidak melihat baris pasien.
- Kelompok A tidak bisa melihat impor kelompok B; reset menghapus data impor dan arsip menyimpannya.
- Pembacaan tanggal: `05/01/2027 08:40`, `2027-01-05 08:40`, sel tanggal Excel, dan `30/02/2027` (ditolak).

## Pembagian langkah

| Langkah | Isi |
|---|---|
| 13-1 | Rancangan ini |
| 13-2 | Backend impor: migrasi, model, enum, izin, pemeriksa baris, action, berkas latihan & templat, test |
| 13-3 | Tampilan impor: daftar impor, pemeriksaan awal & koreksi, kamus data, daftar kesalahan |
| 13-4 | Sumber data impor di Rekap & Indikator, Laporan, Data Sumber (+ ekspor data), tombol "Olah di Rekap & Indikator", uji penerimaan U-03, kunci jawaban dosen ✅ |
| 14 | Demo pertukaran data (respons tiruan) + cek kepesertaan JKN tiruan, rancangan terpisah: [10-u03-pertukaran-data.md](10-u03-pertukaran-data.md) |

[← Daftar ERD](README.md)
