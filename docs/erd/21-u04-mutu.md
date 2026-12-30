# 21 · U-04 Manajemen Mutu & Keselamatan Pasien (Langkah 27)

> Acuan: (1) dokumen Bu Arum, bagian **U-04 Manajemen Mutu dan Keselamatan Pasien** (8 baris fitur, baris *Peran*, baris *Bukti praktik*), tabel aliran **U-01 dan U-02 ke U-03/U-04**, uji penerimaan U-04, dan rujukan Permenkes 30/2022 & 11/2017; (2) **kiriman Bu Arum 30 Des 2026**: tabel lima menu (tangkapan layar) dan **Master Indikator Mutu RS per Unit** (75 indikator, 41 unit, lembar *Cara Pakai*). Berkas kiriman disimpan lokal di `tambahan_kurangan_manajemen_danlainlain/` (tidak masuk repo).
> Status: **rancangan disepakati (27-1, enam keputusan user 30 Des 2026).** Rencana sub-langkah: 27-1 rancangan, 27-2 backend indikator + pengukuran + dasbor, 27-3 tampilannya, 27-4 backend insiden + RCA + audit + risiko + FMEA + tindak lanjut, 27-5 tampilannya + kunci jawaban + hasil kerja + membuka U-04 di wizard & halaman publik. Mutu lab (Panduan Bab IX) menyusul sebagai **Langkah 28** dengan rancangan sendiri.

## Gambaran singkat

U-04 sebelumnya **ditunda** sampai ada konfirmasi mitra. Kiriman Bu Arum 30 Des 2026 menjadi konfirmasinya. Mahasiswa belajar **mengukur mutu, memeriksa kepatuhan, menyelidiki insiden, dan menilai kemungkinan kegagalan proses sebelum insiden terjadi** (kalimat pembuka U-04 di dokumen).

```
U-01 pendaftaran & waktu tunggu ─┐
U-02 RME, kelengkapan, kode ─────┤
U-05A orientasi, kredensial ─────┼→ Pengukuran indikator (otomatis / manual) → validasi → Dashboard Mutu
U-05B klaim ─────────────────────┤                                    │ tidak tercapai
U-05C permintaan, opname, terima ┘                                    ▼
                         Insiden → telaah → RCA ──────────→  Tindak Lanjut Perbaikan  ←── Audit Mutu Internal (temuan)
                         Register Risiko (awal → residual) ─→  (PJ, tenggat, bukti,    ←── FMEA (prioritas RPN)
                                                               verifikasi efektivitas)
```

| Menu | Isi singkat | Analogi |
|---|---|---|
| **1. Dashboard Mutu** | Capaian semua indikator aktif terhadap target, tren 6 bulan, tindak lanjut yang melewati tenggat, insiden per status, temuan audit terbuka, risiko tinggi | Seperti papan nilai kelas: sekilas terlihat siapa yang di bawah KKM dan tugas apa yang terlambat |
| **2. Indikator Mutu** | Kamus/profil indikator (dari master Bu Arum, bisa diimpor), pengukuran per unit per periode: pembilang & penyebut otomatis dari data aplikasi atau diisi manual, sistem menghitung capaian, mahasiswa memvalidasi, catatan analisis tren | Seperti rapor: rumus nilainya tetap, angkanya diisi tiap bulan, wali kelas memeriksa sebelum dibagikan |
| **3. Tindak Lanjut Perbaikan** | Satu daftar tindakan dari semua sumber (indikator, insiden/RCA, audit, risiko, FMEA): PJ, tenggat, bukti pelaksanaan, penilaian efektivitas, baru ditutup | Seperti daftar PR: ada yang mengerjakan, ada tenggat, dan guru memeriksa apakah PR benar-benar menyelesaikan masalah |
| **4. Insiden Keselamatan Pasien** | Laporan insiden fiktif (kronologi, lokasi, waktu, jenis, tindak awal), telaah + grading, **RCA** untuk insiden terpilih, tindakan yang tertaut ke laporan. Detail laporan dibatasi | Seperti buku kejadian sekolah yang hanya boleh dibaca guru BK |
| **5. Audit Mutu Internal** | Jadwal, ruang lingkup, kriteria, sampel, daftar periksa, bukti, temuan, rekomendasi, verifikasi hasil perbaikan | Seperti pemeriksaan buku tugas oleh wali kelas: dicek per butir, dicatat yang kurang, lalu dicek ulang |
| **6. Register Risiko** | Proses, risiko, sebab, dampak, kemungkinan, kendali, tingkat risiko awal, PJ, mitigasi, nilai ulang (residual). Matriks awal & residual | Seperti peta rawan banjir: dinilai seberapa sering dan seberapa parah, lalu dinilai lagi setelah tanggul dibangun |
| **7. FMEA** | Langkah proses → mode kegagalan → dampak, sebab, kendali → skor S × O × D = RPN → prioritas mitigasi → RPN setelah perbaikan | Seperti latihan evakuasi di atas kertas: dibayangkan apa saja yang bisa salah sebelum benar-benar terjadi |

## Pencocokan dengan teks dokumen Bu Arum

### A. Tabel lima menu (kiriman 30 Des 2026)

| Teks Bu Arum | Di SILAKES | Catatan |
|---|---|---|
| **Dashboard Mutu**: "Memantau capaian indikator, tren, dan tindak lanjut yang melewati tenggat." | Menu **Dashboard Mutu**: kartu capaian per indikator (warna tercapai/tidak/Tidak Berlaku/Belum Ada Data), grafik tren 6 bulan per indikator terpilih, daftar **tindak lanjut lewat tenggat**, ringkasan insiden, temuan audit, risiko | ✅ |
| **Indikator Mutu**: "Memasukkan pembilang, penyebut, dan target. Sistem menghitung capaian, lalu mahasiswa memvalidasi hasilnya." | Menu **Indikator Mutu**: profil (target bisa diubah Tim Mutu), pengukuran per unit + bulan dengan isian pembilang & penyebut (atau **Ambil dari data aplikasi**), capaian dihitung langsung, **validasi** oleh Tim Mutu | ✅ Keputusan 2 (campuran otomatis + manual) |
| **Tindak Lanjut Perbaikan**: "Menetapkan penanggung jawab dan tenggat, mencatat bukti pelaksanaan, lalu menilai efektivitas tindakan." | Menu **Tindak Lanjut Perbaikan** `TLP-`: PJ (pegawai fiktif) + unit + tenggat → bukti pelaksanaan → penilaian efektivitas (efektif = ditutup, tidak efektif = dibuka lagi dengan tenggat baru) | ✅ |
| **Insiden Keselamatan Pasien**: "Melaporkan dan menelaah insiden fiktif, lalu membuat tindakan yang tertaut ke laporan." | Menu **Insiden Keselamatan Pasien** `INS-`: lapor → telaah (jenis, grading) → investigasi sederhana atau **RCA** `RCA-` → tindakan `TLP-` bersumber insiden | ✅ RCA di dalam menu ini (Keputusan 1) |
| **Audit Mutu Internal**: "Mencatat kriteria, bukti, dan temuan audit, lalu memverifikasi hasil perbaikan." | Menu **Audit Mutu Internal** `AUD-`: rencana (jadwal, lingkup, kriteria, sampel) → daftar periksa per sampel + bukti → temuan `TMU-` + rekomendasi → tindakan `TLP-` → **verifikasi hasil perbaikan** oleh Auditor | ✅ |

### B. Delapan baris fitur (dokumen lama)

| Teks Bu Arum | Di SILAKES | Catatan |
|---|---|---|
| **Profil indikator mutu**: "Definisikan indikator, pembilang, penyebut, kriteria, satuan, sumber, target, penanggung jawab, dan frekuensi. Tandai penyebut nol sebagai tidak dapat dihitung." → *Kamus dan lembar indikator.* | Tab **Kamus indikator** di menu Indikator Mutu: 14 kolom master + penanggung jawab + status aktif; penyebut nol → **Tidak Berlaku** / **Belum Ada Data** (aturan lembar *Cara Pakai*); cetak kamus & lembar indikator | ✅ |
| **Pengumpulan dan dasbor**: "Ambil data yang tersedia dari U-01/U-02 atau masukkan pengukuran manual. Verifikasi periode, tampilkan capaian terhadap target, dan catat analisis tren." → *Grafik capaian dan catatan evaluasi.* | Pengukuran otomatis untuk 13 indikator bersumber data aplikasi (tabel C), manual untuk sisanya; validasi memeriksa periode sudah selesai; Dashboard Mutu; **catatan analisis tren** per indikator per bulan; cetak grafik capaian + catatan evaluasi | ✅ |
| **Audit internal**: "Susun jadwal, ruang lingkup, kriteria, sampel, dan daftar periksa. Simpan bukti, temuan, rekomendasi, serta hasil verifikasi perbaikan." → *Laporan audit dan daftar temuan.* | Menu Audit Mutu Internal (lihat A) + cetak laporan audit & daftar temuan | ✅ |
| **Register risiko**: "Rekam proses, risiko, sebab, dampak, kemungkinan, kendali yang ada, tingkat risiko dan penanggung jawab. Nilai kembali risiko setelah mitigasi." → *Matriks risiko awal dan residual.* | Menu **Register Risiko** `RSK-` + matriks 5 × 5 awal & residual (cetak) | ✅ Keputusan 1 (tidak ada di tabel lima menu, ditambahkan dari dokumen lama) |
| **Pelaporan insiden**: "Catat kronologi, lokasi, tanggal, jenis insiden, tindak awal, dan status telaah. Gunakan kode kasus latihan dan batasi akses detail laporan." → *Register insiden dan status telaah.* | Menu Insiden: isian persis itu; pasien ditulis sebagai **kode kasus latihan** (mis. `KASUS-U04-01`), boleh ditautkan ke No. RM fiktif; detail (kronologi, pasien, RCA) hanya untuk pelapor, Tim Mutu, Pimpinan, dosen; peran lain melihat register tanpa detail; cetak register | ✅ |
| **RCA**: "Analisis akar masalah dari insiden terpilih. Dokumentasikan kronologi, faktor penyebab, bukti, akar masalah, dan tindakan perbaikan." → *Lembar RCA dan rekomendasi.* | Lembar `RCA-` di detail insiden: garis waktu, faktor penyebab per kategori, bukti, analisis "mengapa" bertingkat → akar masalah, rekomendasi, tindakan `TLP-`; cetak lembar RCA | ✅ Di dalam menu Insiden |
| **FMEA**: "catat kemungkinan kegagalan proses, dampak, sebab, dan kendali. Skor dampak, kemungkinan, dan kemampuan deteksi dengan skala latihan untuk menentukan prioritas." → *Lembar FMEA dan prioritas mitigasi.* | Menu **FMEA** `FMEA-`: skala latihan 1–10, RPN = S × O × D, urutan prioritas, mitigasi `TLP-`, RPN setelah perbaikan; cetak lembar | ✅ Keputusan 1 |
| **Tindak lanjut**: "Tetapkan tindakan korektif atau pencegahan, penanggung jawab, tenggat, dan bukti. Verifikasi efektivitas sebelum tindakan ditutup." → *Daftar tindakan dan hasil verifikasi.* | Menu Tindak Lanjut Perbaikan (jenis **korektif / pencegahan**) + cetak daftar tindakan & hasil verifikasi | ✅ |
| **Peran**: "Pelapor simulasi, tim mutu, auditor, penanggung jawab unit, dan pimpinan." | Peran baru **Pelapor** `incident_reporter`, **Tim Mutu** `quality_team`, **Auditor** `auditor`; PJ unit = **Kepala Unit** `unit_head` (sudah ada); pimpinan = **Pimpinan** `executive` | ✅ Keputusan 3 |
| **Bukti praktik**: "Laporkan kasus fiktif berkas tertukar yang terdeteksi sebelum pelayanan, buat RCA dan tindak lanjut, lalu lakukan FMEA pada alur pelabelan sebelum perubahan diterapkan." | Kasus latihan `KASUS-U04-01` (kartu kasus di menu Insiden, tanpa jawaban) → laporan `INS-` jenis **KNC** → RCA → tindakan `TLP-` → FMEA "Alur pelabelan berkas rekam medis" dengan langkah proses dari paket | ✅ Kasus & kunci jawaban *buatan sendiri* |
| Aliran **U-01 dan U-02 ke U-03/U-04**: "Waktu alur pelayanan, jumlah kunjungan, atau kelengkapan RME menjadi bahan rekap dan indikator." Pengenal: nomor kunjungan, kode unit, periode | Indikator otomatis REG-01, REG-02, INM-05, RM-01, RM-02 dihitung dari kunjungan, waktu tunggu, kelengkapan & kode RME per unit + bulan; setiap angka bisa **ditelusuri** ke daftar nomor kunjungan / No. RM | ✅ |
| U-03 dasbor: "Tampilkan … serta contoh indikator mutu atau program." | Dasbor U-03 ruang RS mendapat kartu kecil **Indikator mutu** (jumlah tercapai dari yang tervalidasi bulan lalu, tautan ke Dashboard Mutu) | Tambahan kecil |
| Uji penerimaan U-04: "Indikator dapat ditelusuri ke sumber. Audit atau insiden menghasilkan tindakan yang memiliki penanggung jawab, tenggat, dan verifikasi." | Panel **Telusuri** di setiap pengukuran otomatis (baris sumber pembilang & penyebut); tindakan wajib PJ + tenggat, hanya bisa ditutup setelah verifikasi efektif; feature test | ✅ |

### C. Master Indikator (CSV/xlsx + lembar *Cara Pakai*)

| Aturan di lembar *Cara Pakai* | Di SILAKES |
|---|---|
| 75 indikator, 41 unit/fungsi; nama unit = usulan pengelola data | Paket memuat **ke-75 indikator dan ke-41 unit pengelola** apa adanya (teks & acuan tidak diubah) |
| Kategori INM: acuan Permenkes 30/2022, terapkan profil lengkap resmi | Kategori **INM** ditandai chip "INM" + tautan acuan; SILAKES **tidak** menyalin profil resmi lengkap (hanya kolom master), ada keterangan "lihat profil resmi untuk kriteria & sampling" |
| Kategori internal simulasi: ambang target praktikum | Chip "Internal simulasi", target bisa diubah Tim Mutu (perubahan tercatat jejak) |
| Satuan %: target angka skala 0–100, operator ≥ 80 dibaca minimal 80% | Kolom `target_operator` (`gte` / `lte`) + `target_value` desimal; capaian dibandingkan menurut operator |
| Satuan indeks (kepuasan pasien): A dan B komponen indeks, faktor 25, ≥ 76,61 | Kolom `factor` (100 atau 25); capaian = A ÷ B × faktor |
| Penyebut nol: data lengkap & tidak ada kasus → **Tidak Berlaku**; data belum lengkap → **Belum Ada Data** | Pengukuran menyimpan tanda *data lengkap*; status capaian: Tercapai / Tidak tercapai / Tidak Berlaku / Belum Ada Data. Tidak Berlaku & Belum Ada Data tidak dihitung sebagai 0% |
| Indikator lintas unit: INM satu kode induk, unit sumber disimpan di tabel pengukuran; rekap RS = ΣA ÷ ΣB dengan pencegahan duplikasi | Pengukuran per **unit sumber** (unik indikator + unit sumber + periode, jadi satu unit tidak bisa masuk dua kali); rekap RS = ΣA ÷ ΣB pengukuran tervalidasi |
| Satu baris satu master; capaian per unit dan periode terpisah dari master | Tabel `sim_quality_indicators` (master) terpisah dari `sim_quality_measurements` |
| CSV UTF-8 koma, desimal titik | **Impor master** menerima .csv (UTF-8, koma, titik) dan .xlsx dengan 14 kolom persis templat Bu Arum; **Ekspor master** menghasilkan format yang sama (bisa diimpor ulang) |
| "Sistem perlu mendukung impor master, unit tambahan, operator batas atas, dan rumus indeks." | Keempatnya didukung: impor master; unit pengelola baru otomatis ditambah saat impor; operator `≤`; faktor 25 |
| Periode: 74 bulanan, 1 semesteran (INM-13) | Kolom `period_type` (`monthly` / `semester`); pengukuran semesteran memakai periode 6 bulan (Jan–Jun, Jul–Des) |

## Keputusan user (30 Des 2026)

1. ✅ **Tujuh menu**: lima menu dari kiriman terbaru + **Register Risiko** dan **FMEA** dari dokumen lama (karena bukti praktik meminta FMEA). **RCA masuk ke telaah di menu Insiden.**
2. ✅ **Data capaian campuran**: indikator yang datanya sudah ada di SILAKES diisi otomatis dari data ruang (dengan tautan ke sumber), sisanya manual; semua tetap divalidasi mahasiswa.
3. ✅ **Tiga peran baru** (Pelapor, Tim Mutu, Auditor) + pakai ulang **Kepala Unit** (penanggung jawab unit) dan **Pimpinan**. Peran lain di ruang RS juga boleh melaporkan insiden.
4. ✅ **Mutu lab ikut dikerjakan** setelah U-04 (Langkah 28, rancangan terpisah `22-mutu-lab.md`).
5. ✅ **Indikator aktif ± 30**: ke-75 dimuat, hanya yang unitnya ada di RSU Sehat Bersama yang aktif (Tafsiran 2 dikukuhkan).
6. ✅ **Unit Kamar Operasi** ditambah sebagai data induk (tanpa transaksi) agar INM-06 (≤ 5%) aktif untuk jebakan `upper_bound_target`.

## Tafsiran bawaan (bisa dikoreksi user)

1. **Hanya ruang rumah sakit.** Master Bu Arum berjudul "Indikator Mutu RS per Unit", jadi menu U-04 tampil di ruang RS saja (disembunyikan di ruang Puskesmas lewat `SimNavigation`, seperti menu khusus RS lain).
2. **Indikator aktif.** Ke-75 indikator dimuat, tetapi hanya yang unit/layanannya ada di RSU Sehat Bersama yang **aktif** di paket (± 30 indikator: semua INM yang relevan + indikator unit pendaftaran, rawat jalan, rawat inap, IGD, laboratorium, radiologi, farmasi, rekam medis, gudang, pengadaan, keuangan, klaim, SDM, Komite Mutu, PPI). Sisanya **nonaktif** dengan keterangan dari kolom *Definisi* ("Aktifkan bila RS memiliki layanan …"). Tim Mutu bisa mengaktifkan/menonaktifkan. Hanya indikator aktif yang diukur & tampil di dasbor.
3. **Siapa mengisi, siapa memvalidasi.** Pengukuran diisi **Kepala Unit** (PJ unit) atau **Tim Mutu**; **validasi** oleh **Tim Mutu**. Validasi memeriksa: periode sudah selesai, pembilang ≤ penyebut, penyebut > 0 atau sudah ditandai Tidak Berlaku/Belum Ada Data, dan untuk sumber otomatis angkanya masih sama dengan data aplikasi saat ini (bila berubah, wajib ambil ulang atau beri alasan). Pengukuran tervalidasi dibekukan (angka + target saat itu); koreksi lewat **buka validasi** beralasan.
4. **Analisis tren & tindak lanjut indikator.** Tim Mutu menulis catatan analisis tren per indikator per periode. Indikator **tidak tercapai** yang sudah tervalidasi menampilkan tombol **Buat tindak lanjut**; tidak otomatis dibuat agar mahasiswa yang memutuskan.
5. **Jenis insiden & grading** (pola Permenkes 11/2017, skala latihan): jenis **KNC** (kejadian nyaris cedera), **KTC** (tidak cedera), **KTD** (tidak diharapkan), **Sentinel**, **KPC** (potensial cedera). Grading = matriks **dampak 1–5 × probabilitas 1–5** → **Biru / Hijau / Kuning / Merah**. Biru & Hijau → **investigasi sederhana** (ringkasan sebab + tindakan); Kuning & Merah → **RCA wajib**. Tim Mutu boleh memilih RCA untuk insiden Biru/Hijau ("insiden terpilih"). Tenggat telaah awal **2 × 24 jam** sejak laporan masuk (dasar MUT-01).
6. **Akses detail insiden.** Detail (kronologi, kode kasus, No. RM, RCA) hanya untuk **pelapor laporan itu, Tim Mutu, Pimpinan, dosen**. Peran lain di register hanya melihat nomor, tanggal, unit, jenis, grading, dan status. Setiap pembukaan detail dicatat jejak (seperti log akses RME).
7. **Tindak lanjut**: satu tabel untuk semua sumber (indikator, insiden/RCA, temuan audit, risiko, FMEA, atau manual). Dibuat **Tim Mutu** (atau Auditor untuk temuan audit), PJ = pegawai fiktif dari Data Pegawai + unit, tenggat wajib. **Kepala Unit** mencatat bukti pelaksanaan (teks + nomor dokumen pendukung, tanpa unggah berkas). Penilaian efektivitas oleh **Tim Mutu**; untuk tindakan bersumber temuan audit oleh **Auditor**. Tidak efektif → kembali *dikerjakan* dengan tenggat baru (riwayat tersimpan). Lewat tenggat = tenggat < hari ini dan belum ditutup.
8. **Audit**: daftar periksa disusun per audit (butir kriteria), sampel berupa daftar item (bisa dipilih dari kunjungan/RME di ruang ini atau ditulis bebas). Penilaian per sampel × butir: Sesuai / Tidak sesuai / Tidak berlaku + bukti. Kepatuhan = Sesuai ÷ (Sesuai + Tidak sesuai). Butir dengan ketidaksesuaian bisa dijadikan **temuan** (kategori mayor/minor/observasi) + rekomendasi. Audit ditutup setelah semua temuan punya tindakan yang terverifikasi.
9. **Matriks risiko** 5 × 5 (kemungkinan × dampak): skor 1–4 **Rendah**, 5–9 **Sedang**, 10–14 **Tinggi**, 15–25 **Sangat tinggi**. Residual dinilai setelah semua tindakan mitigasi risiko itu ditutup efektif (sebelumnya boleh diisi sebagai *perkiraan*).
10. **FMEA**: skala latihan 1–10 untuk S (keparahan), O (kemungkinan), D (deteksi, 10 = paling sulit terdeteksi); RPN = S × O × D. **Prioritas**: urut RPN; mode dengan RPN ≥ **100** atau S ≥ **9** wajib punya tindakan. Setelah tindakan, skor ulang → RPN baru.
11. **Kode kasus latihan** dipakai di insiden; No. RM fiktif boleh ditautkan, tetapi nama pasien tidak ditampilkan di register maupun cetakan register.
12. **Tanpa unggah berkas** di U-04 (bukti = teks + nomor dokumen); menjaga cadangan & reset tetap sederhana.

## Peran dan hak akses

| Tindakan | Pelapor | Peran RS lain | Tim Mutu | Auditor | Kepala Unit | Pimpinan | Dosen |
|---|---|---|---|---|---|---|---|
| Lihat Dashboard Mutu | – | – | ✓ | ✓ | ✓ | ✓ | baca |
| Lihat kamus & pengukuran indikator | – | – | ✓ | ✓ | ✓ | ✓ | baca |
| Ubah master (target, aktif, PJ), impor/ekspor master | – | – | ✓ | – | – | – | – |
| Isi pengukuran (otomatis / manual) | – | – | ✓ | – | ✓ | – | – |
| Validasi / buka validasi, catatan analisis tren | – | – | ✓ | – | – | – | – |
| Laporkan insiden | ✓ | ✓ | ✓ | ✓ | ✓ | – | – |
| Lihat register insiden (tanpa detail) | ✓ | – | ✓ | ✓ | ✓ | ✓ | baca |
| Lihat detail insiden | laporannya | laporannya | ✓ | – | – | ✓ | baca |
| Telaah, grading, RCA / investigasi sederhana | – | – | ✓ | – | – | – | – |
| Susun & laksanakan audit, buat temuan | – | – | – | ✓ | – | – | – |
| Register risiko: susun & nilai | – | – | ✓ | – | ✓ | baca | baca |
| FMEA: susun & skor | – | – | ✓ | – | – | baca | baca |
| Buat tindak lanjut | – | – | ✓ | ✓ (temuan audit) | – | – | – |
| Catat bukti pelaksanaan | – | – | ✓ | – | ✓ | – | – |
| Nilai efektivitas & tutup | – | – | ✓ | ✓ (temuan audit) | – | – | – |

Izin baru (nama sementara): `view_quality`, `manage_quality_indicators`, `record_quality_measurements`, `report_incidents`, `review_incidents`, `view_incident_details` (selain pelapor sendiri), `manage_audits`, `manage_risks`, `manage_fmea`, `manage_quality_actions`, `record_action_evidence`, `verify_quality_actions`, `view_quality_dashboard`. `report_incidents` dimiliki semua peran ruang RS (Keputusan 3).

## Aturan perhitungan

### A. Capaian indikator

- **Capaian** = A ÷ B × faktor (faktor 100 untuk %, 25 untuk indeks), dibulatkan 2 desimal untuk tampilan; perbandingan target memakai nilai tak dibulatkan.
- **Status**: B > 0 → *Tercapai* bila (operator ≥ dan capaian ≥ target) atau (operator ≤ dan capaian ≤ target), selain itu *Tidak tercapai*. B = 0 dan data lengkap → *Tidak Berlaku*. Belum ada pengukuran / data belum lengkap → *Belum Ada Data*.
- **Rekap RS** (indikator yang diukur di lebih dari satu unit sumber) = ΣA ÷ ΣB × faktor dari pengukuran **tervalidasi**; unit sumber yang Tidak Berlaku tidak menambah ΣB.
- **Tren** = capaian 6 periode terakhir; dasbor menandai *turun 3 periode berturut-turut* dan *di bawah target 2 periode berturut-turut*.

### B. Indikator otomatis (Keputusan 2)

Periode = bulan kalender. Unit sumber mengikuti unit layanan di data. Setiap pengukuran otomatis menyimpan **daftar pengenal sumber** (nomor kunjungan / No. RM / nomor dokumen) untuk panel *Telusuri*.

| Kode | Pembilang (A) dari data | Penyebut (B) dari data | Modul |
|---|---|---|---|
| REG-01 | Kunjungan yang pasiennya punya NIK, tanggal lahir, alamat, telepon, dan penjamin terisi | Kunjungan terdaftar di bulan itu (tidak batal) | U-01 |
| REG-02 | Pasien baru tanpa calon duplikat (nama + tanggal lahir, atau NIK, sama dengan pasien lain) | Pasien baru terdaftar di bulan itu | U-01 |
| INM-05 | Kunjungan rawat jalan dengan waktu tunggu (daftar → mulai dilayani) ≤ 60 menit | Kunjungan rawat jalan yang sudah mulai dilayani | U-01 |
| RM-01 | Rawat inap pulang yang cek kelengkapannya mencentang *Ringkasan pulang* | Rawat inap pulang di bulan itu yang sudah dicek kelengkapan | U-02 |
| RM-02 | Kode diagnosis utama berstatus terverifikasi | Kode diagnosis utama yang sudah diverifikasi (terverifikasi + ditolak) | U-02 |
| LOG-01 | Permintaan barang diterima unit dengan jumlah dikirim = jumlah disetujui | Permintaan yang disetujui di bulan itu (tidak batal) | U-05C |
| LOG-02 | Baris opname dengan jumlah fisik = jumlah sistem | Baris opname disetujui di bulan itu | U-05C |
| PBJ-01 | Baris penerimaan dengan jumlah lolos = jumlah dipesan dan tanpa tolakan | Baris penerimaan di bulan itu | U-05C |
| SDM-01 | Orientasi selesai *layak mandiri* paling lambat tanggal rencana selesai | Orientasi yang rencana selesainya jatuh di bulan itu | U-05A |
| SDM-02 | Tenaga kesehatan aktif dengan SPK berlaku dan dokumen wajib lengkap terverifikasi | Tenaga kesehatan aktif pada akhir bulan | U-05A |
| CLM-01 | Baris klaim hasil *layak* pada pengajuan pertama | Baris klaim yang diajukan di bulan itu | U-05B |
| MUT-01 | Laporan insiden yang ditelaah ≤ 2 × 24 jam | Laporan insiden masuk di bulan itu | U-04 |
| MUT-02 | Tindakan bersumber temuan audit yang ditutup efektif ≤ tenggat | Tindakan bersumber temuan audit yang tenggatnya jatuh di bulan itu | U-04 |

Indikator lain (mis. INM-01 kebersihan tangan, INM-03 identifikasi pasien, INM-13 kepuasan) diisi **manual**; paket menyediakan riwayat pengukuran manual 6 bulan untuk dasbor.

### C. Insiden, risiko, FMEA

- **Grading insiden** = sel matriks dampak × probabilitas (tabel warna disimpan di kode, ditampilkan di layar & cetakan).
- **Tingkat risiko** = kemungkinan × dampak (Tafsiran 9). Matriks menampilkan jumlah risiko per sel, awal & residual berdampingan.
- **RPN** = S × O × D, 1–1.000; penurunan RPN = RPN awal − RPN setelah perbaikan.

## Rancangan tabel (sementara, dirinci di 27-2/27-4)

Semua tabel `sim_*` memakai `sim_workspace_id` + `BelongsToWorkspace`, dan pelaku + peran simulasi pada setiap langkah.

| Tabel | Kolom utama |
|---|---|
| `sim_quality_units` | name (unit pengelola dari master, 41), sim_service_unit_id nullable, pic_employee_id nullable |
| `sim_quality_indicators` | code (unik per ruang), sim_quality_unit_id, name, category (`inm`/`internal`), target_operator (`gte`/`lte`), target_value (desimal), unit_label (`%`/`indeks (0–100)`), factor, period_type (`monthly`/`semester`), numerator_definition, denominator_definition, formula_text, data_source, definition, target_reference, auto_source (nullable: kunci tabel B), pic_employee_id, is_active, imported_at |
| `sim_quality_imports` | berkas asal, jumlah ditambah/diubah/ditolak, ringkasan kesalahan per baris, pelaku |
| `sim_quality_measurements` | indicator, source_unit (`sim_quality_unit_id`), period_start, period_end, numerator, denominator, data_complete, source (`auto`/`manual`), source_refs (JSON pengenal), target_operator/value/factor dibekukan, result, status capaian, entry_status (`draft`/`validated`), entered_by/role/at, validated_by/role/at, unvalidate_reason; unik (indikator, unit sumber, periode) |
| `sim_quality_trend_notes` | indicator, period, note, author |
| `sim_incidents` | incident_number `INS-`, case_code, sim_patient_id nullable, occurred_at, reported_at, location (`sim_service_unit_id` / `sim_quality_unit_id`), incident_type (KNC/KTC/KTD/Sentinel/KPC), chronology, immediate_action, reporter + peran, status (`reported`/`reviewed`/`investigating`/`closed`), impact, probability, grade, review_note, reviewed_by/at, investigation (`simple`/`rca`) |
| `sim_rca_sheets` + `sim_rca_timeline` + `sim_rca_causes` | rca_number `RCA-`, incident, kronologi baris (waktu, kejadian), faktor penyebab (kategori, uraian, bukti), analisis mengapa bertingkat, root_cause, recommendation, status, finalized_at |
| `sim_audits` + `sim_audit_criteria` + `sim_audit_samples` + `sim_audit_results` + `sim_audit_findings` | audit `AUD-` (judul, lingkup unit, jadwal, auditor, status `planned`/`in_progress`/`reported`/`closed`), butir kriteria, sampel (teks / tautan kunjungan), hasil per sampel × butir + bukti, temuan `TMU-` (kategori, uraian, rekomendasi, butir asal) |
| `sim_risks` | risk_number `RSK-`, process, risk, cause, impact_text, existing_controls, likelihood, impact, score, level, residual_likelihood/impact/score/level, residual_status (`estimated`/`assessed`), owner_employee_id, unit |
| `sim_fmea_sheets` + `sim_fmea_modes` | fmea_number `FMEA-`, process, team, status; baris: process_step, failure_mode, effect, cause, controls, severity, occurrence, detection, rpn, after_severity/occurrence/detection, after_rpn |
| `sim_quality_actions` + `sim_quality_action_events` | action_number `TLP-`, source_type + source_id (indicator measurement / incident / rca / finding / risk / fmea mode / manual), kind (`corrective`/`preventive`), description, pic_employee_id, unit, due_on, status (`planned`/`in_progress`/`awaiting_verification`/`closed_effective`), evidence, evidence_doc_number, verified_by/at, effectiveness_note; event = riwayat (bukti, tidak efektif, tenggat baru) |

Total ± 18 tabel. Nama `sim_follow_up_actions` sudah dipakai RTL U-06, jadi tindak lanjut mutu memakai `sim_quality_actions`.

## Paket data & kasus latihan (buatan sendiri)

Kelas data baru `RsuQualityData`, dipakai paket **RSU Sehat Bersama** dan **Data Sebulan**. Semua tanggal relatif tanggal muat.

- **Master**: 75 indikator + 41 unit pengelola dari berkas Bu Arum (disalin ke kode, bukan dibaca dari berkas lokal), ± 30 aktif (Tafsiran 2), PJ pegawai fiktif dari `RsuHrData`.
- **Riwayat pengukuran 6 bulan** untuk indikator aktif manual (sebagian di bawah target agar tren terlihat; INM-01 kebersihan tangan turun 3 bulan berturut-turut). Bulan lalu sebagian belum divalidasi (latihan validasi).
- **Kasus `KASUS-U04-01` "berkas tertukar"** (kartu kasus di menu Insiden, tanpa jawaban): di Poli Umum, berkas rekam medis dua pasien bernama mirip tertukar saat diantar ke poli; petugas mendapati tanggal lahir di berkas tidak sama dengan kartu pasien saat cek identitas sebelum pemeriksaan; berkas ditukar kembali, tidak ada pelayanan yang diberikan dengan berkas yang salah. Kunci (buatan sendiri): jenis **KNC**, grading Biru/Hijau menurut matriks (dampak 1, probabilitas sesuai riwayat) tetapi **dipilih RCA** (bukti praktik minta RCA); akar masalah: label berkas hanya memuat nama + No. RM tanpa identitas kedua & tanpa tanda nama mirip; tindakan: label dua identitas + penanda nama mirip, PJ Kepala Unit Rekam Medis, tenggat.
- **FMEA "Alur pelabelan berkas rekam medis"**: 5 langkah proses dari paket (cetak label → tempel → ambil berkas di rak → antar ke poli → cocokkan di poli), mode kegagalan dikerjakan mahasiswa; kunci: setidaknya mode "label tanpa identitas kedua" & "salah ambil berkas nama mirip" dengan RPN tertinggi diberi tindakan **sebelum** perubahan alur diterapkan (tanggal tindakan FMEA ≤ tanggal mulai berlaku perubahan).
- **Riwayat**: 3 insiden lama (satu masih *dilaporkan* lebih dari 2 × 24 jam → MUT-01 turun), satu audit kelengkapan RME bulan lalu dengan 2 temuan (satu tindakan **lewat tenggat** untuk dasbor), 5 risiko di register (satu Sangat tinggi), tindakan riwayat dengan status beragam.
- **Jebakan (buatan sendiri)**:
  - `upper_bound_target`: satu-satunya indikator bertarget `≤` di master adalah **INM-06** penundaan operasi elektif (≤ 5%), padahal RSU Sehat Bersama tidak punya kamar operasi. Paket menambah unit layanan **Kamar Operasi** kecil (hanya data induk, tanpa transaksi) agar INM-06 aktif dengan riwayat manual; bulan lalu 6% → **Tidak tercapai** (sering terbaca tercapai karena angkanya kecil).
  - `zero_denominator`: satu indikator manual bulan lalu dengan penyebut 0 dan data lengkap → harus **Tidak Berlaku**, bukan 0% / tidak tercapai.
  - ~~`auto_source_mismatch`~~: **dibatalkan di 27-2** (lihat catatan pembangunan). Pemeriksaan "angka berbeda dengan data aplikasi" tetap ada sebagai aturan validasi, bukan jebakan.
- **Kunci jawaban** `QualityAnswerChecks` (± 8 baris: laporan KASUS-U04-01 jenis KNC, RCA final dengan akar masalah & tindakan ber-PJ + tenggat, FMEA alur pelabelan dengan RPN & prioritas, tindakan FMEA sebelum perubahan, validasi pengukuran bulan lalu, INM-06 Tidak tercapai, penyebut nol Tidak Berlaku, tindak lanjut lewat tenggat ditangani) + kartu **Hasil kerja U-04**.

## Cetakan & ekspor

Kamus indikator & lembar indikator · grafik capaian + catatan evaluasi (per periode) · ekspor master (.csv/.xlsx format Bu Arum) & pengukuran (.xlsx/.csv) · register insiden (tanpa nama pasien) · lembar RCA + rekomendasi · laporan audit + daftar temuan · matriks risiko awal & residual + register risiko · lembar FMEA + prioritas mitigasi · daftar tindakan + hasil verifikasi. Semua bertanda `DATA SIMULASI – BUKAN DATA PASIEN NYATA`.

## Menyentuh modul lain

- `ScenarioOptions::UNIT_CODES` + wizard: **U-04 bisa dipilih**; `UnitCatalog` U-04 menjadi *Siap dipakai*; halaman publik & laporan semester mengikutinya.
- `AnswerKeyCatalog`: kode baru U-04 + peran pelaku; `WorkSummary::OUTPUTS`: kartu U-04.
- `SimRole`: 3 peran baru + izin; `SimNavigation`: grup menu "Mutu (U-04)" hanya ruang RS.
- U-03 Dasbor ruang RS: kartu kecil indikator mutu (tautan ke Dashboard Mutu).
- `AGENT.md` §0, §1 (status U-04), §4.2 (peran U-04), §5.5 (tabel U-04), §10, §13: diperbarui per sub-langkah.

## Catatan pembangunan 27-2 (backend indikator, 30 Des 2026)

- **Tabel** (5): `sim_quality_units` (unit pengelola master, boleh ditautkan ke unit layanan + PJ pegawai), `sim_quality_indicators` (14 kolom master + faktor 100/25, sumber otomatis, PJ, aktif), `sim_quality_imports` (riwayat impor master), `sim_quality_measurements` (satu baris per indikator × unit sumber × periode = pencegahan duplikasi Cara Pakai; target, operator & faktor **dibekukan** di baris; `source_refs` = nomor dokumen asal untuk panel Telusuri), `sim_quality_trend_notes` (catatan analisis tren per indikator × periode).
- **Peran & izin**: `quality_team` (Tim Mutu) & `auditor` (Auditor) ditambahkan sekarang; `incident_reporter` (Pelapor) menyusul di 27-4 bersama menu Insiden. Izin `view_quality`, `view_quality_dashboard` (Tim Mutu, Auditor, Kepala Unit, Pimpinan, dosen), `record_quality_measurements` (Tim Mutu, Kepala Unit), `manage_quality_indicators` (Tim Mutu: kamus, impor, validasi).
- **Indikator aktif = 34** dari 75 (unitnya ada di RSU Sehat Bersama, termasuk Kamar Operasi untuk INM-06). Unit **Kamar Operasi** (`OK`, jenis baru `operating_room`) hanya data induk; tidak muncul di pendaftaran/antrean (yang menyaring rawat jalan/IGD).
- **Indikator otomatis = 11** (REG-01, REG-02, INM-05, RM-01, RM-02, LOG-01, LOG-02, PBJ-01, SDM-01, SDM-02, CLM-01). MUT-01 & MUT-02 (telaah insiden & tindak lanjut audit) baru bisa otomatis setelah menu Insiden/Audit ada (27-4); sampai itu keduanya manual dengan riwayat paket. Indikator otomatis **tidak bisa diisi manual**: pengukurannya hanya lewat *Ambil dari data aplikasi*; saat divalidasi angkanya dihitung ulang dan ditolak bila berubah ("Ambil ulang").
- **REG-02 pasien baru** = pasien yang kunjungan pertamanya (tidak batal) jatuh di periode itu, karena pasien paket dibuat saat data dimuat (tanggal buat tidak bermakna). Duplikat = nama + tanggal lahir sama atau NIK sama dengan pasien lain. Akibatnya jebakan `auto_source_mismatch` hanya berlaku di bulan berjalan yang memang belum bisa divalidasi, sehingga **dibatalkan sebagai jebakan**.
- **Aturan validasi** (Tafsiran 4): hanya periode yang sudah selesai; status *Belum Ada Data* tidak bisa divalidasi; validasi membekukan target master yang berlaku saat itu (perubahan target di kamus tidak mengubah riwayat); buka validasi wajib beralasan; hanya draf yang bisa dihapus; riwayat paket (`is_history`) tidak bisa dihapus.
- **Impor master** semua-atau-tidak, membaca berkas asli Bu Arum (.csv koma/titik + BOM dan .xlsx) apa adanya (diuji: 75 baris, 0 berubah); kode baru otomatis aktif, unit baru otomatis dibuat; periode & rumus tidak bisa diubah bila indikator sudah punya pengukuran; status aktif, PJ, dan sumber otomatis tidak disentuh impor.
- **Dashboard Mutu (layanan)**: periode yang dinilai = periode terakhir yang **sudah selesai** (bulan lalu / semester lalu); rekap RS = ΣA ÷ ΣB pengukuran **tervalidasi** semua unit sumber; tren 6 periode; tanda *turun 3 periode berturut-turut* dan *di bawah target 2 periode berturut-turut*.
- **Paket**: riwayat tervalidasi 5 bulan (periode ke-6 s.d. ke-2 yang lalu) untuk indikator aktif + INM-13 dua semester (semester lalu 3.128 ÷ 1.000 × 25 = **78,2**, tercapai); draf bulan lalu dari Kepala Unit untuk 20 indikator manual (menunggu validasi Tim Mutu); indikator otomatis tanpa draf. **INM-01** lintas unit IGD/Rawat Inap/Rawat Jalan: rekap RS turun setiap bulan; bulan lalu IGD dikosongkan dan diisi dari *lembar pengumpulan data* (38 peluang, 31 benar = 81,58%); bila ketiganya divalidasi, rekap bulan lalu **106/126 = 84,13% → Tidak tercapai** dan tanda tren turun menyala. Jebakan `upper_bound_target` (INM-06 3/50 = 6% vs ≤ 5%) dan `zero_denominator` (INM-08 penyebut 0 belum ditandai lengkap → Belum Ada Data; setelah ditandai lengkap → Tidak Berlaku; lembar pengumpulan data menyebut register sudah ditutup). Data jebakan & kunci jawaban ditulis di 27-5.

## Catatan pembangunan 27-3 (tampilan indikator, 30 Des 2026)

Keputusan user 30 Des 2026: sisa Langkah 27–28 dikerjakan sampai tamat dengan **keputusan rekomendasi otomatis** (tanpa bertanya).

- **Grup menu "Mutu (U-04)"** hanya di ruang RS, urut tabel lima menu Bu Arum: *Dashboard Mutu*, *Indikator Mutu* (tiga menu lain + Risiko & FMEA menyusul di 27-5). Ruang Puskesmas → 404 (`QualityAccess`).
- **Indikator Mutu** (`mutu/indikator`): tab *Pengukuran* (bulan & semester terpisah, bawaan = periode terakhir yang selesai; kartu per indikator dengan pengukuran per unit sumber, rekap RS, isi/ubah/hapus draf, *Ambil dari data aplikasi*, *Validasi*, *Buka* beralasan; kartu *Lembar pengumpulan data dari unit* dari paket), tab *Kamus indikator* (75 indikator, saringan aktif/unit/kategori/cari, ubah & tambah, aktif/nonaktif), tab *Impor & ekspor master* (unduh .xlsx/.csv format Bu Arum yang bisa diimpor ulang, impor dengan daftar kesalahan per baris, riwayat impor).
- **Tafsiran tampilan**: indikator lintas unit diukur di **unit sumber** dari riwayat (INM-01 di IGD/Rawat Inap/Rawat Jalan), jadi modal isian otomatis memilih unit sumber yang belum terisi dan daftar "belum ada pengukuran" menyebut unit sumbernya, bukan unit pengelola.
- **Detail indikator** (`mutu/indikator/{id}`): profil 14 kolom + PJ + uraian sumber otomatis, grafik tren 6 periode dengan garis target (`x-chart.quality-trend`), pengukuran per periode (6 selesai + berjalan), panel **Telusuri** (daftar pengenal B, A, dan B − A yang tidak memenuhi kriteria), catatan **analisis tren** per periode oleh Tim Mutu.
- **Dashboard Mutu** (`mutu/dasbor`): angka utama (aktif, tercapai, tidak tercapai, belum ada data + tidak berlaku, menunggu validasi), sebaran status, *Perlu perhatian*, ringkasan per unit pengelola, tabel capaian + tren mini. Bila periode dinilai belum divalidasi, tabel menampilkan **capaian tervalidasi terakhir**; tanda turun/di bawah target dihitung dari **angka tervalidasi terakhir** (periode tanpa angka dilewati), sehingga INM-01 sudah ditandai turun sejak awal sesi.
- **Cetak & ekspor**: kamus indikator, lembar indikator (profil + grafik + ΣA/ΣB + analisis tren + pengukuran per unit), rekap Dashboard Mutu, master (.xlsx dengan baris label simulasi / .csv koma + BOM), pengukuran per periode (.xlsx/.csv).
- **Perbaikan paket**: draf bulan lalu ditandai *data lengkap* kecuali INM-08 (jebakan penyebut nol); PJ Kamar Operasi PGW-001.

## Catatan pembangunan 27-4 (backend keselamatan pasien & perbaikan, 30 Des 2026)

- **Tabel** (12): `sim_incidents` (`INS-`, jenis pelapor + jenis setelah telaah, tenggat telaah `review_due_at` = dilaporkan + 48 jam, grading, cara investigasi, hasil investigasi sederhana), `sim_rca_sheets` (`RCA-`, satu per insiden; kronologi, faktor penyebab + bukti, dan "mengapa" disimpan sebagai JSON di lembar, bukan tiga tabel terpisah, karena selalu dibaca/ditulis utuh), `sim_audits` (`AUD-`) + `sim_audit_criteria` + `sim_audit_samples` + `sim_audit_results` (unik butir × sampel) + `sim_audit_findings` (`TMU-`), `sim_risks` (`RSK-`, awal + residual + status residual), `sim_fmea_sheets` (`FMEA-`, langkah proses JSON, **tanggal perubahan mulai berlaku**) + `sim_fmea_modes`, `sim_quality_actions` (`TLP-`, sumber `source_type` + `source_id` + `source_label` beku, `original_due_on`, `completed_at` = bukti pertama) + `sim_quality_action_events` (riwayat dibuat/bukti/tidak efektif/efektif).
- **Peran & izin**: peran **Pelapor** `incident_reporter` (lapor + register). Izin `report_incidents` otomatis dimiliki **semua peran ruang RS kecuali Pimpinan** (peran Puskesmas tidak); `view_incident_register` (Pelapor, Tim Mutu, Auditor, Kepala Unit, Pimpinan, dosen), `view_incident_details` (Tim Mutu, Pimpinan, dosen; pelapor selalu melihat laporannya sendiri), `review_incidents`, `manage_fmea`, `manage_quality_actions`, `verify_quality_actions` (Tim Mutu), `manage_risks` (Tim Mutu, Kepala Unit), `record_action_evidence` (Tim Mutu, Kepala Unit), `manage_audits` (Auditor). Tindakan bersumber temuan audit dibuat Auditor/Tim Mutu dan **hanya diverifikasi Auditor**.
- **Grading insiden** memakai matriks dampak × probabilitas pola pedoman IKP (Biru = rendah, Hijau = moderat, Kuning = tinggi, Merah = ekstrem); Kuning/Merah wajib RCA, Biru/Hijau boleh dipilih RCA. Memilih RCA langsung membuka lembar RCA draf (baris kronologi pertama dari waktu kejadian). Pembukaan detail insiden dicatat jejak `incident_detail_viewed`.
- **Aturan final**: RCA final = kronologi ≥ 1, faktor penyebab berbukti ≥ 1, "mengapa" ≥ 2 tingkat, akar masalah, rekomendasi, dan ≥ 1 tindak lanjut dari RCA itu. Insiden selesai = RCA final, atau hasil investigasi sederhana + ≥ 1 tindak lanjut. Audit dilaporkan = semua sel daftar periksa terisi + kesimpulan; temuan mayor/minor wajib menunjuk butir yang punya hasil *Tidak sesuai*; audit ditutup = setiap temuan punya tindakan dan semuanya ditutup efektif. FMEA final = ≥ 1 mode, tanggal perubahan terisi (tidak sebelum hari ini), setiap mode prioritas (RPN ≥ 100 atau S ≥ 9) punya tindakan; skor ulang hanya setelah semua tindakan mode itu ditutup efektif. Residual risiko berstatus *dinilai ulang* bila disimpan saat semua tindakan risiko itu sudah ditutup efektif.
- **Tindak lanjut**: tenggat tidak boleh sebelum hari ini; bukti (teks + nomor dokumen) → menunggu verifikasi; tidak efektif → kembali dikerjakan dengan tenggat baru (> hari ini), bukti lama pindah ke riwayat. Tindakan dari indikator hanya untuk pengukuran **tervalidasi tidak tercapai**; dari insiden langsung hanya untuk investigasi sederhana (insiden RCA lewat lembar RCA).
- **MUT-01 & MUT-02 otomatis** (indikator otomatis jadi 13), mengikuti teks master: MUT-01 = laporan yang tenggat telaahnya jatuh di periode itu, ditelaah ≤ tenggat; MUT-02 = tindakan temuan audit yang tenggat awalnya jatuh di periode itu, **bukti pelaksanaan pertama** ≤ tenggat awal (master: "efektivitas dicatat pada evaluasi terpisah"). Riwayat 5 bulan tetap angka manual tervalidasi.
- **Paket** (`RsuQualitySafetyData`): INS-0001 (2 bulan lalu, Biru, selesai), INS-0002 (bulan lalu, Hijau, investigasi sederhana + TLP-0002 berjalan), INS-0003 (bulan lalu, KPC, **belum ditelaah > 2 × 24 jam**) → MUT-01 bulan lalu 1/2; AUD-0001 audit kelengkapan RME bulan lalu (4 butir × 5 sampel, kepatuhan 17/20 = 85%, dilaporkan) dengan TMU-0001 (TLP-0003 ditutup tepat waktu oleh Auditor) dan TMU-0002 (TLP-0004 **lewat tenggat**) → MUT-02 bulan lalu 1/2; 5 risiko (RSK-0002 berkas tertukar **Sangat tinggi 16**, RSK-0005 residual dinilai ulang); TLP-0006 menunggu verifikasi; kartu kasus **KASUS-U04-01** dan kasus FMEA **alur pelabelan** (5 langkah, perubahan berlaku 14 hari lagi). Nomor baru melanjutkan riwayat (INS-0004, TMU-0003, RSK-0006, TLP-0007; RCA & FMEA mulai 0001).

## Catatan pembangunan 27-5 (tampilan keselamatan & perbaikan, kunci jawaban, 30 Des 2026)

Dikerjakan dalam tiga bagian.

- **27-5a**: menu **Insiden Keselamatan Pasien** (`mutu/insiden`: lapor dari kartu KASUS-U04-01 atau kosong, register tanpa nama pasien dengan saringan status/jenis/grading + *telaah terlambat*, matriks grading; detail `mutu/insiden/{id}` dgn telaah + pratinjau grading, investigasi sederhana, lembar RCA (kronologi, faktor + bukti, "mengapa" bertingkat, akar masalah, rekomendasi, tindakan), selesai, cetak register & laporan) dan **Tindak Lanjut Perbaikan** (`mutu/tindak-lanjut`: daftar dari semua sumber dengan tautan ke asal, catat bukti (Kepala Unit/Tim Mutu), nilai efektivitas (Tim Mutu; temuan audit hanya Auditor), riwayat, tindakan manual beralasan, cetak). Pelapor dan peran RS lain hanya melihat menu Insiden.
- **27-5b**: **Audit Mutu Internal** (`mutu/audit` + detail: rencana, daftar periksa butir × sampel dengan klik sel, kepatuhan = Sesuai ÷ (Sesuai + Tidak sesuai), tidak berlaku tidak dihitung, temuan + tindakan korektif, laporan, tutup, cetak), **Register Risiko** (`mutu/risiko`: peta panas 5 × 5 awal & residual, mitigasi jadi tindak lanjut, cetak) dan **FMEA** (`mutu/fmea` + detail: susun dari kasus latihan, mode per langkah S × O × D, prioritas, tindakan, final, skor ulang setelah tindakan efektif, cetak). Parameter rute FMEA bernama `{fmea}` (nama `{sheet}` bentrok dengan properti Livewire).
- **27-5c**:
  - **Dashboard Mutu** mendapat bagian *Keselamatan pasien & perbaikan* (`QualitySafetySummary`): insiden bulan ini, menunggu telaah, telaah lewat 2 × 24 jam; tindak lanjut belum ditutup / perlu dinilai / lewat tenggat (+ daftar 5 teratas); temuan audit terbuka & tanpa tindakan; risiko tinggi & belum dinilai residual; FMEA final/draf. Hanya jumlah, tanpa detail insiden.
  - **Detail indikator**: tombol *Buat tindak lanjut* pada pengukuran **tervalidasi tidak tercapai**, plus tautan nomor `TLP-` yang sudah ada.
  - **Dasbor operasional U-03** ruang RS: kartu kecil *Indikator mutu (U-04)* (tercapai/tidak/belum ada data dari angka tervalidasi), tautan ke Dashboard Mutu bila perannya boleh.
  - **Jebakan paket**: `upper_bound_target` (INM-06 Kamar Operasi 3/50 = 6% melebihi target ≤ 5%) dan `zero_denominator` (INM-08 0/0 harus ditandai lengkap → Tidak Berlaku), dicatat di `traps` paket RSU.
  - **Kunci jawaban** `QualityAnswerChecks` (8 baris, kode di `AnswerKeyCatalog` + peran pelaku): `u04.incident_report` (KASUS-U04-01 dilaporkan, jenis KNC setelah telaah, telaah ≤ 2 × 24 jam), `u04.rca` (RCA final + tindakan; investigasi sederhana = tidak sesuai), `u04.fmea` (FMEA pelabelan final sebelum tanggal perubahan), `u04.fmea_actions` (setiap mode prioritas bertindakan dengan tenggat ≤ tanggal perubahan), `u04.measurement_validation` (draf bulan lalu habis divalidasi), dua jebakan (INM-06 tervalidasi Tidak tercapai + tindak lanjut; INM-08 tervalidasi Tidak Berlaku), `u04.overdue_action` (TLP-0004 ditutup efektif). `expected_results['U-04']` dari `RsuQualityData::expectedResults()`.
  - **Hasil kerja**: 6 kartu U-04 (pengukuran divalidasi, insiden dilaporkan, RCA final, audit dilaporkan, FMEA final, tindak lanjut ditutup efektif).
  - **U-04 dibuka**: `ScenarioOptions::UNIT_CODES` memuat U-04 (wizard skenario, laporan semester), `UnitCatalog` U-04 *Siap dipakai*, catatan "ditunda" di halaman publik dihapus.

## Yang sengaja tidak dibuat

- Profil resmi INM lengkap (kriteria inklusi/eksklusi, sampling, formulir pengumpulan resmi): hanya kolom master + tautan acuan.
- Pelaporan insiden ke sistem nasional (tiruan pun tidak; teks Bu Arum tidak memintanya).
- Unggah berkas bukti (Tafsiran 12).
- Survei kepuasan pasien sungguhan: INM-13 diisi manual dari komponen A/B.
- Indikator mutu Puskesmas (master hanya RS).
