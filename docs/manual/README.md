# Manual Book SILAKES

> **SILAKES** (Sistem Informasi Laboratorium Administrasi Kesehatan): web praktikum dan pengelolaan
> laboratorium simulasi Prodi S1 Administrasi Kesehatan.
> Manual ini menjelaskan cara memakai web dari nol sampai fitur terbaru. Bacalah berurutan bila
> baru pertama kali, atau langsung lompat lewat **Peta cepat** di bawah.

**Versi manual:** 22 Des 2026 · sesuai kode sampai *Langkah 2d-2 (Tagihan & Kasir)*.
Setiap ada fitur baru, manual ini ikut diperbarui. Lihat [Riwayat pembaruan](14-riwayat-pembaruan.md).

![Halaman masuk SILAKES](img/01-login.jpg)

---

## Daftar isi

| Bab | Isi | Untuk siapa |
|---|---|---|
| [1. Pengenalan](01-pengenalan.md) | SILAKES itu apa, tiga pilar, istilah penting, aturan data fiktif, fitur yang sudah ada | Semua (wajib dibaca dulu) |
| [2. Menyalakan web](02-menyalakan-web.md) | Menjalankan web di komputer, akun demo, mengembalikan data demo | Pengembang / admin teknis |
| [3. Masuk & akun](03-masuk-dan-akun.md) | Login, tampilan umum, "Masuk sebagai", ganti kata sandi, keluar | Semua |
| [4. Kepala Lab](04-kepala-lab.md) | Beranda, membuat akun dosen/mahasiswa/laboran, impor dari Excel | Kepala Lab |
| [5. Dosen](05-dosen.md) | Sesi praktikum: siapkan, buka, kode presensi, atur peran, pantau, reset | Dosen |
| [6. Mahasiswa](06-mahasiswa.md) | Presensi dan masuk ruang simulasi | Mahasiswa |
| [7. Laboran](07-laboran.md) | Beranda laboran (fitur lab menyusul) | Laboran |
| [8. Ruang simulasi](08-ruang-simulasi.md) | Cara kerja ruang simulasi, "Bertugas sebagai", peran dan menunya | Mahasiswa & dosen |
| [9. U-01 Pelayanan](09-u01-pelayanan.md) | Pendaftaran, antrean, kunjungan, penunjang, rawat inap | Mahasiswa & dosen |
| [10. U-02 Rekam Medis](10-u02-rekam-medis.md) | Indeks & berkas, RME, kelengkapan, kode, finalisasi, adendum, kerahasiaan | Mahasiswa & dosen |
| [11. U-05B Tagihan & Kasir](11-u05b-tagihan-kasir.md) | Tagihan, pembayaran, kuitansi, koreksi, rekap kas | Mahasiswa & dosen |
| [12. Latihan lengkap](12-latihan-lengkap.md) | Satu pasien dari loket sampai lunas, langkah demi langkah | Semua (praktik) |
| [13. Tanya jawab & masalah umum](13-faq.md) | "Kok tombolnya tidak ada?", akses ditolak, lupa sandi, dll. | Semua |
| [14. Riwayat pembaruan](14-riwayat-pembaruan.md) | Fitur apa yang ditambahkan di tiap langkah | Semua |

---

## Peta cepat: "Saya mau …"

| Saya mau … | Baca |
|---|---|
| Paham dulu web ini untuk apa | [Bab 1](01-pengenalan.md) |
| Menyalakan web di laptop sendiri | [Bab 2](02-menyalakan-web.md) |
| Login pertama kali / ganti kata sandi | [Bab 3](03-masuk-dan-akun.md) |
| Membuat akun dosen, mahasiswa, atau laboran | [Bab 4 › Tambah pengguna](04-kepala-lab.md#41-menambah-satu-pengguna) |
| Membuat banyak akun mahasiswa sekaligus | [Bab 4 › Impor dari Excel](04-kepala-lab.md#44-impor-banyak-pengguna-dari-excel) |
| Memulai praktikum di kelas | [Bab 5](05-dosen.md) |
| Memberi mahasiswa peran Kasir / Rekam Medis, dst. | [Bab 5 › Atur peran](05-dosen.md#54-mengatur-peran-simulasi-mahasiswa) |
| Mengembalikan ruang simulasi ke data awal | [Bab 5 › Reset](05-dosen.md#56-arsipkan-lalu-reset-ruang-simulasi) |
| Ikut praktikum sebagai mahasiswa | [Bab 6](06-mahasiswa.md) |
| Mendaftarkan pasien dan melayani di poli | [Bab 9](09-u01-pelayanan.md) |
| Mengisi dan memfinalisasi RME | [Bab 10](10-u02-rekam-medis.md) |
| Membuat tagihan dan menerima pembayaran | [Bab 11](11-u05b-tagihan-kasir.md) |
| Mencoba seluruh alur dari awal sampai akhir | [Bab 12](12-latihan-lengkap.md) |
| Tombol yang saya cari tidak muncul | [Bab 13](13-faq.md) |

---

## Cara membaca manual ini

- **Teks tebal** = nama tombol, menu, atau kolom persis seperti di layar. Contoh: klik **Siapkan sesi**.
- `Huruf seperti ini` = nilai yang diketik, contoh `9926010009`, atau nomor dari sistem, contoh `SIM-000007`.
- Tanda › berarti "lalu pilih". Contoh: **Pengaturan akun › Keamanan**.
- 💡 = tips, ⚠️ = hal yang perlu diperhatikan.
- Semua gambar diambil dari web yang sedang berjalan, memakai akun demo dan data fiktif.

> ⚠️ **Semua data di SILAKES fiktif.** Pasien, pegawai, dan rumah sakitnya buatan. Jangan pernah
> memasukkan data pasien sungguhan, termasuk untuk "contoh".
