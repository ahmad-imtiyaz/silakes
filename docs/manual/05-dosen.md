# Bab 5 · Dosen

[← Bab 4](04-kepala-lab.md) · [Daftar isi](README.md) · [Bab 6 →](06-mahasiswa.md)

Dosen menjalankan **sesi praktikum**: menyiapkan ruang simulasi, membuka presensi, membagi peran
simulasi, memantau kelompok, me-reset bila perlu, menutup sesi, lalu **menilai hasil kerja dengan
rubrik**. Menu: **Beranda**, **Sesi Praktikum**, dan **Penilaian**.

> ℹ️ Kelas, kelompok, skenario, dan rubrik saat ini **disiapkan lewat data awal** (seeder). Halaman
> untuk membuatnya sendiri (wizard skenario, kelola rubrik) menyusul di langkah berikutnya.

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
 Direncanakan ──[Siapkan sesi]──► Siap ──[Buka sesi]──► Berjalan ──[Tutup sesi]──► Ditutup ──(semua dinilai)──► Dinilai
  (jadwal ada)        (ruang simulasi dibuat)   (presensi dibuka,          (hasil kerja            (otomatis setelah
                                                 kelompok bekerja)          dikumpulkan)            nilai terakhir disimpan)
```

Halaman sesi menampilkan lima langkah ini di bagian atas: langkah yang sudah lewat bertanda ✓ hijau,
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

![Status pengumpulan di kartu kelompok](img/91-sesi-status-pengumpulan.jpg)

Di bawah nama kelompok ada **chip status hasil kerja**:

| Chip | Arti | Yang bisa kamu lakukan |
|---|---|---|
| 🟡 **Dikerjakan** | Kelompok masih bekerja | Pantau, reset |
| 🟣 **Dikumpulkan** + *Nilai sekarang →* | Kelompok sudah menekan **Kumpulkan hasil** | Klik untuk menilai ([5.9](#59-menilai-dengan-rubrik)) |
| 🟢 **Dinilai** + *Nilai 77,5* | Sudah dinilai | Klik untuk melihat/memperbarui nilai |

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
- Checklist langkah kelompok dikosongkan. Bila hasilnya sudah **Dikumpulkan**, statusnya kembali
  menjadi **Dikerjakan** agar kelompok bisa mengerjakan ulang.

> ⚠️ Hasil kerja yang sudah **Dinilai** tidak bisa di-reset (supaya nilai selalu cocok dengan datanya).

## 5.7 Menutup sesi

Saat waktu praktik habis, klik tombol merah **Tutup sesi** di kanan atas halaman sesi.

![Konfirmasi tutup sesi](img/92-tutup-sesi.jpg)

Jendela konfirmasi menjelaskan akibatnya:

- **Presensi berhenti** dan ruang simulasi semua kelompok menjadi **mode baca**.
- Kelompok yang **belum mengumpulkan** ikut dikumpulkan otomatis, **apa adanya** (refleksinya bisa
  kosong). Jumlahnya disebut di jendela itu, contoh *3 kelompok belum mengumpulkan*.
- Status sesi berubah menjadi **Ditutup**, lalu otomatis menjadi **Dinilai** setelah semua hasil kerja dinilai.

> ⚠️ Sesi yang sudah ditutup **tidak bisa dibuka lagi**. Kalau masih ada kelompok yang perlu
> memperbaiki, kembalikan hasilnya dulu ([5.9 langkah 6](#59-menilai-dengan-rubrik)) sebelum menutup sesi.

## 5.8 Menu Penilaian

Klik **Penilaian** di menu samping (atau tombol **Penilaian** di halaman sesi).

![Daftar penilaian](img/93-daftar-penilaian.jpg)

- Kartu angka: **Perlu dinilai**, **Sudah dinilai**, **Rata-rata nilai rubrik**.
- Tab: **Perlu dinilai** (sudah dikumpulkan, paling atas), **Sudah dinilai**, **Masih dikerjakan**, **Semua**.
- Kotak **Semua sesi** di kanan: saring per sesi. Setelah memilih satu sesi, muncul tombol **Rekap nilai**.
- Tombol di tiap baris: **Nilai** (belum dinilai), **Lihat** (sudah dinilai), atau **Pantau** (masih dikerjakan).

Hanya hasil kerja dari **sesi milikmu** yang tampil.

## 5.9 Menilai dengan rubrik

Klik **Nilai** di daftar penilaian. Lembar penilaian terbagi dua: **bukti kerja di kiri**, **rubrik di kanan**.

![Lembar penilaian](img/94-lembar-penilaian.jpg)

**Bukti kerja (kiri)**, supaya kamu tidak perlu memeriksa berkas satu per satu:

| Kartu | Isi |
|---|---|
| **Hasil kerja** | Jumlah tindakan kelompok sejak data awal dimuat: pasien baru, kunjungan baru, kunjungan selesai, rawat inap, RME final, adendum, tagihan, pembayaran, laporan final. Kotak yang terisi berwarna ungu. Di bawahnya: jam tindakan pertama & terakhir, durasi kerja, waktu dikumpulkan. Tombol **Buka ruang simulasi** membuka ruang kelompok (mode baca) di tab baru |
| **Langkah praktik** | Checklist yang dicentang kelompok, siapa yang mencentang, dan jamnya |
| **Kontribusi anggota** | Jumlah tindakan penting tiap anggota dari jejak aktivitas, beserta peran yang dipakai (chip ungu = peran yang benar-benar dipakai) |
| **Refleksi mahasiswa** | Refleksi yang ditulis kelompok saat mengumpulkan |
| **Jejak aktivitas terbaru** | 12 tindakan terakhir: jam, apa yang dilakukan, oleh siapa, sebagai peran apa |

> 💡 Data bawaan paket dan aktivitas sebelum reset **tidak dihitung**, jadi angka di kartu benar-benar hasil kerja kelompok.

**Langkah menilai (kanan):**

1. Untuk setiap kriteria, klik skor **1–4**. Deskriptor level yang dipilih muncul di bawahnya
   (arahkan kursor ke angka untuk melihat deskriptor sebelum memilih).
2. Kotak **Nilai akhir** langsung menghitung nilainya. Rumusnya:

   > **Nilai akhir = jumlah (skor ÷ skor maksimal × bobot)**
   >
   > Contoh rubrik bawaan (bobot 30/30/20/20) dengan skor 3, 2, 4, 4:
   > 3/4×30 + 2/4×30 + 4/4×20 + 4/4×20 = 22,5 + 15 + 20 + 20 = **77,5**

3. Tulis **Umpan balik untuk kelompok** (boleh kosong). Umpan balik tampil di halaman mahasiswa.
4. *(Mode kelompok, bila perlu)* Centang **Sesuaikan nilai per anggota**. Untuk anggota yang
   kontribusinya berbeda, isi **nilai** (0–100) dan **alasan** (wajib). Kosongkan nilai untuk memakai
   nilai kelompok. Contoh: *Darijan 65, alasan: Tidak hadir sampai akhir sesi*.
5. Klik **Simpan & kirim nilai**. Status menjadi **Dinilai** dan mahasiswa langsung bisa melihat nilainya.

   ![Nilai tersimpan](img/95-lembar-penilaian-tersimpan.jpg)

6. *(Opsional, sebelum menilai)* Bila hasil kerja belum layak dinilai, klik **Kembalikan**, tulis apa
   yang perlu diperbaiki, lalu klik **Kembalikan**. Status kembali **Dikerjakan**, ruang simulasi
   kelompok terbuka lagi, dan catatanmu tampil di halaman praktikum mereka. Tombol ini hanya ada
   selama sesi **Berjalan**.

Pindah ke kelompok lain dengan **‹ Sebelumnya** / **Berikutnya ›** di kanan atas (contoh *1/4* = kelompok pertama dari empat).

> 💡 **Nilai bisa diperbarui.** Ubah skor lalu klik **Perbarui nilai**. Setiap perubahan tercatat di
> jejak aktivitas (nilai lama → nilai baru), jadi tetap bisa ditelusuri.
>
> ⚠️ Pesan merah *"Pilih skor untuk semua kriteria. Belum dinilai: …"* berarti masih ada kriteria
> yang belum diberi skor. Pesan *"Tuliskan alasan penyesuaian nilai …"* berarti ada nilai penyesuaian
> tanpa alasan.

## 5.10 Rekap nilai & unduh

Buka dari **Penilaian** → pilih sesi → **Rekap nilai**, atau tautan **Rekap nilai sesi ini** di bawah rubrik.

![Rekap nilai](img/96-rekap-nilai.jpg)

- Kartu angka: **Sudah dinilai** (contoh *5 / 20*), **Rata-rata**, **Tertinggi**, **Terendah**.
- Tabel: satu baris per mahasiswa kelas (No, NIM, Nama, Kelompok, Hadir, skor **K1–K4**, nilai
  **Rubrik** kelompok, dan nilai **Akhir**). Tulisan oranye **disesuaikan** berarti nilai akhirnya
  memakai nilai penyesuaian. Mahasiswa yang belum dinilai menampilkan statusnya (contoh *Dikerjakan*).
- **Keterangan kriteria** di bawah tabel menjelaskan K1–K4 dan bobotnya.

| Tombol | Hasil |
|---|---|
| **Unduh** → **Excel (.xlsx)** | Berkas `nilai-adk-204-kelas-4b-20270215.xlsx`. Nilai tersimpan sebagai angka, lengkap dengan alasan penyesuaian. Siap diolah atau dipindahkan ke SIAKAD |
| **Unduh** → **CSV** | Isi yang sama, untuk aplikasi lain (pemisah titik koma) |
| **Cetak / PDF** | Membuka versi cetak di tab baru. Klik **Cetak / simpan PDF**, lalu pilih *Simpan sebagai PDF* |

![Versi cetak rekap nilai](img/97-rekap-nilai-cetak.jpg)

> ℹ️ Rekap nilai adalah data akademik, bukan data simulasi, jadi tidak memakai label kuning
> *DATA SIMULASI*. Format khusus SIAKAD masih menunggu ketentuan prodi.

## 5.11 Yang belum tersedia untuk dosen (menyusul)

Membuat kelas & kelompok, wizard skenario, paket data sendiri, **kelola rubrik sendiri**, pantau
langsung (dasbor kemajuan semua kelompok), analitik nilai per CPMK, dan pengajuan booking ruang.
Lihat [Bab 15](15-riwayat-pembaruan.md#rencana-berikutnya).

[← Bab 4](04-kepala-lab.md) · [Daftar isi](README.md) · [Bab 6 →](06-mahasiswa.md)
