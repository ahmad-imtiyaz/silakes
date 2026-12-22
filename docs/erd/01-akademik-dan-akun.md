# 01 — Akun & Akademik

Tabel-tabel "dunia kampus": siapa penggunanya, mata kuliah apa, kelas mana, dan siapa anggota kelompoknya.

```mermaid
erDiagram
    users {
        bigint id PK
        string name
        string email UK
        string nim UK "mahasiswa, boleh kosong"
        string nidn UK "dosen, boleh kosong"
        string password "disimpan ter-hash"
        string avatar_path "boleh kosong"
        bool is_active
        datetime last_login_at
    }
    roles {
        bigint id PK
        string name UK "kepala_lab, dosen, mahasiswa, laboran"
    }
    model_has_roles {
        bigint role_id FK
        bigint model_id FK "users.id"
    }
    units {
        bigint id PK
        string code UK "U-01 s.d. U-06"
        string name
        text focus
        text description
        string color
        string illustration_path
    }
    courses {
        bigint id PK
        string code UK
        string name
        int credits "SKS"
    }
    course_unit {
        bigint course_id FK
        bigint unit_id FK
    }
    cpmks {
        bigint id PK
        bigint course_id FK
        string code
        text description
    }
    academic_terms {
        bigint id PK
        string name "Genap 2026/2027"
        date starts_on
        date ends_on
        bool is_active "hanya satu yang aktif"
    }
    rooms {
        bigint id PK
        string name
        string zone
        int capacity
        decimal area_m2
        text notes
    }
    practicum_classes {
        bigint id PK
        bigint course_id FK
        bigint academic_term_id FK
        bigint lecturer_id FK "users.id (dosen)"
        string name "rombel, mis. 4A"
    }
    practicum_class_student {
        bigint practicum_class_id FK
        bigint user_id FK
    }
    practicum_groups {
        bigint id PK
        bigint practicum_class_id FK
        string name
    }
    practicum_group_user {
        bigint practicum_group_id FK
        bigint user_id FK
    }

    users ||--o{ model_has_roles : "punya peran"
    roles ||--o{ model_has_roles : "dipegang"
    courses ||--o{ course_unit : ""
    units ||--o{ course_unit : ""
    courses ||--o{ cpmks : "punya"
    courses ||--o{ practicum_classes : "dibuka sebagai"
    academic_terms ||--o{ practicum_classes : "pada semester"
    users ||--o{ practicum_classes : "diampu dosen"
    practicum_classes ||--o{ practicum_class_student : "berisi"
    users ||--o{ practicum_class_student : "ikut kelas"
    practicum_classes ||--o{ practicum_groups : "dibagi jadi"
    practicum_groups ||--o{ practicum_group_user : "beranggota"
    users ||--o{ practicum_group_user : "masuk kelompok"
```

## Penjelasan tiap tabel

| Tabel | Untuk apa | Aturan penting |
|---|---|---|
| `users` | Semua akun: mahasiswa, dosen, laboran, kepala lab | Login pakai NIM, NIDN, **atau** email. Tidak ada daftar mandiri; akun dibuat admin atau diimpor dari Excel |
| `roles`, `model_has_roles` | Peran aplikasi (dari paket `spatie/laravel-permission`) | Satu user boleh punya lebih dari satu peran. Paket ini juga membuat tabel `permissions`, `model_has_permissions`, `role_has_permissions` (tidak digambar) |
| `units` | 6 unit praktik U-01…U-06 | Diisi seeder, jarang berubah. Punya gambar ilustrasi untuk kartu di beranda |
| `courses` + `course_unit` | Mata kuliah dan unit yang dipakainya | Pemetaan sesuai `AGENT.md` §1 (Bab 6.3) |
| `cpmks` | Capaian pembelajaran mata kuliah | Nanti ditautkan ke skenario |
| `academic_terms` | Semester | Hanya satu yang `is_active`, dan tampil di topbar |
| `rooms` | Ruang lab | `capacity` dipakai untuk menolak booking yang kelebihan peserta (2,5 m²/mahasiswa) |
| `practicum_classes` + `practicum_class_student` | Kelas praktikum (rombel) per semester | Satu kelas = satu mata kuliah + satu semester + satu dosen |
| `practicum_groups` + `practicum_group_user` | Kelompok di dalam kelas. Tidak memakai nama `groups` karena itu kata khusus di MySQL 8 | Satu mahasiswa hanya boleh di satu kelompok per kelas (dicek di aplikasi) |
