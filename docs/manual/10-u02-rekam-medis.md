# Bab 10 · U-02 Rekam Medis

[← Bab 9](09-u01-pelayanan.md) · [Daftar isi](README.md) · [Bab 11 →](11-u05b-tagihan-kasir.md)

Modul ini melatih pengelolaan rekam medis: **indeks pasien & berkas fisik**, **RME latihan**,
**cek kelengkapan**, **pengodean**, **finalisasi**, **adendum**, **indeks kasus**, dan **kerahasiaan**.

Menu ada di grup **REKAM MEDIS (U-02)**: **Indeks & Berkas**, **Daftar RME**, **Indeks Kasus**, **Kerahasiaan**.

> ⚠️ Isi klinis RME hanya **teks fiktif latihan**. Kode diagnosis/tindakan diambil dari daftar kode
> latihan paket praktik. Web tidak memberi diagnosis atau saran medis apa pun.

## 10.0 Alur RME dan siapa mengerjakan apa

```
 ① Draf ──► ② Dinyatakan lengkap ──► ③ Terverifikasi ──► ④ Final ──► (Adendum bila perlu koreksi)
 Petugas      Petugas Rekam Medis      Petugas Rekam        Petugas Rekam    Petugas Pelayanan /
 Pelayanan    (cek kelengkapan)        Medis                Medis            Rekam Medis
                              ▲
              Petugas Pengodean menambah kode → Petugas Rekam Medis menerima/menolak kode
```

| Peran | Bisa melihat isi klinis? | Tugas di RME |
|---|---|---|
| Petugas Pelayanan | ✅ | Mengisi dan mengubah **draf**, menambah adendum |
| Petugas Rekam Medis | ✅ | Cek kelengkapan, verifikasi, terima/tolak kode, finalisasi, adendum |
| Petugas Pengodean | ✅ | Tambah/hapus kode, pilih diagnosis utama |
| Petugas Loket, Kasir, dll. | ❌ **terkunci** (tercatat *Ditolak*) | – |
| Dosen (mode baca) | ✅ | Hanya melihat |

---

## 10.1 Daftar RME

Buka **Daftar RME**.

![Daftar RME](img/53-daftar-rme.jpg)

Tab: **Belum final**, **Belum dikode**, **Terverifikasi**, **Final**, **Semua**. Kotak cari menerima
nama, No. RM, atau nomor kunjungan. Klik **Buka RME** untuk membuka.

Cara lain: dari detail kunjungan ([Bab 9.3](09-u01-pelayanan.md#93-detail-kunjungan-petugas-pelayanan)),
klik **Isi RME** / **Buka RME**.

> ℹ️ RME baru bisa diisi setelah pasien **mulai dilayani**. Kunjungan yang dibatalkan tidak punya RME.

## 10.2 Halaman RME

| Bagian | Isi |
|---|---|
| Kartu pasien | Identitas, jenis kunjungan, status kunjungan, unit, dokter, tanggal pelayanan, selesai/pulang |
| Chip status + **Versi** | Contoh *Draf · Versi 1*. Versi bertambah setiap ada adendum |
| **Formulir RME latihan** | Isian klinis fiktif |
| **Kode diagnosis & tindakan (latihan)** | Daftar kode + status pemeriksaannya |
| **Hasil penunjang** | Permintaan lab/radiologi/farmasi kunjungan ini beserta hasil teks latihannya ([10.11](#1011-hasil-penunjang--lampiran-simulasi-di-rme)) |
| **Lampiran simulasi** | Berkas PDF/JPG/PNG yang dilampirkan ke RME ([10.11](#1011-hasil-penunjang--lampiran-simulasi-di-rme)) |
| **Alur RME** (kanan) | 4 langkah + waktu dan petugas tiap langkah |
| **Cek kelengkapan terakhir** | Hasil centang kelengkapan terbaru |
| **Log akses RME ini** | Siapa membuka/mengubah, sebagai peran apa, kapan, diizinkan/ditolak |
| **Riwayat adendum** | Muncul bila ada adendum |

## 10.3 Mengisi draf (Petugas Pelayanan)

![RME kosong](img/46a-rme-kosong.jpg)

1. (Opsional) Klik **Isi anamnesis dari paket kasus** untuk mengisi keluhan dari teks kasus dosen.
2. Isi kolom:
   - **Anamnesis / keluhan utama**
   - **Hasil pemeriksaan**
   - **Diagnosis (ditulis pengisi)**
   - **Tindakan**
   - **Rencana / edukasi**
   - **Ringkasan pulang** (khusus rawat inap)
   - **Nama petugas pengisi**
3. Centang **Pengesahan (tanda tangan petugas, simulasi)**.
4. Klik **Simpan draf**.

![RME terisi](img/46-rme-isi.jpg)

Draf boleh diubah berkali-kali selama belum terverifikasi.

## 10.4 Isi klinis terkunci untuk peran tanpa hak

Bila peran aktif tidak berhak (contoh **Petugas Loket**), isi klinis disembunyikan:

![RME terkunci](img/47-rme-terkunci.jpg)

Percobaan membuka tetap **tercatat di log akses** sebagai **Ditolak**. Ini sesuai prinsip kerahasiaan rekam medis.

## 10.5 Cek kelengkapan & verifikasi (Petugas Rekam Medis)

Syarat: kunjungan sudah **Selesai** (pasien selesai dilayani atau pulang).

1. Klik **Cek kelengkapan**.

   ![Cek kelengkapan](img/48-cek-kelengkapan.jpg)

2. Centang butir yang **memang ada** di RME:
   - Identitas pasien (nama, No. RM, tanggal lahir) tercantum
   - Tanggal dan jam pelayanan tercantum
   - Anamnesis / keluhan diisi
   - Hasil pemeriksaan diisi
   - Diagnosis ditulis
   - Nama petugas pengisi tercantum
   - Pengesahan (tanda tangan) petugas ada
   - Ringkasan pulang diisi (khusus rawat inap)
3. Bila ada yang kurang, tulis **Catatan kekurangan** (wajib bila tidak lengkap), agar Petugas
   Pelayanan tahu apa yang harus dilengkapi.
4. Klik **Simpan hasil cek**.
5. Bila hasilnya **Lengkap**, klik **Verifikasi** → status **Terverifikasi**.

> ⚠️ Bila draf diubah setelah dicek, kelengkapan harus **dicek ulang** sebelum verifikasi.
>
> 💡 Latihan: RME `SIM-000003` (riwayat rawat inap) sengaja **belum disahkan**. Yang benar: tandai
> tidak lengkap dan kembalikan dengan catatan.

## 10.6 Pengodean (Petugas Pengodean)

1. Di bagian **Kode diagnosis & tindakan (latihan)**, pilih **Tambah kode**, contoh `K29.7 Gastritis, tidak spesifik`.
2. Klik **Tambah**. Status pemeriksaan kode: **Menunggu**.
3. Diagnosis pertama otomatis menjadi **Utama**. Untuk mengganti, klik **Jadikan utama** pada kode diagnosis lain.
4. Klik ikon 🗑 untuk menghapus kode.

![Pengodean](img/49-kode.jpg)

## 10.7 Memeriksa kode & finalisasi (Petugas Rekam Medis)

1. Pada setiap kode berstatus *Menunggu*: klik **Terima** atau **Tolak**.
2. Klik **Finalisasi** lalu setujui konfirmasinya.

![RME final](img/50-rme-final.jpg)

Syarat finalisasi:

| Syarat | Pesan bila belum terpenuhi |
|---|---|
| RME sudah terverifikasi | *Verifikasi RME dulu sebelum finalisasi.* |
| Kunjungan sudah selesai | *Kunjungan belum selesai, RME belum bisa difinalisasi.* |
| Ada **diagnosis utama** | *Belum ada diagnosis utama yang dikode…* |
| Semua kode sudah diperiksa | *Masih ada x kode yang belum diperiksa.* |
| Tidak ada kode yang ditolak | *Ada kode yang ditolak. Petugas Pengodean harus menghapus atau menggantinya dulu.* |

Setelah **Final**, RME dan kodenya **tidak bisa diubah langsung**.

## 10.8 Adendum: koreksi RME final

1. Buka RME final, klik **Tambah adendum**.

   ![Tambah adendum](img/51-adendum.jpg)

2. Ubah isian yang perlu dikoreksi.
3. Isi **Alasan koreksi** (wajib), contoh *Rencana kontrol belum tertulis*.
4. Klik **Simpan adendum**.

![Riwayat adendum](img/52-riwayat-adendum.jpg)

- **Versi** naik (contoh *Versi 2*).
- **Riwayat adendum** menyimpan versi lama, penulis, waktu, dan alasan. Tidak ada yang hilang.

---

## 10.9 Indeks pasien & berkas fisik

Buka **Indeks & Berkas**.

![Indeks pasien](img/54-indeks.jpg)

- Tab **Semua berkas**, **Sedang dipinjam**, **Terlambat kembali**.
- Cari pasien (nama, No. RM, atau NIK fiktif), lalu klik namanya. Di kanan tampil:
  - Identitas pasien.
  - **Berkas fisik**: nomor rak. Disimpan dengan **sistem angka akhir** (dua digit terakhir No. RM),
    contoh `SIM-000007` → **RAK-07**.
  - **Riwayat kunjungan**: semua kunjungan + status RME. Klik ikon dokumen untuk membuka RME.

### Meminjamkan berkas (tracer) & mengembalikan

1. Klik **Pinjamkan**.

   ![Pinjamkan berkas](img/55-pinjam-berkas.jpg)

2. Isi **Unit peminjam** (contoh *Poli Umum*), **Nama peminjam (fiktif)**, **Keperluan** (opsional),
   dan **Harus kembali tanggal** (tidak boleh sebelum hari ini).
3. Klik **Pinjamkan**. Status berkas menjadi **Dipinjam**.

   ![Berkas dipinjam](img/56-berkas-dipinjam.jpg)

4. Saat berkas kembali, klik **Catat kembali ke rak**.

Berkas yang melewati tanggal kembali muncul di tab **Terlambat kembali**.

## 10.10 Kerahasiaan & pelepasan informasi (Petugas Rekam Medis)

Buka **Kerahasiaan**.

![Kerahasiaan](img/57-kerahasiaan.jpg)

### Log akses RME

Setiap pembukaan isi klinis tercatat: **waktu**, **pengguna & peran**, **RME**, **tindakan**
(Lihat/Ubah), **hasil** (Diizinkan/Ditolak). Nyalakan **Hanya yang ditolak** untuk melihat percobaan
akses tanpa hak saja.

### Permintaan salinan RME

Untuk permintaan salinan dari pasien, keluarga, atau penjamin (fiktif):

1. Klik **Catat permintaan salinan** → pilih **RME** (hanya RME **final**) → isi **Nama pemohon
   (fiktif)** dan **Keperluan** → **Catat permintaan**.
2. Putuskan: **Setujui**, atau **Tolak** dengan **Alasan penolakan** (wajib).
3. Bila disetujui, klik **Serahkan salinan** saat salinan diberikan. Penyerahan ini juga masuk log akses.

> ⚠️ Salinan **tidak bisa diserahkan sebelum permintaan disetujui**.

## 10.11 Hasil penunjang & lampiran simulasi di RME

Di bawah kartu kode, halaman RME punya dua kartu tambahan. Keduanya termasuk **isi klinis**, jadi hanya
tampil untuk peran yang boleh melihat isi klinis.

![Hasil penunjang dan lampiran simulasi](img/126-rme-penunjang-lampiran.jpg)

### Hasil penunjang

Menampilkan semua permintaan **laboratorium, radiologi, atau farmasi** pada kunjungan ini: nama
pemeriksaan, unit, status (*Diminta*, *Diproses*, *Selesai*), waktu diminta & selesai, dan **hasilnya**.
Hasil adalah teks latihan dari paket data dosen, dikirim Petugas Penunjang
([Bab 9.4](09-u01-pelayanan.md#94-penunjang-petugas-penunjang)). Kartu ini hanya untuk dibaca.

### Lampiran simulasi

Contoh lampiran: hasil lab tiruan, surat rujukan latihan, atau formulir persetujuan latihan dari paket
dosen.

**Menambah lampiran** (Petugas Pelayanan atau Petugas Rekam Medis, selama RME **belum final**):

1. Isi **Judul lampiran**, contoh *Hasil darah lengkap (tiruan)*.
2. Klik **Choose file / Pilih file**, pilih berkas **PDF, JPG, atau PNG** (maks. **2 MB**). Tunggu sampai
   tulisan *Mengunggah…* hilang.
3. Klik **Lampirkan**. Lampiran tampil di daftar dengan nama berkas, ukuran, pengunggah, dan waktunya.

**Membuka lampiran:** klik judulnya; berkas terbuka di tab baru. Setiap pembukaan **tercatat di log
akses RME**. Peran tanpa hak (contoh Petugas Loket) ditolak dan percobaannya tercatat *Ditolak*.

**Menghapus lampiran** yang salah unggah: klik ikon 🗑 di kanan lampiran (hanya selama RME belum final).

> ⚠️ **Unggah hanya dokumen fiktif.** Jangan pernah mengunggah dokumen pasien nyata, foto KTP, atau
> berkas dari fasilitas kesehatan sungguhan.

> ℹ️ Setelah RME **final**, lampiran tidak bisa ditambah atau dihapus (koreksi lewat adendum). Bila
> dosen me-reset ruang simulasi, lampiran ikut tersimpan di arsip.

## 10.12 Indeks kasus (diagnosis, tindakan, dokter)

Buka **Indeks Kasus**. Halaman ini menyusun daftar kasus dari **kode RME** yang sudah diisi, dalam
periode tertentu. Hanya peran yang boleh melihat isi klinis (Petugas Pelayanan, Rekam Medis, Pengodean)
dan dosen yang bisa membukanya.

![Indeks diagnosis](img/124-indeks-diagnosis.jpg)

1. Atur saringan di atas: **Periode** (7/30/90 hari terakhir, bulan ini, atau pilih tanggal), **Unit**,
   dan **Penjamin**. Saringannya sama dengan laporan U-03, jadi angkanya bisa dicocokkan.
2. Pilih tab:

   | Tab | Isinya |
   |---|---|
   | **Indeks diagnosis** | Setiap kode diagnosis: jumlah **kasus**, jumlah **pasien** berbeda, dan jumlah pasien laki-laki / perempuan (**L / P**). Urut dari kasus terbanyak |
   | **Indeks tindakan** | Sama, untuk kode tindakan |
   | **Indeks dokter** | Setiap dokter: jumlah **kunjungan**, yang **selesai**, dan yang **RME-nya final** |

3. **Klik satu baris** untuk membuka daftar kasusnya: tanggal, no. kunjungan (klik untuk membuka RME),
   pasien & No. RM, umur, unit, dokter, pengode, dan status kode. Di indeks dokter, kolomnya berisi
   **diagnosis utama** tiap kunjungan.
4. Kotak cari menerima kode atau deskripsi (tab diagnosis/tindakan) atau nama dokter (tab dokter).

![Indeks dokter](img/125-indeks-dokter.jpg)

> 💡 Kode yang **ditolak** Petugas Rekam Medis tidak dihitung. Kode yang masih *Menunggu* tetap
> tampil dengan chip kuning, supaya terlihat mana yang belum diperiksa. Kunjungan yang **dibatalkan**
> juga tidak dihitung.

[← Bab 9](09-u01-pelayanan.md) · [Daftar isi](README.md) · [Bab 11 →](11-u05b-tagihan-kasir.md)
