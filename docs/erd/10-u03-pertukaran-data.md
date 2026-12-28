# 10 — U-03 Demo Pertukaran Data + Cek Kepesertaan JKN Tiruan (Tahap 2)

> Langkah 14. Acuan: dokumen Bu Arum (U-03, baris "Demo pertukaran data"; pengantar "Integrasi eksternal dapat didemonstrasikan melalui lingkungan uji dan contoh data"), `AGENT.md` §2 butir 4 dan §5.5 (`sim_exchange_logs`).
> Status: **selesai dibangun 28 Des 2026** (14-2 backend, 14-3 tampilan). Tiga keputusan user: hanya Operator Data yang mengirim; cek kepesertaan hanya peringatan (tidak memblokir); bagian Contoh pesan ada dan bisa dibuka-tutup.

## Gambaran singkat

Rumah sakit sungguhan wajib mengirim data pelayanan ke sistem nasional. Mahasiswa Adminkes perlu paham **apa yang dikirim, dari mana datanya, dan kenapa pengiriman bisa gagal**. Di SILAKES ini didemokan **tanpa menyambung ke mana pun**: penerimanya **tiruan** yang hidup di dalam aplikasi sendiri.

Alurnya:

1. Operator Data memilih **satu kunjungan yang sudah selesai**.
2. Aplikasi menampilkan **pemetaan**: data pasien, kunjungan, dan diagnosis di SILAKES → elemen pesan yang akan dikirim, beserta aturan konversinya (mis. "Laki-laki" → `male`).
3. Operator menekan **Kirim**. Penerima tiruan memeriksa pesan dan menjawab **Terkirim** (dengan nomor ID tiruan) atau **Gagal** (dengan alasan per bagian).
4. Setiap percobaan tercatat di **log pengiriman**.

**Analogi:** seperti mengirim **paket lewat loket ekspedisi latihan**. Petugas loket memeriksa formulir pengiriman: alamat penerima kosong → paket ditolak dan dikembalikan dengan catatan. Setelah formulir dilengkapi, paket diterima dan diberi nomor resi. Bedanya, di sini loket dan resinya hanya pura-pura; tidak ada paket yang benar-benar keluar.

**Contoh pemakaian di kelas:** kunjungan riwayat yang **belum dikode** di Rekam Medis akan **gagal** dikirim ("diagnosis utama belum dikode"). Mahasiswa memberi kode di U-02, memverifikasinya, lalu mengirim ulang sampai **Terkirim**. Pelajarannya: kualitas data di sumber menentukan berhasil-tidaknya pelaporan.

## Pencocokan dengan teks dokumen Bu Arum

| Teks Bu Arum | Di SILAKES |
|---|---|
| "Tampilkan pemetaan data **pasien, kunjungan dan diagnosis** simulasi" | Halaman pemetaan per kunjungan, tiga bagian: Pasien, Kunjungan, Diagnosis. Setiap baris: data di SILAKES, asal datanya, nilai, elemen pesan, aturan konversi |
| "serta **status kirim atau gagal**" | Status per kunjungan: *Belum dikirim*, *Terkirim*, *Gagal* (percobaan terakhir). Hasil per bagian (Pasien/Kunjungan/Diagnosis) beserta alasan |
| "Gunakan **respons tiruan**" | Penerima tiruan di dalam aplikasi, aturannya tetap (hasil sama setiap kali, bisa diuji). Tidak ada sambungan internet ke layanan mana pun (`AGENT.md` §2 butir 4) |
| "**Sandbox SATUSEHAT** dapat ditambahkan untuk kelas yang membutuhkan" | **Tidak dibangun sekarang.** `AGENT.md` §2 butir 4: sandbox resmi hanya ditambahkan atas permintaan eksplisit, tetap dengan data fiktif. Kode penerima dibuat bisa ditukar (lihat "Penerima tiruan") supaya sandbox bisa ditambahkan nanti (Tahap 3) tanpa membongkar halaman |
| Keluaran: "**Contoh pemetaan** dan **log pengiriman**" | Halaman pemetaan (+ cetak/PDF berlabel simulasi) dan log pengiriman (+ ekspor Excel/CSV berlabel simulasi) |
| Peran U-03: "Operator data, analis, dosen, dan pimpinan dengan akses agregat" | Operator Data mengirim; Analis dan dosen melihat pemetaan dan log; Pimpinan hanya melihat jumlah (terkirim, gagal, belum dikirim) |

**Tambahan di luar teks (disebut terang-terangan):**

| Tambahan | Alasan |
|---|---|
| **Cek kepesertaan JKN tiruan** di Pendaftaran (U-01) | Paket data sudah berisi jebakan "kepesertaan JKN tidak aktif" (`SIM-000012`), tetapi mahasiswa tidak punya cara melihatnya di aplikasi (temuan saat menyusun Modul Tahap 1). Pengantar dokumen Bu Arum: "Integrasi eksternal dapat didemonstrasikan melalui lingkungan uji dan contoh data". Urutan Langkah 14 ini sudah disetujui user 28 Des 2026 |
| Bagian **Contoh pesan** (teks pesan pola FHIR, bisa dibuka-tutup) | Memperlihatkan wujud pesan yang dibentuk dari pemetaan. FHIR adalah standar terbuka yang dipakai SATUSEHAT (rujukan Bu Arum: "Dokumentasi SATUSEHAT Platform, lingkungan uji"). Ditandai jelas "disederhanakan, bukan spesifikasi resmi" |
| **Cetak/PDF pemetaan** dan **ekspor log** | Keluaran praktik di dokumen Bu Arum, dan aturan `AGENT.md` §2 butir 2: setiap cetak/ekspor memuat label simulasi |

## Tabel baru

> `sim_exchange_logs` punya `sim_workspace_id` (tidak digambar), jadi setiap kelompok punya log sendiri, ikut diarsipkan dan di-reset. Nama tabel sudah direncanakan di `AGENT.md` §5.5.

```mermaid
erDiagram
    sim_facilities ||--o{ sim_exchange_logs : "dicatat di"
    sim_visits ||--o{ sim_exchange_logs : "dikirim"
    sim_patients ||--o{ sim_exchange_logs : "dicek kepesertaannya"
    users ||--o{ sim_exchange_logs : "mengirim"
    sim_exchange_logs {
        bigint id PK
        bigint sim_facility_id FK
        enum type "visit_bundle (kirim data kunjungan), eligibility (cek kepesertaan JKN)"
        bigint sim_visit_id FK "boleh kosong (cek kepesertaan sebelum kunjungan dibuat)"
        bigint sim_patient_id FK "boleh kosong"
        string reference "no. kunjungan atau no. kartu JKN yang dicek"
        enum status "success, failed"
        string summary "ringkasan, mis. Terkirim / Diagnosis belum dikode / Peserta tidak aktif"
        json request "salinan pesan yang dikirim (hasil pemetaan saat itu)"
        json response "respons tiruan: hasil per bagian, ID tiruan, pesan"
        bigint sent_by FK "users.id"
        string sim_role "peran simulasi saat mengirim"
    }
```

Penjelasan singkat:

- **request** menyimpan salinan pesan *saat dikirim*. Kalau datanya kemudian diubah (mis. adendum RME), log lama tetap menunjukkan apa yang dulu dikirim. Seperti fotokopi formulir yang disimpan loket.
- **response** menyimpan jawaban penerima tiruan per bagian (`patient`, `encounter`, `conditions`): berhasil/gagal, ID tiruan, dan daftar alasan.
- Tidak ada kolom yang diubah setelah dicatat. Log hanya bertambah (seperti buku ekspedisi).
- Tidak ada perubahan pada tabel lama: status kirim per kunjungan dibaca dari log terakhir kunjungan itu.

## Pemetaan data (disederhanakan, pola FHIR)

Nilai pengenal memakai sistem lokal `urn:silakes:…` (bukan alamat resmi Kemenkes), dan kode diagnosis memakai sistem `urn:silakes:kode-latihan` karena kodenya berasal dari **daftar kode latihan** paket praktik.

### Pasien → `Patient`

| Data di SILAKES | Asal | Elemen pesan | Aturan |
|---|---|---|---|
| No. RM | Indeks Pasien (U-01) | `Patient.identifier` (no. RM) | apa adanya |
| NIK fiktif | Indeks Pasien | `Patient.identifier` (NIK) | **wajib**, 16 angka |
| Nama | Indeks Pasien | `Patient.name` | **wajib** |
| Jenis kelamin | Indeks Pasien | `Patient.gender` | Laki-laki → `male`, Perempuan → `female` (**wajib**) |
| Tanggal lahir | Indeks Pasien | `Patient.birthDate` | format `TTTT-BB-HH` (**wajib**) |
| Alamat | Indeks Pasien | `Patient.address` | boleh kosong |
| Telepon, no. kartu JKN | — | *tidak dikirim* | hanya data yang diperlukan yang dikirim (prinsip kerahasiaan, U-02 "Kerahasiaan dan pelepasan data") |

### Kunjungan → `Encounter`

| Data di SILAKES | Asal | Elemen pesan | Aturan |
|---|---|---|---|
| No. kunjungan | Pendaftaran (U-01) | `Encounter.identifier` | apa adanya |
| Status kunjungan | Antrean & Poli | `Encounter.status` | Selesai → `finished` (**hanya kunjungan selesai yang bisa dikirim**; kunjungan batal tidak bisa dipilih) |
| Jenis kunjungan | Pendaftaran | `Encounter.class` | Rawat jalan → `AMB`, IGD → `EMER`, Rawat inap → `IMP` |
| Pasien | — | `Encounter.subject` | rujukan ke bagian Pasien |
| Dokter | Pendaftaran / Jadwal Dokter | `Encounter.participant` | nama + no. pegawai fiktif (**wajib**) |
| Unit layanan | Data Induk | `Encounter.location` | kode + nama unit |
| Fasilitas | Data Induk | `Encounter.serviceProvider` | kode + nama fasilitas fiktif |
| Waktu daftar | Pendaftaran | `Encounter.period.start` | tanggal-jam, zona Asia/Jakarta |
| Waktu selesai | Antrean & Poli / Rawat Inap | `Encounter.period.end` | **wajib**, tidak boleh sebelum waktu daftar |

### Diagnosis → `Condition`

| Data di SILAKES | Asal | Elemen pesan | Aturan |
|---|---|---|---|
| Kode diagnosis | Rekam Medis › Klasifikasi & kode (U-02) | `Condition.code` | sistem `urn:silakes:kode-latihan`; satu pesan `Condition` per kode (kode yang **ditolak** verifikator tidak dikirim) |
| Status verifikasi kode | Rekam Medis › Klasifikasi & kode | `Condition.verificationStatus` | Terverifikasi → `confirmed`, Menunggu → `provisional` |
| Deskripsi kode | Daftar kode latihan | `Condition.code.display` | apa adanya |
| Diagnosis utama | Rekam Medis | `Encounter.diagnosis.rank` | utama → 1, lainnya → 2, 3, … |
| Pasien, kunjungan | — | `Condition.subject`, `Condition.encounter` | rujukan ke bagian Pasien dan Kunjungan |

Syarat: ada **diagnosis utama**, dan **semua** kode diagnosis yang dikirim sudah diverifikasi. Kode tindakan tidak dikirim (teks Bu Arum hanya menyebut pasien, kunjungan, dan diagnosis).

## Penerima tiruan (respons tiruan)

Penerima tiruan memeriksa pesan dengan aturan tetap. **Semua** pelanggaran dilaporkan sekaligus (bukan hanya yang pertama), dikelompokkan per bagian.

| Kode | Bagian | Gagal bila | Pesan |
|---|---|---|---|
| P-1 | Pasien | NIK kosong atau bukan 16 angka | "NIK pasien wajib diisi (16 angka)." |
| P-2 | Pasien | nama, jenis kelamin, atau tanggal lahir kosong | "Identitas pasien belum lengkap: …" |
| K-1 | Kunjungan | dokter kosong | "Dokter penanggung jawab kunjungan belum tercatat." |
| K-2 | Kunjungan | waktu selesai kosong atau sebelum waktu daftar | "Waktu selesai kunjungan tidak valid." |
| D-1 | Diagnosis | tidak ada diagnosis utama berkode | "Diagnosis utama belum dikode." |
| D-2 | Diagnosis | ada kode diagnosis yang belum diverifikasi (`provisional`) | "Kode diagnosis belum diverifikasi: …" |

Hasil:

- **Terkirim** bila tidak ada pelanggaran. Setiap bagian mendapat **ID tiruan** berawalan `TIRUAN-` (mis. `TIRUAN-KJN-3F9A21C0`), dibentuk dari data itu sendiri sehingga selalu sama.
- **Gagal** bila ada satu pelanggaran saja. Penerima tidak menyimpan bagian mana pun (semua atau tidak sama sekali), seperti paket yang ditolak utuh.
- Kunjungan yang sudah **Terkirim** tidak bisa dikirim lagi (tombol nonaktif, ID tiruan ditampilkan). Mengirim **pembaruan** data yang sudah terkirim tidak termasuk demo ini.
- Setiap respons diberi tanda jelas: "**Respons tiruan – tidak ada data yang dikirim keluar aplikasi.**"

Secara teknis, penerima dibuat sebagai antarmuka `ExchangeReceiver` dengan satu isi, `MockExchangeReceiver`. Sandbox resmi kelak cukup menjadi isi kedua, dan hanya dibuat atas permintaan eksplisit (`AGENT.md` §2 butir 4).

## Cek kepesertaan JKN tiruan (tambahan, U-01)

Di halaman **Pendaftaran**, saat penjamin kunjungan yang dipilih adalah JKN (tiruan), muncul tombol **Cek kepesertaan (tiruan)**. Jawaban penerima tiruan:

| Kondisi | Jawaban |
|---|---|
| No. kartu JKN pasien kosong | tombol nonaktif: "No. kartu JKN pasien belum diisi" |
| Bukan 13 angka berawalan `9999` | **Nomor kartu tidak ditemukan** (gagal) |
| Tercantum di daftar tidak aktif paket data | **Peserta tidak aktif** + keterangan tiruan (mis. "Iuran tertunggak (tiruan)") |
| Selain itu | **Peserta aktif** |

- Daftar peserta tidak aktif disimpan di **paket data** (`payload.mock_services.jkn_inactive`: daftar `card_number` + `reason`), bukan di tabel pasien, karena status kepesertaan adalah data milik penerima, bukan milik rumah sakit. Paket RSU Sehat Bersama: kartu milik `SIM-000012` (selaras dengan jebakan yang sudah ada).
- Hasil cek **hanya peringatan**: pendaftaran tidak diblokir, supaya mahasiswa sendiri yang memutuskan langkah sesuai SOP (inilah yang dinilai jebakan `inactive_jkn` di kunci jawaban dosen).
- Setiap cek tercatat di `sim_exchange_logs` (jenis `eligibility`) dan terlihat di log pengiriman U-03.
- Kunci jawaban dosen untuk jebakan `inactive_jkn` mendapat keterangan tambahan: apakah kepesertaan sempat dicek.

## Halaman dan hak akses

Menu baru di grup **Sistem Informasi (U-03)**: **Pertukaran Data**.

| Alamat | Isi | Siapa |
|---|---|---|
| `/simulasi/ws/{ws}/sim-data/pertukaran` | Kartu jumlah (terkirim, gagal, belum dikirim). Tab **Kunjungan**: daftar kunjungan selesai (no. kunjungan, pasien, unit, tanggal, status diagnosis, status kirim). Tab **Log pengiriman**: semua percobaan kirim dan cek kepesertaan, saring jenis/status/periode, ekspor Excel/CSV | Operator Data, Analis, dosen. Pimpinan hanya kartu jumlah |
| `/simulasi/ws/{ws}/sim-data/pertukaran/{kunjungan}` | **Pemetaan** tiga bagian, bagian **Contoh pesan** (bisa dibuka-tutup), tombol **Kirim (respons tiruan)**, hasil per bagian, riwayat percobaan kunjungan ini, tombol **Cetak / PDF** | Operator Data (kirim), Analis & dosen (lihat) |
| Pendaftaran (U-01, sudah ada) | Tombol **Cek kepesertaan (tiruan)** di samping pilihan penjamin | Petugas Loket |

Izin baru: `exchange_data` (mengirim data ke penerima tiruan) untuk **Operator Data**. Melihat pemetaan dan log memakai izin yang sudah ada `view_source_data` (data tingkat pasien). Cek kepesertaan memakai izin `register_visit`.

Semua layar ada di layout simulasi (banner label), cetak/PDF dan ekspor log memuat `DATA SIMULASI – BUKAN DATA PASIEN NYATA`. Contoh pesan juga memuat label di `meta.tag`.

Jejak aktivitas (log `sim`): `exchange_sent` (terkirim), `exchange_failed` (gagal), dan `eligibility_checked` (pengguna, peran, waktu, hasil). Kartu "Hasil kerja" di lembar penilaian mendapat baris **Data terkirim (U-03)**.

## Yang sengaja **tidak** dibuat

- Sambungan ke layanan sungguhan (SATUSEHAT, BPJS) atau sandbox resmi: dilarang tanpa permintaan eksplisit (`AGENT.md` §2 butir 4).
- Kirim otomatis atau kirim massal: demo per kunjungan cukup untuk menunjukkan pemetaan dan status.
- Kirim pembaruan/pembatalan untuk data yang sudah terkirim.
- Pengiriman data obat, tindakan, atau hasil penunjang (di luar "pasien, kunjungan dan diagnosis").
- Nama, logo, atau alamat resmi lembaga di pesan dan tampilan.

## Uji (Pest) yang harus lolos

- Pemetaan: jenis kelamin, jenis kunjungan, status, waktu, dan kode diagnosis dikonversi sesuai tabel di atas; telepon dan no. kartu JKN tidak ikut.
- Kunjungan riwayat tanpa kode → **Gagal** (D-1); setelah dikode dan diverifikasi di U-02 → **Terkirim** dengan ID tiruan yang sama setiap kali dihitung ulang.
- Pasien tanpa NIK → Gagal (P-1); semua alasan dilaporkan sekaligus; gagal tidak menghasilkan ID tiruan.
- Kunjungan yang sudah terkirim tidak bisa dikirim lagi; kunjungan batal/belum selesai tidak bisa dikirim.
- Tidak ada permintaan HTTP keluar sama sekali (`Http::preventStrayRequests`).
- Log menyimpan salinan pesan saat dikirim; perubahan data sesudahnya tidak mengubah log.
- Cek kepesertaan: `SIM-000012` tidak aktif, pasien JKN lain aktif, nomor asal-asalan tidak ditemukan; pendaftaran tetap bisa disimpan; cek tercatat di log.
- Hak akses: Petugas Loket tidak bisa membuka halaman Pertukaran Data; Analis tidak bisa mengirim; Pimpinan hanya jumlah; dosen hanya membaca.
- Kelompok A tidak melihat log kelompok B; reset menghapus log dan arsip menyimpannya.
- Cetak pemetaan dan ekspor log memuat label simulasi.

## Pembagian langkah

| Langkah | Isi |
|---|---|
| 14-1 | Rancangan ini |
| 14-2 | Backend: migrasi `sim_exchange_logs`, model, enum, izin, pemeta pesan, penerima tiruan, action kirim & cek kepesertaan, paket data, test ✅ |
| 14-3 | Tampilan: menu Pertukaran Data (daftar, pemetaan, contoh pesan, log, ekspor, cetak), tombol cek kepesertaan di Pendaftaran, kunci jawaban & hasil kerja ✅ |

## Catatan implementasi (14-2, 14-3)

- Kode: `app/Simulation/Exchange` (`VisitMessageMapper`, `ExchangeReceiver` → `MockExchangeReceiver`, `ExchangeOverview` untuk kartu jumlah/saringan, `ExchangeLogExporter`), action `app/Actions/Simulation/Exchange`, halaman `app/Livewire/Simulation/Exchange` (`ExchangeIndex`, `ExchangeShow`), cetak & ekspor `SimExchangeController`.
- Alamat: `sim-data/pertukaran` (saringan URL `tab`, `status`=terkirim/gagal/belum, `cari`, `jenis`, `hasil`, `dari`, `sampai`), `sim-data/pertukaran/{id kunjungan}`, `…/{id}/cetak`, `sim-data/pertukaran/log/ekspor/{xlsx|csv}` (saringan sama dengan tab Log).
- Kartu jumlah: terkirim + gagal (pernah dicoba, belum ada yang berhasil) + belum dikirim = semua kunjungan selesai; dipakai halaman dan ekspor dari kelas yang sama.
- Bagian **Contoh pesan** menampilkan pesan yang akan dikirim; setelah terkirim, salinan yang tersimpan di log (bukan hasil pemetaan ulang).
- Tombol **Cek kepesertaan (tiruan)** di Pendaftaran muncul saat penjamin yang dipilih JKN (tiruan); hasil terakhir untuk nomor kartu yang sama tampil di bawahnya beserta waktu dan petugas. Kunci jawaban `inactive_jkn` menambahkan "kepesertaan dicek: …" atau "kepesertaan belum dicek di Pendaftaran"; statusnya tetap dinilai dari penjamin kunjungan.
- Kartu Hasil kerja: `exchange_sent` → **Data terkirim (U-03)** (percobaan gagal tidak dihitung).

[← Daftar ERD](README.md)
