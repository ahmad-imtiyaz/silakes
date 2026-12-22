# 05 — U-02 Rekam Medis & Informasi Kesehatan

Dua sisi rekam medis: **berkas fisik** (rak, peminjaman, tracer) dan **rekam medis elektronik (RME)** (formulir, pengodean, kelengkapan, finalisasi, adendum, kerahasiaan).

> Semua tabel di sini punya `sim_workspace_id` (tidak digambar). Kolom `*_by` menunjuk ke `users.id`, yaitu mahasiswa yang melakukan tindakan, dan dicatat bersama peran simulasinya.

```mermaid
erDiagram
    sim_patients {
        bigint id PK
    }
    sim_visits {
        bigint id PK
    }
    sim_service_units {
        bigint id PK
    }
    reference_codes {
        bigint id PK
    }
    users {
        bigint id PK
    }
    sim_record_files {
        bigint id PK
        bigint sim_patient_id FK,UK "satu berkas per pasien"
        string shelf_code "lokasi rak"
        enum status "active, inactive"
        datetime last_activity_at
    }
    sim_record_loans {
        bigint id PK
        bigint sim_record_file_id FK
        bigint sim_service_unit_id FK "unit peminjam"
        string borrower_name
        string purpose
        datetime out_at
        date due_at
        datetime returned_at "kosong = belum kembali"
    }
    sim_medical_records {
        bigint id PK
        bigint sim_visit_id FK,UK "satu RME per kunjungan"
        json form "isi formulir latihan"
        enum status "draft, verified, final"
        int version
        bigint verified_by FK
        datetime verified_at
        bigint finalized_by FK
        datetime finalized_at
    }
    sim_record_addenda {
        bigint id PK
        bigint sim_medical_record_id FK
        int version_number
        json previous_form "isi sebelum dikoreksi"
        json changes "bagian yang diubah"
        bigint author_id FK
        string author_sim_role
        text reason "wajib"
    }
    sim_record_codes {
        bigint id PK
        bigint sim_medical_record_id FK
        bigint reference_code_id FK
        enum kind "diagnosis, procedure"
        bool is_primary
        bigint coded_by FK
        enum verification_status "pending, verified, rejected"
        bigint verified_by FK
    }
    sim_completeness_checks {
        bigint id PK
        bigint sim_medical_record_id FK
        json checklist "identitas, tanggal, pengisi, pengesahan, ..."
        bool is_complete
        string returned_to_sim_role "dikembalikan ke peran apa"
        text notes
        bigint checked_by FK
        datetime checked_at
    }
    sim_record_access_logs {
        bigint id PK
        bigint sim_medical_record_id FK
        bigint user_id FK
        string sim_role
        enum action "view, edit, print, export"
        bool was_allowed "percobaan yang ditolak juga dicatat"
        datetime accessed_at
    }
    sim_release_requests {
        bigint id PK
        bigint sim_medical_record_id FK
        string requester_name "fiktif"
        string purpose
        enum status "pending, approved, rejected, released"
        bigint approved_by FK
        datetime released_at
    }

    sim_patients ||--o| sim_record_files : "berkas fisik"
    sim_record_files ||--o{ sim_record_loans : "dipinjam (tracer)"
    sim_service_units ||--o{ sim_record_loans : "peminjam"
    sim_visits ||--o| sim_medical_records : "membuka RME"
    sim_medical_records ||--o{ sim_record_addenda : "koreksi"
    sim_medical_records ||--o{ sim_record_codes : "dikode"
    reference_codes ||--o{ sim_record_codes : "kode latihan"
    sim_medical_records ||--o{ sim_completeness_checks : "dicek kelengkapan"
    sim_medical_records ||--o{ sim_record_access_logs : "log akses"
    sim_medical_records ||--o{ sim_release_requests : "permintaan salinan"
    users ||--o{ sim_record_access_logs : "membuka"
```

## Penjelasan tiap tabel

| Tabel | Untuk apa | Aturan penting |
|---|---|---|
| `sim_record_files` | Berkas rekam medis fisik dan lokasi raknya | Satu pasien satu berkas. Bisa aktif atau inaktif (sudah lama tidak berkunjung) |
| `sim_record_loans` | Peminjaman berkas = **tracer** | Berkas yang lewat `due_at` dan belum kembali ditandai **terlambat** |
| `sim_medical_records` | RME per kunjungan | Dibuka dari **no. kunjungan**. Status: draf → diverifikasi → final. Setelah final, isi **tidak bisa diubah langsung** |
| `sim_record_addenda` | Koreksi RME yang sudah final | Menyimpan versi lama, penulis, waktu, dan **alasan wajib**. `version` di RME naik 1 |
| `sim_record_codes` | Kode diagnosis/tindakan **latihan** | Satu diagnosis ditandai utama. Bisa diverifikasi oleh peran lain |
| `sim_completeness_checks` | Assembling dan cek kelengkapan | Berkas tidak lengkap dikembalikan ke peran yang bertanggung jawab |
| `sim_record_access_logs` | Siapa membuka RME, kapan, sebagai peran apa | **Percobaan yang ditolak juga dicatat**, dan bisa ditunjukkan saat uji kerahasiaan |
| `sim_release_requests` | Permintaan salinan RME | Harus disetujui dulu sebelum dirilis |

## Siapa boleh apa (peran simulasi)

| Tindakan | `front_desk` | `care_provider` | `medical_records` | `coder` |
|---|---|---|---|---|
| Lihat identitas & riwayat kunjungan | ✓ | ✓ | ✓ | ✓ |
| Lihat **isi klinis** RME | ✗ | ✓ | ✓ | ✓ |
| Isi formulir RME (draf) | ✗ | ✓ | ✗ | ✗ |
| Verifikasi & finalisasi | ✗ | ✗ | ✓ | ✗ |
| Tambah adendum | ✗ | ✓ | ✓ | ✗ |
| Isi kode diagnosis/tindakan | ✗ | ✗ | ✗ | ✓ |
| Kelola berkas fisik & tracer | ✗ | ✗ | ✓ | ✗ |

## Uji penerimaan yang harus lolos (dokumen Bu Arum)

- Rekam medis dapat difinalisasi.
- Koreksi menghasilkan adendum.
- Pengguna tanpa hak (mis. petugas loket) tidak dapat melihat isi klinis.
