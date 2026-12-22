# Bab 8 · Ruang simulasi

[← Bab 7](07-laboran.md) · [Daftar isi](README.md) · [Bab 9 →](09-u01-pelayanan.md)

Ruang simulasi adalah "rumah sakit fiktif" tempat mahasiswa bekerja. Setiap kelompok punya ruang
sendiri dengan data sendiri.

## 8.1 Cara masuk

| Siapa | Dari mana |
|---|---|
| Mahasiswa | **Praktikum** → buka sesi → **Masuk ruang simulasi** ([Bab 6](06-mahasiswa.md#64-masuk-ruang-simulasi)) |
| Dosen | **Sesi Praktikum** → **Kelola** → **Pantau** di kartu kelompok (mode baca) ([Bab 5.10](05-dosen.md#510-memantau-kelompok)) |

## 8.2 Mengenal tampilan ruang simulasi

![Beranda fasilitas](img/30-beranda-fasilitas.jpg)

Tampilannya berbeda dari halaman biasa: **sidebar ungu tua**, menandakan kamu sedang "bertugas" di fasilitas fiktif.

| Bagian | Letak | Fungsi |
|---|---|---|
| Logo & **RSU Sehat Bersama** | kiri atas | Nama fasilitas fiktif dan nomor ruang (contoh *Ruang #18*) |
| **Bertugas sebagai** | di bawah logo | Peran simulasi yang sedang aktif. Bisa diganti bila punya lebih dari satu peran |
| Menu per modul | kiri | Contoh *PELAYANAN (U-01)*, *REKAM MEDIS (U-02)*, *KEUANGAN (U-05B)*. **Hanya menu yang boleh dibuka peran aktif yang tampil** |
| Menu **BERSAMA** | kiri, di bawah menu modul | **Data Induk & Tarif** dan **Peran & Hak Akses**. Selalu tampil untuk semua peran ([8.7](#87-data-induk--tarif), [8.8](#88-peran--hak-akses)) |
| Banner kuning | paling atas | `DATA SIMULASI – BUKAN DATA PASIEN NYATA`, selalu ada |
| Chip peran | kanan atas | Mengingatkan peran aktif |
| **Kembali ke halaman praktikum** | kiri bawah | Keluar dari ruang simulasi |

### Beranda fasilitas

- Banner **Selamat bertugas** + judul skenario.
- Kartu angka: **Kunjungan hari ini**, **Menunggu di antrean**, **Pasien dirawat**, **Tempat tidur kosong**.
- **Kunjungan terbaru**: 5 kunjungan terakhir beserta statusnya. Pada data awal sudah ada 5 kunjungan riwayat berstatus *Selesai*.
- **Menu tugas Anda**: jalan pintas ke menu peran aktif.
- **Langkah praktik**: tugas skenario, sama dengan di halaman sesi.

## 8.3 Ganti peran: "Bertugas sebagai"

Bila dosen memberimu lebih dari satu peran:

1. Klik kotak **Bertugas sebagai** di kiri atas.
2. Pilih peran lain, contoh **Kasir**.
3. Halaman dimuat ulang. **Menu, tombol, dan hak akses langsung mengikuti peran baru.** Kamu tetap di halaman yang sama bila peran baru boleh membukanya.

> 💡 Setiap tindakan dicatat **dengan peran yang sedang aktif**. Jadi pastikan perannya benar
> sebelum bekerja. Contoh: mendaftarkan pasien sebagai *Petugas Loket*, bukan sebagai *Kasir*.

## 8.4 Peran simulasi dan menu yang muncul

| Peran simulasi | Menu yang muncul | Yang boleh dilakukan |
|---|---|---|
| **Petugas Loket** | Pendaftaran, Antrean & Poli | Cari/daftar pasien, daftar kunjungan, panggil antrean, mulai layani, batalkan kunjungan |
| **Petugas Admisi/Bangsal** | Pendaftaran, Antrean & Poli, Rawat Inap | Daftar pasien/kunjungan, admisi, pindah tempat tidur, pulang, tandai tempat tidur siap |
| **Petugas Penunjang** | Penunjang | Memproses permintaan lab/radiologi/farmasi dan mengirim hasil |
| **Petugas Pelayanan** | Antrean & Poli, Penunjang, Rawat Inap (lihat), Indeks & Berkas, Daftar RME, Indeks Kasus | Melayani kunjungan, catat layanan, minta penunjang, alih poli, rujuk, selesai dilayani, isi draf RME, tambah lampiran RME, adendum |
| **Petugas Rekam Medis** | Antrean & Poli, Rawat Inap (lihat), Indeks & Berkas, Daftar RME, Indeks Kasus, Kerahasiaan | Lihat isi klinis, cek kelengkapan, verifikasi, terima/tolak kode, finalisasi, adendum, pinjam/kembali berkas, setujui pelepasan salinan |
| **Petugas Pengodean** | Antrean & Poli, Rawat Inap (lihat), Indeks & Berkas, Daftar RME, Indeks Kasus | Lihat isi klinis, tambah/hapus kode, pilih diagnosis utama |
| **Kasir** | Tagihan & Kasir, Rekap Kas | Buat & finalisasi tagihan, terima pembayaran, cetak kuitansi |
| **Bagian Keuangan** | Data Induk & Tarif | **Mengubah tarif layanan** mulai tanggal tertentu ([Bab 11.8](11-u05b-tagihan-kasir.md#118-tarif-per-periode-bagian-keuangan)) |
| **Pimpinan** | Dasbor, Rekap & Indikator, Laporan, Tagihan & Kasir, Rekap Kas | Menyetujui **koreksi pembayaran**, melihat dasbor & laporan, ekspor/cetak. Tidak bisa membuka Data Sumber |
| **Operator Data, Analis** | Dasbor, Rekap & Indikator, Laporan, Data Sumber, Rekap Kas | Menyusun rekap, menyimpan & memfinalisasi laporan, ekspor/cetak, menelusuri data sumber ([Bab 12](12-u03-sistem-informasi.md)) |
| **Dosen pengampu (mode baca)** | Semua menu | Hanya melihat, termasuk isi klinis RME. Tidak bisa mengubah |
| *Semua peran* | Data Induk & Tarif, Peran & Hak Akses | Melihat data acuan dan aturan hak akses |

> 💡 Daftar lengkap "peran mana boleh melakukan apa" selalu bisa dilihat langsung di aplikasi,
> di menu **Peran & Hak Akses** ([8.8](#88-peran--hak-akses)).

> ⚠️ **Contoh aturan kerahasiaan:** Petugas Loket **tidak bisa** membuka isi klinis RME. Bila
> mencoba, halaman menampilkan *"Isi klinis terkunci untuk peran Anda"*, dan percobaan itu
> tercatat di log akses sebagai **Ditolak**.

## 8.5 Data awal di setiap ruang simulasi

Paket **RSU Sehat Bersama – Poli Umum & Rawat Inap** berisi:

| Data | Isi |
|---|---|
| Unit layanan | Poli Umum, Poli Anak, Poli Penyakit Dalam, Instalasi Gawat Darurat (IGD), Laboratorium, Radiologi, Farmasi, Unit Rekam Medis, Kasir, Admisi Rawat Inap |
| Dokter & pegawai | 10 orang fiktif, contoh *dr. Ratna Kusuma (fiktif)* |
| Bangsal | **Mawar** (MWR-01–02 kelas 1, MWR-03–04 VIP) dan **Melati** (MLT-01–04 kelas 3, MLT-05–06 kelas 2) |
| Penjamin | **Umum (bayar sendiri)**, **JKN (tiruan)**, **Asuransi Sehat Sentosa (tiruan)** |
| Pasien | 20 pasien fiktif, No. RM `SIM-000001` s.d. `SIM-000020` |
| Kunjungan riwayat | 5 kunjungan lampau berstatus selesai, untuk latihan U-02 dan kasir tanpa harus mengerjakan U-01 dulu |

Semua data ini bisa dilihat kapan saja di menu **Data Induk & Tarif** ([8.7](#87-data-induk--tarif)).

**Tarif layanan** (berlaku sejak 1 Jan 2026):

| Kode | Layanan | Tarif |
|---|---|---|
| REG | Pendaftaran pasien | Rp25.000 |
| KONS-UMUM | Konsultasi dokter umum | Rp75.000 |
| KONS-SPES | Konsultasi dokter spesialis | Rp150.000 |
| IGD-TRIASE | Pelayanan IGD | Rp125.000 |
| LAB-DL | Pemeriksaan darah lengkap | Rp90.000 |
| LAB-GDS | Pemeriksaan gula darah sewaktu | Rp35.000 |
| RAD-THX | Rontgen thorax | Rp175.000 |
| FARM-RESEP | Pelayanan resep | Rp15.000 |
| ADM-RI | Administrasi rawat inap | Rp50.000 |
| KMR | Kamar rawat inap (per hari): kelas 3 / kelas 2 / kelas 1 / VIP | Rp150.000 / Rp250.000 / Rp400.000 / Rp750.000 |

**Kunjungan riwayat dan total tagihannya** (untuk latihan kasir):

| No. RM | Pasien | Kunjungan | Penjamin | RME | Total tagihan |
|---|---|---|---|---|---|
| `SIM-000001` | Ahmad Fauzi | Poli Umum | JKN (tiruan) | Draf | Rp100.000 |
| `SIM-000002` | Budi Santoso | Poli Umum + lab | **Umum** | Final | Rp190.000 |
| `SIM-000003` | Citra Lestari | IGD → rawat inap kelas 3, 3 hari | JKN (tiruan) | Draf (belum disahkan, sengaja salah) | Rp650.000 |
| `SIM-000004` | Dewi Anggraeni | Poli Penyakit Dalam + gula darah | Asuransi (tiruan) | Final | Rp210.000 |
| `SIM-000013` | Mega Utami | Poli Anak | JKN (tiruan) | Draf | Rp175.000 |

**Paket "Data Sebulan"** (untuk latihan U-03) berisi semua data di atas **ditambah** 40 pasien riwayat
(`SIM-000021`–`SIM-000060`) dan ± 190 kunjungan selesai selama 30 hari terakhir, lengkap dengan rawat
inap, RME final, dan tagihan lunas. Pasien baru yang didaftarkan di paket ini mulai dari `SIM-000061`.
Rinciannya di [Bab 12.0](12-u03-sistem-informasi.md#120-data-untuk-latihan-paket-data-sebulan).

> 💡 Paket data juga berisi **jebakan latihan**. Contoh: pasien *Siti Rahmawati* sudah terdaftar
> sebagai `SIM-000007`. Bila petugas loket membuat pasien baru dengan nama dan tanggal lahir yang
> sama, sistem memperingatkan calon duplikasi.

## 8.6 Mode baca

Kadang ruang simulasi hanya bisa **dilihat**, tidak bisa diubah. Tandanya ada chip abu-abu
**Mode baca · (alasan)** di kanan atas, dan label **Mode baca** di bawah *Bertugas sebagai*.

![Ruang simulasi mode baca](img/100-simulasi-mode-baca.jpg)

| Alasan yang tampil | Kapan |
|---|---|
| **Hasil kerja sudah dikumpulkan** | Kelompok sudah menekan **Kumpulkan hasil** ([Bab 6.6](06-mahasiswa.md#66-menulis-refleksi--mengumpulkan-hasil)) |
| **Hasil kerja sudah dinilai** | Dosen sudah menyimpan nilai |
| **Sesi tidak sedang berjalan** | Sesi belum dibuka atau sudah ditutup |

Di mode baca:

- Menu **sesuai peranmu tetap tampil**, jadi kamu bisa melihat lagi data dan laporan yang sudah dibuat.
- Semua tindakan yang mengubah data ditolak dengan pesan *"Mode baca tidak berhak …"*.
- Aturan kerahasiaan tetap berlaku: Petugas Loket tetap **tidak bisa** membuka isi klinis RME.

> ℹ️ Dosen yang membuka lewat **Pantau** memakai mode berbeda: **Dosen pengampu (mode baca)**, yang
> bisa melihat semua menu.

## 8.7 Data induk & tarif

Menu **Data Induk & Tarif** (grup *BERSAMA*) menampilkan data acuan yang dipakai semua transaksi di
fasilitas ini. Semua peran bisa membukanya, tetapi **hanya Bagian Keuangan yang bisa mengubah tarif**.

![Data induk: fasilitas & unit](img/115-data-induk-unit.jpg)

| Tab | Isinya |
|---|---|
| **Fasilitas & Unit** | Nama dan kode fasilitas fiktif, lalu daftar unit layanan (poli, IGD, penunjang, unit kerja) beserta jenis dan statusnya |
| **Bangsal & Tempat Tidur** | Jumlah tempat tidur per status (kosong, terisi, dibersihkan, diblokir) dan petak tempat tidur per bangsal |
| **Pegawai** | Nomor pegawai, nama, profesi, jabatan, unit, dan jenis hubungan kerja (semua fiktif). Bisa dicari |
| **Penjamin** | Umum, JKN (tiruan), dan asuransi (tiruan) |
| **Layanan & Tarif** | Setiap layanan beserta tarif yang **sedang berlaku**, periodenya, tarif yang **akan berlaku**, dan riwayat tarif lama |
| **Kode Latihan** | Daftar kode diagnosis dan tindakan latihan yang dipakai paket praktik |

![Data induk: bangsal & tempat tidur](img/116-data-induk-bangsal.jpg)

![Data induk: layanan & tarif](img/117-data-induk-tarif.jpg)

> 💡 **Harga dibekukan.** Saat layanan dicatat, harganya diambil dari tarif yang berlaku **hari itu**
> lalu disimpan di layanan tersebut. Jadi bila tarif dinaikkan besok, tagihan yang sudah tercatat
> **tidak ikut berubah**. Cara mengubah tarif ada di [Bab 11.8](11-u05b-tagihan-kasir.md#118-tarif-per-periode-bagian-keuangan).

## 8.8 Peran & hak akses

Menu **Peran & Hak Akses** menampilkan dua hal:

- **Pemegang peran**: siapa saja anggota ruang ini dan peran apa yang dipegang masing-masing. Peran
  yang sedang aktif ditandai ungu.
- **Matriks hak akses**: tabel tindakan (baris) × peran (kolom). Tanda ✓ berarti peran itu boleh
  melakukan tindakan tersebut. Kolom peran yang sedang aktif diberi latar ungu muda.

![Peran & hak akses](img/120-hak-akses.jpg)

Matriks ini diambil **langsung dari aturan di aplikasi**, jadi selalu sama dengan yang benar-benar
berlaku. Pakai halaman ini untuk menjawab pertanyaan seperti *"kenapa tombol Finalisasi tidak muncul
untukku?"*: cari baris tindakannya, lalu lihat peran mana yang punya ✓.

[← Bab 7](07-laboran.md) · [Daftar isi](README.md) · [Bab 9 →](09-u01-pelayanan.md)
