# 07 — Pengelolaan Lab, Tampilan & Jejak Aktivitas

Pilar C bagian Tahap 1: **booking ruang**, **inventaris alat**, **checklist** kesiapan/penutupan, dan **logbook** otomatis. Ditambah dua tabel pendukung: **gambar tampilan** yang bisa diganti dan **jejak aktivitas**.

```mermaid
erDiagram
    users {
        bigint id PK
    }
    rooms {
        bigint id PK
    }
    units {
        bigint id PK
    }
    scenarios {
        bigint id PK
    }
    practicum_sessions {
        bigint id PK
    }
    bookings {
        bigint id PK
        bigint room_id FK
        bigint requester_id FK "users.id"
        string title "nama kegiatan"
        enum purpose "practicum, research, community_service, training"
        datetime starts_at
        datetime ends_at
        int attendees
        enum status "pending, approved, rejected, cancelled"
        bigint approved_by FK "users.id, yang memutuskan"
        text decision_note "alasan ditolak"
        datetime decided_at
        bigint practicum_session_id FK "boleh kosong"
        text notes
    }
    inventory_items {
        bigint id PK
        string code UK "U03-001"
        string name
        text specification
        string brand
        bigint unit_id FK
        bigint room_id FK
        int quantity
        enum condition "good, minor_damage, major_damage, in_service"
        bigint pic_id FK "users.id"
        date acquired_on
        string funding_source
        string qr_label
        string photo_path
    }
    inventory_item_scenario {
        bigint inventory_item_id FK
        bigint scenario_id FK
        int quantity_needed
    }
    checklist_templates {
        bigint id PK
        enum type "readiness, closing, k3"
        string name
        json items
    }
    checklist_runs {
        bigint id PK
        bigint checklist_template_id FK
        string runnable_type "session atau booking"
        bigint runnable_id
        bigint run_by FK "users.id"
        json results
        bool all_ok
        datetime run_at
    }
    logbook_entries {
        bigint id PK
        bigint practicum_session_id FK "boleh kosong = isian manual"
        bigint room_id FK
        bigint pic_id FK "users.id"
        datetime started_at
        text activity
        int student_count
        text equipment_used
        text condition_start
        text condition_end
        bigint signed_by FK "users.id"
    }
    site_images {
        bigint id PK
        string slot UK "hero-beranda, unit-u01, kosong-pasien, ..."
        string path
        string alt_text
        bigint updated_by FK "users.id"
    }
    activity_log {
        bigint id PK
        string log_name "sim atau app"
        string description
        string subject_type
        bigint subject_id
        bigint causer_id FK "users.id"
        json properties "workspace_id, sim_role, alasan, nilai lama/baru"
    }

    rooms ||--o{ bookings : "dipesan"
    users ||--o{ bookings : "mengajukan"
    practicum_sessions ||--o| bookings : "memakai ruang"
    units ||--o{ inventory_items : "milik unit"
    rooms ||--o{ inventory_items : "disimpan di"
    users ||--o{ inventory_items : "penanggung jawab"
    inventory_items ||--o{ inventory_item_scenario : "dibutuhkan"
    scenarios ||--o{ inventory_item_scenario : "butuh alat"
    checklist_templates ||--o{ checklist_runs : "diisi"
    practicum_sessions ||--o{ checklist_runs : "sebelum/sesudah sesi"
    practicum_sessions ||--o| logbook_entries : "logbook otomatis"
    rooms ||--o{ logbook_entries : "di ruang"
    users ||--o{ activity_log : "pelaku"
```

## Penjelasan tiap tabel

| Tabel | Untuk apa | Aturan penting |
|---|---|---|
| `bookings` | Pemesanan ruang lab | Ditolak bila **bentrok** dengan sesi praktikum atau booking lain yang sudah disetujui di ruang yang sama (`starts_at < ends_at lain` **dan** `ends_at > starts_at lain`), atau peserta **melebihi kapasitas** ruang. Dosen mengajukan (menunggu), laboran/Kepala Lab memutuskan; persetujuan memeriksa ulang bentrok. Menolak wajib beralasan. Dibatalkan tidak dihapus (riwayat) |
| `inventory_items` | Daftar alat lab (Lampiran 2) | Kode format `U03-001`. Punya label QR dan foto alat |
| `inventory_item_scenario` | Alat yang dibutuhkan skenario | Dipakai checklist kesiapan |
| `checklist_templates`, `checklist_runs` | Checklist kesiapan, penutupan, K3 | `runnable` bisa sesi atau booking. `all_ok` = semua butir terpenuhi |
| `logbook_entries` | Logbook pemakaian lab (Lampiran 3) | **Dibuat otomatis** saat sesi ditutup, dan bisa juga diisi manual |
| `site_images` | Gambar yang bisa diganti Kepala Lab | Bila slot kosong, pakai gambar bawaan di `public/images/` (`AGENT.md` §8.4) |
| `activity_log` | Jejak aktivitas (paket `spatie/laravel-activitylog`) | Log `sim` untuk tindakan di simulasi (dengan `workspace_id` + peran simulasi di `properties`). Log `app` untuk nilai, inventaris, dan pengguna |

## Belum di Tahap 1 (Tahap 2)

`loans` (peminjaman alat), `maintenance_plans` + `maintenance_logs` (pemeliharaan), `damage_reports` (laporan kerusakan).
