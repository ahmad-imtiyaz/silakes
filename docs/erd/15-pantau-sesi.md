# 15 · Pantau Sesi Langsung (Langkah 19)

> Status: **selesai** (keputusan diambil dengan opsi rekomendasi secara otomatis; arahan user 29 Des 2026: Tahap 2 diselesaikan tanpa bertanya, semua keputusan ditulis di dokumen). 19-1 rancangan, 19-2 backend, 19-3 tampilan (lihat *Catatan pembangunan 19-2* dan *19-3*).

## Gambaran singkat

Saat sesi berjalan, dosen perlu melihat **progres setiap kelompok secara langsung** tanpa membuka ruang simulasi satu per satu: siapa yang sudah hadir, langkah tugas mana yang sudah dicentang, kapan kelompok terakhir bekerja, hasil kerja apa yang sudah muncul, dan kelompok mana yang perlu didatangi. Dosen juga mencatat **observasi** selama sesi sebagai bukti pelaksanaan.

Halaman baru **Pantau Sesi** (`/dosen/sesi/{session}/pantau`) diperbarui otomatis setiap 10 detik selama sesi berjalan (`wire:poll.10s`, AGENT.md §7). Data dibaca dari tabel yang sudah ada: presensi, progres langkah, pengumpulan, peran simulasi, dan jejak aktivitas `sim`. Tidak ada tabel duplikat untuk angka progres.

## Pencocokan dengan sumber acuan

| Sumber | Teks | Di SILAKES |
|---|---|---|
| Dokumen Bu Arum, komponen bersama "Masuk dan pilih sesi" | "Dosen dapat menyiapkan atau menutup sesi serta membaca hasil setiap kelompok." | Menyiapkan/menutup sesi sudah ada (Tahap 1). Pantau Sesi menambah **membaca hasil setiap kelompok selama sesi**: progres langkah, hasil kerja, jejak aktivitas per kelompok, tombol buka ruang kelompok (mode baca dosen). |
| Deck hal. 8 (menu dosen) | "Pantau Sesi (langsung)" | Menu sidebar **Pantau Sesi** → daftar sesi yang sedang berjalan/siap hari ini → halaman pantau. |
| Deck hal. 10 (ruang mahasiswa) | "Checklist langkah: Mahasiswa tahu posisinya. Dosen melihat progres yang sama secara langsung di menu Pantau Sesi." | Bilah progres langkah per kelompok + ringkasan per langkah (berapa kelompok sudah menyelesaikan langkah itu), dari tabel `step_progress` yang sama dengan checklist mahasiswa. |
| Deck hal. 16 (alur praktikum, tahap Pelaksanaan) | "dosen memantau progres secara langsung. Bukti: daftar hadir, observasi" | Kartu hadir/belum hadir per anggota, **catatan observasi** dosen (per kelompok atau seluruh kelas), dan **cetak daftar hadir & catatan observasi**. |
| Deck hal. 17 (Tahap 2) | "pantau sesi langsung" | Langkah 19 ini. |
| AGENT.md §6, §7 | rute `/dosen/sesi/{session}/pantau`; "Pantau sesi: polling Livewire `wire:poll.10s`. Websocket (Reverb) baru dipertimbangkan nanti." | Rute dan polling sesuai; tanpa websocket. |
| Panduan Bab VI 6.2 | bukti pelaksanaan praktikum: daftar hadir, observasi | Cetak daftar hadir & observasi (berlabel simulasi tidak diperlukan karena bukan data simulasi, tetapi tetap mencantumkan nama sesi, kelas, ruang, tanggal). |

## Isi halaman Pantau Sesi

1. **Kepala halaman**: judul skenario, kelas, ruang, status sesi; **waktu tersisa** sampai jam selesai (hitung mundur di browser, tanpa permintaan ke server) atau "lewat X menit"; kode presensi (saat berjalan); tombol **Jeda pembaruan / Lanjutkan**; waktu pembaruan terakhir; tombol ke halaman kelola sesi, Penilaian, dan cetak daftar hadir & observasi.
2. **Angka utama**: mahasiswa hadir x / y, kelompok aktif (ada tindakan ≤ 15 menit), kelompok **perlu perhatian**, kelompok sudah mengumpulkan x / y, rata-rata langkah selesai.
3. **Progres per langkah**: setiap langkah skenario (urut) dengan bilah "n dari N kelompok sudah selesai" dan peran simulasi yang dibutuhkan langkah itu.
4. **Kartu per kelompok** (urut: perlu perhatian dulu, lalu nama):
   - status: *Belum mulai* (belum ada tindakan & langkah), *Sedang bekerja* (tindakan ≤ 15 menit), *Diam 15+ menit* (sesi berjalan dan tindakan terakhir > 15 menit lalu), *Sudah mengumpulkan*, *Dinilai*;
   - bilah langkah selesai / total; jumlah tindakan tercatat; tindakan terakhir (waktu + uraian + pelaku + peran);
   - anggota: tanda hadir (jam presensi) / belum hadir, peran simulasi, jumlah tindakan masing-masing;
   - **tanda perlu perhatian**: diam 15+ menit, ada anggota belum hadir, ada anggota belum punya peran, belum ada langkah yang dicentang setelah 30 menit berjalan;
   - tombol **Buka ruang** (masuk ruang simulasi kelompok dengan hak baca dosen), **Catat observasi** untuk kelompok itu, dan filter aliran aktivitas ke kelompok itu.
5. **Hasil kerja per kelompok**: tabel kartu hasil kerja (`WorkSummary::OUTPUTS`) × kelompok, hanya baris yang tidak nol di salah satu kelompok. Angkanya sama dengan kartu Hasil kerja di lembar penilaian (satu sumber).
6. **Aliran aktivitas**: 40 tindakan terbaru di semua ruang sesi ini (waktu, kelompok, pelaku, peran, uraian, alasan bila ada), bisa disaring per kelompok.
7. **Catatan observasi**: daftar catatan dosen (waktu, kelompok atau "seluruh kelas", isi), tambah dan hapus catatan sendiri.

Sebelum sesi dibuka (status *Siap*), halaman yang sama menampilkan **kesiapan**: ruang simulasi sudah berisi data awal, anggota tanpa peran, dan tanpa polling. Setelah ditutup, halaman menjadi rekap (tanpa polling); catatan observasi tetap bisa ditambah sampai sesi dinilai.

## Aturan perhitungan

- **Percobaan berjalan** = jejak aktivitas `sim` ruang itu sejak data terakhir dimuat (`seeded_at`), tanpa catatan reset (aturan sama dengan `WorkSummary::currentAttempt`).
- **Tindakan terakhir** = aktivitas terbaru percobaan berjalan. Batas **diam = 15 menit** (`SessionMonitor::IDLE_MINUTES`), hanya berlaku saat sesi berstatus berjalan dan kelompok belum mengumpulkan.
- **Hadir** = punya baris presensi pada sesi ini.
- **Langkah selesai** = baris `step_progress` ruang itu untuk langkah skenario sesi.
- Satu kueri jejak aktivitas untuk semua ruang sesi per pembaruan (bukan satu kueri per kelompok), dihitung di PHP; indeks baru `activity_log (log_name, created_at)` agar kueri tetap ringan saat tabel jejak membesar.

## Tabel baru

`session_observations` — catatan observasi dosen selama sesi.

| Kolom | Tipe | Keterangan |
|---|---|---|
| id | bigint | |
| practicum_session_id | FK `practicum_sessions`, cascade | |
| sim_workspace_id | FK `sim_workspaces`, null on delete, nullable | kosong = seluruh kelas |
| author_id | FK `users` | dosen penulis |
| note | text | maks. 2.000 karakter |
| timestamps | | |

Indeks `activity_log_log_name_created_at_index` (`log_name`, `created_at`) ditambahkan pada tabel jejak aktivitas.

## Hak akses

- Halaman pantau, catatan observasi, dan cetak: **dosen pengampu kelas** (`PracticumSessionPolicy::manage`). Kepala Lab dan laboran tidak mendapat halaman ini (tabel §4.1 hanya "lihat" sesi; daftar sesi mereka tetap lewat jadwal ruang & logbook) — keputusan rekomendasi agar cakupan tetap kecil.
- Catatan observasi **tidak terlihat mahasiswa**; tampil di halaman pantau, lembar penilaian kelompok itu (kartu "Catatan observasi saat sesi"), dan cetak daftar hadir & observasi.
- Catatan hanya bisa dihapus penulisnya dan sebelum sesi berstatus *Dinilai*.

## Keputusan (rekomendasi, otomatis)

1. **Halaman tersendiri** `/dosen/sesi/{session}/pantau` + menu sidebar **Pantau Sesi** (daftar sesi berjalan & siap hari ini), bukan menambah isi halaman kelola sesi yang sudah padat. Halaman kelola sesi mendapat tombol **Pantau langsung**.
2. **Polling 10 detik** yang berhenti sendiri bila sesi tidak berjalan atau dosen menekan *Jeda*; tanpa websocket (AGENT.md §7).
3. **Batas diam 15 menit**, belum ada langkah setelah 30 menit — konstanta di kode, bisa diubah nanti.
4. **Catatan observasi** disimpan per sesi (opsional per kelompok), bukan nilai; tidak mengubah nilai rubrik.
5. **Cetak daftar hadir & observasi** (PDF dari browser, seperti cetak lain): daftar mahasiswa kelas + kelompok + jam presensi + cara presensi, lalu catatan observasi.

## Tambahan di luar teks (disebut terang-terangan)

- **Catatan observasi** dan **cetak daftar hadir & observasi**: tidak ada di dokumen Bu Arum; dasarnya deck hal. 16 ("Bukti: daftar hadir, observasi") dan Panduan Bab VI 6.2.
- **Tanda perlu perhatian** (diam, belum hadir, belum berperan): bantuan agar dosen tahu kelompok mana yang perlu didatangi.
- **Indeks jejak aktivitas**: tambahan teknis demi kinerja polling.

## Yang sengaja tidak dibuat

- Websocket/Reverb, notifikasi suara, pesan dosen ke kelompok, dan kendali jarak jauh layar mahasiswa.
- Penilaian otomatis dari progres (nilai tetap lewat rubrik; umpan balik otomatis = rencana Tahap 3).
- Pantau sesi untuk Kepala Lab/laboran.

## Rencana sub-langkah

| Langkah | Isi |
|---|---|
| **19-2** backend | migrasi `session_observations` + indeks jejak, model `SessionObservation`, layanan `App\Practicum\SessionMonitor` (angka utama, progres per langkah, kartu kelompok, hasil kerja per kelompok, aliran aktivitas), action `RecordSessionObservation` / `DeleteSessionObservation`, test |
| **19-3** tampilan | menu Pantau Sesi + daftar, halaman pantau (polling, jeda, hitung mundur), tombol di halaman kelola sesi, kartu observasi di lembar penilaian, cetak daftar hadir & observasi, test & cek browser |

## Catatan pembangunan 19-2 (backend)

- **Migrasi** `2026_12_29_000300_create_session_observations_table`: tabel `session_observations` sesuai rancangan + indeks `activity_log (log_name, created_at)`. Model `SessionObservation`, relasi `PracticumSession::observations()`.
- **Layanan** `App\Practicum\SessionMonitor` (dibuat ulang setiap pembaruan halaman): satu kueri jejak `sim` untuk semua ruang sesi sejak data paling awal dimuat (`whereIn('properties->sim_workspace_id')` + `created_at`), lalu dipilah per ruang di PHP. Isi: `totals()`, `stepSummary()`, `groups()` (status `GroupProgressStatus`, langkah, tindakan, tindakan terakhir, anggota + presensi + peran + tindakan, tanda perlu perhatian; yang perlu perhatian di urutan atas), `outputs()`, `feed(?ruang)`, `groupNames()`, `observations()`, `attendanceRows()`.
- **Status kerja** (enum `GroupProgressStatus`, tidak disimpan): Dinilai / Sudah mengumpulkan (dari pengumpulan) → Belum mulai (tanpa tindakan & langkah) → Diam 15+ menit (sesi berjalan, belum mengumpulkan, tindakan terakhir atau titik awal ≥ 15 menit lalu) → Sedang bekerja. Titik awal = jam mulai sesi atau saat data terakhir dimuat, mana yang lebih akhir (reset ikut memulai ulang hitungan).
- **Tanda perlu perhatian** hanya untuk kelompok yang belum mengumpulkan: "Belum ada tindakan sejak HH:MM" / "Tidak ada tindakan sejak HH:MM", "Belum ada langkah yang dicentang" (≥ 30 menit), "n anggota belum hadir" (sesi berjalan), "n anggota belum punya peran" (sesi siap/berjalan).
- **Hasil kerja satu sumber**: `WorkSummary::tally()` (baru) menggabungkan peristiwa alias ke kartunya; dipakai `WorkSummary::outputs()` dan `SessionMonitor::outputs()`, jadi angka pantau = kartu lembar penilaian.
- **Action** `RecordSessionObservation` (dosen pengampu; sesi siap/berjalan/ditutup; catatan wajib, maks. 2.000 karakter, dirapikan spasinya; kelompok harus milik sesi itu) dan `DeleteSessionObservation` (hanya penulis, sebelum sesi dinilai).
- **Test** `tests/Feature/Practicum/SessionMonitorTest.php` (6 test): presensi + langkah + status + tanda perhatian + urutan, diam setelah 15 menit dan tanpa langkah setelah 30 menit, hasil kerja = kartu penilaian (termasuk alias), aliran aktivitas + saringan, hanya percobaan setelah reset, kelompok sudah mengumpulkan, aturan observasi, daftar hadir, sesi belum disiapkan.

## Catatan pembangunan 19-3 (tampilan)

- **Menu dosen "Pantau Sesi"** (`/dosen/pantau`, `MonitorIndex`): kartu sesi berjalan dan siap dibuka (sesi berjalan dulu) dengan angka hadir, mengumpulkan, dan perlu perhatian (diperbarui tiap 30 detik bila ada sesi berjalan), plus daftar sesi yang ditutup 7 hari terakhir (*Rekap pantau*). Beranda dosen menautkan ke menu ini saat ada sesi berjalan; halaman kelola sesi mendapat tombol **Pantau langsung**, dan tombol lama "Pantau" per ruang diganti nama menjadi **Buka ruang** (isinya memang membuka ruang simulasi).
- **Halaman pantau** (`/dosen/sesi/{session}/pantau`, `SessionMonitorPage`): polling `wire:poll.10s` dipasang pada elemen tersembunyi yang hanya dirender saat sesi berjalan dan tidak dijeda (tombol **Jeda pembaruan / Lanjutkan pembaruan**); pita status dengan **hitung mundur** di browser (format `jj:mm:dd`, atau "n hari n jam" bila lebih dari sehari; "lewat …" setelah jam selesai), kode presensi, dan jam pembaruan terakhir; kartu angka utama; kartu kelompok (bingkai kuning bila perlu perhatian; langkah, tindakan terakhir + pelaku + peran, tanda perhatian, anggota dengan jam hadir & peran & jumlah tindakan; tombol *Buka ruang* di tab baru, *Catat observasi*, *Aktivitas* yang menyaring aliran dan menggulir ke sana); progres per langkah; catatan observasi (tambah, hapus milik sendiri); tabel hasil kerja per kelompok; aliran aktivitas dengan saringan kelompok (`?kelompok=`). Jam ditulis tanpa tanggal bila hari ini, dengan tanggal bila hari lain (`SessionMonitor::clock`).
- **Status sesi**: *Siap* → pesan kesiapan tanpa polling; *Ditutup/Dinilai* → pesan rekap akhir tanpa polling; *Terencana* → arahan menyiapkan sesi.
- **Lembar penilaian**: kartu **Catatan observasi saat sesi** (catatan kelompok itu + catatan seluruh kelas) di atas jejak aktivitas, hanya tampil bila ada catatan.
- **Cetak daftar hadir & observasi** (`/dosen/sesi/{session}/pantau/cetak`, `SessionMonitorController`, tata letak `x-print.document` karena bukan data simulasi): identitas sesi, jumlah hadir, tabel mahasiswa (NIM, nama, kelompok, jam hadir / "Tidak hadir", cara presensi, kolom paraf), tabel catatan observasi, tanda tangan dosen pengampu.
- **Test** `tests/Feature/Ui/SessionMonitorPagesTest.php` (5 test): menu + daftar + tombol di halaman kelola; isi halaman pantau, jeda polling, saringan aliran, diam setelah 20 menit; observasi lewat layar + validasi + lembar penilaian + cetak + hapus; penolakan dosen lain/mahasiswa/laboran; kesiapan & rekap tanpa polling. Dicek di browser pada DB salinan (`silakes_uicheck`, sesi #1, Dosen Demo 1).

