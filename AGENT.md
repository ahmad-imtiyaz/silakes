# AGENT.md — SILAKES (Sistem Informasi Laboratorium Administrasi Kesehatan)

> Panduan kerja untuk Claude/agen AI yang akan membangun web ini.
> Baca seluruh file ini sebelum menulis kode. Bila ada konflik, urutan prioritasnya: instruksi user > AGENT.md > kebiasaan umum.

## 0. Status proyek

- **Tahap saat ini: DESAIN & PERSETUJUAN DOSEN.** Jangan mulai build (jangan `laravel new`, jangan generate kode) sampai user menyatakan rancangan disetujui dan meminta build dimulai.
- Rancangan visual dan penjelasan fitur untuk dosen: `docs/Rancangan-Desain-SILAKES.pdf` (sumber HTML: `docs/deck/rancangan.html`). File HTML ini adalah **acuan visual utama**: warna, tipografi, layout, dan isi tiap halaman harus mengikutinya.
- Dokumen acuan isi: `Panduan Standar Minimal Laboratorium Administrasi Kesehatan Universitas Ivet.pdf` (Prodi S1 Administrasi Kesehatan, FIKES Universitas Ivet, 2024). Rujukan bab/lampiran di bawah mengacu ke dokumen ini.
- Referensi gaya: https://simrscendana.id/ (SIMRS komersial dengan nuansa biru-putih).
- "SILAKES" masih **nama kerja**. Simpan nama aplikasi di `config('app.name')` agar mudah diganti.
- Setelah masukan dosen masuk, perbarui bagian **§13 Keputusan terbuka** sebelum build.

## 1. Ringkasan produk

Web pembelajaran dan pengelolaan **laboratorium simulasi** Prodi Administrasi Kesehatan. Lab ini **bukan klinik**: tidak ada pelayanan, diagnosis, atau tindakan medis nyata (Bab I 1.4, Bab 8.4). Ada tiga pilar:

| Pilar | Isi | Acuan |
|---|---|---|
| A. Simulasi Praktik | Mini-aplikasi untuk 6 unit praktik (U-01 s.d. U-06) dengan data fiktif | Bab II 2.3, Bab IV |
| B. Pembelajaran Praktikum | Kelas, skenario, bank data simulasi, sesi, presensi, pengumpulan, rubrik, nilai | Bab VI |
| C. Pengelolaan Lab | Jadwal/booking, inventaris, peminjaman, pemeliharaan, kerusakan, logbook, checklist, indikator, audit, RTL | Bab VII 7.3, Bab IX, Lampiran 1–4 |

### Enam unit praktik

| Kode | Unit | Fitur simulasi |
|---|---|---|
| U-01 | Administrasi Pelayanan Kesehatan / Mini Klinik | Pendaftaran pasien baru/lama, rawat jalan/inap, verifikasi kepesertaan JKN (tiruan), antrean poli + papan panggil, admission & info kamar, cetak bukti |
| U-02 | Rekam Medis & Informasi Kesehatan | RME sederhana (formulir), penomoran RM, indeks pasien, tracer/peminjaman berkas, kode diagnosis latihan, hak akses/kerahasiaan |
| U-03 | Sistem Informasi Manajemen Kesehatan | Dashboard kunjungan, BOR/LOS/BTO/TOI, 10 besar penyakit, olah data & ekspor, laporan rutin latihan (RL/SIMPUS) |
| U-04 | Manajemen Mutu & Keselamatan Pasien | Laporan insiden (KTD/KNC/KTC/KPC/sentinel), grading matriks risiko, RCA (fishbone + 5 Why), FMEA (RPN = S×O×D), indikator mutu, RTL |
| U-05 | Manajemen SDM, Keuangan & Logistik | WISN/beban kerja, jadwal dinas, anggaran & unit cost, kartu stok, pengadaan, stok opname, telaah klaim BPJS (tiruan) |
| U-06 | Manajemen Puskesmas & Program Kesehatan | Register program (KIA, imunisasi, dll.), RUK/RPK latihan, profil wilayah, evaluasi & pelaporan program |

### Pemetaan mata kuliah ke unit (Bab 6.3), untuk data seed

Manajemen Rumah Sakit → U-01, U-04, U-05 · Administrasi Pelayanan Kesehatan → U-01 · Manajemen Rekam Medis → U-02 · Sistem Informasi Kesehatan → U-03 · Manajemen Mutu Pelayanan Kesehatan → U-04 · Manajemen SDM Kesehatan → U-05 · Manajemen Keuangan/Pembiayaan Kesehatan → U-05 · Manajemen Logistik Kesehatan → U-05 · Manajemen Puskesmas → U-06 · Perencanaan dan Evaluasi Program Kesehatan → U-03, U-06 · Statistik/Epidemiologi Kesehatan → U-03, U-06 · Kebijakan Kesehatan → U-04, U-06

## 2. Aturan wajib (non-negotiable)

1. **Hanya data fiktif.** Seluruh data simulasi dibuat oleh seeder/generator (Faker `id_ID`) atau impor yang sudah divalidasi. NIK, no. kartu JKN, dan no. RM fiktif harus memakai pola yang jelas tidak valid (mis. NIK berawalan `9999` atau segmen `0000`; no. RM berawalan `SIM-`). Saat impor, tolak/peringatkan nilai yang tampak seperti NIK asli (16 digit dengan kode wilayah valid).
2. **Label simulasi.** Setiap layar di layout simulasi, setiap dokumen cetak/PDF, dan setiap ekspor Excel dari data simulasi wajib memuat teks persis: `DATA SIMULASI – BUKAN DATA PASIEN NYATA` (Bab 8.3 butir 3). Implementasikan sebagai komponen `<x-sim.banner />` di layout, bukan per halaman.
3. **Tidak ada fitur klinis.** Jangan membuat fitur diagnosis, resep, atau tindakan medis. Kode diagnosis di U-02 hanya untuk latihan pengodean administratif.
4. **Tidak ada integrasi produksi.** "Bridging" BPJS/SATUSEHAT/INA-CBG hanya tiruan lokal (respons palsu deterministik). Jangan memanggil API eksternal sungguhan.
5. **Akses berbasis peran.** Setiap route dilindungi middleware peran dan setiap model domain punya Policy. Mahasiswa hanya bisa mengakses sesi, kelompok, dan workspace miliknya.
6. **Bahasa.** Teks UI dalam Bahasa Indonesia yang baku dan sopan. Kode (nama kelas, tabel, kolom, variabel) dalam bahasa Inggris. Format tanggal `d M Y`, zona waktu `Asia/Jakarta`, locale `id`.
7. **Tanpa React.** Frontend memakai Blade + Livewire + Alpine.js + Tailwind CSS.

## 3. Stack teknis

| Lapisan | Pilihan |
|---|---|
| Framework | Laravel 13 (PHP ≥ 8.3; mesin dev: PHP 8.5, Composer 2.9) |
| UI reaktif | Livewire (versi stabil terbaru yang kompatibel Laravel 13) + Alpine.js |
| Styling | Tailwind CSS (v4, via Vite) |
| Database | MySQL/MariaDB (dev: MariaDB 10.4 via XAMPP); test: SQLite in-memory |
| Auth | Starter kit Livewire bawaan Laravel (login, reset password). **Registrasi publik dimatikan**: akun dibuat admin atau diimpor |
| Role/permission | `spatie/laravel-permission` |
| Audit trail | `spatie/laravel-activitylog` (nilai, inventaris, RTL) |
| PDF | `barryvdh/laravel-dompdf` |
| Excel | `maatwebsite/excel` (atau `openspout/openspout` bila lebih ringan) |
| Grafik | Chart.js via Alpine (dashboard), SVG langsung untuk fishbone/matriks risiko |
| Test | Pest |
| Node | v24 (dev) |

Jika starter kit Livewire memasang Flux UI, komponen gratisnya boleh dipakai selama tampilannya disesuaikan dengan token desain di §8. Bila bentrok, utamakan komponen Blade sendiri.

### Setup awal (saat build dimulai)

Folder root sudah berisi `AGENT.md`, `docs/`, dan PDF panduan. Buat proyek di folder sementara lalu pindahkan isinya ke root tanpa menimpa file yang sudah ada. Salin juga `AGENT.md` ke `CLAUDE.md` (atau tambahkan `CLAUDE.md` berisi `@AGENT.md`) agar Claude Code memuatnya otomatis.

## 4. Peran & hak akses

Peran (slug): `kepala_lab` (termasuk admin sistem), `dosen`, `mahasiswa`, `laboran`. Satu user boleh memegang lebih dari satu peran. Bila punya beberapa peran, tampilkan pemilih "Masuk sebagai" di topbar.

| Fitur | kepala_lab | dosen | mahasiswa | laboran |
|---|---|---|---|---|
| Pengguna & data induk (unit, MK, CPMK, semester, ruang) | kelola | lihat | – | lihat |
| Kelas, skenario, bank data simulasi | lihat | kelola (miliknya) | kerjakan | – |
| Sesi praktikum & pantau sesi | lihat | kelola | ikut | lihat (kesiapan) |
| Penilaian & rekap | rekap | kelola | nilai sendiri | – |
| Jadwal & booking | lihat/setujui | ajukan | – | kelola/setujui |
| Inventaris, pemeliharaan, kerusakan | lihat | lapor kerusakan | lapor kerusakan, ajukan pinjam | kelola |
| Peminjaman alat | lihat | ajukan | ajukan | kelola |
| Logbook & checklist | lihat | lihat | – | kelola |
| Indikator, audit, RTL, survei | kelola | isi survei | isi survei | isi bukti RTL |

Login memakai **NIM** (mahasiswa), **NIDN** (dosen), atau email (semua peran) + kata sandi. Terapkan rate limit pada login.

## 5. Model domain (rancangan tabel)

Nama tabel dalam bahasa Inggris. Semua tabel memakai `id`, `timestamps`; tambahkan `softDeletes` pada data master.

### 5.1 Data induk & akademik
- `users`: name, email (unique), nim (nullable, unique), nidn (nullable, unique), password, is_active, last_login_at
- `units`: code (`U-01`…), name, focus, description, color (opsional)
- `courses`: code, name, credits · pivot `course_unit`
- `cpmks`: course_id, code, description
- `academic_terms`: name (mis. "Genap 2026/2027"), starts_on, ends_on, is_active
- `rooms`: name, zone, capacity, area_m2, notes (Bab 3.2: 2,5 m²/mahasiswa; validasi kapasitas booking)
- `practicum_classes`: course_id, academic_term_id, lecturer_id (users), name (rombel, mis. "4A") · pivot `practicum_class_student`
- `groups`: practicum_class_id, name · pivot `group_user`

### 5.2 Skenario & sesi (Bab 6.2)
- `scenarios`: owner_id, course_id, unit_id, title, objective, briefing (rich text), mode (`individual`|`group`), duration_minutes, type (`practicum`|`exam`), status (`draft`|`published`), rubric_id, sim_dataset_id
- pivot `cpmk_scenario`; `scenario_steps` (scenario_id, position, instruction, auto_check_key nullable); `scenario_attachments` (file); pivot `inventory_item_scenario` (alat yang dibutuhkan, untuk indikator 2)
- `practicum_sessions`: scenario_id, practicum_class_id, room_id, starts_at, ends_at, status (`planned`|`ready`|`running`|`closed`|`evaluated`), attendance_code
- `attendances`: practicum_session_id, user_id, checked_in_at, method (`code`|`qr`|`manual`)
- `sim_workspaces`: practicum_session_id, owner_type (`user`|`group`), owner_id, seeded_at, reset_count. **Inilah sandbox**: semua tabel simulasi menunjuk ke workspace.
- `submissions`: sim_workspace_id, status (`in_progress`|`submitted`|`graded`), submitted_at, reflection, final_score, feedback, graded_by, graded_at
- `step_progress`: sim_workspace_id, scenario_step_id, done_at, done_by

### 5.3 Rubrik & nilai (Bab 6.4)
- `rubrics`: owner_id, name, is_template · `rubric_criteria`: rubric_id, name, weight (persen; total harus 100) · `rubric_levels`: rubric_criterion_id, score (1–4), descriptor
- `assessment_scores`: submission_id, rubric_criterion_id, score
- `member_score_adjustments`: submission_id, user_id, adjusted_score, reason
- Nilai akhir = Σ (score / max_score × weight). Contoh di deck: 3/4×30 + 2/4×30 + 4/4×20 + 4/4×20 = **77,5**. Tulis test untuk rumus ini.

### 5.4 Bank data simulasi
- `sim_datasets`: unit_id, owner_id, name, source (`package`|`generated`|`imported`), payload (JSON: daftar entitas awal), traps (JSON: kesalahan sengaja untuk umpan balik otomatis)
- Saat sesi dimulai atau di-reset, `SimWorkspaceSeeder` menyalin payload dataset ke tabel simulasi milik workspace.

### 5.5 Tabel simulasi per unit (semua punya `sim_workspace_id` + global scope `WorkspaceScope`)
- **U-01**: `sim_patients` (rm_number, name, nik, birth_date, sex, address, payer, jkn_number), `sim_registrations` (patient, visit_type `outpatient|inpatient`, clinic, doctor_name, payer, status), `sim_queue_tickets` (clinic, number, status `waiting|called|served|skipped`, called_at), `sim_admissions` (registration, ward, bed)
- **U-02**: `sim_medical_records` (patient, form JSON), `sim_record_loans` (tracer: borrower_unit, out_at, back_at), `sim_diagnosis_codes` (latihan)
- **U-03**: tanpa tabel inti. Dashboard dihitung dari data U-01/U-02 workspace, ditambah `sim_reports` (jenis laporan, isi JSON)
- **U-04**: `sim_incidents` (type, description, impact 1–5, probability 1–5, grade terhitung), `sim_rca` (incident, fishbone JSON, five_whys JSON, recommendation), `sim_fmea_rows` (process_step, failure_mode, effect, severity, occurrence, detection; rpn terhitung)
- **U-05**: `sim_stock_items`, `sim_stock_movements` (kartu stok: in/out/saldo), `sim_purchase_orders`, `sim_budgets`, `sim_workload_calcs` (WISN), `sim_claims`
- **U-06**: `sim_program_registers`, `sim_program_plans` (RUK/RPK), `sim_region_profiles`

### 5.6 Pengelolaan lab (Bab VII, Lampiran 2–3)
- `bookings`: room_id, requester_id, purpose (`practicum`|`research`|`community_service`|`training`), starts_at, ends_at, attendees, status (`pending`|`approved`|`rejected`), approved_by, practicum_session_id nullable. Tolak jadwal yang bentrok di ruang yang sama dan peserta yang melebihi kapasitas.
- `inventory_items` (Lampiran 2): code (format `U03-001`), name, specification, brand, unit_id, room_id, quantity, condition (`good`|`minor_damage`|`major_damage`|`in_service`), pic_id, acquired_on, funding_source, qr_label
- `loans`: inventory_item_id, borrower_id, quantity, borrowed_at, due_at, returned_at, return_condition, status
- `maintenance_plans` (item/kategori, frequency, next_due_on) · `maintenance_logs` (plan, done_on, done_by, result, notes, skipped_reason)
- `damage_reports`: inventory_item_id, reporter_id, description, photo, status
- `checklist_templates` (type `readiness`|`closing`|`k3`, items JSON) · `checklist_runs` (template, practicum_session_id/booking_id, run_by, results JSON, all_ok)
- `logbook_entries` (Lampiran 3): date, time, activity, pic_id, student_count, room_id, equipment_used, condition_start, condition_end, signed_by. Dibuat otomatis saat sesi `closed`, dan bisa juga diisi manual.

### 5.7 Mutu (Bab IX, Lampiran 1 & 4)
- `controlled_documents`: title, type (pedoman/SOP/formulir), number, effective_on, file, is_required
- `indicators`: seed 7 indikator Bab 9.1 (code, name, target, unit, calculator_key) · `indicator_snapshots`: indicator_id, academic_term_id, value, status
- `audits`: academic_term_id, auditor_id, audited_on · `audit_items`: aspect (`A`…`G`, lihat Lampiran 1), checkpoint, status (`compliant`|`not_yet`|`na`), evidence_note, evidence_file
- `action_plans` (RTL, Lampiran 4): source (audit_item/indikator/manual), finding, risk, corrective_action, pic_id, due_on, evidence, status. Setiap audit_item berstatus `not_yet` otomatis membuat action_plan.
- `surveys`, `survey_questions`, `survey_responses`: kepuasan pengguna, minimal 1× per semester

### 5.8 Rumus indikator (Bab 9.1), diimplementasikan sebagai kelas `IndicatorCalculator`
1. Dokumen wajib tersedia = dokumen `is_required` yang punya file berlaku / total dokumen wajib (target 100%)
2. Kesesuaian alat = skenario terbit yang semua alat dibutuhkannya berkondisi `good` / total skenario terbit (≥80%)
3. Kesiapan alat = checklist `readiness` dengan `all_ok` / sesi terjadwal (≥95%)
4. Praktikum sesuai jadwal = sesi `closed|evaluated` pada slot yang direncanakan / sesi direncanakan (≥90%)
5. Pemeliharaan terencana = log selesai atau punya alasan / rencana jatuh tempo (100%)
6. Evaluasi kepuasan = jumlah survei tertutup dalam semester (≥1)
7. Tindak lanjut temuan = RTL yang punya PIC dan due_on / total RTL (100%)

## 6. Struktur route & halaman

```
Publik      /  ·  /unit/{code}  ·  /jadwal  ·  /tata-tertib  ·  /login
Mahasiswa   /mahasiswa  ·  /mahasiswa/praktikum  ·  /mahasiswa/praktikum/{session}  ·  /mahasiswa/logbook  ·  /mahasiswa/nilai  ·  /mahasiswa/pinjam
Dosen       /dosen  ·  /dosen/kelas  ·  /dosen/skenario  ·  /dosen/skenario/buat (wizard 6 langkah)  ·  /dosen/data-simulasi  ·  /dosen/sesi/{session}/pantau  ·  /dosen/penilaian  ·  /dosen/booking
Laboran     /lab  ·  /lab/jadwal  ·  /lab/inventaris  ·  /lab/peminjaman  ·  /lab/pemeliharaan  ·  /lab/kerusakan  ·  /lab/logbook  ·  /lab/checklist
Kepala Lab  /admin  ·  /admin/pengguna  ·  /admin/data-induk/*  ·  /admin/indikator  ·  /admin/audit  ·  /admin/rtl  ·  /admin/survei  ·  /admin/laporan
Simulasi    /simulasi/{unit}/ws/{workspace}/...   (layout simulasi, otorisasi via SimWorkspacePolicy)
```

Halaman utama Livewire mengikuti mockup deck: beranda publik + login (hal. 7), beranda dosen (hal. 8), wizard skenario (hal. 9), praktikum mahasiswa (hal. 10), simulasi U-01 (hal. 11), simulasi U-04 RCA (hal. 13), penilaian rubrik (hal. 14), jadwal & inventaris laboran (hal. 15), indikator & audit kepala lab (hal. 16).

## 7. Arsitektur kode

- Halaman = Livewire full-page component di `app/Livewire/{Area}/...` (Area: `Public`, `Student`, `Lecturer`, `Lab`, `Admin`, `Simulation/U01`…`U06`).
- Logika bisnis di Action class (`app/Actions/...`), mis. `StartPracticumSession`, `ResetSimWorkspace`, `GradeSubmission`, `CalculateIndicators`. Komponen Livewire tetap tipis.
- Validasi lewat Livewire Form Objects atau `rules()`; otorisasi lewat Policy (`$this->authorize()`).
- Enum PHP untuk status (`SessionStatus`, `ItemCondition`, dst.) dengan method `label()` berbahasa Indonesia dan `color()` untuk chip.
- `WorkspaceScope` + trait `BelongsToWorkspace` untuk semua model `Sim*`. Workspace aktif diambil dari route dan disimpan di container (`CurrentWorkspace`).
- Umpan balik otomatis simulasi: kelas `TrapChecker` per unit membaca `sim_datasets.traps` dan mengembalikan pesan untuk panel "Umpan balik otomatis".
- Pantau sesi (dosen): polling Livewire `wire:poll.10s` dulu. Websocket (Reverb) baru dipertimbangkan di Tahap 2 bila perlu.
- Cegah N+1: eager loading di tabel daftar, dan pagination di semua daftar panjang.

## 8. Sistem desain (wajib sesuai deck)

Sumber kebenaran: `docs/deck/rancangan.html` (blok `:root` dan kelas `.app/.side/.main/.box/.chip/...`). Daftarkan token berikut di Tailwind `@theme`:

| Token | Nilai | Pakai untuk |
|---|---|---|
| `primary` | `#0058E6` | tombol utama, link, menu aktif, angka penting |
| `primary-700` | `#0046B8` | hover |
| `primary-900` / navy | `#0B2A66` | sidebar layout simulasi, hero gradient |
| `primary-100` | `#CCE0FF` | border aksen |
| `primary-50` | `#E6F0FF` | latar menu aktif, chip info |
| `ink` | `#181D23` | teks utama |
| `ink-2` | `#3A424D` | teks sekunder |
| `muted` | `#6B7480` | label, keterangan |
| `line` | `#E3E8EF` | border |
| `surface` | `#F5F8FD` | latar area konten |
| `success` | `#12B76A` / bg `#E3F8EE` | status baik/tercapai |
| `warning` | `#F5A524` / bg `#FFF4DE` | menunggu, banner simulasi |
| `danger` | `#D92D20` / bg `#FDECEA` | rusak, gagal, umpan balik salah |
| aksen unit | teal `#0E9F9A`, violet `#6D4AFF` | pembeda pilar/peran |

- **Font**: judul `Raleway` (700/800), isi `Heebo` (400/500/600/700). Self-host lewat `@fontsource` atau Bunny Fonts.
- **Layout aplikasi**: sidebar putih 240px (brand + label peran + menu, item aktif berlatar `primary-50` dengan teks `primary`), topbar berisi judul halaman + semester aktif + avatar, konten berlatar `surface`, kartu putih `rounded-xl border-line`.
- **Layout simulasi**: sidebar navy `#0B2A66` dengan nama mini-aplikasi (mis. "Mini-SIMRS", "Mutu & KP") dan nama faskes fiktif, `<x-sim.banner />` kuning di atas konten, plus tombol kembali ke halaman praktikum.
- **Layout publik**: navbar putih, hero gradient `#0B2A66 → #0058E6`, kartu 6 unit, footer sederhana.
- **Komponen Blade** (`resources/views/components/ui/`): `button` (primary/outline/danger), `card`, `stat`, `chip` (info/success/warning/danger/gray), `table`, `input`, `select`, `textarea`, `modal`, `page-header`, `empty-state`, `progress`, plus `sim/banner`.
- Setiap daftar dan tabel wajib punya state kosong, loading (`wire:loading`), dan error. Gunakan kontras teks minimal AA dan target klik ≥ 36px.
- Responsif: utamakan komputer lab (≥1280px), tapi tetap nyaman di laptop 1366px dan dapat dibuka di tablet.

## 9. Seeder & data contoh

- `RoleSeeder`, `UnitSeeder` (6 unit), `CourseSeeder` (12 MK + pemetaan unit §1 + contoh CPMK), `IndicatorSeeder` (7 indikator), `ChecklistTemplateSeeder` (kesiapan, penutupan, K3 dari Bab 7.2 & 8.2), `AuditChecklistSeeder` (aspek A–G Lampiran 1), `InventorySeeder` (daftar alat Bab IV per unit beserta jumlah usulan), `RoomSeeder` (Ruang Praktik Terpadu 50 m²/20 orang, Area Komputer).
- `DemoSeeder` (hanya untuk lingkungan lokal/demo): 1 kepala lab, 3 dosen, 1 laboran, 40 mahasiswa fiktif, 2 kelas, 2 skenario contoh (U-01 "Registrasi pasien rawat jalan peserta JKN", U-04 "Salah identifikasi pasien saat pengambilan sampel"), dataset "Poli Umum – 20 pasien" lengkap dengan 1–2 jebakan.
- Jangan memakai nama dosen atau pejabat asli dari PDF panduan di data contoh.

## 10. Tahapan build (mengikuti Bab 9.3 dan slide 18 deck)

**Tahap 1 – Pemenuhan dasar (MVP)**
1. Scaffold, auth (tanpa registrasi publik), 4 peran, layout publik/aplikasi/simulasi, komponen UI, token desain
2. Data induk: pengguna (termasuk impor Excel), unit, MK, CPMK, semester, ruang
3. Kelas praktikum, kelompok, wizard skenario (6 langkah), rubrik + template
4. Sesi praktikum: penjadwalan → booking ruang, presensi kode, workspace/sandbox, reset
5. Simulasi **U-01** (pendaftaran, antrean, admission, cetak) dan **U-02** (RME, indeks, tracer)
6. Pengumpulan, penilaian rubrik, rekap + ekspor Excel/PDF
7. Lab: jadwal/booking (cek bentrok & kapasitas), inventaris (+ label QR), checklist kesiapan/penutupan, logbook otomatis
8. Halaman beranda tiap peran sesuai mockup

**Tahap 2 – Integrasi digital**: simulasi U-03, U-04, U-05; skenario lintas unit (data U-01 → U-02 → U-03); pantau sesi langsung; peminjaman, pemeliharaan, kerusakan; indikator otomatis.

**Tahap 3 – Pengembangan unggulan**: simulasi U-06; audit kelayakan + RTL lengkap; survei kepuasan; analitik nilai per CPMK; laporan semester untuk Prodi/Fakultas/LPM; simulasi kebijakan.

Kerjakan satu langkah dalam satu siklus: migrasi → model/enum/policy → action → komponen Livewire + view → test → cek tampilan di browser terhadap mockup.

## 11. Definition of Done per fitur

- Migrasi, factory, dan seeder tersedia; `php artisan migrate:fresh --seed` berhasil.
- Policy dan route middleware terpasang, dengan test akses untuk peran yang diizinkan dan yang ditolak.
- Test Pest untuk alur utama dan rumus (nilai rubrik, RPN, grading risiko, indikator, bentrok booking).
- Tampilan sesuai token dan mockup, teks UI berbahasa Indonesia, state kosong/loading/error ada.
- Fitur simulasi menampilkan banner simulasi, dan ekspor/cetaknya memuat label simulasi.
- `vendor/bin/pint` bersih.

## 12. Hal yang tidak boleh dilakukan

- Mengisi atau menyarankan data pasien nyata, termasuk untuk "contoh realistis".
- Memanggil API BPJS/SATUSEHAT/Kemenkes sungguhan.
- Menambah React/Inertia-React atau framework CSS lain selain Tailwind.
- Menyalin aset, logo, atau teks dari simrscendana.id. Situs itu hanya acuan gaya umum (biru-putih, kartu modul, tampilan dashboard).
- Menampilkan logo/nama universitas dengan cara yang menyiratkan dokumen resmi sebelum disetujui pihak Prodi.

## 13. Keputusan terbuka (perbarui setelah masukan dosen)

- [ ] Nama final aplikasi (sementara: SILAKES)
- [ ] Unit prioritas Tahap 1 (usulan: U-01 & U-02)
- [ ] Skenario/kasus/SOP awal dari dosen pengampu
- [ ] Format rubrik & bobot standar prodi; format ekspor nilai (SIAKAD?)
- [ ] Login: akun lokal vs SSO kampus
- [ ] Server/hosting & domain (contoh di mockup: `silakes.unisvet.ac.id`, belum pasti)
- [ ] Kebijakan retensi data sesi (arsip/hapus di akhir semester)
