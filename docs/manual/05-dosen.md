# Bab 5 · Dosen

[← Bab 4](04-kepala-lab.md) · [Daftar isi](README.md) · [Bab 6 →](06-mahasiswa.md)

Dosen **menyusun skenario** praktikum, menjadwalkannya untuk kelas, menjalankan **sesi praktikum**
(menyiapkan ruang simulasi, membuka presensi, membagi peran, memantau, me-reset bila perlu, menutup
sesi), lalu **menilai hasil kerja dengan rubrik**. Menu: **Beranda**, **Sesi Praktikum**,
**Skenario**, dan **Penilaian**.

Urutan kerjanya:

```
 Skenario (5.1–5.5)         ──►  Sesi praktikum (5.6–5.12)        ──►  Penilaian (5.13–5.15)
 susun · terbitkan ·             siapkan · buka · atur peran ·          nilai dengan rubrik ·
 jadwalkan untuk kelas           pantau · reset · tutup                 rekap & unduh
```

> ℹ️ Kelas dan kelompok saat ini masih **disiapkan lewat data awal** (seeder). Halaman untuk
> membuatnya sendiri menyusul di langkah berikutnya.

## 5.0 Beranda Dosen

![Beranda Dosen](img/12-beranda-dosen.jpg)

- Banner sambutan: berapa sesi yang sedang berjalan.
- Kartu angka: **Kelas diampu**, **Mahasiswa**, **Skenario terbit**, **Sesi berjalan**.
- **Sesi mendatang**: kartu sesi berikutnya. Klik kartunya untuk membuka. **Semua sesi** membuka daftar lengkap.
  Kalau belum ada sesi terjadwal, muncul tombol **Ke Skenario** untuk mulai menyusun dan menjadwalkan.

## 5.1 Menu Skenario

**Skenario** adalah "soal praktik": kasus yang dibaca mahasiswa, paket data pasien fiktif, langkah tugas,
peran simulasi, dan rubrik penilaiannya. Satu skenario bisa dijadwalkan berkali-kali untuk kelas
yang berbeda.

Klik **Skenario** di menu samping.

![Daftar skenario](img/101-skenario-daftar.jpg)

- Tab **Skenario saya**: skenario buatanmu, baik draf maupun terbit.
- Tab **Dari dosen lain**: skenario **terbit** milik dosen lain. Bisa dilihat dan disalin, tidak bisa diubah.
- Kotak **Cari judul atau mata kuliah** untuk menyaring.
- Tiap kartu memuat unit praktik, status, judul, mata kuliah, mode, durasi, jumlah langkah, dan jumlah
  sesi. Kartu draf punya bilah kemajuan: berapa bagian yang sudah lengkap.
- Tombol kartu: **Lanjutkan** (draf, kembali ke wizard) atau **Jadwalkan** (terbit, langsung ke
  langkah Jadwal). Menu **⋯** berisi **Pratinjau**, **Ubah**, **Buat salinan**, dan **Hapus**.

| Status | Arti |
|---|---|
| **Draf** | Masih disusun. Hanya kamu yang bisa melihatnya. Belum bisa dijadwalkan |
| **Terbit** | Lengkap dan siap dipakai. Bisa dijadwalkan, dan dosen lain bisa melihat serta menyalinnya |

## 5.2 Membuat skenario lewat wizard

Klik **Buat skenario**. Wizard memandumu lewat **6 langkah** yang tampil berjajar di atas:
**Identitas → Briefing → Data Kasus → Langkah Tugas → Rubrik → Jadwal & Kelompok**.

Di sisi kanan ada dua panel:

- **Kelengkapan**: daftar bagian yang wajib lengkap sebelum terbit. Bagian yang kurang bertanda
  kuning beserta alasannya, misalnya *Paket data simulasi belum dipilih*.
- **Penjelasan**: tips singkat untuk langkah yang sedang dibuka.

**Cara menyimpan**

- Di langkah 1, tombol **Simpan draf & lanjut** membuat draf. Sesudah draf ada, tombolnya menjadi
  **Simpan & lanjut**.
- Begitu ada perubahan, muncul chip kuning **Belum disimpan**. Kalau kamu pindah langkah lewat
  deretan langkah di atas atau tombol **Sebelumnya**, perubahan **disimpan otomatis** dulu.
- **Simpan draf** (kanan atas) menyimpan tanpa pindah langkah.
- Kalau ada isian yang salah, pesannya tampil merah di bawah kolomnya dan wizard tetap di langkah itu.

### a. Langkah 1 · Identitas

![Langkah Identitas](img/102-wizard-identitas.jpg)

| Kolom | Isi |
|---|---|
| **Judul skenario** | Nama singkat kasusnya, mis. *Registrasi pasien rawat jalan peserta JKN* |
| **Mata kuliah** | Pilih dari daftar. Unit praktik dan semua CPMK mata kuliah itu **langsung tercentang**; hapus centang yang tidak dipakai |
| **Unit praktik** | Boleh lebih dari satu (skenario lintas unit). Yang tampil hanya unit yang modul simulasinya sudah ada: U-01, U-02, U-03, U-05 |
| **CPMK** | Capaian yang dilatih. Minimal satu |
| **Mode** | **Kelompok** (satu ruang simulasi per kelompok) atau **Individu** (satu ruang per mahasiswa) |
| **Jenis** | **Praktikum** atau **Ujian** |
| **Durasi (menit)** | 30–480. Dipakai untuk mengisi jam selesai secara otomatis saat menjadwalkan |
| **Tujuan praktik** | Kalimat "Mahasiswa mampu …" |

> ℹ️ Mata kuliah tidak bisa diganti lagi kalau skenario sudah pernah dijadwalkan, karena sesinya
> terikat ke kelas mata kuliah itu. Buat salinan bila perlu versi untuk mata kuliah lain.

### b. Langkah 2 · Briefing

**Briefing** adalah cerita kasus yang dibaca mahasiswa di halaman praktikum, di bagian **Arahan dosen**.

![Langkah Briefing](img/103-wizard-briefing.jpg)

Tulis dengan format sederhana:

| Kamu ketik | Hasilnya |
|---|---|
| `**Kasus.**` | **Kasus.** (huruf tebal) |
| Baris diawali `- ` | Butir daftar |
| Baris diawali `1. ` | Daftar bernomor |
| Baris kosong | Paragraf baru |

Klik tab **Pratinjau** untuk melihat hasilnya seperti yang akan dilihat mahasiswa. Klik **Tulis** untuk kembali mengetik.

![Pratinjau briefing](img/104-wizard-briefing-pratinjau.jpg)

**Lampiran** (opsional): klik kotak bergaris putus **Unggah SOP, formulir, atau lembar kasus**.

- Maksimal 5 berkas, masing-masing paling besar 10 MB. Jenis: PDF, Word, Excel, PowerPoint, JPG, PNG.
- Berkas **langsung tersimpan** begitu selesai diunggah; tidak perlu menekan simpan.
- Ikon tempat sampah menghapus lampiran.
- Mahasiswa bisa mengunduh lampiran dari halaman praktikumnya ([Bab 6.3](06-mahasiswa.md#63-isi-halaman-sesi)).

> ⚠️ Jangan mengunggah dokumen berisi data pasien nyata. Pakai formulir kosong atau contoh fiktif.

### c. Langkah 3 · Data Kasus

![Langkah Data Kasus](img/105-wizard-data.jpg)

Pilih **satu paket data simulasi**: berisi fasilitas fiktif, pasien, tempat tidur, tarif, dan isi
klinis fiktif yang dimuat ke ruang simulasi saat sesi disiapkan.

- Kartu menunjukkan jumlah pasien, tempat tidur, unit layanan, dan jebakan.
- Klik **… jebakan untuk latihan (hanya terlihat dosen)** untuk membaca kesalahan yang sengaja
  disisipkan, mis. calon pasien ganda. Mahasiswa tidak melihat daftar ini.
- Jenis fasilitas (rumah sakit/Puskesmas) mengikuti paket data yang dipilih.

### d. Langkah 4 · Langkah Tugas

![Langkah Tugas](img/106-wizard-langkah.jpg)

1. Klik **Tambah langkah**, lalu tulis instruksinya (kotak memanjang sendiri mengikuti teks).
2. Pilih peran yang mengerjakan langkah itu, atau **Semua anggota**.
3. Atur urutan dengan panah **↑ ↓**. Ikon tempat sampah menghapus langkah. Maksimal 30 langkah.

Langkah-langkah ini menjadi **checklist** mahasiswa di halaman praktikum.

Di bawahnya, **Peran simulasi yang dibutuhkan**: centang peran yang akan dibagikan ke anggota saat
sesi disiapkan. Peran yang sudah dipakai di langkah **otomatis ikut tercentang** saat disimpan.

### e. Langkah 5 · Rubrik

![Langkah Rubrik](img/108-wizard-rubrik.jpg)

- **Mulai dari templat**: klik templat untuk menyalin kriterianya. Salinannya boleh kamu ubah; templat aslinya tetap.
- Tiap kriteria berisi **nama**, **bobot %**, dan **4 deskriptor skor** (1 Belum memenuhi, 2 Cukup,
  3 Baik, 4 Sangat baik). Semuanya wajib diisi.
- **Tambah kriteria** (maksimal 8). Ikon tempat sampah menghapus kriteria.
- Chip **Total bobot** di kanan berwarna hijau bila tepat **100%**, kuning bila belum. Selama belum 100%, rubrik tidak bisa disimpan:

![Total bobot belum 100%](img/107-wizard-rubrik-bobot-salah.jpg)

- Centang **Simpan juga sebagai templat** lalu isi **Nama templat** kalau rubrik ini ingin dipakai lagi di skenario lain.

> ℹ️ Nilai yang sudah diberikan tidak pernah berubah karena rubrik diedit. Kalau rubrik skenario
> sudah dipakai menilai, SILAKES otomatis membuat rubrik baru saat kamu mengubahnya.

## 5.3 Menerbitkan skenario

Klik **Terbitkan** di kanan atas.

Kalau masih ada yang kurang, muncul kotak **Skenario belum lengkap** berisi daftar kekurangannya.
Klik **Mengerti**, lalu buka langkah yang disebut.

![Skenario belum lengkap](img/114-wizard-belum-lengkap.jpg)

Kalau lima bagian wajib (**Identitas, Briefing, Data Kasus, Langkah Tugas, Rubrik**) sudah lengkap,
muncul konfirmasi. Klik **Ya, terbitkan**.

![Konfirmasi terbitkan](img/109-wizard-terbitkan.jpg)

Sesudah terbit:

- Status berubah menjadi **Terbit** dan wizard langsung membuka langkah **Jadwal & Kelompok**.
- Dosen lain bisa melihat dan menyalinnya dari tab **Dari dosen lain**.
- Isi skenario masih boleh diubah sampai sesi pertamanya disiapkan, asalkan bagian wajib tetap lengkap.
- **Kembalikan ke draf** (panel samping) hanya bisa selama belum ada sesi yang dijadwalkan.

## 5.4 Menjadwalkan sesi untuk kelas

Buka langkah **Jadwal & Kelompok** (atau tombol **Jadwalkan** di kartu skenario).

![Langkah Jadwal & Kelompok](img/110-wizard-jadwal.jpg)

1. Pilih **Kelas**. Yang muncul hanya kelas yang kamu ampu untuk mata kuliah skenario ini. Di
   bawahnya tampil jumlah mahasiswa dan kelompoknya.
2. Pilih **Ruang** (kapasitasnya tertulis), atau **Tanpa ruang (daring/lainnya)**.
3. Isi **Tanggal** dan **Jam mulai**. **Jam selesai** terisi otomatis sesuai durasi skenario; boleh diubah.
4. Klik **Jadwalkan sesi**. Sesi baru muncul di daftar **Sesi terjadwal** dengan status **Direncanakan**.

SILAKES menolak jadwal yang bermasalah dan menjelaskan sebabnya:

| Pesan | Yang perlu dilakukan |
|---|---|
| *Ruang … berkapasitas N orang, sedangkan kelas ini M mahasiswa* | Pilih ruang yang lebih besar (standar 2,5 m² per mahasiswa) |
| *Ruang … sudah dipakai … pada 08:00–10:30* / *sudah dipesan pada …* | Ruang bentrok dengan sesi lain atau booking yang disetujui. Ganti jam atau ruang |
| *Kelas … sudah punya sesi pada … di tanggal itu* | Kelas yang sama tidak bisa ikut dua sesi sekaligus |
| *Tanggal sesi tidak boleh sebelum hari ini* | Pilih tanggal hari ini atau sesudahnya |

Di daftar **Sesi terjadwal**:

- **Kelola** membuka halaman sesi untuk disiapkan pada hari praktik ([5.8](#58-menyiapkan-lalu-membuka-sesi)).
- **Batalkan** menghapus jadwal (ada konfirmasi). Hanya untuk sesi yang masih **Direncanakan**.

> ⚠️ Untuk mode kelompok, kelas perlu sudah punya kelompok. Kalau belum, muncul peringatan kuning:
> sesi tetap bisa dijadwalkan, tetapi baru bisa disiapkan setelah kelompok dibentuk.

## 5.5 Pratinjau, salin, hapus, dan skenario terkunci

**Pratinjau** menampilkan seluruh isi skenario dalam satu halaman baca: tujuan, CPMK, briefing dan
lampiran, langkah tugas, tabel rubrik, paket data, peran, dan daftar sesimu.

![Pratinjau skenario](img/111-skenario-pratinjau.jpg)

- **Buat salinan**: membuat draf baru berjudul *Salinan – …* berisi semua bagian (rubrik dan lampiran
  ikut disalin). Untuk skenario dosen lain, tombolnya **Salin ke skenario saya**.
- **Hapus** (menu **⋯** di kartu): hanya untuk skenario yang belum pernah dijadwalkan.
- Halaman sesi punya tombol **Skenario** untuk membuka pratinjau ini.

**Skenario terkunci.** Begitu salah satu sesinya **disiapkan** (atau sudah berjalan), langkah 1–5
dikunci. Tujuannya supaya hasil kerja dan nilai mahasiswa tetap sesuai dengan isi skenario saat itu.

![Skenario terkunci](img/112-skenario-terkunci.jpg)

Skenario terkunci tetap bisa dijadwalkan untuk kelas lain. Kalau perlu merevisi isinya, klik
**Buat salinan** di banner kuning, ubah salinannya, lalu terbitkan sebagai skenario baru.

## 5.6 Daftar sesi praktikum

Klik **Sesi Praktikum** di menu samping.

![Daftar sesi](img/13-daftar-sesi.jpg)

Hanya sesi untuk **kelas yang kamu ampu** yang tampil. Klik **Kelola** untuk membuka sesi.

> ⚠️ Membuka sesi milik dosen lain menampilkan halaman **403 Akses tidak diizinkan**. Itu normal.

## 5.7 Alur status sesi

```
 Direncanakan ──[Siapkan sesi]──► Siap ──[Buka sesi]──► Berjalan ──[Tutup sesi]──► Ditutup ──(semua dinilai)──► Dinilai
  (jadwal ada)        (ruang simulasi dibuat)   (presensi dibuka,          (hasil kerja            (otomatis setelah
                                                 kelompok bekerja)          dikumpulkan)            nilai terakhir disimpan)
```

Halaman sesi menampilkan lima langkah ini di bagian atas: langkah yang sudah lewat bertanda ✓ hijau,
langkah saat ini bertanda angka ungu.

## 5.8 Menyiapkan lalu membuka sesi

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

## 5.9 Mengatur peran simulasi mahasiswa

Setiap kartu kelompok menampilkan anggota beserta chip perannya. Untuk mengubah:

1. Klik ikon **pensil** (✎) di baris mahasiswa.

   ![Atur peran simulasi](img/16-atur-peran.jpg)

2. Centang peran yang diberikan. Peran dikelompokkan per unit:
   - **U-01**: Petugas Loket, Petugas Admisi/Bangsal, Petugas Penunjang
   - **U-02**: Petugas Rekam Medis, Petugas Pengodean, Petugas Pelayanan
   - **U-03**: Operator Data, Analis, Pimpinan
   - **U-05**: Kasir, Bagian Keuangan (pengubah tarif)
3. Klik **Simpan peran**.

> 💡 Satu mahasiswa boleh memegang **beberapa peran**. Di ruang simulasi ia berganti peran lewat
> **Bertugas sebagai**. Untuk latihan sendirian (mis. mencoba [Bab 13](13-latihan-lengkap.md)),
> berikan semua peran yang dibutuhkan ke satu mahasiswa.
>
> 💡 Peran yang dibutuhkan per tugas: lihat tabel di [Bab 8.4](08-ruang-simulasi.md#84-peran-simulasi-dan-menu-yang-muncul).
> Contoh: latihan kasir butuh **Kasir**; koreksi pembayaran butuh **Pimpinan**.

## 5.10 Memantau kelompok

![Status pengumpulan di kartu kelompok](img/91-sesi-status-pengumpulan.jpg)

Di bawah nama kelompok ada **chip status hasil kerja**:

| Chip | Arti | Yang bisa kamu lakukan |
|---|---|---|
| 🟡 **Dikerjakan** | Kelompok masih bekerja | Pantau, reset |
| 🟣 **Dikumpulkan** + *Nilai sekarang →* | Kelompok sudah menekan **Kumpulkan hasil** | Klik untuk menilai ([5.14](#514-menilai-dengan-rubrik)) |
| 🟢 **Dinilai** + *Nilai 77,5* | Sudah dinilai | Klik untuk melihat/memperbarui nilai |

Klik **Pantau** di kartu kelompok. Kamu masuk ke ruang simulasi kelompok itu sebagai
**Dosen pengampu (mode baca)**:

- Bisa melihat semua halaman, data, isi klinis RME, dan laporan.
- **Tidak bisa** mengubah apa pun (tombol aksi disembunyikan), agar hasil kerja mahasiswa tetap asli.

Kembali lewat **Kembali ke halaman praktikum** di kiri bawah, atau tombol Back browser.

## 5.11 Arsipkan lalu reset ruang simulasi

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

## 5.12 Menutup sesi

Saat waktu praktik habis, klik tombol merah **Tutup sesi** di kanan atas halaman sesi.

![Konfirmasi tutup sesi](img/92-tutup-sesi.jpg)

Jendela konfirmasi menjelaskan akibatnya:

- **Presensi berhenti** dan ruang simulasi semua kelompok menjadi **mode baca**.
- Kelompok yang **belum mengumpulkan** ikut dikumpulkan otomatis, **apa adanya** (refleksinya bisa
  kosong). Jumlahnya disebut di jendela itu, contoh *3 kelompok belum mengumpulkan*.
- Status sesi berubah menjadi **Ditutup**, lalu otomatis menjadi **Dinilai** setelah semua hasil kerja dinilai.

> ⚠️ Sesi yang sudah ditutup **tidak bisa dibuka lagi**. Kalau masih ada kelompok yang perlu
> memperbaiki, kembalikan hasilnya dulu ([5.14 langkah 6](#514-menilai-dengan-rubrik)) sebelum menutup sesi.

## 5.13 Menu Penilaian

Klik **Penilaian** di menu samping (atau tombol **Penilaian** di halaman sesi).

![Daftar penilaian](img/93-daftar-penilaian.jpg)

- Kartu angka: **Perlu dinilai**, **Sudah dinilai**, **Rata-rata nilai rubrik**.
- Tab: **Perlu dinilai** (sudah dikumpulkan, paling atas), **Sudah dinilai**, **Masih dikerjakan**, **Semua**.
- Kotak **Semua sesi** di kanan: saring per sesi. Setelah memilih satu sesi, muncul tombol **Rekap nilai**.
- Tombol di tiap baris: **Nilai** (belum dinilai), **Lihat** (sudah dinilai), atau **Pantau** (masih dikerjakan).

Hanya hasil kerja dari **sesi milikmu** yang tampil.

## 5.14 Menilai dengan rubrik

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

## 5.15 Rekap nilai & unduh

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

## 5.16 Yang belum tersedia untuk dosen (menyusul)

Membuat kelas & kelompok, paket data sendiri, halaman khusus **kelola templat rubrik** (sekarang
templat dibuat lewat langkah Rubrik di wizard), pantau langsung (dasbor kemajuan semua kelompok),
analitik nilai per CPMK, dan pengajuan booking ruang di luar jadwal sesi.
Lihat [Bab 15](15-riwayat-pembaruan.md#rencana-berikutnya).

[← Bab 4](04-kepala-lab.md) · [Daftar isi](README.md) · [Bab 6 →](06-mahasiswa.md)
