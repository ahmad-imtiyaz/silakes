# 08 — Alur Utama

ERD menjelaskan **apa** yang disimpan. File ini menjelaskan **bagaimana** datanya bergerak.

## A. Siklus satu sesi praktikum (Bab 6.2)

```mermaid
flowchart TD
    A["Dosen menyusun skenario<br/>pilih paket data, rubrik, peran, langkah"] --> B["Dosen menjadwalkan sesi<br/>practicum_sessions + bookings"]
    B --> C{"Ruang bentrok /<br/>kapasitas lebih?"}
    C -- ya --> B
    C -- tidak --> D["Laboran mengisi checklist kesiapan<br/>checklist_runs (readiness)"]
    D --> E["Sesi dibuka<br/>workspace dibuat + diisi paket data<br/>dosen membagi peran simulasi"]
    E --> F["Mahasiswa presensi dengan kode<br/>attendances"]
    F --> G["Mahasiswa mengerjakan simulasi<br/>(alur B di bawah)"]
    G --> H["Mahasiswa mengumpulkan + refleksi<br/>submissions"]
    H --> I["Sesi ditutup<br/>logbook otomatis + checklist penutupan"]
    I --> J["Dosen menilai dengan rubrik<br/>assessment_scores → nilai akhir"]
```

## B. Alur satu pasien (inti Tahap 1)

```mermaid
flowchart LR
    subgraph U01["U-01 Pelayanan"]
        P1["Cari pasien<br/>(cek duplikat)"] --> P2["Pasien baru: buat no. RM<br/>Pasien lama: pakai no. RM lama"]
        P2 --> P3["Buat kunjungan<br/>no. kunjungan BARU"]
        P3 --> P4["Tiket antrean"]
        P4 --> P5["Dilayani di poli<br/>(+ penunjang, alih poli)"]
        P5 --> P6{"Rawat inap?"}
        P6 -- ya --> P7["Admisi + tempat tidur<br/>pindah kamar, pulang"]
        P6 -- tidak --> P8["Kunjungan selesai"]
        P7 --> P8
    end
    subgraph U02["U-02 Rekam Medis"]
        R1["RME dibuka dari<br/>no. kunjungan"] --> R2["Isi formulir → kode<br/>→ cek kelengkapan"]
        R2 --> R3["Final<br/>(koreksi = adendum)"]
    end
    subgraph U05["U-05B Kasir"]
        K1["Layanan selesai<br/>→ rincian tagihan"] --> K2["Pembayaran<br/>→ kuitansi"]
    end
    subgraph U03["U-03 Laporan"]
        L1["Dasbor & laporan<br/>kunjungan, BOR/LOS, diagnosis, pendapatan"]
    end
    P3 --> R1
    P8 --> K1
    P8 --> L1
    R3 --> L1
    K2 --> L1
```

## C. Perubahan status

### Kunjungan (`sim_visits.status`)

```mermaid
stateDiagram-v2
    [*] --> registered: didaftarkan
    registered --> waiting: dapat antrean
    waiting --> in_service: dipanggil & dilayani
    in_service --> done: selesai / pulang
    registered --> cancelled: batal
    waiting --> cancelled: batal
    done --> [*]
    cancelled --> [*]
```

### RME (`sim_medical_records.status`)

```mermaid
stateDiagram-v2
    [*] --> draft: dibuka dari kunjungan
    draft --> verified: diverifikasi petugas RM
    verified --> draft: dikembalikan (tidak lengkap)
    verified --> final: difinalisasi
    final --> final: adendum (versi +1)
```

### Tagihan (`sim_bills.status`)

```mermaid
stateDiagram-v2
    [*] --> open: layanan selesai mulai ditagih
    open --> final: tagihan dikunci
    final --> partially_paid: bayar sebagian
    final --> paid: lunas
    partially_paid --> paid: pelunasan
    open --> cancelled: kunjungan batal
```

### Sesi praktikum (`practicum_sessions.status`)

```mermaid
stateDiagram-v2
    [*] --> planned: dijadwalkan
    planned --> ready: checklist kesiapan OK
    ready --> running: sesi dibuka
    running --> closed: sesi ditutup
    closed --> evaluated: semua dinilai
```

## D. Reset workspace (arsip dulu, baru reset)

```mermaid
sequenceDiagram
    actor Dosen
    participant App as SILAKES
    participant DB as Database
    participant S as Storage
    Dosen->>App: Klik "Reset workspace" + isi alasan
    App->>DB: Ambil semua data sim_* milik workspace
    App->>S: Simpan sebagai berkas arsip JSON
    App->>DB: Catat sim_workspace_archives
    App->>DB: Hapus data sim_* milik workspace
    App->>DB: Salin ulang payload paket data
    App->>DB: reset_count + 1, seeded_at = sekarang
    App-->>Dosen: Workspace kembali ke data awal
```

Semua langkah di atas berjalan dalam **satu transaksi database**. Kalau ada yang gagal di tengah, semuanya dibatalkan, sehingga data tidak setengah terhapus.
