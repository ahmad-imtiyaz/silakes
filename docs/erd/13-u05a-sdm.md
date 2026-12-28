# 13 — U-05A Manajemen SDM (Tahap 2)

> Langkah 17. Acuan: dokumen Bu Arum (bagian **U-05A Manajemen SDM**: paragraf pembuka, tabel 7 fitur, peran, bukti praktik, pengembangan; tabel aliran **U-05A ke U-05B**; uji penerimaan **U-05**; sumber rujukan *Permenkes 13 Tahun 2025, bagian Analisis Beban Kerja Kesehatan*), `AGENT.md` §4.2 & §5.5 (U-05A), rancangan Tahap 1 `03-simulasi-data-induk.md` (tabel `sim_employees`), rancangan keuangan `12-u05b-keuangan-lanjutan.md` (lembar biaya, pusat biaya).
> Status: **disetujui user 28 Des 2026** (empat keputusan ✅). Keputusan: rumus ABK = **pola ABK Kes** (SBK, FTP, STP); pegawai fiktif **dipilih saat mengajukan**; cuti & lembur disetujui **Kepala Unit** saja; uraian jabatan disetujui **Pimpinan**.
> Pembangunan: **U-05A selesai** — 17-2 backend inti, 17-3 tampilan inti, 17-4 backend lanjutan, 17-5 tampilan lanjutan (lihat *Catatan pembangunan 17-2* sampai *17-5*). Berikutnya U-06 Puskesmas (Langkah 18).

## Gambaran singkat

Tahap 1 sudah punya **daftar pegawai fiktif** (dokter, perawat, kasir, dan lain-lain) yang dipakai untuk jadwal dokter di pendaftaran. Langkah ini menjadikannya modul **Manajemen SDM** sendiri: rumah sakit fiktif menyusun **uraian jabatan**, menghitung **berapa tenaga yang sebenarnya dibutuhkan** (analisis beban kerja), mengatur **jadwal dinas**, mencocokkan **kehadiran**, memproses **cuti dan lembur**, mencatat **dokumen izin** pegawai (STR, SIP, dan lainnya), lalu merangkum semuanya di **dasbor ketenagaan**.

Inti pelajarannya (kalimat pembuka Bu Arum): mahasiswa berlatih **menyusun uraian jabatan, menghitung kebutuhan tenaga, mengatur jadwal, serta memantau data kepegawaian** yang diperlukan untuk keputusan operasional.

**Analogi:** analisis beban kerja itu seperti menghitung **berapa kasir yang dibutuhkan minimarket**. Kamu hitung berapa transaksi setahun dan berapa menit per transaksi (beban kerja), lalu bandingkan dengan berapa menit satu kasir benar-benar bisa bekerja setahun (setelah dikurangi cuti, libur, dan tugas lain seperti rapat). Hasilnya dibandingkan dengan kasir yang ada sekarang: kurang atau lebih.

## Pencocokan dengan teks dokumen Bu Arum

| Teks Bu Arum | Di SILAKES | Catatan |
|---|---|---|
| "Mahasiswa berlatih menyusun uraian jabatan, menghitung kebutuhan tenaga, mengatur jadwal, serta memantau data kepegawaian yang diperlukan untuk keputusan operasional." | Uraian jabatan, analisis beban kerja, jadwal & shift, dasbor ketenagaan (semuanya baru) | — |
| **Data pegawai dan organisasi**: "Catat nomor pegawai, profesi, jabatan, penempatan, jenis hubungan kerja, mulai kerja, dan status aktif. Tautkan ke unit serta pusat biaya." · Keluaran: "Daftar pegawai per unit." | **Sudah ada (Tahap 1):** tabel pegawai dengan nomor pegawai, profesi, jabatan, unit (penempatan), jenis hubungan kerja, mulai kerja, status aktif; tampil baca saja di Data Induk. **Dilengkapi:** kolom **pusat biaya** (dari U-05B), formulir tambah/ubah oleh Bagian SDM, tab **Organisasi** (unit → pusat biaya → jumlah pegawai per profesi), cetak **daftar pegawai per unit** | Profesi dipilih dari daftar profesi di paket supaya analisis beban kerja dan jadwal bisa mencocokkan profesi dengan tepat |
| **Analisis jabatan**: "Catat tujuan jabatan, tugas, tanggung jawab, hasil kerja, kompetensi dan kualifikasi. Simpan tanggal berlaku serta persetujuan uraian jabatan." · Keluaran: "Uraian jabatan terverifikasi." | **Uraian jabatan** per jabatan (nama jabatan, unit): **tujuan jabatan**, daftar **tugas**, **tanggung jawab**, **hasil kerja**, **kompetensi**, **kualifikasi**, **tanggal berlaku** → diajukan → **disetujui Pimpinan** (✅ Keputusan 4). Uraian yang sudah disetujui tidak diubah; perubahan = versi baru dengan tanggal berlaku baru, versi lama tetap tersimpan. Cetak uraian jabatan | Kata "terverifikasi" ditafsirkan = sudah disetujui |
| **Analisis beban kerja**: "Masukkan kegiatan, volume, norma waktu, waktu kerja efektif, dan unsur penunjang sesuai metode latihan. Tampilkan asumsi, kebutuhan, tenaga tersedia, serta selisih." · Keluaran: "Lembar perhitungan dan usulan tenaga." | **Lembar ABK** per unit + profesi + tahun: **asumsi** waktu kerja (hari kerja, cuti, libur, pelatihan, ketidakhadiran, **jam kerja efektif** per hari), **kegiatan pokok** (volume setahun × **norma waktu**), **tugas penunjang** (unsur penunjang: frekuensi × waktu) → **kebutuhan** tenaga, **tenaga tersedia** (pegawai aktif profesi itu di unit itu), **selisih**, dan **usulan tenaga** (tambah/kurangi n orang). Finalisasi dan cetak | ✅ Keputusan 1: pola ABK Kes. Rujukan Bu Arum: Permenkes 13/2025 bagian ABK Kesehatan |
| **Jadwal dan shift**: "Atur jadwal per unit, kompetensi yang dibutuhkan dan pengganti. Tandai benturan atau shift yang belum terpenuhi." · Keluaran: "Jadwal dinas dan daftar kekosongan." | **Jadwal dinas** per unit per minggu (tanggal × shift Pagi/Siang/Malam); **kebutuhan shift** per unit (profesi, jumlah orang, **kompetensi wajib**); **pengganti** untuk penugasan yang dikosongkan (mis. karena cuti); **benturan** ditandai (B-1 sampai B-4, lihat *Aturan*); **daftar kekosongan** = shift yang jumlah petugas sahnya kurang dari kebutuhan. Cetak jadwal dinas dan daftar kekosongan | — |
| **Kehadiran, cuti, dan lembur**: "Cocokkan kehadiran dengan jadwal. Proses pengajuan dan persetujuan cuti atau lembur. Simpan koreksi serta teruskan rekap disetujui ke keuangan." · Keluaran: "Rekap hadir, cuti, dan lembur." | **Kehadiran**: data presensi (dari "mesin presensi" tiruan di paket + catatan manual) dicocokkan dengan jadwal → hadir, terlambat, pulang cepat, tidak hadir, cuti, hadir di luar jadwal. **Koreksi** presensi dengan alasan; nilai lama tetap tersimpan. **Cuti** dan **lembur**: diajukan → disetujui/ditolak **Kepala Unit** (✅ Keputusan 3). **Rekap lembur disetujui** per bulan → **diteruskan ke keuangan** (`RLB-`). **Rekap** hadir, cuti, dan lembur per pegawai per periode; cetak & ekspor | Aliran U-05A → U-05B, lihat baris di bawah |
| **Dokumen dan kompetensi**: "Catat verifikasi kontrak, ijazah, sertifikat, STR, SIP, dan izin lainnya sesuai profesi. Beri pengingat untuk dokumen yang memiliki tanggal akhir." · Keluaran: "Register dokumen dan pengingat." | **Register dokumen** per pegawai: jenis (kontrak, ijazah, sertifikat, STR, SIP, izin lain), nomor, tanggal terbit, **tanggal akhir** (boleh kosong), status **verifikasi** (belum/terverifikasi/ditolak). **Dokumen wajib sesuai profesi** dari paket (mis. perawat: ijazah, STR, SIP) → "belum ada" ditandai. **Pengingat**: kedaluwarsa dan segera berakhir (≤ 90 hari); dokumen tanpa tanggal akhir tidak diberi pengingat. Sertifikat kompetensi (mis. BTCLS) dipakai sebagai **kompetensi wajib** di jadwal | Berkas dokumen tidak diunggah (hanya dicatat), lihat *Yang tidak dibuat* |
| **Dasbor ketenagaan**: "Rekap sebaran pegawai, kebutuhan dan kekurangan tenaga, cuti, kehadiran, dan dokumen yang memerlukan tindak lanjut." · Keluaran: "Laporan SDM per periode." | **Dasbor** per bulan: sebaran pegawai (unit × profesi, jenis hubungan kerja), kebutuhan vs tersedia dari **lembar ABK final** terbaru (kekurangan ditandai), cuti (pengajuan & hari per status), kehadiran (% hadir dari jadwal, terlambat, tidak hadir), **dokumen tindak lanjut** (kedaluwarsa, segera berakhir, belum diverifikasi, wajib belum ada). **Laporan SDM per periode**: cetak + ekspor `.xlsx`/`.csv` dari sumber angka yang sama | Pola yang sama dengan Dasbor Persediaan & laporan keuangan |
| **Peran**: "Bagian SDM, kepala unit, pegawai, dan pimpinan." | Tiga peran baru (**Bagian SDM**, **Kepala Unit**, **Pegawai**) + **Pimpinan** yang sudah ada; lihat *Peran dan hak akses* | ✅ Keputusan 2 & 3 |
| **Bukti praktik**: "Susun uraian jabatan, masukkan data beban kerja, dan bandingkan kebutuhan tenaga dengan pegawai aktif. Setujui cuti pegawai fiktif dan lihat shift yang harus diisi kembali." | (1) Uraian jabatan **Perekam Medis Pelaksana** disusun dari nol lalu disetujui; (2) **kasus ABK** Unit Rekam Medis (angka di paket) → kebutuhan vs **3 perekam medis aktif**; (3) **cuti tahunan** perawat IGD fiktif yang menunggu persetujuan → setelah disetujui, **2 shift** miliknya otomatis masuk daftar "perlu pengganti" → isi pengganti | Dijadikan test & kunci jawaban dosen |
| **Pengembangan**: "Rekrutmen, orientasi, pelatihan, kredensial, kinerja, mutasi, dan akhir masa kerja." | **Tidak dibuat** (Tahap 3) | — |
| **U-05A ke U-05B**: "Rekap lembur atau biaya tenaga yang disetujui menjadi bahan perhitungan biaya dan pembebanan unit." · Pengenal: "ID pegawai, kode unit, periode." | Rekap lembur yang **diteruskan** memuat rincian per **pegawai**, **pusat biaya** (dari unit pegawai), dan **bulan**. Di **lembar biaya** U-05B, tombol **"Tarik lembur disetujui (U-05A)"** mengisi satu baris biaya langsung = total lembur pusat biaya itu pada bulan lembar biaya, dengan rujukan nomor `RLB-` | Jenis sumber baris "Lembur disetujui (U-05A)" sudah disiapkan di Langkah 16; tinggal tombolnya |
| **Uji penerimaan U-05**: "Kebutuhan tenaga dapat dihitung ulang." | Test: lembar ABK kasus latihan menghasilkan angka yang diharapkan; mengubah volume atau asumsi lalu menghitung ulang memberi hasil baru yang benar; tenaga tersedia = jumlah pegawai aktif saat itu | — |
| **Data induk bersama** (komponen bersama): "… pegawai …" | Daftar pegawai tetap tampil (baca) di Data Induk; pengubahannya dipindah ke menu SDM | — |
| **Urutan pengembangan**: "Tambahkan latihan … analisis jabatan dan beban kerja …" | Uraian jabatan + ABK dibangun lebih dulu (17-2/17-3) | — |

## Peran dan hak akses

| Peran simulasi | Yang boleh dilakukan di U-05A |
|---|---|
| **Bagian SDM** `hr_officer` (baru) | Tambah/ubah pegawai dan pusat biayanya; catat & **verifikasi dokumen**; **susun uraian jabatan** dan mengajukannya; **susun & finalisasi lembar ABK**; ubah jadwal & tunjuk pengganti; **catat/koreksi kehadiran**; **teruskan rekap lembur ke keuangan**; dasbor & laporan |
| **Kepala Unit** `unit_head` (baru) | **Susun jadwal dinas** unit dan **tunjuk pengganti**; **setujui/tolak cuti dan lembur** (✅ Keputusan 3); melihat uraian jabatan, lembar ABK, kehadiran, dan dasbor. Unit dipilih di layar (pola yang sama dengan Unit Pemakai di U-05C) |
| **Pegawai** `employee` (baru) | **Ajukan cuti** dan **ajukan lembur** atas nama pegawai fiktif yang dipilih di formulir (✅ Keputusan 2); melihat jadwal dinas dan status pengajuannya |
| **Pimpinan** `executive` (sudah ada) | **Dasbor ketenagaan** & laporan SDM; melihat uraian jabatan dan lembar ABK; **menyetujui/menolak uraian jabatan** (✅ Keputusan 4) |
| **Bagian Keuangan** `finance_officer` (sudah ada) | Tidak membuka menu SDM; hanya **menarik rekap lembur yang sudah diteruskan** lewat lembar biaya U-05B |
| Dosen pengampu | Membaca semua halaman |

**Pemisahan tugas** (pola yang sama dengan U-05B/U-05C): yang mengajukan tidak menyetujui pengajuannya sendiri. Pegawai mengajukan cuti/lembur, Kepala Unit memutuskan. Bagian SDM menyusun uraian jabatan, Pimpinan menyetujuinya.

**✅ Keputusan 2 — pegawai yang dimainkan (user, 28 Des 2026): dipilih saat mengajukan.** Pegawai di aplikasi adalah orang fiktif dari paket (mis. "Sinta Maharani (fiktif)"). Mahasiswa berperan **Pegawai** memilih nama pegawai fiktif yang diwakilinya di formulir cuti/lembur. Dosen tidak perlu memasangkan pegawai per mahasiswa.

**✅ Keputusan 3 — persetujuan cuti & lembur (user, 28 Des 2026): Kepala Unit saja.** Satu tingkat. Bagian SDM melihat hasilnya dan memakainya di jadwal dan rekap.

**✅ Keputusan 4 — persetujuan uraian jabatan (user, 28 Des 2026): Pimpinan.** Teks hanya menyebut "persetujuan uraian jabatan". Karena uraian jabatan berlaku untuk seluruh rumah sakit, yang mengesahkan adalah Pimpinan.

## Aturan perhitungan

### Analisis beban kerja (✅ Keputusan 1: pola ABK Kes)

Teks meminta "kegiatan, volume, norma waktu, waktu kerja efektif, dan unsur penunjang **sesuai metode latihan**". Rujukannya Permenkes 13/2025 bagian ABK Kesehatan. Permenkes itu mencabut Permenkes 33/2015 (pedoman lama ABK Kes), tetapi teks lampiran rumusnya belum diperiksa langsung saat rancangan ini disusun. Karena itu semua angka (hari kerja, jam efektif, norma waktu) **disimpan sebagai data** di lembar dan paket, bukan ditanam di kode, supaya dosen bisa menyesuaikan.

Langkah awal perhitungan:

- **Hari kerja tersedia** = hari kerja setahun − (cuti tahunan + libur nasional + pendidikan/pelatihan + ketidakhadiran lain).
- **Waktu kerja tersedia (WKT)**, dalam menit setahun = hari kerja tersedia × jam kerja efektif per hari × 60.
- **Beban kegiatan pokok** (menit setahun) = volume setahun × norma waktu (menit per kegiatan).
- **Waktu tugas penunjang** (menit setahun) = frekuensi setahun × waktu per kegiatan.

Rumus akhir (**✅ Keputusan 1, user 28 Des 2026: pola ABK Kes**):

- **SBK** (standar beban kerja) tiap kegiatan pokok = WKT ÷ norma waktu.
- Kebutuhan tiap kegiatan = volume ÷ SBK.
- **FTP** (faktor tugas penunjang) = Σ waktu penunjang ÷ WKT.
- **STP** (standar tugas penunjang) = 1 ÷ (1 − FTP).
- **Kebutuhan = Σ kebutuhan kegiatan pokok × STP.**

Layar menampilkan setiap angka antara (SBK, FTP, STP), jadi mahasiswa bisa menelusuri langkahnya. Rumus sederhana (beban pokok + penunjang) ÷ WKT tidak dipakai.

**Contoh kasus latihan** (Unit Rekam Medis, perekam medis; angka fiktif):

- **Asumsi**: 260 hari kerja − (12 cuti + 18 libur + 5 pelatihan + 5 ketidakhadiran) = **220 hari**; 220 × 6 jam efektif = 1.320 jam = **79.200 menit**.
- **Kegiatan pokok**:

  | Kegiatan | Volume setahun | Norma waktu | Beban |
  |---|---|---|---|
  | Penyediaan & pengembalian berkas | 31.680 | 5 menit | 158.400 menit |
  | Assembling & analisis kelengkapan | 9.900 | 8 menit | 79.200 menit |
  | Pengodean diagnosis & tindakan | 15.840 | 5 menit | 79.200 menit |
  | **Jumlah** | | | **316.800 menit = 4,00 orang** |

- **Tugas penunjang**: rapat koordinasi 48 × 120 menit = 5.760 menit; laporan bulanan 12 × 840 menit = 10.080 menit; jumlah **15.840 menit**.
- **Hasil**: FTP = 15.840 ÷ 79.200 = 20%; STP = 1 ÷ 0,8 = 1,25; kebutuhan = 4,00 × 1,25 = **5,00 → 5 orang**. Dibandingkan **3 perekam medis aktif**: **kurang 2** → usulan "tambah 2 perekam medis". Dijadikan test.

Aturan lain untuk lembar ABK:

- **Pembulatan** kebutuhan ke bilangan bulat terdekat (desimal ≥ 0,5 naik); angka dua desimal tetap ditampilkan.
- **Tenaga tersedia** = pegawai **aktif** dengan profesi itu di unit itu. Angka ini dibekukan saat lembar difinalisasi.
- **Selisih** = tersedia − kebutuhan dibulatkan: negatif berarti **kekurangan**, positif berarti **kelebihan**.
- **Usulan tenaga** = jumlah orang yang diusulkan ditambah (+) atau dikurangi (−), terisi otomatis dari selisih dan boleh diubah, plus keterangan. Keterangan wajib bila jumlahnya berbeda dari selisih.
- FTP ≥ 100% ditolak (waktu penunjang menghabiskan seluruh waktu kerja).

### Jadwal dan shift

- **Jenis shift** (paket): Pagi 07.00–14.00, Siang 14.00–21.00, Malam 21.00–07.00 (lewat tengah malam).
- **Kebutuhan shift** per unit (paket): unit, shift, profesi, jumlah orang, kompetensi wajib (boleh kosong). Contoh IGD: tiap shift 2 perawat dengan sertifikat BTCLS + 1 dokter.
- **Benturan** pada satu penugasan:
  - **B-1 Waktu**: pegawai yang sama punya penugasan lain yang jamnya tumpang tindih (juga di unit lain).
  - **B-2 Cuti**: pegawai sedang **cuti disetujui** pada tanggal itu.
  - **B-3 Tidak aktif**: pegawai berstatus tidak aktif.
  - **B-4 Kompetensi/izin**: profesi tidak sesuai kebutuhan; kompetensi wajib tidak dimiliki (sertifikat terverifikasi dan masih berlaku); atau untuk profesi yang wajib SIP, **SIP tidak berlaku** pada tanggal itu.
- **Penugasan baru** yang berbenturan **ditolak** dengan pesan jelas. Benturan yang muncul **kemudian** (cuti disetujui, dokumen kedaluwarsa, atau data paket) **ditandai** di jadwal dan masuk daftar kekosongan.
- **Daftar kekosongan**: per tanggal, unit, shift, dan profesi, jumlah penugasan **sah** lebih kecil dari kebutuhan. Penugasan yang berbenturan atau "perlu pengganti" tidak dihitung sah.
- **Cuti disetujui**: semua penugasan pegawai itu pada tanggal cuti otomatis berstatus **perlu pengganti**.
- **Pengganti**: memilih pegawai pengganti untuk penugasan itu (calon = profesi sama, aktif, tidak cuti, tidak B-1, kompetensi terpenuhi). Penugasan baru menunjuk penugasan yang digantikan; yang lama tetap tercatat "digantikan oleh …".

### Kehadiran

- Presensi dicocokkan per penugasan (yang tidak perlu pengganti):
  - **hadir tepat waktu**: masuk ≤ jam mulai + **15 menit** (toleransi di paket);
  - **terlambat**: masuk lebih dari batas itu;
  - **pulang cepat**: pulang lebih dari 15 menit sebelum jam selesai;
  - **tidak hadir**: tanpa presensi dan tanpa cuti, setelah shift lewat;
  - **cuti**: ada cuti disetujui;
  - **belum berlangsung**: shift belum lewat.

  Presensi tanpa penugasan ditandai **hadir di luar jadwal**.
- **Koreksi** (Bagian SDM): ubah jam masuk/pulang atau catat kehadiran manual (mis. lupa presensi), dengan **alasan wajib**. Nilai lama disimpan dan masuk jejak aktivitas.
- **Rekap** per pegawai per periode: jumlah jadwal, hadir, terlambat, pulang cepat, tidak hadir, hari cuti, jam lembur disetujui.

### Cuti

- **Jenis**: cuti tahunan, cuti sakit, cuti alasan penting. **Jatah cuti tahunan 12 hari** per tahun (angka latihan di paket); sisa = jatah − cuti tahunan yang disetujui tahun itu. Pengajuan cuti tahunan melebihi sisa ditolak saat diajukan.
- **Jumlah hari** = hari kalender dari tanggal mulai sampai selesai (penyederhanaan latihan).
- **Penolakan** wajib disertai alasan. Cuti yang sudah diputuskan tidak diubah.

### Lembur

- **Pengajuan**: pegawai, tanggal, jam mulai–selesai, alasan. Durasi dihitung dalam jam (kelipatan 0,5 jam).
- **Biaya lembur** = jam disetujui × **tarif lembur per jam** pegawai (angka fiktif di paket, dibekukan saat disetujui). Ini penyederhanaan untuk latihan biaya, bukan rumus upah lembur resmi; penggajian termasuk Pengembangan U-05B.
- **Rekap lembur** per bulan: semua lembur disetujui pada bulan itu yang belum direkap, dirinci per pusat biaya dan pegawai.
  - **Teruskan ke keuangan** (Bagian SDM) membekukan rekap dengan nomor `RLB-`.
  - Lembur yang sudah masuk rekap tidak bisa diubah.
  - Lembur yang disetujui setelah rekap diteruskan masuk rekap berikutnya untuk bulan yang sama (`RLB-` baru).
- **Tarik ke lembar biaya** (U-05B): jumlah semua rekap yang diteruskan untuk **pusat biaya dan bulan** lembar biaya → satu baris biaya langsung "Lembur pegawai (U-05A)" dengan rujukan nomor `RLB-`. Bila nol: pesan "tidak ada lembur yang diteruskan", tanpa menambah baris (pola tombol tarik pemakaian barang).

### Dokumen

- **Pengingat**:
  - tanggal akhir sudah lewat → **kedaluwarsa** (merah);
  - tanggal akhir ≤ **90 hari** lagi → **segera berakhir** (kuning);
  - tanpa tanggal akhir → tanpa pengingat.

  Di paket, STR fiktif dibuat tanpa tanggal akhir, sedangkan SIP, kontrak, dan sertifikat pelatihan punya tanggal akhir.
- **Verifikasi** (Bagian SDM): belum diverifikasi → terverifikasi / ditolak (alasan wajib bila ditolak).
- **Pembaruan dokumen** = mencatat dokumen baru. Dokumen lama tetap tersimpan sebagai riwayat; yang dipakai untuk pemeriksaan adalah dokumen terverifikasi yang berlaku pada tanggal itu.
- **Dokumen wajib** per profesi (paket): dokter, perawat, analis laboratorium, radiografer, apoteker, perekam medis → ijazah, STR, SIP; profesi administrasi → ijazah; pegawai kontrak → kontrak kerja.

## Tabel baru dan kolom tambahan

> Semua tabel punya `sim_workspace_id` (tidak digambar), ikut diarsipkan dan di-reset. Status/jenis disimpan sebagai string + enum PHP. Nomor dibuat `SimNumberGenerator` per workspace.

```mermaid
erDiagram
    sim_employees ||--o{ sim_employee_documents : ""
    sim_cost_centers ||--o{ sim_employees : "pusat biaya"
    sim_service_units ||--o{ sim_job_descriptions : ""
    sim_service_units ||--o{ sim_workload_analyses : ""
    sim_workload_analyses ||--|{ sim_workload_activities : ""
    sim_shift_types ||--o{ sim_shift_requirements : ""
    sim_service_units ||--o{ sim_shift_requirements : ""
    sim_shift_types ||--o{ sim_shifts : ""
    sim_employees ||--o{ sim_shifts : "bertugas"
    sim_shifts ||--o| sim_shifts : "digantikan"
    sim_employees ||--o{ sim_employee_attendances : ""
    sim_shifts ||--o{ sim_employee_attendances : ""
    sim_employees ||--o{ sim_leave_requests : ""
    sim_employees ||--o{ sim_overtime_requests : ""
    sim_overtime_recaps ||--o{ sim_overtime_requests : "direkap"

    sim_employee_documents {
        bigint sim_employee_id FK
        enum type "contract | diploma | certificate | str | sip | other_permit"
        string name "mis. Sertifikat BTCLS"
        string number
        date issued_on
        date expires_on "nullable"
        enum verification_status "unverified | verified | rejected"
        bigint verified_by FK
        datetime verified_at
        text verification_note
    }
    sim_job_descriptions {
        string job_number "UJ-0001"
        string position "Perekam Medis Pelaksana"
        bigint sim_service_unit_id FK "nullable"
        int version
        text purpose "tujuan jabatan"
        json duties "tugas"
        json responsibilities "tanggung jawab"
        json outputs "hasil kerja"
        json competencies "kompetensi"
        json qualifications "kualifikasi"
        date effective_from "tanggal berlaku"
        enum status "draft | submitted | approved | rejected"
        bigint prepared_by FK
        bigint decided_by FK
        string decider_sim_role
        datetime decided_at
        text decision_note
    }
    sim_workload_analyses {
        string analysis_number UK "ABK-0001"
        bigint sim_service_unit_id FK
        string profession
        int year
        int working_days
        int annual_leave_days
        int holiday_days
        int training_days
        int other_absence_days
        decimal effective_hours_per_day
        decimal required_staff "dibekukan saat final"
        int available_staff "dibekukan saat final"
        int proposed_change "usulan tenaga: + tambah / - kurangi"
        text proposal_note
        enum status "draft | final"
        bigint prepared_by FK
        datetime finalized_at
    }
    sim_workload_activities {
        bigint sim_workload_analysis_id FK
        enum kind "main | support"
        string name
        decimal volume "volume / frekuensi setahun"
        string output_unit "berkas, kali"
        decimal minutes_per_unit "norma waktu"
    }
    sim_shift_types {
        string code "P | S | M"
        string name
        time starts_at
        time ends_at
    }
    sim_shift_requirements {
        bigint sim_service_unit_id FK
        bigint sim_shift_type_id FK
        string profession
        int required_count
        string competency "nullable, mis. BTCLS"
    }
    sim_shifts {
        bigint sim_service_unit_id FK
        bigint sim_employee_id FK
        bigint sim_shift_type_id FK
        date shift_date
        enum status "assigned | needs_replacement | replaced"
        bigint replaces_shift_id FK "nullable"
        bigint sim_leave_request_id FK "nullable, penyebab kosong"
        bigint created_by FK
    }
    sim_employee_attendances {
        bigint sim_employee_id FK
        bigint sim_shift_id FK "nullable"
        date work_date
        datetime clock_in
        datetime clock_out
        enum source "machine | manual"
        json original "nilai sebelum koreksi"
        text correction_reason
        bigint corrected_by FK
        datetime corrected_at
    }
    sim_leave_requests {
        string leave_number UK "CT-0001"
        bigint sim_employee_id FK
        enum leave_type "annual | sick | important"
        date start_date
        date end_date
        int days
        text reason
        enum status "submitted | approved | rejected"
        bigint requested_by FK
        string requester_sim_role
        bigint decided_by FK
        string decider_sim_role
        datetime decided_at
        text decision_note
    }
    sim_overtime_requests {
        string overtime_number UK "LB-0001"
        bigint sim_employee_id FK
        date work_date
        time start_time
        time end_time
        decimal hours
        text reason
        decimal hourly_rate "dibekukan saat disetujui"
        decimal amount
        enum status "submitted | approved | rejected"
        bigint decided_by FK
        datetime decided_at
        text decision_note
        bigint sim_overtime_recap_id FK "nullable"
    }
    sim_overtime_recaps {
        string recap_number UK "RLB-0001"
        date period "awal bulan"
        decimal total_hours
        decimal total_amount
        json breakdown "per pusat biaya & pegawai"
        bigint forwarded_by FK
        datetime forwarded_at
    }
```

**Kolom tambahan di tabel yang sudah ada** (boleh kosong):

| Tabel | Kolom | Untuk apa |
|---|---|---|
| `sim_employees` | `sim_cost_center_id` | Pusat biaya pegawai ("Tautkan ke unit serta pusat biaya"); dasar pembebanan lembur ke U-05B |
| `sim_employees` | `overtime_rate` | Tarif lembur per jam (fiktif) |

**Beda dengan rencana kasar di `AGENT.md` §5.5:**

- Di sana tertulis `sim_leave_requests (type leave|overtime …)`. Di rancangan ini cuti dan lembur dipisah (`sim_leave_requests`, `sim_overtime_requests`) karena isiannya berbeda (rentang tanggal vs jam), dan lembur perlu tarif, biaya, serta nomor rekap.
- `sim_shifts` di sana menyimpan `required_competency` per penugasan. Di sini kompetensi wajib disimpan di **kebutuhan shift** (`sim_shift_requirements`), karena teks meminta jadwal per unit dengan kompetensi yang dibutuhkan, sehingga kekosongan bisa dihitung.
- Tabel tambahan: `sim_shift_types`, `sim_shift_requirements`, `sim_overtime_recaps`.

## Paket data (RSU Sehat Bersama)

- **Pegawai**: 10 pegawai Tahap 1 (`PGW-001` sampai `PGW-010`) tetap sama, karena dipakai jadwal dokter dan kunjungan. Ditambah ±18 pegawai fiktif sehingga total **±28**:
  - IGD: 2 dokter jaga dan 7 perawat;
  - Unit Rekam Medis: 3 perekam medis (total 4: **3 aktif**, 1 tidak aktif karena tugas belajar);
  - satu tambahan masing-masing di laboratorium, radiologi (radiografer), farmasi (apoteker), dan kasir.

  Setiap pegawai punya pusat biaya (dari pemetaan unit → pusat biaya U-05B; perawat bangsal → Rawat Inap), jenis hubungan kerja (tetap/kontrak), mulai kerja, dan tarif lembur fiktif.
- **Profesi** (+ wajib SIP atau tidak, + dokumen wajib) dan **aturan latihan**: jatah cuti 12 hari, toleransi terlambat 15 menit, pengingat 90 hari.
- **Dokumen**: ijazah, STR (tanpa tanggal akhir), SIP, kontrak, sertifikat BTCLS untuk perawat IGD. Sebagian belum diverifikasi, satu SIP segera berakhir.
- **Uraian jabatan**:
  - **Perawat Pelaksana IGD** sudah disetujui (contoh lengkap);
  - **Perekam Medis Pelaksana** belum ada (disusun mahasiswa).
- **Kasus ABK** (`workload_case`, tampil di menu Analisis Beban Kerja seperti kasus biaya latihan): angka contoh di atas.
- **Jadwal dinas**:
  - shift Pagi/Siang/Malam; kebutuhan shift IGD (2 perawat BTCLS + 1 dokter per shift) dan Unit Rekam Medis (Pagi/Siang, 1 perekam medis);
  - jadwal **4 minggu** (2 minggu sebelum sampai 2 minggu sesudah tanggal sesi);
  - satu shift Malam IGD sengaja **kurang satu perawat**, untuk contoh daftar kekosongan.
- **Kehadiran**: presensi "mesin" tiruan untuk shift yang sudah lewat, dengan beberapa terlambat, satu lupa presensi pulang (bahan koreksi), dan satu tidak hadir.
- **Cuti & lembur**:
  - **cuti tahunan** 2 hari seorang perawat IGD yang **menunggu persetujuan**, dengan 2 shift pada tanggal itu (bukti praktik);
  - beberapa **lembur IGD bulan lalu** sudah disetujui tetapi rekapnya **belum diteruskan** (bahan aliran ke U-05B; bukan Laboratorium, agar kasus lembar biaya Rp100.000 tidak berubah);
  - satu pengajuan lembur bulan ini menunggu persetujuan.
- **Jebakan** (`traps`):
  1. `expired_license`: SIP seorang perawat IGD sudah **kedaluwarsa**, tetapi ia masih terjadwal minggu ini. Diharapkan: ditandai B-4, lalu digantikan atau SIP baru dicatat dan diverifikasi.
  2. `leave_conflict`: seorang perawat IGD sudah punya **cuti disetujui**, tetapi jadwalnya belum diperbarui (jadwal dibuat sebelum cuti disetujui). Diharapkan: ditandai B-2, lalu diisi pengganti.
- **Hasil yang diharapkan** (`expected_results['U-05A']`), disandingkan di **kunci jawaban dosen**:
  - kebutuhan perekam medis **5** (5,00), tersedia **3**, selisih **−2**;
  - uraian jabatan Perekam Medis Pelaksana disetujui;
  - cuti perawat IGD diputuskan dan 2 shift terisi pengganti;
  - dua jebakan selesai;
  - rekap lembur bulan lalu diteruskan dengan total **Rp425.000** (7,5 jam, pusat biaya IGD).

## Tambahan di luar teks (disebut terang-terangan)

| Tambahan | Alasan |
|---|---|
| **Kasus ABK** dari paket ditampilkan di menu Analisis Beban Kerja + tombol "Susun dari kasus latihan" | Angka bukti praktik tersedia di aplikasi (pola kasus biaya U-05B) |
| **Jatah & sisa cuti tahunan** | Bahan keputusan persetujuan cuti; teks hanya meminta "pengajuan dan persetujuan" |
| **Tarif lembur per jam** fiktif + biaya lembur | Supaya "rekap disetujui" bisa menjadi angka biaya di U-05B (aliran U-05A → U-05B) |
| **Rekap lembur bernomor** (`RLB-`) yang dibekukan saat diteruskan | Bukti serah terima ke keuangan yang tidak berubah lagi, seperti berita rekonsiliasi |
| **Penugasan baru yang berbenturan ditolak** (teks: "tandai") | Mencegah jadwal salah sejak awal; benturan yang muncul kemudian tetap hanya ditandai |
| **Dua jebakan** (`expired_license`, `leave_conflict`) | Pola yang sama dengan unit lain; bahan kunci jawaban |
| Kartu **Hasil kerja**: "Uraian jabatan disetujui (U-05A)", "Lembar ABK final (U-05A)", "Cuti/lembur diputuskan (U-05A)", "Rekap lembur diteruskan (U-05A)" | Pola yang sama dengan unit lain |

## Halaman

Grup menu **SDM (U-05A)** di ruang simulasi, urutannya mengikuti tabel fitur Bu Arum:

| Menu | Isi | Bisa mengubah |
|---|---|---|
| **Data Pegawai & Organisasi** (`sdm/pegawai`) | Tab Pegawai (daftar per unit, cari, saring status/profesi; tambah/ubah), tab Organisasi (unit → pusat biaya → jumlah per profesi); detail pegawai (identitas, dokumen, jadwal mendatang, cuti/lembur); cetak daftar pegawai per unit | Bagian SDM |
| **Analisis Jabatan** (`sdm/jabatan`) | Daftar uraian jabatan (berlaku, draf, menunggu, riwayat versi); formulir enam bagian + tanggal berlaku; ajukan, setujui/tolak; cetak uraian jabatan | Bagian SDM (susun), Pimpinan (setujui) |
| **Analisis Beban Kerja** (`sdm/beban-kerja`) | Kasus latihan; daftar lembar ABK; detail: asumsi waktu kerja, kegiatan pokok, tugas penunjang, hasil hitung langsung (angka antara, kebutuhan, tersedia, selisih, usulan); finalisasi; cetak lembar perhitungan | Bagian SDM |
| **Jadwal & Shift** (`sdm/jadwal`) | Pilih unit + minggu → grid tanggal × shift dengan tanda benturan; kebutuhan shift; daftar kekosongan & "perlu pengganti" dengan tombol tunjuk pengganti; cetak jadwal dinas & daftar kekosongan | Kepala Unit, Bagian SDM |
| **Kehadiran, Cuti & Lembur** (`sdm/kehadiran`) | Tab Kehadiran (cocok jadwal, koreksi), Cuti (ajukan, setujui/tolak, sisa cuti), Lembur (ajukan, setujui/tolak), Rekap (hadir/cuti/lembur per pegawai + rekap lembur → teruskan ke keuangan); cetak & ekspor | Pegawai (ajukan), Kepala Unit (putuskan), Bagian SDM (koreksi, teruskan) |
| **Dokumen & Kompetensi** (`sdm/dokumen`) | Register dokumen dengan saringan (kedaluwarsa, segera berakhir, belum diverifikasi, wajib belum ada); catat dokumen; verifikasi; cetak register & daftar pengingat | Bagian SDM |
| **Dasbor Ketenagaan** (`sdm/dasbor`) | Angka per bulan (lihat pencocokan); laporan SDM per periode, cetak + ekspor `.xlsx`/`.csv` | — (Pimpinan, Bagian SDM, Kepala Unit, dosen) |

Di U-05B, halaman **Biaya Layanan & Unit** mendapat tombol **"Tarik lembur disetujui (U-05A)"**. Tab **Data Induk › Pegawai** tetap ada (baca saja) dan menautkan ke menu SDM.

Semua layar memakai layout simulasi (banner label). Semua cetak dan ekspor memuat `DATA SIMULASI – BUKAN DATA PASIEN NYATA`. Jejak aktivitas (log `sim`) dicatat untuk: ubah pegawai, verifikasi dokumen, pengajuan & persetujuan uraian jabatan, finalisasi ABK, ubah jadwal & pengganti, koreksi kehadiran, keputusan cuti/lembur, dan penerusan rekap lembur.

## Yang sengaja **tidak** dibuat

- Fitur "Pengembangan": rekrutmen, orientasi, pelatihan, kredensial, kinerja, mutasi, akhir masa kerja.
- Penggajian dan rumus upah lembur resmi (lembur memakai tarif per jam fiktif).
- Unggah berkas dokumen pegawai (dokumen hanya dicatat dan diverifikasi; tidak ada data pribadi nyata).
- Presensi sungguhan (sidik jari/kamera/GPS); presensi adalah data tiruan dan catatan manual.
- Penyusunan jadwal otomatis; jadwal disusun manual dengan bantuan tanda benturan dan daftar calon pengganti.
- Volume ABK yang ditarik dari U-01 (ABK memakai volume setahun, sedangkan data workspace hanya sekitar satu bulan).
- Metode perhitungan kebutuhan lain (standar ketenagaan minimal, rasio penduduk).

## Catatan pembangunan 17-2 (backend inti)

- **Tabel** (migrasi `2026_12_28_000800_create_sim_hr_tables`): kolom `sim_employees.sim_cost_center_id` + `overtime_rate`; tabel `sim_employee_documents`, `sim_job_descriptions`, `sim_workload_analyses`, `sim_workload_activities`. Di `sim_employee_documents` ditambah `notes` dan `recorded_by`; di `sim_job_descriptions` ditambah `preparer_sim_role` dan `submitted_at`; di `sim_workload_analyses` ditambah `notes` dan `finalized_by`. Tabel jadwal, kehadiran, cuti, lembur, dan rekap lembur menyusul di 17-4. Semua tabel baru ikut arsip & reset (`SimTables`; `sim_employees` dipindah ke **setelah** `sim_cost_centers` karena kini merujuknya).
- **Kode**:
  - **Enum**: `EmploymentType`, `EmployeeDocumentType`, `JobDescriptionStatus`, `WorkloadAnalysisStatus`, `WorkloadActivityKind`. Status verifikasi dokumen memakai enum `VerificationStatus` yang sudah ada (`pending` = "Menunggu", menggantikan nama `unverified` di gambar tabel).
  - **Peran baru**: `hr_officer` (Bagian SDM) dan `unit_head` (Kepala Unit; di 17-2 baru membaca).
  - **Izin baru**: `view_hr` (Bagian SDM, Kepala Unit), `manage_employees`, `manage_job_descriptions`, `manage_workload` (Bagian SDM), `approve_job_descriptions` (Pimpinan).
  - **Action** di `app/Actions/Simulation/Hr`: `SaveEmployee`, `RecordEmployeeDocument`, `VerifyEmployeeDocument`, `SaveJobDescription` (+ `revise`, hapus draf), `SubmitJobDescription`, `DecideJobDescription`, `SaveWorkloadAnalysis` (+ hapus draf), `FinalizeWorkloadAnalysis`.
  - **Layanan** di `app/Simulation/Hr`: `HrSettings` (aturan latihan & profesi dari paket), `EmployeeDocuments` (keadaan dokumen, pengingat, dokumen wajib, "punya dokumen terverifikasi yang berlaku"), `JobDescriptionVersions` (berlaku / akan berlaku / digantikan), `WorkloadCalculator` + `WorkloadResult` (pola ABK Kes), `WorkloadCase`, `StaffCounter`, `HrDataCopier`.
  - **Penomoran**: `SimNumberGenerator::hrNumber()` (`UJ-`, `ABK-`).
- **Paket data** (`App\Simulation\Datasets\RsuHrData`, digabung ke paket RSU Sehat Bersama):
  - **28 pegawai**, terdiri dari 10 pegawai Tahap 1 (tetap sama) ditambah 18 pegawai baru, yaitu:
    - IGD: 2 dokter jaga dan 7 perawat;
    - Unit Rekam Medis: 3 perekam medis, salah satunya PGW-022 tidak aktif;
    - masing-masing satu analis laboratorium, radiografer, apoteker, tenaga teknis kefarmasian, kasir, dan perawat Poli Anak.
  - Jenis hubungan kerja mengikuti daftar Data Induk Tahap 1 (Tetap/Kontrak/Honorer/Mitra). Tarif lembur fiktif ditetapkan per profesi.
  - **93 dokumen**, dengan tanggal yang relatif terhadap saat data dimuat. Kasus sengaja:
    - SIP PGW-017 kedaluwarsa 10 hari (jebakan `expired_license`);
    - SIP PGW-015, BTCLS PGW-016, dan kontrak PGW-027 segera berakhir;
    - SIP PGW-021 menunggu verifikasi;
    - kontrak PGW-019 belum tercatat (contoh dokumen wajib belum ada).
  - Uraian jabatan `UJ-0001` **Perawat Pelaksana IGD**, disetujui dan berlaku sejak 1 Januari.
  - Kasus ABK `workload_case`.
  - `expected_results['U-05A']`.
- **Perbaikan di luar modul SDM**: pilihan **dokter** di Pendaftaran (unit tanpa jadwal, mis. IGD) kini hanya pegawai berprofesi "Dokter…" yang aktif (scope `SimEmployee::doctors()`), dan `RegisterVisit` menolak pegawai bukan dokter. Sebelumnya semua pegawai unit ikut terdaftar sebagai dokter, sehingga perawat IGD baru akan muncul sebagai pilihan dokter.
- **Aturan kecil yang ditambahkan saat membangun** (tafsiran operasional, bukan fitur baru):
  1. **Peran Pegawai** (`employee`) ditambahkan di 17-4 bersama cuti & lembur, supaya tidak ada peran tanpa tugas yang bisa dibagikan dosen lebih dulu.
  2. **Profesi** pegawai dan lembar ABK harus ada di daftar profesi paket. Paket lama tanpa daftar memakai profesi yang sudah ada.
  3. **Pusat biaya** pegawai yang dikosongkan diisi pusat biaya milik unit penempatan.
  4. Nomor pegawai unik (juga terhadap pegawai yang dihapus), mulai kerja tidak boleh di masa depan, dan perubahan data dicatat dengan daftar kolom yang berubah.
  5. Pegawai **selain pegawai tetap** (kontrak, honorer, mitra) wajib punya kontrak kerja.
  6. **Dokumen terkini** = dokumen terbaru yang tidak ditolak, per pegawai + jenis + nama dokumen.
     - Dokumen yang lebih lama berstatus "diganti dokumen baru" dan tidak diingatkan lagi, meskipun penggantinya masih menunggu verifikasi.
     - Untuk jadwal (17-4), hanya dokumen **terverifikasi** yang berlaku pada tanggal itu yang dihitung.
     - Nomor dokumen yang sama untuk pegawai dan jenis yang sama tidak bisa dicatat dua kali (kecuali yang lama ditolak).
  7. **Uraian jabatan**: satu jabatan (nama tanpa beda huruf besar/kecil + unit) hanya punya **satu versi yang belum disetujui**.
     - Tanggal berlaku versi baru harus **setelah** versi disetujui sebelumnya.
     - Tombol *versi baru* menyalin isi versi yang disetujui, dengan tanggal berlaku paling cepat hari ini.
     - Uraian yang ditolak bisa diperbaiki (kembali menjadi draf, catatan penolakan tetap terlihat) lalu diajukan lagi.
     - Draf dan uraian yang ditolak boleh dihapus.
  8. **Lembar ABK**:
     - Usulan tenaga yang dikosongkan diisi hasil hitungan saat finalisasi.
     - Batas isian: hari 0–366, jam efektif 0,5–24, paling banyak 40 baris.
     - Lembar yang tidak bisa dihitung ditolak saat disimpan: hari tersedia ≤ 0, tanpa kegiatan pokok, atau FTP ≥ 100%.
- **Uji**: `tests/Feature/Simulation/U05A/HrCoreTest.php` mencakup:
  - paket data, pusat biaya, dan aturan latihan;
  - jebakan SIP dan pengingat;
  - pilihan dokter di pendaftaran;
  - tambah/ubah pegawai beserta hak akses;
  - dokumen (catat, verifikasi, tolak, pengganti);
  - uraian jabatan (susun → ajukan → setujui Pimpinan → versi baru; tolak → perbaiki);
  - kasus ABK = 5 orang, finalisasi dengan tersedia 3 dan usulan +2;
  - uji penerimaan hitung ulang;
  - lembar yang tidak bisa dihitung, dan usulan beda hitungan yang wajib berketerangan.

## Catatan pembangunan 17-3 (tampilan inti)

- **Menu**: grup **SDM (U-05A)** ditempatkan sebelum Keuangan (U-05B). Isinya empat menu pertama sesuai urutan tabel Bu Arum: Data Pegawai & Organisasi, Analisis Jabatan, Analisis Beban Kerja, Dokumen & Kompetensi. Jadwal & Shift, Kehadiran, Cuti & Lembur, dan Dasbor Ketenagaan menyusul di 17-4/17-5. Komponen Livewire ada di `app/Livewire/Simulation/Hr`, cetak di `SimHrController`.
- **Hak akses** (tafsiran, disebut terang-terangan):
  - **Izin baru `view_hr_planning`**: melihat uraian jabatan dan lembar ABK. Dipegang Bagian SDM, Kepala Unit, dan Pimpinan. Izin ini perlu karena tabel peran memberi Pimpinan akses ke uraian jabatan & ABK (untuk menyetujui uraian jabatan), tetapi **tidak** ke daftar pegawai dan dokumennya.
  - `view_hr` (Pegawai, Organisasi, Dokumen) dipegang **Bagian SDM dan Kepala Unit**. Kepala Unit hanya membaca. Ia perlu melihat pegawai dan dokumennya untuk menyusun jadwal dan memeriksa kompetensi wajib shift (17-4).
  - **Pimpinan** hanya melihat Analisis Jabatan dan Analisis Beban Kerja, dengan pemberitahuan "uraian jabatan menunggu persetujuan Anda" dan tombol Setujui/Tolak.
  - Dosen membaca semua halaman.
- **Data Pegawai & Organisasi**:
  - Tab **Pegawai**: cari, saring unit/profesi/status; tambah dan ubah lewat jendela formulir, dengan profesi dipilih dari daftar paket dan pusat biaya boleh "ikut unit penempatan".
  - Tab **Organisasi**: kartu per unit → pusat biaya → jumlah pegawai aktif per profesi, plus jumlah yang tidak aktif.
  - **Detail pegawai** menampilkan identitas, uraian jabatan yang berlaku untuk jabatannya, dan dokumen dengan keadaan serta chip "wajib belum ada". Jadwal dan cuti/lembur di halaman ini ditampilkan setelah menunya tersedia (17-5); sementara itu halaman memberi keterangan singkat.
  - Cetak **daftar pegawai per unit**.
- **Analisis Jabatan**:
  - Daftar dengan saringan berlaku/akan berlaku/menunggu/draf/ditolak/digantikan.
  - Formulir enam bagian, dengan isian *satu baris = satu butir*, tanggal berlaku, *Simpan draf* / *Ajukan ke Pimpinan*.
  - Halaman detail: catatan penolakan, riwayat versi, tombol *Buat versi baru* untuk versi disetujui yang terakhir.
  - Cetak uraian jabatan dengan kolom tanda tangan "Disusun (Bagian SDM)" dan "Disetujui (Pimpinan)".
- **Analisis Beban Kerja**:
  - Kartu **kasus latihan** hanya menampilkan **soal** (asumsi dan kegiatan), **tanpa jawaban** 5 orang. Tombol *Susun dari kasus latihan* mengisi formulir dengan angka kasus.
  - Kartu **Hasil hitung** di samping formulir diperbarui langsung saat mengetik. Isinya: hari tersedia, WKT, SBK dan kebutuhan per kegiatan pokok, FTP, STP, kebutuhan dibulatkan, tersedia, selisih, dan usulan.
  - Baris kegiatan yang belum lengkap dilewati dengan peringatan.
  - Pada draf, tenaga tersedia = pegawai aktif saat ini. Pada lembar final, angka yang dibekukan saat finalisasi yang ditampilkan.
  - Cetak lembar perhitungan & usulan tenaga, dengan bagian A asumsi, B kegiatan pokok, C tugas penunjang, D hasil & usulan.
- **Dokumen & Kompetensi**:
  - Saringan Register / Pengingat (kedaluwarsa + segera berakhir, urut tanggal akhir) / Menunggu verifikasi / Wajib belum ada (per pegawai aktif).
  - Tombol *Catat pengganti* mengisi pegawai, jenis, dan nama dokumen lama.
  - Verifikasi/tolak, dengan alasan penolakan minimal 5 karakter.
  - Daftar "Dokumen wajib per profesi" yang bisa dibuka-tutup.
  - Cetak sesuai saringan: register, daftar pengingat, atau daftar dokumen wajib belum ada.
- **Data Induk › Pegawai** tetap baca saja dan kini menautkan ke menu SDM (hanya untuk peran yang bisa membukanya).
- **Kecil-kecil**:
  - Helper `angka()` untuk angka gaya Indonesia, dengan nol di belakang koma dibuang (79.200; 1,25; 4,00 tetap dua desimal di rumus).
  - Contoh nomor di formulir dokumen memakai nomor yang tidak ada di paket.
- **Uji**: `tests/Feature/Ui/HrPagesTest.php` (7 uji) mencakup:
  - urutan menu dan batas halaman per peran;
  - formulir pegawai dan tab organisasi;
  - pengingat dokumen, pengganti, dan cetak;
  - alur uraian jabatan sampai disetujui Pimpinan;
  - lembar ABK dari kasus latihan (5 orang, tersedia 3, selisih −2) sampai final;
  - usulan berbeda yang wajib berketerangan;
  - cetak daftar pegawai.

  Tampilan diperiksa di browser (Bagian SDM dan Pimpinan) pada salinan database.

## Catatan pembangunan 17-4 (backend lanjutan)

- **Tabel baru** (migrasi `2026_12_28_000900_create_sim_hr_schedule_tables`):
  - `sim_shift_types`: jenis shift dan jamnya;
  - `sim_shift_requirements`: kebutuhan shift per unit;
  - `sim_shifts`: penugasan, dengan `replaces_shift_id` (pengganti) dan `sim_leave_request_id` (cuti yang membuatnya perlu pengganti);
  - `sim_employee_attendances`: presensi, dengan `original` (nilai sebelum koreksi pertama);
  - `sim_leave_requests` (`CT-`), `sim_overtime_requests` (`LB-`), `sim_overtime_recaps` (`RLB-`).

  Semua tabel ikut diarsipkan dan di-reset (`SimTables`).
- **Enum**: `ShiftStatus`, `ScheduleConflict` (B-1–B-4), `LeaveType`, `HrRequestStatus`, `AttendanceSource`, `AttendanceStatus`.
- **Peran Pegawai `employee`** ditambahkan.
- **Tujuh izin baru**:

  | Izin | Pemegang |
  |---|---|
  | `view_schedule` | Bagian SDM, Kepala Unit, Pegawai, dosen |
  | `manage_schedule` | Bagian SDM, Kepala Unit |
  | `view_attendance` | Bagian SDM, Kepala Unit, Pegawai, dosen |
  | `manage_attendance` (koreksi kehadiran, teruskan rekap lembur) | Bagian SDM |
  | `request_leave` (cuti dan lembur) | Pegawai |
  | `approve_leave` (cuti dan lembur) | Kepala Unit |
  | `view_hr_dashboard` | Bagian SDM, Kepala Unit, Pimpinan, dosen |

  Pemisahan tugas: yang mengajukan (Pegawai) tidak bisa memutuskan, dan yang memutuskan (Kepala Unit) tidak bisa mengajukan.
- **Layanan** di `app/Simulation/Hr`:
  - `ScheduleBoard`: benturan B-1–B-4, daftar kekosongan (`ScheduleVacancy`), dan calon pengganti;
  - `AttendanceBook`: mencocokkan presensi dengan jadwal (`AttendanceResult`) dan rekap per pegawai (`AttendanceRecapRow`);
  - `LeaveBalance`: jatah dan sisa cuti tahunan;
  - `OvertimeRecapBuilder`: lembur yang belum direkap, rincian per pusat biaya dan pegawai, total yang sudah diteruskan;
  - `HrDashboard`: angka dasbor ketenagaan per bulan.
- **Action** di `app/Actions/Simulation/Hr`:
  - `SaveShift` (tugaskan, hapus) dan `ReplaceShift`;
  - `SubmitLeaveRequest` dan `DecideLeaveRequest`;
  - `SubmitOvertimeRequest` dan `DecideOvertimeRequest`;
  - `CorrectAttendance` (koreksi, catat manual);
  - `ForwardOvertimeRecap`.

  Semuanya tercatat di jejak aktivitas, termasuk peran simulasinya.
- **Aliran ke U-05B**: `CostSheetSources::overtime()` menjumlahkan semua `RLB-` untuk pusat biaya dan bulan lembar biaya. `SaveCostSheet` kini menerima baris sumber "lembur" (sebelumnya ditolak dengan pesan "menunggu U-05A"), menjadi satu baris biaya langsung "Lembur pegawai (U-05A)" yang merujuk nomor `RLB-`.
- **Paket data** (tanggal relatif tanggal muat = hari ke-0):
  - **Jenis shift**: P 07.00–14.00, S 14.00–21.00, M 21.00–07.00.
  - **Kebutuhan shift**: IGD tiap shift 2 perawat dengan sertifikat BTCLS + 1 dokter umum; Unit Rekam Medis P/S 1 perekam medis.
  - **Jadwal**: hari −14 sampai +13, 11 penugasan per hari dengan pola bergilir. Penugasan perawat PGW-016 pada Malam hari ke-2 sengaja dikosongkan, sehingga totalnya 307 penugasan.
  - **Cuti**:
    - `CT-0001` cuti tahunan PGW-015, 3 hari, disetujui (riwayat; sisa jatah 9 hari);
    - `CT-0002` cuti alasan penting PGW-018, hari ke-6, disetujui, tetapi jadwalnya belum diperbarui (jebakan `leave_conflict`);
    - `CT-0003` cuti tahunan PGW-014, hari ke-3–4, menunggu persetujuan, dengan 2 shift Malam (bukti praktik).
  - **Presensi mesin** dibuat untuk shift yang sudah dimulai. Di dalamnya ada 3 terlambat, 1 pulang cepat, 1 lupa presensi pulang (PGW-008), dan 1 tidak hadir (PGW-016).
  - **Lembur**: tiga lembur IGD bulan lalu sudah disetujui dan belum direkap (`LB-0001`–`0003`): 7,5 jam, **Rp425.000**, pusat biaya PB-04. Satu lembur kemarin (`LB-0004`) menunggu persetujuan.
  - **Hasil yang diharapkan** ditambah: `leave_case`, `vacancy`, `overtime_recap`, `attendance`.
- **Tafsiran** (disebut terang-terangan):
  1. **Tanggal jadwal**: penugasan dan pengganti hanya untuk hari ini sampai 180 hari ke depan. Jadwal yang sudah lewat menjadi dasar kehadiran, jadi tidak diubah.
  2. **Hapus penugasan**: hanya untuk penugasan yang belum lewat dan belum berpresensi. Penugasan yang sudah digantikan tidak bisa dihapus. Bila penugasan **pengganti** dihapus, penugasan asalnya kembali "perlu pengganti".
  3. **Pengganti** harus berprofesi sama. Penugasan berstatus *bertugas* juga bisa diganti, supaya jebakan B-2/B-4 bisa diselesaikan. Calon diurutkan: yang tidak bertugas hari itu lebih dulu, lalu yang unitnya sama, lalu nomor pegawai.
  4. **B-4** juga menandai profesi yang tidak termasuk kebutuhan shift unit itu. SIP diperiksa untuk profesi yang wajib SIP.
  5. **Status kehadiran tambahan**: "presensi tidak lengkap" (tidak ada jam pulang setelah shift selesai) dan "sedang berlangsung". Penugasan yang perlu pengganti karena cuti ditampilkan sebagai "cuti", agar cuti terlihat di kehadiran. Shift Malam dicocokkan dengan jendela waktunya, yang melewati tengah malam.
  6. **Batas koreksi presensi**:
     - jam masuk wajib, paling jauh 12 jam dari jam mulai shift;
     - jam pulang setelah jam masuk, paling lama 24 jam;
     - tidak boleh di masa depan;
     - catat manual hanya untuk penugasan yang belum punya presensi.

     Nilai mesin yang asli tetap tersimpan meski dikoreksi berkali-kali.
  7. **Batas cuti**:
     - tidak lintas tahun;
     - paling lama 30 hari per pengajuan;
     - mulai paling awal 30 hari lalu dan paling jauh 1 tahun ke depan;
     - tidak boleh bertumpuk dengan pengajuan cuti lain yang menunggu atau disetujui.

     Jatah cuti tahunan dihitung per tahun tanggal mulai, dan diperiksa lagi saat disetujui.
  8. **Batas lembur**:
     - di luar jam dinas sendiri, dan tidak pada hari cuti;
     - tidak bertumpuk dengan lembur lain;
     - 0,5–12 jam dan boleh melewati tengah malam;
     - tanggal 60 hari lalu sampai 31 hari ke depan.

     Pegawai dengan tarif lembur 0 tidak bisa disetujui lemburnya.
  9. **Rekap lembur**: bulan berjalan boleh diteruskan, bulan depan tidak. Rekap ditolak bila ada pegawai tanpa pusat biaya. Bulan rekap mengikuti tanggal lembur.
  10. **Tarik lembur** di lembar biaya menghasilkan satu baris per lembar. Bila disimpan ulang setelah ada `RLB-` baru, angkanya ikut diperbarui.
  11. **Dasbor**:
      - sebaran pegawai dan dokumen tindak lanjut menunjukkan keadaan saat ini;
      - cuti dan kehadiran mengikuti bulan yang dipilih, dan kehadiran hanya menghitung shift yang sudah selesai;
      - persen hadir = hadir ÷ (jadwal − cuti);
      - kebutuhan tenaga diambil dari lembar ABK final terbaru per unit dan profesi.
  12. **Pegawai yang tidak dijadwalkan**: PGW-021, karena SIP-nya masih menunggu verifikasi, dan PGW-022, karena tidak aktif.
- **Uji**: `tests/Feature/Simulation/U05A/HrScheduleTest.php` (16 uji) mencakup:
  - isi paket;
  - benturan B-1–B-4 dan pesan penolakannya;
  - SIP baru menghapus B-4;
  - bukti praktik: cuti disetujui → 2 shift perlu pengganti → diisi pengganti, dan jebakan `leave_conflict`;
  - jatah cuti;
  - status dan koreksi kehadiran;
  - lembur;
  - rekap `RLB-` Rp425.000 → lembar biaya, termasuk rekap susulan;
  - dasbor.

  Uji U-05B yang menunggu pesan lama sudah disesuaikan.

## Catatan pembangunan 17-5 (tampilan lanjutan)

- **Menu**: grup **SDM (U-05A)** kini lengkap tujuh menu, urut sesuai tabel fitur Bu Arum: Data Pegawai & Organisasi, Analisis Jabatan, Analisis Beban Kerja, **Jadwal & Shift**, **Kehadiran, Cuti & Lembur**, Dokumen & Kompetensi, **Dasbor Ketenagaan**. Komponen baru: `ScheduleIndex`, `AttendanceIndex` (+ trait `ManagesLeaveRequests`, `ManagesOvertimeRequests`), `HrDashboardIndex`. Cetak dan ekspor di `SimHrController`.
- **Hak akses per menu** (mengikuti izin 17-4):
  - Jadwal & Shift: Bagian SDM dan Kepala Unit menyusun; Pegawai membaca.
  - Kehadiran, Cuti & Lembur: Pegawai mengajukan cuti/lembur (memilih nama pegawai fiktif); Kepala Unit memutuskan; Bagian SDM mengoreksi presensi dan meneruskan rekap lembur.
  - Dasbor Ketenagaan: Pimpinan, Bagian SDM, Kepala Unit.
  - Pimpinan tidak membuka jadwal dan kehadiran (hanya dasbor, plus Analisis Jabatan & ABK dari 17-3). Dosen membaca semuanya tanpa tombol ubah. Jendela formulir hanya dirender untuk peran yang berhak.
- **Jadwal & Shift** (tafsiran):
  1. Tab **Jadwal dinas**: grid jenis shift × 7 hari untuk **satu unit** per minggu (Senin–Minggu). Tiap sel menampilkan chip jumlah sah ÷ kebutuhan per profesi, penugasan dengan chip benturan beserta penjelasannya, tombol *Ganti*/*Hapus*, dan tombol *Tugaskan*. *Tugaskan* hanya muncul untuk hari ini dan sesudahnya.
  2. Tab **Daftar kekosongan**: bisa "Semua unit". Berisi shift yang kurang petugas sah, penugasan yang perlu pengganti (dengan nomor cuti `CT-`), dan penugasan berbenturan, masing-masing dengan tombol *Ganti* dan *Tugaskan*.
  3. Tab **Kebutuhan shift**: daftar kebutuhan per unit, shift, dan profesi beserta kompetensi wajibnya.
  4. Jendela **Tugaskan** hanya menawarkan pegawai aktif yang profesinya dibutuhkan shift itu. Yang tanpa benturan ditaruh paling atas, sedangkan yang berbenturan diberi keterangan. Action tetap menolak penugasan yang berbenturan, dengan pesan B-1 sampai B-4.
  5. Jendela **Tunjuk pengganti** memakai daftar calon dari 17-4, dengan keterangan "tidak bertugas hari itu" atau "sudah bertugas shift lain".
  6. Penjelasan kode benturan B-1 sampai B-4 bisa dibuka-tutup di bawah grid. Ini tambahan agar mahasiswa paham arti chip.
  7. Cetak **jadwal dinas** per unit per minggu memuat tanda benturan dan baris "Kurang n …", dengan tanda tangan Kepala Unit dan Bagian SDM. Cetak **daftar kekosongan** bisa per unit atau semua unit.
- **Kehadiran, Cuti & Lembur** (tafsiran):
  1. Tab **Kehadiran**:
     - rentang bawaan 7 hari terakhir, paling panjang 31 hari, 25 baris per halaman;
     - saringan status termasuk "perlu tindak lanjut" (presensi tidak lengkap dan tidak hadir);
     - *Koreksi* mengubah presensi yang ada, *Catat manual* mengisi shift tanpa presensi; keduanya wajib beralasan, dan nilai mesin tetap tersimpan.
  2. Tab **Cuti** dan **Lembur**: saringan unit, nama, dan status. Jendela *Setujui cuti* menampilkan sisa cuti tahunan dan daftar penugasan yang akan menjadi "perlu pengganti". Jendela *Setujui lembur* menampilkan jam × tarif per jam. Formulir *Ajukan* menampilkan sisa cuti pegawai yang dipilih.
  3. Tab **Rekap & teruskan ke keuangan** per bulan:
     - rekap per pegawai (jadwal, hadir, terlambat, pulang cepat, presensi tidak lengkap, tidak hadir, hari cuti, jam & biaya lembur), daftar cuti, dan daftar lembur;
     - rincian lembur disetujui yang belum direkap, per pusat biaya dan pegawai, dengan tombol **Teruskan ke keuangan** (`RLB-`);
     - daftar rekap yang sudah diteruskan.
  4. **Rekap hadir hanya menghitung shift yang sudah selesai**, sama dengan dasbor. Shift yang sedang berjalan atau belum mulai tidak dihitung, dan baris cuti tidak dihitung sebagai jadwal.
  5. **Bukti rekap lembur `RLB-`** (cetak, tambahan): rincian per pusat biaya → pegawai → nomor lembur, dengan tanda tangan Bagian SDM (yang meneruskan) dan Bagian Keuangan (yang menerima). Alasannya: aliran U-05A → U-05B perlu bukti serah terima, sama seperti bukti serah terima logistik.
- **Satu sumber angka**: rekap hadir/cuti/lembur dan laporan SDM per periode dibangun `App\Simulation\Hr\HrReports` memakai `FinanceReportTable`/`FinanceReportSection` (kini dengan awalan nama berkas). Hasilnya layar = cetak = ekspor `.xlsx`/`.csv`, dan semuanya memuat label simulasi.
- **Dasbor Ketenagaan**:
  - empat angka utama (pegawai aktif, kekurangan tenaga dari ABK final, hari cuti disetujui, persen hadir);
  - empat ubin dokumen yang menaut ke saringan Dokumen & Kompetensi bila peran boleh membukanya;
  - grafik pegawai aktif per unit dan kartu kebutuhan vs tersedia;
  - laporan SDM per periode. Bagian berkolom sedikit ditampilkan berpasangan.
- **Lembar biaya U-05B**: tombol **Tarik lembur disetujui (U-05A)**. Aturannya:
  - hanya satu baris lembur per lembar;
  - pusat biaya dan bulan harus dipilih dulu;
  - nilainya mengikuti jumlah semua rekap `RLB-` pusat biaya itu pada bulan itu dan tidak bisa diketik, dengan keterangan nomor rekap, jumlah lembur, dan jam;
  - bila belum ada rekap, muncul pesan dan baris tidak ditambahkan.
- **Detail pegawai**: bagian *Jadwal dinas 14 hari ke depan* dan *Cuti & lembur* (5 terakhir masing-masing + sisa cuti tahunan) menggantikan keterangan sementara 17-3.
- **Kunci jawaban U-05A** (`App\Grading\HrAnswerChecks`, dipanggil `AnswerKey`). Tanggal "hari ke-n" dihitung dari tanggal muat ruang simulasi. Delapan baris:
  1. lembar ABK perekam medis final (kebutuhan 5, tersedia 3, selisih −2);
  2. uraian jabatan Perekam Medis Pelaksana disetujui Pimpinan;
  3. bukti praktik cuti `CT-0003` (PGW-014): disetujui dan kedua shift sudah diganti;
  4. kekosongan Malam IGD hari ke-2 terisi pegawai sah;
  5. jebakan `expired_license`: tidak ada lagi shift PGW-017 yang berbenturan B-4 sejak tanggal muat;
  6. jebakan `leave_conflict`: shift PGW-018 hari ke-6 diganti atau dihapus;
  7. presensi tidak lengkap hari ke-−2 dikoreksi;
  8. rekap lembur bulan lalu diteruskan (Rp425.000, PB-04).

  Yang belum dikerjakan ditandai "belum dikerjakan", termasuk kekosongan yang tanggalnya sudah lewat. Jumlah rekap lembur yang berbeda ditandai "periksa manual", karena lembur baru yang sah boleh ikut direkap.
- **Hasil kerja**: empat kartu U-05A: Uraian jabatan disetujui, Lembar ABK final, Cuti/lembur diputuskan (gabungan keputusan cuti dan lembur, disetujui maupun ditolak), dan Rekap lembur diteruskan.
- **Uji**: `tests/Feature/Ui/HrSchedulePagesTest.php` (7 uji) mencakup:
  - menu dan hak akses per peran;
  - grid jadwal, kekosongan, tugaskan/ganti/hapus;
  - bukti praktik cuti → perlu pengganti → diganti;
  - koreksi dan catat manual presensi;
  - lembur → `RLB-` → tarik di lembar biaya;
  - dasbor, laporan, detail pegawai, dan hasil kerja;
  - kunci jawaban;
  - cetak dan ekspor dengan label simulasi.
- **Cek tampilan** di browser (1366 px): grid jadwal, tabel cuti/lembur, dan tabel kekosongan pas tanpa gulir menyamping. Tombol Setujui/Tolak disusun bertumpuk agar muat.

## Keputusan (dijawab user 28 Des 2026)

1. **Rumus ABK:** ✅ pola ABK Kes (SBK, FTP, STP); kasus latihan = 5 orang, kurang 2.
2. **Pegawai yang dimainkan:** ✅ dipilih di formulir saat mengajukan.
3. **Persetujuan cuti & lembur:** ✅ Kepala Unit saja.
4. **Persetujuan uraian jabatan:** ✅ Pimpinan.
