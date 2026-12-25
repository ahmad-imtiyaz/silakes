# Bab 1 · Pengenalan SILAKES

[← Daftar isi](README.md) · [Bab 2 →](02-menyalakan-web.md)

## 1.1 SILAKES itu apa?

SILAKES adalah web untuk **laboratorium simulasi** Prodi S1 Administrasi Kesehatan. Lab ini
**bukan klinik**: tidak ada pasien sungguhan, diagnosis, atau tindakan medis. Mahasiswa berlatih
pekerjaan **administrasi** fasilitas kesehatan, misalnya mendaftarkan pasien, mengelola rekam
medis, membuat tagihan, dan menyusun laporan, di sebuah rumah sakit **fiktif** bernama
**RSU Sehat Bersama**.

Bayangkan "mini-SIMRS" (Sistem Informasi Manajemen Rumah Sakit) untuk latihan. Mahasiswa memerankan
petugas loket, petugas rekam medis, kasir, dan peran lain, persis seperti di rumah sakit, tetapi
semua datanya buatan.

## 1.2 Tiga pilar

| Pilar | Isi | Status sekarang |
|---|---|---|
| **A. Simulasi praktik** | Aplikasi praktik (mini-SIMRS & mini-SIMPUS) dengan rumah sakit dan Puskesmas fiktif. Data antarmodul saling tersambung | U-01, U-02, U-03 (dasbor & laporan), dan U-05B (tagihan & kasir) **sudah bisa dipakai** |
| **B. Pembelajaran praktikum** | Kelas, skenario, sesi praktikum, presensi, peran simulasi, penilaian | **Kelas & kelompok**, **wizard skenario**, **templat rubrik**, penjadwalan sesi, presensi, peran, reset, pengumpulan, **penilaian rubrik**, rekap nilai **sudah ada** |
| **C. Pengelolaan lab** | Jadwal/booking ruang, inventaris alat, peminjaman, pemeliharaan, kerusakan, logbook, checklist, laporan kegiatan | **Semua sudah ada**: jadwal & pemesanan ruang (cek bentrok & kapasitas 2,5 m²/orang), inventaris + label QR & foto, peminjaman, pemeliharaan, laporan kerusakan, checklist kesiapan/penutupan/K3, logbook otomatis, laporan kegiatan. Lihat [Bab 7](07-laboran.md) |

## 1.3 Unit praktik (modul simulasi)

| Kode | Unit | Status |
|---|---|---|
| U-01 | Administrasi Pelayanan Kesehatan (pendaftaran, kartu pasien, tiket antrean, rawat jalan, penunjang, rawat inap) | ✅ Sudah ada, lihat [Bab 9](09-u01-pelayanan.md) |
| U-02 | Rekam Medis & Informasi Kesehatan (indeks pasien & kasus, berkas, RME + lampiran, kode, finalisasi, adendum, kerahasiaan) | ✅ Sudah ada, lihat [Bab 10](10-u02-rekam-medis.md) |
| U-03 | Sistem Informasi Manajemen Kesehatan: **dasbor, rekap, laporan & ekspor** | ✅ Sudah ada, lihat [Bab 12](12-u03-sistem-informasi.md). Impor & pertukaran data: Tahap 2 |
| U-04 | Manajemen Mutu & Keselamatan Pasien | ⏸️ Ditunda (menunggu konfirmasi mitra) |
| U-05A | Manajemen SDM | ⏳ Tahap 2 |
| U-05B | Manajemen Keuangan: **tarif per periode, tagihan & kasir** | ✅ Sudah ada, lihat [Bab 11](11-u05b-tagihan-kasir.md). Anggaran, belanja, dll. menyusul |
| U-05C | Manajemen Logistik | ⏳ Tahap 2 |
| U-06 | Manajemen Puskesmas & Program Kesehatan | ⏳ Tahap 2 |

Daftar periksa lengkap setiap menu dokumen rancangan dosen (sudah ada / sebagian / menyusul) ada di
[Bab 16](16-kesesuaian-dokumen.md).

## 1.4 Dua macam "peran" (penting!)

Ini konsep yang paling sering membingungkan, jadi pahami dulu bedanya.

### a. Peran aplikasi: siapa kamu di kampus

Menentukan **halaman** apa yang bisa dibuka setelah login.

| Peran aplikasi | Contoh pekerjaan di SILAKES |
|---|---|
| **Kepala Lab** | Membuat dan mengelola akun pengguna, mengelola data induk (unit, mata kuliah & CPMK, semester, ruang), memantau semua kelas, menyetujui pemakaian ruang, memantau pengelolaan lab dan mencetak laporan kegiatan, mengganti gambar tampilan |
| **Dosen** | Membuat kelas, mengisi mahasiswa, dan membagi kelompok, menyusun skenario lewat wizard dan templat rubrik, menjadwalkannya, menyiapkan, membuka, dan menutup sesi praktikum, membagi peran simulasi, memantau, me-reset, menilai dengan rubrik, mengunduh rekap nilai, mengajukan pemakaian ruang, meminjam alat, melapor kerusakan |
| **Mahasiswa** | Presensi, masuk ruang simulasi, mengerjakan praktik, menulis refleksi, mengumpulkan hasil, melihat nilai, meminjam alat, melapor kerusakan |
| **Laboran** | Menyetujui pemakaian ruang, mengelola inventaris & label QR, memproses peminjaman, menangani kerusakan, mencatat pemeliharaan, mengisi checklist, memaraf logbook, mencetak laporan kegiatan |

Tanpa akun pun, siapa saja bisa membuka **halaman publik** (beranda, unit praktik, jadwal lab, tata tertib),
lihat [Bab 3.0](03-masuk-dan-akun.md#30-halaman-publik-tanpa-masuk).

Satu akun boleh punya lebih dari satu peran aplikasi. Contoh: akun Kepala Lab demo juga Dosen.
Gantinya lewat menu **Masuk sebagai** di kanan atas ([Bab 3](03-masuk-dan-akun.md#33-ganti-peran-masuk-sebagai)).

### b. Peran simulasi: siapa kamu di rumah sakit fiktif

Hanya berlaku **di dalam ruang simulasi**. Ditetapkan oleh dosen untuk tiap mahasiswa. Menentukan
**menu dan tombol** apa yang muncul di ruang simulasi.

| Peran simulasi | Tugas utama |
|---|---|
| Petugas Loket | Mendaftarkan pasien dan kunjungan, mengelola antrean |
| Petugas Admisi/Bangsal | Admisi rawat inap, tempat tidur, pindah, pulang |
| Petugas Penunjang | Memproses permintaan lab/radiologi/farmasi |
| Petugas Pelayanan | Melayani di poli, mencatat layanan, meminta penunjang, mengisi RME |
| Petugas Rekam Medis | Berkas fisik, cek kelengkapan, verifikasi, finalisasi, adendum, pelepasan informasi |
| Petugas Pengodean | Memberi kode diagnosis/tindakan latihan |
| Kasir | Membuat tagihan, menerima pembayaran, kuitansi |
| Bagian Keuangan | Mengubah tarif layanan mulai tanggal tertentu |
| Pimpinan | Menyetujui koreksi pembayaran, melihat dasbor & laporan (angka agregat) |
| Operator Data, Analis | Menyusun rekap & laporan, ekspor, menelusuri data sumber (U-03) |

Daftar lengkap peran → menu ada di [Bab 8](08-ruang-simulasi.md#84-peran-simulasi-dan-menu-yang-muncul).

> 💡 Kalau di ruang simulasi sebuah menu atau tombol tidak muncul, hampir selalu penyebabnya
> **peran simulasi yang sedang aktif** tidak berhak. Ganti lewat **Bertugas sebagai**, atau minta
> dosen menambahkan peran.

## 1.5 Istilah penting

| Istilah | Artinya |
|---|---|
| **Kelas** | Satu mata kuliah + satu rombel (mis. *4A*) di satu semester, berisi mahasiswa dan kelompoknya. Dibuat oleh dosen pengampu |
| **Data induk akademik** | Data dasar yang dipakai seluruh web: unit praktik, mata kuliah & CPMK, semester, ruang. Dikelola Kepala Lab |
| **Sesi praktikum** | Satu pertemuan praktikum: kelas tertentu, skenario tertentu, jadwal tertentu |
| **Skenario** | Kasus latihan dari dosen: tujuan, arahan (briefing) + lampiran, langkah praktik, paket data, peran yang dibutuhkan, rubrik. Disusun lewat **wizard**, berstatus **Draf** atau **Terbit** |
| **Paket data** | Isi awal rumah sakit fiktif: unit layanan, dokter, tempat tidur, tarif, 20 pasien, riwayat kunjungan, isi klinis fiktif |
| **Ruang simulasi** (*workspace*) | "Rumah sakit pribadi" milik satu kelompok (atau satu mahasiswa). Datanya terpisah dari kelompok lain, seperti *sandbox* |
| **Arsip & reset** | Reset mengembalikan ruang simulasi ke data awal. Sebelum itu, hasil kerja **selalu diarsipkan** dulu |
| **No. RM** | Nomor rekam medis, contoh `SIM-000007`. Melekat pada pasien **selamanya**. Pasien lama tidak boleh dibuatkan No. RM baru |
| **No. kunjungan** | Contoh `KJ-20261222-0001`. Dibuat **baru di setiap kunjungan** |
| **RME** | Rekam medis elektronik (latihan). Isi klinisnya teks fiktif |
| **Adendum** | Koreksi atas RME yang sudah final. Versi lama tetap disimpan |
| **Harga beku** | Harga layanan dikunci dari tarif yang berlaku **saat layanan diberikan**. Kalau tarif naik besok, tagihan hari ini tidak berubah |
| **Jejak aktivitas / log akses** | Catatan siapa melakukan apa, sebagai peran apa, dan kapan |
| **Label simulasi** | Tulisan kuning `DATA SIMULASI – BUKAN DATA PASIEN NYATA` di setiap layar dan dokumen cetak simulasi |
| **Logbook lab** | Buku catatan pemakaian lab (Lampiran 3 Panduan): tanggal/jam, kegiatan, dosen, jumlah mahasiswa, ruang, alat, kondisi awal/akhir, paraf. Dibuat otomatis saat sesi praktikum ditutup |
| **Checklist kesiapan / penutupan / K3** | Daftar periksa laboran sebelum kegiatan, sesudah kegiatan, dan untuk keselamatan ruang (APAR, P3K, jalur evakuasi) |

## 1.6 Format nomor dari sistem

| Nomor | Contoh | Keterangan |
|---|---|---|
| No. RM | `SIM-000007` | Selalu berawalan `SIM-` (jelas fiktif) |
| No. kunjungan | `KJ-20261222-0001` | `KJ-` + tanggal + urutan hari itu |
| No. antrean | `1`, `2`, … | Urutan per poli/unit |
| No. tagihan | `TG-202612-0001` | `TG-` + tahun-bulan + urutan |
| No. kuitansi | `KW-202612-0001` | `KW-` + tahun-bulan + urutan |
| NIK fiktif | `9999000000000007` | Wajib berawalan `9999` |

## 1.7 Aturan yang tidak boleh dilanggar

1. **Hanya data fiktif.** NIK wajib berawalan `9999`. Jangan memasukkan nama atau data pasien nyata.
2. **Tidak ada keputusan klinis.** Isi klinis RME hanya teks latihan dari dosen. Web tidak memberi
   diagnosis, saran obat, atau dosis.
3. **Data final tidak diubah langsung.** RME final dikoreksi lewat **adendum**. Pembayaran yang salah
   dikoreksi lewat **baris koreksi**. Data lama tetap tersimpan.
4. **Semuanya tercatat.** Membuka isi klinis, finalisasi, pembatalan, dan koreksi masuk jejak aktivitas.

## 1.8 Gambaran besar: alur satu pasien

```
 Petugas Loket            Petugas Pelayanan        Petugas Penunjang
 daftar pasien  ──►  antrean ──► layani di poli ──► (lab/radiologi) ──► selesai dilayani
                                     │
                                     ├──► Petugas Admisi: rawat inap ► pindah ► pulang
                                     ▼
                      RME (U-02): isi ► cek kelengkapan ► verifikasi ► kode ► final ► (adendum)
                                     ▼
                      Kasir (U-05B): tagihan ► finalisasi ► pembayaran ► kuitansi ► rekap kas
                                     ▼
                      Laporan (U-03): dasbor ► rekap ► laporan draf ► final ► ekspor
```

Data dicatat sekali di sumbernya lalu dipakai ulang. Contoh: layanan yang dicatat di poli otomatis
menjadi rincian tagihan di kasir, tanpa diketik ulang.

[← Daftar isi](README.md) · [Bab 2 →](02-menyalakan-web.md)
