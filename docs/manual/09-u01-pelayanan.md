# Bab 9 · U-01 Administrasi Pelayanan

[← Bab 8](08-ruang-simulasi.md) · [Daftar isi](README.md) · [Bab 10 →](10-u02-rekam-medis.md)

Modul ini meniru perjalanan pasien di rumah sakit: **daftar → antre → dilayani di poli → (pemeriksaan
penunjang) → selesai**, dan bila perlu **rawat inap → pindah tempat tidur → pulang**.

Menu ada di grup **PELAYANAN (U-01)**: **Pendaftaran**, **Antrean & Poli**, **Penunjang**, **Rawat Inap**.

## 9.0 Status kunjungan

```
 Terdaftar ──► Menunggu ──► Dipanggil ──► Dilayani ──► Selesai
     └──────────── Batal (hanya sebelum dilayani, alasan wajib)
```

| Status | Artinya |
|---|---|
| **Terdaftar / Menunggu** | Sudah daftar, menunggu di antrean poli |
| **Dilayani** | Sedang dilayani di poli/IGD |
| **Selesai** | Pelayanan selesai atau pasien pulang dari rawat inap → **siap ditagih** di kasir |
| **Batal** | Dibatalkan petugas loket sebelum dilayani |

---

## 9.1 Pendaftaran pasien (Petugas Loket / Admisi)

**Prinsip utama: cari pasien lama dulu.** Satu pasien = satu No. RM selamanya.

### a. Pasien lama

1. Buka **Pendaftaran**.
2. Di kotak **1 Cari pasien**, ketik No. RM, nama, atau NIK. Contoh `Siti` atau `SIM-000007`
   (klik contoh `SIM-000007` di bawah kotak untuk mengisinya otomatis).

   ![Cari pasien](img/31-cari-pasien.jpg)

3. Klik pasien yang tepat di daftar hasil. Identitasnya tampil di kotak **2 Daftarkan kunjungan**:
   tanggal lahir, NIK, alamat, penjamin utama, kunjungan sebelumnya.

   ![Daftarkan kunjungan](img/32-daftar-kunjungan.jpg)

4. Isi:
   - **Tujuan**: poli atau IGD, contoh *Poli Umum*.
   - **Dokter (fiktif)**: daftar dokter mengikuti tujuan yang dipilih.
   - **Penjamin kunjungan ini**: *Umum (bayar sendiri)*, *JKN (tiruan)*, atau *Asuransi Sehat Sentosa (tiruan)*.
5. Klik **Daftarkan kunjungan**.

Hasilnya:

![Kunjungan terdaftar, siap cetak tiket](img/121-pendaftaran-cetak.jpg)

- Muncul pesan *"Kunjungan KJ-… terdaftar. Nomor antrean Poli Umum: 1."*
- Di kotak **2** tampil ringkasan hijau **Kunjungan KJ-… terdaftar** dengan dua tombol:
  **Cetak tiket antrean** dan **Kartu pasien** (lihat [d. Mencetak tiket antrean & kartu pasien](#d-mencetak-tiket-antrean--kartu-pasien)).
- Pasien mendapat **nomor kunjungan baru** (contoh `KJ-20261222-0001`), tetapi **No. RM tetap** `SIM-000007`.
- Biaya **Pendaftaran pasien (REG) Rp25.000** otomatis tercatat di kunjungan.

Klik **Ganti** di kartu pasien bila salah memilih.

### b. Pasien baru

1. Klik **Pasien baru** (kanan atas), atau **Daftarkan pasien baru** bila pencarian tidak menemukan apa-apa.
2. Isi formulir:

   | Kolom | Aturan |
   |---|---|
   | **Nama lengkap**, **Tanggal lahir**, **Jenis kelamin** | Wajib |
   | **NIK (fiktif)** | Wajib berawalan `9999` (16 digit). **Jangan memakai NIK asli** |
   | **Telepon**, **Alamat** | Opsional |
   | **Penjamin utama** | Default *Umum* |
   | **No. kartu JKN tiruan** | Opsional, berawalan `9999` |

3. Klik **Simpan pasien**. Pasien baru mendapat No. RM berikutnya (contoh `SIM-000021`), lalu langsung bisa didaftarkan kunjungannya.

### c. Peringatan calon pasien yang sama (cek duplikasi)

Sebelum membuat No. RM baru, sistem memeriksa **nama, tanggal lahir, dan NIK**. Bila mirip pasien lama:

![Cek duplikasi](img/34-cek-duplikasi.jpg)

- **Pakai pasien ini** → memakai No. RM lama (pilihan yang benar bila memang orangnya sama).
- **Bukan orang yang sama, tetap buat pasien baru** → hanya bila yakin orangnya berbeda.

> ⚠️ Ini salah satu **jebakan latihan**: *Siti Rahmawati* (lahir 21 Apr 1988) sudah ada sebagai
> `SIM-000007`. Membuat No. RM baru untuknya adalah kesalahan administrasi.

### d. Mencetak tiket antrean & kartu pasien

Keduanya terbuka di **tab baru** dalam versi cetak, lengkap dengan label `DATA SIMULASI – BUKAN DATA
PASIEN NYATA`. Klik **Cetak / simpan PDF** di bagian atas untuk mencetak atau menyimpannya sebagai PDF.

| Dokumen | Cara membuka | Isinya |
|---|---|---|
| **Tiket antrean** | Tombol **Cetak tiket antrean** di ringkasan hijau setelah kunjungan terdaftar | Nama fasilitas, tanggal & jam, unit tujuan, **nomor antrean besar**, nama pasien, No. RM, no. kunjungan, dokter, penjamin. Lebarnya seukuran kertas struk 80 mm |
| **Kartu pasien** (kartu identitas berobat) | Tombol **Kartu pasien** di ringkasan hijau, atau di kartu pasien terpilih (kotak **2**) | Kartu seukuran KTP berisi **No. RM**, nama, tanggal lahir, jenis kelamin, dan penjamin. Di bawahnya ada NIK fiktif, telepon, alamat, dan tanggal terdaftar |

![Tiket antrean](img/122-tiket-antrean.jpg)

![Kartu pasien](img/123-kartu-pasien.jpg)

> 💡 Pasien IGD tidak mendapat nomor antrean (langsung ditangani), jadi yang muncul hanya tombol
> **Kartu pasien**. Kedua dokumen ini hanya bisa dibuka **petugas pendaftaran** (Petugas Loket,
> Petugas Admisi/Bangsal) dan dosen pengampu.

---

## 9.2 Antrean & poli

1. Buka **Antrean & Poli**.
2. Pilih tab unit, contoh **Poli Umum**.

   ![Antrean](img/35-antrean.jpg)

3. Di daftar **Menunggu**:
   - **Panggil** → memanggil pasien (status *Dipanggil*).
   - **Lewati** → pasien tidak datang saat dipanggil.
   - **Layani** → mulai melayani. Halaman detail kunjungan langsung terbuka.

   ![Pasien dipanggil](img/35b-dipanggil.jpg)

Pasien yang sedang dilayani pindah ke daftar **Sedang dilayani**.

---

## 9.3 Detail kunjungan (Petugas Pelayanan)

![Kunjungan sedang dilayani](img/36-kunjungan-dilayani.jpg)

| Bagian | Isi |
|---|---|
| Kartu pasien | Nama, No. RM, jenis kunjungan (Rawat Jalan / IGD / Rawat Inap), unit, dokter, penjamin |
| Garis waktu | **Daftar → Dipanggil → Mulai dilayani → Selesai**, dengan jam tiap tahap |
| Tombol kanan atas | **Isi RME / Buka RME**, **Rawat inap**, **Selesai dilayani**, **Buat tagihan / Buka tagihan**. Muncul sesuai peran dan status |
| **Layanan** | Daftar layanan + tarif yang **dibekukan saat dicatat** + total |
| **Pemeriksaan penunjang** | Permintaan lab/radiologi/farmasi dan statusnya |
| **Tindakan lain** | **Alih poli**, **Rujuk keluar**, **Batalkan kunjungan** |

### a. Mencatat layanan

1. Di bagian **Layanan**, pilih **Tambah layanan**, contoh *Konsultasi dokter umum*.
2. Isi **Jumlah** (default 1).
3. Klik **Catat**.

![Layanan dan penunjang](img/37-kunjungan-layanan.jpg)

> ℹ️ Beberapa layanan **dicatat otomatis oleh sistem** dan tidak bisa ditambah manual:
> pendaftaran (saat daftar), pemeriksaan penunjang (saat hasil dikirim), administrasi rawat inap
> (saat admisi), dan kamar (saat pulang).

### b. Meminta pemeriksaan penunjang

1. Di **Pemeriksaan penunjang**, pilih **Unit penunjang** (Laboratorium / Radiologi / Farmasi).
2. Pilih **Pemeriksaan**, contoh *Pemeriksaan darah lengkap*.
3. Klik **Kirim permintaan**. Statusnya **Diminta** sampai diproses petugas penunjang ([9.4](#94-penunjang-petugas-penunjang)).

### c. Alih poli

Untuk pasien rawat jalan yang sedang dilayani: **Alih poli** → pilih **Poli tujuan** → isi **Alasan**
(opsional) → **Alihkan**. Pasien masuk antrean poli tujuan dengan nomor kunjungan yang sama.

### d. Rujuk keluar

**Rujuk keluar** → isi **Fasilitas tujuan (fiktif)**, contoh *RS Rujukan Simulasi*, dan
**Alasan administrasi** (opsional) → **Catat rujukan**. Kunjungan langsung **Selesai**. Riwayatnya
tampil di **Riwayat alih & rujukan**.

### e. Batalkan kunjungan

Hanya untuk kunjungan yang **belum dilayani**, oleh Petugas Loket/Admisi: **Batalkan kunjungan** →
isi **Alasan pembatalan** (wajib) → **Batalkan kunjungan**.

### f. Selesai dilayani

Klik **Selesai dilayani** lalu setujui konfirmasinya.

![Kunjungan selesai](img/40-kunjungan-selesai.jpg)

- Status menjadi **Selesai**. Layanan diteruskan ke kasir (**siap ditagih**).
- ⚠️ Tidak bisa diselesaikan bila masih ada **pemeriksaan penunjang yang belum selesai**.

---

## 9.4 Penunjang (Petugas Penunjang)

![Daftar permintaan penunjang](img/38-penunjang.jpg)

1. Buka **Penunjang**. Tab **Perlu diproses** berisi permintaan baru (diperbarui otomatis tiap 15 detik).
2. Klik **Proses** → status *Diproses*.
3. Klik **Kirim hasil** → status *Selesai*. Hasil berupa **teks fiktif dari paket data dosen** dan
   biayanya otomatis tercatat di kunjungan.

![Penunjang selesai](img/39-penunjang-selesai.jpg)

Tab **Selesai** dan **Semua** untuk melihat riwayat.

---

## 9.5 Rawat inap (Petugas Admisi/Bangsal)

Buka **Rawat Inap**.

![Papan tempat tidur](img/41-rawat-inap.jpg)

### Papan tempat tidur

Setiap kotak = satu tempat tidur: kode (contoh `MLT-01`), kelas, nama kamar, dan warnanya:

| Warna/status | Artinya | Aksi di kotak |
|---|---|---|
| Hijau **Kosong** | Siap dipakai | **Pakai** → membuka form admisi dengan tempat tidur ini |
| Ungu **Terisi** | Ada pasien aktif (nama tampil) | – |
| Kuning **Dibersihkan** | Baru ditinggal pasien | **Tandai siap** → kembali Kosong |
| Abu **Diblokir** | Tidak bisa dipakai | – |

> ⚠️ **Satu tempat tidur hanya untuk satu pasien aktif.** Tempat tidur terisi atau sedang
> dibersihkan tidak muncul di pilihan.

### a. Admisi

Dua cara:

- **Dari poli/IGD** (pasien sudah punya kunjungan yang sedang dilayani): buka detail kunjungannya →
  klik **Rawat inap**. Nomor kunjungan dan tagihan **tetap satu** dengan kunjungan poli/IGD.
- **Admisi langsung** (tanpa lewat poli): klik **Admisi pasien** → cari di **Pasien (admisi langsung)**
  dengan No. RM atau nama → pilih pasien → pilih **Penjamin**.

Lalu:

1. Pilih **Tempat tidur** yang kosong.
2. **Hak kelas (opsional)**: kelas yang menjadi hak pasien bila berbeda dari kelas tempat tidur.
   Kosongkan bila sama.
3. Klik **Admisi**.

![Form admisi](img/42-admisi.jpg)

Biaya **Administrasi rawat inap (Rp50.000)** otomatis tercatat. Pasien muncul di **Pasien sedang dirawat**.

### b. Pindah tempat tidur

Di baris pasien klik **Pindah** → pilih **Tempat tidur baru** → isi **Alasan pindah** (contoh
*Dekat ruang perawat*) → **Pindahkan**.

![Pindah tempat tidur](img/43-pindah.jpg)

Tempat tidur lama menjadi **Dibersihkan**. Riwayat hunian tercatat untuk menghitung biaya kamar.

### c. Pulang

Klik **Pulang** → pilih **Cara pulang**: *Sembuh/Perbaikan*, *Dirujuk*, *Atas permintaan sendiri*,
*Meninggal*, atau *Lainnya* → **Pulangkan**.

![Pulangkan pasien](img/44-pulang.jpg)

Yang terjadi:
- **Biaya kamar dihitung otomatis** per kelas tempat tidur yang pernah ditempati.
- Kunjungan menjadi **Selesai** → siap ditagih.
- Tempat tidur menjadi **Dibersihkan**. Klik **Tandai siap** bila sudah siap dipakai lagi.

![Setelah pasien pulang](img/45-setelah-pulang.jpg)

> 💡 **Cara hitung hari rawat:** dihitung per pergantian tanggal. Masuk 15 Feb dan pulang 18 Feb =
> **3 hari**. Masuk dan pulang di hari yang sama = **1 hari**. Contoh: kelas 3 selama 3 hari =
> 3 × Rp150.000 = Rp450.000.

[← Bab 8](08-ruang-simulasi.md) · [Daftar isi](README.md) · [Bab 10 →](10-u02-rekam-medis.md)
