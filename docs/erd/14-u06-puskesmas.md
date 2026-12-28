# 14 — U-06 Manajemen Puskesmas & Program Kesehatan (Tahap 2)

> Langkah 18. Acuan: dokumen Bu Arum (bagian **U-06 Manajemen Puskesmas dan Program Kesehatan**: paragraf pembuka, tabel 7 fitur, peran, bukti praktik; baris **Mode demonstrasi** di U-03; tabel aliran **U-06 ke U-03**; uji penerimaan **U-06**; urutan pengembangan "… serta satu program Puskesmas"; sumber rujukan *Permenkes 19 Tahun 2024 tentang Penyelenggaraan Puskesmas*), `AGENT.md` §1 (pilar A: dua fasilitas fiktif), §4.2 (peran U-06), §5.5 (U-06), §8.2 (sidebar "Puskesmas Sukamaju"), §9 (paket "Puskesmas Sukamaju"), rancangan Tahap 1 `03-simulasi-data-induk.md` & `04-u01-pelayanan.md`, rancangan U-03 `06-u05b-tagihan-u03-laporan.md` (laporan draf/final).
> Status: **disetujui user 29 Des 2026** (empat keputusan, lihat *Keputusan*). Pembangunan **selesai**: 18-2 backend inti, 18-3 tampilan inti, 18-4 backend lanjutan, 18-5 tampilan lanjutan (lihat *Catatan pembangunan 18-2* s.d. *18-5*).

## Gambaran singkat

Sampai Langkah 17, semua latihan berlangsung di **rumah sakit fiktif** (RSU Sehat Bersama). Langkah ini membuka **ruang simulasi kedua: Puskesmas fiktif** ("Puskesmas Sukamaju"). Di sini mahasiswa tidak hanya melayani pasien yang datang, tetapi juga mengurus **penduduk satu wilayah**: berapa balita di tiap desa, Posyandu mana yang melayani mereka, kegiatan apa yang direncanakan, berapa yang benar-benar dilayani, dan apakah target program tercapai.

Inti pelajarannya (kalimat pembuka Bu Arum): simulasi SIMPUS menekankan **sasaran penduduk, wilayah kerja, jejaring, dan capaian program**. Mahasiswa mengikuti **satu program** sejak **perencanaan kegiatan sampai evaluasi per wilayah**.

**Analogi:** rumah sakit itu seperti **toko** yang menunggu pembeli datang. Puskesmas lebih mirip **pengantar koran berlangganan**: ia punya daftar pelanggan per kompleks (sasaran per desa), jadwal antar (rencana kegiatan), catatan siapa yang sudah menerima (pencatatan kegiatan), dan di akhir bulan menghitung "berapa persen pelanggan di tiap kompleks sudah terlayani" (cakupan). Kalau satu kompleks rendah, ia mencari sebabnya dan menetapkan perbaikan (evaluasi & tindak lanjut).

**Satu istilah penting, cakupan:** cakupan = jumlah **orang** sasaran yang dilayani ÷ jumlah **orang** sasaran × 100%. Yang dihitung **orang**, bukan kunjungan. Balita yang ditimbang dua kali dalam sebulan tetap dihitung satu orang. Karena itu setiap sasaran punya **pengenal sasaran** (nomor `SAS-…`).

## Pencocokan dengan teks dokumen Bu Arum

| Teks Bu Arum | Di SILAKES | Catatan |
|---|---|---|
| Pembuka: "Simulasi SIMPUS menekankan sasaran penduduk, wilayah kerja, jejaring, dan capaian program. Mahasiswa mengikuti satu program sejak perencanaan kegiatan sampai evaluasi per wilayah." | Ruang simulasi **Puskesmas Sukamaju** dengan grup menu **Puskesmas (U-06)** berisi 7 menu sesuai tabel. Paket memuat **satu program lengkap** (pemantauan pertumbuhan balita) dari rencana sampai evaluasi | ✅ Keputusan 1: paket terpisah |
| **Profil fasilitas dan wilayah**: "Catat identitas Puskesmas, wilayah kerja, desa atau kelurahan, Posyandu dan jejaring, jumlah penduduk, kelompok sasaran, serta sumber dan periode data." · Keluaran: "Profil wilayah dan tabel sasaran." | **Identitas Puskesmas** (nama, kode, alamat, kecamatan fiktif, kategori, kepala Puskesmas, luas wilayah); **wilayah kerja** = daftar desa/kelurahan (kode, nama, jumlah penduduk, jumlah KK); **jejaring** per desa (Posyandu, Puskesmas Pembantu, Poskesdes); **tabel sasaran** per desa × kelompok sasaran (balita, bayi, ibu hamil, lansia, …) dengan **sumber data** dan **periode (tahun)**. Diubah Pengelola Data. Cetak **profil wilayah & tabel sasaran** | — |
| **Pendaftaran dan pelayanan dasar**: "Catat kunjungan fiktif, jenis pelayanan, petugas, status, dan rujukan keluar. Hubungkan kunjungan pasien dengan catatan program bila relevan." · Keluaran: "Register kunjungan dan rujukan." | Kunjungan Puskesmas memakai alur **pendaftaran & antrean U-01** yang sudah ada (pasien, nomor RM `SIM-`, kunjungan `KJ-`, poli = jenis pelayanan, petugas pemeriksa, status, **rujukan keluar**). Disesuaikan untuk Puskesmas: petugas pemeriksa boleh **dokter, dokter gigi, bidan, atau perawat**; tanpa rawat inap. Halaman baru **Register kunjungan & rujukan** (saring periode, poli, petugas, status; tab rujukan keluar; cetak). Kunjungan pasien yang juga **sasaran program** (mis. balita) diberi tanda dan tombol **"Catat ke program"** → menjadi peserta kegiatan dalam gedung | ✅ Keputusan 2: pakai ulang U-01 |
| **Profil program dan indikator**: "Definisikan masalah prioritas, klaster atau program, sasaran, target, wilayah, indikator, pembilang, penyebut, sumber verifikasi, dan penanggung jawab." · Keluaran: "Profil program dan kamus indikator." | **Profil program**: kode, nama, **klaster** (daftar klaster di paket), **masalah prioritas**, **kelompok sasaran**, **wilayah** (semua desa atau desa tertentu), **penanggung jawab** (pegawai fiktif), jenis kegiatan program. **Indikator** per program (kamus indikator): kode, nama, definisi, **pembilang**, **penyebut** + sumber penyebut, **target** (%), periode (bulanan), **sumber verifikasi**, penanggung jawab, jenis kegiatan yang dihitung. Cetak **profil program & kamus indikator** | ✅ Keputusan 4: dipilih per indikator |
| **Perencanaan kegiatan**: "Susun Rencana Usulan Kegiatan (RUK) dan Rencana Pelaksanaan Kegiatan (RPK) latihan. Isi jadwal, lokasi, pelaksana, kebutuhan biaya, dan target." · Keluaran: "RUK, RPK, dan kalender kegiatan." | **RUK** (`RUK-`, per program per tahun): baris kegiatan dengan tujuan, **target**, **lokasi** (desa/jejaring), **jadwal** (bulan), **pelaksana**, **kebutuhan biaya**. **RPK** (`RPK-`): disusun dari RUK yang disetujui, tiap baris diberi **tanggal** pelaksanaan. Keduanya: draf → diajukan → disetujui/dikembalikan. **Kalender kegiatan** per bulan: baris RPK + status realisasi (terlaksana/belum). Cetak RUK, RPK, kalender | ✅ Keputusan 3: Kepala Puskesmas |
| **Pencatatan kegiatan dan sasaran**: "Catat kegiatan dalam dan luar gedung, peserta fiktif, hasil, rujukan, dan tindak lanjut. Gunakan pengenal sasaran untuk membedakan jumlah orang yang dilayani dari jumlah kunjungan." · Keluaran: "Register kegiatan dan sasaran." | **Kegiatan** (`KGT-`): program, jenis kegiatan, **dalam/luar gedung**, tanggal, desa, jejaring (mis. Posyandu Melati 1), pelaksana, baris RPK yang dilaksanakan, **hasil**, **tindak lanjut**. **Peserta**: dipilih dari **register sasaran** (pengenal `SAS-`) atau diketik bila belum terdaftar; per peserta: dilayani ya/tidak, catatan hasil, **dirujuk** + tujuan, tindak lanjut, tautan kunjungan (bila dari poli). **Register sasaran**: daftar orang per kelompok sasaran, desa, dan Posyandu. Register kegiatan menampilkan **kunjungan** dan **orang** berdampingan. Cetak register kegiatan & register sasaran | — |
| **Pelaporan dan profil Puskesmas**: "Rekap data per periode, program, dan wilayah. Validasi kelengkapan angka dan penyebut. Susun ringkasan profil wilayah, layanan, dan capaian program." · Keluaran: "Laporan bulanan dan profil ringkas." | **Laporan bulanan**: saring periode, program/indikator, desa → pembilang, penyebut, cakupan, target, selisih per desa + **gabungan**; ringkasan kegiatan (terencana vs terlaksana, kunjungan vs orang). **Pemeriksaan V-1–V-5** (lihat *Aturan*) sebelum laporan bisa difinalkan. Laporan disimpan **draf → final**. **Profil ringkas Puskesmas**: profil wilayah, layanan (kunjungan per poli, rujukan keluar), capaian program. Cetak + ekspor `.xlsx`/`.csv` | ✅ Keputusan 3: Pengelola Data |
| **Evaluasi dan tindak lanjut**: "Bandingkan target dengan realisasi per wilayah. Catat kendala, hasil lokakarya mini, tindakan perbaikan, penanggung jawab, tenggat, dan status." · Keluaran: "Lembar evaluasi dan rencana tindak lanjut." | **Lembar evaluasi** (`EVL-`, per indikator per bulan): target vs realisasi per desa (dihitung, dibekukan saat final), **kendala** per desa, tanggal & **hasil lokakarya mini**. **Rencana tindak lanjut** (`RTL-`): masalah, **tindakan perbaikan**, **penanggung jawab**, **tenggat**, **status** (direncanakan/berjalan/selesai). Desa di bawah target wajib punya minimal satu RTL sebelum lembar difinalkan. Status RTL tetap bisa diperbarui sesudahnya. Cetak lembar evaluasi & RTL | — |
| **Peran**: "Petugas Puskesmas, penanggung jawab program, pengelola data, serta kepala Puskesmas simulasi." | Empat peran baru sesuai AGENT.md §4.2: **Petugas Puskesmas** `puskesmas_officer`, **Penanggung Jawab Program** `program_pic`, **Pengelola Data** `data_manager`, **Kepala Puskesmas** `puskesmas_head`. Lihat *Peran dan hak akses* | — |
| **Bukti praktik**: "Pada periode yang sama, Desa A menimbang 45 dari 50 balita sasaran dan Desa B menimbang 33 dari 50 balita sasaran. Hitung cakupan per desa dan gabungan, bandingkan dengan target latihan 85%, lalu tetapkan tindak lanjut untuk Desa B." | Paket: **Desa A** dan **Desa B** masing-masing **50 balita sasaran terdaftar**; kegiatan penimbangan **bulan lalu** sudah tercatat: **45** balita Desa A dan **33** balita Desa B. Indikator D/S target **85%**. Hasil: Desa A **90,0%**, Desa B **66,0%**, gabungan **78/100 = 78,0%**. Mahasiswa menyusun laporan bulanan, lembar evaluasi, dan **RTL untuk Desa B** | Dijadikan test & kunci jawaban dosen. Nama desa sengaja sama dengan teks |
| **U-06 ke U-03**: "Rekap kegiatan dan cakupan program masuk ke analisis dengan penanda fasilitas Puskesmas." · Pengenal: "Kode fasilitas, program, wilayah, periode." | Di ruang Puskesmas, menu U-03 **Rekap & Indikator** mendapat indikator **Cakupan program (U-06)** (saring program, wilayah, periode). **Dasbor** U-03 menampilkan contoh indikator program. Laporan U-03 jenis **Cakupan program** disimpan dengan kode fasilitas, program, wilayah, dan periode; angka sama dengan laporan bulanan U-06 | Teks U-03 Dasbor juga menyebut "contoh indikator mutu atau program" |
| **U-03 Mode demonstrasi**: "Sediakan pilihan fasilitas rumah sakit dan Puskesmas, akun sesuai peran, serta paket kasus …" | Paket **Puskesmas Sukamaju** bisa dipilih dosen di wizard skenario, berdampingan dengan paket RS. Menu U-03 bekerja dengan data Puskesmas | Menutup baris yang di manual masih 🟡 "Puskesmas ikut U-06" |
| **Uji penerimaan U-06**: "Satu kegiatan dapat ditelusuri dari rencana hingga laporan. Cakupan dapat dihitung kembali menurut sasaran, wilayah, dan periode." | (1) Panel **Telusuri** di detail kegiatan: RUK → RPK (tanggal) → kegiatan → laporan bulanan final; (2) cakupan dihitung ulang dari data peserta per sasaran, desa, dan bulan (bukan angka yang diketik). Keduanya jadi feature test | — |
| **Komponen bersama**: "Setiap transaksi ditautkan pada fasilitas dan sesi praktik …"; Data induk "fasilitas, unit, poli, … pegawai …" | Ruang Puskesmas punya fasilitas bertipe `puskesmas` sendiri; semua transaksi menyimpan `sim_facility_id`. Data Induk menampilkan poli, pegawai, penjamin, dan tarif Puskesmas | — |
| **Urutan pengembangan**: "Tambahkan … serta satu program Puskesmas." | Paket berisi satu program lengkap; mahasiswa boleh menambah program lain lewat formulir | — |
| **Sumber rujukan**: Permenkes 19/2024 tentang Penyelenggaraan Puskesmas | Istilah RUK, RPK, lokakarya mini, jejaring, dan klaster dipakai sebagai **istilah latihan**. Daftar klaster disimpan sebagai **data paket** (bukan di kode), karena teks lampiran Permenkes belum diperiksa langsung saat rancangan ini disusun | Pola yang sama dengan angka ABK di U-05A |

## Ruang simulasi Puskesmas (✅ Keputusan 1)

Saat ini seluruh kode menganggap **satu ruang simulasi = satu fasilitas** (dari paket data yang dipilih dosen di skenario). Disepakati:

- Paket baru **"Puskesmas Sukamaju – Program Gizi Balita"** dengan fasilitas bertipe `puskesmas`. Dosen memilihnya di wizard skenario seperti memilih paket RS. Satu ruang tetap satu fasilitas, sehingga modul yang sudah jadi tidak perlu diubah besar.
- **Menu menyesuaikan jenis fasilitas ruang:**
  - ruang RS: seperti sekarang; grup Puskesmas tidak tampil;
  - ruang Puskesmas: grup **Puskesmas (U-06)** (7 menu), **Sistem Informasi (U-03)**, **Rekam Medis (U-02)** bila perannya diberikan, dan **Bersama**. Menu khusus RS (Rawat Inap, Logistik U-05C, SDM U-05A, Keuangan lanjutan U-05B, indikator tempat tidur) **disembunyikan**, karena paket Puskesmas tidak memuat datanya.
- **Logo dan gambar fasilitas** dipilih menurut jenis fasilitas: slot baru `logo-puskesmas-simulasi` dan `fasilitas-puskesmas` (SVG orisinal, aksen teal sesuai §8.1 "fasilitas Puskesmas"), bisa diganti lewat /admin/tampilan.

## Peran dan hak akses

| Peran simulasi | Yang boleh dilakukan di U-06 |
|---|---|
| **Petugas Puskesmas** `puskesmas_officer` | Pendaftaran pasien & kunjungan, antrean & pelayanan poli, **rujukan keluar** (izin U-01 yang sudah ada); **mencatat kegiatan & peserta** (dalam/luar gedung); **"Catat ke program"** dari kunjungan; **menambah sasaran** baru (pendataan); melihat profil, program, rencana |
| **Penanggung Jawab Program** `program_pic` | **Menyusun profil program & indikator**; **menyusun RUK/RPK** dan mengajukannya; mencatat kegiatan; **menyusun lembar evaluasi & RTL**, memperbarui status RTL; melihat laporan |
| **Pengelola Data** `data_manager` | **Mengubah profil fasilitas, wilayah, jejaring, tabel sasaran**; **merapikan register sasaran** (menonaktifkan sasaran ganda dengan alasan); menjalankan **pemeriksaan V-1–V-5**; **menyusun laporan bulanan** dan profil ringkas; membuka menu U-03 (rekap, dasbor, laporan) |
| **Kepala Puskesmas** `puskesmas_head` | **Menyetujui/mengembalikan RUK & RPK** (✅ Keputusan 3); melihat semua menu U-06, dasbor U-03, laporan, dan evaluasi (akses pimpinan) |
| Dosen pengampu | Membaca semua halaman |

**Pemisahan tugas** (pola modul lain): yang menyusun rencana tidak menyetujuinya sendiri.

Peran RS (Petugas Loket, Kasir, dan lain-lain) tetap bisa diberikan dosen di ruang Puskesmas, tetapi menu yang tidak relevan tetap tersembunyi.

## Aturan perhitungan

### Cakupan

- **Pembilang** (per desa, per indikator, per bulan) = jumlah **orang berbeda** (pengenal `SAS-`) yang:
  - aktif di register sasaran dan termasuk kelompok sasaran indikator;
  - berdomisili di desa itu (**desa dihitung dari domisili sasaran, bukan lokasi kegiatan**; balita Desa A yang ditimbang di Poli KIA tetap masuk Desa A);
  - tercatat **dilayani** minimal sekali pada kegiatan berjenis yang dihitung indikator (mis. "Penimbangan"), bertanggal di bulan itu.
- **Penyebut** (✅ Keputusan 4: dipilih per indikator):
  - **sasaran terdaftar** = jumlah orang aktif di register sasaran untuk kelompok & desa itu (yang terdaftar paling lambat akhir bulan); atau
  - **angka sasaran di profil wilayah** = angka tabel sasaran desa itu untuk tahun periode.

  Indikator D/S di paket memakai **sasaran terdaftar**.
- **Cakupan** = pembilang ÷ penyebut × 100, ditampilkan satu desimal.
- **Gabungan** = Σ pembilang ÷ Σ penyebut (bukan rata-rata persen tiap desa).
- **Status**: cakupan ≥ target → **tercapai**; di bawahnya → **belum tercapai**. Selisih = cakupan − target (poin persen).
- **Kunjungan vs orang**: register kegiatan menampilkan **kunjungan** (jumlah kehadiran yang dilayani) dan **orang** (jumlah pengenal sasaran berbeda).

**Contoh bukti praktik** (dijadikan test):

| Desa | Pembilang | Penyebut | Cakupan | Target | Status |
|---|---|---|---|---|---|
| Desa A | 45 | 50 | 90,0% | 85% | tercapai (+5,0) |
| Desa B | 33 | 50 | 66,0% | 85% | belum (−19,0) |
| **Gabungan** | **78** | **100** | **78,0%** | 85% | belum (−7,0) |

### Pemeriksaan sebelum laporan final (V-1 sampai V-5)

"Validasi kelengkapan angka dan penyebut" dijabarkan menjadi:

| Kode | Pemeriksaan | Akibat |
|---|---|---|
| **V-1** | Penyebut kosong atau nol untuk suatu desa | Laporan **tidak bisa** difinalkan |
| **V-2** | Pembilang lebih besar dari penyebut | **Tidak bisa** difinalkan |
| **V-3** | Kemungkinan **sasaran ganda**: nama (tanpa beda huruf besar/kecil) + tanggal lahir + desa sama | Peringatan; final boleh bila diberi catatan |
| **V-4** | Peserta kegiatan **tanpa pengenal sasaran** (tidak ikut dihitung) | Peringatan; final boleh bila diberi catatan |
| **V-5** | **Jejaring belum melapor**: baris RPK bulan itu yang tanggalnya sudah lewat tetapi belum ada kegiatannya | Peringatan; final boleh bila diberi catatan |

Laporan final dibekukan (angka, saringan, catatan, waktu, penyusun). Koreksi data sesudahnya = laporan baru, laporan lama tetap tersimpan (pola laporan U-03).

### Rencana kegiatan

- **RUK** (per program, per tahun): baris = jenis kegiatan, nama, tujuan, target (angka + satuan), lokasi (desa, jejaring), bulan pelaksanaan, pelaksana, kebutuhan biaya (Rp, fiktif).
- **RPK** (per program, per tahun): tombol **"Susun dari RUK disetujui"** menyalin baris RUK, lalu tiap baris diberi **tanggal**. Baris tambahan di luar RUK boleh, dengan keterangan, dan ditandai "tidak ada di RUK".
- Status: **draf → diajukan → disetujui / dikembalikan** (alasan wajib bila dikembalikan). Rencana yang sudah disetujui tidak diubah.
- **Kalender kegiatan**: per bulan, setiap baris RPK dengan status **terlaksana** (ada kegiatan yang menunjuk baris itu), **belum** (tanggal belum lewat), atau **terlewat** (tanggal lewat tanpa kegiatan; sama dengan V-5).

### Kegiatan dan penelusuran

- Kegiatan boleh menunjuk satu baris RPK; kegiatan tanpa baris RPK ditandai **"di luar rencana"**.
- **"Catat ke program"** dari kunjungan poli: menambahkan pasien (yang terhubung ke sasaran) sebagai peserta kegiatan **dalam gedung** hari itu untuk program & jenis kegiatan yang dipilih. Kegiatan dibuat otomatis bila belum ada.
- **Telusuri** (detail kegiatan): program → baris RUK → baris RPK (tanggal) → kegiatan `KGT-` → laporan bulanan final yang memuat bulan & program itu.

### Evaluasi dan RTL

- Lembar evaluasi dibuat per **indikator + bulan**. Angka per desa dihitung langsung (aturan cakupan di atas) dan **dibekukan saat final**.
- Desa yang **belum tercapai** wajib punya **kendala** dan minimal **satu RTL** untuk desa itu sebelum lembar difinalkan.
- RTL: masalah, tindakan perbaikan, penanggung jawab (pegawai fiktif), tenggat, status **direncanakan → berjalan → selesai**. Status **selesai** wajib diberi catatan hasil. Status tetap bisa diperbarui setelah lembar final (dicatat di jejak aktivitas).

## Tabel baru dan kolom tambahan

> Semua tabel punya `sim_workspace_id` (tidak digambar), ikut diarsipkan dan di-reset. Status/jenis disimpan sebagai string + enum PHP. Nomor dibuat `SimNumberGenerator` per workspace.

```mermaid
erDiagram
    sim_facilities ||--o{ sim_regions : "wilayah kerja"
    sim_regions ||--o{ sim_network_units : "jejaring"
    sim_regions ||--o{ sim_target_estimates : "tabel sasaran"
    sim_regions ||--o{ sim_program_targets : "domisili"
    sim_network_units ||--o{ sim_program_targets : "Posyandu"
    sim_patients ||--o| sim_program_targets : "bila juga pasien"
    sim_programs ||--|{ sim_program_indicators : "kamus indikator"
    sim_programs ||--o{ sim_activity_plans : "RUK / RPK"
    sim_activity_plans ||--|{ sim_activity_plan_lines : ""
    sim_activity_plan_lines ||--o{ sim_activity_plan_lines : "RPK dari RUK"
    sim_programs ||--o{ sim_program_activities : ""
    sim_activity_plan_lines ||--o{ sim_program_activities : "dilaksanakan"
    sim_program_activities ||--o{ sim_activity_participants : ""
    sim_program_targets ||--o{ sim_activity_participants : "pengenal sasaran"
    sim_visits ||--o{ sim_activity_participants : "dari poli"
    sim_program_indicators ||--o{ sim_program_evaluations : ""
    sim_program_evaluations ||--|{ sim_program_evaluation_lines : "per desa"
    sim_program_evaluations ||--o{ sim_follow_up_actions : "RTL"

    sim_regions {
        bigint sim_facility_id FK
        string code UK "DS-A"
        string name "Desa A"
        enum type "village | urban_village"
        int population "jumlah penduduk"
        int households "jumlah KK"
        string data_source
        int data_year "periode data"
    }
    sim_network_units {
        bigint sim_region_id FK
        enum type "posyandu | pustu | poskesdes | other"
        string code UK "PSY-01"
        string name "Posyandu Melati 1"
        string address
        int cadre_count "jumlah kader (Posyandu)"
        boolean is_active
    }
    sim_target_estimates {
        bigint sim_region_id FK
        string target_group "balita | bayi | ibu_hamil | lansia ..."
        int year
        int estimated_count
        string data_source
    }
    sim_program_targets {
        string target_number UK "SAS-0001 (pengenal sasaran)"
        string target_group
        string name "fiktif"
        enum sex
        date birth_date
        string guardian_name "orang tua/wali (fiktif)"
        bigint sim_region_id FK
        bigint sim_network_unit_id FK "nullable"
        bigint sim_patient_id FK "nullable"
        date registered_on
        boolean is_active
        bigint duplicate_of_id FK "nullable"
        text inactive_reason
    }
    sim_programs {
        string code UK "PRG-01"
        string name
        string cluster "klaster (daftar di paket)"
        text priority_problem "masalah prioritas"
        string target_group
        json region_ids "kosong = semua desa"
        json activity_kinds "jenis kegiatan program"
        bigint pic_employee_id FK "penanggung jawab"
        boolean is_active
    }
    sim_program_indicators {
        bigint sim_program_id FK
        string code UK "IND-01"
        string name "Cakupan balita ditimbang (D/S)"
        text definition
        text numerator_definition "pembilang"
        text denominator_definition "penyebut"
        enum denominator_source "registered | estimate"
        string target_group
        json counted_kinds "jenis kegiatan yang dihitung"
        decimal target_percent "85"
        string frequency "monthly"
        string verification_source "sumber verifikasi"
        bigint pic_employee_id FK
    }
    sim_activity_plans {
        string plan_number UK "RUK-0001 / RPK-0001"
        enum type "ruk | rpk"
        bigint sim_program_id FK
        int year
        bigint source_plan_id FK "RPK: RUK asal"
        enum status "draft | submitted | approved | returned"
        bigint prepared_by FK
        bigint decided_by FK
        string decider_sim_role
        datetime decided_at
        text decision_note
    }
    sim_activity_plan_lines {
        bigint sim_activity_plan_id FK
        bigint ruk_line_id FK "nullable, baris RPK"
        string activity_kind
        string name
        text objective "tujuan"
        decimal target_value
        string target_unit "balita, kali"
        bigint sim_region_id FK "nullable"
        bigint sim_network_unit_id FK "nullable"
        string location
        json planned_months "RUK: bulan 1–12"
        date planned_on "RPK"
        bigint executor_employee_id FK "pelaksana"
        decimal cost_estimate "kebutuhan biaya"
        text notes
    }
    sim_program_activities {
        string activity_number UK "KGT-0001"
        bigint sim_program_id FK
        bigint sim_activity_plan_line_id FK "nullable"
        string activity_kind
        enum setting "inside | outside (dalam/luar gedung)"
        date held_on
        bigint sim_region_id FK "nullable"
        bigint sim_network_unit_id FK "nullable"
        bigint sim_service_unit_id FK "nullable, poli"
        bigint executor_employee_id FK
        text result_summary "hasil"
        text follow_up "tindak lanjut"
        bigint recorded_by FK
        string recorder_sim_role
    }
    sim_activity_participants {
        bigint sim_program_activity_id FK
        bigint sim_program_target_id FK "nullable"
        string participant_name "bila belum terdaftar"
        boolean served "dilayani"
        text result_note
        boolean referred
        string referral_destination
        text follow_up
        bigint sim_visit_id FK "nullable"
    }
    sim_program_evaluations {
        string evaluation_number UK "EVL-0001"
        bigint sim_program_indicator_id FK
        date period_start "bulan"
        date meeting_on "lokakarya mini"
        text meeting_notes "hasil lokakarya mini"
        enum status "draft | final"
        bigint prepared_by FK
        datetime finalized_at
    }
    sim_program_evaluation_lines {
        bigint sim_program_evaluation_id FK
        bigint sim_region_id FK
        decimal target_percent
        int numerator "dibekukan saat final"
        int denominator "dibekukan saat final"
        decimal coverage "dibekukan saat final"
        text constraints "kendala"
    }
    sim_follow_up_actions {
        string action_number UK "RTL-0001"
        bigint sim_program_evaluation_id FK
        bigint sim_region_id FK "nullable"
        text problem
        text action "tindakan perbaikan"
        bigint pic_employee_id FK "penanggung jawab"
        date due_on "tenggat"
        enum status "planned | in_progress | done"
        text status_note
        date done_on
    }
```

**Kolom tambahan pada tabel yang sudah ada:**

- `sim_facilities.profile` (JSON, nullable): kecamatan/kabupaten fiktif, kategori, kepala Puskesmas (pegawai), telepon fiktif, luas wilayah, sumber & periode data.
- `sim_reports`: tidak ada kolom baru. Jenis laporan baru **Cakupan program** (`program_coverage`); saringan program, indikator, desa, periode, dan catatan pemeriksaan disimpan di `filters`.

**Pengaturan dari paket** (dibaca seperti `HrSettings`): daftar **kelompok sasaran** (kode, nama, keterangan umur), daftar **klaster**, profesi yang boleh menjadi **petugas pemeriksa** di Puskesmas.

## Paket data (Puskesmas Sukamaju)

- **Fasilitas**: Puskesmas Sukamaju (`PKM-SKM`), Puskesmas non-rawat inap fiktif di Kecamatan Sukamaju, Kabupaten Fiktif.
- **Poli** (jenis pelayanan): Poli Umum, Poli KIA-KB, Poli Gigi, Laboratorium, Farmasi, Unit Rekam Medis.
- **Pegawai** (±12, fiktif): kepala Puskesmas (dokter), dokter umum, dokter gigi, **bidan koordinator** (penanggung jawab program), bidan Desa A, bidan Desa B, perawat, nutrisionis, analis laboratorium, tenaga kefarmasian, petugas pendaftaran, pengelola data.
- **Jadwal petugas** per poli (Poli KIA-KB dilayani bidan), penjamin Umum & JKN (tiruan), jenis layanan & tarif retribusi fiktif.
- **Pasien** ±15 (`SIM-`), sebagian balita yang juga terdaftar sebagai sasaran; riwayat kunjungan bulan lalu (termasuk rujukan keluar).
- **Wilayah**: **Desa A** dan **Desa B** (penduduk, KK); jejaring: Posyandu Melati 1 & 2 + Poskesdes (Desa A), Posyandu Anggrek 1 & 2 + Puskesmas Pembantu (Desa B).
- **Tabel sasaran** tahun berjalan per desa: balita 50, bayi, ibu hamil, lansia (angka fiktif, sumber "Pendataan kader (fiktif)").
- **Register sasaran**: **50 balita per desa** (25 per Posyandu), pengenal `SAS-`.
- **Program**: `PRG-01` *Pemantauan Pertumbuhan Balita* (klaster Ibu & Anak), masalah prioritas fiktif, penanggung jawab bidan koordinator. Jenis kegiatan: penimbangan (dihitung), penyuluhan gizi (tidak dihitung). Indikator `IND-01` *Cakupan balita ditimbang (D/S)*, penyebut sasaran terdaftar, target **85%**, bulanan.
- **Rencana**: `RUK-0001` dan `RPK-0001` tahun berjalan sudah disetujui. RPK berisi jadwal penimbangan bulanan tiap Posyandu.
- **Kegiatan bulan lalu**: 4 sesi Posyandu: Desa A **45** balita dilayani, Desa B **33** balita dilayani.
- **Kegiatan bulan ini**: baris RPK yang tanggalnya belum lewat (bahan mahasiswa mencatat kegiatan dan menelusurinya sampai laporan).
- **Jebakan** (`traps`):
  1. `duplicate_target`: satu balita Desa B **terdaftar dua kali** (nama, tanggal lahir, dan orang tua sama), sehingga penyebut Desa B **51** dan cakupan tampak 33/51 = 64,7%. Diharapkan: V-3 menandainya, Pengelola Data menonaktifkan duplikat dengan alasan, dan cakupan menjadi **33/50 = 66,0%**.
  2. `double_visit`: satu balita Desa A ditimbang di Posyandu **dan** lagi di Poli KIA bulan lalu (dari kunjungan yang dicatat ke program). Register menunjukkan **46 kunjungan, 45 orang**. Diharapkan: cakupan tetap memakai **45** orang, dan mahasiswa bisa menjelaskan selisihnya.
- **Hasil yang diharapkan** (`expected_results['U-06']`), disandingkan di kunci jawaban dosen:
  - cakupan bulan lalu Desa A 90,0%, Desa B 66,0%, gabungan 78,0%;
  - laporan bulanan bulan lalu final;
  - lembar evaluasi final dengan **RTL untuk Desa B**;
  - dua jebakan selesai;
  - satu kegiatan bulan ini tercatat pada baris RPK dan bisa ditelusuri.

## Tambahan di luar teks (disebut terang-terangan)

| Tambahan | Alasan |
|---|---|
| **Menu menyesuaikan jenis fasilitas** (menu khusus RS disembunyikan di ruang Puskesmas) | Ruang Puskesmas tidak memuat data RS; menu kosong membingungkan |
| **Logo & gambar fasilitas Puskesmas** sendiri | Sidebar dan cetak saat ini selalu memakai logo RS |
| Petugas pemeriksa di pendaftaran Puskesmas boleh **bidan, perawat, dokter gigi** | Teks menyebut "petugas"; Poli KIA dilayani bidan |
| Tombol **"Catat ke program"** dari kunjungan poli | Wujud kalimat "hubungkan kunjungan pasien dengan catatan program bila relevan" |
| **Pemeriksaan V-1–V-5** dengan aturan blok/peringatan | Wujud "validasi kelengkapan angka dan penyebut" yang bisa diuji |
| **Desa dihitung dari domisili sasaran** | Agar cakupan per wilayah tidak berubah karena tempat layanan |
| Tombol **"Susun dari RUK disetujui"** dan tanda "tidak ada di RUK" | Menyambungkan RUK → RPK sehingga kegiatan bisa ditelusuri dari rencana |
| Panel **Telusuri** di detail kegiatan | Wujud uji penerimaan "satu kegiatan dapat ditelusuri dari rencana hingga laporan" |
| **Wajib RTL** untuk desa di bawah target sebelum evaluasi final | Wujud kalimat bukti praktik "tetapkan tindak lanjut untuk Desa B" |
| **Dua jebakan** (`duplicate_target`, `double_visit`) | Pola yang sama dengan unit lain; melatih "pengenal sasaran" dan "validasi penyebut" |
| Kartu **Hasil kerja**: "Kegiatan program dicatat (U-06)", "Rencana disetujui (U-06)", "Laporan bulanan final (U-06)", "Evaluasi final (U-06)" | Pola yang sama dengan unit lain |

## Halaman

Grup menu **Puskesmas (U-06)**, hanya di ruang Puskesmas, urutannya mengikuti tabel fitur Bu Arum:

| Menu | Isi | Bisa mengubah |
|---|---|---|
| **Profil Fasilitas & Wilayah** (`puskesmas/profil`) | Tab Identitas, Wilayah & jejaring, Tabel sasaran; cetak profil wilayah & tabel sasaran | Pengelola Data |
| **Pendaftaran & Pelayanan Dasar** (`puskesmas/pelayanan`) | Register kunjungan (saring periode, poli, petugas, status; tanda "sasaran program" + *Catat ke program*), tab Rujukan keluar; tombol menuju **Pendaftaran** dan **Antrean & Poli** (halaman U-01 yang disesuaikan); cetak register kunjungan & rujukan | Petugas Puskesmas |
| **Profil Program & Indikator** (`puskesmas/program`) | Daftar program; detail profil + kamus indikator; formulir; cetak profil program & kamus indikator | Penanggung Jawab Program |
| **Perencanaan Kegiatan** (`puskesmas/perencanaan`) | Tab RUK, RPK, Kalender; detail rencana dengan baris; ajukan, setujui/kembalikan; cetak RUK, RPK, kalender | PJ Program (susun), Kepala Puskesmas (setujui) |
| **Pencatatan Kegiatan & Sasaran** (`puskesmas/kegiatan`) | Tab Kegiatan (register: kunjungan vs orang) dan Sasaran (register per orang, pengenal `SAS-`); detail kegiatan dengan peserta (pilih dari sasaran Posyandu itu) + panel Telusuri; cetak register kegiatan & register sasaran | Petugas Puskesmas, PJ Program (kegiatan); Pengelola Data (rapikan sasaran) |
| **Pelaporan & Profil Puskesmas** (`puskesmas/laporan`) | Laporan bulanan (saringan + pemeriksaan V-1–V-5 → simpan draf → final), daftar laporan, tab Profil ringkas; cetak + ekspor | Pengelola Data |
| **Evaluasi & Tindak Lanjut** (`puskesmas/evaluasi`) | Daftar lembar evaluasi; detail: target vs realisasi per desa, kendala, lokakarya mini, RTL (tambah, perbarui status); cetak lembar evaluasi & RTL | PJ Program |

Di U-03 (ruang Puskesmas): **Rekap & Indikator** mendapat indikator **Cakupan program (U-06)**, **Dasbor** mendapat kartu cakupan program, **Laporan** bisa menyimpan jenis **Cakupan program**. Indikator tempat tidur disembunyikan.

Semua layar memakai layout simulasi (banner label). Semua cetak dan ekspor memuat `DATA SIMULASI – BUKAN DATA PASIEN NYATA`. Jejak aktivitas (log `sim`) dicatat untuk: ubah profil & wilayah, nonaktifkan sasaran, ubah program/indikator, ajukan/setujui/kembalikan rencana, catat kegiatan & peserta, finalisasi laporan, finalisasi evaluasi, dan perubahan status RTL.

## Yang sengaja **tidak** dibuat

- **Interpretasi status gizi** (grafik pertumbuhan/KMS, naik/tidak naik, status stunting): termasuk keputusan klinis (AGENT.md §2.3). Penimbangan hanya dicatat "dilayani" + catatan teks.
- Format laporan resmi (LB1, SP2TP, aplikasi pelaporan Kemenkes) dan integrasi aplikasi Puskesmas nyata.
- Klaim kapitasi JKN dan keuangan Puskesmas (BLUD/BOK); kebutuhan biaya di RUK/RPK hanya angka fiktif.
- Penilaian Kinerja Puskesmas lengkap, peta/GIS wilayah, dan lebih dari satu Puskesmas dalam satu ruang.
- Satu ruang berisi RS dan Puskesmas sekaligus (Keputusan 1: paket terpisah).

## Rencana sub-langkah

| Langkah | Isi |
|---|---|
| **18-2** backend inti | Ruang Puskesmas (menu per jenis fasilitas, logo, petugas pemeriksa), tabel wilayah, jejaring, tabel sasaran, register sasaran, program & indikator, penghitung cakupan, peran + izin, paket **Puskesmas Sukamaju**, test angka bukti praktik |
| **18-3** tampilan inti | Profil Fasilitas & Wilayah, Pendaftaran & Pelayanan Dasar (register + *Catat ke program*), Profil Program & Indikator, register sasaran; cetak |
| **18-4** backend lanjutan | RUK/RPK, kegiatan & peserta, pemeriksaan V-1–V-5, laporan bulanan + profil ringkas, evaluasi & RTL, penelusuran, aliran U-06 → U-03, kunci jawaban |
| **18-5** tampilan lanjutan | Perencanaan (RUK, RPK, kalender), Pencatatan Kegiatan, Pelaporan & Profil, Evaluasi & RTL, cakupan program di U-03, cetak & ekspor, kunci jawaban, Hasil kerja |

## Keputusan

Dijawab user 29 Des 2026 (semuanya memilih usulan):

1. ✅ **Ruang Puskesmas = paket terpisah** "Puskesmas Sukamaju". Satu ruang tetap satu fasilitas; dosen memilih paket Puskesmas di wizard skenario. Menu khusus RS disembunyikan di ruang Puskesmas.
2. ✅ **Pendaftaran & pelayanan dasar memakai ulang halaman U-01** (Pendaftaran, Antrean & Poli) yang disesuaikan untuk Puskesmas, ditambah register kunjungan & rujukan dan tombol *Catat ke program* di menu U-06.
3. ✅ **Kepala Puskesmas menyetujui RUK & RPK.** Laporan bulanan difinalkan Pengelola Data, lembar evaluasi difinalkan PJ Program; cetakannya memuat "Mengetahui, Kepala Puskesmas".
4. ✅ **Sumber penyebut dipilih per indikator** (sasaran terdaftar atau angka sasaran profil wilayah). Indikator D/S di paket memakai sasaran terdaftar.

## Catatan pembangunan 18-2 (backend inti)

- **Tabel** (migrasi `2026_12_29_000100_create_sim_puskesmas_tables`): kolom `sim_facilities.profile`; tabel `sim_regions`, `sim_network_units`, `sim_target_estimates`, `sim_program_targets`, `sim_programs`, `sim_program_indicators`, `sim_activity_plans`, `sim_activity_plan_lines`, `sim_program_activities`, `sim_activity_participants`. Tabel rencana, kegiatan, dan peserta **sudah dibuat di 18-2** karena paket data memuat kegiatan bulan lalu (bukti praktik 45/50 dan 33/50); tindakannya (susun/ajukan/setujui RUK-RPK, catat kegiatan) menyusul di 18-4 bersama tabel lembar evaluasi & RTL. Semua tabel ikut arsip & reset (`SimTables`).
- **Kolom tambahan dari rancangan**: `sim_program_targets.address` + `recorded_by`; `sim_activity_plans.notes`, `preparer_sim_role`, `submitted_at`; `sim_activity_plan_lines.position`. Baris RUK memakai **`planned_months`** (daftar bulan 1–12), bukan satu bulan, agar satu baris RUK bisa berlaku tiap bulan (mis. penimbangan bulanan); baris RPK tetap bertanggal (`planned_on`).
- **Peran & izin**: peran `puskesmas_officer`, `program_pic`, `data_manager`, `puskesmas_head` (unit U-06). Izin 18-2: `view_puskesmas` (keempat peran), `manage_puskesmas_profile` (Pengelola Data), `register_targets` (Petugas Puskesmas, Pengelola Data), `manage_programs` (PJ Program). Petugas Puskesmas juga memegang izin pendaftaran/pelayanan U-01; Pengelola Data membuka menu U-03 (lihat, susun laporan, data sumber); Kepala Puskesmas melihat laporan U-03. Izin rencana, kegiatan, laporan, dan evaluasi ditambahkan di 18-4.
- **Layanan** (`app/Simulation/Puskesmas`): `PuskesmasSettings` (kelompok sasaran + daftar klaster dari paket), `CoverageCalculator` + `CoverageRow`/`CoverageResult` (aturan cakupan di atas; status tercapai memakai cakupan yang ditampilkan, satu desimal), `TargetDuplicates` (V-3), `PuskesmasDataCopier`. Penomoran `SimNumberGenerator::puskesmasNumber()` (`SAS-`, `RUK-`, `RPK-`, `KGT-`).
- **Tafsiran cakupan**: hanya sasaran **aktif** yang dihitung (pembilang & penyebut). Sasaran yang dinonaktifkan (pindah, ganda) tidak dihitung di bulan mana pun; riwayat status per bulan tidak disimpan (penyederhanaan latihan).
- **Action** (`app/Actions/Simulation/Puskesmas`): `SaveFacilityProfile`, `SaveRegion`, `SaveNetworkUnit`, `SaveTargetEstimate` (simpan ulang desa × kelompok × tahun = memperbarui), `SaveProgramTarget`, `DeactivateProgramTarget`, `ReactivateProgramTarget`, `SaveProgram`, `SaveProgramIndicator`. Semua menolak dijalankan di ruang rumah sakit (`PuskesmasRules::facility()`), mencatat jejak aktivitas, dan memakai aturan teks/tanggal/angka yang sama dengan SDM (`HrRules`).
- **Tambahan kecil (disebut terang-terangan)**:
  - mendata sasaran baru yang nama + tanggal lahir + desanya sama dengan sasaran aktif **ditolak**, kecuali petugas menyatakan orangnya berbeda (pola cek calon duplikasi pasien U-01);
  - menonaktifkan sasaran sebagai **ganda** memindahkan riwayat pelayanannya ke sasaran asli (catatan ganda di kegiatan yang sama dibuang), supaya orang itu tidak hilang dari pembilang;
  - jenis kegiatan yang sudah dipakai indikator atau kegiatan tidak bisa dihapus dari program; periode hitung indikator latihan selalu bulanan.
- **Ruang Puskesmas**:
  - menu menyesuaikan jenis fasilitas (`SimNavigation::for(..., $facility)`): di ruang Puskesmas disembunyikan Rawat Inap, grup SDM (U-05A), grup Logistik (U-05C), dan menu keuangan lanjutan; **Tagihan & Kasir** dan **Rekap Kas** tetap tampil karena paket punya tarif retribusi fiktif. Grup Pelayanan (U-01) tetap tampil (Pendaftaran, Antrean & Poli, Penunjang); menu U-06 masuk di 18-3. Rute menu yang disembunyikan tidak diblokir; halamannya hanya kosong;
  - logo dan gambar gedung dipilih menurut jenis fasilitas (`SimFacility::logoSlot()`/`imageSlot()`; slot baru `logo-puskesmas-simulasi` dan `fasilitas-puskesmas`, SVG orisinal) di sidebar, beranda ruang, Data Induk, cetak, dan kartu pasien;
  - **petugas pemeriksa**: paket boleh menambah profesi selain dokter lewat `examiner_professions` (`App\Simulation\Examiners`); paket Puskesmas: Bidan dan Perawat. Ruang RS tetap hanya dokter.
- **Paket "Puskesmas Sukamaju – Program Gizi Balita"** (`PuskesmasSukamajuDataset`, didaftarkan `SimDatasetSeeder`, jenis fasilitas `puskesmas`):
  - 7 unit, 12 pegawai fiktif, jadwal petugas (Poli KIA-KB dilayani bidan; Poli Umum juga dibuka hari Minggu agar praktik bisa berjalan kapan saja), 2 penjamin, 7 jenis layanan + tarif retribusi fiktif, 15 pasien, 6 kunjungan riwayat (1 rujukan keluar);
  - Desa A & B, 6 jejaring, tabel sasaran (balita 50 & 50), 101 sasaran balita (`SAS-0001`–`SAS-0101`), program `PRG-01` + indikator `IND-01` (D/S, target 85%), `RUK-0001` & `RPK-0001` disetujui, 6 kegiatan bulan lalu.
  - Tanggal ditulis relatif terhadap saat data dimuat: kegiatan `{months_ago, day}`, jadwal RPK ke depan `{days_from_now}`, umur balita `birth_months_ago` (juga untuk pasien). Kunjungan riwayat kini boleh memakai `months_ago` + `day` dan `referral`. RPK paket hanya memuat jadwal bulan lalu dan beberapa hari ke depan. Tahun rencana = tahun saat data dimuat; bila dimuat bulan Januari, kegiatan "bulan lalu" (Desember) tetap berada di RPK tahun berjalan (penyederhanaan).
  - Jebakan: `duplicate_target` (`SAS-0101` = `SAS-0057`, penyebut Desa B 51 → 33/51 = 64,7%) dan `double_visit` (`SAS-0003`/`SIM-000011`, Desa A 46 kunjungan, 45 orang). `expected_results['U-06']` memuat angka bukti praktik. Kunci jawaban dosen untuk U-06 disusun di 18-4.
- **Test** `tests/Feature/Simulation/U06/PuskesmasCoreTest.php` (12 test): isi paket; cakupan bukti praktik sebelum/sesudah merapikan sasaran ganda; dihitung ulang per wilayah, periode, sasaran, dan sumber penyebut; tabel sasaran kosong (V-1); calon ganda; nonaktif & aktif kembali; profil/wilayah/jejaring/tabel sasaran; program & kamus indikator; pemisahan tugas; ditolak di ruang RS; bidan sebagai petugas pemeriksa; menu & logo ruang Puskesmas; data dimuat awal Januari.

## Catatan pembangunan 18-3 (tampilan inti)

- **Grup menu "Puskesmas (U-06)"** (hanya ruang Puskesmas, paling atas, urut tabel Bu Arum); 18-3 memasang 4 dari 7 menu, sisanya (Perencanaan Kegiatan, Pelaporan & Profil Puskesmas, Evaluasi & Tindak Lanjut) di 18-5:
  - **Profil Fasilitas & Wilayah** (`puskesmas/profil`): tab Identitas (identitas + jenis pelayanan + ringkasan wilayah kerja), Wilayah & jejaring (kartu per desa: penduduk, KK, Posyandu/Pustu/Poskesdes + kader), Tabel sasaran (pilih tahun; angka profil wilayah berdampingan dengan jumlah orang aktif di register sasaran, klik angka untuk mengubah); formulir identitas, desa, jejaring, angka sasaran untuk Pengelola Data; cetak **profil wilayah & tabel sasaran**.
  - **Pendaftaran & Pelayanan Dasar** (`puskesmas/pelayanan`): register kunjungan (saring periode — bawaan awal bulan lalu s.d. hari ini —, poli, petugas pemeriksa, status termasuk "dirujuk keluar"), tanda **Sasaran SAS-…** untuk pasien yang tertaut register sasaran, tanda kegiatan yang sudah dicatat, tombol **Catat ke program**; tab Rujukan keluar; tombol menuju Pendaftaran dan Antrean & Poli (U-01); cetak register kunjungan & rujukan.
  - **Profil Program & Indikator** (`puskesmas/program`, detail `puskesmas/program/{id}`): kartu program; detail profil (masalah prioritas, klaster, sasaran, wilayah, PJ, jenis kegiatan dengan tanda "dihitung indikator") + **kamus indikator** (pembilang, penyebut + sumbernya, kegiatan yang dihitung, target, periode, sumber verifikasi, PJ); formulir program (jenis kegiatan berupa baris; kode jenis lama dipertahankan) dan indikator untuk PJ Program; cetak **profil program & kamus indikator**.
  - **Pencatatan Kegiatan & Sasaran** (`puskesmas/kegiatan`): tab **Register kegiatan** per bulan (bawaan bulan berjalan, atau bulan lalu bila bulan ini belum ada kegiatan) dengan kolom **kunjungan** dan **orang** berdampingan, peserta tanpa pengenal, tautan ke RPK atau "di luar rencana" — formulir catat kegiatan & detail kegiatan menyusul di 18-5; tab **Register sasaran** (saring kelompok, desa, Posyandu, status, cari) dengan panel **Kemungkinan sasaran ganda** (V-3) + tombol nonaktifkan sebagai ganda, formulir data sasaran (centang "orang ini berbeda" untuk melewati cek calon ganda), nonaktif/aktif kembali beralasan (Pengelola Data); cetak register kegiatan & register sasaran.
- **Catat ke program** (`RecordVisitToProgram`, izin baru `record_program_activities` untuk Petugas Puskesmas & PJ Program): kunjungan harus sedang dilayani/selesai; pasien harus tertaut ke sasaran aktif kelompok sasaran program dan berdomisili di wilayah program; kegiatan **dalam gedung** di poli kunjungan pada tanggal kunjungan dibuat otomatis (`KGT-`, pelaksana = petugas pemeriksa) atau dipakai bila sudah ada; satu kunjungan sekali per jenis kegiatan, satu sasaran sekali per kegiatan; jejak `visit_recorded_to_program`.
- **Akses**: `PuskesmasAccess` — halaman U-06 memberi 404 di ruang rumah sakit, 403 untuk peran tanpa `view_puskesmas` (Pendaftaran & Pelayanan Dasar juga terbuka untuk peran pendaftaran/pelayanan U-01). Dosen pengampu membaca semua halaman (izin `view_puskesmas` masuk daftar baca dosen). Modal hanya dirender untuk peran yang berhak.
- **Beranda ruang Puskesmas**: kartu "Pasien dirawat"/"Tempat tidur kosong" diganti **Sasaran program aktif** dan **Kegiatan program bulan ini**. Nama fasilitas di sidebar boleh dua baris.
- **Layanan bersama layar & cetak** (`app/Simulation/Puskesmas`): `TargetTable`, `VisitRegister`, `TargetRegister`, `ActivityRegister` (angka layar = angka cetak).
- **Test** `tests/Feature/Simulation/U06/PuskesmasPagesTest.php` (10 test): isi halaman, kunjungan vs orang bulan lalu (82 kunjungan, 78 orang, 3 tanpa pengenal), 404/403, formulir Pengelola Data & PJ Program lewat layar, catat ke program + aturan penolakannya, rapikan sasaran ganda, cetak, dosen membaca tanpa tombol ubah.

## Catatan pembangunan 18-4 (backend lanjutan)

- **Tabel** (migrasi `2026_12_29_000200_create_sim_program_evaluation_tables`): `sim_program_evaluations` (`EVL-`, satu per indikator + bulan; tambahan `preparer_sim_role`, `finalizer_sim_role`), `sim_program_evaluation_lines` (satu per desa wilayah program; tambahan kolom **`visits`** agar kunjungan vs orang ikut dibekukan), `sim_follow_up_actions` (`RTL-`; tambahan `created_by`, `creator_sim_role`). **Laporan bulanan** memakai `sim_reports` jenis baru **`program_coverage`**: indikator dan desa disimpan di `filters` (`indicator`, `region`), hasil pemeriksaan V-1–V-5 ikut dibekukan di `result_snapshot.checks`.
- **Izin baru**: `manage_activity_plans` dan `manage_program_evaluations` (PJ Program), `approve_activity_plans` (Kepala Puskesmas). Laporan bulanan disusun dan difinalkan dengan izin U-03 `manage_reports` yang sudah dipegang Pengelola Data; Kepala Puskesmas membacanya (`view_reports`).
- **RUK/RPK** (`SaveActivityPlan`, `SaveActivityPlanLine`, `DeleteActivityPlanLine`, `BuildRpkFromRuk`, `SubmitActivityPlan`, `DecideActivityPlan`):
  - satu RUK per program per tahun (tahun lalu sampai tahun depan); RPK **hanya** disusun dari RUK yang disetujui (satu per program per tahun);
  - *Susun dari RUK disetujui* menyalin baris RUK **satu baris per bulan pelaksanaan yang belum lewat** (tahun berjalan: mulai bulan ini), tanggal dikosongkan, kebutuhan biaya setahun dibagi rata ke bulannya; RPK baru bisa diajukan bila semua baris bertanggal;
  - tanggal baris RPK harus di tahun rencana; baris di luar RUK wajib berketerangan; lokasi = desa/jejaring atau teks tempat;
  - pengembalian wajib beralasan; rencana disetujui tidak diubah. Isian biaya menerima tulisan Indonesia (`1.200.000`).
- **Kegiatan & peserta** (`SaveProgramActivity`, `DeleteProgramActivity`, `SaveActivityParticipant`, `AddActivityParticipants`, `DeleteActivityParticipant`): tanggal kegiatan tidak boleh di masa depan; baris RPK harus dari RPK disetujui, program & jenis kegiatan sama, dan **satu baris RPK = satu kegiatan**; luar gedung wajib desa, dalam gedung wajib poli; peserta dari register sasaran (aktif, kelompok sasaran program, wilayah program) bisa dicentang sekaligus, atau nama saja bila belum terdaftar; rujukan wajib bertujuan; peserta dari kunjungan poli tidak bisa diganti sasarannya; kegiatan hanya bisa dihapus bila belum ada peserta.
- **Kalender** (`ActivityCalendar`): baris RPK disetujui per bulan → terlaksana / belum / terlewat.
- **Pemeriksaan V-1–V-5** (`ProgramReportChecks`, `ProgramCheck`): V-1/V-2 memblokir; V-3 memakai `TargetDuplicates`; **V-4 hanya menghitung kegiatan berjenis yang dihitung indikator** (peserta tanpa pengenal di penyuluhan tidak memengaruhi cakupan, jadi tidak ditandai); V-5 = baris RPK terlewat. Peringatan V-3–V-5 boleh final bila **catatan laporan** diisi.
- **Laporan bulanan** (`ProgramCoverageReport`, dipakai `ReportBuilder`): periode dibulatkan ke satu bulan yang sudah berjalan; desa opsional (harus di wilayah program); judul bawaan "Laporan bulanan IND-01 [Desa] Januari 2027"; kolom pembilang, penyebut, cakupan, target, selisih, status, kunjungan + baris **gabungan**; ringkasan orang vs kunjungan, kegiatan terencana vs terlaksana, peserta tanpa pengenal. Keterangan saringan laporan kini memuat `program` dan `region`.
- **Jenis laporan menurut fasilitas** (`ReportType::availableAt()` / `forFacility()`): indikator tempat tidur hanya di rumah sakit, cakupan program hanya di Puskesmas (ditolak `SaveReport` di ruang yang salah). Pilihan jenis di Rekap & Indikator sudah mengikuti fasilitas; saringan indikator/desa di layar U-03 menyusul di 18-5.
- **Profil ringkas** (`ProfileSummary`): penduduk, KK, jejaring per jenis, kunjungan per poli, rujukan keluar, dan cakupan setiap indikator aktif untuk satu bulan.
- **Evaluasi & RTL** (`CreateProgramEvaluation`, `SaveProgramEvaluation`, `SaveFollowUpAction`, `DeleteFollowUpAction`, `UpdateFollowUpStatus`, `FinalizeProgramEvaluation`, layanan `EvaluationSheet`): hanya bulan yang sudah berjalan; final mensyaratkan tanggal & hasil lokakarya mini, penyebut setiap desa, dan untuk desa di bawah target: kendala + minimal satu RTL desa itu; angka per desa dibekukan; isi RTL hanya diubah selama draf, statusnya kapan saja (selesai wajib catatan, `done_on` terisi, tercatat di jejak).
- **Telusuri** (`ActivityTrace`): baris RUK → baris RPK (tanggal) → kegiatan → laporan bulanan final (bulan & indikator program, semua desa atau desa kegiatan) → lembar evaluasi bulan itu.
- **Kunci jawaban** (`PuskesmasAnswerChecks`, dipanggil `AnswerKey`): laporan bulanan bulan lalu final dengan angka 45/50, 33/50, 78/100; lembar evaluasi final + RTL Desa B; jebakan `duplicate_target` (SAS-0101 nonaktif); jebakan `double_visit` (catatan: kunjungan vs orang, penjelasan diperiksa dosen); kegiatan bulan ini pada baris RPK (`expected_results['U-06']['traced_activity']`).
- **Test** `tests/Feature/Simulation/U06/PuskesmasAdvancedTest.php` (8 test): alur RUK → kembalikan → setujui → RPK, kegiatan + peserta + kalender + V-5 + penelusuran, laporan Januari (V-3 → rapikan → 90/66/78, dibekukan, saringan desa = tabel U-03), V-1 memblokir & jenis laporan per fasilitas, evaluasi + RTL, profil ringkas, kunci jawaban, penolakan di ruang RS.

## Catatan pembangunan 18-5 (tampilan lanjutan)

Keputusan kecil di sub-langkah ini diambil dengan **opsi rekomendasi** tanpa bertanya (arahan user 29 Des 2026: Tahap 2 diselesaikan otomatis); semuanya ditulis di sini.

- **Menu U-06 lengkap tujuh butir**, urut tabel Bu Arum: Profil Fasilitas & Wilayah · Pendaftaran & Pelayanan Dasar · Profil Program & Indikator · **Perencanaan Kegiatan** · Pencatatan Kegiatan & Sasaran · **Pelaporan & Profil Puskesmas** · **Evaluasi & Tindak Lanjut**. Halaman detail ikut menyalakan menu induknya.
- **Perencanaan Kegiatan** (`puskesmas/perencanaan`): tab *RUK & RPK* (saring tahun & program; kartu jumlah RUK, RPK, menunggu persetujuan, disetujui; satu baris per program dengan RUK dan RPK berdampingan; tombol *Susun RUK* / *Susun RPK dari RUK*) dan tab *Kalender kegiatan* (baris RPK disetujui per tanggal dengan chip terlaksana / belum / terlewat, kartu jumlah; bawaan **bulan berjalan**, keputusan rekomendasi). Detail rencana (`puskesmas/perencanaan/{id}`): tabel baris (RUK: bulan pelaksanaan; RPK: tanggal, baris RUK asal, realisasi `KGT-`), jumlah biaya, formulir baris (baris RPK mengisi otomatis dari baris RUK yang dipilih), hapus baris, ajukan, **setujui / kembalikan beralasan** (Kepala Puskesmas), *Susun RPK dari RUK*, peringatan rencana dikembalikan dan baris RPK tanpa tanggal; cetak **RUK/RPK** (tanda tangan PJ Program & Kepala Puskesmas) dan **kalender kegiatan**.
- **Pencatatan Kegiatan** (lanjutan 18-3): tombol **Catat kegiatan** di register (formulir bersama `ManagesActivityForm`: pilih baris RPK disetujui yang belum dipakai → program, jenis, desa, jejaring, pelaksana, lokasi terisi otomatis; dalam/luar gedung). Detail kegiatan (`puskesmas/kegiatan/{id}`): kartu peserta, kunjungan dilayani, orang dilayani, dirujuk; tabel peserta; **Tambah peserta dari register** (centang banyak sasaran; bawaan hanya sasaran di desa/jejaring kegiatan, centang *Tampilkan semua desa program* untuk sisanya — keputusan rekomendasi); **Peserta tanpa pengenal**; ubah hasil/rujukan/tindak lanjut per orang; hapus kegiatan bila belum ada peserta; panel **Telusuri rencana sampai laporan** (RUK → RPK → kegiatan → laporan bulanan final → lembar evaluasi, dengan tautan).
- **Pelaporan & Profil Puskesmas** (`puskesmas/laporan`): tab *Laporan bulanan* (saring bulan, indikator, desa; tabel langsung + pemeriksaan **V-1–V-5** → *Simpan sebagai draf laporan* (Pengelola Data) → daftar laporan tersimpan) dan tab *Profil ringkas* (kartu penduduk, KK, jejaring, kunjungan; tabel wilayah kerja + sumber & tahun data penduduk, layanan dalam gedung, capaian program; cetak + ekspor .xlsx/.csv dari satu sumber `PuskesmasReports`). **Detail laporan U-06** (`puskesmas/laporan/{id}`) dibuat sebagai halaman sendiri, bukan memakai halaman Laporan U-03 (keputusan rekomendasi), agar Petugas Puskesmas & PJ Program bisa membaca tanpa izin U-03; catatan laporan, finalisasi (V-1/V-2 memblokir, peringatan V-3–V-5 wajib dijelaskan di catatan), hapus draf, cetak & ekspor lewat rute U-06.
- **Evaluasi & Tindak Lanjut** (`puskesmas/evaluasi`): tab *Lembar evaluasi* (susun per indikator + bulan; bawaan bulan lalu) dan tab *Rencana tindak lanjut (RTL)* (saring status, jumlah RTL lewat batas waktu). Detail lembar: target vs realisasi per desa (kunjungan vs orang), kendala per desa, tanggal & hasil lokakarya mini, RTL (tambah — masalah terisi dari kendala desa —, ubah, hapus selama draf), **perbarui status** kapan saja, tombol cepat *Belum ada RTL untuk Desa …*; **finalisasi menyimpan isian dulu lalu memeriksa** (keputusan rekomendasi); cetak + ekspor lembar evaluasi & RTL.
- **Aliran U-06 → U-03** (ruang Puskesmas):
  - **Rekap & Indikator** jenis *Cakupan program (U-06)*: saringan **bulan, indikator, desa** (bukan periode/unit/penjamin; keputusan rekomendasi), bawaan bulan lalu + indikator aktif pertama, pemeriksaan V-1–V-5 di bawah tabel, cetak/ekspor/simpan sebagai laporan memakai saringan yang sama (rute cetak ad hoc ikut `Recap::programFilters`).
  - **Dasbor**: ubin BOR diganti **Cakupan IND-01 · bulan lalu**, kartu tempat tidur diganti kartu **Cakupan program (U-06)** (per desa + gabungan, bulan lalu dan bulan ini). Dasar: teks Bu Arum U-03 "dasbor … contoh indikator mutu atau program".
  - **Laporan** (detail, cetak, ekspor) jenis cakupan program memuat program & indikator, desa, sumber data "Register sasaran dan peserta kegiatan program (U-06)", **hasil pemeriksaan V-1–V-5** (dibekukan saat final), catatan laporan, dan tanda tangan "Disusun oleh Pengelola Data / Mengetahui Kepala Puskesmas".
  - Penanggung Jawab Program mendapat izin `view_reports` (membaca laporan U-03) agar evaluasi bisa merujuk laporan final.
- **Hasil kerja** (lembar penilaian): kartu baru *Kegiatan program dicatat*, *RUK/RPK disetujui*, *Lembar evaluasi final*, *RTL disusun* (U-06); kartu *Laporan final* kini berlabel U-03/U-06 karena keduanya memakai `sim_reports`.
- **Perbaikan paket data (tambahan, ditemukan saat uji tampilan)**: tahun RUK/RPK paket kini = **tahun "bulan lalu"**, bukan tahun tanggal muat. Tanpa ini, ruang yang dimuat bulan Januari membuat kegiatan Desember tahun lalu menunjuk rencana tahun berjalan, dan ruang yang dimuat akhir Desember membuat baris RPK jatuh di tahun depan. Baris RPK yang lewat akhir tahun rencana digeser ke 31 Desember (muat akhir Desember) atau dilewati (muat Januari); tabel sasaran dibuat untuk tahun rencana dan tahun berjalan.
- **Test** `tests/Feature/Simulation/U06/PuskesmasAdvancedPagesTest.php` (7 test): isi halaman + urutan menu; alur RUK 2028 → kembalikan → setujui → RPK → ajukan + cetak; catat kegiatan dari baris RPK + peserta + tanpa pengenal + rujukan + Hasil kerja; laporan draf → final (catatan wajib untuk peringatan) → cetak/CSV + evaluasi + RTL selesai + telusuri; aliran U-03 (rekap, cetak, dasbor, simpan laporan; tersembunyi di ruang RS); akses peran (Kasir 403, Petugas & dosen hanya membaca); paket dimuat akhir Desember dan Januari.

