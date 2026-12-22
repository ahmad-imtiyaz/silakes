# Bab 15 · Riwayat pembaruan

[← Bab 14](14-faq.md) · [Daftar isi](README.md)

Catatan fitur yang ditambahkan di setiap langkah pembangunan, dari yang terbaru. Manual ikut
diperbarui setiap kali ada fitur baru.

## 23 Des 2026: Langkah 2f (Pengumpulan, penilaian rubrik, rekap nilai)

**Baru:**
- **Mahasiswa**: checklist **Langkah praktik** (siapa & kapan mencentang), **refleksi kelompok** dengan
  simpan draf, tombol **Kumpulkan hasil**, **rubrik terbuka** sebelum praktik, dan menu **Nilai**
  (rincian skor per kriteria, umpan balik, nilai penyesuaian) ([Bab 6.5–6.8](06-mahasiswa.md#65-mencentang-langkah-praktik)).
- **Dosen**: menu **Penilaian** (perlu dinilai / sudah dinilai / masih dikerjakan), **lembar penilaian**
  berisi bukti kerja (hasil kerja, langkah, kontribusi anggota, refleksi, jejak aktivitas) dan rubrik
  dengan **nilai akhir otomatis**, umpan balik, **penyesuaian nilai per anggota** (alasan wajib), dan
  **Kembalikan untuk diperbaiki** ([Bab 5.8–5.9](05-dosen.md#58-menu-penilaian)).
- **Rekap nilai** per sesi + unduh **Excel/CSV** + **cetak/PDF** ([Bab 5.10](05-dosen.md#510-rekap-nilai--unduh)).
- Tombol **Tutup sesi**: hasil yang belum dikumpulkan ikut dikumpulkan otomatis. Status sesi kini lima
  tahap: Direncanakan → Siap → Berjalan → **Ditutup** → **Dinilai** ([Bab 5.7](05-dosen.md#57-menutup-sesi)).
- **Mode baca** untuk mahasiswa setelah hasil dikumpulkan: menu peran tetap tampil, data tidak bisa
  diubah ([Bab 8.6](08-ruang-simulasi.md#86-mode-baca)).
- Jejak aktivitas kini juga mencatat pendaftaran pasien & kunjungan, selesai dilayani, alih poli,
  rujukan, serta permintaan & hasil penunjang (dipakai untuk menghitung kontribusi anggota).
- Manual: Bab 5 & 6 diperluas, **Bab 8.6 Mode baca**, **Latihan F**, tanya jawab pengumpulan & penilaian.

**Perubahan kecil:**
- Reset ruang simulasi mengembalikan hasil yang sudah **Dikumpulkan** ke **Dikerjakan**. Hasil yang
  sudah **Dinilai** tetap tidak bisa di-reset.

## 23 Des 2026: Langkah 2e (U-03 Sistem Informasi)

**Baru:**
- **Dasbor operasional**: kunjungan (baru/lama), median waktu tunggu, BOR/ALOS/BTO/TOI, kelengkapan RME,
  pendapatan, tren per hari, status tempat tidur, 10 besar diagnosis. Saringan periode, unit, penjamin.
  Ikon ⓘ menampilkan definisi, rumus, sumber, dan nilai acuan ([Bab 12](12-u03-sistem-informasi.md)).
- **Rekap & indikator**: enam jenis rekap (kunjungan, waktu tunggu, indikator tempat tidur, 10 besar
  diagnosis, pendapatan, kelengkapan RME) dengan baris total, perhitungan, dan **kamus indikator**.
- **Laporan draf → final**: catatan analisis, finalisasi membekukan angka, laporan final tidak bisa diubah/dihapus.
- **Ekspor Excel/CSV** dan **cetak/PDF** berlabel simulasi. Angkanya selalu sama dengan layar.
- **Data sumber**: menelusuri angka dasbor ke baris kunjungan, rawat inap, pembayaran, dan kelengkapan RME
  (hanya Operator Data & Analis; Pimpinan cukup angka agregat).
- Paket data baru **RSU Sehat Bersama – Data Sebulan**: 40 pasien riwayat dan ± 190 kunjungan 30 hari
  terakhir (rawat inap, RME final, tagihan lunas).
- Data demo: skenario dan sesi U-03 (**ADK-204 Sistem Informasi Kesehatan**, Kelas 4B, Dosen Demo 3).
  `DemoSeeder` kini aman dijalankan ulang ([Bab 2.5](02-menyalakan-web.md#25-mengembalikan-data-demo-ke-awal)).
- Manual: **Bab 12 U-03** baru, **Latihan E**, tanya jawab dasbor & laporan. Bab Latihan, Tanya jawab,
  dan Riwayat bergeser menjadi Bab 13–15.

**Perubahan kecil:**
- Grafik dibuat dengan komponen HTML/CSS sendiri (tanpa Chart.js): lebih ringan, ikut tercetak, dan
  warnanya mengikuti token ungu.

## 22 Des 2026: Langkah 2d (Kelola Pengguna + Tagihan & Kasir) + Manual Book

**Baru:**
- **Kelola Pengguna** untuk Kepala Lab: tambah/ubah akun, peran ganda, kata sandi sementara (tampil sekali),
  buat kata sandi baru, nonaktifkan/aktifkan, impor dari Excel/CSV dengan pratinjau per baris dan unduh
  daftar kata sandi ([Bab 4](04-kepala-lab.md)).
- Akun nonaktif otomatis dikeluarkan dan tidak bisa masuk.
- **U-05B Tagihan & Kasir**: tagihan dari layanan selesai (harga beku), perbarui rincian, finalisasi,
  pembayaran tunai/non-tunai/dijamin penjamin, bayar sebagian, hitung kembalian + peringatan uang kurang,
  kuitansi cetak, koreksi pembayaran oleh Pimpinan, rekap kas harian + cetak ([Bab 11](11-u05b-tagihan-kasir.md)).
- Tombol **Buat tagihan / Buka tagihan** di detail kunjungan.
- Paket data: semua kunjungan riwayat kini punya rincian layanan, plus pasien Umum **Budi Santoso**
  (`SIM-000002`) untuk latihan bayar tunai.
- **Manual book** ini (14 bab, 60+ gambar).

**Perbaikan:**
- Tabel Pengguna tidak lagi terpotong di layar 1366 px (aksi tambahan pindah ke menu ⋯).
- Nominal negatif tampil `-Rp190.000` (sebelumnya `Rp-190.000`).
- Judul halaman pengaturan akun kini berbahasa Indonesia.
- Tombol **Hapus akun** mandiri dihapus; akun cukup dinonaktifkan Kepala Lab.

## 22 Des 2026: Langkah 2c (U-02 Rekam Medis)

- Indeks pasien, berkas fisik dengan sistem angka akhir, pinjam-kembali berkas (tracer), berkas terlambat.
- RME latihan: draf, cek kelengkapan, verifikasi, pengodean + pemeriksaan kode, diagnosis utama,
  finalisasi, adendum dengan riwayat versi.
- Isi klinis terkunci untuk peran tanpa hak + log akses (termasuk yang ditolak).
- Permintaan salinan RME: catat → setujui/tolak → serahkan.
- Paket data membawa kunjungan riwayat untuk latihan U-02 ([Bab 10](10-u02-rekam-medis.md)).

## 22 Des 2026: Langkah F (tampilan) & 2b (U-01 Pelayanan)

- Tampilan ungu sesuai warna fakultas, ilustrasi orisinal, beranda tiap peran, halaman sesi dosen dan mahasiswa.
- Ruang simulasi: pemilih **Bertugas sebagai**, banner simulasi, menu sesuai peran.
- U-01: pendaftaran + cek duplikasi, antrean, detail kunjungan, layanan dengan harga beku, penunjang,
  alih poli, rujuk, batal, rawat inap (admisi, papan tempat tidur, pindah, pulang, biaya kamar otomatis) ([Bab 9](09-u01-pelayanan.md)).
- Perbaikan tombol **Panggil** antrean.

## 22 Des 2026: Langkah 2a (mesin sesi praktikum)

- Sesi: Siapkan → Buka, kode presensi, ruang simulasi per kelompok/individu, pembagian peran otomatis,
  atur peran, **arsip lalu reset** ([Bab 5](05-dosen.md)).

## 22 Des 2026: Langkah 1 (fondasi)

- Laravel 13 + Livewire + Tailwind, database sesuai ERD Tahap 1, 4 peran aplikasi, login NIM/NIDN/email,
  registrasi publik dimatikan, data dasar dan data demo, pemeriksaan otomatis di GitHub (CI).

## 22 Des 2026: Rancangan

- Rancangan SILAKES disetujui dosen. Masukan: warna dasar ungu, U-04 Mutu & mutu lab **ditunda**,
  tampilan tidak kaku (pakai ilustrasi).
- ERD Tahap 1 di `docs/erd/`.

---

## Rencana berikutnya

Urutan bisa berubah sesuai kebutuhan dosen.

| Langkah | Fitur | Bab manual yang akan ditambah/diperbarui |
|---|---|---|
| Berikutnya | Kelas & kelompok, **wizard skenario**, kelola rubrik + template | Bab 5 |
| | Data induk akademik (unit, mata kuliah, CPMK, semester, ruang) | Bab 4 |
| | **Lab**: jadwal & booking ruang, inventaris (QR & foto), checklist, logbook | Bab 7 |
| | Halaman publik + **/admin/tampilan** (ganti gambar) | Bab 3, Bab 4 |
| Tahap 2 | U-05A SDM, U-05B lanjutan, U-05C Logistik, U-06 Puskesmas, impor data U-03, peminjaman & pemeliharaan alat, cadangan data | Bab baru per modul |
| Ditunda | U-04 Mutu & Keselamatan Pasien, mutu lab | – |

[← Bab 14](14-faq.md) · [Daftar isi](README.md)
