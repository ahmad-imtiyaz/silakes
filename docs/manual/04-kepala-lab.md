# Bab 4 · Kepala Lab

[← Bab 3](03-masuk-dan-akun.md) · [Daftar isi](README.md) · [Bab 5 →](05-dosen.md)

Kepala Lab mengelola **akun pengguna** dan melihat ringkasan laboratorium. Menu: **Beranda** dan **Pengguna**.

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

## 4.5 Yang belum tersedia untuk Kepala Lab (menyusul)

Data induk akademik (unit, mata kuliah, CPMK, semester, ruang), rekap nilai, laporan lab, dan
**/admin/tampilan** (mengganti gambar/ilustrasi). Lihat [Bab 14](14-riwayat-pembaruan.md#rencana-berikutnya).

[← Bab 3](03-masuk-dan-akun.md) · [Daftar isi](README.md) · [Bab 5 →](05-dosen.md)
