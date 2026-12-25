# Bab 16 · Kesesuaian dengan dokumen acuan

[← Bab 15](15-riwayat-pembaruan.md) · [Daftar isi](README.md)

Bab ini adalah **daftar periksa**: setiap permintaan di dokumen acuan dicocokkan dengan keadaan web
saat ini, supaya mudah melihat apa yang sudah ada, apa yang sebagian, dan apa yang masih direncanakan.

Dokumen acuan:

1. **Rancangan SIMRS Laboratorium Administrasi Kesehatan** dari dosen (Bu Arum), acuan utama ruang
   simulasi (menu, data, keluaran, peran, uji penerimaan).
2. **Panduan Standar Minimal Laboratorium Administrasi Kesehatan** Prodi S1 Adminkes FIKES (2024),
   acuan pengelolaan lab dan pembelajaran praktik.
3. **Masukan dosen 22 Des 2026** lewat pesan (warna, penundaan mutu, tampilan).

Isi dokumen di bawah ditulis ulang secara ringkas, bukan dikutip.

| Tanda | Arti |
|---|---|
| ✅ | Sudah ada dan bisa dicoba |
| 🟡 | Sebagian sudah ada (lihat keterangan) |
| ⬜ | Direncanakan. *T1* = sisa Tahap 1, *T2* = Tahap 2, *T3* = tahap pengembangan |
| ⏸ | **Ditunda** sesuai masukan dosen (menunggu konfirmasi mitra) |

> Diperbarui: **25 Des 2026, Langkah 11**. Bab ini ikut diperbarui setiap ada fitur baru.

## 16.1 Ringkasan

| Bagian | ✅ | 🟡 | ⬜ | ⏸ |
|---|---|---|---|---|
| Masukan dosen (pesan 22 Des) | 3 | – | – | – |
| Komponen bersama | 5 | 1 | 1 | – |
| U-01 Administrasi Pelayanan | 6 | 1 | – | – |
| U-02 Rekam Medis | 7 | – | – | – |
| U-03 Sistem Informasi | 3 | 1 | 3 | – |
| U-04 Mutu & Keselamatan Pasien | – | – | – | 8 |
| U-05A SDM | – | 1 | 6 | – |
| U-05B Keuangan | 2 | 1 | 4 | – |
| U-05C Logistik | – | – | 8 | – |
| U-06 Puskesmas | – | – | 7 | – |
| Hubungan antarmodul | 3 | – | 3 | – |
| Uji penerimaan | 2 | 3 | 1 | 1 |
| Panduan Standar Minimal Lab | 13 | 1 | – | 1 |

**Tahap 1 selesai** (Langkah 12, 25 Des 2026): alur satu pasien dari loket sampai laporan untuk **ruang
simulasi rumah sakit**, kelas & kelompok, data induk akademik, templat rubrik, pengelolaan lab
([16.12](#1612-panduan-standar-minimal-laboratorium)), halaman publik, dan pengaturan gambar. Yang belum
adalah bagian Tahap 2 (⬜ T2), pengembangan (⬜ T3), dan yang ditunda (⏸).

## 16.2 Masukan dosen (pesan 22 Des 2026)

| Masukan | Status | Keterangan |
|---|---|---|
| Warna dasar **ungu** sesuai warna fakultas | ✅ | Seluruh tampilan memakai palet ungu. Kode warna resmi fakultas bisa dipasang bila nanti diberikan |
| Bagian **manajemen mutu dilewati dulu** | ✅ | U-04 dan mutu lab tidak dibangun (lihat [16.6](#166-u-04-manajemen-mutu--keselamatan-pasien)) |
| Tampilan **tidak kaku**, pakai gambar/ilustrasi | ✅ | Ilustrasi di beranda publik, kartu unit, tata tertib, banner sambutan, state kosong, ruang simulasi, dan login. Kepala Lab bisa mengganti setiap gambar sesuai keinginan dosen lewat menu **Tampilan** ([Bab 4.8](04-kepala-lab.md#48-mengganti-gambar-tampilan)) |

## 16.3 Komponen bersama

| Menu di dokumen | Status | Di web | Manual |
|---|---|---|---|
| Masuk & pilih sesi (akun, peran, kelas, kelompok, fasilitas, periode; dosen menyiapkan/menutup sesi dan membaca hasil) | ✅ | Login NIM/NIDN/email, kelas & kelompok dikelola dosen (anggota disimpan per sesi), sesi praktikum, ruang simulasi per kelompok/individu, Siapkan → Buka → Tutup, Pantau | [Bab 3](03-masuk-dan-akun.md), [Bab 5.6–5.12](05-dosen.md#56-daftar-sesi-praktikum) |
| Hak akses per peran (petugas mencatat unitnya, pimpinan melihat ringkasan) → *matriks pengguna dan hak akses* | ✅ | Peran aplikasi + peran simulasi, menu & tombol mengikuti peran, halaman **Peran & Hak Akses** | [Bab 8.4](08-ruang-simulasi.md#84-peran-simulasi-dan-menu-yang-muncul), [Bab 8.8](08-ruang-simulasi.md#88-peran--hak-akses) |
| Data induk bersama (fasilitas, unit, poli, bangsal, tempat tidur, pegawai, layanan, penjamin, tarif, barang, pemasok, kode referensi, periode) | 🟡 | Semua sudah ada di **Data Induk & Tarif**, kecuali **barang & pemasok** (ikut U-05C, T2) | [Bab 8.7](08-ruang-simulasi.md#87-data-induk--tarif) |
| Data & dokumen (basis data relasional, lampiran berakses terbatas, tertaut lewat nomor kunjungan) | ✅ | Semua transaksi tertaut No. RM & no. kunjungan. **Lampiran simulasi** di RME dengan akses terbatas + log akses. Lampiran briefing di skenario | [Bab 10.11](10-u02-rekam-medis.md#1011-hasil-penunjang--lampiran-simulasi-di-rme) |
| Jejak aktivitas (pengguna, waktu, tindakan, alasan; akses RME, finalisasi, pembatalan, persetujuan, koreksi) | ✅ | Jejak aktivitas per ruang simulasi, log akses RME (termasuk yang ditolak), alasan wajib untuk pembatalan, adendum, koreksi bayar, ubah tarif, reset | [Bab 10.10](10-u02-rekam-medis.md#1010-kerahasiaan--pelepasan-informasi-petugas-rekam-medis) |
| Paket data praktik (data fiktif awal, paket kasus per unit, reset oleh dosen **setelah hasil disimpan**) | ✅ | Paket *RSU Sehat Bersama* dan *Data Sebulan*, jebakan latihan, **arsip lalu reset** | [Bab 8.5](08-ruang-simulasi.md#85-data-awal-di-setiap-ruang-simulasi), [Bab 5.11](05-dosen.md#511-arsipkan-lalu-reset-ruang-simulasi) |
| Cadangan & pemulihan (cadangkan basis data & dokumen, uji pulih di ruang uji) | ⬜ T2 | – | – |

## 16.4 U-01 Administrasi Pelayanan Kesehatan

| Menu di dokumen | Status | Di web | Manual |
|---|---|---|---|
| Registrasi pasien: cari pasien lama, cek calon duplikasi, identitas fiktif, kontak, No. RM, penjamin → *indeks pasien & kartu registrasi* | ✅ | Pendaftaran + cek duplikasi + NIK fiktif wajib `9999`. **Kartu pasien** bisa dicetak | [Bab 9.1](09-u01-pelayanan.md#91-pendaftaran-pasien-petugas-loket--admisi) |
| Pendaftaran & antrean: tujuan, poli, **jadwal**, dokter, jenis kunjungan, penjamin; nomor antrean; waktu daftar/panggil/mulai/selesai → *tiket antrean* | 🟡 | Semua ada, termasuk **cetak tiket antrean** dan keempat waktu. Yang belum: **jadwal praktik dokter** (dokter dipilih dari daftar dokter unit) | [Bab 9.1 d](09-u01-pelayanan.md#d-mencetak-tiket-antrean--kartu-pasien), [Bab 9.2](09-u01-pelayanan.md#92-antrean--poli) |
| Administrasi rawat jalan: status terdaftar/menunggu/dilayani/selesai/batal, alih poli, penunjang, rujukan | ✅ | Detail kunjungan | [Bab 9.3](09-u01-pelayanan.md#93-detail-kunjungan-petugas-pelayanan) |
| Pelayanan penunjang: permintaan lab/radiologi/farmasi, status diminta/diproses/selesai, hasil contoh dari dosen | ✅ | Menu Penunjang; hasil dari paket data | [Bab 9.4](09-u01-pelayanan.md#94-penunjang-petugas-penunjang) |
| Admisi & tempat tidur: dari kunjungan atau masuk langsung, pilih bangsal/kelas/tempat tidur, cegah satu tempat tidur dua pasien | ✅ | Rawat Inap + papan tempat tidur; dikunci di sistem dan diuji otomatis | [Bab 9.5](09-u01-pelayanan.md#95-rawat-inap-petugas-admisibangsal) |
| Pindah & pulang: waktu dan tujuan pindah, waktu dan status pulang, status tempat tidur mengikuti kesiapan bangsal | ✅ | Pindah, Pulang, **Tandai siap** | [Bab 9.5](09-u01-pelayanan.md#95-rawat-inap-petugas-admisibangsal) |
| Serah terima ke RME dan kasir (No. RM – no. kunjungan – tagihan tetap tertaut) | ✅ | RME dibuka dari kunjungan; layanan selesai menjadi rincian tagihan | [Bab 10](10-u02-rekam-medis.md), [Bab 11](11-u05b-tagihan-kasir.md) |
| **Bukti praktik**: pasien lama tanpa No. RM baru → rawat inap → pindah tempat tidur → pulang → cocokkan riwayat dengan hunian | ✅ | Skenario contoh + Latihan B | [Bab 13](13-latihan-lengkap.md#latihan-b-pasien-igd-dirawat-inap-pindah-tempat-tidur-pulang) |

## 16.5 U-02 Rekam Medis & Informasi Kesehatan

| Menu di dokumen | Status | Di web | Manual |
|---|---|---|---|
| Indeks & pencarian: cari dari No. RM, riwayat kunjungan, indeks **diagnosis, tindakan, petugas, periode** untuk pengguna berwenang | ✅ | **Indeks & Berkas** (indeks pasien) + **Indeks Kasus** (diagnosis, tindakan, dokter, saringan periode) | [Bab 10.9](10-u02-rekam-medis.md#109-indeks-pasien--berkas-fisik), [Bab 10.12](10-u02-rekam-medis.md#1012-indeks-kasus-diagnosis-tindakan-dokter) |
| Penyimpanan berkas fisik: rak, aktif/inaktif, peminjam, keluar/kembali, batas kembali, tracer | ✅ | Pinjam/kembali berkas, tab *Terlambat kembali* | [Bab 10.9](10-u02-rekam-medis.md#109-indeks-pasien--berkas-fisik) |
| Formulir RME latihan dari no. kunjungan: catatan pelayanan, diagnosis/tindakan, **hasil penunjang**, ringkasan pulang, **lampiran simulasi** | ✅ | Formulir RME (ringkasan pulang khusus rawat inap), kartu **Hasil penunjang**, **Lampiran simulasi** | [Bab 10.3](10-u02-rekam-medis.md#103-mengisi-draf-petugas-pelayanan), [Bab 10.11](10-u02-rekam-medis.md#1011-hasil-penunjang--lampiran-simulasi-di-rme) |
| Klasifikasi & kode: daftar kode paket praktik; simpan kode, deskripsi, petugas, status verifikasi | ✅ | Pengodean + terima/tolak kode | [Bab 10.6–10.7](10-u02-rekam-medis.md#106-pengodean-petugas-pengodean) |
| Assembling & kelengkapan: daftar periksa, kembalikan berkas belum lengkap ke penanggung jawab | ✅ | Cek kelengkapan | [Bab 10.5](10-u02-rekam-medis.md#105-cek-kelengkapan--verifikasi-petugas-rekam-medis) |
| Finalisasi & koreksi: draf → diverifikasi → final; adendum menyimpan versi lama, penulis, waktu, alasan | ✅ | Finalisasi + adendum + riwayat adendum | [Bab 10.7–10.8](10-u02-rekam-medis.md#108-adendum-koreksi-rme-final) |
| Kerahasiaan & pelepasan data: batasi lihat/ubah/ekspor per peran, permintaan salinan + persetujuan, log akses, keluaran agregat untuk kelas | ✅ | Isi klinis terkunci untuk peran tanpa hak, register permintaan salinan, log akses; ekspor hanya data agregat lewat U-03 | [Bab 10.10](10-u02-rekam-medis.md#1010-kerahasiaan--pelepasan-informasi-petugas-rekam-medis) |
| **Bukti praktik**: telusuri berkas fisik → lengkapi RME → finalisasi → adendum; petugas loket gagal membuka isi klinis | ✅ | Skenario contoh + Latihan C | [Bab 13](13-latihan-lengkap.md#latihan-c-rekam-medis-saja-dari-kunjungan-riwayat) |

## 16.6 U-04 Manajemen Mutu & Keselamatan Pasien

⏸ **Ditunda seluruhnya** (profil indikator, dasbor mutu, audit internal, register risiko, insiden, RCA,
FMEA, tindak lanjut) sesuai pesan dosen 22 Des 2026: bagian mutu menunggu konfirmasi mitra. Web tidak
menampilkan menu setengah jadi untuk bagian ini. Akan dikerjakan setelah ada konfirmasi.

## 16.7 U-05 Manajemen SDM, Keuangan, dan Logistik

**U-05A SDM** (T2)

| Menu di dokumen | Status | Keterangan |
|---|---|---|
| Data pegawai & organisasi | 🟡 | Daftar pegawai fiktif (nomor, profesi, jabatan, unit, hubungan kerja) sudah tampil di Data Induk. Tautan ke pusat biaya & pengelolaannya: T2 |
| Analisis jabatan, analisis beban kerja, jadwal & shift, kehadiran/cuti/lembur, dokumen & kompetensi (STR/SIP), dasbor ketenagaan | ⬜ T2 | – |

**U-05B Keuangan**

| Menu di dokumen | Status | Keterangan |
|---|---|---|
| Akun, pusat biaya, dan tarif per periode berlaku; nilai tarif disimpan saat transaksi | 🟡 | **Tarif per periode** + **harga beku** ✅ ([Bab 11.8](11-u05b-tagihan-kasir.md#118-tarif-per-periode-bagian-keuangan)). Akun & pusat biaya: T2 |
| Tagihan layanan dari layanan selesai U-01, koreksi yang bisa dilacak | ✅ | [Bab 11.1–11.3](11-u05b-tagihan-kasir.md#111-daftar-tagihan) |
| Kasir & penerimaan: tunai/non-tunai, bayar sebagian, saldo, koreksi berotorisasi, kuitansi, rekap kas | ✅ | [Bab 11.4–11.7](11-u05b-tagihan-kasir.md#114-menerima-pembayaran) |
| Rencana anggaran, belanja & utang pemasok, biaya layanan & unit cost, rekonsiliasi & laporan | ⬜ T2 | Termasuk uji unit cost (Rp8 juta + Rp2 juta) / 100 = Rp100.000 |

**U-05C Logistik** (T2): data barang & pemasok, perencanaan & pengadaan, penerimaan (bets, kedaluwarsa),
penyimpanan & stok (FEFO/FIFO), permintaan & distribusi, stok opname, retur & penarikan, dasbor
persediaan. Semuanya ⬜ T2, termasuk uji saldo gudang 90 / IGD 35.

## 16.8 U-06 Manajemen Puskesmas & Program Kesehatan

⬜ **T2** seluruhnya: profil fasilitas & wilayah, pendaftaran & pelayanan dasar Puskesmas, profil program
& indikator, RUK/RPK, pencatatan kegiatan & sasaran, pelaporan & profil Puskesmas, evaluasi & tindak
lanjut. Termasuk uji cakupan Desa A 90%, Desa B 66%, gabungan 78% terhadap target 85%.

## 16.9 U-03 Sistem Informasi Manajemen Kesehatan

| Menu di dokumen | Status | Di web | Manual |
|---|---|---|---|
| Mode demonstrasi: fasilitas rumah sakit **dan Puskesmas**, akun per peran, paket kasus dari awal sampai laporan | 🟡 | Rumah sakit ✅ (paket *Data Sebulan*). Puskesmas ikut U-06 (T2) | [Bab 12.0](12-u03-sistem-informasi.md#120-data-untuk-latihan-paket-data-sebulan) |
| Impor & kamus data (CSV/Excel ke area pemeriksaan, templat, definisi kolom) | ⬜ T2 | – | – |
| Validasi & koreksi data (kosong, ganda, kode salah, urutan tanggal, relasi putus; pisahkan baris gagal) | ⬜ T2 | – | – |
| Pengolahan & rekap (saring unit & periode; jumlah, persentase, waktu tunggu; definisi, satuan, periode indikator) | ✅ | Rekap & Indikator + ikon ⓘ definisi | [Bab 12](12-u03-sistem-informasi.md) |
| Dasbor operasional (volume, median waktu tunggu, status tempat tidur, contoh indikator; agregat → sumber) | ✅ | Dasbor + **Data Sumber** | [Bab 12](12-u03-sistem-informasi.md) |
| Pelaporan & ekspor (saringan, tanggal buat, sumber, draf/final; Excel, CSV, PDF) | ✅ | Laporan draf → final, ekspor Excel/CSV, cetak/PDF | [Bab 12](12-u03-sistem-informasi.md) |
| Demo pertukaran data (pemetaan pasien/kunjungan/diagnosis, status kirim/gagal, respons tiruan) | ⬜ T2 | Hanya memakai respons tiruan, tanpa sambungan ke layanan sungguhan | – |
| **Bukti praktik**: impor 20 baris (1 tanggal salah, 1 kode salah) → 18 diterima → perbaiki → total ekspor = rekap | 🟡 | Bagian "ekspor = rekap dengan saringan sama" ✅ dan diuji otomatis. Bagian impor: T2 | – |

## 16.10 Hubungan antarmodul

| Aliran | Status | Keterangan |
|---|---|---|
| U-01 → U-02 (identitas, unit, layanan, waktu, status membuka RME) | ✅ | Lewat No. RM & no. kunjungan |
| U-01 → U-05B (layanan selesai → rincian tagihan sesuai tarif berlaku) | ✅ | Harga beku saat layanan dicatat |
| U-01 & U-02 → U-03 (waktu alur, jumlah kunjungan, kelengkapan RME untuk rekap) | ✅ | Bagian ke U-04: ⏸ |
| U-05A → U-05B (lembur/biaya tenaga) | ⬜ T2 | – |
| U-05C → U-05B (pesanan, penerimaan, tagihan pemasok; pemakaian untuk biaya unit) | ⬜ T2 | – |
| U-06 → U-03 (rekap kegiatan & cakupan dengan penanda Puskesmas) | ⬜ T2 | – |

## 16.11 Paket per kelas & uji penerimaan

**Paket per kelas** (akun, data awal, lembar kasus, instruksi per peran, hasil yang diharapkan,
salinan keluaran untuk penilaian):

| Isi paket | Status | Di web |
|---|---|---|
| Akun pengguna & data awal | ✅ | Akun dibuat Kepala Lab; dosen membuat kelas, mengisi mahasiswa, dan membagi kelompok ([Bab 5.17](05-dosen.md#517-kelas--kelompok)); paket data disalin ke tiap ruang simulasi |
| Lembar kasus & instruksi per peran | ✅ | Briefing + lampiran skenario, langkah tugas dengan peran yang dibutuhkan ([Bab 5.2](05-dosen.md#52-membuat-skenario-lewat-wizard)) |
| Hasil yang diharapkan | 🟡 | Kunci jawaban & jebakan sudah tersimpan di paket data. **Umpan balik otomatis** dari kunci itu ke lembar penilaian: ⬜ T3 |
| Salinan keluaran untuk penilaian | ✅ | Pengumpulan hasil, lembar penilaian dengan bukti kerja, arsip sebelum reset |

**Uji penerimaan** (diuji otomatis setiap kali kode berubah):

| Unit | Status | Keterangan |
|---|---|---|
| U-01: No. RM lama dipakai, kunjungan bernomor baru, tempat tidur tidak bisa dua episode aktif | ✅ | – |
| U-02: RME bisa final, koreksi → adendum, pengguna tanpa hak tidak melihat isi klinis | ✅ | – |
| U-03: baris impor salah bisa ditelusuri; dasbor & ekspor dengan saringan sama → angka sama | 🟡 | Dasbor = ekspor ✅; impor T2 |
| U-04: indikator tertelusur ke sumber; audit/insiden → tindakan ber-PIC, tenggat, verifikasi | ⏸ | Ditunda |
| U-05: kebutuhan tenaga dihitung ulang; tagihan cocok dengan transaksi; kirim & terima → saldo tepat | 🟡 | Tagihan = transaksi ✅; tenaga & stok T2 |
| U-06: kegiatan tertelusur dari rencana ke laporan; cakupan dihitung ulang | ⬜ T2 | – |
| Lintas unit: reset memulihkan data awal; hasil kelas lain tetap bisa diakses sesuai peran; cadangan bisa dipulihkan | 🟡 | Reset & akses antarkelas ✅; cadangan T2 |

## 16.12 Panduan Standar Minimal Laboratorium

| Bagian panduan | Isi singkat | Status | Di web / rencana |
|---|---|---|---|
| Bab III 3.2 | Ruang praktik ±2,5 m² per mahasiswa (50 m² untuk 20 orang) | ✅ | Kapasitas ruang dibatasi luasnya di **Data Induk › Ruang** ([Bab 4.6 d](04-kepala-lab.md#d-ruang)), dicek saat menjadwalkan sesi dan saat memesan ruang ([Bab 7.1](07-laboran.md#71-jadwal-ruang--pemesanan)) |
| Bab V 5.1 | Pengelola: kepala lab, koordinator, laboran, dosen pengampu | ✅ | Peran aplikasi Kepala Lab, Dosen, Laboran, Mahasiswa ([Bab 1](01-pengenalan.md)) |
| Bab VI 6.1 | Jenis layanan: praktikum, simulasi/demonstrasi, ujian praktik, penelitian, pelatihan & pengabdian | ✅ | Praktikum, simulasi, ujian (jenis skenario *Ujian*); penelitian, pengabdian masyarakat, pelatihan, dan praktikum tambahan sebagai tujuan pemesanan ruang ([Bab 5.20](05-dosen.md#520-pemakaian-ruang)) |
| Bab VI 6.2 | Siklus: perencanaan (CPMK, skenario, kelompok, jadwal) → persiapan (**checklist kesiapan**) → pelaksanaan (briefing, praktik, supervisi, refleksi, daftar hadir) → penutupan (**checklist penutupan/logbook**) → evaluasi (rubrik) | ✅ | Perencanaan (CPMK di data induk, kelas & kelompok, skenario, jadwal), checklist kesiapan & penutupan ([Bab 7.6](07-laboran.md#76-checklist-kesiapan-penutupan-dan-k3)), pelaksanaan, logbook otomatis saat sesi ditutup ([Bab 7.7](07-laboran.md#77-logbook-pemakaian-lab)), evaluasi rubrik |
| Bab VI 6.3 | Keterkaitan mata kuliah dengan unit praktik | ✅ | 12 mata kuliah + pemetaan unit + contoh CPMK, bisa dikelola Kepala Lab di **Data Induk** ([Bab 4.6 b](04-kepala-lab.md#b-mata-kuliah--cpmk)) |
| Bab VI 6.4 | Setiap praktikum punya rubrik yang diinformasikan ke mahasiswa | ✅ | Rubrik di skenario (bisa dari **templat rubrik**, [Bab 5.18](05-dosen.md#518-templat-rubrik)), terbuka untuk mahasiswa sebelum praktik ([Bab 6](06-mahasiswa.md)) |
| Bab VII 7.1 | Pengadaan disertai dokumen penerimaan, pemeriksaan fungsi, pencatatan inventaris, PIC, lokasi | 🟡 | Pencatatan inventaris dengan kode, PIC, lokasi, tanggal perolehan, sumber dana, kondisi, foto ✅ ([Bab 7.2](07-laboran.md#72-inventaris-alat)). Unggah dokumen penerimaan/berita acara pemeriksaan fungsi: ⬜ (bisa ditambahkan bila diminta) |
| Bab VII 7.2 | Pemeliharaan berkala (sebelum/sesudah pakai, tiap semester, 2×/tahun, tiap tahun anggaran) | ✅ | Sebelum/sesudah pakai lewat checklist kesiapan & penutupan; rencana pemeliharaan tiap bulan/3 bulan/semester/tahun anggaran dengan penanda jatuh tempo dan riwayat ([Bab 7.4](07-laboran.md#74-pemeliharaan-berkala)) |
| Bab VII 7.3 | SI lab minimal mencatat: inventaris, lokasi & kondisi alat, jadwal penggunaan, peminjaman/pengembalian, pengguna, pemeliharaan, kerusakan, laporan kegiatan; akun demo & data sintetis; akses berbasis peran; data latihan diarsipkan | ✅ | Pengguna, akses berbasis peran, data sintetis, arsip; inventaris + lokasi & kondisi, jadwal/pemesanan ruang, peminjaman/pengembalian, pemeliharaan, kerusakan, **laporan kegiatan** per bulan/semester ([Bab 7](07-laboran.md)) |
| Bab VIII 8.1–8.2 | Risiko & sarana keselamatan (APAR, P3K, jalur evakuasi, listrik, nomor darurat) | ✅ | **Checklist K3** per ruang dengan catatan temuan dan penanda bila lebih dari sebulan belum diperiksa ([Bab 7.6](07-laboran.md#76-checklist-kesiapan-penutupan-dan-k3)). Halaman publik **Tata Tertib** memuat langkah keadaan darurat, nomor darurat, dan sarana keselamatan ([Bab 3.0 d](03-masuk-dan-akun.md#d-tata-tertib)) |
| Bab VIII 8.3 | Data fiktif, label `DATA SIMULASI – BUKAN DATA PASIEN NYATA` di dokumen simulasi, kerahasiaan | ✅ | Label di setiap layar simulasi, cetakan, dan ekspor; NIK fiktif wajib `9999` |
| Bab VIII 8.4 | Tidak ada kegiatan klinis di luar kompetensi | ✅ | Isi klinis hanya teks latihan; web tidak memberi diagnosis/saran medis |
| Bab IX, Lampiran 1 & 4 | Indikator monitoring, audit kelayakan, rencana tindak lanjut (mutu lab) | ⏸ | Ditunda bersama U-04 |
| Lampiran 2 | Formulir inventaris (nama, spesifikasi/merek, jumlah, kondisi, lokasi, kode, PIC) | ✅ | Semua kolom ada di formulir alat, plus label QR untuk ditempel ([Bab 7.2](07-laboran.md#72-inventaris-alat)) |
| Lampiran 3 | Logbook (tanggal/jam, mata kuliah, dosen/PIC, jumlah mahasiswa, ruang, alat, kondisi awal/akhir, paraf) | ✅ | Dibuat otomatis saat sesi ditutup, bisa diisi manual, diparaf laboran, dicetak format Lampiran 3 ([Bab 7.7](07-laboran.md#77-logbook-pemakaian-lab)) |

[← Bab 15](15-riwayat-pembaruan.md) · [Daftar isi](README.md)
