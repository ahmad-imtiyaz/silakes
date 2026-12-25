# Bab 7 · Laboran

[← Bab 6](06-mahasiswa.md) · [Daftar isi](README.md) · [Bab 8 →](08-ruang-simulasi.md)

Laboran mengelola kesiapan **ruang dan alat** laboratorium. Semua yang diminta Panduan Standar
Minimal Lab Bab 7.3 sudah tersedia: jadwal & pemesanan ruang, inventaris (dengan label QR dan foto),
peminjaman, pemeliharaan, laporan kerusakan, checklist, logbook, dan laporan kegiatan.

Menu laboran: **Beranda · Jadwal Ruang · Inventaris · Peminjaman · Kerusakan · Pemeliharaan ·
Checklist · Logbook · Laporan Kegiatan · Data Induk**.

> 💡 Kepala Lab melihat menu yang sama dalam **mode lihat** (kecuali Jadwal Ruang, yang juga bisa ia
> setujui). Lihat [Bab 4.7](04-kepala-lab.md#47-pengelolaan-lab-memantau--menyetujui).

## 7.0 Beranda Laboran

![Beranda Laboran berisi kartu pengingat](img/141-beranda-laboran-lab.jpg)

| Bagian | Isi |
|---|---|
| Banner sambutan | Jumlah sesi praktikum minggu ini + pengingat menyiapkan ruang dan alat |
| **Ruang lab** · **Jenis alat** · **Alat perlu perhatian** · **Sesi minggu ini** | Angka ringkas. "Alat perlu perhatian" = alat berkondisi rusak ringan, rusak berat, atau sedang diperbaiki |
| **Kartu pengingat** (kuning) | Muncul hanya bila ada pekerjaan: permintaan ruang menunggu, permintaan pinjam menunggu, pinjaman terlambat kembali, laporan kerusakan belum ditangani, sesi hari ini belum dicek kesiapannya, logbook belum diparaf, pemeliharaan jatuh tempo dalam 14 hari. Klik kartu untuk langsung ke halamannya |
| **Sesi mendatang** | Sesi praktikum terdekat dengan ruang dan statusnya |

## 7.1 Jadwal Ruang & pemesanan

Menu **Jadwal Ruang** menampilkan pemakaian setiap ruang per minggu: sesi praktikum (dibuat dosen
lewat penjadwalan sesi) dan pemesanan ruang untuk kegiatan lain (penelitian, pengabdian masyarakat,
pelatihan, praktikum tambahan).

![Jadwal mingguan dengan permintaan yang menunggu](img/142-lab-jadwal-minggu.jpg)

- Kotak kuning di atas = **permintaan yang menunggu persetujuan**. Tulisan merah "Beririsan dengan …"
  berarti ada permintaan lain di ruang dan jam yang sama; hanya satu yang bisa disetujui.
- Pakai panah ‹ › atau kotak tanggal untuk pindah minggu, dan pilihan ruang untuk menyaring.
- Warna di kalender: ungu = sesi praktikum, hijau = pemesanan disetujui, kuning = menunggu, garis merah = bentrok.

### a. Menyetujui atau menolak permintaan

1. Klik **Periksa** pada permintaan.
2. Baca kegiatan, ruang, waktu, jumlah peserta, dan catatan pemohon.
3. Klik **Setujui**, atau tulis alasan lalu klik **Tolak permintaan**.

![Memeriksa satu permintaan pemakaian ruang](img/143-lab-jadwal-periksa.jpg)

Sistem menolak persetujuan bila:
- ruang **sudah dipakai** sesi praktikum atau pemesanan lain yang disetujui pada jam itu;
- **peserta melebihi kapasitas** ruang. Kapasitas dihitung dari luas ruang (Panduan Bab 3.2: ±2,5 m² per orang);
- waktu kegiatan **sudah lewat**.

### b. Daftar pemesanan & memesan ruang sendiri

Tab **Daftar pemesanan** memuat semua permintaan dengan status **Menunggu**, **Disetujui**,
**Ditolak**, atau **Dibatalkan** beserta alasannya. Tombol **Pesan ruang** dipakai laboran untuk
memesan langsung, mis. untuk kegiatan lab sendiri. Pesanan laboran langsung berstatus disetujui,
tetapi tetap dicek bentrok dan kapasitasnya.

![Daftar semua pemesanan ruang](img/144-lab-jadwal-daftar.jpg)

## 7.2 Inventaris alat

Menu **Inventaris** berisi daftar alat per unit praktik dengan kolom sesuai **Lampiran 2** Panduan:
kode, nama, spesifikasi, merek, unit, lokasi (ruang), jumlah, kondisi, penanggung jawab, tanggal
perolehan, dan sumber dana.

![Daftar inventaris alat](img/145-inventaris-daftar.jpg)

- Kartu di atas menghitung jenis alat per kondisi: **Baik**, **Rusak ringan**, **Rusak berat**, **Diperbaiki**. Klik kartu untuk menyaring.
- Saring dengan kotak cari (nama, kode, merek), unit, ruang, atau kondisi.

### a. Menambah atau mengubah alat

Klik **Tambah alat** (atau **Ubah data** di halaman detail). Kosongkan **Kode** agar dibuat otomatis
dari unit, contoh `U03-011`.

![Formulir tambah alat](img/146-inventaris-tambah.jpg)

| Kolom | Keterangan |
|---|---|
| **Boleh dipinjam** | Centang bila alat boleh dipinjam keluar. Matikan untuk perabot, bahan habis pakai, atau alat yang tidak boleh keluar lab. Hanya alat yang dicentang yang tampil di menu Pinjam Alat |
| **Kondisi** | Ikut berubah otomatis saat kerusakan diselesaikan atau pemeliharaan dicatat |

Menghapus alat wajib disertai **alasan** (minimal 5 huruf); data lama tetap tersimpan di riwayat.

### b. Detail alat, foto, dan label QR

Klik nama alat untuk membuka detailnya: data inventaris, foto, label QR, peminjaman yang berjalan,
laporan kerusakan, pemeliharaan, dan **riwayat perubahan** (siapa mengubah apa).

![Halaman detail alat](img/147-inventaris-detail.jpg)

- **Unggah foto**: JPG/PNG/WEBP maks. 5 MB. Foto otomatis diperkecil (lebar maks. 1.600 px).
- **Cetak label**: label QR untuk ditempel di alat. Di halaman daftar, **Cetak label QR** mencetak
  label sekaligus untuk semua alat yang sedang disaring (maks. 300).

![Lembar label QR siap cetak](img/148-inventaris-label-qr.jpg)

Saat label dipindai dengan kamera ponsel, terbuka **kartu alat** (perlu masuk akun). Dari kartu itu,
dosen atau mahasiswa bisa langsung **Laporkan kerusakan** atau **Pinjam alat ini**.

![Kartu alat setelah label QR dipindai](img/149-kartu-alat.jpg)

## 7.3 Laporan kerusakan

Dosen, mahasiswa, dan laboran bisa melaporkan alat rusak lewat menu **Lapor Kerusakan** atau kartu
alat ([Bab 5.21](05-dosen.md#521-lapor-kerusakan-alat)). Laporan masuk ke menu **Kerusakan**.

![Daftar laporan kerusakan](img/150-kerusakan-daftar.jpg)

Tab **Perlu ditangani** memuat laporan berstatus **Dilaporkan** atau **Sedang ditangani**. Klik
**Tangani** untuk membuka laporan:

![Menangani laporan kerusakan](img/151-kerusakan-tangani.jpg)

| Tombol | Hasilnya |
|---|---|
| **Mulai tangani** | Status menjadi **Sedang ditangani** (pelapor bisa melihat bahwa laporannya diproses) |
| **Tandai selesai** | Isi tindakan perbaikan, pelaksana & biaya (opsional), dan kondisi alat sekarang. Kondisi alat di inventaris ikut diperbarui, dan otomatis tercatat sebagai **Perbaikan** di riwayat pemeliharaan |
| **Tutup laporan** | Untuk laporan yang keliru atau dobel, dengan alasan. Status menjadi **Tidak ditindaklanjuti** |

> 💡 Selama ada laporan **rusak berat** yang belum selesai, jumlah unit yang rusak tidak dihitung
> sebagai stok yang bisa dipinjam.

## 7.4 Pemeliharaan berkala

Menu **Pemeliharaan** berisi **rencana pemeliharaan** per alat sesuai Panduan Bab 7.2, contoh
perangkat komputer & jaringan minimal 2× setahun dan cek inventaris tiap semester.

![Daftar rencana pemeliharaan](img/152-pemeliharaan-rencana.jpg)

- Frekuensi: **Tiap bulan**, **Tiap 3 bulan**, **Tiap semester (2× setahun)**, **Tiap tahun anggaran**.
- Penanda jatuh tempo: merah = **lewat jatuh tempo**, kuning = **dalam 14 hari**, abu-abu = terjadwal.
- **Tambah rencana** untuk alat baru; ikon pensil untuk mengubah frekuensi atau menonaktifkan rencana.

Setelah pemeliharaan dikerjakan, klik **Catat**, lalu isi tanggal, hasil, biaya (opsional), dan
kondisi alat sesudahnya. Jatuh tempo berikutnya otomatis maju sesuai frekuensi.

![Mencatat hasil pemeliharaan](img/153-pemeliharaan-catat.jpg)

Tab **Riwayat** memuat semua pemeliharaan berkala dan perbaikan (termasuk dari laporan kerusakan).

![Riwayat pemeliharaan dan perbaikan](img/154-pemeliharaan-riwayat.jpg)

## 7.5 Peminjaman alat

Mahasiswa dan dosen mengajukan pinjam lewat menu **Pinjam Alat**
([Bab 6.10](06-mahasiswa.md#610-pinjam-alat)). Laboran memprosesnya di menu **Peminjaman**.

![Daftar peminjaman yang perlu ditindak](img/155-peminjaman-tindakan.jpg)

Alur status: **Menunggu persetujuan → Siap diambil → Dipinjam → Dikembalikan**
(atau **Ditolak** / **Dibatalkan**).

| Tab | Isi |
|---|---|
| **Perlu tindakan** | Permintaan baru dan alat yang siap diambil |
| **Sedang dipinjam** | Alat di tangan peminjam; yang lewat batas kembali ditandai **Terlambat** |
| **Riwayat** / **Semua** | Peminjaman yang sudah selesai, ditolak, atau dibatalkan |

Klik **Proses** pada satu peminjaman:

![Memproses permintaan pinjam](img/156-peminjaman-proses.jpg)

1. **Setujui** (stok dicek ulang) atau **Tolak** dengan alasan. Bila peminjam sudah di depan meja, pakai **Setujui & serahkan sekarang**.
2. Saat peminjam datang, klik **Serahkan alat**. Status menjadi **Dipinjam**.
3. Saat alat kembali, klik **Proses** lagi, pilih kondisi alat, lalu **Terima kembali**.

![Menerima alat kembali dalam keadaan rusak ringan](img/157-peminjaman-terima.jpg)

> ⚠️ Bila alat kembali **rusak**, wajib diberi catatan (minimal 10 huruf). Sistem otomatis membuat
> **laporan kerusakan** atas nama peminjam, sehingga muncul di menu Kerusakan.

Untuk peminjam yang datang langsung ke meja laboran, pakai **Catat peminjaman langsung**: cari nama
atau NIM peminjam, pilih alat, jumlah, dan batas kembali, lalu **Catat & serahkan**.

![Mencatat peminjaman langsung](img/158-peminjaman-langsung.jpg)

Aturan pinjam: paling lama **14 hari**, diajukan paling jauh **60 hari** sebelumnya, dan jumlahnya
tidak boleh melebihi stok yang tersedia pada waktu itu.

## 7.6 Checklist kesiapan, penutupan, dan K3

Menu **Checklist** memuat tiga jenis checklist (Panduan Bab 6.2, 7.2, 8.2):

| Checklist | Kapan diisi | Untuk |
|---|---|---|
| **Kesiapan** | Sebelum kegiatan dimulai | Setiap sesi praktikum atau pemakaian ruang yang disetujui |
| **Penutupan** | Setelah kegiatan dimulai/selesai | Sama seperti kesiapan |
| **K3** (keselamatan & keamanan) | Disarankan sebulan sekali | Setiap ruang: APAR, P3K, jalur evakuasi, listrik, nomor darurat |

![Halaman checklist: kegiatan minggu ini, K3 per ruang, dan riwayat](img/159-checklist-daftar.jpg)

### a. Mengisi checklist

1. Pada tabel kegiatan, klik **Isi** di kolom **Kesiapan** (atau **Penutupan**). Untuk K3, klik
   **Periksa K3** pada kartu ruang.
2. Centang butir yang **sudah terpenuhi**. **Centang semua** mempercepat bila semuanya beres.
3. Butir yang **belum terpenuhi wajib diberi catatan**, contoh "PC nomor 4 tidak menyala".
4. Klik **Simpan checklist**.

![Butir yang tidak dicentang wajib diberi catatan](img/160-checklist-isi.jpg)

Bila sesi praktikum memakai alat dari skenario, daftar alat yang dibutuhkan ikut tampil di atas
butir checklist, sehingga laboran bisa menyiapkannya.

### b. Membaca hasil

- Chip hijau **Lengkap** = semua butir terpenuhi; kuning **Ada catatan** = ada butir yang belum.
- Klik chip atau **Lihat** untuk membuka isinya beserta catatan.
- **Isi ulang** bila kondisi sudah dibenahi. Riwayat lama tetap tersimpan sebagai bukti.
- Kartu K3 abu-abu **Perlu diperiksa ulang** berarti pemeriksaan terakhir lebih dari sebulan lalu.

![Isi checklist K3 dengan satu catatan](img/161-checklist-lihat.jpg)

> 💡 Hasil checklist kesiapan dan penutupan sesi praktikum **otomatis menjadi kondisi awal dan
> kondisi akhir** di logbook sesi itu (Bab 7.7).

## 7.7 Logbook pemakaian lab

Menu **Logbook** adalah buku catatan pemakaian lab sesuai **Lampiran 3**: tanggal/jam, kegiatan
atau mata kuliah, dosen/PIC, jumlah mahasiswa, ruang, alat yang dipakai, kondisi awal, kondisi
akhir, dan paraf.

![Logbook bulan Februari dengan isian otomatis dari sesi](img/162-logbook-daftar.jpg)

### a. Isian otomatis dari sesi praktikum

Saat dosen **menutup sesi** ([Bab 5.12](05-dosen.md#512-menutup-sesi)), sistem langsung membuat
isian logbook:

| Kolom | Diambil dari |
|---|---|
| Tanggal/jam, ruang | Jadwal sesi |
| Kegiatan | Mata kuliah, judul skenario, dan kelas |
| Dosen/PIC | Dosen pengampu kelas |
| Jumlah mahasiswa | Jumlah mahasiswa yang presensi |
| Alat | Alat yang dibutuhkan skenario |
| Kondisi awal / akhir | Checklist kesiapan / penutupan terbaru |

### b. Isian manual

Untuk pemakaian lab di luar sesi praktikum (penelitian, pelatihan, pengabdian), klik **Tambah
isian**. Bila kegiatannya berasal dari pemesanan ruang, pilih di **Dari pemesanan ruang** agar
tanggal, jam, ruang, kegiatan, pemohon, dan jumlah peserta terisi otomatis.

![Formulir tambah isian logbook](img/163-logbook-tambah.jpg)

Logbook hanya untuk kegiatan yang **sudah berlangsung** (tanggal tidak boleh di masa depan).

### c. Paraf

Periksa isian, lengkapi bila perlu lewat tombol pensil, lalu klik **Paraf**. Isian yang sudah
diparaf **terkunci** (tidak bisa diubah lagi) dan menampilkan nama laboran beserta waktunya.

### d. Cetak

**Cetak** membuka logbook satu bulan dalam format tabel Lampiran 3 (mendatar), siap dicetak atau
disimpan sebagai PDF.

![Logbook versi cetak format Lampiran 3](img/164-logbook-cetak.jpg)

## 7.8 Laporan kegiatan lab

Menu **Laporan Kegiatan** merangkum kegiatan lab untuk dilaporkan ke Prodi (Panduan Bab 7.3),
**per bulan** atau **per semester aktif**.

![Laporan kegiatan lab per bulan](img/165-laporan-kegiatan.jpg)

| Bagian | Isi |
|---|---|
| 1. Praktikum | Sesi dijadwalkan, sesi terlaksana, kehadiran mahasiswa, persentase keterlaksanaan, rincian per mata kuliah |
| 2. Pemakaian ruang | Per ruang: jumlah sesi, pemesanan disetujui, total jam; pemesanan per tujuan |
| 3. Checklist & logbook | Sesi yang punya checklist kesiapan/penutupan, pemeriksaan K3, isian logbook dan yang sudah diparaf |
| 4. Peminjaman alat | Permintaan, ditolak, dikembalikan, terlambat, kembali rusak, yang masih terlambat |
| 5. Kerusakan alat | Laporan masuk, selesai, yang belum selesai |
| 6. Pemeliharaan | Pemeliharaan berkala & perbaikan, biaya, rencana yang lewat jatuh tempo |

Klik **Cetak / PDF** untuk versi cetak dengan kolom tanda tangan laboran dan Kepala Laboratorium.

![Laporan kegiatan versi cetak](img/166-laporan-kegiatan-cetak.jpg)

## 7.9 Data Induk (lihat)

Menu **Data Induk** menampilkan unit praktik, mata kuliah & CPMK, semester, dan **ruang** (kapasitas,
luas, sesi mendatang). Laboran hanya bisa melihat; perubahan dilakukan Kepala Lab
([Bab 4.6](04-kepala-lab.md#46-data-induk-akademik)). Tampilannya sama seperti
[Bab 5.19](05-dosen.md#519-data-induk-lihat).

## 7.10 Rutinitas harian yang disarankan

| Kapan | Kerjakan |
|---|---|
| Pagi | Buka **Beranda**, selesaikan kartu pengingat. Isi **checklist kesiapan** sesi hari ini |
| Saat peminjam datang | **Serahkan alat** yang siap diambil, atau **Catat peminjaman langsung** |
| Setelah sesi | Isi **checklist penutupan**, terima alat yang kembali, cek laporan kerusakan baru |
| Akhir minggu | **Paraf** logbook, cek **Pemeliharaan** yang jatuh tempo |
| Awal bulan | Periksa **K3** setiap ruang, cetak **Laporan Kegiatan** bulan lalu dan **Logbook** |

[← Bab 6](06-mahasiswa.md) · [Daftar isi](README.md) · [Bab 8 →](08-ruang-simulasi.md)
