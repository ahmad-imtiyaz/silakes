# Bab 13 · Latihan lengkap (langkah demi langkah)

[← Bab 12](12-u03-sistem-informasi.md) · [Daftar isi](README.md) · [Bab 14 →](14-faq.md)

Bab ini berisi latihan yang bisa diikuti persis, klik demi klik. Cocok untuk mencoba sendiri seluruh
web. Semua contoh memakai akun demo ([Bab 2.4](02-menyalakan-web.md#24-akun-demo)).

| Latihan | Isi | Waktu |
|---|---|---|
| [A](#latihan-a-satu-pasien-dari-loket-sampai-lunas) | Satu pasien rawat jalan: loket → poli → lab → selesai → RME final → tagihan lunas | ± 20 menit |
| [B](#latihan-b-pasien-igd-dirawat-inap-pindah-tempat-tidur-pulang) | Pasien IGD dirawat inap, pindah tempat tidur, pulang, ditagih | ± 15 menit |
| [C](#latihan-c-rekam-medis-saja-dari-kunjungan-riwayat) | Rekam medis saja, dari kunjungan riwayat | ± 10 menit |
| [D](#latihan-d-kasir-saja-dari-kunjungan-riwayat) | Kasir saja: tunai, penjamin, bayar sebagian, koreksi | ± 10 menit |
| [E](#latihan-e-membaca-dasbor-dan-menyusun-laporan-u-03) | U-03: membaca dasbor, menelusuri data sumber, menyusun & mengekspor laporan final | ± 20 menit |
| [F](#latihan-f-mengumpulkan-hasil-dan-menilai-dengan-rubrik) | Mahasiswa mencentang langkah, menulis refleksi, mengumpulkan. Dosen menilai dengan rubrik, mengunduh rekap nilai | ± 15 menit |
| [G](#latihan-g-menyusun-skenario-lewat-wizard-menerbitkan-dan-menjadwalkan) | Dosen menyusun skenario baru lewat wizard 6 langkah, menerbitkan, lalu menjadwalkan sesi untuk kelas | ± 15 menit |
| [H](#latihan-h-tiket--kartu-pasien-hak-akses-tarif-indeks-kasus-dan-lampiran-rme) | Tiket antrean & kartu pasien, matriks hak akses, ubah tarif per periode, indeks kasus, lampiran RME | ± 20 menit |
| [I](#latihan-i-data-induk-kelas--kelompok-dan-templat-rubrik) | Kepala Lab menambah semester & ruang (batas 2,5 m²/orang). Dosen membuat kelas, menempel daftar NIM, membagi kelompok, dan menyusun templat rubrik | ± 15 menit |
| [J](#latihan-j-satu-hari-di-lab-ruang-pinjam-alat-kerusakan-checklist-logbook) | Satu hari di lab: dosen mengajukan ruang, mahasiswa meminjam alat, laboran menyetujui, menerima alat rusak, mengisi checklist K3 & logbook, lalu mencetak laporan kegiatan | ± 20 menit |

---

## Persiapan (sekali, oleh dosen)

1. Masuk sebagai **dosen1** (`dosen1@silakes.test` / `password`).
2. **Sesi Praktikum** → **Kelola** sesi Kelas 4A.
3. Bila status masih *Direncanakan*: klik **Siapkan sesi**, lalu **Buka sesi**. Catat **kode presensi**.
4. Di kartu **Kelompok 2**, klik ✎ di baris **Laksana Tamba**, lalu centang **semua peran** berikut:
   Petugas Loket, Petugas Admisi/Bangsal, Petugas Penunjang, Petugas Rekam Medis, Petugas Pengodean,
   Petugas Pelayanan, Pimpinan, Kasir → **Simpan peran**.
5. (Opsional) Klik **Reset** di Kelompok 2 agar mulai dari data awal → isi alasan → **Arsipkan lalu reset**.
6. **Keluar**.

> 💡 Agar dosen dan mahasiswa bisa login bersamaan, buka mahasiswa di jendela penyamaran
> (`Ctrl + Shift + N` di Chrome/Edge).

## Masuk sebagai mahasiswa

1. Masuk dengan NIM `9926010009` / `password` (Laksana Tamba).
2. **Praktikum** → buka sesi Kelas 4A → ketik kode presensi → **Hadir**.
3. Klik **Masuk ruang simulasi**.

---

## Latihan A: satu pasien dari loket sampai lunas

Pasien: **Siti Rahmawati** (`SIM-000007`), pasien **lama**, datang ke **Poli Umum**, bayar **Umum**.

### A1. Daftar di loket (Petugas Loket)

| # | Lakukan | Hasil yang benar |
|---|---|---|
| 1 | **Bertugas sebagai** → **Petugas Loket** | Menu: Pendaftaran, Antrean & Poli |
| 2 | **Pendaftaran** → ketik `Siti` di **Cari pasien** | Muncul *Siti Rahmawati · SIM-000007* |
| 3 | Klik pasien itu | Identitasnya tampil di kanan |
| 4 | **Tujuan** *Poli Umum*, **Dokter** *dr. Ratna Kusuma (fiktif)*, **Penjamin** *Umum (bayar sendiri)* | |
| 5 | Klik **Daftarkan kunjungan** | Pesan *Kunjungan KJ-… terdaftar. Nomor antrean Poli Umum: 1.* No. RM **tetap** `SIM-000007`. Ringkasan hijau berisi tombol **Cetak tiket antrean** dan **Kartu pasien** |

> 🧪 **Uji jebakan:** klik **Pasien baru**, isi nama `Siti Rahmawati` dan tanggal lahir `21/04/1988`,
> NIK `9999123456780001`, lalu **Simpan pasien**. Sistem memperingatkan calon pasien yang sama.
> Yang benar: **jangan** buat No. RM baru. Tutup jendelanya (✕).

### A2. Antrean & mulai layani (Petugas Loket)

| # | Lakukan | Hasil yang benar |
|---|---|---|
| 6 | **Antrean & Poli** → tab **Poli Umum** | Siti di daftar **Menunggu**, nomor 1 |
| 7 | Klik **Panggil**, lalu **Layani** | Halaman **Kunjungan KJ-…** terbuka, status **Dilayani** |

### A3. Pelayanan di poli (Petugas Pelayanan)

| # | Lakukan | Hasil yang benar |
|---|---|---|
| 8 | **Bertugas sebagai** → **Petugas Pelayanan** (tetap di halaman kunjungan) | Muncul bagian Tambah layanan, penunjang, **Selesai dilayani** |
| 9 | **Tambah layanan** → *Konsultasi dokter umum* → **Catat** | Layanan: REG Rp25.000 + KONS-UMUM Rp75.000 = **Rp100.000** |
| 10 | **Unit penunjang** *Laboratorium*, **Pemeriksaan** *Pemeriksaan darah lengkap* → **Kirim permintaan** | Permintaan berstatus **Diminta** |

### A4. Laboratorium (Petugas Penunjang)

| # | Lakukan | Hasil yang benar |
|---|---|---|
| 11 | **Bertugas sebagai** → **Petugas Penunjang** → menu **Penunjang** | Permintaan Siti di tab *Perlu diproses* |
| 12 | Klik **Proses**, lalu **Kirim hasil** | Status **Selesai**, hasil teks fiktif tampil. Biaya lab Rp90.000 otomatis tercatat |

### A5. Selesai dilayani (Petugas Pelayanan)

| # | Lakukan | Hasil yang benar |
|---|---|---|
| 13 | **Bertugas sebagai** → **Petugas Pelayanan** → **Antrean & Poli** → tab *Poli Umum* → klik Siti di **Sedang dilayani** (atau buka dari Beranda fasilitas › Kunjungan terbaru) | Halaman kunjungan |
| 14 | Klik **Selesai dilayani** → OK | Status **Selesai**. Total layanan **Rp190.000** |

### A6. Rekam medis (Petugas Pelayanan → Rekam Medis → Pengodean → Rekam Medis)

| # | Peran | Lakukan | Hasil yang benar |
|---|---|---|---|
| 15 | Petugas Pelayanan | Di halaman kunjungan klik **Isi RME** | Formulir RME latihan |
| 16 | Petugas Pelayanan | **Isi anamnesis dari paket kasus**, lalu isi Hasil pemeriksaan, Diagnosis, Tindakan, Rencana, Nama petugas pengisi; centang **Pengesahan** → **Simpan draf** | Status **Draf** |
| 17 | Petugas Loket | (uji kerahasiaan) ganti peran ke Petugas Loket di halaman yang sama | *Isi klinis terkunci untuk peran Anda*; log akses mencatat **Ditolak** |
| 18 | Petugas Rekam Medis | **Cek kelengkapan** → centang semua butir → **Simpan hasil cek** → **Verifikasi** | Status **Terverifikasi** |
| 19 | Petugas Pengodean | **Tambah kode** → `K29.7` → **Tambah** | Kode *Utama*, status *Menunggu* |
| 20 | Petugas Rekam Medis | Klik **Terima** pada kode → **Finalisasi** → OK | Status **Final** |
| 21 | Petugas Rekam Medis | **Tambah adendum** → ubah *Rencana / edukasi* → **Alasan koreksi** `Rencana kontrol belum tertulis` → **Simpan adendum** | **Versi 2**, Riwayat adendum tampil |

### A7. Kasir (Kasir)

| # | Lakukan | Hasil yang benar |
|---|---|---|
| 22 | **Bertugas sebagai** → **Kasir** → **Tagihan & Kasir** | Tab *Siap ditagih* berisi Siti, perkiraan total **Rp190.000** |
| 23 | Klik **Buat tagihan** | Tagihan `TG-…` status **Terbuka**, 3 rincian, total Rp190.000 |
| 24 | Klik **Finalisasi tagihan** → OK | Status **Final** |
| 25 | **Terima pembayaran** → *Tunai*, jumlah `190000`, uang diterima `200000` | Kembalian **Rp10.000** |
| 26 | **Simpan & terbitkan kuitansi** | Status **Lunas**, kuitansi `KW-…` |
| 27 | Klik **Kuitansi** | Kuitansi cetak dengan label simulasi |
| 28 | **Rekap Kas** | Tunai Rp190.000 bertambah 1 kuitansi |

### A8. Koreksi (Pimpinan), opsional

| # | Lakukan | Hasil yang benar |
|---|---|---|
| 29 | **Bertugas sebagai** → **Pimpinan** → buka tagihan Siti → **Koreksi** → alasan `Salah input nominal` → **Setujui koreksi** | Baris **-Rp190.000**, status kembali **Final**, sisa Rp190.000 |
| 30 | **Bertugas sebagai** → **Kasir** → **Terima pembayaran** lagi dengan data yang benar | Kembali **Lunas** |

✅ **Selesai!** Satu pasien sudah melewati U-01 → U-02 → U-05B dan semuanya tercatat.

---

## Latihan B: pasien IGD dirawat inap, pindah tempat tidur, pulang

Pasien: **Siti Rahmawati** (`SIM-000007`) datang ke **IGD**, penjamin **JKN (tiruan)**.

| # | Peran | Lakukan | Hasil yang benar |
|---|---|---|---|
| 1 | Petugas Loket | **Pendaftaran** → cari `SIM-000007` → Tujuan **Instalasi Gawat Darurat**, Penjamin **JKN (tiruan)** → **Daftarkan kunjungan** | Kunjungan baru, No. RM tetap |
| 2 | Petugas Loket | **Antrean & Poli** → tab IGD → **Layani** | Kunjungan **Dilayani** |
| 3 | Petugas Pelayanan | **Tambah layanan** → *Pelayanan IGD* → **Catat** | +Rp125.000 |
| 4 | Petugas Admisi/Bangsal | Klik **Rawat inap** di halaman kunjungan → pilih tempat tidur kelas 3, contoh `MLT-01` → **Admisi** | Pasien di **Pasien sedang dirawat**, `MLT-01` **Terisi**, +Rp50.000 administrasi |
| 5 | Petugas Admisi/Bangsal | **Pindah** → `MLT-02` → alasan `Dekat ruang perawat` → **Pindahkan** | `MLT-02` Terisi, `MLT-01` **Dibersihkan** |
| 6 | Petugas Admisi/Bangsal | **Pulang** → *Sembuh/Perbaikan* → **Pulangkan** | Kunjungan **Selesai**, biaya kamar dihitung otomatis |
| 7 | Petugas Admisi/Bangsal | Klik **Tandai siap** pada `MLT-01` dan `MLT-02` | Kembali **Kosong** |
| 8 | Kasir | **Tagihan & Kasir** → **Buat tagihan** → **Finalisasi tagihan** → **Terima pembayaran** | Cara bayar otomatis **Dijamin penjamin**, lalu **Lunas** |

> 💡 Bila dirawat 3 hari di kelas 3, totalnya = REG 25.000 + IGD 125.000 + ADM-RI 50.000 + kamar
> 3 × 150.000 = **Rp650.000**. Bila masuk dan pulang di hari yang sama, kamar dihitung 1 hari
> (total Rp350.000).

---

## Latihan C: rekam medis saja, dari kunjungan riwayat

Tidak perlu mengerjakan U-01, karena data awal sudah punya kunjungan riwayat.

| # | Peran | Lakukan | Hasil yang benar |
|---|---|---|---|
| 1 | Petugas Pelayanan | **Daftar RME** → tab *Belum final* → buka RME `SIM-000013` (Mega Utami) → lengkapi isian → **Simpan draf** | Draf tersimpan |
| 2 | Petugas Rekam Medis | **Cek kelengkapan** → centang → **Verifikasi** | Terverifikasi |
| 3 | Petugas Pengodean | Tambah kode diagnosis latihan | Kode *Menunggu* |
| 4 | Petugas Rekam Medis | **Terima** kode → **Finalisasi** | Final |
| 5 | Petugas Rekam Medis | Buka RME `SIM-000003` (Citra Lestari) → **Cek kelengkapan** | Butir **Pengesahan (tanda tangan) petugas** belum ada → jangan dicentang → tulis catatan kekurangan, contoh `RME belum disahkan dokter` → **Simpan hasil cek**. Hasil: **Tidak lengkap** (benar!) |
| 6 | Petugas Rekam Medis | Buka RME final `SIM-000004` (Dewi Anggraeni) → **Tambah adendum** | Versi naik, versi lama tersimpan |
| 7 | Petugas Rekam Medis | **Indeks & Berkas** → cari `Dewi` → **Pinjamkan** ke Poli Penyakit Dalam → lalu **Catat kembali ke rak** | Status berkas Dipinjam → Di rak |
| 8 | Petugas Rekam Medis | **Kerahasiaan** → **Catat permintaan salinan** untuk RME `SIM-000004` → **Setujui** → **Serahkan salinan** | Tercatat di log akses |

---

## Latihan D: kasir saja, dari kunjungan riwayat

| # | Peran | Lakukan | Hasil yang benar |
|---|---|---|---|
| 1 | Kasir | **Tagihan & Kasir** → tab *Siap ditagih* | 5 kunjungan riwayat |
| 2 | Kasir | Tagih **Budi Santoso** (`SIM-000002`, Umum) → finalisasi → bayar **Tunai** Rp190.000 | Lunas |
| 3 | Kasir | Tagih **Dewi Anggraeni** (`SIM-000004`, Asuransi) → finalisasi → bayar **Dijamin penjamin** Rp210.000 | Lunas |
| 4 | Kasir | Tagih **Citra Lestari** (`SIM-000003`, JKN, rawat inap) → finalisasi → bayar **sebagian** Rp500.000 | **Dibayar sebagian**, sisa Rp150.000 |
| 5 | Kasir | Bayar sisa Rp150.000 | Lunas |
| 6 | Kasir | Coba bayar tagihan **Terbuka** (belum final) | Ditolak: *Finalisasi tagihan dulu…* |
| 7 | Kasir | Coba **Dijamin penjamin** untuk pasien Umum | Pilihan tidak tersedia / ditolak |
| 8 | Pimpinan | Koreksi salah satu pembayaran dengan alasan | Baris negatif muncul |
| 9 | Kasir | **Rekap Kas** → **Cetak rekap** | Total per cara bayar, koreksi negatif |

---

## Latihan E: membaca dasbor dan menyusun laporan (U-03)

Latihan ini memakai sesi **Kelas 4B · ADK-204 Sistem Informasi Kesehatan** dengan paket **Data
Sebulan** ([Bab 12.0](12-u03-sistem-informasi.md#120-data-untuk-latihan-paket-data-sebulan)).

**Persiapan (dosen):** masuk sebagai **dosen3** (`dosen3@silakes.test`) → **Sesi Praktikum** →
**Kelola** sesi *Membaca dasbor dan menyusun laporan bulanan rumah sakit*. Bila masih *Direncanakan*,
klik **Siapkan sesi** lalu **Buka sesi**. Di **Kelompok 1**, beri **Nadine Mulyani** peran **Operator
Data**, **Analis**, dan **Pimpinan** → **Simpan peran**.

**Mahasiswa:** masuk dengan NIM `9926010021` / `password` → **Praktikum** → isi kode presensi →
**Masuk ruang simulasi**. Siapkan kertas atau Notepad untuk mencatat angka.

| # | Peran | Lakukan | Hasil yang benar |
|---|---|---|---|
| 1 | Analis | **Dasbor**, periode **30 hari terakhir**. Catat **Kunjungan**, **Median waktu tunggu**, dan **BOR** | Tiga angka tercatat (contoh di manual: 179, 22 menit, 60,7%) |
| 2 | Analis | Klik **ⓘ** di kartu BOR. Tulis rumusnya dengan kata-kata sendiri, lalu bandingkan dengan acuan 60–85% | Bisa menjelaskan "hari perawatan ÷ (tempat tidur × hari)" dan apakah BOR di dalam acuan |
| 3 | Operator Data | **Dasbor** → **Unit: Instalasi Gawat Darurat**. Catat jumlah kunjungan IGD → klik **Lihat data sumber** di kartu Kunjungan | Jumlah baris di Data Sumber **sama** dengan angka di kartu |
| 4 | Analis | **Rekap & Indikator** → **Indikator tempat tidur** → hitung ulang BOR dengan kalkulator dari kolom **Perhitungan** → **Simpan sebagai laporan**, tulis catatan analisis → **Simpan draf** | Hasil kalkulator sama dengan kolom **Nilai**. Laporan berstatus **Draf** |
| 5 | Operator Data | Buka laporan itu → **Excel**. Buka berkasnya di Excel | Label simulasi di baris pertama dan terakhir. Angka BOR/ALOS/BTO/TOI **sama** dengan di layar |
| 6 | Analis | Kembali ke laporan → **Finalisasi** → **OK** | Status **Final**, kotak hijau "angka dibekukan". Tombol **Hapus draf** hilang |
| 7 | Pimpinan | Ganti peran ke **Pimpinan** → **Laporan** → buka laporan final → **Cetak / PDF** | Laporan bisa dibaca dan dicetak. Menu **Data Sumber** tidak ada |

**Tantangan tambahan (opsional):**

| # | Lakukan | Yang diharapkan |
|---|---|---|
| E1 | Tab **Rawat inap** di Data Sumber: jumlahkan kolom **Hari perawatan di periode** halaman demi halaman (atau lihat total di atas tabel) | Sama dengan "Hari perawatan" di rekap tempat tidur |
| E2 | Rekap **Kelengkapan RME**: unit mana yang paling sering belum lengkap saat cek pertama? Lihat tab **Kelengkapan RME** di Data Sumber untuk contohnya | Bisa menyebut unitnya dan satu contoh kunjungan |
| E3 | Ganti periode ke **7 hari terakhir**. Apa yang berubah pada BOR dan BTO? Kenapa BTO jadi jauh lebih kecil? | BTO dihitung per periode, jadi periode pendek membuat BTO kecil. Bandingkan dengan acuan per tahun secara hati-hati |
| E4 | Sebagai Pimpinan, ketik sendiri alamat `…/sim-data/sumber` di browser | Muncul **Akses ditolak** |

---

## Latihan F: mengumpulkan hasil dan menilai dengan rubrik

Lanjutan Latihan E (sesi **Kelas 4B**, **Kelompok 1**). Butuh dua jendela: mahasiswa di jendela biasa,
dosen di jendela penyamaran (`Ctrl + Shift + N`).

**Bagian 1 · Mahasiswa (Nadine, NIM `9926010021`)**

| # | Lakukan | Hasil yang benar |
|---|---|---|
| 1 | **Praktikum** → buka sesi Kelas 4B. Di **Langkah praktik**, klik setiap langkah yang sudah kamu kerjakan di Latihan E | Langkah berubah hijau, *Dicentang Nadine Mulyani · jam*. Bilah kemajuan menjadi **7/7 selesai** |
| 2 | Klik kartu **Rubrik penilaian** dan baca kriteria serta bobotnya | Tampil 4 kriteria (30/30/20/20) dengan deskriptor skor 1–4 |
| 3 | Tulis **Refleksi kelompok** (minimal 20 karakter) → **Simpan draf** | Notifikasi *Draf refleksi tersimpan* |
| 4 | **Kumpulkan hasil** → baca jendela konfirmasi → **Ya, kumpulkan** | Chip **Dikumpulkan**, kotak **Menunggu penilaian dosen**. Checklist dan refleksi terkunci |
| 5 | Klik **Lihat ruang simulasi (mode baca)** → **Rekap & Indikator** | Chip **Mode baca · Hasil kerja sudah dikumpulkan**. Tombol **Simpan sebagai laporan** tidak ada |

**Bagian 2 · Dosen (`dosen3@silakes.test`)**

| # | Lakukan | Hasil yang benar |
|---|---|---|
| 6 | **Penilaian** → tab **Perlu dinilai** | Baris **Kelompok 1** berstatus **Dikumpulkan** |
| 7 | Klik **Nilai**. Periksa kartu **Hasil kerja**, **Langkah praktik**, dan **Kontribusi anggota** | **Laporan final (U-03)** minimal 1, langkah **7/7**, Nadine punya jumlah tindakan terbanyak |
| 8 | Pilih skor **3, 2, 4, 4** untuk keempat kriteria | Kotak **Nilai akhir** menunjukkan **77,5** |
| 9 | Tulis umpan balik → **Simpan & kirim nilai** | Notifikasi *Nilai 77,5 tersimpan…*. Chip menjadi **Dinilai**, tombol berubah menjadi **Perbarui nilai** |
| 10 | Klik **Rekap nilai sesi ini** → **Unduh** → **Excel (.xlsx)**. Buka berkasnya | Lima anggota Kelompok 1 bernilai **77,5**. Mahasiswa kelompok lain bertulisan *Dikerjakan* |

**Bagian 3 · Mahasiswa lagi**

| # | Lakukan | Hasil yang benar |
|---|---|---|
| 11 | Muat ulang halaman sesi | Kartu **Hasil kerja & refleksi** menampilkan **Nilai Anda 77,5** dan umpan balik dosen |
| 12 | Klik menu **Nilai** | Rincian rubrik: 3/4, 2/4, 4/4, 4/4 beserta deskriptornya |

**Tantangan tambahan (opsional):**

| # | Lakukan | Yang diharapkan |
|---|---|---|
| F1 | *(Lakukan sebelum langkah 8)* Dosen klik **Kembalikan**, tulis *"Ekspor laporan ke Excel dulu"* → **Kembalikan** | Di halaman Nadine muncul kotak kuning **Dikembalikan dosen untuk diperbaiki** dan ruang simulasi bisa diedit lagi. Kumpulkan ulang |
| F2 | Dosen buka lagi lembar penilaian → centang **Sesuaikan nilai per anggota** → isi **Darijan Wacana** nilai `65`, alasan *Tidak hadir sampai akhir sesi* → **Perbarui nilai**. Lalu masuk sebagai Darijan (NIM `9926010025`) → **Nilai** | Darijan melihat **65** dan kotak **Nilai disesuaikan untuk Anda**. Nadine tetap 77,5 dan tidak melihat kotak itu. Di rekap, Darijan bertulisan oranye *disesuaikan* |
| F3 | Dosen ubah semua skor menjadi 4 → **Perbarui nilai** | Nilai akhir **100**. Rekap ikut berubah |
| F4 | Dosen buka **Sesi Praktikum** → **Kelola** → klik **Reset** di Kelompok 1 | Ditolak: *sudah dinilai sehingga tidak bisa di-reset* |
| F5 | *(Paling akhir, tidak bisa dibatalkan)* Dosen klik **Tutup sesi** → **Tutup sesi** | Kelompok 2–4 ikut **Dikumpulkan** otomatis. Status sesi **Ditutup**. Setelah semua kelompok dinilai, status menjadi **Dinilai** |

> ⚠️ Setelah F5, sesi Kelas 4B tidak bisa dibuka lagi. Untuk mengulang data demo dari nol:
> `php artisan migrate:fresh --seed` ([Bab 2](02-menyalakan-web.md); ⚠️ menghapus seluruh isi database lokal).

---

## Latihan G: menyusun skenario lewat wizard, menerbitkan, dan menjadwalkan

Dosen menyusun skenario baru dari nol untuk Kelas 4A. Masuk sebagai **dosen1** (`dosen1@silakes.test`).
Latihan ini tidak mengubah sesi yang sedang berjalan, jadi aman dilakukan kapan saja.

**Bagian 1 · Identitas sampai rubrik**

| # | Lakukan | Hasil yang benar |
|---|---|---|
| 1 | Menu **Skenario** → **Buat skenario** | Wizard terbuka di **Langkah 1 dari 6 · Identitas** |
| 2 | **Judul skenario**: `Registrasi pasien rawat jalan peserta JKN`. **Mata kuliah**: *ADK-202 · Administrasi Pelayanan Kesehatan* | **U-01** dan **CPMK-1**, **CPMK-2** langsung tercentang |
| 3 | **Mode** *Kelompok*, **Jenis** *Praktikum*, **Durasi** `150`, **Tujuan praktik**: `Mahasiswa mampu mendaftarkan pasien baru dan lama, memverifikasi kepesertaan JKN (tiruan), dan mengatur antrean poli.` → **Simpan draf & lanjut** | Pindah ke **Briefing**. Chip **Draf** muncul di atas, langkah Identitas bertanda ✓ |
| 4 | Ketik briefing di bawah tabel ini, lalu klik tab **Pratinjau** | Tulisan **Kasus.** tebal, tiga butir daftar tampil rapi |
| 5 | (Opsional) Klik kotak **Unggah SOP, formulir, atau lembar kasus** dan pilih berkas PDF apa saja yang **tidak berisi data pribadi** | Berkas muncul di daftar **Lampiran** dengan notifikasi *Lampiran "…" ditambahkan* |
| 6 | **Simpan & lanjut** → pilih **RSU Sehat Bersama – Poli Umum & Rawat Inap** → buka **3 jebakan untuk latihan** | Tampil daftar jebakan. Kartu menunjukkan 20 pasien, 10 tempat tidur |
| 7 | **Simpan & lanjut**. Klik **Tambah langkah** tiga kali dan isi: (1) `Cari pasien lama Siti Rahmawati, lalu daftarkan kunjungan baru tanpa membuat No. RM baru` · peran *Petugas Loket*; (2) `Daftarkan Bapak Joko sebagai pasien baru dan cek calon duplikasi` · *Petugas Loket*; (3) `Tulis refleksi alur pelayanan` · *Semua anggota* | Tiga langkah bernomor 1–3. Chip **Belum disimpan** muncul |
| 8 | **Simpan & lanjut** | Pindah ke **Rubrik**. Kalau kembali ke Langkah Tugas, **Petugas Loket** sudah tercentang otomatis di daftar peran |
| 9 | Klik templat **Rubrik Praktik Administrasi (templat contoh)** | Empat kriteria 30/30/20/20, chip **Total bobot 100%** hijau |
| 10 | Ubah bobot kriteria pertama menjadi `40` → **Simpan & lanjut** | Chip kuning **Total bobot 110%** dan pesan merah *Total bobot harus 100%. Sekarang 110%.* Wizard tetap di Rubrik |
| 11 | Kembalikan bobot menjadi `30` → **Simpan & lanjut** | Pindah ke **Jadwal & Kelompok**, berisi kotak *Terbitkan skenario dulu*. Panel **Kelengkapan**: *5 dari 5 bagian wajib lengkap* |

Briefing untuk langkah 4 (salin persis, termasuk baris kosongnya):

```
**Kasus.** Bapak Joko (pasien baru, peserta JKN tiruan) datang ke loket rawat jalan RSU Sehat Bersama dengan keluhan batuk. Ibu Siti Rahmawati (pasien lama) datang kontrol ke Poli Umum.

**Yang perlu diperhatikan:**

- Cari pasien lama lebih dulu. Jangan membuat No. RM baru.
- Periksa status kepesertaan JKN tiruan sebelum memilih penjamin.
- Berikan nomor antrean sesuai poli tujuan.

Gunakan hanya data simulasi.
```

**Bagian 2 · Terbitkan dan jadwalkan**

| # | Lakukan | Hasil yang benar |
|---|---|---|
| 12 | Klik **Terbitkan** (kanan atas) → **Ya, terbitkan** | Chip berubah menjadi **Terbit**. Formulir jadwal muncul |
| 13 | **Kelas** *4A*, **Ruang** *Area Pengelola & Penyimpanan · kapasitas 4*, **Tanggal** `22/02/2027`, **Jam mulai** `08:00` | Di bawah kelas tampil *4A: 20 mahasiswa* dan empat kelompok. **Jam selesai** otomatis `10:30` |
| 14 | **Jadwalkan sesi** | Ditolak: *Ruang Area Pengelola & Penyimpanan berkapasitas 4 orang, sedangkan kelas ini 20 mahasiswa…* |
| 15 | Ganti ruang ke **Ruang Praktik Terpadu** → **Jadwalkan sesi** | Notifikasi *Sesi dijadwalkan: Senin, 22 Feb 2027 pukul 08:00.* Sesi muncul di **Sesi terjadwal** berstatus **Direncanakan** |
| 16 | Klik **Pratinjau** (kanan atas) | Satu halaman berisi tujuan, CPMK, briefing + lampiran, langkah, tabel rubrik, paket data, peran, dan sesi 22 Feb |
| 17 | Menu **Sesi Praktikum** | Sesi baru *22 Feb 2027* ada di daftar. **Kelola** membukanya; tombol **Skenario** kembali ke pratinjau |

**Tantangan tambahan (opsional):**

| # | Lakukan | Yang diharapkan |
|---|---|---|
| G1 | *(Lakukan sesudah langkah 3)* Klik **Terbitkan** sebelum mengisi briefing | Kotak **Skenario belum lengkap** berisi kekurangan Briefing, Data Kasus, Langkah Tugas, dan Rubrik |
| G2 | Di langkah Jadwal, coba **4A**, ruang **Area Komputer**, tanggal `15/02/2027`, jam `09:00` | Ditolak: *Kelas 4A sudah punya sesi pada 08:00–09:40 di tanggal itu.* |
| G3 | Di **Sesi terjadwal**, klik **Batalkan** pada sesi 22 Feb → **Ya, batalkan** | Sesi hilang dari daftar. Jadwalkan lagi seperti langkah 15 kalau masih ingin mencoba G5 |
| G4 | **Skenario** → menu **⋯** di kartu *Pasien lama: rawat jalan, rawat inap, …* → **Ubah** | Banner kuning **Isi skenario ini dikunci** karena sesinya sedang berjalan. Klik **Buat salinan**: terbuka draf *Salinan – Pasien lama…* yang bisa diubah. Hapus lagi lewat **⋯** → **Hapus** |
| G5 | Di jendela penyamaran, masuk sebagai **dosen2** (`dosen2@silakes.test`) → **Skenario** → tab **Dari dosen lain** | Skenario buatanmu tampil. Tombolnya hanya **Pratinjau** dan **Salin ke skenario saya** (tidak bisa diubah) |
| G6 | Masih sebagai dosen2: tab **Skenario saya** → **Jadwalkan** pada skenario *Telusuri berkas…* → kelas **4B**, **Ruang Praktik Terpadu**, `22/02/2027`, jam `09:00` | Ditolak: *Ruang Praktik Terpadu sudah dipakai ADK-202 4A pada 08:00–10:30.* (butuh sesi dari langkah 15) |

> 💡 Mau mengulang dari nol? Hapus skenario latihan: batalkan dulu sesinya (G3), lalu **Skenario** →
> **⋯** → **Hapus**.

## Latihan H: tiket & kartu pasien, hak akses, tarif, indeks kasus, dan lampiran RME

Latihan ini mencoba fitur yang menyesuaikan dokumen rancangan dosen (Langkah 2h). Dikerjakan di
**Kelompok 2** sesi *15 Feb 2027* (kelas 4A), yang sudah berisi 5 kunjungan riwayat beserta RME-nya.

**Bagian 0 · Dosen menambah peran** (masuk sebagai **dosen1**)

| # | Lakukan | Hasil yang benar |
|---|---|---|
| 1 | **Sesi Praktikum** → **Kelola** sesi 15 Feb → kartu **Kelompok 2** → ✎ di baris **Laksana Tamba** | Jendela peran terbuka; *Petugas Loket* sudah tercentang |
| 2 | Centang juga **Bagian Keuangan** (U-05) dan **Petugas Rekam Medis** (U-02) → **Simpan peran** | Chip peran Laksana bertambah menjadi tiga |

**Bagian 1 · Tiket antrean & kartu pasien** (masuk sebagai Laksana Tamba, NIM `9926010009`, lalu masuk ruang simulasi)

| # | Lakukan | Hasil yang benar |
|---|---|---|
| 3 | **Bertugas sebagai** → **Petugas Loket** → **Pendaftaran** → cari `SIM-000003` → klik *Citra Lestari* | Identitas tampil di kotak **2**, ada tombol **Kartu pasien** di kanan nama |
| 4 | **Tujuan** *Poli Umum* → **Daftarkan kunjungan** | Ringkasan hijau *Kunjungan KJ-… terdaftar* dengan **Nomor antrean** |
| 5 | Klik **Cetak tiket antrean** | Tab baru: tiket bernomor antrean besar, nama pasien, No. RM `SIM-000003`, no. kunjungan, label simulasi |
| 6 | Kembali ke tab ruang simulasi → klik **Kartu pasien** | Tab baru: kartu seukuran KTP berisi **SIM-000003** dan *Citra Lestari* |

**Bagian 2 · Membaca matriks hak akses**

| # | Lakukan | Hasil yang benar |
|---|---|---|
| 7 | Menu **Peran & Hak Akses** | Kiri: anggota Kelompok 2 dan perannya. Laksana punya tiga chip; *Petugas Loket* berwarna ungu (aktif) |
| 8 | Di matriks, cari baris **Mengubah tarif layanan** | ✓ hanya di kolom **Bagian Keuangan** |
| 9 | Cari baris **Melihat isi klinis rekam medis** | Kolom **Petugas Loket** kosong (·). Inilah sebabnya loket tidak bisa membuka RME |

**Bagian 3 · Mengubah tarif** (Bagian Keuangan)

| # | Lakukan | Hasil yang benar |
|---|---|---|
| 10 | **Bertugas sebagai** → **Bagian Keuangan** → **Data Induk & Tarif** → tab **Layanan & Tarif** → cari `KONS-UMUM` | Satu baris: *Konsultasi dokter umum*, **Rp75.000**, *Sejak 01 Jan 2026* |
| 11 | **Ubah tarif** → **Tarif baru** `90.000`, **Berlaku mulai** tanggal **kemarin**, kosongkan alasan → **Simpan tarif** | Dua pesan merah: *Tarif baru berlaku paling cepat hari ini…* dan *Tulis alasan perubahan tarif.* |
| 12 | Ganti **Berlaku mulai** ke **besok**, **Alasan** `Penyesuaian tarif latihan` → **Simpan tarif** | Notifikasi *Tarif Rp90.000 berlaku mulai …*. Periode lama berakhir **hari ini**, muncul chip **Mulai (besok): Rp90.000** |
| 13 | **Ubah tarif** lagi → `90.000`, tanggal **besok** lagi, alasan apa saja → **Simpan tarif**. Lalu ulangi dengan `95.000` | Yang pertama ditolak: *Tarif baru sama dengan tarif yang sedang berlaku.* Yang kedua **memperbaiki** tarif besok menjadi Rp95.000 (tanggal sama = koreksi salah ketik, bukan periode baru) |

**Bagian 4 · Indeks kasus & lampiran RME** (Petugas Rekam Medis)

| # | Lakukan | Hasil yang benar |
|---|---|---|
| 14 | **Bertugas sebagai** → **Petugas Rekam Medis** → **Indeks Kasus** (periode *30 hari terakhir*) | Indeks diagnosis berisi **I10** dan **J06.9**, masing-masing 1 kasus |
| 15 | Klik baris **I10** | Terbuka daftar kasus: *Dewi Anggraeni* (`SIM-000004`), Poli Penyakit Dalam, chip **Utama**, **Terverifikasi** |
| 16 | Tab **Indeks tindakan** | Berisi **89.7** |
| 17 | Tab **Indeks dokter** → klik dokter teratas | Daftar kunjungannya beserta diagnosis utama (atau *belum dikode*) |
| 18 | **Daftar RME** → buka RME *Mega Utami* (`SIM-000013`, draf) → gulir ke **Lampiran simulasi** | Kartu **Hasil penunjang** menulis *Tidak ada permintaan penunjang*. Kartu lampiran berisi formulir unggah |
| 19 | **Judul lampiran** `Hasil lab tiruan`, pilih berkas PDF apa saja yang **tidak berisi data pribadi**, tunggu *Mengunggah…* hilang → **Lampirkan** | Notifikasi *Lampiran ditambahkan.* Lampiran tampil dengan nama berkas, ukuran, dan namamu |
| 20 | Klik judul lampiran | Berkas terbuka di tab baru. Di kartu **Log akses RME ini** (kanan) bertambah baris *Petugas Rekam Medis · Lihat · Diizinkan* |

**Tantangan tambahan (opsional):**

| # | Lakukan | Yang diharapkan |
|---|---|---|
| H1 | Salin alamat tab lampiran (langkah 20). **Bertugas sebagai** → **Petugas Loket**, lalu tempel alamat itu di tab baru | Halaman *403* (tidak berhak). Menu **Indeks Kasus** juga tidak tampil untuk Petugas Loket |
| H2 | Kembali sebagai **Petugas Rekam Medis** → **Kerahasiaan** → nyalakan **Hanya yang ditolak** | Ada baris *Petugas Loket · Lihat · Ditolak* untuk RME `SIM-000013` |
| H3 | Buka RME *Dewi Anggraeni* (`SIM-000004`, **final**) | Kartu lampiran tidak punya formulir unggah: *RME sudah final, jadi lampiran tidak bisa ditambah atau dihapus.* |
| H4 | Daftarkan pasien IGD sebagai Petugas Loket (Tujuan *Instalasi Gawat Darurat*) | Ringkasan hijau hanya punya tombol **Kartu pasien** (IGD tanpa nomor antrean) |

> 💡 Selesai berlatih? Dosen bisa mengembalikan data Kelompok 2 lewat **Reset** di halaman sesi
> ([Bab 5.11](05-dosen.md#511-arsipkan-lalu-reset-ruang-simulasi)). Hasil latihan disimpan ke arsip lebih dulu.

---

## Latihan I: data induk, kelas & kelompok, dan templat rubrik

Latihan ini mencoba fitur Langkah 2i. Semua data latihan dihapus lagi di bagian akhir, jadi data demo
tetap seperti semula.

**Bagian 1 · Kepala Lab menyiapkan data induk** (masuk sebagai **kepala.lab@silakes.test**)

| # | Lakukan | Hasil yang benar |
|---|---|---|
| 1 | **Data Induk** → tab **Semester** → **Tambah semester**. Nama `Ganjil 2027/2028`, Mulai `01/07/2027`, Selesai `31/01/2028` → **Simpan** | Ditolak: *Tanggalnya tumpang tindih dengan Genap 2026/2027 (01 Feb 2027 – 31 Jul 2027).* |
| 2 | Ganti Mulai menjadi `23/08/2027` → **Simpan** | Semester baru tampil berstatus **Tidak aktif** dengan tombol **Jadikan aktif**. Semester aktif tetap *Genap 2026/2027* |
| 3 | Tab **Ruang** → **Tambah ruang**. Nama `Ruang Diskusi`, Luas `30` | Di bawah kolom luas muncul *Menurut luasnya, ruang ini muat paling banyak **12 orang**.* |
| 4 | Kapasitas `15` → **Simpan** | Ditolak di kolom kapasitas: *Ruang 30 m² muat paling banyak 12 mahasiswa (±2,5 m² per orang, Panduan Bab 3.2).* |
| 5 | Ganti kapasitas menjadi `12` → **Simpan** | Kartu **Ruang Diskusi** muncul: Kapasitas 12, Luas 30 m², Sesi mendatang 0 |
| 6 | Tab **Mata kuliah & CPMK** → **CPMK** pada baris *ADK-202* | Jendela CPMK berisi **CPMK-1** dan **CPMK-2** |

**Bagian 2 · Dosen membuat kelas** (masuk sebagai **dosen1@silakes.test**)

| # | Lakukan | Hasil yang benar |
|---|---|---|
| 7 | **Kelas** → **Buat kelas**. Mata kuliah *ADK-202 · Administrasi Pelayanan Kesehatan*, Semester *Genap 2026/2027*, Nama `4C` → **Simpan** | Halaman **ADK-202 · Kelas 4C** terbuka, notifikasi *Kelas ADK-202 4C dibuat. Sekarang tambahkan mahasiswanya.* |
| 8 | **Tempel daftar NIM**, tempel tujuh baris: `9926010021` sampai `9926010026`, lalu `9926019999` → **Tambahkan** | Ringkasan: *6 mahasiswa ditambahkan.* dan *1 dilewati:* `9926019999`: tidak ditemukan |
| 9 | Tutup jendela. Coba **Buat kelas** lagi dengan isian yang sama (`4C`) dari menu **Kelas** | Ditolak di kolom nama: kelas kembar tidak boleh |
| 10 | Kembali ke kelas 4C → tab **Kelompok** → **Bagi otomatis**. Anggota per kelompok `3`, **Urut nama (abjad)** → **Bagi sekarang** | Dua kelompok: **Kelompok 1** (Capa Rajasa, Danuja Safitri, Darijan Wacana) dan **Kelompok 2** (Mujur Lazuardi, Nadine Mulyani, Restu Manullang) |
| 11 | Klik **×** di samping *Restu Manullang* | Restu pindah ke kartu **Belum berkelompok** |
| 12 | Tab **Mahasiswa** → kolom **Kelompok** baris Restu → pilih *Kelompok 1* | Notifikasi *Restu Manullang masuk Kelompok 1.* |

**Bagian 3 · Dosen menyusun templat rubrik** (masih sebagai dosen1)

| # | Lakukan | Hasil yang benar |
|---|---|---|
| 13 | **Templat Rubrik** → tab **Dari dosen lain** → **Pratinjau** pada *Rubrik Praktik Administrasi (templat contoh)* | Tabel 4 kriteria 30/30/20/20 dengan deskriptor skor 1–4 |
| 14 | Tutup → **Salin** | Editor terbuka berisi *Salinan Rubrik Praktik Administrasi (templat contoh)* |
| 15 | Ganti nama menjadi `Rubrik Pendaftaran Latihan`, ubah bobot kriteria pertama menjadi `40` → **Simpan templat** | Ditolak: *Total bobot harus 100%. Sekarang 110%.* Panel **Periksa sebelum simpan** menunjukkan *(sekarang 110%)* |
| 16 | Ubah bobot kriteria kedua menjadi `20` → **Simpan templat** | Kembali ke daftar. Tab **Templat saya** berisi *Rubrik Pendaftaran Latihan* 40/20/20/20 |
| 17 | **Skenario** → **Buat skenario** → isi Langkah 1 seperti Latihan G langkah 2–3 (**Simpan draf & lanjut**), lalu klik langkah **Rubrik** di deretan langkah atas | Di **Mulai dari templat** ada *Rubrik Pendaftaran Latihan*. (Skenario draf ini boleh dihapus lagi dari menu Skenario) |

**Bagian 4 · Merapikan lagi**

| # | Lakukan | Hasil yang benar |
|---|---|---|
| 18 | dosen1: **Templat Rubrik** → **⋯** pada *Rubrik Pendaftaran Latihan* → **Hapus** | Templat hilang dari daftar |
| 19 | dosen1: **Kelas** → kelas 4C → **⋯** (kanan atas) → **Hapus kelas** → setujui konfirmasi | Notifikasi *Kelas dihapus.* (bisa karena kelas belum punya sesi) |
| 20 | Kepala Lab: **Data Induk** → **Ruang** → **⋯** *Ruang Diskusi* → **Hapus**; tab **Semester** → **⋯** *Ganjil 2027/2028* → **Hapus** | Data induk kembali seperti semula |

**Tantangan tambahan (opsional):**

| # | Lakukan | Yang diharapkan |
|---|---|---|
| I1 | dosen1: kelas **4A** → tab **Mahasiswa** → **Keluarkan** pada mahasiswa mana pun → setujui konfirmasi | Ditolak: *… sudah ikut sesi praktikum di kelas ini, jadi tidak bisa dikeluarkan agar presensi dan nilainya tetap utuh.* |
| I2 | dosen1: kelas 4A → tab **Kelompok** → **⋯** pada kelompok bertanda **Dipakai 1 sesi** → **Hapus kelompok** | Ditolak: *… sudah dipakai di sesi praktikum, jadi tidak bisa dihapus agar nilainya tetap utuh. …* |
| I3 | Kepala Lab: **Data Induk** → **Semester** → **⋯** *Genap 2026/2027* → **Hapus** | Ditolak: *Semester aktif tidak bisa dihapus. Aktifkan semester lain dulu.* |
| I4 | dosen1: **Data Induk** | Ada tanda **Mode lihat**; tidak ada tombol tambah/ubah/hapus |

## Latihan J: satu hari di lab (ruang, pinjam alat, kerusakan, checklist, logbook)

Tujuan: mencoba pengelolaan lab dari empat sisi: dosen, mahasiswa, laboran, dan Kepala Lab.
Bacaan pendukung: [Bab 7](07-laboran.md), [Bab 5.20–5.23](05-dosen.md#520-pemakaian-ruang),
[Bab 6.9–6.10](06-mahasiswa.md#69-lapor-kerusakan-alat).

**Bagian 1 · Dosen mengajukan pemakaian ruang** (masuk sebagai **dosen2@silakes.test**)

| # | Lakukan | Hasil yang benar |
|---|---|---|
| 1 | **Pemakaian Ruang** → **Ajukan pemakaian ruang**. Nama kegiatan `Pelatihan pengodean untuk asisten`, Tujuan *Pelatihan*, Ruang *Area Komputer*, tanggal **besok**, jam `13:00`–`15:00`, peserta `25` → **Kirim permintaan** | Ditolak: *Ruang Area Komputer berkapasitas 20 orang, sedangkan peserta 25 orang.* |
| 2 | Ubah peserta menjadi `15` → **Kirim permintaan** | Tab **Pengajuan saya** berisi permintaan berstatus **Menunggu** |

**Bagian 2 · Laboran memutuskan** (masuk sebagai **laboran@silakes.test**)

| # | Lakukan | Hasil yang benar |
|---|---|---|
| 3 | **Beranda** | Ada kartu kuning *… permintaan pemakaian ruang menunggu persetujuan* |
| 4 | Klik kartu itu → pindah ke minggu besok bila perlu → **Periksa** pada *Pelatihan pengodean untuk asisten* → **Setujui** | Kotak hijau muncul di kalender besok, 13:00–15:00, kolom Area Komputer |

**Bagian 3 · Mahasiswa meminjam alat** (masuk dengan NIM **9926010003**)

| # | Lakukan | Hasil yang benar |
|---|---|---|
| 5 | **Pinjam Alat** → cari `U03-001` → **Pinjam**. Biarkan waktu bawaan, jumlah `11`, keperluan `Latihan pengolahan data kelompok` → **Kirim permintaan** | Ditolak di kolom jumlah: *Jumlah alat ini hanya 10 unit.* |
| 6 | Ubah jumlah menjadi `2` → **Kirim permintaan** | **Peminjaman saya** berisi Komputer/laptop, status **Menunggu persetujuan** |

**Bagian 4 · Laboran menyerahkan dan menerima kembali** (masuk sebagai laboran)

| # | Lakukan | Hasil yang benar |
|---|---|---|
| 7 | **Peminjaman** → tab **Perlu tindakan** → **Proses** pada peminjaman langkah 6 → **Setujui & serahkan sekarang** | Peminjaman pindah ke tab **Sedang dipinjam**, status **Dipinjam** |
| 8 | Tab **Sedang dipinjam** → **Proses** → kondisi *Rusak ringan*, catatan `lepas` → **Terima kembali** | Ditolak: *Jelaskan kerusakannya (minimal 10 huruf). …* |
| 9 | Ganti catatan menjadi `Satu tombol keyboard lepas` → **Terima kembali** | Status **Dikembalikan** |
| 10 | Menu **Kerusakan** | Ada laporan baru *Komputer/laptop · Ringan · 1 unit* atas nama mahasiswa tadi, status **Dilaporkan** |
| 11 | **Tangani** → **Mulai tangani**, lalu **Tandai selesai** dengan tindakan `Tombol dipasang kembali`, kondisi *Baik* | Laporan pindah ke tab **Selesai**; di **Pemeliharaan › Riwayat** muncul baris **Perbaikan** |

**Bagian 5 · Checklist, logbook, dan laporan** (masih sebagai laboran)

| # | Lakukan | Hasil yang benar |
|---|---|---|
| 12 | **Checklist** → kartu *Area Pengelola & Penyimpanan* → **Periksa K3**. Centang semua butir **kecuali satu**, kosongkan catatannya → **Simpan checklist** | Ditolak di butir itu: *Butir yang belum terpenuhi wajib diberi catatan.* |
| 13 | **Centang semua** → **Simpan checklist** | Kartu berubah menjadi **Aman**; baris baru di **Riwayat pengisian** |
| 14 | **Logbook** → **Tambah isian**. Tanggal **kemarin**, `09:00`–`10:00`, kegiatan `Rapat persiapan praktikum`, ruang *Area Komputer*, Dosen/PIC *Dosen Demo 2*, peserta `3` → **Simpan** | Baris baru bertanda *Isian manual* |
| 15 | **Paraf** pada baris itu → setujui konfirmasi | Kolom Paraf berisi nama laboran; tombol ubah (pensil) hilang |
| 16 | **Laporan Kegiatan** (bulan ini) | **Pemeriksaan K3 ruang** dan **Isian logbook (diparaf)** bertambah satu; **Peminjaman alat › Dikembalikan … dalam keadaan rusak** bertambah satu |
| 17 | **Cetak / PDF** | Tab baru berisi laporan siap cetak dengan kolom tanda tangan Laboran & Kepala Laboratorium |

**Bagian 6 · Merapikan lagi**

| # | Lakukan | Hasil yang benar |
|---|---|---|
| 18 | Laboran: **Jadwal Ruang** → klik kotak hijau besok → **Batalkan pemesanan** → setujui konfirmasi | Pemesanan berstatus **Dibatalkan**, kalender kosong lagi |

**Tantangan tambahan (opsional):**

| # | Lakukan | Yang diharapkan |
|---|---|---|
| J1 | Mahasiswa: buka alamat `/lab/inventaris` | Halaman **akses ditolak** (403): inventaris hanya untuk laboran & Kepala Lab |
| J2 | Kepala Lab: **Logbook** | Ada tanda **Mode lihat**, tidak ada tombol **Tambah isian** maupun **Paraf** |
| J3 | dosen2: **Logbook Lab** | Hanya isian dengan Dosen/PIC *Dosen Demo 2* (mis. *Rapat persiapan praktikum*) yang tampil |
| J4 | ⚠️ Lakukan paling akhir: dosen1 menutup sesi yang sedang berjalan ([Bab 5.12](05-dosen.md#512-menutup-sesi)), lalu laboran membuka **Logbook** bulan sesi itu | Ada isian *Praktikum …* bertanda **Otomatis dari sesi**, jumlah mahasiswa = jumlah yang presensi. Kembalikan data demo setelahnya ([Bab 2](02-menyalakan-web.md)) |

[← Bab 12](12-u03-sistem-informasi.md) · [Daftar isi](README.md) · [Bab 14 →](14-faq.md)
