# Bab 14 · Riwayat pembaruan

[← Bab 13](13-faq.md) · [Daftar isi](README.md)

Catatan fitur yang ditambahkan di setiap langkah pembangunan, dari yang terbaru. Manual ikut
diperbarui setiap kali ada fitur baru.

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
| Berikutnya | **U-03 Sistem Informasi**: rekap, dasbor operasional, laporan & ekspor dari data U-01/U-02/U-05B | Bab baru U-03 |
| | Pengumpulan hasil praktik, **penilaian rubrik**, rekap nilai + ekspor Excel/PDF | Bab 5, Bab 6 |
| | Kelas & kelompok, **wizard skenario**, rubrik + template | Bab 5 |
| | Data induk akademik (unit, mata kuliah, CPMK, semester, ruang) | Bab 4 |
| | **Lab**: jadwal & booking ruang, inventaris (QR & foto), checklist, logbook | Bab 7 |
| | Halaman publik + **/admin/tampilan** (ganti gambar) | Bab 3, Bab 4 |
| Tahap 2 | U-05A SDM, U-05B lanjutan, U-05C Logistik, U-06 Puskesmas, impor data U-03, peminjaman & pemeliharaan alat, cadangan data | Bab baru per modul |
| Ditunda | U-04 Mutu & Keselamatan Pasien, mutu lab | – |

[← Bab 13](13-faq.md) · [Daftar isi](README.md)
