# Bab 4 · Kepala Lab

[← Bab 3](03-masuk-dan-akun.md) · [Daftar isi](README.md) · [Bab 5 →](05-dosen.md)

Kepala Lab mengelola **akun pengguna** dan **data induk akademik** (unit, mata kuliah & CPMK,
semester, ruang), memantau **kelas** semua dosen, **menyetujui pemakaian ruang**, dan memantau
pengelolaan lab (inventaris, kerusakan, pemeliharaan, peminjaman, checklist, logbook, laporan
kegiatan), serta **mengganti gambar tampilan**. Menu: **Beranda**, **Pengguna**, **Kelas**,
**Jadwal Ruang**, **Inventaris**, **Peminjaman**, **Kerusakan**, **Pemeliharaan**, **Checklist**,
**Logbook**, **Laporan Kegiatan**, **Data Induk**, dan **Tampilan**.

## 4.0 Beranda Kepala Lab

![Beranda Kepala Lab](img/02-beranda-kepala-lab.jpg)

| Bagian | Isi |
|---|---|
| Banner sambutan | Tanggal dan ringkasan lab (jumlah sesi, skenario terbit, jenis alat) |
| Kartu angka | **Mata kuliah**, **Skenario terbit**, **Sesi praktikum**, **Jenis alat** |
| **Pengguna aktif** | Jumlah akun aktif per peran |
| **Kondisi alat** | Jumlah alat per kondisi: Baik, Rusak ringan, Rusak berat, Diperbaiki |

## Halaman Kelola Pengguna

Klik **Pengguna** di menu samping.

![Kelola Pengguna](img/04-pengguna.jpg)

| Bagian | Fungsi |
|---|---|
| **Impor dari Excel** | Membuat banyak akun sekaligus ([4.4](#44-impor-banyak-pengguna-dari-excel)) |
| **Tambah pengguna** | Membuat satu akun ([4.1](#41-menambah-satu-pengguna)) |
| Tab **Semua / Kepala Lab / Dosen / Mahasiswa / Laboran / Nonaktif** | Menyaring daftar. Angka kecil = jumlah akun |
| Kotak **Cari** | Cari berdasarkan nama, email, NIM, atau NIDN |
| Kolom tabel | Nama & email, NIM/NIDN, peran, status (Aktif/Nonaktif), **Terakhir masuk** |
| **Ubah** | Mengubah data akun |
| **⋯** (titik tiga) | Menu **Kata sandi baru** dan **Nonaktifkan/Aktifkan** |

## 4.1 Menambah satu pengguna

1. Klik **Tambah pengguna**.

   ![Formulir tambah pengguna](img/05-form-pengguna.jpg)

2. Isi formulir:

   | Kolom | Aturan |
   |---|---|
   | **Nama lengkap** | Wajib |
   | **Email** | Wajib, tidak boleh sama dengan akun lain |
   | **NIM** | **Wajib bila peran Mahasiswa**. 5–20 karakter (angka/huruf/titik/strip), unik |
   | **NIDN** | Opsional, untuk dosen. Unik |
   | **Peran** | Centang minimal satu. Boleh lebih dari satu, contoh Dosen + Kepala Lab |
   | **Kata sandi (opsional)** | Kosongkan agar sistem membuat **kata sandi sementara** (disarankan). Bila diisi, minimal 8 karakter |

3. Klik **Buat akun**.
4. Bila kata sandi dikosongkan, muncul jendela **Kata sandi sementara**:

   ![Kata sandi sementara](img/06-sandi-sementara.jpg)

   - **Masuk dengan**: NIM/NIDN/email yang bisa dipakai login.
   - **Kata sandi**: klik **Salin** untuk menyalin.
   - ⚠️ Kata sandi ini **hanya tampil sekali**. Catat atau berikan langsung ke pengguna, lalu klik **Sudah dicatat**.
   - Minta pengguna segera menggantinya di **Pengaturan akun › Keamanan** ([Bab 3.4](03-masuk-dan-akun.md#b-keamanan-ganti-kata-sandi)).

> 💡 Contoh membuat akun **dosen**: centang **Dosen**, isi NIDN (opsional). Akun **laboran**:
> centang **Laboran**. Akun **mahasiswa**: centang **Mahasiswa** dan **wajib** isi NIM.

## 4.2 Mengubah data pengguna

1. Cari penggunanya, klik **Ubah** di barisnya.
2. Ubah nama, email, NIM/NIDN, atau peran. Kolom kata sandi boleh dibiarkan kosong (kata sandi tidak berubah).
3. Klik **Simpan perubahan**.

> ⚠️ Kepala Lab **tidak bisa melepas peran Kepala Lab dari akunnya sendiri**. Ini mencegah lab
> kehilangan admin.

## 4.3 Mengubah, membuat kata sandi baru, menonaktifkan

Klik tombol **⋯** di baris pengguna:

![Menu aksi lain](img/04b-menu-aksi.jpg)

| Menu | Hasilnya |
|---|---|
| **Kata sandi baru** | Membuat kata sandi sementara baru (tampil sekali). Kata sandi lama **langsung tidak berlaku**. Dipakai bila pengguna lupa kata sandi |
| **Nonaktifkan** | Akun tidak bisa masuk. Bila sedang login, ia langsung dikeluarkan. Data dan riwayatnya **tetap tersimpan** |
| **Aktifkan** | Muncul pada akun nonaktif (lihat tab **Nonaktif**). Akun bisa masuk lagi |

Web akan meminta konfirmasi dulu sebelum menjalankan **Kata sandi baru** dan **Nonaktifkan**.

> ⚠️ Kepala Lab tidak bisa menonaktifkan akunnya sendiri.
>
> 💡 **Nonaktifkan, jangan hapus.** Mahasiswa yang lulus atau cuti cukup dinonaktifkan, agar
> nilai, presensi, dan jejak aktivitasnya tetap ada.

## 4.4 Impor banyak pengguna dari Excel

Cocok untuk memasukkan satu angkatan mahasiswa sekaligus (maksimal **500 baris** per berkas).

![Halaman impor](img/07-impor.jpg)

### Langkah 1: Unduh template

Klik **Pengguna › Impor dari Excel › Unduh template Excel**. Berkas `.xlsx` berisi dua lembar:

- Lembar **Pengguna**: kolom `nama`, `email`, `nim`, `nidn`, `peran`. Isi di sini.
- Lembar **Petunjuk**: penjelasan dan contoh.

### Langkah 2: Isi data

| Kolom | Isi |
|---|---|
| `nama` | Nama lengkap (wajib) |
| `email` | Email (wajib, unik) |
| `nim` | Wajib untuk mahasiswa |
| `nidn` | Opsional |
| `peran` | `Mahasiswa`, `Dosen`, `Laboran`, atau `Kepala Lab`. Lebih dari satu dipisah koma, contoh `Dosen, Kepala Lab`. **Bila kosong tapi NIM diisi → dianggap Mahasiswa** |

- Satu baris = satu orang, mulai baris 2 (baris 1 judul kolom).
- Hanya lembar **pertama** yang dibaca.
- Boleh juga berkas `.csv` (pemisah `;` atau `,`). Ukuran maksimal **2 MB**.

### Langkah 3: Unggah & periksa

1. Klik **Pilih berkas**, pilih berkasnya.
2. Sistem langsung memeriksa setiap baris **tanpa menyimpan dulu**:

   ![Pratinjau impor](img/08-impor-pratinjau.jpg)

   - Chip hijau **"x siap diimpor"** dan merah **"x bermasalah, akan dilewati"**.
   - Kolom **Hasil periksa**: **Siap**, atau alasan masalahnya. Contoh: *NIM ini sudah dipakai akun lain*,
     *NIM wajib diisi untuk mahasiswa*, *Peran tidak dikenal*, *Email sama dengan baris 2*.
3. Perbaiki baris yang bermasalah di Excel lalu unggah ulang, **atau** lanjutkan saja (baris bermasalah dilewati).
4. Klik **Impor x akun**, lalu setujui konfirmasinya.
5. Setelah selesai, klik **Unduh daftar kata sandi (CSV)**: berkas berisi nama, login, email, peran, dan
   kata sandi sementara tiap akun (bisa dibuka di Excel).
   ⚠️ Setelah halaman ditutup, kata sandi ini **tidak bisa dilihat lagi** (hanya bisa dibuat ulang per akun
   lewat **⋯ › Kata sandi baru**). Simpan baik-baik dan bagikan ke masing-masing pengguna secara pribadi.
6. Klik **Impor berkas lain** bila masih ada berkas berikutnya.

Klik **Batal** untuk membatalkan dan memilih berkas lain.

## 4.5 Memantau kelas

Klik **Kelas** di menu samping. Halaman ini memuat **semua kelas** di laboratorium, dari semua dosen.

![Daftar semua kelas](img/139-admin-kelas.jpg)

- Saring dengan pilihan **Semester** dan kotak **Cari kelas** (kode/nama mata kuliah, rombel, atau nama dosen).
- Kolom tabel: mata kuliah, kelas, semester, **Dosen pengampu**, jumlah mahasiswa, kelompok, dan sesi.
- **Lihat** membuka halaman kelas dalam **Mode lihat** (daftar mahasiswa, kelompok, dan sesi tanpa
  tombol ubah). Kelas dibuat dan diisi oleh dosen pengampu ([Bab 5.17](05-dosen.md#517-kelas--kelompok)).

## 4.6 Data induk akademik

Klik **Data Induk**. Data dasar ini dipakai di seluruh web dan terbagi dalam empat tab. Dosen dan
laboran bisa melihatnya, tetapi hanya Kepala Lab yang bisa mengubah.

### a. Unit praktik

![Tab Unit praktik](img/134-data-induk-unit.jpg)

Enam unit fungsi praktik sesuai Panduan Bab 2.3. Kartu unit memuat kode, nama, fokus kegiatan,
mata kuliah yang terpetakan, dan jumlah skenario serta jenis alat. Klik **Ubah** untuk mengganti
**Nama unit**, **Fokus kegiatan**, **Keterangan**, dan **Warna penanda** (pilihan warna mengikuti
palet SILAKES). **Kode unit tetap** (U-01 … U-06). Unit U-04 bertanda **Ditunda** karena modulnya
menunggu konfirmasi mitra.

### b. Mata kuliah & CPMK

![Tab Mata kuliah & CPMK](img/135-data-induk-mk.jpg)

- **Tambah mata kuliah**: isi **Kode** (huruf besar, angka, titik, atau tanda hubung, mis. `ADK-213`),
  **Nama mata kuliah**, **SKS** (1–6), lalu centang **Unit praktik yang dipakai** (Panduan Bab 6.3).
- Angka di kolom **CPMK** berwarna merah bila mata kuliah belum punya CPMK. Skenario wajib menautkan
  CPMK, jadi lengkapi dulu sebelum dosen menyusun skenario.
- Klik **CPMK** pada baris mata kuliah untuk mengelola CPMK-nya:

![Kelola CPMK](img/136-data-induk-cpmk.jpg)

  isi **Kode** (mis. `CPMK-3`) dan **Rumusan**, lalu **Tambah CPMK**. Ikon pensil mengubah, ikon tempat
  sampah menghapus. CPMK yang sudah ditautkan ke skenario tidak bisa dihapus.
- Menu **⋯** berisi **Ubah** dan **Hapus**. Mata kuliah yang sudah punya kelas atau skenario tidak bisa dihapus.

### c. Semester

![Tab Semester](img/137-data-induk-semester.jpg)

- **Tambah semester**: isi **Nama semester** (mis. `Ganjil 2027/2028`), tanggal **Mulai** dan **Selesai**.
  Rentang tanggal tidak boleh tumpang tindih dengan semester lain.
- Hanya **satu semester aktif**. Klik **Jadikan aktif** untuk berpindah; semester aktif tampil di topbar
  semua pengguna dan menjadi saringan bawaan di menu Kelas. Semester pertama otomatis aktif.
- Semester aktif, atau semester yang sudah punya kelas, tidak bisa dihapus.

### d. Ruang

Kartu ruang memuat **Kapasitas**, **Luas**, jumlah **Sesi mendatang**, dan **Batas menurut luas**.
Klik **Tambah ruang** (atau **⋯ › Ubah**):

![Form ruang dengan batas kapasitas](img/138-data-induk-ruang-form.jpg)

- Isi **Nama ruang**, **Zona / pemakaian**, **Luas (m²)**, **Kapasitas (orang)**, dan **Catatan**.
- Sesuai Panduan Bab 3.2, ruang praktik butuh **±2,5 m² per mahasiswa**. Begitu luas diisi, muncul
  keterangan *Menurut luasnya, ruang ini muat paling banyak N orang*. Kapasitas melebihi batas itu ditolak.
  Contoh: 30 m² ÷ 2,5 = **12 orang**; 50 m² → **20 orang**.
- Kapasitas inilah yang dicek saat dosen menjadwalkan sesi (kelas lebih besar dari kapasitas ditolak).
- Ruang yang masih punya sesi mendatang atau pemesanan yang menunggu/disetujui tidak bisa dihapus.
  Ruang yang sudah dihapus tetap tampil namanya di riwayat sesi lama.

## 4.7 Pengelolaan lab: memantau & menyetujui

Pengelolaan lab sehari-hari dikerjakan laboran ([Bab 7](07-laboran.md)). Kepala Lab membuka
halaman yang sama untuk memantau, dengan hak berikut:

| Menu | Hak Kepala Lab | Cara pakai |
|---|---|---|
| **Jadwal Ruang** | Lihat **dan setujui/tolak** permintaan pemakaian ruang, serta **Pesan ruang** | Sama seperti laboran, [Bab 7.1](07-laboran.md#71-jadwal-ruang--pemesanan) |
| **Inventaris** | Lihat daftar & detail alat, **Cetak label QR** | [Bab 7.2](07-laboran.md#72-inventaris-alat) |
| **Peminjaman**, **Kerusakan**, **Pemeliharaan** | Lihat | [Bab 7.3–7.5](07-laboran.md#73-laporan-kerusakan) |
| **Checklist**, **Logbook** | Lihat & cetak logbook | [Bab 7.6–7.7](07-laboran.md#76-checklist-kesiapan-penutupan-dan-k3) |
| **Laporan Kegiatan** | Lihat & cetak per bulan/semester untuk dilaporkan ke Prodi | [Bab 7.8](07-laboran.md#78-laporan-kegiatan-lab) |

![Jadwal ruang dibuka Kepala Lab: bisa memeriksa dan menyetujui](img/175-admin-jadwal.jpg)

Halaman yang hanya untuk dilihat memakai tanda **Mode lihat** di atasnya, dan tombol ubah tidak
ditampilkan.

![Inventaris dalam mode lihat untuk Kepala Lab](img/176-admin-inventaris.jpg)

> 💡 Untuk laporan bulanan ke Prodi: buka **Laporan Kegiatan**, pilih bulan, klik **Cetak / PDF**.
> Lampirkan juga **Logbook › Cetak** bulan yang sama.

## 4.8 Mengganti gambar tampilan

Gambar di halaman publik, halaman masuk, banner sambutan, dan ruang simulasi bisa diganti tanpa
mengubah kode, misalnya dengan foto lab sendiri atau ilustrasi pilihan Prodi. Buka menu **Tampilan**.

![Halaman Pengaturan Tampilan](img/182-admin-tampilan.jpg)

Gambar dikelompokkan per tempat pemakaiannya: **Halaman publik**, **Masuk & beranda peran**,
**Ruang simulasi**, **Lainnya**, dan **Keadaan kosong**. Setiap kartu menunjukkan gambar yang sedang
dipakai, tempat pemakaiannya, dan **saran ukuran**. Chip **Bawaan** = gambar asli SILAKES;
**Unggahan** = gambar yang sudah diganti.

**Cara mengganti:**

1. Klik **Unggah** (atau **Ganti**) pada kartu gambar.
2. Klik **Pilih berkas gambar**. Format **JPG, PNG, atau WebP**, paling besar **5 MB**. Pratinjau langsung muncul.
3. Isi **Keterangan gambar** (teks alternatif untuk pembaca layar), misalnya `Meja loket pendaftaran di ruang praktik`. Wajib, minimal 5 huruf.
4. Klik **Simpan**. Gambar baru langsung dipakai di semua halaman.

![Jendela unggah gambar](img/183-admin-tampilan-unggah.jpg)

- Gambar besar **diperkecil otomatis** ke lebar 1600 px, dan data lokasi/kamera (EXIF) dibuang.
- Untuk gambar berlatar transparan (sambutan, login, logo RS), unggah **PNG** agar latar transparannya tetap.
- Berkas **SVG tidak diterima** karena bisa berisi skrip.
- Hanya ingin memperbaiki keterangan? Klik **Ganti**, kosongkan berkas, ubah keterangan, lalu **Simpan**.
- Klik **Bawaan** untuk mengembalikan gambar asli. Berkas unggahan ikut dihapus.
- Setiap penggantian tercatat di jejak aktivitas (siapa dan kapan).

> ⚠️ **Sebelum mengunggah:** pakai foto milik sendiri atau berlisensi jelas; jangan menampilkan wajah
> orang tanpa izin, data pribadi, atau layar berisi data; jangan memakai logo BPJS, Kemenkes,
> SATUSEHAT, atau logo kampus sebelum disetujui Prodi.

> 💡 Foto **latar beranda** tertutup gradasi ungu di sisi kiri agar teks tetap terbaca. Pilih foto
> mendatar (sekitar 1500×640) yang bagian kanannya menarik. Daftar lengkap slot dan ukurannya ada di
> `docs/gambar.md`.

## 4.9 Yang belum tersedia untuk Kepala Lab (menyusul)

Semua fitur Kepala Lab di **Tahap 1** sudah tersedia. Yang menyusul di Tahap 2: **cadangan & pemulihan
data**, serta laporan semester untuk Prodi/Fakultas di Tahap 3. Lihat
[Bab 15](15-riwayat-pembaruan.md#rencana-berikutnya).

[← Bab 3](03-masuk-dan-akun.md) · [Daftar isi](README.md) · [Bab 5 →](05-dosen.md)
