# 16 · Cadangan & Pemulihan (Langkah 20)

> Status: **selesai** (20-1 rancangan, 20-2 backend, 20-3 tampilan + panduan hosting). Keputusan diambil dengan opsi rekomendasi secara otomatis (arahan user 29 Des 2026: Tahap 2 diselesaikan tanpa bertanya, semua keputusan ditulis di dokumen).

## Teks acuan

| Sumber | Teks | Di SILAKES |
|---|---|---|
| Dokumen Bu Arum, komponen bersama | "**Cadangan dan pemulihan** — Cadangkan basis data dan dokumen. Uji pemulihan pada ruang uji sebelum data cadangan dipakai untuk memulihkan sesi praktik. Keluaran: Cadangan dan catatan uji pemulihan." | (1) **Cadangan** = satu berkas zip berisi seluruh basis data + dokumen unggahan. (2) **Uji pemulihan pada ruang uji** = isi cadangan dipulihkan ke basis data uji terpisah, lalu dicocokkan tabel per tabel, relasi, dan berkasnya → **catatan uji pemulihan** (bisa dicetak). (3) **Memulihkan sesi praktik** = data ruang simulasi sebuah sesi dipulihkan dari cadangan, **hanya bila cadangan itu lulus uji pemulihan**. |
| Dokumen Bu Arum, uji penerimaan lintas unit | "Cadangan dapat dipulihkan pada ruang uji." | Feature test: buat cadangan → uji pemulihan lulus (jumlah baris tiap tabel sama, relasi utuh, checksum berkas cocok) → pulihkan satu ruang simulasi → data kembali seperti saat dicadangkan. |
| Dokumen Bu Arum, paket data praktik | "pengaturan ulang per sesi oleh dosen setelah salinan hasil praktik disimpan" | Pemulihan ruang simulasi mengikuti aturan yang sama: data ruang saat ini **diarsipkan dulu** (arsip reset yang sudah ada) sebelum diganti isi cadangan. |
| AGENT.md §3, §10 | "Backup: spatie/laravel-backup (Tahap 2)"; Tahap 2: "cadangan & uji pemulihan" | Lihat *Keputusan 1* (format sendiri, bukan spatie). |

## Isi berkas cadangan

`storage/app/private/backups/silakes-cadangan-YYYYMMDD-HHMMSS.zip`:

| Bagian | Isi |
|---|---|
| `LABEL.txt` | `DATA SIMULASI – BUKAN DATA PASIEN NYATA` + keterangan berkas (aplikasi, waktu, pembuat). |
| `manifest.json` | versi format, nama aplikasi, label simulasi, waktu, pembuat, jenis (manual/terjadwal), driver basis data asal, **migrasi terakhir** + daftar migrasi, per tabel: jumlah baris + SHA-256 berkasnya, per berkas dokumen: disk, jalur, ukuran, SHA-256. |
| `database/{tabel}.jsonl` | satu baris JSON per baris tabel (nilai mentah dari basis data), semua tabel aplikasi. |
| `files/{disk}/{jalur}` | dokumen di disk `local` (privat: lampiran RME, dokumen pengadaan alat, arsip reset, impor) dan `public` (foto inventaris, foto kerusakan, gambar tampilan). |

Tidak ikut dicadangkan: tabel sementara (`sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`), tabel `migrations` (dicatat di manifest), tabel catatan cadangan itu sendiri (`backups`, `restore_tests`, `workspace_restores`), folder `backups/`, `restore-tests/`, dan `livewire-tmp/`.

## Uji pemulihan pada ruang uji

1. **Ruang uji** = basis data SQLite baru di `storage/app/private/restore-tests/uji-{id}.sqlite` (terpisah total dari basis data aplikasi), dibuat dengan menjalankan semua migrasi.
2. Setiap `database/*.jsonl` dimasukkan ke ruang uji (kolom yang tidak ada di skema sekarang dilewati dan dicatat).
3. Pemeriksaan:
   - **K-1 Kecocokan versi**: semua migrasi di cadangan dikenal aplikasi sekarang.
   - **K-2 Utuh berkas**: SHA-256 setiap `*.jsonl` sama dengan manifest.
   - **K-3 Jumlah baris**: jumlah baris tiap tabel di ruang uji = manifest.
   - **K-4 Relasi**: tidak ada pelanggaran kunci asing (`PRAGMA foreign_key_check`).
   - **K-5 Dokumen**: setiap berkas diekstrak ke ruang uji dan SHA-256-nya sama dengan manifest.
   - **K-6 Data praktik**: ringkasan yang bisa dibaca manusia — jumlah sesi, ruang simulasi, pasien, kunjungan di ruang uji sama dengan di cadangan.
4. Hasil (lulus/gagal, waktu, durasi, rincian per tabel & berkas, catatan petugas) disimpan di `restore_tests` = **catatan uji pemulihan**, bisa dicetak. Berkas ruang uji dihapus setelah selesai (ringkasannya tetap).

## Memulihkan sesi praktik

- Hanya dari cadangan yang **uji pemulihan terakhirnya lulus**.
- Dipilih per **ruang simulasi** (kelompok) dari daftar sesi yang ada di cadangan. Ruang harus masih ada di aplikasi (id sama).
- Langkah (action `RestoreWorkspaceFromBackup`, satu transaksi): alasan wajib → **arsip data ruang saat ini** (format arsip reset, `reset_count` +1) → kosongkan data ruang (`WorkspaceData::wipe` + progres langkah) → masukkan baris ruang itu dari cadangan untuk semua tabel `SimTables` + `step_progress` (urut induk → turunan, kolom disesuaikan skema sekarang) → `seeded_at` ruang dikembalikan ke nilai saat dicadangkan → lampiran RME yang berkasnya hilang dipulihkan dari zip → jejak `workspace_restored` (log `sim`) + baris `workspace_restores`.
- Pengumpulan & nilai **tidak** diubah (bukan data ruang). Ruang yang hasilnya sudah dinilai ditolak (sama dengan aturan reset).

## Pemulihan penuh (darurat server)

Perintah `php artisan silakes:restore {berkas} --force` untuk pengelola server: `migrate:fresh` lalu memasukkan seluruh isi cadangan dan menyalin dokumen kembali. Tidak ada tombolnya di aplikasi (terlalu berisiko). Wajib `--force`; tanpa itu hanya menampilkan ringkasan isi cadangan.

## Jadwal & penyimpanan

- `php artisan silakes:backup` (manual/terjadwal) dijadwalkan **setiap hari pukul 01.00** (`routes/console.php`); di hosting butuh cron `schedule:run` (panduan `docs/hosting.md`).
- Cadangan terjadwal disimpan **14 terbaru**; cadangan manual tidak dihapus otomatis.
- `php artisan silakes:backup:test {id?}` menjalankan uji pemulihan dari terminal (cadangan besar / batas waktu hosting).
- Panduan mengingatkan: cadangan di server yang sama tidak melindungi dari kerusakan server → unduh berkala.

## Tabel baru

`backups`: id, file_name, path, size_bytes, kind (`manual`|`scheduled`), status (`completed`|`failed`), tables_count, rows_count, files_count, manifest (json ringkas: per tabel jumlah baris, migrasi terakhir), error (text, nullable), created_by (nullable), timestamps.

`restore_tests`: id, backup_id (FK cascade), status (`passed`|`failed`), checks (json: K-1–K-6 lulus/gagal + rincian), tables (json: tabel → diharapkan, dipulihkan), duration_ms, notes (nullable), tested_by (nullable), timestamps.

`workspace_restores`: id, backup_id (nullable, null on delete) + backup_file_name, restore_test_id (nullable, null on delete), sim_workspace_id (FK cascade), sim_workspace_archive_id (nullable), rows_restored, reason, restored_by, timestamps.

## Hak akses

**Kepala Lab** (admin sistem, AGENT.md §4.1) saja: menu **Cadangan & Pemulihan** (`/admin/cadangan`), buat/unduh/hapus cadangan, uji pemulihan, cetak catatan uji, pulihkan ruang simulasi. Dosen melihat hasilnya di ruang (arsip bertambah, jejak "dipulihkan dari cadangan").

## Keputusan (rekomendasi, otomatis)

1. **Format cadangan sendiri (zip berisi JSON per tabel + dokumen), bukan `spatie/laravel-backup`.** Spatie memakai program `mysqldump` yang belum tentu tersedia di hosting bersama, dan hasilnya (berkas SQL) tidak bisa diuji-pulihkan oleh aplikasi ke ruang uji tanpa alat basis data. Format sendiri bisa dipulihkan dari MariaDB ke SQLite (ruang uji) dan diuji otomatis. AGENT.md §3 diperbarui.
2. **Ruang uji = basis data SQLite terpisah** (bukan ruang simulasi mahasiswa), agar uji pemulihan mencakup seluruh basis data dan tidak menyentuh data aplikasi.
3. **Pemulihan sesi praktik per ruang simulasi**, wajib arsip dulu dan wajib cadangan lulus uji.
4. **Pemulihan penuh hanya lewat terminal** dengan `--force`.
5. **Jadwal harian 01.00, simpan 14 cadangan terjadwal.**

## Tambahan di luar teks (disebut terang-terangan)

- Cetak **catatan uji pemulihan**, riwayat pemulihan ruang, perintah terminal `silakes:backup`, `silakes:backup:test`, `silakes:restore`, dan jadwal otomatis.
- Pemeriksaan `silakes:install --check` menambah peringatan bila `pdo_sqlite` (untuk ruang uji) tidak ada.

## Yang sengaja tidak dibuat

- Unggah cadangan ke penyimpanan awan / surel otomatis.
- Tombol pemulihan penuh di aplikasi.
- Enkripsi berkas cadangan (berkas hanya bisa diunduh Kepala Lab; disarankan disimpan di tempat aman).

## Rencana sub-langkah

| Langkah | Isi |
|---|---|
| **20-2** backend | migrasi 3 tabel, model + enum, `BackupWriter`, `BackupReader`, `RestoreTester` (ruang uji SQLite, K-1–K-6), `BackupImporter`, action `CreateBackup`, `RunRestoreTest`, `RestoreWorkspaceFromBackup`, `DeleteBackup`, perintah `silakes:backup`, `silakes:backup:test`, `silakes:restore`, jadwal, test uji penerimaan |
| **20-3** tampilan | menu Kepala Lab **Cadangan & Pemulihan** (daftar, detail + hasil uji, pulihkan ruang), unduh, cetak catatan uji, panduan hosting (cron), test & cek browser |

## Catatan pembangunan 20-2 (backend)

- **Kode**: `app/Backup` (`BackupFormat` aturan format & tabel/folder yang dikecualikan, `RowCodec` satu baris JSON per baris tabel dengan nilai biner sebagai base64, `BackupWriter`, `BackupArchive` pembaca zip bertahap, `TableInserter`, `BackupImporter`, `RestoreTester`, `BackupRegistry`), action `app/Actions/Backup` (`CreateBackup`, `RunRestoreTest`, `RestoreWorkspaceFromBackup`, `DeleteBackup`), model `Backup`, `RestoreTest`, `WorkspaceRestore`, enum `BackupKind`, `BackupStatus`, `RestoreTestStatus`, Gate `manage-backups` (Kepala Lab), perintah `silakes:backup [--scheduled]`, `silakes:backup:test [id]`, `silakes:restore {berkas} [--force]`, jadwal harian 01.00 (`routes/console.php`, `withoutOverlapping`).
- **Kolom terhitung (generated)**, mis. `sim_bed_occupancies.active_bed_id` (penjaga satu tempat tidur satu episode aktif), tetap ikut tertulis di cadangan tetapi **dilewati saat dipulihkan** karena dihitung ulang oleh basis data. Ditemukan saat uji pertama dengan data MariaDB sungguhan.
- **Ruang uji** dimigrasikan dengan `migrate --database=silakes_restore_test` (semua migrasi aplikasi), kunci asing dimatikan saat memasukkan data lalu diperiksa dengan `PRAGMA foreign_key_check` (K-4), jurnal di memori agar cepat. Berkas ruang uji dan dokumen yang diekstrak dihapus sesudahnya; bila ada langkah yang berhenti, pemeriksaan yang belum sempat dijalankan ditandai gagal beserta pesannya.
- **Pemulihan ruang simulasi** memakai urutan `SimTables` (induk → turunan) dan urut id, **dengan kunci asing tetap aktif**: bila data cadangan merujuk akun/langkah skenario yang sudah dihapus, pemulihan dibatalkan seluruhnya dengan pesan jelas (data ruang tidak berubah, arsip yang sempat dibuat dihapus). Ruang dicocokkan dengan id + sesi + pemilik; ruang yang belum berisi data saat dicadangkan ditolak. `reset_count` bertambah satu (pemulihan = penggantian data seperti reset), arsip disimpan dengan nama `pulih-NN-…`; arsip reset kini lewat kelas bersama `WorkspaceArchiver`.
- **Jejak percobaan**: `seeded_at` dikembalikan ke nilai saat dicadangkan (kunci jawaban SDM/Puskesmas/keuangan memakai tanggal muat), dan tindakan **sesudah** cadangan dibuat sampai saat pemulihan tidak lagi dihitung sebagai percobaan berjalan (`SimWorkspace::discardedWindows()`, dipakai `WorkSummary::currentAttempt()` dan Pantau Sesi; tindakan pada detik yang sama dengan pembuatan cadangan dianggap ikut tercadang). Catatan `workspace_restored` dikecualikan seperti `workspace_reset`.
- **Pemulihan penuh** (`silakes:restore --force`) memeriksa versi migrasi lebih dulu, **menjalankan uji pemulihan otomatis** dan berhenti bila gagal, baru `migrate:fresh` → masukkan data (kunci asing dimatikan) → salin dokumen → daftarkan ulang berkas di folder cadangan (`BackupRegistry::sync`) + simpan catatan ujinya. Tanpa `--force` hanya menampilkan isi.
- **Berkas di folder** `storage/app/private/backups` yang belum tercatat (mis. sesudah pemulihan penuh atau disalin manual dari server lama) didaftarkan otomatis (tambahan, disebut di sini).
- **Windows**: nama berkas yang baru dihapus kadang masih terkunci sesaat; penulis mencoba ulang lalu memakai akhiran `-2`/`-3`.
- **Dicoba dengan data sungguhan** (MariaDB dev, 141 tabel, 12.393 baris, 10 dokumen): cadangan ±3 detik (506 KB), uji pemulihan lulus K-1–K-6 dalam ±0,7 detik. Di DB salinan `silakes_uicheck`: pemulihan penuh `--force` mengembalikan 5 pasien yang sengaja dihapus (270 → 275, ±25 detik), pemulihan ruang #17 mengembalikan 2 pasien terhapus (148 baris).
- `silakes:install --check` memberi peringatan bila `pdo_sqlite` tidak aktif (uji pemulihan tidak bisa jalan, aplikasi tetap jalan).
- **Test** `tests/Feature/Backup/BackupRestoreTest.php` (5 test): uji penerimaan "cadangan dapat dipulihkan pada ruang uji"; isi cadangan diubah → K-2/K-3/K-5 gagal dan cadangan tidak bisa dipakai; pemulihan ruang dengan arsip lebih dulu, ruang lain tidak tersentuh, penomoran & tanggal muat kembali, jejak percobaan; penolakan (bukan Kepala Lab, alasan kosong, ruang tidak ada di cadangan, sudah dinilai); perintah terminal + simpan 14 cadangan terjadwal + pendaftaran berkas + jadwal 01.00.

## Catatan pembangunan 20-3 (tampilan)

- **Menu Kepala Lab "Cadangan & Pemulihan"** (`/admin/cadangan`, `BackupIndex`): teks Bu Arum sebagai keterangan halaman; tombol **Buat cadangan sekarang**; kartu angka (cadangan tersimpan + total ukuran, cadangan terakhir, uji pemulihan terakhir, jadwal otomatis 01.00); kotak alur tiga langkah (cadangkan → uji pemulihan pada ruang uji → pulihkan sesi praktik) + pengingat mengunduh berkala; daftar cadangan (jenis, pembuat atau "Jadwal otomatis"/"Lewat terminal", isi, ukuran, status uji); riwayat pemulihan sesi praktik. Saat dibuka, berkas zip di folder yang belum tercatat ikut didaftarkan.
- **Detail cadangan** (`/admin/cadangan/{id}`, `BackupShow`): isi cadangan + ringkasan data praktik; **Uji pemulihan** (modal dengan catatan uji opsional) → hasil K-1–K-6 dengan rincian yang bisa dibuka (otomatis terbuka bila gagal), riwayat uji; **Pulihkan sesi praktik**: ruang simulasi di cadangan dikelompokkan per sesi beserta keadaannya di aplikasi sekarang (bisa dipulihkan / sudah tidak ada / sesi berbeda / belum berisi data / sudah dinilai), tombol **Pulihkan** aktif hanya bila uji terakhir lulus, modal menjelaskan arsip lebih dulu + alasan wajib; pemulihan dari cadangan ini; **Unduh** (tercatat di jejak `app`) dan **Hapus** (konfirmasi).
- **Cetak catatan uji pemulihan** (`/admin/cadangan/uji/{id}/cetak`, `x-print.document` + label simulasi karena berkas berisi data simulasi): identitas berkas, ruang uji, waktu & penguji, hasil, tabel pemeriksaan K-1–K-6 dengan rincian, tabel jumlah baris per tabel (di cadangan vs di ruang uji), tanda tangan Kepala Laboratorium.
- **Produksi**: `migrate:fresh` diblokir di server (`DB::prohibitDestructiveCommands`), jadi `silakes:restore --force` menghapus tabel dengan `Schema::dropAllTables()` lalu `migrate`, dan berhenti dengan pesan jelas bila migrasi gagal. Dicoba dengan `APP_ENV=production` pada DB salinan: lulus.
- **Panduan hosting** (`docs/hosting.md`): cron `schedule:run` tiap menit untuk cadangan otomatis, menu & perintah terminal, pemulihan penuh, `pdo_sqlite`, dua baris tabel kendala.
- **Test** `tests/Feature/Ui/BackupPagesTest.php` (5 test): menu + halaman + buat cadangan dari layar; uji pemulihan dari layar + cetak + unduh; pulihkan ruang dari layar (alasan wajib, riwayat); hapus + berkas dari folder terdaftar; dosen, laboran, mahasiswa ditolak (403). Dicek di browser pada DB salinan (Kepala Lab Demo).

