# 07 — Pengelolaan Lab, Tampilan & Jejak Aktivitas

Pilar C bagian Tahap 1: **booking ruang**, **inventaris alat**, **peminjaman alat**, **laporan kerusakan**, **pemeliharaan berkala**, **checklist** kesiapan/penutupan, dan **logbook** otomatis. Ditambah dua tabel pendukung: **gambar tampilan** yang bisa diganti dan **jejak aktivitas**.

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
        bool is_loanable "boleh dipinjam"
        bigint pic_id FK "users.id"
        date acquired_on
        string funding_source
        string qr_label
        string photo_path
    }
    loans {
        bigint id PK
        bigint inventory_item_id FK
        bigint borrower_id FK "users.id, mahasiswa/dosen"
        int quantity
        string purpose
        datetime starts_at "waktu ambil"
        datetime due_at "batas kembali"
        enum status "requested, approved, borrowed, returned, rejected, cancelled"
        bigint decided_by FK "users.id"
        datetime decided_at
        text decision_note "alasan ditolak"
        bigint handed_over_by FK "users.id"
        datetime handed_over_at
        bigint received_by FK "users.id"
        datetime returned_at
        enum return_condition "good, minor_damage, major_damage"
        text return_note
        bigint damage_report_id FK "bila kembali rusak"
    }
    damage_reports {
        bigint id PK
        bigint inventory_item_id FK
        bigint reporter_id FK "users.id, semua peran boleh"
        int quantity "unit yang rusak"
        enum severity "minor, major"
        text description
        string photo_path "disk privat, dikompres"
        enum status "reported, in_progress, resolved, dismissed"
        bigint handled_by FK "users.id, laboran"
        datetime handled_at
        text resolution_note "tindakan atau alasan ditutup"
        datetime resolved_at
    }
    maintenance_plans {
        bigint id PK
        bigint inventory_item_id FK "kosong = seluruh lab"
        string title
        text description
        enum frequency "monthly, quarterly, semiannual, yearly"
        date next_due_on
        bigint pic_id FK "users.id"
        bool is_active
    }
    maintenance_logs {
        bigint id PK
        bigint maintenance_plan_id FK "boleh kosong"
        bigint inventory_item_id FK "boleh kosong"
        bigint damage_report_id FK "perbaikan dari laporan"
        enum kind "routine, repair"
        date performed_on
        string title
        text description
        string performer
        enum condition_after "kondisi alat sesudahnya"
        int cost "rupiah, boleh kosong"
        bigint recorded_by FK "users.id"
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
        string runnable_type "practicum_session, booking, atau room (K3)"
        bigint runnable_id
        bigint run_by FK "users.id"
        json results
        bool all_ok
        datetime run_at
    }
    logbook_entries {
        bigint id PK
        bigint practicum_session_id FK "boleh kosong = isian manual"
        bigint booking_id FK "isian manual dari pemesanan ruang"
        bigint room_id FK "boleh kosong, dilengkapi laboran"
        bigint pic_id FK "users.id"
        datetime started_at
        datetime ended_at
        text activity
        int student_count
        text equipment_used
        text condition_start
        text condition_end
        bigint signed_by FK "users.id = paraf laboran"
        datetime signed_at "setelah diparaf, isian terkunci"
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
    inventory_items ||--o{ loans : "dipinjam"
    users ||--o{ loans : "meminjam"
    loans |o--o| damage_reports : "kembali rusak"
    inventory_items ||--o{ damage_reports : "dilaporkan rusak"
    users ||--o{ damage_reports : "melapor"
    inventory_items ||--o{ maintenance_plans : "dirawat berkala"
    maintenance_plans ||--o{ maintenance_logs : "dilaksanakan"
    inventory_items ||--o{ maintenance_logs : "riwayat rawat"
    damage_reports ||--o| maintenance_logs : "perbaikan"
    inventory_items ||--o{ inventory_item_scenario : "dibutuhkan"
    scenarios ||--o{ inventory_item_scenario : "butuh alat"
    checklist_templates ||--o{ checklist_runs : "diisi"
    practicum_sessions ||--o{ checklist_runs : "sebelum/sesudah sesi"
    practicum_sessions ||--o| logbook_entries : "logbook otomatis"
    rooms ||--o{ logbook_entries : "di ruang"
    bookings ||--o| logbook_entries : "isian manual"
    rooms ||--o{ checklist_runs : "pemeriksaan K3"
    users ||--o{ activity_log : "pelaku"
```

## Penjelasan tiap tabel

| Tabel | Untuk apa | Aturan penting |
|---|---|---|
| `bookings` | Pemesanan ruang lab | Ditolak bila **bentrok** dengan sesi praktikum atau booking lain yang sudah disetujui di ruang yang sama (`starts_at < ends_at lain` **dan** `ends_at > starts_at lain`), atau peserta **melebihi kapasitas** ruang. Dosen mengajukan (menunggu), laboran/Kepala Lab memutuskan; persetujuan memeriksa ulang bentrok. Menolak wajib beralasan. Dibatalkan tidak dihapus (riwayat) |
| `inventory_items` | Daftar alat lab (Lampiran 2) | Kode format `U03-001` (dibuat otomatis per unit, tidak dipakai ulang walau alat dihapus). Label QR menuju kartu alat `/alat/{kode}`. Foto dikompres ke lebar maks. 1600px, disimpan di disk privat |
| `loans` | Peminjaman alat (Bab 7.3, Bab 8.1) | Mahasiswa/dosen mengajukan → laboran setujui → serahkan → terima kembali (atau tolak beralasan / dibatalkan peminjam). **Stok** = jumlah alat − yang disetujui/dipinjam di rentang waktu yang sama − unit rusak berat yang belum selesai; alat terlambat tetap dihitung keluar. Maks. 14 hari. Alat `in_service`/`major_damage` atau `is_loanable = false` tidak bisa dipinjam. Kembali rusak → otomatis jadi `damage_reports` |
| `damage_reports` | Laporan kerusakan alat (Bab 7.3) | Semua peran boleh melapor (foto opsional). Laboran: dilaporkan → sedang ditangani → selesai (wajib tulis tindakan, kondisi alat diperbarui, otomatis jadi log perbaikan) atau ditutup beralasan. Foto kerusakan hanya untuk pelapor, laboran, Kepala Lab |
| `maintenance_plans`, `maintenance_logs` | Pemeliharaan berkala dan buktinya (Bab 7.2) | Rencana punya jadwal berikutnya; mencatat pelaksanaan memajukan jadwal = tanggal pelaksanaan + frekuensi. Status: terlambat, ≤ 14 hari lagi, terjadwal. Log juga menampung perbaikan dari laporan kerusakan |
| `inventory_item_scenario` | Alat yang dibutuhkan skenario | Dipakai checklist kesiapan |
| `checklist_templates`, `checklist_runs` | Checklist kesiapan, penutupan, K3 | Kesiapan & penutupan untuk sesi atau booking; K3 per ruang. `results` menyimpan butir, terpenuhi/tidak, dan catatan (wajib bila belum terpenuhi). `all_ok` = semua butir terpenuhi. Hasil terbaru mengisi kondisi awal/akhir logbook sesi |
| `logbook_entries` | Logbook pemakaian lab (Lampiran 3) | **Dibuat otomatis** saat sesi ditutup (PIC = dosen kelas, jumlah mahasiswa = presensi, alat = kebutuhan skenario), dan bisa diisi manual (boleh dari pemesanan ruang). Setelah diparaf laboran (`signed_by`, `signed_at`) isian tidak bisa diubah |
| `site_images` | Gambar yang bisa diganti Kepala Lab | Bila slot kosong, pakai gambar bawaan di `public/images/` (`AGENT.md` §8.4) |
| `activity_log` | Jejak aktivitas (paket `spatie/laravel-activitylog`) | Log `sim` untuk tindakan di simulasi (dengan `workspace_id` + peran simulasi di `properties`). Log `app` untuk nilai, inventaris, dan pengguna |
