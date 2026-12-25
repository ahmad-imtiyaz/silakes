# Bab 15 · Riwayat pembaruan

[← Bab 14](14-faq.md) · [Daftar isi](README.md) · [Bab 16 →](16-kesesuaian-dokumen.md)

Catatan fitur yang ditambahkan di setiap langkah pembangunan, dari yang terbaru. Manual ikut
diperbarui setiap kali ada fitur baru.

## 25 Des 2026: Langkah 12 (Halaman publik & pengaturan tampilan) · Tahap 1 selesai

Langkah terakhir **Tahap 1**. Dikerjakan dalam dua bagian:

**12-1 · Halaman publik**
- **Beranda publik** di alamat utama: hero bergradasi ungu, angka singkat, kartu enam unit praktik
  dengan status di aplikasi, contoh alur satu pasien, tiga pilar, dan pemakaian lab terdekat
  ([Bab 3.0](03-masuk-dan-akun.md#30-halaman-publik-tanpa-masuk)).
- **Unit Praktik** dan halaman tiap unit: yang bisa dipraktikkan, mata kuliah terkait, dan alat dari inventaris.
- **Jadwal Lab** mingguan: sesi praktikum dan pemakaian ruang yang disetujui, tanpa nama pemohon.
- **Tata Tertib**: aturan umum, alur kegiatan praktik, keadaan darurat + nomor darurat, sarana
  keselamatan, etika & data, batas kegiatan klinis (dari Panduan Standar Minimal Lab Bab 3, 6, 8).
- Halaman masuk punya tautan **Kembali ke beranda**.

**12-2 · Pengaturan tampilan**
- Menu **Tampilan** (Kepala Lab): ganti gambar per slot dengan pratinjau, keterangan gambar wajib,
  tombol **Bawaan** untuk mengembalikan ([Bab 4.8](04-kepala-lab.md#48-mengganti-gambar-tampilan)).
  Gambar diperkecil otomatis, SVG ditolak, setiap penggantian tercatat.
- **Ilustrasi baru** bergaya ungu untuk latar beranda, ilustrasi beranda, enam unit praktik, dan tata
  tertib (dibuat tim proyek). Ilustrasi SVG lama tetap disimpan sebagai cadangan.
- Manual: Bab 3.0 (halaman publik), Bab 4.8 (pengaturan tampilan), tanya jawab tampilan.

## 25 Des 2026: Langkah 11 (Pengelolaan lab)

Langkah ini menuntaskan **pilar C (Pengelolaan lab)** sesuai Panduan Standar Minimal Lab Bab 7.3,
Lampiran 2 (inventaris), dan Lampiran 3 (logbook). Dikerjakan dalam empat bagian:

**11-1 · Jadwal & pemesanan ruang**
- Menu **Jadwal Ruang** (laboran, Kepala Lab) dan **Pemakaian Ruang** (dosen): kalender mingguan per
  ruang berisi sesi praktikum dan pemesanan. Dosen mengajukan, laboran/Kepala Lab menyetujui atau
  menolak dengan alasan. Bentrok jadwal dan peserta melebihi kapasitas (±2,5 m²/orang) otomatis
  ditolak ([Bab 7.1](07-laboran.md#71-jadwal-ruang--pemesanan), [Bab 5.20](05-dosen.md#520-pemakaian-ruang)).

**11-2 · Inventaris, kerusakan, pemeliharaan**
- Menu **Inventaris** dengan kolom Lampiran 2, kode otomatis per unit, **foto alat** (diperkecil
  otomatis), **label QR** siap cetak, dan riwayat perubahan ([Bab 7.2](07-laboran.md#72-inventaris-alat)).
- **Kartu alat**: terbuka saat label QR dipindai; dari sana bisa melapor kerusakan atau meminjam.
- Menu **Lapor Kerusakan** untuk semua peran (dengan foto) dan **Kerusakan** untuk laboran: tangani,
  tandai selesai (kondisi alat ikut diperbarui), atau tutup laporan ([Bab 7.3](07-laboran.md#73-laporan-kerusakan)).
- Menu **Pemeliharaan**: rencana per alat (tiap bulan/3 bulan/semester/tahun), penanda jatuh tempo,
  catat hasil, riwayat pemeliharaan & perbaikan ([Bab 7.4](07-laboran.md#74-pemeliharaan-berkala)).

**11-3 · Peminjaman alat**
- Menu **Pinjam Alat** (mahasiswa, dosen) dan **Peminjaman** (laboran): ajukan → setujui → serahkan
  → terima kembali, dengan cek stok per waktu, batas 14 hari, penanda terlambat, dan peminjaman
  langsung di meja laboran. Alat yang kembali rusak otomatis menjadi laporan kerusakan
  ([Bab 7.5](07-laboran.md#75-peminjaman-alat), [Bab 6.10](06-mahasiswa.md#610-pinjam-alat)).

**11-4 · Checklist, logbook, laporan kegiatan**
- Menu **Checklist**: kesiapan & penutupan per kegiatan, **K3** per ruang. Butir yang belum terpenuhi
  wajib diberi catatan ([Bab 7.6](07-laboran.md#76-checklist-kesiapan-penutupan-dan-k3)).
- Menu **Logbook** (Lampiran 3): **dibuat otomatis saat sesi ditutup** (dosen, jumlah mahasiswa
  presensi, alat skenario, kondisi awal/akhir dari checklist), bisa diisi manual dari pemesanan ruang,
  dikunci setelah **diparaf**, dan bisa dicetak. Dosen melihat logbook sesinya di **Logbook Lab**
  ([Bab 7.7](07-laboran.md#77-logbook-pemakaian-lab)).
- Menu **Laporan Kegiatan**: ringkasan per bulan atau semester (praktikum, pemakaian ruang, checklist
  & logbook, peminjaman, kerusakan, pemeliharaan) + versi cetak bertanda tangan
  ([Bab 7.8](07-laboran.md#78-laporan-kegiatan-lab)).
- Beranda laboran: kartu pengingat untuk semua pekerjaan yang menunggu.
- Kepala Lab memantau semua menu lab dalam mode lihat dan ikut menyetujui pemakaian ruang
  ([Bab 4.7](04-kepala-lab.md#47-pengelolaan-lab-memantau--menyetujui)).
- Manual: Bab 7 ditulis ulang, **Latihan J**, tanya jawab pengelolaan lab.

## 25 Des 2026: Langkah 2i (Kelas & kelompok, data induk akademik, templat rubrik)

Langkah ini menuntaskan bagian Tahap 1 untuk **data induk akademik** dan **pembelajaran praktikum**
yang sebelumnya masih disiapkan lewat data awal.

**Baru:**
- Menu **Kelas** untuk dosen: buat kelas (mata kuliah + rombel + semester), tambah mahasiswa lewat
  pencarian atau **tempel daftar NIM** dari Excel/SIAKAD, **bagi kelompok otomatis** (rata, urut nama
  atau acak), pindah/keluarkan anggota, ganti nama dan hapus kelompok
  ([Bab 5.17](05-dosen.md#517-kelas--kelompok)).
- Menu **Kelas** untuk Kepala Lab: daftar semua kelas dengan saringan semester dan pencarian, halaman
  kelas dalam mode lihat ([Bab 4.5](04-kepala-lab.md#45-memantau-kelas)).
- Menu **Data Induk**: unit praktik, mata kuliah & CPMK, semester (satu yang aktif, tanpa tumpang
  tindih), dan ruang dengan **batas kapasitas dari luas** (±2,5 m² per mahasiswa, Panduan Bab 3.2).
  Kepala Lab mengelola, dosen dan laboran melihat ([Bab 4.6](04-kepala-lab.md#46-data-induk-akademik)).
- Menu **Templat Rubrik** untuk dosen: templat saya / dari dosen lain, pratinjau, salin, ubah, hapus
  ([Bab 5.18](05-dosen.md#518-templat-rubrik)).
- Manual: **Latihan I**, tanya jawab kelas/kelompok/data induk.

**Perubahan penting:**
- **Susunan anggota disimpan per sesi.** Saat sesi disiapkan, anggota tiap ruang simulasi dicatat.
  Memindah mahasiswa ke kelompok lain sesudahnya tidak memindahkan nilai atau hasil kerja lama.
- Mahasiswa yang sudah ikut sesi dan kelompok yang sudah dipakai sesi tidak bisa dihapus. Mata kuliah
  dan semester kelas terkunci setelah kelas punya sesi.
- Wizard skenario: bila belum ada kelas untuk mata kuliahnya, kini ada tombol **Buat kelas**; peringatan
  "belum ada kelompok" menautkan ke tab Kelompok. Editor kriteria rubrik dipakai bersama dengan halaman templat.
- Beranda dosen: kartu **Kelas diampu** membuka menu Kelas; bila belum punya kelas muncul ajakan membuat kelas.
- Ruang yang dihapus tetap tampil namanya di riwayat sesi lama.

## 23 Des 2026: Langkah 2h (Melengkapi sesuai dokumen rancangan dosen)

Langkah ini memeriksa ulang seluruh isi dokumen rancangan Bu Arum dan Panduan Standar Minimal Lab,
lalu menambahkan bagian Tahap 1 yang belum ada. Daftar periksa lengkapnya ada di
[Bab 16](16-kesesuaian-dokumen.md).

**Baru:**
- Menu **Data Induk & Tarif** di ruang simulasi untuk semua peran: fasilitas & unit, bangsal & tempat
  tidur, pegawai, penjamin, layanan & tarif, kode latihan ([Bab 8.7](08-ruang-simulasi.md#87-data-induk--tarif)).
- Peran simulasi baru **Bagian Keuangan**, satu-satunya yang bisa **mengubah tarif**. Tarif punya
  **periode berlaku**; tarif lama otomatis ditutup, alasan wajib, tagihan lama tidak berubah
  ([Bab 11.8](11-u05b-tagihan-kasir.md#118-tarif-per-periode-bagian-keuangan)).
- Menu **Peran & Hak Akses**: pemegang peran di ruang simulasi + **matriks hak akses** peran × tindakan
  ([Bab 8.8](08-ruang-simulasi.md#88-peran--hak-akses)).
- **Cetak tiket antrean** dan **kartu pasien** (kartu identitas berobat) dari layar pendaftaran
  ([Bab 9.1 d](09-u01-pelayanan.md#d-mencetak-tiket-antrean--kartu-pasien)).
- **Indeks Kasus** U-02: indeks diagnosis, tindakan, dan dokter per periode, unit, penjamin
  ([Bab 10.12](10-u02-rekam-medis.md#1012-indeks-kasus-diagnosis-tindakan-dokter)).
- Di halaman RME: kartu **Hasil penunjang** dan **Lampiran simulasi** (PDF/JPG/PNG, akses terbatas,
  setiap pembukaan tercatat di log akses) ([Bab 10.11](10-u02-rekam-medis.md#1011-hasil-penunjang--lampiran-simulasi-di-rme)).
- Manual: **Latihan H**, tanya jawab baru, dan **Bab 16 · Kesesuaian dengan dokumen acuan**.

**Perubahan kecil:**
- Tombol pendaftaran berganti nama dari *Daftar & cetak antrean* menjadi **Daftarkan kunjungan**;
  tiket dicetak dari ringkasan yang muncul sesudahnya.
- Halaman **Pendaftaran** kini menolak peran yang bukan petugas pendaftaran (contoh Kasir).
- Rencana Tahap 1 bagian lab kini juga mencakup **peminjaman, pemeliharaan, dan laporan kerusakan
  alat**, karena Panduan Bab 7.3 mewajibkan sistem informasi lab mencatatnya.

## 23 Des 2026: Langkah 2g (Wizard skenario & penjadwalan sesi)

**Baru:**
- Menu **Skenario** untuk dosen: daftar kartu **Skenario saya** / **Dari dosen lain**, pencarian,
  **Buat salinan**, **Hapus**, dan **Pratinjau** seluruh isi skenario ([Bab 5.1](05-dosen.md#51-menu-skenario)).
- **Wizard 6 langkah**: Identitas (unit, CPMK otomatis tercentang), **Briefing** dengan format sederhana +
  pratinjau + **lampiran** (SOP/formulir, maks. 5 berkas), Data Kasus (ringkasan isi paket + jebakan),
  Langkah Tugas + peran, **Rubrik** dari templat (total bobot langsung terlihat, bisa disimpan sebagai
  templat baru), Jadwal & Kelompok. Panel **Kelengkapan**, simpan otomatis saat pindah langkah, dan
  chip **Belum disimpan** ([Bab 5.2](05-dosen.md#52-membuat-skenario-lewat-wizard)).
- **Terbitkan** dengan daftar kekurangan, **Kembalikan ke draf** ([Bab 5.3](05-dosen.md#53-menerbitkan-skenario)).
- **Jadwalkan sesi** dari wizard: cek kapasitas ruang, bentrok ruang (sesi lain & booking), dan bentrok
  kelas. **Batalkan** jadwal yang masih Direncanakan ([Bab 5.4](05-dosen.md#54-menjadwalkan-sesi-untuk-kelas)).
- **Skenario terkunci** setelah sesinya disiapkan, dengan ajakan **Buat salinan** untuk revisi
  ([Bab 5.5](05-dosen.md#55-pratinjau-salin-hapus-dan-skenario-terkunci)).
- Mahasiswa: arahan dosen tampil berformat (tebal, daftar butir) dan **lampiran bisa diunduh**
  dari halaman praktikum ([Bab 6.3](06-mahasiswa.md#63-isi-halaman-sesi)).
- Manual: Bab 5 ditata ulang mengikuti urutan kerja (skenario → sesi → penilaian; subbab sesi dan
  penilaian kini 5.6–5.15), **Latihan G**, tanya jawab skenario & jadwal.

**Perubahan kecil:**
- Data demo: contoh CPMK untuk ke-12 mata kuliah. Briefing skenario contoh memakai format baru.
- Beranda dosen: tombol **Ke Skenario** bila belum ada sesi. Halaman sesi: tombol **Skenario**.

## 23 Des 2026: Langkah 2f (Pengumpulan, penilaian rubrik, rekap nilai)

**Baru:**
- **Mahasiswa**: checklist **Langkah praktik** (siapa & kapan mencentang), **refleksi kelompok** dengan
  simpan draf, tombol **Kumpulkan hasil**, **rubrik terbuka** sebelum praktik, dan menu **Nilai**
  (rincian skor per kriteria, umpan balik, nilai penyesuaian) ([Bab 6.5–6.8](06-mahasiswa.md#65-mencentang-langkah-praktik)).
- **Dosen**: menu **Penilaian** (perlu dinilai / sudah dinilai / masih dikerjakan), **lembar penilaian**
  berisi bukti kerja (hasil kerja, langkah, kontribusi anggota, refleksi, jejak aktivitas) dan rubrik
  dengan **nilai akhir otomatis**, umpan balik, **penyesuaian nilai per anggota** (alasan wajib), dan
  **Kembalikan untuk diperbaiki** ([Bab 5.13–5.14](05-dosen.md#513-menu-penilaian)).
- **Rekap nilai** per sesi + unduh **Excel/CSV** + **cetak/PDF** ([Bab 5.15](05-dosen.md#515-rekap-nilai--unduh)).
- Tombol **Tutup sesi**: hasil yang belum dikumpulkan ikut dikumpulkan otomatis. Status sesi kini lima
  tahap: Direncanakan → Siap → Berjalan → **Ditutup** → **Dinilai** ([Bab 5.12](05-dosen.md#512-menutup-sesi)).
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
| Tahap 2 | U-03 impor, validasi & kamus data + demo pertukaran data, U-05A SDM, U-05B lanjutan (anggaran, belanja & utang, unit cost, rekonsiliasi), U-05C Logistik, U-06 Puskesmas + mode demonstrasi Puskesmas, pantau sesi langsung, cadangan & pemulihan data | Bab baru per modul |
| Ditunda | U-04 Mutu & Keselamatan Pasien, mutu lab | – |

[← Bab 14](14-faq.md) · [Daftar isi](README.md) · [Bab 16 →](16-kesesuaian-dokumen.md)
