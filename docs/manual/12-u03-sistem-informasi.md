# Bab 12 · U-03 Sistem Informasi (dasbor, rekap & laporan)

[← Bab 11](11-u05b-tagihan-kasir.md) · [Daftar isi](README.md) · [Bab 13 →](13-latihan-lengkap.md)

Modul ini melatih pekerjaan **pengolah data dan pelaporan** di rumah sakit: membaca data pelayanan
sebagai **angka (indikator)**, menelusuri dari mana angka itu berasal, lalu menyusun **laporan** yang
bisa diekspor ke Excel atau dicetak.

Datanya **tidak diketik ulang**. Semua angka dihitung langsung dari pekerjaan di ruang simulasi
yang sama: kunjungan dan rawat inap (U-01), RME dan kode (U-02), serta pembayaran kasir (U-05B).

Menu ada di grup **SISTEM INFORMASI (U-03)**: **Dasbor**, **Rekap & Indikator**, **Laporan**, dan
**Data Sumber**.

| Peran | Menu | Bisa apa |
|---|---|---|
| **Operator Data** | Dasbor, Rekap & Indikator, Laporan, Data Sumber | Melihat dasbor, menyusun rekap, menyimpan & memfinalisasi laporan, ekspor/cetak, menelusuri data sumber |
| **Analis** | Sama dengan Operator Data | Sama dengan Operator Data |
| **Pimpinan** | Dasbor, Rekap & Indikator, Laporan | Melihat angka **agregat** dan laporan, ekspor/cetak. **Tidak bisa** menyusun laporan dan **tidak bisa** membuka Data Sumber |
| Dosen (mode baca) | Semua menu | Melihat semuanya, tanpa mengubah |

> 💡 **Kenapa Pimpinan tidak boleh membuka Data Sumber?** Pimpinan cukup melihat angka ringkasan
> untuk mengambil keputusan. Baris per pasien hanya dibuka oleh petugas yang berwenang mengolah data.
> Ini latihan prinsip "akses sesuai kebutuhan".

## 12.0 Data untuk latihan: paket "Data Sebulan"

Ruang simulasi biasa hanya berisi 5 kunjungan riwayat, jadi dasbornya masih sepi. Karena itu ada
paket data khusus **RSU Sehat Bersama – Data Sebulan (Latihan Laporan)**:

| Isi | Keterangan |
|---|---|
| Semua isi paket biasa | Unit, dokter, bangsal, penjamin, tarif, 20 pasien latihan (`SIM-000001`–`SIM-000020`), 5 kunjungan riwayat. Lihat [Bab 8.5](08-ruang-simulasi.md#85-data-awal-di-setiap-ruang-simulasi) |
| **40 pasien riwayat** | `SIM-000021`–`SIM-000060`, campuran dewasa dan anak, JKN/Umum/Asuransi |
| **± 190 kunjungan** | Tersebar di **30 hari terakhir** (4–8 kunjungan per hari) di Poli Umum, Poli Penyakit Dalam, Poli Anak, dan IGD |
| **± 40 rawat inap** | Kebanyakan dari IGD, lama dirawat 3–7 hari, semuanya sudah pulang |
| RME | Semua **final** dengan kode diagnosis latihan. Sebagian sempat **belum lengkap** saat cek pertama, lalu dilengkapi esok harinya |
| Tagihan | Semua sudah **lunas** (tunai, non-tunai, atau dijamin penjamin) |

> 💡 Waktu kunjungan riwayat dihitung **mundur dari hari ruang simulasi disiapkan atau di-reset**.
> Jadi angka di layar kamu bisa sedikit berbeda dengan gambar di manual ini, apalagi kalau dibuka
> beberapa hari kemudian (periode "30 hari terakhir" selalu dihitung dari hari ini). Reset membuat
> datanya "segar" lagi.

**Di data demo** sudah ada sesi untuk latihan ini:

| | |
|---|---|
| Mata kuliah | **ADK-204 Sistem Informasi Kesehatan**, Kelas 4B |
| Skenario | *Membaca dasbor dan menyusun laporan bulanan rumah sakit* (paket Data Sebulan) |
| Dosen | Dosen Demo 3 (`dosen3@silakes.test`, NIDN `9900000003`) |
| Contoh mahasiswa | **Nadine Mulyani**, NIM `9926010021`, Kelompok 1, peran **Operator Data + Analis + Pimpinan** |

> ⚠️ Kalau data demo diulang dari nol (`php artisan migrate:fresh --seed`), sesi ini kembali
> **direncanakan**. Dosen 3 perlu **Siapkan sesi** lalu **Buka sesi** dulu, dan memberi Nadine ketiga peran
> lewat **Atur peran** ([Bab 5](05-dosen.md)).

Dosen bisa memakai paket Data Sebulan untuk skenario apa pun. Paket biasa juga tetap bisa membuka
dasbor, hanya saja angkanya kecil.

---

## 12.1 Masuk dan memilih peran

1. Masuk sebagai mahasiswa (contoh NIM `9926010021`), buka sesi praktikum, lalu **Masuk ruang simulasi**.
2. Di **Bertugas sebagai**, pilih **Analis** (atau Operator Data).
3. Grup menu **SISTEM INFORMASI (U-03)** muncul di samping. Kartu **Menu tugas Anda** di beranda juga
   berisi pintasan yang sama.

![Beranda fasilitas sebagai Analis](img/70-u03-beranda-analis.jpg)

## 12.2 Dasbor operasional

Klik **Dasbor**.

![Dasbor operasional](img/71-dasbor.jpg)

### Baris saringan

| Saringan | Pilihan |
|---|---|
| **Periode** | 7 hari terakhir, **30 hari terakhir** (bawaan), 90 hari terakhir, Bulan ini, Pilih tanggal (muncul kotak **Dari tanggal** dan **Sampai tanggal**) |
| **Unit** | Semua poli & IGD, atau satu unit (Poli Umum, Poli Anak, Poli Penyakit Dalam, IGD) |
| **Penjamin** | Semua penjamin, atau Umum / JKN (tiruan) / Asuransi (tiruan) |

Saringan langsung berlaku tanpa tombol "cari". Saat pindah lewat tombol **Rekap & indikator** atau
tautan **Lihat data sumber**, saringannya ikut terbawa.

### Lima angka utama

| Kartu | Artinya | Contoh di gambar |
|---|---|---|
| **Kunjungan** | Jumlah kunjungan yang didaftarkan pada periode (yang batal tidak dihitung), dipecah pasien baru/lama | 179 (32 baru, 147 lama) |
| **Median waktu tunggu** | Nilai tengah lama menunggu, dari daftar sampai mulai dilayani di poli/IGD | 22 menit (2 kunjungan > 60 menit) |
| **BOR** | Persentase pemakaian tempat tidur pada periode | 60,7% |
| **RME lengkap saat cek pertama** | Persentase RME yang langsung lengkap saat pertama kali diperiksa petugas rekam medis | 86,2% (150 dari 174) |
| **Pendapatan diterima** | Uang yang diterima kasir pada periode, sudah dikurangi koreksi | Rp93.860.000 (176 kuitansi) |

Setiap kartu punya tautan **Lihat data sumber →** ke baris-baris data di balik angka itu (lihat
[12.8](#128-data-sumber-menelusuri-angka)).

### Ikon ⓘ: definisi dan rumus

Klik ikon **ⓘ** di kartu mana pun untuk melihat **definisi, rumus, satuan, sumber data, dan nilai acuan**:

![Definisi BOR](img/72-info-bor.jpg)

### Grafik di dasbor

| Grafik | Cara membaca |
|---|---|
| **Tren kunjungan per hari** | Satu batang = satu hari. Garis putus-putus = **rata-rata per hari**. Arahkan kursor ke batang untuk melihat tanggal dan jumlahnya |
| **Tempat tidur saat ini** | Status tempat tidur **hari ini** (Terisi/Kosong/Dibersihkan/Diblokir), lalu BOR, ALOS, BTO, TOI periode beserta acuannya |
| **Kunjungan per unit** & **per penjamin** | Diurutkan dari yang terbanyak. **Klik baris** untuk membuka Data Sumber yang sudah tersaring ke unit/penjamin itu |
| **10 besar diagnosis utama** | Diagnosis utama dari RME final yang sudah dikode, dengan jumlah dan persentasenya |
| **Median waktu tunggu per unit** | Unit mana yang pasiennya paling lama menunggu |
| **Pendapatan per cara bayar** | Tunai, non-tunai, dan dijamin penjamin (sebelum koreksi) |

> 💡 **BOR 60,7% tapi semua tempat tidur kosong?** Tidak salah. BOR menghitung pemakaian **selama
> periode** (30 hari), sedangkan kartu "Tempat tidur saat ini" menunjukkan **hari ini**. Di paket
> Data Sebulan semua pasien riwayat sudah pulang, jadi hari ini kosong sampai ada pasien baru dirawat.

### Contoh: saring satu unit

Pilih **Unit → Instalasi Gawat Darurat**. Semua angka berubah menjadi angka IGD saja:

![Dasbor tersaring IGD](img/73-dasbor-igd.jpg)

> ⚠️ **BOR, ALOS, BTO, dan TOI tidak ikut tersaring** unit dan penjamin, karena indikator ini
> menggambarkan seluruh tempat tidur rumah sakit, bukan satu poli.

## 12.3 Memahami indikator (penjelasan sederhana)

Bagian ini membantu menjelaskan angka dengan kata-kata sendiri. Contohnya memakai angka di gambar
rekap tempat tidur ([12.4](#124-rekap--indikator)): **10 tempat tidur (TT)**, periode **30 hari**,
**182 hari perawatan**, **41 pasien keluar**, dan **184 hari** jumlah lama dirawat pasien keluar.

| Indikator | Rumus | Contoh | Artinya |
|---|---|---|---|
| **BOR** (*Bed Occupancy Rate*) | hari perawatan ÷ (TT × hari periode) × 100% | 182 ÷ (10 × 30) × 100% = **60,7%** | Dari 300 "jatah" tempat tidur-hari, 182 terpakai. Acuan 60–85% |
| **ALOS** (*Average Length of Stay*) | lama dirawat pasien keluar ÷ pasien keluar | 184 ÷ 41 = **4,5 hari** | Rata-rata pasien dirawat 4–5 hari. Acuan 6–9 hari |
| **BTO** (*Bed Turn Over*) | pasien keluar ÷ TT | 41 ÷ 10 = **4,1 kali** | Satu tempat tidur rata-rata dipakai 4 pasien bergantian dalam 30 hari (setara ±50 kali per tahun). Acuan 40–50 kali **per tahun** |
| **TOI** (*Turn Over Interval*) | (TT × hari periode − hari perawatan) ÷ pasien keluar | (300 − 182) ÷ 41 = **2,9 hari** | Rata-rata tempat tidur kosong hampir 3 hari sebelum dipakai pasien berikutnya. Acuan 1–3 hari |

**"Hari perawatan" berbeda dengan "lama dirawat":**

- **Hari perawatan** dihitung per tanggal pasien menempati tempat tidur **di dalam periode**.
  Tanggal pulang tidak dihitung (kecuali masuk dan pulang di hari yang sama = 1 hari).
- **Lama dirawat** = tanggal pulang − tanggal masuk, untuk pasien yang **pulang di dalam periode**,
  termasuk hari-hari sebelum periode dimulai.

Contoh di tab Rawat inap ([12.8](#128-data-sumber-menelusuri-angka)): pasien masuk **23 Nov**, pulang
**27 Nov**, dan periode mulai **24 Nov**. Lama dirawatnya **4 hari**, tetapi hari perawatan di
periode hanya **3** (24, 25, 26 Nov).

**Indikator lain:**

| Indikator | Penjelasan |
|---|---|
| **Median waktu tunggu** | Semua waktu tunggu diurutkan, lalu diambil nilai tengahnya. Dipakai median (bukan rata-rata) agar satu pasien yang menunggu sangat lama tidak membuat angka terlihat buruk semua. Acuan rawat jalan ≤ 60 menit |
| **Kunjungan pasien baru** | Kunjungan yang merupakan kunjungan **pertama** pasien itu di rumah sakit |
| **RME lengkap saat cek pertama** | RME yang langsung lengkap saat diperiksa pertama kali ÷ RME yang sudah diperiksa. Targetnya 100% |
| **RME final** | Kunjungan selesai yang RME-nya sudah difinalisasi ÷ kunjungan selesai |
| **Pendapatan diterima** | Semua pembayaran pada periode, **termasuk baris koreksi yang bernilai negatif** |

> 💡 Nilai acuan dipakai untuk **latihan membaca angka**, bukan untuk menilai mutu rumah sakit.
> Modul mutu (U-04) masih ditunda.

## 12.4 Rekap & indikator

Klik **Rekap & Indikator**. Pilih jenis rekap di deretan tombol atas:

| Jenis | Isi tabel |
|---|---|
| **Kunjungan** | Jumlah kunjungan per unit: pasien baru, pasien lama, dirawat inap, persentase |
| **Waktu tunggu** | Median, rata-rata, dan waktu tunggu terlama per poli/IGD, jumlah yang menunggu > 60 menit |
| **Indikator tempat tidur (BOR/ALOS/BTO/TOI)** | Keempat indikator dengan **perhitungan lengkap** dan nilai acuan |
| **10 besar diagnosis** | Diagnosis utama terbanyak dari RME final |
| **Pendapatan** | Penerimaan per penjamin × cara bayar, kolom koreksi, dan total bersih |
| **Kelengkapan RME** | Per unit: kunjungan selesai, RME diperiksa, lengkap saat cek pertama, RME final |
| **Kamus indikator** | Daftar definisi semua angka (bukan tabel) |

![Rekap kunjungan](img/74-rekap-kunjungan.jpg)

Setiap rekap berisi:

1. **Kotak ringkasan** di atas (angka-angka dasar).
2. **Tabel** dengan baris **Total** di bawah.
3. **Definisi & sumber**: rumus dan asal data setiap angka.

Contoh rekap **Indikator tempat tidur**. Kolom **Perhitungan** menunjukkan angka yang dimasukkan ke
rumus, jadi bisa dihitung ulang dengan kalkulator:

![Rekap indikator tempat tidur](img/75-rekap-tempat-tidur.jpg)

Tombol di kanan saringan:

| Tombol | Fungsi | Siapa |
|---|---|---|
| **Excel** | Unduh rekap sebagai `.xlsx` | Semua yang bisa membuka |
| **CSV** | Unduh rekap sebagai `.csv` | Semua yang bisa membuka |
| **Cetak / PDF** | Buka versi cetak di tab baru | Semua yang bisa membuka |
| **Simpan sebagai laporan** | Simpan rekap ini sebagai laporan draf | Operator Data & Analis |

**Kamus indikator** merangkum definisi, rumus, satuan, sumber, dan nilai acuan setiap angka:

![Kamus indikator](img/76-kamus-indikator.jpg)

## 12.5 Menyimpan laporan: draf lalu final

1. Di **Rekap & indikator**, pilih jenis dan periodenya (contoh *Indikator tempat tidur*, 30 hari terakhir).
2. Klik **Simpan sebagai laporan**.
3. Judul sudah terisi otomatis (jenis + periode) dan boleh diubah. Isi **Catatan analisis**
   (opsional), yaitu penjelasan kamu tentang angkanya. Contoh: *BOR 30 hari terakhir masih di dalam rentang
   acuan 60–85%. ALOS di bawah acuan 6–9 hari karena sebagian besar pasien IGD dirawat singkat.*

   ![Simpan sebagai laporan](img/77-simpan-laporan.jpg)

4. Klik **Simpan draf**. Halaman laporan terbuka:

   ![Laporan draf](img/78-laporan-draf.jpg)

5. Periksa angkanya. Catatan analisis masih bisa diubah di kotak kanan (klik **Simpan catatan**).
   Draf yang tidak jadi dipakai bisa dihapus dengan **Hapus draf**.
6. Bila sudah yakin, klik **Finalisasi** lalu **OK**.

   ![Laporan final](img/79-laporan-final.jpg)

| | Draf | Final |
|---|---|---|
| Angka | **Dihitung ulang** setiap kali dibuka, mengikuti data terbaru | **Dibekukan** saat finalisasi. Transaksi baru tidak mengubahnya |
| Catatan analisis | Bisa diubah | Terkunci |
| Hapus | Bisa | **Tidak bisa** |
| Ekspor & cetak | Bisa (angka saat itu) | Bisa (angka beku) |

> ⚠️ Laporan final **tidak bisa diubah atau dihapus**, sama seperti RME final. Kalau ada yang perlu
> dikoreksi, buat **laporan baru** dari halaman Rekap. Setiap simpan, finalisasi, dan hapus tercatat
> di jejak aktivitas.

> 💡 **Kenapa harus dibekukan?** Laporan bulanan yang sudah dikirim ke pimpinan tidak boleh berubah
> diam-diam. Kalau besok ada pembayaran yang dikoreksi, laporan final tetap berisi angka saat
> dilaporkan. Coba sendiri: finalisasi laporan Kunjungan, daftarkan satu kunjungan baru di U-01,
> lalu bandingkan laporan final dengan halaman Rekap.

## 12.6 Ekspor Excel/CSV dan cetak PDF

Tombol **Excel**, **CSV**, dan **Cetak / PDF** ada di halaman Rekap (rekap yang belum disimpan) dan
di halaman laporan.

**Isi berkas Excel/CSV** (urutan dari atas):

1. Label `DATA SIMULASI – BUKAN DATA PASIEN NYATA` (berwarna kuning di Excel).
2. Keterangan: judul, fasilitas (fiktif), jenis, periode, unit, penjamin, status, waktu unduh.
3. Ringkasan, lalu tabel beserta baris **Total**.
4. Definisi & sumber, dan catatan analisis (bila ada).
5. Label simulasi lagi di baris terakhir.

Angka disimpan sebagai **angka**, bukan teks, jadi bisa langsung dijumlah atau dibuat grafik di Excel.

> 💡 **Excel atau CSV?** Pakai **Excel** bila ragu. CSV memakai pemisah titik koma (`;`) dan koma
> desimal, sesuai Excel berbahasa Indonesia. Kalau di komputer berbahasa Inggris CSV terbuka dalam
> satu kolom, pakai berkas Excel saja.

**Cetak / PDF** membuka halaman cetak di tab baru. Klik **Cetak / simpan PDF**, lalu di jendela
cetak browser pilih **Simpan sebagai PDF** bila ingin berkas PDF.

![Cetak laporan](img/80-cetak-laporan.jpg)

Status di berkas menunjukkan jenisnya: **Final · angka dibekukan …**, **Draf**, atau **Rekap (belum
disimpan sebagai laporan)**.

> ✅ **Angka selalu sama.** Layar dasbor, halaman rekap, berkas Excel/CSV, dan halaman cetak dihitung
> oleh mesin yang sama. Dengan saringan yang sama, hasilnya pasti sama. Ini sudah diuji otomatis
> sesuai syarat uji penerimaan dokumen dosen.

## 12.7 Daftar laporan

Klik **Laporan**. Tab **Semua / Draf / Final** beserta jumlahnya. Klik **Buka** untuk melihat laporan.

![Daftar laporan](img/81-daftar-laporan.jpg)

## 12.8 Data sumber: menelusuri angka

Data sumber menampilkan **baris-baris data** yang membentuk angka di dasbor. Gunanya untuk membuktikan
angka dan mencari data yang janggal. Cara membukanya:

- klik **Lihat data sumber →** di kartu dasbor, atau
- klik baris di grafik **Kunjungan per unit / per penjamin**, atau
- buka menu **Data Sumber** (peran **Operator Data** atau **Analis**).

| Tab | Isi |
|---|---|
| **Kunjungan** | Nomor kunjungan, pasien, unit · jenis kunjungan, penjamin, waktu daftar, **waktu tunggu**, status |
| **Rawat inap** | Pasien, tempat tidur (termasuk riwayat pindah), masuk, pulang, lama dirawat, **hari perawatan di periode**, cara pulang |
| **Pembayaran** | Kuitansi, tagihan, pasien, penjamin, cara bayar, waktu, jumlah. **Koreksi berlatar merah muda** dan bernilai negatif |
| **Kelengkapan RME** | Kunjungan selesai, status RME, hasil **cek pertama** (Lengkap/Belum lengkap), jumlah cek |

Contoh: dasbor tersaring IGD menunjukkan **54 kunjungan**. Di Data Sumber, tab Kunjungan dengan unit
IGD juga berisi **54 baris**:

![Data sumber kunjungan IGD](img/82-sumber-kunjungan.jpg)

Tab **Rawat inap** menampilkan total **hari perawatan** dan **pasien keluar** di atas tabel. Kedua
angka ini harus sama dengan rekap tempat tidur (182 dan 41):

![Data sumber rawat inap](img/83-sumber-rawat-inap.jpg)

Tab **Kelengkapan RME** memperlihatkan RME mana yang belum lengkap saat cek pertama:

![Data sumber kelengkapan RME](img/84-sumber-rme.jpg)

> ⚠️ Data sumber **tidak menampilkan isi klinis** RME (keluhan, pemeriksaan, dan sebagainya). Hanya data
> administrasi yang dibutuhkan untuk mengecek angka. Isi klinis tetap hanya bisa dibuka di modul
> Rekam Medis oleh peran yang berhak ([Bab 10](10-u02-rekam-medis.md)).

## 12.9 Tampilan Pimpinan

Ganti **Bertugas sebagai → Pimpinan**. Dasbor, rekap, dan laporan tetap bisa dibuka dan diekspor,
tetapi:

- menu **Data Sumber** tidak ada, dan tautan **Lihat data sumber** hilang dari kartu;
- tombol **Simpan sebagai laporan** dan **Finalisasi** tidak muncul.

![Dasbor sebagai Pimpinan](img/85-dasbor-pimpinan.jpg)

Bila Pimpinan membuka alamat Data Sumber secara langsung, muncul halaman **Akses ditolak**.

## 12.10 Latihan

Latihan lengkap U-03 (tujuh langkah sesuai skenario demo) ada di
[Bab 13 › Latihan E](13-latihan-lengkap.md#latihan-e-membaca-dasbor-dan-menyusun-laporan-u-03).

[← Bab 11](11-u05b-tagihan-kasir.md) · [Daftar isi](README.md) · [Bab 13 →](13-latihan-lengkap.md)
