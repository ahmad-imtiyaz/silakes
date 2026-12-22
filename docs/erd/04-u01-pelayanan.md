# 04 — U-01 Administrasi Pelayanan (Mini Klinik)

Alur di loket dan bangsal: pasien didaftarkan, dapat nomor antrean, dilayani di poli, mungkin diminta pemeriksaan penunjang, lalu pulang, atau masuk rawat inap, pindah kamar, sampai pulang.

> Semua tabel di sini punya `sim_workspace_id` (tidak digambar).

```mermaid
erDiagram
    sim_payers {
        bigint id PK
    }
    sim_facilities {
        bigint id PK
    }
    sim_service_units {
        bigint id PK
    }
    sim_employees {
        bigint id PK
    }
    sim_service_types {
        bigint id PK
    }
    sim_beds {
        bigint id PK
    }
    sim_patients {
        bigint id PK
        string rm_number UK "SIM-000123, tetap seumur hidup"
        string name "fiktif"
        string nik "fiktif, awalan 9999"
        date birth_date
        enum sex "male, female"
        text address
        string phone
        bigint default_payer_id FK "sim_payers.id"
        string jkn_number "fiktif"
    }
    sim_visits {
        bigint id PK
        string visit_number UK "KJ-20261222-0001, baru tiap kunjungan"
        bigint sim_patient_id FK
        bigint sim_facility_id FK
        bigint sim_service_unit_id FK "poli tujuan saat ini"
        bigint doctor_id FK "sim_employees.id"
        bigint sim_payer_id FK
        enum visit_type "outpatient, emergency, inpatient"
        enum status "registered, waiting, in_service, done, cancelled"
        datetime registered_at
        datetime called_at
        datetime started_at
        datetime finished_at
        datetime cancelled_at
        text cancel_reason
    }
    sim_queue_tickets {
        bigint id PK
        bigint sim_visit_id FK
        bigint sim_service_unit_id FK
        date queue_date
        int number
        enum status "waiting, called, skipped, done"
    }
    sim_visit_transfers {
        bigint id PK
        bigint sim_visit_id FK
        bigint from_unit_id FK "sim_service_units.id"
        bigint to_unit_id FK "sim_service_units.id"
        text reason
        datetime transferred_at
    }
    sim_referrals {
        bigint id PK
        bigint sim_visit_id FK
        string destination "faskes tujuan (fiktif)"
        text reason
        datetime referred_at
    }
    sim_ancillary_orders {
        bigint id PK
        bigint sim_visit_id FK
        bigint sim_service_unit_id FK "lab / radiologi / farmasi"
        bigint sim_service_type_id FK
        enum status "requested, processing, done"
        datetime requested_at
        datetime processing_at
        datetime completed_at
        text result_text "fiktif, dari paket data"
    }
    sim_visit_services {
        bigint id PK
        bigint sim_visit_id FK
        bigint sim_service_type_id FK
        bigint sim_ancillary_order_id FK "boleh kosong"
        decimal qty
        decimal unit_price "DIBEKUKAN dari tarif saat itu"
        decimal amount "qty x unit_price"
        enum status "pending, done, cancelled"
        datetime performed_at
    }
    sim_admissions {
        bigint id PK
        bigint sim_visit_id FK,UK "satu admisi per kunjungan"
        enum entry_source "from_visit, direct"
        enum bed_class_entitlement "hak kelas"
        datetime admitted_at
        datetime discharged_at
        enum discharge_status "recovered, referred, own_request, deceased, other"
    }
    sim_bed_occupancies {
        bigint id PK
        bigint sim_admission_id FK
        bigint sim_bed_id FK
        datetime from_at
        datetime to_at "kosong = masih menempati"
        text move_reason
        bigint active_bed_id UK "kolom bantu: = sim_bed_id selama to_at kosong"
    }

    sim_patients ||--o{ sim_visits : "datang berkali-kali"
    sim_payers ||--o{ sim_patients : "penjamin default"
    sim_payers ||--o{ sim_visits : "dijamin"
    sim_facilities ||--o{ sim_visits : "di fasilitas"
    sim_service_units ||--o{ sim_visits : "tujuan"
    sim_employees ||--o{ sim_visits : "dokter simulasi"
    sim_visits ||--o{ sim_queue_tickets : "nomor antrean"
    sim_visits ||--o{ sim_visit_transfers : "alih poli"
    sim_visits ||--o{ sim_referrals : "rujukan"
    sim_visits ||--o{ sim_ancillary_orders : "minta penunjang"
    sim_service_types ||--o{ sim_ancillary_orders : "jenis"
    sim_visits ||--o{ sim_visit_services : "layanan diterima"
    sim_service_types ||--o{ sim_visit_services : "jenis layanan"
    sim_ancillary_orders ||--o| sim_visit_services : "jadi layanan"
    sim_visits ||--o| sim_admissions : "rawat inap"
    sim_admissions ||--|{ sim_bed_occupancies : "riwayat tempat tidur"
    sim_beds ||--o{ sim_bed_occupancies : "ditempati"
```

## Penjelasan tiap tabel

| Tabel | Untuk apa | Aturan penting |
|---|---|---|
| `sim_patients` | Identitas pasien fiktif (indeks pasien) | Sebelum membuat pasien baru, **cek calon duplikat** (nama + tanggal lahir + NIK). Pasien lama **tidak boleh** dapat no. RM baru |
| `sim_visits` | Satu kali kedatangan pasien | Selalu dapat **no. kunjungan baru**. Empat waktu (daftar, panggil, mulai, selesai) dipakai untuk menghitung waktu tunggu di U-03 |
| `sim_queue_tickets` | Nomor antrean per poli per hari | `unique(sim_workspace_id, sim_service_unit_id, queue_date, number)`. Alih poli menerbitkan tiket baru di poli tujuan |
| `sim_visit_transfers` | Catatan alih poli | Poli tujuan di `sim_visits` ikut diperbarui, dan riwayatnya tersimpan di sini |
| `sim_referrals` | Rujukan keluar | Tujuan rujukan hanya teks fiktif |
| `sim_ancillary_orders` | Permintaan lab/radiologi/farmasi | Hasilnya **teks fiktif yang disiapkan dosen** di paket data. Aplikasi tidak menafsirkan hasil. Saat status `done`, otomatis dibuat baris `sim_visit_services` |
| `sim_visit_services` | Semua layanan yang diterima pada kunjungan itu | **Sumber tagihan U-05B.** `unit_price` disalin dari tarif yang berlaku saat itu. Biaya kamar dihitung saat pulang: jumlah hari × tarif kelas |
| `sim_admissions` | Episode rawat inap | Selalu terikat ke satu kunjungan (tipe `inpatient`). Admisi langsung tetap membuat kunjungan dulu (`entry_source = direct`) |
| `sim_bed_occupancies` | Riwayat tempat tidur: masuk, pindah, keluar | **Satu tempat tidur tidak boleh dipakai dua episode aktif.** Kolom `active_bed_id` adalah *generated column* (`IF(to_at IS NULL, sim_bed_id, NULL)`) dengan indeks unik bersama `sim_workspace_id`, sehingga database menolak data yang dobel. Pindah kamar = tutup baris lama (`to_at`) + buka baris baru, dalam satu transaksi |

## Uji penerimaan yang harus lolos (dokumen Bu Arum)

- Pasien lama memakai no. RM lama, kunjungannya mendapat nomor baru.
- Tempat tidur tidak dapat dipakai dua episode aktif.
- Riwayat kunjungan cocok dengan status hunian tempat tidur.
