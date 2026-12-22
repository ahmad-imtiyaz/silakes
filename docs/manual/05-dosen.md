# Bab 5 · Dosen

[← Bab 4](04-kepala-lab.md) · [Daftar isi](README.md) · [Bab 6 →](06-mahasiswa.md)

Dosen menjalankan **sesi praktikum**: menyiapkan ruang simulasi, membuka presensi, membagi peran
simulasi, memantau kelompok, dan me-reset bila perlu. Menu: **Beranda** dan **Sesi Praktikum**.

> ℹ️ Kelas, kelompok, dan skenario saat ini **disiapkan lewat data awal** (seeder). Halaman untuk
> membuatnya sendiri (wizard skenario, rubrik) menyusul di langkah berikutnya.

## 5.0 Beranda Dosen

![Beranda Dosen](img/12-beranda-dosen.jpg)

- Banner sambutan: berapa sesi yang sedang berjalan.
- Kartu angka: **Kelas diampu**, **Mahasiswa**, **Skenario terbit**, **Sesi berjalan**.
- **Sesi mendatang**: kartu sesi berikutnya. Klik kartunya untuk membuka. **Semua sesi** membuka daftar lengkap.

## 5.1 Daftar sesi praktikum

Klik **Sesi Praktikum** di menu samping.

![Daftar sesi](img/13-daftar-sesi.jpg)

Hanya sesi untuk **kelas yang kamu ampu** yang tampil. Klik **Kelola** untuk membuka sesi.

> ⚠️ Membuka sesi milik dosen lain menampilkan halaman **403 Akses tidak diizinkan**. Itu normal.

## 5.2 Alur status sesi

```
 Direncanakan ──[Siapkan sesi]──► Siap ──[Buka sesi]──► Berjalan
  (jadwal ada)            (ruang simulasi dibuat)     (presensi dibuka, kelompok bekerja)
```

Halaman sesi menampilkan tiga langkah ini di bagian atas: langkah yang sudah lewat bertanda ✓ hijau,
langkah saat ini bertanda angka ungu.

## 5.3 Menyiapkan lalu membuka sesi

### a. Siapkan sesi (status Direncanakan → Siap)

![Sesi yang masih direncanakan](img/14-sesi-direncanakan.jpg)

Klik **Siapkan sesi**. Sistem otomatis:

1. Membuat **ruang simulasi** untuk setiap kelompok (mode kelompok) atau setiap mahasiswa (mode individu).
2. Mengisi tiap ruang dengan **paket data** skenario (contoh: *RSU Sehat Bersama – Poli Umum & Rawat Inap*):
   unit layanan, dokter, tempat tidur, tarif, 20 pasien, dan 5 kunjungan riwayat. Skenario U-03 memakai
   paket **Data Sebulan** yang berisi riwayat 30 hari ([Bab 12.0](12-u03-sistem-informasi.md#120-data-untuk-latihan-paket-data-sebulan)).
3. **Membagi peran simulasi** ke anggota secara bergiliran, sesuai daftar **Peran skenario**
   (chip di kanan atas daftar kelompok). Peran bisa diubah sesudahnya.

### b. Buka sesi (status Siap → Berjalan)

Klik **Buka sesi**. Muncul **kode presensi** besar:

![Sesi berjalan](img/15-sesi-berjalan.jpg)

- **Kode presensi** (contoh `NGUQNT`): tampilkan di layar kelas. Mahasiswa mengetiknya di halaman praktikum ([Bab 6](06-mahasiswa.md)).
- **Mahasiswa hadir** (contoh `1 / 20`): bertambah otomatis setiap 10 detik.
- Mahasiswa yang sudah presensi bertanda ✓ hijau di samping namanya.

## 5.4 Mengatur peran simulasi mahasiswa

Setiap kartu kelompok menampilkan anggota beserta chip perannya. Untuk mengubah:

1. Klik ikon **pensil** (✎) di baris mahasiswa.

   ![Atur peran simulasi](img/16-atur-peran.jpg)

2. Centang peran yang diberikan. Peran dikelompokkan per unit:
   - **U-01**: Petugas Loket, Petugas Admisi/Bangsal, Petugas Penunjang
   - **U-02**: Petugas Rekam Medis, Petugas Pengodean, Petugas Pelayanan
   - **U-03**: Operator Data, Analis, Pimpinan
   - **U-05**: Kasir
3. Klik **Simpan peran**.

> 💡 Satu mahasiswa boleh memegang **beberapa peran**. Di ruang simulasi ia berganti peran lewat
> **Bertugas sebagai**. Untuk latihan sendirian (mis. mencoba [Bab 13](13-latihan-lengkap.md)),
> berikan semua peran yang dibutuhkan ke satu mahasiswa.
>
> 💡 Peran yang dibutuhkan per tugas: lihat tabel di [Bab 8.4](08-ruang-simulasi.md#84-peran-simulasi-dan-menu-yang-muncul).
> Contoh: latihan kasir butuh **Kasir**; koreksi pembayaran butuh **Pimpinan**.

## 5.5 Memantau kelompok

Klik **Pantau** di kartu kelompok. Kamu masuk ke ruang simulasi kelompok itu sebagai
**Dosen pengampu (mode baca)**:

- Bisa melihat semua halaman, data, isi klinis RME, dan laporan.
- **Tidak bisa** mengubah apa pun (tombol aksi disembunyikan), agar hasil kerja mahasiswa tetap asli.

Kembali lewat **Kembali ke halaman praktikum** di kiri bawah, atau tombol Back browser.

## 5.6 Arsipkan lalu reset ruang simulasi

Dipakai bila kelompok ingin mengulang dari awal (misalnya salah memilih pasien). Tombol **Reset**
muncul saat sesi berstatus **Siap** atau **Berjalan**.

1. Klik **Reset** di kartu kelompok.

   ![Reset ruang simulasi](img/17-reset.jpg)

2. Isi **Alasan reset** (wajib), contoh *Kelompok salah memilih pasien dan ingin mengulang*.
3. Klik **Arsipkan lalu reset**.

Yang terjadi:
- Seluruh hasil kerja kelompok **disimpan dulu sebagai arsip** (tidak hilang).
- Data ruang simulasi kembali **persis seperti awal sesi**.
- Keterangan di bawah nama kelompok bertambah, contoh `reset 1× · 1 arsip`.
- Peran simulasi anggota **tidak berubah**.

## 5.7 Yang belum tersedia untuk dosen (menyusul)

Membuat kelas & kelompok, wizard skenario, paket data sendiri, rubrik, penilaian, rekap nilai,
pantau langsung (dasbor kemajuan), dan pengajuan booking ruang. Lihat [Bab 15](15-riwayat-pembaruan.md#rencana-berikutnya).

[← Bab 4](04-kepala-lab.md) · [Daftar isi](README.md) · [Bab 6 →](06-mahasiswa.md)
