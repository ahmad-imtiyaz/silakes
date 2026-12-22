# 06 — U-05B Tagihan & Kasir, U-03 Rekap & Laporan

Ujung alur satu pasien: layanan yang **selesai** di U-01 menjadi **tagihan**, kasir mencatat **pembayaran**, lalu semua angka masuk ke **dasbor dan laporan** U-03.

> Semua tabel di sini punya `sim_workspace_id` (tidak digambar).

```mermaid
erDiagram
    sim_visits {
        bigint id PK
    }
    sim_visit_services {
        bigint id PK
    }
    sim_payers {
        bigint id PK
    }
    sim_facilities {
        bigint id PK
    }
    users {
        bigint id PK
    }
    sim_bills {
        bigint id PK
        bigint sim_visit_id FK,UK "satu tagihan per kunjungan"
        string bill_number UK
        bigint sim_payer_id FK
        decimal total_amount
        decimal paid_amount
        enum status "open, final, partially_paid, paid, cancelled"
        datetime finalized_at
    }
    sim_bill_items {
        bigint id PK
        bigint sim_bill_id FK
        bigint sim_visit_service_id FK,UK "satu layanan sekali tagih"
        string description
        decimal qty
        decimal unit_price
        decimal amount
    }
    sim_payments {
        bigint id PK
        bigint sim_bill_id FK
        string receipt_number UK "no. kuitansi"
        enum method "cash, non_cash, guarantor"
        decimal amount "negatif = koreksi"
        datetime paid_at
        bigint corrects_payment_id FK "boleh kosong"
        text correction_reason
        bigint received_by FK "users.id"
        bigint approved_by FK "users.id, wajib untuk koreksi"
    }
    sim_reports {
        bigint id PK
        bigint sim_facility_id FK
        enum type "visits, wait_time, bed_indicators, top_diagnoses, revenue, record_completeness"
        date period_start
        date period_end
        json filters
        json result_snapshot "diisi saat final"
        enum status "draft, final"
        bigint generated_by FK "users.id"
        datetime finalized_at
    }

    sim_visits ||--o| sim_bills : "ditagih"
    sim_payers ||--o{ sim_bills : "penjamin"
    sim_bills ||--|{ sim_bill_items : "rincian"
    sim_visit_services ||--o| sim_bill_items : "jadi rincian"
    sim_bills ||--o{ sim_payments : "dibayar"
    sim_payments ||--o{ sim_payments : "dikoreksi oleh"
    users ||--o{ sim_payments : "kasir"
    sim_facilities ||--o{ sim_reports : "laporan"
    users ||--o{ sim_reports : "dibuat"
```

## Penjelasan tiap tabel

| Tabel | Untuk apa | Aturan penting |
|---|---|---|
| `sim_bills` | Tagihan per kunjungan | Dibuat dari layanan berstatus `done`. Sisa tagihan = `total_amount − paid_amount`. Tagihan `final` tidak bisa ditambah rincian lagi |
| `sim_bill_items` | Rincian tagihan | Satu layanan hanya bisa ditagih **sekali** (`sim_visit_service_id` unik). Harga diambil dari `unit_price` yang sudah dibekukan |
| `sim_payments` | Pembayaran dan kuitansi | Boleh bayar sebagian. Kesalahan dikoreksi dengan **baris baru bernilai negatif** yang menunjuk ke pembayaran yang dikoreksi. Koreksi wajib punya alasan dan persetujuan |
| `sim_reports` | Laporan yang disimpan | Saat masih draf, angkanya dihitung langsung. Saat **final**, angka disalin ke `result_snapshot` dan tidak berubah lagi |

## Dasbor U-03: dihitung langsung dari data, tanpa tabel tambahan

| Angka | Sumber | Rumus |
|---|---|---|
| Jumlah kunjungan | `sim_visits` (selain batal) | dihitung per unit / periode / penjamin |
| Median waktu tunggu | `sim_visits` | median dari (`started_at − registered_at`) |
| Status tempat tidur | `sim_beds`, `sim_bed_occupancies` | terisi / kosong / dibersihkan |
| **BOR** | hunian & tempat tidur | hari perawatan ÷ (jumlah TT × hari periode) × 100% |
| **LOS** | admisi yang sudah pulang | total lama dirawat ÷ jumlah pasien keluar |
| **BTO** | admisi yang sudah pulang | jumlah pasien keluar ÷ jumlah TT |
| **TOI** | hunian & tempat tidur | (jumlah TT × hari periode − hari perawatan) ÷ jumlah pasien keluar |
| 10 besar diagnosis | `sim_record_codes` (utama, terverifikasi) | dihitung per kode |
| Kelengkapan RME | `sim_completeness_checks` | lengkap ÷ total diperiksa × 100% |
| Pendapatan | `sim_payments` | jumlah per periode / per penjamin |

**Aturan "angka sama":** dasbor dan ekspor memakai **satu kelas penghitung yang sama** (`app/Simulation/Reports/...`). Dengan filter yang sama, hasilnya pasti identik (uji penerimaan U-03).

## Uji penerimaan yang harus lolos

- Tagihan cocok dengan transaksi layanan (U-05).
- Rekap dasbor dan ekspor memakai filter yang sama dan menghasilkan angka yang sama (U-03).
