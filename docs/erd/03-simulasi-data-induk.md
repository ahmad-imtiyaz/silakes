# 03 — Data Induk Simulasi

"Isi gedung" rumah sakit fiktif: fasilitasnya apa, polinya apa saja, bangsal dan tempat tidurnya, pegawainya siapa, penjaminnya apa, dan berapa tarif tiap layanan. Semua disalin dari **paket data** ke **workspace** saat sesi dimulai.

> Hanya di file ini kolom `sim_workspace_id` digambar. Di file 04–06, kolom itu tetap ada di setiap tabel `sim_*`, tapi tidak digambar supaya diagram tidak penuh.

```mermaid
erDiagram
    sim_workspaces {
        bigint id PK
    }
    sim_facilities {
        bigint id PK
        bigint sim_workspace_id FK
        enum type "hospital, puskesmas"
        string code
        string name "fiktif, mis. RSU Sehat Bersama"
        text address
        string logo_path
    }
    sim_service_units {
        bigint id PK
        bigint sim_workspace_id FK
        bigint sim_facility_id FK
        string code
        string name "Poli Umum, IGD, Laboratorium, ..."
        enum type "outpatient_clinic, emergency, laboratory, radiology, pharmacy, medical_records, cashier, admission"
        bool is_active
    }
    sim_wards {
        bigint id PK
        bigint sim_workspace_id FK
        bigint sim_facility_id FK
        string code
        string name "bangsal, mis. Melati"
    }
    sim_beds {
        bigint id PK
        bigint sim_workspace_id FK
        bigint sim_ward_id FK
        string code "mis. MLT-01-A"
        string room_name
        enum bed_class "vip, class_1, class_2, class_3"
        enum status "available, occupied, cleaning, blocked"
    }
    sim_employees {
        bigint id PK
        bigint sim_workspace_id FK
        bigint sim_facility_id FK
        bigint sim_service_unit_id FK "penempatan"
        string employee_number
        string name "fiktif"
        string profession "dokter, perawat, perekam medis, ..."
        string position "jabatan"
        enum employment_type "permanent, contract, ..."
        date started_on
        bool is_active
    }
    sim_payers {
        bigint id PK
        bigint sim_workspace_id FK
        string code
        string name "Umum, JKN (tiruan), Asuransi X (tiruan)"
        enum type "self_pay, jkn_mock, insurance"
    }
    sim_service_types {
        bigint id PK
        bigint sim_workspace_id FK
        string code "kode layanan"
        string name "Pendaftaran, Konsultasi dokter umum, ..."
        enum category "registration, consultation, ancillary, room, procedure, administration"
    }
    sim_tariffs {
        bigint id PK
        bigint sim_workspace_id FK
        bigint sim_service_type_id FK
        bigint sim_payer_id FK "kosong = berlaku semua penjamin"
        enum bed_class "kosong = semua kelas"
        decimal amount "rupiah"
        date valid_from
        date valid_to "kosong = masih berlaku"
    }
    reference_codes {
        bigint id PK
        enum system "diagnosis_practice, procedure_practice"
        string code
        string description
    }

    sim_workspaces ||--|{ sim_facilities : "punya"
    sim_facilities ||--|{ sim_service_units : "punya unit"
    sim_facilities ||--o{ sim_wards : "punya bangsal"
    sim_wards ||--|{ sim_beds : "punya tempat tidur"
    sim_facilities ||--o{ sim_employees : "pegawai"
    sim_service_units ||--o{ sim_employees : "ditempatkan"
    sim_workspaces ||--|{ sim_payers : ""
    sim_workspaces ||--|{ sim_service_types : ""
    sim_service_types ||--|{ sim_tariffs : "harga"
    sim_payers ||--o{ sim_tariffs : "khusus penjamin"
```

## Penjelasan tiap tabel

| Tabel | Untuk apa | Aturan penting |
|---|---|---|
| `sim_facilities` | Rumah sakit / Puskesmas fiktif | Tahap 1 cukup satu RS per workspace. Desainnya sudah siap untuk Puskesmas (Tahap 2) |
| `sim_service_units` | Unit layanan: poli, IGD, lab, radiologi, farmasi, rekam medis, kasir, admisi | Dipakai sebagai "tujuan" kunjungan, unit penunjang, dan peminjam berkas |
| `sim_wards`, `sim_beds` | Bangsal dan tempat tidur | `status` tempat tidur ditampilkan di papan hunian. Kebenaran utamanya tetap di `sim_bed_occupancies` (file 04) |
| `sim_employees` | Pegawai fiktif: dokter, perawat, petugas | Tahap 1 dipakai untuk memilih "dokter simulasi" saat pendaftaran. Tahap 2 jadi inti modul SDM |
| `sim_payers` | Penjamin: umum, JKN tiruan, asuransi tiruan | Tidak ada sambungan ke BPJS sungguhan |
| `sim_service_types` | Daftar layanan yang bisa ditagihkan | Kode layanan jadi penghubung U-01 → U-05B |
| `sim_tariffs` | Harga layanan, bisa beda per penjamin, per kelas, per periode | Mencari tarif: yang paling spesifik (penjamin + kelas) dan **berlaku pada tanggal transaksi** |
| `sim_number_sequences` | Penghitung nomor per workspace: No. RM, No. kunjungan (per hari), antrean (per unit per hari), tagihan & kuitansi (per bulan) | Baris dikunci saat dipakai, jadi dua petugas yang menyimpan bersamaan tetap dapat nomor berbeda. Nomor tidak pernah dipakai ulang. Setelah paket disalin, No. RM melanjutkan dari pasien bawaan (mis. `SIM-000021`) |
| `reference_codes` | Daftar kode diagnosis/tindakan **latihan** | **Global** (bukan per workspace) dan hanya bisa dibaca. Hanya berisi kode yang dipakai paket praktik |

Aturan umum: `unique(sim_workspace_id, code)` untuk semua tabel yang punya `code`.
