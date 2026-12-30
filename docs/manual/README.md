# Manual Book SILAKES

> **SILAKES** (Sistem Informasi Laboratorium Administrasi Kesehatan): web praktikum dan pengelolaan
> laboratorium simulasi Prodi S1 Administrasi Kesehatan.
> Manual ini menjelaskan cara memakai web dari nol sampai fitur terbaru. Bacalah berurutan bila
> baru pertama kali, atau langsung lompat lewat **Peta cepat** di bawah.

**Versi manual:** 30 Des 2026 · bab 1–14 menjelaskan fitur **Tahap 1**. **Tahap 2 selesai** (impor & pertukaran
data U-03, SDM, keuangan lanjutan, logistik, Puskesmas, pantau sesi, cadangan & pemulihan): cara memakainya ada di
**[Modul Cara Pakai SILAKES Tahap 2](../modul/Modul-Cara-Pakai-SILAKES-Tahap-2.pdf)**. **Tahap 3 selesai** (umpan balik
otomatis & analitik CPMK, pengembangan U-05A/B/C, U-04 Mutu & Keselamatan Pasien, mutu laboratorium, galeri & REKA):
lihat **[Modul Cara Pakai SILAKES Tahap 3](../modul/Modul-Cara-Pakai-SILAKES-Tahap-3.pdf)**. Lihat
[Riwayat pembaruan](15-riwayat-pembaruan.md) dan [Kesesuaian dokumen](16-kesesuaian-dokumen.md).

![Beranda publik SILAKES](img/177-beranda-publik.jpg)

---

## Daftar isi

| Bab | Isi | Untuk siapa |
|---|---|---|
| [1. Pengenalan](01-pengenalan.md) | SILAKES itu apa, tiga pilar, istilah penting, aturan data fiktif, fitur yang sudah ada | Semua (wajib dibaca dulu) |
| [2. Menyalakan web](02-menyalakan-web.md) | Menjalankan web di komputer, akun demo, mengembalikan data demo | Pengembang / admin teknis |
| [3. Masuk & akun](03-masuk-dan-akun.md) | **Halaman publik** (beranda, unit praktik, jadwal lab, tata tertib), login, tampilan umum, "Masuk sebagai", ganti kata sandi, keluar | Semua |
| [4. Kepala Lab](04-kepala-lab.md) | Beranda, membuat akun dosen/mahasiswa/laboran, impor dari Excel, **memantau kelas**, **data induk akademik** (unit, mata kuliah & CPMK, semester, ruang), **menyetujui pemakaian ruang**, **memantau lab & laporan kegiatan**, **mengganti gambar tampilan** | Kepala Lab |
| [5. Dosen](05-dosen.md) | **Kelas & kelompok**, **templat rubrik**, **wizard skenario** (briefing, paket data, langkah, rubrik), terbitkan & **jadwalkan sesi**, sesi praktikum: siapkan, buka, atur peran, pantau, reset, tutup, penilaian rubrik, rekap nilai, **pemakaian ruang**, **pinjam alat**, **lapor kerusakan**, **logbook sesi** | Dosen |
| [6. Mahasiswa](06-mahasiswa.md) | Presensi, ruang simulasi, checklist langkah, refleksi, kumpulkan hasil, nilai, **pinjam alat**, **lapor kerusakan** | Mahasiswa |
| [7. Laboran](07-laboran.md) | **Jadwal & pemesanan ruang**, **inventaris + label QR & foto**, **peminjaman**, **kerusakan**, **pemeliharaan**, **checklist kesiapan/penutupan/K3**, **logbook otomatis**, **laporan kegiatan** | Laboran (Kepala Lab: memantau) |
| [8. Ruang simulasi](08-ruang-simulasi.md) | Cara kerja ruang simulasi, "Bertugas sebagai", peran dan menunya, mode baca, **data induk & tarif**, **matriks hak akses** | Mahasiswa & dosen |
| [9. U-01 Pelayanan](09-u01-pelayanan.md) | Pendaftaran, **cetak tiket antrean & kartu pasien**, antrean, kunjungan, penunjang, rawat inap | Mahasiswa & dosen |
| [10. U-02 Rekam Medis](10-u02-rekam-medis.md) | Indeks & berkas, RME, kelengkapan, kode, finalisasi, adendum, kerahasiaan, **hasil penunjang & lampiran**, **indeks kasus** | Mahasiswa & dosen |
| [11. U-05B Tagihan & Kasir](11-u05b-tagihan-kasir.md) | Tagihan, pembayaran, kuitansi, koreksi, rekap kas, **tarif per periode** | Mahasiswa & dosen |
| [12. U-03 Sistem Informasi](12-u03-sistem-informasi.md) | Dasbor, indikator (BOR/ALOS/BTO/TOI dll.), rekap, laporan draf/final, ekspor Excel/CSV/PDF, data sumber | Mahasiswa & dosen |
| [13. Latihan lengkap](13-latihan-lengkap.md) | Latihan A–J langkah demi langkah: dari loket sampai lunas, masuk laporan, dinilai, menyusun skenario sendiri, tarif, indeks kasus & lampiran RME, kelas, kelompok & templat rubrik, sampai **satu hari di lab** (ruang, pinjam alat, checklist, logbook) | Semua (praktik) |
| [14. Tanya jawab & masalah umum](14-faq.md) | "Kok tombolnya tidak ada?", akses ditolak, lupa sandi, dll. | Semua |
| [15. Riwayat pembaruan](15-riwayat-pembaruan.md) | Fitur apa yang ditambahkan di tiap langkah | Semua |
| [16. Kesesuaian dengan dokumen acuan](16-kesesuaian-dokumen.md) | Daftar periksa: setiap permintaan dokumen rancangan dosen & Panduan Standar Minimal Lab, sudah ada atau belum | Dosen, Kepala Lab, pengembang |

---

## Peta cepat: "Saya mau …"

| Saya mau … | Baca |
|---|---|
| Paham dulu web ini untuk apa | [Bab 1](01-pengenalan.md) |
| Menyalakan web di laptop sendiri | [Bab 2](02-menyalakan-web.md) |
| Melihat unit praktik, jadwal lab, atau tata tertib tanpa login | [Bab 3.0](03-masuk-dan-akun.md#30-halaman-publik-tanpa-masuk) |
| Login pertama kali / ganti kata sandi | [Bab 3](03-masuk-dan-akun.md) |
| Membuat akun dosen, mahasiswa, atau laboran | [Bab 4 › Tambah pengguna](04-kepala-lab.md#41-menambah-satu-pengguna) |
| Membuat banyak akun mahasiswa sekaligus | [Bab 4 › Impor dari Excel](04-kepala-lab.md#44-impor-banyak-pengguna-dari-excel) |
| Menambah mata kuliah, CPMK, semester, atau ruang | [Bab 4.6](04-kepala-lab.md#46-data-induk-akademik) |
| Membuat kelas dan memasukkan mahasiswa (tempel daftar NIM) | [Bab 5.17](05-dosen.md#517-kelas--kelompok) |
| Membagi kelompok otomatis | [Bab 5.17 c](05-dosen.md#c-membagi-kelompok) |
| Menyusun templat rubrik yang bisa dipakai ulang | [Bab 5.18](05-dosen.md#518-templat-rubrik) |
| Menyusun skenario praktikum baru | [Bab 5.2](05-dosen.md#52-membuat-skenario-lewat-wizard) |
| Menjadwalkan sesi praktikum untuk kelas | [Bab 5.4](05-dosen.md#54-menjadwalkan-sesi-untuk-kelas) |
| Memulai praktikum di kelas | [Bab 5.8](05-dosen.md#58-menyiapkan-lalu-membuka-sesi) |
| Memberi mahasiswa peran Kasir / Rekam Medis, dst. | [Bab 5 › Atur peran](05-dosen.md#59-mengatur-peran-simulasi-mahasiswa) |
| Mengembalikan ruang simulasi ke data awal | [Bab 5 › Reset](05-dosen.md#511-arsipkan-lalu-reset-ruang-simulasi) |
| Ikut praktikum sebagai mahasiswa | [Bab 6](06-mahasiswa.md) |
| Mendaftarkan pasien dan melayani di poli | [Bab 9](09-u01-pelayanan.md) |
| Mencetak tiket antrean atau kartu pasien | [Bab 9.1 d](09-u01-pelayanan.md#d-mencetak-tiket-antrean--kartu-pasien) |
| Melihat data induk (unit, bangsal, pegawai, tarif) | [Bab 8.7](08-ruang-simulasi.md#87-data-induk--tarif) |
| Mengubah tarif layanan mulai tanggal tertentu | [Bab 11.8](11-u05b-tagihan-kasir.md#118-tarif-per-periode-bagian-keuangan) |
| Tahu peran mana boleh melakukan apa | [Bab 8.8](08-ruang-simulasi.md#88-peran--hak-akses) |
| Mengisi dan memfinalisasi RME | [Bab 10](10-u02-rekam-medis.md) |
| Melampirkan hasil lab tiruan ke RME | [Bab 10.11](10-u02-rekam-medis.md#1011-hasil-penunjang--lampiran-simulasi-di-rme) |
| Melihat indeks diagnosis, tindakan, atau dokter | [Bab 10.12](10-u02-rekam-medis.md#1012-indeks-kasus-diagnosis-tindakan-dokter) |
| Membuat tagihan dan menerima pembayaran | [Bab 11](11-u05b-tagihan-kasir.md) |
| Membaca dasbor dan indikator rumah sakit | [Bab 12](12-u03-sistem-informasi.md) |
| Arti BOR, ALOS, BTO, TOI dengan contoh hitungan | [Bab 12.3](12-u03-sistem-informasi.md#123-memahami-indikator-penjelasan-sederhana) |
| Membuat laporan bulanan dan mengekspornya ke Excel/PDF | [Bab 12.5](12-u03-sistem-informasi.md#125-menyimpan-laporan-draf-lalu-final) |
| Mengumpulkan hasil praktik + refleksi | [Bab 6.6](06-mahasiswa.md#66-menulis-refleksi--mengumpulkan-hasil) |
| Melihat nilai dan umpan balik dosen | [Bab 6.8](06-mahasiswa.md#68-melihat-nilai) |
| Menutup sesi praktikum | [Bab 5.12](05-dosen.md#512-menutup-sesi) |
| Menilai hasil kerja kelompok dengan rubrik | [Bab 5.14](05-dosen.md#514-menilai-dengan-rubrik) |
| Mengunduh rekap nilai ke Excel / PDF | [Bab 5.15](05-dosen.md#515-rekap-nilai--unduh) |
| Mencoba seluruh alur dari awal sampai akhir | [Bab 13](13-latihan-lengkap.md) |
| Tombol yang saya cari tidak muncul | [Bab 14](14-faq.md) |
| Mengajukan pemakaian ruang untuk penelitian/pelatihan | [Bab 5.20](05-dosen.md#520-pemakaian-ruang) |
| Menyetujui atau menolak pemakaian ruang | [Bab 7.1](07-laboran.md#71-jadwal-ruang--pemesanan) |
| Meminjam alat lab | [Bab 6.10](06-mahasiswa.md#610-pinjam-alat) |
| Melaporkan alat yang rusak | [Bab 5.21](05-dosen.md#521-lapor-kerusakan-alat) |
| Menambah alat ke inventaris dan mencetak label QR | [Bab 7.2](07-laboran.md#72-inventaris-alat) |
| Memproses peminjaman dan pengembalian alat | [Bab 7.5](07-laboran.md#75-peminjaman-alat) |
| Mencatat pemeliharaan alat | [Bab 7.4](07-laboran.md#74-pemeliharaan-berkala) |
| Mengisi checklist kesiapan, penutupan, atau K3 | [Bab 7.6](07-laboran.md#76-checklist-kesiapan-penutupan-dan-k3) |
| Melihat atau mencetak logbook lab (Lampiran 3) | [Bab 7.7](07-laboran.md#77-logbook-pemakaian-lab) |
| Membuat laporan kegiatan lab bulanan untuk Prodi | [Bab 7.8](07-laboran.md#78-laporan-kegiatan-lab) |
| Mengganti gambar beranda, kartu unit, atau ilustrasi lain | [Bab 4.8](04-kepala-lab.md#48-mengganti-gambar-tampilan) |
| Mengecek apakah permintaan dokumen dosen sudah dibuat semua | [Bab 16](16-kesesuaian-dokumen.md) |

---

## Cara membaca manual ini

- **Teks tebal** = nama tombol, menu, atau kolom persis seperti di layar. Contoh: klik **Siapkan sesi**.
- `Huruf seperti ini` = nilai yang diketik, contoh `9926010009`, atau nomor dari sistem, contoh `SIM-000007`.
- Tanda › berarti "lalu pilih". Contoh: **Pengaturan akun › Keamanan**.
- 💡 = tips, ⚠️ = hal yang perlu diperhatikan.
- Semua gambar diambil dari web yang sedang berjalan, memakai akun demo dan data fiktif.

> ⚠️ **Semua data di SILAKES fiktif.** Pasien, pegawai, dan rumah sakitnya buatan. Jangan pernah
> memasukkan data pasien sungguhan, termasuk untuk "contoh".
