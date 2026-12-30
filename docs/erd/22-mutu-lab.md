# 22 · Mutu laboratorium (Langkah 28)

> Rancangan pilar C "Pengelolaan Lab" bagian mutu: dokumen terkendali, 7 indikator monitoring, audit kelayakan, rencana tindak lanjut (RTL), dan survei kepuasan.
> Acuan: Panduan Standar Minimal Lab Adminkes **Bab IX** (9.1 indikator, 9.2 siklus evaluasi), **Lampiran 1** (checklist audit kelayakan), **Lampiran 4** (format RTL temuan), dan deck rancangan **hal. 15** (ruang kerja Kepala Lab: Indikator Mutu · Audit Kelayakan · RTL Temuan · Survei Kepuasan) + matriks peran hal. 4 ("Indikator, audit, dan RTL": Kepala Lab kelola, dosen & mahasiswa isi survei, laboran isi bukti).
> Keputusan user 30 Des 2026: dikerjakan setelah U-04, **semua keputusan = rekomendasi** (tanpa bertanya). Ini **bukan simulasi**: data lab sungguhan, jadi tanpa label simulasi dan tanpa ruang kerja.

## Gambaran singkat

| Menu (Kepala Lab) | Isi | Acuan |
|---|---|---|
| **Indikator Mutu Lab** (`/admin/mutu`) | 7 indikator Bab 9.1 per semester, **dihitung otomatis** dari data harian (dokumen, matriks alat, checklist, jadwal + logbook, pemeliharaan, survei, RTL), target bisa diubah, *Telusuri* sumber per indikator, **Tetapkan** angka semester (dibekukan), *Buat RTL* untuk indikator tidak tercapai, cetak | Bab 9.1, deck hal. 15 |
| **Audit Kelayakan** (`/admin/mutu/audit`) | Audit per semester dengan daftar periksa Lampiran 1 (aspek A–G dipecah per butir), status Sesuai/Belum/N/A + bukti objektif (teks + berkas), risiko & rekomendasi untuk butir Belum; **finalisasi → setiap butir Belum otomatis menjadi baris RTL**; cetak | Lampiran 1, Bab 9.2 butir 3 |
| **RTL Temuan** (`/admin/mutu/rtl`) | Kolom Lampiran 4 (temuan/kesenjangan, risiko/dampak, tindakan korektif, PIC, target waktu, bukti penyelesaian); dari audit, indikator, survei, pemeliharaan, atau manual; PIC mengisi bukti → Kepala Lab memverifikasi (selesai / kembalikan); cetak format Lampiran 4 | Lampiran 4, Bab 9.2 butir 4 |
| **Survei Kepuasan** (`/admin/mutu/survei`) | Survei per semester untuk mahasiswa dan/atau dosen, pertanyaan skala 1–5 + isian bebas (templat bawaan layanan lab), buka/tutup, hasil rata-rata per pertanyaan + tingkat respons + saran, **anonim** di laporan; *Buat RTL* dari pertanyaan dengan skor rendah; cetak | Bab 9.1 indikator 6, Bab 9.2 butir 2 |
| **Dokumen Terkendali** (`/admin/mutu/dokumen`) | Daftar kendali dokumen: kode, judul, jenis, revisi, tanggal berlaku, tanggal tinjau ulang, PIC, berkas PDF, tanda **dokumen pengelolaan wajib**, riwayat revisi; status berlaku/perlu ditinjau/dicabut | Bab 9.1 indikator 1 ("Daftar kendali dokumen"), Lampiran 1 aspek B & E |

Peran lain: **Laboran** melihat RTL yang ditugaskan kepadanya dan mengisi bukti (menu *RTL Temuan*), melihat dan mengunduh dokumen berlaku (menu *Dokumen Lab*). **Dosen & mahasiswa** mengisi survei yang sedang dibuka (menu *Survei Layanan Lab* + kartu di beranda).

## Pencocokan dengan teks acuan

| Teks acuan | Di SILAKES | Catatan |
|---|---|---|
| 9.1-1 Ketersediaan dokumen pengelolaan wajib · 100% dokumen yang ditetapkan · Daftar kendali dokumen | Dokumen bertanda *wajib* yang **berlaku** (sudah ada berkas, tanggal berlaku ≤ akhir periode, belum lewat tanggal tinjau ulang, tidak dicabut) ÷ semua dokumen wajib | Daftar dokumen wajib bawaan = tafsiran dari Lampiran 1 B & E + Bab 8.2 (lihat paket) |
| 9.1-2 Kesesuaian alat dengan kebutuhan praktikum prioritas · ≥ 80% · Matriks alat-CPMK | Kebutuhan = pasangan alat × skenario (isian "alat yang dibutuhkan" di wizard) untuk skenario yang punya sesi di semester itu; sesuai = alat **layak pakai** (baik/rusak ringan) dan jumlah ≥ jumlah dibutuhkan. Matriks alat × CPMK ditampilkan di *Telusuri* | Tafsiran: "prioritas" = skenario yang benar-benar dijadwalkan semester itu |
| 9.1-3 Kesiapan alat sebelum praktikum · ≥ 95% · Checklist kesiapan | Σ butir terpenuhi ÷ Σ butir diperiksa pada checklist kesiapan sesi semester itu; sesi terlaksana tanpa checklist kesiapan ditampilkan sebagai peringatan | |
| 9.1-4 Pelaksanaan praktikum sesuai jadwal · ≥ 90% · Jadwal dan logbook | Sesi yang jadwal selesainya sudah lewat; sesuai = sesi ditutup/dinilai **dan** punya logbook bertanggal sama dengan jadwal | |
| 9.1-5 Pemeliharaan terencana · 100% terlaksana atau ada alasan/RTL · Log pemeliharaan | Jadwal pemeliharaan yang jatuh tempo di semester itu (sampai hari ini): terlaksana = log dengan tanggal jatuh tempo itu; belum terlaksana tetapi punya RTL = dihitung memenuhi | Kolom baru `maintenance_logs.due_on` (jatuh tempo yang dipenuhi); log lama memakai tanggal pelaksanaan |
| 9.1-6 Evaluasi kepuasan pengguna · minimal 1 kali per semester · Survei dan laporan | Jumlah survei yang **ditutup dengan ≥ 1 respons** di semester itu, target ≥ 1; rata-rata kepuasan ikut ditampilkan | |
| 9.1-7 Tindak lanjut temuan audit · 100% temuan punya PIC dan target · RTL | RTL bersumber audit yang punya PIC **dan** target waktu ÷ semua RTL bersumber audit (butir Belum) | Baris RTL otomatis dari audit dibuat **tanpa PIC** agar Kepala Lab menetapkannya (deck: "Tanpa PIC – Tetapkan") |
| "Target ... diusulkan untuk ditetapkan Universitas Ivet" | Target per indikator bisa diubah Kepala Lab (riwayat tercatat jejak) | |
| 9.2 siklus evaluasi (monitoring → evaluasi semester → audit → tindakan korektif → tinjauan tahunan) | Indikator per semester + survei semester + audit + RTL; **tinjauan tahunan tidak dibuat** sebagai fitur (cukup laporan semester) | |
| Lampiran 1: aspek A–G, Sesuai / Belum / N/A, bukti objektif, risiko, rekomendasi, PIC, target | Butir per aspek = kalimat-kalimat di Lampiran 1 dipisah per titik koma (A 6, B 5, C 5, D 4, E 4, F 5, G 4 = **33 butir**); PIC & target diisi di RTL | |
| Lampiran 4: No, Temuan/Kesenjangan, Risiko/Dampak, Tindakan Korektif, PIC, Target Waktu, Bukti Penyelesaian | Kolom RTL sama persis; cetak RTL memakai urutan kolom ini | |
| Deck hal. 15: "Laporan semester ... bisa diunduh sekali klik" | Laporan semester Kepala Lab (Langkah 21) mendapat bagian **F. Mutu laboratorium** (7 indikator + audit + RTL + survei) dan lembar Excel baru | Tambahan dari deck |
| Deck: "Checklist audit digital ... bukti objektif (berkas/foto)" | Bukti per butir: teks + berkas PDF/JPG/PNG maks. 5 MB (disk privat) | |

## Tafsiran bawaan (bisa dikoreksi user)

1. **Hak akses**: Kepala Lab mengelola semuanya; Laboran = PIC RTL (isi bukti) + baca dokumen; dosen & mahasiswa = isi survei. PIC RTL boleh pengguna mana pun yang aktif (laboran, dosen, Kepala Lab).
2. **Periode** = semester akademik (`academic_terms`). Halaman indikator bawaan = semester aktif; angka semester yang sudah **ditetapkan** dibekukan di `lab_indicator_snapshots` (laporan memakai angka beku bila ada).
3. **Survei anonim**: Kepala Lab hanya melihat jumlah dan rata-rata + isian bebas tanpa nama; tabel respons menyimpan `user_id` hanya untuk mencegah isi dua kali.
4. **Dokumen**: satu baris per dokumen, revisi baru menggantikan berkas dan menaikkan nomor revisi (berkas lama tetap di riwayat). Tanggal tinjau ulang bawaan = 1 tahun setelah berlaku.
5. **RTL otomatis dari audit** saat audit difinalkan; dari indikator, survei, dan pemeliharaan lewat tombol *Buat RTL*. Status RTL: *Terbuka* → *Menunggu verifikasi* (bukti diisi) → *Selesai* (diverifikasi) atau kembali *Terbuka* dengan catatan.
6. Tanpa persetujuan berjenjang (Prodi/LPM) dan tanpa tanda tangan digital: cetakan menyediakan kolom tanda tangan.

## Rancangan tabel

| Tabel | Kolom utama |
|---|---|
| `controlled_documents` | code (unik, `DOK-LAB-001`), title, type (`policy` pedoman, `sk`, `job_description` uraian tugas, `sop`, `form`, `other`), revision, effective_on, review_on, owner_id → users, is_required, status (`active`, `withdrawn`), file_path, file_name, notes, softDeletes |
| `controlled_document_revisions` | controlled_document_id, revision, effective_on, file_path, file_name, change_note, uploaded_by |
| `lab_indicators` | code (`IML-1`…`IML-7`), name, target_value, target_operator (`gte`), unit_label (`%`/`kali`), source_text, position |
| `lab_indicator_snapshots` | lab_indicator_id, academic_term_id, numerator, denominator, result, target_value, outcome, details (JSON), set_by, set_at; unik indikator × semester |
| `lab_audits` | number (`AKL-2027-01`), academic_term_id, audited_on, auditor_name, auditor_id nullable, scope, conclusion, status (`draft`, `final`), finalized_at/by |
| `lab_audit_items` | lab_audit_id, aspect (A–G), position, item_text, status (`conforming`, `nonconforming`, `not_applicable`, null), evidence, risk, recommendation, file_path, file_name |
| `lab_action_plans` | number (`RTL-0001`), source_type (`audit_item`, `indicator`, `survey`, `maintenance_plan`, `manual`), source_id, source_label, finding, risk, corrective_action, pic_id nullable, due_on nullable, status (`open`, `awaiting_verification`, `done`), evidence, evidence_file_path/name, completed_at, verified_by/at, verify_note, academic_term_id |
| `lab_surveys` | title, academic_term_id, audience (`students`, `lecturers`, `both`), questions (JSON: key, text, type `scale`/`text`), opens_on, closes_on, status (`draft`, `open`, `closed`), closed_at |
| `lab_survey_responses` | lab_survey_id, user_id, answers (JSON), submitted_at; unik survei × pengguna |
| `maintenance_logs.due_on` | kolom baru, nullable |

## Paket bawaan (seeder, ikut `DatabaseSeeder`, hanya bila kosong)

- 7 indikator Bab 9.1 dengan target awal tabel Panduan.
- Daftar dokumen pengelolaan wajib (tanpa berkas, jadi indikator 1 mulai 0% sampai Kepala Lab mengunggah): Pedoman Standar Minimal Lab · SK Pengelola Lab · Uraian Tugas Pengelola · Tata Tertib Lab · SOP Peminjaman & Pengembalian Alat · SOP Pemeliharaan Alat · SOP Keselamatan & Prosedur Darurat · SOP Penggunaan Aplikasi & Perlindungan Data Simulasi (8 dokumen, tafsiran dari Lampiran 1 B, E, F dan Bab 8.2–8.3).
- Templat survei layanan lab (8 pertanyaan skala + 1 saran): kebersihan & kenyamanan ruang, kesiapan alat & komputer, kemudahan peminjaman, ketepatan jadwal, bantuan laboran, kemudahan aplikasi SILAKES, kejelasan tata tertib & keselamatan, kepuasan keseluruhan, saran.
- **Data demo** (`DemoReadySeeder`, bukan produksi): satu audit final semester aktif yang meniru deck (aspek E butir "Pedoman dan SOP tersedia" Belum → RTL tanpa PIC; aspek F "APAR..." Belum → RTL selesai), 6 dokumen berlaku + 2 belum, satu survei mahasiswa terbuka.

## Menyentuh modul lain

- `Navigation`: Kepala Lab + 5 menu, Laboran + *RTL Temuan* & *Dokumen Lab*, dosen & mahasiswa + *Survei Layanan Lab*.
- Beranda Kepala Lab: kartu ringkas 7 indikator; beranda Laboran: RTL saya; beranda dosen & mahasiswa: kartu survei terbuka.
- Pemeliharaan: `RecordMaintenance` mengisi `due_on`; halaman pemeliharaan menampilkan tombol *Buat RTL* untuk jadwal lewat tempo (Kepala Lab).
- Laporan semester (`SemesterReport`): bagian F + lembar Excel *Mutu lab*.
- `AGENT.md` §0, §2.9, §5.7, §10, §13.

## Catatan pembangunan 28-2 (backend, 30 Des 2026)

- **Tabel**: `controlled_documents` + `controlled_document_revisions`, `lab_indicators`, `lab_indicator_snapshots`, `lab_audits` (`AKL-0001`) + `lab_audit_items`, `lab_action_plans` (`RTL-0001`), `lab_surveys` + `lab_survey_responses` (unik survei × pengguna, `respondent_role`), kolom `maintenance_logs.due_on` (diisi `RecordMaintenance` dari `next_due_on` rencana).
- **Gate**: `manage-lab-quality` (Kepala Lab), `view-lab-documents` & `view-lab-actions` (Kepala Lab, laboran), `fill-lab-survey` (mahasiswa, dosen). Bukti RTL boleh diisi PIC-nya sendiri atau Kepala Lab.
- **Layanan** `app/Lab/Quality`: `LabIndicatorCalculator` (7 aturan; batas hitung = akhir semester atau hari ini), `LabIndicatorResult`, `LabSurveyResults` (rata-rata per pertanyaan, sebaran, saran tanpa nama, skor < 3,5 ditandai), `LabQualityDefaults` (indikator, 33 butir Lampiran 1, 8 dokumen wajib, templat survei 8 + saran), `LabActionSources`, `LabQualityNumbers`.
- **Action** `app/Actions/Lab/Quality`: dokumen (unggah = revisi baru, Rev. 0 pertama, tinjau ulang bawaan +12 bulan; cabut beralasan), target indikator, tetapkan/buka penetapan semester, audit (buat dengan 33 butir, nilai butir: bukti wajib, Belum wajib risiko + rekomendasi; final: semua butir + kesimpulan, Belum → RTL tanpa PIC), RTL (buat/ubah: PIC + target wajib, target tidak sebelum hari ini; bukti → menunggu verifikasi; verifikasi selesai / kembalikan dengan catatan), survei (draf 3–15 pertanyaan skala + saran otomatis, buka, tutup, hapus draf, isi sekali oleh sasaran).
- **Tafsiran hitung**: IML-2 memakai kondisi alat **saat ini** (riwayat kondisi tidak disimpan); IML-5 rencana yang sudah dicatat tetapi jatuh tempo berikutnya juga lewat dihitung lagi sebagai jatuh tempo baru; IML-7 tanpa temuan audit = *Tidak berlaku*.
- **Seeder**: `LabQualitySeeder` di `DatabaseSeeder` (7 indikator + 8 dokumen wajib tanpa berkas, hanya bila kosong); `LabQualityDemoSeeder` dari `DemoReadySeeder` (6 dokumen berlaku, AKL final dengan E1 & F1 Belum, RTL F1 selesai, survei mahasiswa dibuka).

## Catatan pembangunan 28-3 (tampilan, 30 Des 2026)

- **28-3a**: *Indikator Mutu Lab* (`/admin/mutu`: pilih semester, 7 baris dengan target/capaian/pembilang-penyebut/status + peringatan, panel **Telusuri** per indikator dengan kolom sumber, ubah target, *Tetapkan capaian semester* / *Buka penetapan* beralasan, *Buat RTL* untuk indikator tidak tercapai, cetak), *Dokumen Terkendali* (`/admin/mutu/dokumen`: kartu dokumen wajib berlaku, saringan keadaan, unggah PDF = revisi baru, riwayat revisi, cabut/berlakukan kembali, cetak daftar kendali; laboran membaca **Dokumen Lab** `/lab/dokumen`, hanya dokumen berlaku yang punya berkas), *RTL Temuan* (`/admin/mutu/rtl`: kolom Lampiran 4, saringan status/asal/cari, tetapkan PIC & target, verifikasi terima/kembalikan, cetak Lampiran 4; laboran **RTL Saya** `/lab/rtl` hanya RTL miliknya + catat bukti). Berkas privat lewat `LabQualityFileController` (dokumen & revisi: Kepala Lab + laboran; bukti audit: Kepala Lab; bukti RTL: Kepala Lab atau PIC).
- **28-3b**: *Audit Kelayakan* (`/admin/mutu/audit` daftar + susun; detail per aspek A–G, jendela nilai butir Sesuai/Belum/N/A + bukti + berkas, risiko & rekomendasi wajib untuk Belum, finalkan dengan kesimpulan → RTL, tautan RTL per butir, cetak format Lampiran 1 dengan kolom tanda tangan), *Survei Kepuasan* (`/admin/mutu/survei` daftar + susun dengan pertanyaan bawaan; detail: pratinjau draf, buka/tutup/hapus, rekap anonim rata-rata + sebaran 1–5 + saran diurutkan alfabet agar urutan pengisian tidak terlihat, *Buat RTL* untuk pertanyaan < 3,5, cetak rekap), **Survei Layanan Lab** untuk mahasiswa (`/mahasiswa/survei`) dan dosen (`/dosen/survei`) dengan kartu ajakan di beranda (`<x-lab.survey-invite>`) hanya bila ada survei yang belum diisi.
- Beranda Kepala Lab: kartu *Mutu laboratorium* (`LabQualitySummary`); beranda Laboran: tugas *RTL temuan mutu ditugaskan kepada Anda*; halaman Pemeliharaan versi Kepala Lab: *Buat RTL* untuk rencana terlambat (atau nomor RTL yang sudah ada).
- Laporan semester bagian **F. Mutu laboratorium** (`LabQualityTermReport`: indikator, audit, RTL, survei, dokumen wajib) di layar, cetak, dan lembar Excel *Mutu lab*. Angka indikator di semua tempat dibaca dari satu kelas `LabIndicatorBoard` (beku bila semester ditetapkan).
- Tambahan kecil: tanggal berlaku dokumen demo tidak boleh di masa depan (`min(hari ini, awal semester)`).

## Yang sengaja tidak dibuat

- Tinjauan tahunan sebagai fitur terpisah, persetujuan berjenjang Prodi/LPM, tanda tangan digital.
- Survei dengan logika bercabang atau untuk pengguna luar (tanpa akun).
- Indikator di luar 7 indikator Bab 9.1 (tambah indikator tidak disediakan; target bisa diubah).
