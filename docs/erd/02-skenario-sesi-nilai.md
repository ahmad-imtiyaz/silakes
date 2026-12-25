# 02 — Skenario, Sesi, Workspace & Nilai

Jantung pilar B: dosen menyusun **skenario**, menjadwalkan **sesi**, sistem membuat **workspace** (sandbox) untuk tiap kelompok, mahasiswa mengerjakan dan **mengumpulkan**, lalu dosen **menilai** dengan rubrik.

## A. Skenario, sesi & workspace

```mermaid
erDiagram
    users {
        bigint id PK
    }
    practicum_classes {
        bigint id PK
    }
    rooms {
        bigint id PK
    }
    units {
        bigint id PK
    }
    cpmks {
        bigint id PK
    }
    sim_datasets {
        bigint id PK
        bigint owner_id FK "users.id (dosen)"
        string name "mis. RSU Sehat Bersama - Poli Umum"
        enum facility_type "hospital, puskesmas, both"
        enum source "package, generated, imported"
        json payload "data induk + pasien + isi klinis fiktif"
        json traps "kesalahan sengaja"
        json expected_results "kunci hasil yang diharapkan"
    }
    scenarios {
        bigint id PK
        bigint owner_id FK "users.id (dosen)"
        bigint course_id FK
        bigint sim_dataset_id FK
        bigint rubric_id FK "salinan rubrik"
        string title
        text objective
        text briefing "teks kaya (rich text)"
        enum mode "individual, group"
        enum type "practicum, exam"
        enum facility_type "hospital, puskesmas, both"
        int duration_minutes
        enum status "draft, published"
    }
    scenario_unit {
        bigint scenario_id FK
        bigint unit_id FK
    }
    cpmk_scenario {
        bigint cpmk_id FK
        bigint scenario_id FK
    }
    scenario_steps {
        bigint id PK
        bigint scenario_id FK
        int position
        text instruction
        string required_sim_role "boleh kosong"
        string auto_check_key "boleh kosong"
    }
    scenario_role_templates {
        bigint id PK
        bigint scenario_id FK
        string sim_role "front_desk, cashier, ..."
        string notes
    }
    scenario_attachments {
        bigint id PK
        bigint scenario_id FK
        string file_path
        string original_name
    }
    practicum_sessions {
        bigint id PK
        bigint scenario_id FK
        bigint practicum_class_id FK
        bigint room_id FK
        datetime starts_at
        datetime ends_at
        enum status "planned, ready, running, closed, evaluated"
        string attendance_code "kode presensi"
    }
    attendances {
        bigint id PK
        bigint practicum_session_id FK
        bigint user_id FK
        datetime checked_in_at
        enum method "code, qr, manual"
    }
    sim_workspaces {
        bigint id PK
        bigint practicum_session_id FK
        string owner_type "user atau group"
        bigint owner_id "id user / id kelompok"
        datetime seeded_at
        int reset_count
    }
    sim_workspace_members {
        bigint sim_workspace_id PK,FK
        bigint user_id PK,FK
    }
    sim_role_assignments {
        bigint id PK
        bigint sim_workspace_id FK
        bigint user_id FK
        string sim_role
    }
    sim_workspace_archives {
        bigint id PK
        bigint sim_workspace_id FK
        int reset_number
        string snapshot_path "berkas JSON di storage"
        text reason
        bigint archived_by FK "users.id"
    }

    users ||--o{ sim_datasets : "menyusun"
    users ||--o{ scenarios : "memiliki"
    sim_datasets ||--o{ scenarios : "dipakai"
    scenarios ||--o{ scenario_unit : ""
    units ||--o{ scenario_unit : ""
    scenarios ||--o{ cpmk_scenario : ""
    cpmks ||--o{ cpmk_scenario : ""
    scenarios ||--|{ scenario_steps : "berisi langkah"
    scenarios ||--o{ scenario_role_templates : "butuh peran"
    scenarios ||--o{ scenario_attachments : "lampiran"
    scenarios ||--o{ practicum_sessions : "dijalankan di"
    practicum_classes ||--o{ practicum_sessions : "untuk kelas"
    rooms ||--o{ practicum_sessions : "di ruang"
    practicum_sessions ||--o{ attendances : "presensi"
    users ||--o{ attendances : "hadir"
    practicum_sessions ||--|{ sim_workspaces : "membuat"
    sim_workspaces ||--|{ sim_workspace_members : "anggota (dibekukan)"
    users ||--o{ sim_workspace_members : "anggota"
    sim_workspaces ||--o{ sim_role_assignments : "pembagian peran"
    users ||--o{ sim_role_assignments : "memerankan"
    sim_workspaces ||--o{ sim_workspace_archives : "arsip sebelum reset"
```

## B. Pengumpulan & penilaian

```mermaid
erDiagram
    sim_workspaces {
        bigint id PK
    }
    scenario_steps {
        bigint id PK
    }
    users {
        bigint id PK
    }
    submissions {
        bigint id PK
        bigint sim_workspace_id FK,UK "satu per workspace"
        enum status "in_progress, submitted, graded"
        datetime submitted_at
        text reflection
        decimal final_score
        text feedback
        bigint graded_by FK "users.id (dosen)"
        datetime graded_at
    }
    step_progress {
        bigint id PK
        bigint sim_workspace_id FK
        bigint scenario_step_id FK
        datetime done_at
        bigint done_by FK "users.id"
    }
    rubrics {
        bigint id PK
        bigint owner_id FK "users.id"
        string name
        bool is_template
    }
    rubric_criteria {
        bigint id PK
        bigint rubric_id FK
        string name
        decimal weight "persen, total 100"
        int position
    }
    rubric_levels {
        bigint id PK
        bigint rubric_criterion_id FK
        int score "1 sampai 4"
        text descriptor
    }
    assessment_scores {
        bigint id PK
        bigint submission_id FK
        bigint rubric_criterion_id FK
        int score
    }
    member_score_adjustments {
        bigint id PK
        bigint submission_id FK
        bigint user_id FK
        decimal adjusted_score
        text reason
    }

    sim_workspaces ||--o| submissions : "dikumpulkan"
    sim_workspaces ||--o{ step_progress : "progres"
    scenario_steps ||--o{ step_progress : "dicentang"
    users ||--o{ rubrics : "memiliki"
    rubrics ||--|{ rubric_criteria : "kriteria"
    rubric_criteria ||--|{ rubric_levels : "level 1-4"
    submissions ||--o{ assessment_scores : "dinilai"
    rubric_criteria ||--o{ assessment_scores : "per kriteria"
    submissions ||--o{ member_score_adjustments : "penyesuaian anggota"
    users ||--o{ member_score_adjustments : "untuk mahasiswa"
```

## Penjelasan tiap tabel

| Tabel | Untuk apa | Aturan penting |
|---|---|---|
| `sim_datasets` | **Paket data simulasi** ("dokumen master" rumah sakit fiktif) | `payload` berisi semua data awal: fasilitas, poli, tarif, pasien, isi klinis fiktif. Disalin ke workspace saat sesi dimulai |
| `scenarios` | Skenario praktikum buatan dosen | Hanya skenario `published` yang bisa dijadwalkan. Rubriknya **salinan**, jadi mengubah template tidak mengubah nilai lama |
| `scenario_unit`, `cpmk_scenario` | Skenario bisa lintas unit dan menautkan CPMK | — |
| `scenario_steps` | Langkah kerja yang dicentang mahasiswa | `required_sim_role`: langkah ini dikerjakan peran apa (mis. kasir). `auto_check_key`: kunci pemeriksaan otomatis |
| `scenario_role_templates` | Peran simulasi yang dibutuhkan skenario | Dipakai saat dosen membagi peran ke anggota kelompok |
| `practicum_sessions` | Satu kali pelaksanaan praktikum | Status: direncanakan → siap → berjalan → ditutup → dinilai |
| `attendances` | Presensi | `unique(practicum_session_id, user_id)`: tidak bisa presensi dua kali |
| `sim_workspaces` | **Sandbox**: fotokopian data untuk satu kelompok/mahasiswa di satu sesi | `owner_type` + `owner_id` = milik kelompok (mode kelompok) atau milik satu mahasiswa (mode individu). `unique(practicum_session_id, owner_type, owner_id)` |
| `sim_workspace_members` | Anggota workspace, **dibekukan saat sesi disiapkan** | Diisi dari mahasiswa (mode individu) atau anggota kelompok (mode kelompok). Mengubah kelompok sesudahnya tidak memindahkan akses atau nilai sesi lama (ditambahkan 25 Des 2026) |
| `sim_role_assignments` | Siapa memerankan apa di workspace itu | Satu orang boleh lebih dari satu peran (mode individu) |
| `sim_workspace_archives` | Arsip hasil kerja sebelum reset | Reset **wajib** membuat arsip dulu. Isinya disimpan sebagai berkas JSON di storage, bukan di database, supaya database tetap ringan |
| `submissions` | Pengumpulan hasil kerja | Satu per workspace |
| `step_progress` | Langkah mana yang sudah selesai | `unique(sim_workspace_id, scenario_step_id)` |
| `rubrics`, `rubric_criteria`, `rubric_levels` | Rubrik penilaian | Total bobot kriteria **harus 100%** (divalidasi) |
| `assessment_scores` | Skor per kriteria | Nilai akhir = Σ (skor ÷ 4 × bobot). Contoh: 3/4×30 + 2/4×30 + 4/4×20 + 4/4×20 = **77,5** |
| `member_score_adjustments` | Nilai anggota kelompok yang disesuaikan | Wajib ada alasan. Tercatat di jejak aktivitas |
