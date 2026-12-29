# AGENT.md — SILAKES (Sistem Informasi Laboratorium Administrasi Kesehatan)

> Panduan kerja untuk Claude/agen AI yang akan membangun web ini.
> Baca seluruh file ini sebelum menulis kode. Bila ada konflik, urutan prioritasnya: instruksi user > AGENT.md > kebiasaan umum.

## 0. Status proyek

- **Tahap saat ini: TAHAP 1 SELESAI (25 Des 2026), TAHAP 2 SELESAI (29 Des 2026) + Modul Cara Pakai Tahap 2. TAHAP 3 DIMULAI 29 Des 2026** (rencana di bullet "Tahap 3" di bawah). U-04 & mutu lab tetap ditunda. Tetap kerjakan step by step: rancangan → backend → frontend, commit & push per sub-langkah.
- **Progres per 25 Des 2026** (Tahap 1 100%, keseluruhan ±50%). Nama langkah mengikuti judul commit ("Langkah 2h-3: …"):
  | §10 Tahap 1 | Status | Langkah |
  |---|---|---|
  | 1 Fondasi | ✅ | 1, F |
  | 2 Data induk akademik | ✅ pengguna + impor Excel; /admin/data-induk (unit, MK + CPMK, semester, ruang dgn batas 2,5 m²/orang), dosen & laboran mode lihat | 1d, 2i-2 |
  | 3 Kelas, kelompok, wizard skenario, rubrik | ✅ wizard + rubrik; /dosen/kelas (tempel NIM, bagi otomatis; anggota dibekukan per workspace di `sim_workspace_members`), /admin/kelas (lihat), /dosen/rubrik (templat) | 2g, 2i-1, 2i-3 |
  | 4 Sesi, presensi, workspace, peran, paket data, arsip-reset, jejak | ✅ (booking ruang ✅ di langkah 11-1) | 2a, 11-1 |
  | 5 Data induk simulasi + tarif per periode | ✅ | 2h-1 |
  | 6 U-01, 7 U-02, 8 U-05B tagihan & kasir, 9 U-03 rekap/dasbor/laporan | ✅ (+ kartu pasien, tiket antrean, matriks hak akses, indeks kasus, lampiran RME) | 2b–2e, 2h |
  | 10 Pengumpulan, penilaian rubrik, rekap nilai | ✅ | 2f |
  | 11 Lab | ✅ jadwal & booking (bentrok + kapasitas), inventaris + QR & foto, kerusakan, pemeliharaan, peminjaman, checklist kesiapan/penutupan/K3, logbook otomatis saat sesi ditutup (+ manual, paraf, cetak Lampiran 3), laporan kegiatan bulan/semester | 11-1 – 11-4 |
  | 12 Beranda peran, halaman publik (/, /unit, /unit/{kode}, /jadwal, /tata-tertib), /admin/tampilan (unggah gambar per slot) | ✅ | F, 12-1, 12-2 |
- **Beranda publik hidup (26 Des 2026):** diorama 3D interaktif di hero (`resources/js/hero-scene.js`, Three.js, dimuat terpisah hanya di beranda bila ada WebGL; di HP/layar sentuh versi ringan tanpa bayangan, tidak bisa diseret, ketuk gedung 2× untuk membuka unit; hanya bila tanpa WebGL, mode hemat data, atau perangkat terlalu lambat (uji kelancaran ±2 detik, < 24 fps) tampil gambar `hero-beranda`; selama 3D dimuat tidak ada gambar yang muncul sekilas). Foto latar hero (`hero-foto`) tetap dipakai, efek muncul saat scroll (diputar ulang saat scroll naik-turun), angka berhitung, efek yang mengikuti scroll (hero memudar, gambar kartu bergeser, garis "Contoh alur" terisi dan langkah menyala), kartu miring mengikuti kursor (`resources/js/motion.js`, atribut `data-reveal`, `data-count-to`, `data-scroll-out`, `data-parallax-inner`, `data-scrub`, `data-tilt`, `data-parallax`). Semua menghormati `prefers-reduced-motion`. **Perbaikan 29 Des 2026:** efek scroll kini ada di semua halaman publik (Unit Praktik, detail unit, Jadwal Lab dgn `wire:ignore.self` agar tidak hilang saat ganti minggu, Tata Tertib dgn menu isi yang mengikuti `data-scrollspy` + garis waktu `data-scrub="track"`), dan bila "kurangi gerakan" aktif (mis. Efek animasi Windows dimatikan, penyebab efek tak terasa di laptop user) halaman memakai **mode lembut** `.motion-soft`: konten memudar masuk, garis langkah & menu isi tetap mengikuti, tanpa geser/blur/paralaks/miring; `main` diberi `overflow-x-clip`. **Aman untuk `wire:navigate` dan tombol Back** (perbaikan 26 Des 2026): Livewire mengganti atribut `<html>` dan menyimpan salinan halaman, jadi `app.js` memasang ulang kelas `.js`/`.motion-ok` dan mengembalikan diorama ke keadaan awal sebelum salinan disimpan; jangan memakai atribut `data-*` sebagai penanda "sudah dipasang" (pakai variabel/`WeakSet`).
- **Manual book (`docs/manual`) tidak lagi diperbarui per langkah** (keputusan user 26 Des 2026): diperbarui sekaligus di akhir. Tetap catat perubahan penting di §0 ini agar mudah dirangkum nanti.
- **Tahap 2 dimulai 28 Des 2026** (dosen belum membalas soal Tahap 1; gambar/logo menyusul lewat /admin/tampilan). Urutan disetujui user: **Langkah 13** U-03 impor/validasi/kamus data → **14** demo pertukaran data (+ cek kepesertaan JKN tiruan) → U-05C logistik → U-05B lanjutan → U-05A SDM → U-06 Puskesmas → pantau sesi langsung → cadangan & pemulihan. Penomoran melanjutkan Tahap 1; sub-langkah: rancangan (`docs/erd/09-…` dst.) → backend → tampilan, commit & push per sub-langkah.
  | §10 Tahap 2 | Status | Langkah |
  |---|---|---|
  | U-03 impor, kamus data, validasi & koreksi | ✅ rancangan disepakati (`docs/erd/09-u03-impor-validasi.md`): data impor final jadi **pilihan sumber data** di Rekap & Indikator, Laporan, Data Sumber (tidak disalin ke `sim_visits`). **Backend selesai**: `sim_imports` + `sim_import_rows`, templat `VisitImportTemplate` (= kamus data), `ImportChecker` (7 jenis kesalahan), `ImportFileReader`/`Writer` (nomor baris = baris Excel, label simulasi di baris 1), `PracticeFiles` (dasar 20 baris & lengkap 30 baris + kunci jawaban), 7 action di `app/Actions/Simulation/Imports`, izin `import_data` (Operator Data) & `verify_import` (Analis). **Tampilan selesai**: menu U-03 "Impor & Validasi" (`sim-data/impor`: daftar + unggah; `sim-data/impor/{id}`: pemeriksaan awal, tab gagal/semua/dikoreksi & dibuang, jendela koreksi dengan sel salah ditandai, buang/kembalikan, periksa ulang, finalisasi Analis, hapus) dan "Kamus Data" (`sim-data/kamus`, enam butir teks Bu Arum + jenis kesalahan), unduhan templat/berkas latihan & **daftar kesalahan per baris** (.xlsx, kolom `initial_errors` menyimpan kesalahan awal). Pimpinan hanya melihat jumlah. Catatan Livewire: jangan beri nama method `upload` (bentrok dengan `$wire.upload`). **Sumber data selesai (13-4)**: saringan "Sumber data" (`?sumber=`) di Rekap & Indikator dan Data Sumber (hanya impor final; Dasbor tetap transaksi aplikasi), penghitung `ImportStats` (Kunjungan per unit/penjamin/jenis kelamin, Waktu tunggu, 10 besar diagnosis; BOR/Pendapatan/Kelengkapan RME ditolak), sumber tercatat di laporan/cetak/ekspor (`filters.source`, tanpa migrasi), **Ekspor data** di Data Sumber (`sim-data/sumber/ekspor/{format}`, bukan untuk Pimpinan), tombol "Olah di Rekap & Indikator" setelah impor final, kunci jawaban U-03 di lembar penilaian (`expected_results['U-03']` + `PracticeFiles::answerKey`). Uji penerimaan: total rekap = laporan final = baris ekspor data, juga dengan saringan unit/penjamin. Berikutnya Langkah 14 demo pertukaran data | 13-1 – 13-4 |
  | U-03 demo pertukaran data + cek kepesertaan JKN tiruan | ✅ rancangan (`docs/erd/10-u03-pertukaran-data.md`): pemetaan pasien/kunjungan/diagnosis (pola FHIR disederhanakan, sistem `urn:silakes:…`), penerima tiruan `MockExchangeReceiver` (aturan P-1/P-2/K-1/K-2/D-1/D-2, semua-atau-tidak, ID `TIRUAN-…`, tanpa HTTP keluar; sandbox SATUSEHAT tidak dibangun), `sim_exchange_logs` (log hanya bertambah), menu U-03 "Pertukaran Data". Keputusan user: hanya Operator Data yang mengirim (izin baru `exchange_data`), Analis/dosen melihat, Pimpinan hanya jumlah; cek kepesertaan JKN di Pendaftaran **tambahan** untuk jebakan `SIM-000012`, hanya peringatan; bagian "Contoh pesan" bisa dibuka-tutup (tambahan). **Backend selesai (14-2)**: `sim_exchange_logs` + `SimExchangeLog`, enum `ExchangeType`/`ExchangeStatus`, `App\Simulation\Exchange` (`VisitMessageMapper`, antarmuka `ExchangeReceiver` → `MockExchangeReceiver`, di-bind di AppServiceProvider), action `SendVisitData` (kunci baris, hanya kunjungan Selesai, sekali terkirim) & `CheckJknEligibility` (izin `register_visit`), kartu tidak aktif di `payload.mock_services.jkn_inactive`. **Tampilan selesai (14-3)**: menu U-03 "Pertukaran Data" (`sim-data/pertukaran`: kartu terkirim/gagal/belum dikirim/cek kepesertaan, tab Kunjungan dengan status diagnosis & status kirim, tab Log + ekspor .xlsx/.csv; `sim-data/pertukaran/{id}`: pemetaan tiga bagian dgn isian kosong ditandai, Contoh pesan buka-tutup, tombol Kirim, hasil per bagian, riwayat, Cetak/PDF), Pimpinan hanya kartu jumlah, Petugas Loket tidak bisa membuka; tombol **Cek kepesertaan (tiruan)** di Pendaftaran saat penjamin JKN (peringatan, tidak memblokir); kunci jawaban `inactive_jkn` + keterangan sudah/belum dicek; Hasil kerja "Data terkirim (U-03)". Berikutnya U-05C logistik | 14-1 – 14-3 |
  | U-05C logistik | ✅ rancangan disepakati (`docs/erd/11-u05c-logistik.md`): 8 menu sesuai tabel Bu Arum, kartu stok (ledger `sim_stock_movements`) sebagai sumber saldo, bets + FEFO/FIFO, lokasi gudang/unit/karantina, penerimaan hanya dari pesanan (stok = jumlah lolos), permintaan → setujui → kirim (dalam perjalanan) → terima, pemakaian di unit, opname dgn alasan + persetujuan, tahan → retur/pemusnahan, dasbor + laporan bulanan. Keputusan user: **dua peran gudang** (`pharmacy_warehouse`, `general_warehouse`) + `requesting_unit`, `procurement`, `approver`; rumus kebutuhan = max(konsumsi bulan lalu, usulan unit) + stok minimum − saldo (min. 0); semua persetujuan oleh **Pemberi Persetujuan**. Tambahan: area karantina, pemberitahuan penarikan tiruan, tutup pesanan. **Backend inti selesai (15-2)**: 12 tabel logistik inti, `StockLedger` (satu-satunya jalan mengubah saldo; kartu stok + `balance_after`, FEFO lalu FIFO, kedaluwarsa & karantina dilewati, dalam perjalanan), action `SaveSupplier`/`SaveItem`/`ReceiveGoods`/`RequestStock`/`DecideStockRequest`/`CancelStockRequest`/`ShipStock`/`ReceiveStockTransfer`/`RecordStockUsage`, paket data `RsuLogisticsData` (saldo awal dihitung mundur dari riwayat 34 hari, `PO-0001`/`PO-0002`, jebakan `expired_batch` & `recalled_batch`, `expected_results['U-05C']`), test bukti praktik 90/35. Aturan kecil tambahan tercatat di rancangan 11 (*Catatan pembangunan 15-2*). **Tampilan inti selesai (15-3)**: grup menu "Logistik (U-05C)" — Data Barang & Pemasok (tab barang/pemasok/lokasi, ubah sesuai gudang), Stok (saldo per lokasi & bets, peringatan di bawah minimum/kosong/kedaluwarsa ≤ 90 hari/bets kedaluwarsa, dalam perjalanan) + Kartu Stok, Penerimaan (terima per pesanan, isian satuan kemasan, banyak bets), Permintaan & Distribusi (ajukan → setujui/tolak → kirim FEFO → terima, batalkan, pemakaian di unit); cetak kartu stok, bukti penerimaan + sisa pesanan, bukti serah terima (`SimLogisticsController`); modal hanya dirender untuk peran yang berhak. **Backend lanjutan selesai (15-4)**: usulan unit → rencana kebutuhan (`ProcurementPlanner`, saldo = stok layak, konsumsi = bulan kalender sebelumnya, alasan wajib bila beda dari rumus) → persetujuan → pesanan per pemasok + gudang dari rencana yang disetujui → tutup pesanan; stok opname (saldo dibekukan, alasan selisih, koreksi lewat kartu stok setelah disetujui); tahan ke karantina → retur (`RTR-`) atau pemusnahan dengan persetujuan (`MUS-`); `InventoryReport` (laporan bulanan & angka dasbor dari kartu stok); izin `view_inventory_dashboard` (Pimpinan ikut). Tafsiran tercatat di rancangan 11 (*Catatan pembangunan 15-4*). **Tampilan lanjutan selesai (15-5)**: 8 menu urut sesuai tabel Bu Arum — Perencanaan & Pengadaan (`logistik/pengadaan`: usulan unit, rencana kebutuhan dgn petunjuk rumus per baris + alasan wajib, ajukan/setujui/tolak, usulan pesanan per pemasok + gudang, tutup pesanan), Stok Opname (`logistik/opname`: mulai per lokasi, hitung fisik + alasan selisih, setujui → koreksi kartu stok), Retur & Penarikan (`logistik/retur`: pemberitahuan penarikan tiruan + bets kedaluwarsa yang belum ditahan, tahan ke karantina, retur `RTR-`, pemusnahan `MUS-` dgn persetujuan), Dasbor Persediaan (`logistik/dasbor`, Pimpinan hanya ini: masuk/keluar, saldo per gudang, peringatan, distribusi per unit, laporan bulanan cetak/.xlsx/.csv); cetak usulan kebutuhan, surat pesanan, berita acara opname, daftar stok tertahan, bukti retur/pemusnahan; kunci jawaban U-05C di lembar penilaian (penerimaan 100, distribusi 30, saldo 90/35, dua jebakan bets, barang di bawah minimum); Hasil kerja 3 kartu U-05C. Tambahan tampilan tercatat di rancangan 11 (*Catatan pembangunan 15-5*). Berikutnya **U-05B lanjutan** (Langkah 16) | 15-1 – 15-5 |
  | U-05B lanjutan | ✅ rancangan disetujui (`docs/erd/12-u05b-keuangan-lanjutan.md`) dicocokkan dgn 7 fitur Bu Arum: menu baru Akun, Pusat Biaya & Tarif · Rencana Anggaran (pagu, komitmen pesanan, realisasi, sisa; pesanan logistik dibebankan otomatis lewat pusat biaya gudang + akun belanja barang) · Belanja & Utang Pemasok (pencocokan tiga arah C-1–C-3, persetujuan, bukti kas keluar `BKK-`, utang & jatuh tempo) · Biaya Layanan & Unit (lembar biaya: langsung + alokasi biaya bersama ÷ volume vs tarif; tarik pemakaian logistik) · Rekonsiliasi & Laporan (R-1–R-6, saldo per kunjungan, berita `REK-`); Tagihan layanan dilengkapi komponen per jenis layanan, koreksi rincian `KTG-`, daftar piutang. Keputusan user 28 Des 2026: komponen = **per jenis layanan**; petugas unit = **Unit Pemakai**; realisasi = **saat dibayar**; tagihan pemasok = **tagihan tiruan di aplikasi** (jebakan harga `invoice_price_mismatch`) + jebakan `duplicate_payment` (SIM-000014). Pemberi Persetujuan juga boleh menyetujui koreksi pembayaran. Rancangan disetujui user. **Backend inti selesai (16-2)**: 7 tabel (`sim_accounts`, `sim_cost_centers`, `sim_budgets` + lines, `sim_supplier_invoices` + lines, `sim_supplier_payments`) + kolom pemasangan di jenis layanan/barang/lokasi stok; izin `view_finance`, `manage_finance_setup`, `propose_budget`, `manage_supplier_invoices`, `approve_finance`; action di `app/Actions/Simulation/Finance`; `BudgetReport` (pagu/komitmen/realisasi/sisa, komitmen = tahun pesanan, realisasi = tahun bayar), `InvoiceMatcher` (C-1–C-3), `SupplierPayables`, `IncomingSupplierInvoices` (tagihan masuk tiruan dibaca dari paket); paket `RsuFinanceData` (16 akun, 12 pusat biaya, `ANG-0001`/`0002`, jebakan `invoice_price_mismatch`). Tafsiran tercatat di rancangan 12 (*Catatan pembangunan 16-2*). **Tampilan inti selesai (16-3)**: menu Keuangan urut tabel Bu Arum — Akun, Pusat Biaya & Tarif (`keuangan/akun`: tab akun, pusat biaya, pemasangan layanan/barang/lokasi, tarif berlaku + tautan ke Data Induk › Layanan & Tarif), Rencana Anggaran (`keuangan/anggaran`: ringkasan pagu/komitmen/realisasi/sisa dgn nomor asal, usulan → ajukan → setujui/tolak), Belanja & Utang Pemasok (`keuangan/belanja`: tagihan masuk tiruan, register + pencocokan C-1–C-3, utang & jatuh tempo, belanja dibayar; detail: kembalikan/ajukan/setujui/bayar `BKK-`); cetak usulan, ringkasan realisasi, bukti kas keluar, register/daftar utang (`SimFinanceController`); hanya peran `view_finance` + dosen (baca). Tafsiran tab Tarif & tambahan tampilan di rancangan 12 (*Catatan pembangunan 16-3*). **Backend lanjutan selesai (16-4)**: `sim_bill_adjustments` (koreksi rincian `KTG-`, diajukan Kasir → disetujui Pemberi Persetujuan, total = rincian + koreksi disetujui, kelebihan bayar ditandai), `BillComponents` (rincian per jenis layanan), `ReceivablesReport` (piutang pasien & penjamin + umur 0–30/31–60/>60), `sim_cost_sheets` + lines (`LBY-`: satu pusat biaya + jenis layanan + bulan, volume dari U-01 atau manual, baris pemakaian dari kartu stok U-05C, alokasi = biaya × dasar ÷ total dasar, tarif Umum dibekukan saat final), `ReconciliationChecker` R-1–R-6 + saldo per kunjungan (cakupan = kunjungan selesai dalam periode) & berita `sim_reconciliations` (`REK-`, catatan wajib bila ada temuan), `CashFlowSummary`; izin `request_bill_adjustment`, `manage_cost_sheets`, `manage_reconciliation`, `view_reconciliation`; status tagihan satu aturan `SimBill::settledStatus()` (memperbaiki status koreksi pembayaran Tahap 1); paket: riwayat SIM-000014 dibayar tunai dua kali (jebakan `duplicate_payment`, kunjungan riwayat jadi 6, kuitansi bulan itu mulai `KW-…-0003`), `cost_case` LAB-DL → Rp100.000 vs tarif Rp90.000. Nama indeks dibatasi 64 karakter (test penjaga). Tafsiran di rancangan 12 (*Catatan pembangunan 16-4*). **Tampilan lanjutan selesai (16-5)**: menu Biaya Layanan & Unit (`keuangan/biaya`: kasus latihan dari paket + *Susun dari kasus latihan*, lembar biaya dgn hasil hitung langsung, tarik pemakaian kartu stok, volume U-01/manual, finalisasi, cetak) dan Rekonsiliasi & Laporan (`keuangan/rekonsiliasi`: tab Rekonsiliasi R-1–R-6 + saldo per kunjungan + berita `REK-`, Realisasi anggaran, Kas, Piutang, Biaya per layanan; cetak + ekspor .xlsx/.csv dari satu sumber `FinanceReports`, Kasir tanpa tab realisasi & biaya); Tagihan & Kasir: rincian per jenis layanan + subtotal, kartu koreksi rincian `KTG-` (Kasir ajukan → Pemberi Persetujuan setujui/tolak), kelebihan bayar, tab Koreksi rincian & Piutang (+ cetak); kunci jawaban U-05B (jebakan harga tagihan pemasok, TATS-0092 dibayar, lembar biaya Rp100.000, jebakan pembayaran ganda) + 5 kartu Hasil kerja U-05B. Tambahan tampilan di rancangan 12 (*Catatan pembangunan 16-5*). Berikutnya **U-05A SDM** (Langkah 17) | 16-1 – 16-5 |
  | U-05A SDM | ✅ rancangan disetujui (`docs/erd/13-u05a-sdm.md`) dicocokkan dgn 7 fitur Bu Arum: Data Pegawai & Organisasi (pegawai Tahap 1 dilengkapi pusat biaya + tarif lembur fiktif, tab organisasi) · Analisis Jabatan (uraian jabatan 6 bagian + tanggal berlaku, versi, persetujuan) · Analisis Beban Kerja (lembar `ABK-`: asumsi WKT, kegiatan pokok volume × norma waktu, tugas penunjang, kebutuhan vs pegawai aktif, selisih, usulan) · Jadwal & Shift (kebutuhan shift per unit + kompetensi wajib, benturan B-1–B-4, daftar kekosongan, pengganti; cuti disetujui → shift "perlu pengganti") · Kehadiran, Cuti & Lembur (presensi tiruan dicocokkan dgn jadwal, koreksi beralasan, cuti `CT-`/lembur `LB-`, rekap lembur `RLB-` diteruskan ke keuangan → tombol tarik di lembar biaya U-05B) · Dokumen & Kompetensi (register, verifikasi, dokumen wajib per profesi, pengingat ≤ 90 hari) · Dasbor Ketenagaan (laporan SDM per periode). Peran baru `hr_officer` (Bagian SDM), `unit_head` (Kepala Unit), `employee` (Pegawai) + Pimpinan. Keputusan user 28 Des 2026: rumus ABK = **pola ABK Kes** (SBK = WKT ÷ norma, FTP, STP = 1 ÷ (1 − FTP), kebutuhan = Σ volume/SBK × STP; kasus latihan perekam medis = **5 orang, tersedia 3, kurang 2**); pegawai fiktif **dipilih di formulir**; cuti & lembur disetujui **Kepala Unit**; uraian jabatan disetujui **Pimpinan**. Jebakan `expired_license` & `leave_conflict`. **Backend inti selesai (17-2)**: kolom `sim_employees.sim_cost_center_id` + `overtime_rate`, tabel `sim_employee_documents`, `sim_job_descriptions` (`UJ-`, berversi), `sim_workload_analyses` + activities (`ABK-`); peran `hr_officer` & `unit_head` (Pegawai menyusul di 17-4), izin `view_hr`, `manage_employees`, `manage_job_descriptions`, `approve_job_descriptions` (Pimpinan), `manage_workload`; action di `app/Actions/Simulation/Hr`, layanan di `app/Simulation/Hr` (`HrSettings`, `EmployeeDocuments`, `JobDescriptionVersions`, `WorkloadCalculator`, `WorkloadCase`, `StaffCounter`, `HrDataCopier`); paket `RsuHrData` (28 pegawai, 93 dokumen relatif tanggal muat, `UJ-0001` Perawat Pelaksana IGD, kasus ABK = 5 orang vs 3 aktif). Perbaikan: pilihan dokter di Pendaftaran hanya profesi "Dokter…" yang aktif. Tafsiran di rancangan 13 (*Catatan pembangunan 17-2*). **Tampilan inti selesai (17-3)**: grup menu "SDM (U-05A)" — Data Pegawai & Organisasi (`sdm/pegawai`: tab pegawai + organisasi, tambah/ubah, detail pegawai dgn dokumen & uraian jabatan berlaku, cetak per unit), Analisis Jabatan (`sdm/jabatan`: enam bagian + tanggal berlaku, ajukan → Pimpinan setujui/tolak, versi baru, cetak), Analisis Beban Kerja (`sdm/beban-kerja`: kasus latihan tanpa jawaban + *Susun dari kasus latihan*, hasil hitung langsung SBK/FTP/STP/kebutuhan/tersedia/selisih/usulan, finalisasi, cetak), Dokumen & Kompetensi (`sdm/dokumen`: register, pengingat, menunggu verifikasi, wajib belum ada, catat pengganti, verifikasi/tolak, cetak); izin baru `view_hr_planning` (Pimpinan hanya Jabatan & ABK, Kepala Unit membaca Pegawai & Dokumen); Data Induk › Pegawai menautkan ke menu SDM; helper `angka()`. Tafsiran di rancangan 13 (*Catatan pembangunan 17-3*). **Backend lanjutan selesai (17-4)**: 7 tabel (`sim_shift_types`, `sim_shift_requirements`, `sim_shifts` dgn pengganti & cuti, `sim_employee_attendances` dgn nilai asli, `sim_leave_requests` `CT-`, `sim_overtime_requests` `LB-`, `sim_overtime_recaps` `RLB-`); peran `employee` (Pegawai) + 7 izin (`view_schedule`, `manage_schedule` Bagian SDM & Kepala Unit, `view_attendance`, `manage_attendance` Bagian SDM, `request_leave` Pegawai, `approve_leave` Kepala Unit, `view_hr_dashboard` + Pimpinan); `ScheduleBoard` (B-1–B-4, daftar kekosongan, calon pengganti), `AttendanceBook` (tepat waktu/terlambat/pulang cepat/presensi tidak lengkap/tidak hadir/cuti), `LeaveBalance`, `OvertimeRecapBuilder`, `HrDashboard`; action tugaskan/hapus/ganti shift, ajukan & putuskan cuti/lembur (cuti disetujui → shift perlu pengganti), koreksi & catat manual kehadiran, teruskan rekap lembur; lembar biaya U-05B kini bisa **tarik lembur** (`CostSheetSources::overtime`, jumlah semua `RLB-` per pusat biaya + bulan); paket: jadwal 4 minggu (307 penugasan, Malam IGD hari ke-2 kurang 1 perawat), `CT-0003` menunggu (2 shift), jebakan `leave_conflict` (PGW-018), presensi mesin dgn pengecualian, lembur bulan lalu 7,5 jam Rp425.000 (PB-04). Tafsiran di rancangan 13 (*Catatan pembangunan 17-4*). **Tampilan lanjutan selesai (17-5)**: menu SDM lengkap 7 urut tabel Bu Arum — Jadwal & Shift (`sdm/jadwal`: grid shift × 7 hari per unit dgn chip sah/kebutuhan + benturan B-1–B-4, tab daftar kekosongan semua unit, tab kebutuhan shift, tugaskan/tunjuk pengganti/hapus oleh Bagian SDM & Kepala Unit, cetak jadwal dinas & daftar kekosongan), Kehadiran, Cuti & Lembur (`sdm/kehadiran`: tab kehadiran 7 hari bawaan maks. 31 + koreksi/catat manual beralasan, tab cuti & lembur dgn ajukan (Pegawai) → setujui/tolak (Kepala Unit) + sisa cuti + daftar shift yg jadi perlu pengganti, tab rekap per bulan + **Teruskan ke keuangan** `RLB-`, cetak rekap + bukti rekap lembur, ekspor .xlsx/.csv), Dasbor Ketenagaan (`sdm/dasbor`: angka utama, ubin dokumen, grafik per unit, kebutuhan vs tersedia, laporan SDM per periode cetak + ekspor); angka layar = cetak = ekspor lewat `HrReports` (pakai `FinanceReportTable`); rekap hadir hanya shift yg sudah selesai; detail pegawai kini memuat jadwal 14 hari + cuti/lembur + sisa cuti; lembar biaya U-05B: tombol **Tarik lembur disetujui (U-05A)**; kunci jawaban U-05A 8 baris (`HrAnswerChecks`: ABK 5/3/−2, uraian jabatan disetujui, CT-0003 + 2 pengganti, kekosongan hari ke-2, jebakan SIP & cuti, koreksi presensi, rekap Rp425.000) + 4 kartu Hasil kerja U-05A. Tafsiran di rancangan 13 (*Catatan pembangunan 17-5*). Berikutnya **U-06 Puskesmas** (Langkah 18) | 17-1 – 17-5 |
  | U-06 Puskesmas & program kesehatan | ✅ rancangan disetujui (`docs/erd/14-u06-puskesmas.md`) dicocokkan dgn 7 fitur Bu Arum + bukti praktik (Desa A 45/50 = 90%, Desa B 33/50 = 66%, gabungan 78/100 = 78% vs target 85%, RTL Desa B) + aliran U-06 → U-03 + uji penerimaan (telusuri kegiatan rencana → laporan; cakupan dihitung ulang per sasaran/wilayah/periode). Menu "Puskesmas (U-06)": Profil Fasilitas & Wilayah (wilayah, jejaring, tabel sasaran) · Pendaftaran & Pelayanan Dasar (register kunjungan & rujukan + *Catat ke program*) · Profil Program & Indikator (kamus indikator) · Perencanaan Kegiatan (RUK `RUK-` → RPK `RPK-` + kalender) · Pencatatan Kegiatan & Sasaran (`KGT-`, peserta ber-pengenal `SAS-`, kunjungan vs orang) · Pelaporan & Profil Puskesmas (laporan bulanan draf → final, pemeriksaan V-1–V-5, profil ringkas) · Evaluasi & Tindak Lanjut (`EVL-` per indikator + bulan, lokakarya mini, RTL `RTL-`). Cakupan = orang berbeda dilayani ÷ penyebut, desa = domisili sasaran, gabungan Σ/Σ. Keputusan user 29 Des 2026: **paket terpisah "Puskesmas Sukamaju"** (satu ruang = satu fasilitas, menu khusus RS disembunyikan); **pakai ulang Pendaftaran/Antrean U-01** (petugas boleh bidan/perawat/dokter gigi); **Kepala Puskesmas menyetujui RUK & RPK** (laporan difinalkan Pengelola Data, evaluasi oleh PJ Program); **sumber penyebut dipilih per indikator**. Peran `puskesmas_officer`, `program_pic`, `data_manager`, `puskesmas_head`. Jebakan `duplicate_target` (penyebut Desa B 51) & `double_visit` (46 kunjungan, 45 orang). **Backend inti selesai (18-2)**: kolom `sim_facilities.profile` + 10 tabel (`sim_regions`, `sim_network_units`, `sim_target_estimates`, `sim_program_targets`, `sim_programs`, `sim_program_indicators`, `sim_activity_plans` + lines, `sim_program_activities`, `sim_activity_participants`; rencana/kegiatan sudah dibuat karena paket memuat kegiatan bulan lalu, tindakannya di 18-4); 4 peran + izin `view_puskesmas`, `manage_puskesmas_profile`, `register_targets`, `manage_programs`; layanan `app/Simulation/Puskesmas` (`CoverageCalculator`: orang berbeda dilayani ÷ penyebut, desa = domisili, gabungan Σ/Σ, hanya sasaran aktif; `TargetDuplicates` V-3; `PuskesmasSettings`; `PuskesmasDataCopier`); 9 action di `app/Actions/Simulation/Puskesmas` (profil, desa, jejaring, tabel sasaran, sasaran + nonaktif/aktif kembali dgn pindah riwayat ganda, program, indikator), semua ditolak di ruang RS; ruang Puskesmas: menu khusus RS disembunyikan (`SimNavigation` per jenis fasilitas; Tagihan & Kasir tetap), logo/gedung per fasilitas (`logo-puskesmas-simulasi`, `fasilitas-puskesmas`), petugas pemeriksa bidan/perawat lewat `examiner_professions` (`Examiners`); paket `PuskesmasSukamajuDataset` (tanggal relatif tanggal muat; 101 sasaran `SAS-`, `RUK-0001`/`RPK-0001`, 6 kegiatan bulan lalu, 6 kunjungan riwayat + 1 rujukan). Tafsiran di rancangan 14 (*Catatan pembangunan 18-2*). **Tampilan inti selesai (18-3)**: grup menu "Puskesmas (U-06)" (hanya ruang Puskesmas) — Profil Fasilitas & Wilayah (`puskesmas/profil`: identitas, wilayah & jejaring, tabel sasaran per tahun berdampingan dgn jumlah terdaftar; formulir Pengelola Data; cetak profil wilayah & tabel sasaran), Pendaftaran & Pelayanan Dasar (`puskesmas/pelayanan`: register kunjungan + rujukan keluar, tanda sasaran program, **Catat ke program** = `RecordVisitToProgram` → kegiatan dalam gedung otomatis, izin baru `record_program_activities`; cetak), Profil Program & Indikator (`puskesmas/program` + detail: profil + kamus indikator, formulir PJ Program; cetak), Pencatatan Kegiatan & Sasaran (`puskesmas/kegiatan`: register kegiatan per bulan kunjungan vs orang, register sasaran + panel calon ganda V-3 + nonaktif/aktif kembali; cetak); `PuskesmasAccess` (404 di ruang RS, dosen membaca), beranda ruang Puskesmas menampilkan sasaran & kegiatan program. Tafsiran di rancangan 14 (*Catatan pembangunan 18-3*). **Backend lanjutan selesai (18-4)**: 3 tabel (`sim_program_evaluations` `EVL-`, `sim_program_evaluation_lines`, `sim_follow_up_actions` `RTL-`); laporan bulanan = `sim_reports` jenis `program_coverage` (indikator & desa di `filters`, periode satu bulan, pemeriksaan V-1–V-5 dibekukan); izin `manage_activity_plans` & `manage_program_evaluations` (PJ Program), `approve_activity_plans` (Kepala Puskesmas), laporan lewat `manage_reports` (Pengelola Data); action RUK/RPK (satu per program per tahun, *Susun dari RUK disetujui* = satu baris per bulan tersisa, tanggal wajib sebelum diajukan, kembalikan beralasan), kegiatan & peserta (baris RPK disetujui, satu baris = satu kegiatan, centang banyak sasaran), evaluasi & RTL (desa di bawah target wajib kendala + RTL, angka dibekukan, status RTL tetap bisa diperbarui); layanan `ActivityCalendar`, `ProgramReportChecks` (V-1/V-2 blok, V-3–V-5 peringatan + catatan), `ProgramCoverageReport` (dipakai `ReportBuilder` U-03), `ProfileSummary`, `EvaluationSheet`, `ActivityTrace`; `ReportType::forFacility()` (BOR hanya RS, cakupan program hanya Puskesmas); kunci jawaban `PuskesmasAnswerChecks` (5 baris). Tafsiran di rancangan 14 (*Catatan pembangunan 18-4*). **Tampilan lanjutan selesai (18-5)**: menu U-06 lengkap 7 urut tabel Bu Arum — Perencanaan Kegiatan (`puskesmas/perencanaan`: tab RUK & RPK per program + tab kalender bulan berjalan; detail rencana dgn baris, ajukan, setujui/kembalikan oleh Kepala Puskesmas, *Susun RPK dari RUK*; cetak RUK/RPK & kalender), Pencatatan Kegiatan lanjutan (formulir *Catat kegiatan* dari baris RPK, detail kegiatan `puskesmas/kegiatan/{id}` dgn peserta dicentang dari register, peserta tanpa pengenal, panel **Telusuri** RUK → RPK → kegiatan → laporan → evaluasi), Pelaporan & Profil Puskesmas (`puskesmas/laporan`: laporan bulanan + V-1–V-5 → draf → final di halaman detail U-06 sendiri, tab profil ringkas + cetak/ekspor `PuskesmasReports`), Evaluasi & Tindak Lanjut (`puskesmas/evaluasi`: lembar per indikator + bulan, kendala per desa, lokakarya mini, RTL + status, finalisasi; cetak/ekspor); aliran ke U-03: Rekap & Indikator jenis cakupan program dgn saringan bulan/indikator/desa + pemeriksaan, Dasbor ruang Puskesmas mengganti BOR/tempat tidur dgn cakupan program, laporan/cetak/ekspor memuat V-1–V-5 + tanda tangan Kepala Puskesmas; PJ Program dapat `view_reports`; 4 kartu Hasil kerja U-06; perbaikan paket: tahun RUK/RPK = tahun "bulan lalu" (aman dimuat Januari/akhir Desember). Tafsiran di rancangan 14 (*Catatan pembangunan 18-5*). Berikutnya **Langkah 19 pantau sesi langsung** | 18-1 – 18-5 |
  | Pantau sesi langsung | ✅ rancangan (`docs/erd/15-pantau-sesi.md`, keputusan rekomendasi otomatis): halaman dosen `/dosen/sesi/{session}/pantau` + menu **Pantau Sesi**, polling 10 detik (bisa dijeda), angka utama, progres per langkah, kartu per kelompok (hadir, peran, langkah, tindakan terakhir, tanda perlu perhatian: diam 15+ menit / belum hadir / belum berperan), hasil kerja per kelompok (`WorkSummary::OUTPUTS`), aliran aktivitas, **catatan observasi** dosen (`session_observations`, tidak terlihat mahasiswa, tampil di lembar penilaian) + cetak daftar hadir & observasi (dasar deck hal. 16 & Panduan Bab VI 6.2). **Backend selesai (19-2)**: `session_observations` + indeks `activity_log (log_name, created_at)`, layanan `App\Practicum\SessionMonitor` (satu kueri jejak untuk semua ruang sesi; angka utama, progres per langkah, kartu kelompok dgn status `GroupProgressStatus` + tanda perhatian, hasil kerja via `WorkSummary::tally` = kartu lembar penilaian, aliran aktivitas, daftar hadir), action `RecordSessionObservation`/`DeleteSessionObservation`. **Tampilan selesai (19-3)**: menu dosen **Pantau Sesi** (`/dosen/pantau`: kartu sesi berjalan/siap + angka hadir/mengumpulkan/perlu perhatian, sesi ditutup 7 hari terakhir), halaman pantau (`MonitorIndex`, `SessionMonitorPage`: polling 10 detik bisa dijeda, hitung mundur di browser, kartu kelompok, progres per langkah, catatan observasi, hasil kerja per kelompok, aliran aktivitas + saringan `?kelompok=`), tombol **Pantau langsung** di halaman kelola sesi (tombol lama per ruang jadi "Buka ruang"), kartu observasi di lembar penilaian, cetak daftar hadir & observasi (`SessionMonitorController`). Tafsiran di rancangan 15 (*Catatan pembangunan 19-3*). Berikutnya **Langkah 20 cadangan & pemulihan** | 19-1 – 19-3 |
  | Cadangan & pemulihan | ✅ rancangan (`docs/erd/16-cadangan-pemulihan.md`, keputusan rekomendasi otomatis): **format cadangan sendiri** (zip: `manifest.json` + `database/{tabel}.jsonl` + `files/{disk}/…` + label simulasi), bukan spatie/laravel-backup (butuh `mysqldump`, tak bisa diuji-pulihkan dari aplikasi); **uji pemulihan pada ruang uji** = basis data SQLite terpisah, pemeriksaan K-1–K-6 (versi migrasi, checksum, jumlah baris, relasi, dokumen, ringkasan data praktik) → catatan uji (cetak); **pulihkan sesi praktik** per ruang simulasi hanya dari cadangan lulus uji, arsip dulu; pemulihan penuh hanya `silakes:restore --force`; jadwal harian 01.00, simpan 14 terjadwal; menu Kepala Lab **Cadangan & Pemulihan**. **Backend selesai (20-2)**: `app/Backup` (`BackupWriter`, `BackupArchive`, `RestoreTester` ruang uji SQLite + K-1–K-6, `BackupImporter`, `BackupRegistry` simpan 14 terjadwal + daftarkan berkas di folder), tabel `backups`/`restore_tests`/`workspace_restores`, action `CreateBackup`/`RunRestoreTest`/`RestoreWorkspaceFromBackup`/`DeleteBackup` (Gate `manage-backups`), perintah `silakes:backup [--scheduled]`, `silakes:backup:test`, `silakes:restore --force` (uji otomatis dulu), jadwal 01.00; kolom generated dilewati saat pulih; pemulihan ruang: arsip `pulih-NN` + kunci asing aktif + tindakan sesudah cadangan tidak dihitung lagi (`SimWorkspace::discardedWindows()`); dicoba dgn data MariaDB sungguhan (lulus ±0,7 dtk). Tafsiran di rancangan 16 (*Catatan pembangunan 20-2*). **Tampilan selesai (20-3)**: menu Kepala Lab **Cadangan & Pemulihan** (`/admin/cadangan`: buat cadangan, kartu angka, alur tiga langkah, daftar + status uji, riwayat pemulihan; `/admin/cadangan/{id}`: isi, uji pemulihan K-1–K-6 + riwayat, pulihkan per ruang simulasi dgn keadaan di aplikasi + alasan, unduh, hapus), cetak catatan uji pemulihan; di produksi `silakes:restore --force` memakai `Schema::dropAllTables()` + `migrate` (karena `migrate:fresh` diblokir); `docs/hosting.md` cron `schedule:run`. Tafsiran di rancangan 16 (*Catatan pembangunan 20-3*). **Seluruh langkah Tahap 2 selesai dibangun**; Modul Cara Pakai Tahap 2 selesai 29 Des 2026 | 20-1 – 20-3 |
- **Serah terima ke sesi berikutnya (29 Des 2026) — mulai Tahap 3:**
  - Keadaan: Tahap 1 & 2 selesai, 651 test lolos, semua di-push. **Hosting masih versi Tahap 1** (pembaruan: `git pull` + `composer install --no-dev -o` + `php artisan silakes:install`, ekspor DB phpMyAdmin dulu, tambah cron `schedule:run`; lihat Modul Tahap 2 Lampiran B). Bu Arum belum memberi masukan Tahap 2 dan belum mengirim logo/gambar (nanti cukup diunggah di /admin/tampilan).
  - DB dev lokal `silakes` baru berisi 3 sesi Tahap 1; empat sesi demo Tahap 2 ditambah dengan `php artisan silakes:install` (di env local tidak meng-cache rute/tampilan). DB `silakes_modul` = salinan pemasangan baru yang sudah dipakai untuk tangkapan layar modul (tidak bersih).
  - Instruksi "pilih rekomendasi tanpa bertanya" hanya berlaku untuk Tahap 2, jadi **di Tahap 3 tanyakan lagi keputusan ke user** (AskUserQuestion). Rencana Tahap 3 sudah disepakati: lihat bullet berikut.
- **Tahap 3 dimulai 29 Des 2026.** Teks "Pengembangan" di dokumen Bu Arum hanya tiga baris nama fitur (tanpa rincian dan tanpa bukti praktik), semuanya di U-05: **U-05A** "Rekrutmen, orientasi, pelatihan, kredensial, kinerja, mutasi, dan akhir masa kerja." · **U-05B** "Jurnal berpasangan, buku besar, laporan keuangan, penggajian, dan pengelolaan klaim dalam simulasi." · **U-05C** "Kode batang, usulan pemesanan ulang, evaluasi pemasok, pemantauan suhu digital, dan integrasi aset." Ditambah kalimat umum "Tambahkan integrasi sandbox dan otomasi lanjutan setelah seluruh latihan inti dapat dijalankan" dan sisa 🟡 "hasil yang diharapkan" di paket per kelas (umpan balik ke mahasiswa). Karena teksnya hanya nama, **hampir semua rincian = tafsiran** dan kasus latihan/kunci jawaban dibuat sendiri: tandai jelas di setiap rancangan dan tanyakan ke user. Keputusan user 29 Des 2026: urutan di tabel bawah; keempat fitur pembelajaran ikut; **Modul Cara Pakai Tahap 3 terpisah** dibuat sekali di akhir; **U-04 & mutu lab tetap ditunda**; sandbox SATUSEHAT tidak dibangun (hanya atas permintaan eksplisit); "simulasi kebijakan" dari deck tidak dikerjakan (tanpa rincian). Rancangan di `docs/erd/17-…` dst.
  | §10 Tahap 3 | Status | Langkah |
  |---|---|---|
  | Pembelajaran lanjutan: kunci jawaban disaring per unit skenario, umpan balik otomatis ke mahasiswa, analitik nilai per CPMK + rekap per kelas/CPMK (deck hal. 7, 8 & 13), laporan semester untuk Prodi/Fakultas (laporan kegiatan lab per semester sudah ada sejak Langkah 11) | ✅ **selesai 29 Des 2026**. **Rancangan disepakati (21-1)** `docs/erd/17-pembelajaran-lanjutan.md`. Keputusan user 29 Des 2026: umpan balik tampil **setelah sesi ditutup** (bisa dimatikan per skenario, isian wizard `show_auto_feedback`); **tampil lengkap** (status + hasil kelompok + yang diharapkan); CPMK dihitung **per skenario** (nilai akhir sesi masuk ke setiap CPMK skenario, rubrik tidak diubah); pemeriksaan disaring **otomatis dari unit + peran skenario** (baris kunci diberi `key`, unit rinci U-05A/B/C, peran pelaku; dosen punya tombol tampilkan semua). Cuplikan umpan balik disimpan di `submissions.auto_feedback` saat dikumpulkan. Nilai praktikum kelas = rata-rata sesi tanpa bobot; batas capaian CPMK tidak dibuat. Laporan semester = tab kedua di halaman Laporan Kepala Lab (tafsiran) + ringkasan kegiatan lab. **Backend umpan balik selesai (21-2)**: kolom `submissions.auto_feedback` + `scenarios.show_auto_feedback`; `AnswerKeyCatalog` (38 kode → unit rinci + tindakan pelaku, peran diturunkan dari `SimRole::abilities()`), semua baris kunci jawaban membawa `key`; `AnswerKeyScope` + `AnswerKey::scoped()/outsideScope()`; `AutoFeedback` (cuplikan di `SubmitWork`/`CloseSession`, dihapus di `ReopenSubmission`/reset, tampil setelah sesi ditutup, cuplikan malas untuk data lama); action `SaveScenarioFeedbackSetting` (pemilik, boleh walau skenario terkunci). Keterbatasan: saringan tidak membaca langkah skenario. **Tampilan umpan balik selesai (21-3)**: lembar penilaian dosen hanya memuat pemeriksaan unit + peran skenario + tombol *Tampilkan semua pemeriksaan paket* (chip "Di luar skenario") + keterangan sudah/akan tampil/dimatikan; kartu **Umpan balik otomatis** (`<x-practicum.auto-feedback>`) di halaman praktikum & halaman Nilai mahasiswa (tampil setelah sesi ditutup, walau belum dinilai); sakelar di wizard langkah Rubrik (di luar isian, tetap bisa diubah walau skenario terkunci, langsung disimpan) + keterangan di detail skenario. **Backend analitik & laporan selesai (21-4)**: `GradedScores` (pasangan mahasiswa × sesi yang dinilai, termasuk penyesuaian, hanya mahasiswa kelas), `CpmkAnalytics` (per CPMK + kartu beranda dosen per semester aktif), `ClassGradeRecap` + ekspor .xlsx/.csv (`…/kelas/{id}/nilai/ekspor/{format}`, dosen pengampu & Kepala Lab), `SemesterReport` + ekspor .xlsx 5 lembar (`admin/laporan/semester/ekspor`, Gate `view-semester-report`), `App\Support\SheetDownload` (dipakai juga rekap per sesi); rata-rata kelas/tertinggi/terendah dari nilai praktikum mahasiswa, CPMK dari pasangan; laporan semester hanya sesi terlaksana. **Tampilan analitik & laporan selesai (21-5)**: beranda dosen bagian *Rata-rata nilai per CPMK* (kartu per MK, `x-chart.score-columns`, kolom terendah lebih muda seperti deck), tab **Nilai & CPMK** di halaman kelas (dosen & Kepala Lab: angka utama, tabel per CPMK, mahasiswa × sesi, cetak/Excel/CSV), tautan *Rekap kelas & CPMK* di Penilaian, menu Kepala Lab "Laporan" dengan tab *Kegiatan lab* + **Laporan semester** (`admin/laporan/semester`: pilih semester, bagian A–E, Unduh Excel, Cetak/PDF); layar = cetak lewat partial `grading/_class-recap` & `grading/_semester-report`. Berikutnya **Langkah 22 U-05C pengembangan** (rancangan dulu, keputusan ditanyakan) | 21-1 – 21-5 |
  | U-05C pengembangan: usulan pemesanan ulang, evaluasi pemasok, kode batang, pemantauan suhu digital, integrasi aset (penyusutan jadi bahan jurnal U-05B) | 🟡 **rancangan disepakati (22-1)** `docs/erd/18-u05c-pengembangan.md`. Teks Bu Arum hanya lima nama fitur, jadi rincian, kasus latihan, dan kunci jawaban = tafsiran buatan sendiri. Keputusan user 29 Des 2026: pemesanan ulang memakai **titik pesan ulang** (TPU = stok minimum + pemakaian rata-rata 30 hari × waktu tunggu pemasok; usulan = stok maksimum − (stok layak + dalam proses); rencana jenis `reorder` `RPU-` lewat alur rencana kebutuhan); evaluasi pemasok **otomatis dari transaksi** (E-1 waktu 30, E-2 jumlah 25, E-3 mutu 30, E-4 harga tagihan C-1 15; kriteria tanpa data tidak dihitung; Baik ≥ 85, Cukup ≥ 70); suhu dari **sensor tiruan + catatan manual** (riwayat 7 hari, Ambil data sensor, penyimpangan `PSU-` → tindak lanjut per bets + verifikasi; jebakan `temperature_excursion` 22.00–01.30, 11,2 °C); integrasi aset **sampai U-05B** (aset `AST-` dari penerimaan barang aset, mutasi `MTA-`, penghapusan `PHA-`, penyusutan garis lurus mulai bulan berikutnya, penetapan `PSY-` oleh Bagian Keuangan → *Tarik penyusutan* di lembar biaya; jebakan `damaged_asset`). Tafsiran bawaan: kode batang Code 128 tanpa kamera (pemindai USB/ketik), **tanpa peran baru**. Angka kunci: infus TPU 41 → usulan 79; CV Alkes 80/95/98 → 90,76 Baik (84,65 Cukup bila tagihan ANF/INV/0417 terdaftar); penyusutan bulan lalu Rp523.750. **Backend 22-2 selesai**: kolom waktu tunggu pemasok, stok maksimum, tanggal janji datang pesanan, jenis rencana `reorder`; `ReorderPlanner` + `PrepareReorderPlan` (`RPU-`, lewat alur rencana kebutuhan, dalam proses mencegah pesan dua kali); `SupplierEvaluator` E-1–E-4 + `sim_supplier_evaluations` (`EVP-`, susun → hitung ulang → ajukan & beku → Pemberi Persetujuan), izin `manage_supplier_evaluations` (Petugas Pengadaan); riwayat paket PO-H001–H010/PNR-H… (`is_history`, tanpa kartu stok, dikeluarkan dari anggaran & tagihan pemasok); kode batang Code 128 (`picqer/php-barcode-generator`, `App\Support\Barcode`, `BarcodeResolver` barang & bets). Tafsiran di rancangan 18 (*Catatan pembangunan 22-2*). Berikutnya 22-3 tampilan | 22-1 – 22-2 |
  | U-05A pengembangan, urut siklus pegawai: rekrutmen → orientasi → pelatihan → kredensial → kinerja → mutasi → akhir masa kerja | ⬜ | 23 |
  | U-05B pengembangan (terakhir, karena jurnal mengambil transaksi semua modul): jurnal berpasangan + buku besar → penggajian → klaim (tiruan, tanpa INA-CBG/BPJS asli) → laporan keuangan | ⬜ | 24 |
  | Modul Cara Pakai Tahap 3 (docx + pdf, terpisah) | ⬜ | akhir |
- **Prinsip Tahap 2 (permintaan user 28 Des 2026):** ikuti teks dokumen Bu Arum **sedekat mungkin**. Setiap rancangan dicocokkan baris per baris dengan teksnya; tambahan di luar teks harus disebut terang-terangan beserta alasannya, dan tafsiran yang ambigu ditanyakan ke user.
- **Modul Cara Pakai Tahap 2 selesai (29 Des 2026):** `docs/modul/Modul-Cara-Pakai-SILAKES-Tahap-2.docx` + `.pdf` (104 hlm., terpisah dari modul Tahap 1 sesuai keputusan user 28 Des 2026): Bab 1–3 pengantar, peta kesesuaian, menyiapkan praktikum · Bab 4–8 U-03, U-05A, U-05B, U-05C, U-06 (tabel "diminta rancangan → di SILAKES", langkah bukti praktik) · Bab 9 pantau sesi · Bab 10 cadangan · Bab 11 penilaian (hasil kerja + kunci jawaban) · Bab 12 uji penerimaan · Bab 13 yang belum ada + tanya jawab · Lampiran A paket data, B data demo & hosting. Gambar `docs/modul/img/t2-*.jpg`; pembangkit lokal `.claude/tools/modul/build2.js` + `t2-part1..6.js` (gitignored), lalu PDF + daftar isi lewat Word COM. `docs/manual` 15/16/README diperbarui ke Tahap 2 (bab 1–14 tetap Tahap 1, Tahap 2 dirujuk ke modul).
- **Temuan & perbaikan saat menyusun modul Tahap 2:** (1) U-06 belum bisa dipilih di wizard skenario dan status unit di halaman publik masih Tahap 1 → diperbaiki (`ScenarioOptions::UNIT_CODES`, `UnitCatalog`); (2) **jalur pembaruan hosting** Tahap 1 → Tahap 2 sudah dicoba: `git pull` + `silakes:install` menambah kelas/skenario/4 sesi demo Tahap 2 tanpa mengubah data Tahap 1, tetapi ruang sesi Tahap 1 yang sudah dimuat tetap data lama → perlu **Arsipkan lalu reset**; hosting perlu cron `schedule:run` + ekstensi `pdo_sqlite` & `zip`; (3) kunci jawaban menampilkan **semua** pemeriksaan paket (paket RSU dipakai banyak unit), dosen fokus pada baris berkode unit yang dipraktikkan — calon perbaikan Tahap 3: saring per unit skenario.
- **Celah Tahap 1 ditutup (26 Des 2026):** (1) **jadwal praktik dokter** U-01: tabel `sim_doctor_schedules` dari paket data (hari 1–7, jam, kuota), pendaftaran rawat jalan hanya menerima dokter yang praktik hari ini + kuota per hari (IGD tanpa jadwal; jam praktik hanya keterangan), alih poli memakai dokter poli tujuan, tab **Data induk › Jadwal Dokter** (`App\Simulation\DoctorSchedules`); (2) **kunci jawaban & pembanding** di lembar penilaian dosen: `expected_results` + jebakan disandingkan dengan data kelompok, status sesuai/belum sesuai/belum dikerjakan, hanya dosen, nilai tetap lewat rubrik (`App\Grading\AnswerKey`; umpan balik otomatis ke mahasiswa tetap rencana Tahap 3); (3) **dokumen pengadaan alat** (Panduan 7.1): `inventory_documents` (penerimaan/serah terima, berita acara pemeriksaan fungsi, lainnya; PDF/JPG/PNG maks. 5 MB, disk privat), diunggah/dihapus laboran dengan jejak, dibuka laboran & Kepala Lab, chip kelengkapan di detail alat.
- **Modul Cara Pakai Tahap 1 (26 Des 2026):** `docs/modul/Modul-Cara-Pakai-SILAKES-Tahap-1.docx` + `.pdf` (91 hlm.), disusun mengikuti urutan dokumen Bu Arum (tabel "yang diminta rancangan → di SILAKES" per unit, bukti praktik, uji penerimaan) + Panduan Bab VII. Gambar baru di `docs/modul/img/`, sisanya dari `docs/manual/img/`. Pembangkitnya lokal (gitignored) di `.claude/tools/modul/` (`node build.js`, lalu konversi PDF + perbarui daftar isi lewat Word COM). Temuan saat menyusun: jebakan "JKN tidak aktif" (`SIM-000012`) belum terlihat mahasiswa di aplikasi, jadi dosen perlu menuliskannya di arahan/lembar kasus (calon fitur: cek kepesertaan tiruan di pendaftaran).
- **Siap hosting (26 Des 2026, keputusan user: Tahap 1 diperiksa di hosting, bukan lokal):** panduan `docs/hosting.md` (Cara A Git + terminal, Cara B zip + impor SQL). `php artisan silakes:install` (periksa server → migrasi → seed → `DemoReadySeeder` → cache rute/tampilan/event; konfigurasi sengaja **tidak** di-cache), `silakes:install --check`, `silakes:demo-password`, `silakes:admin` (Kepala Lab pertama bila tanpa demo). Data demo di server hanya bila `SILAKES_DEMO=true` dengan `DEMO_PASSWORD` wajib (≥10 karakter, bukan "password"; **jangan tulis sandi demo di repo/modul**). `config/silakes.php`: demo, `SILAKES_NOINDEX`, `TRUSTED_PROXIES`; `.env.production.example`; `App\Support\HostingSetup` (https paksa bila APP_URL https di produksi); lupa sandi hanya aktif bila `MAIL_MAILER` ≠ log; `public/.user.ini`; `.htaccess` root cadangan; `scripts/release.ps1` (zip + SQL, sudah diuji end-to-end). PHP minimal **8.4.1**, Faker pindah ke `require`. **`public/build` sekarang ikut repo: setiap ubah CSS/JS jalankan `npm run build` lalu commit `public/build`.** Modul diperbarui untuk hosting (Bab 1.5, 1.6, 15.2, 16.4 baru, Lampiran B).
- **Rincian status per menu dokumen acuan** ada di `docs/manual/16-kesesuaian-dokumen.md`; riwayat & rencana di `docs/manual/15-riwayat-pembaruan.md`. Perbarui tabel di atas setiap selesai satu langkah; kedua berkas manual itu diperbarui sekaligus di akhir (lihat catatan manual book di bawah).
- **Sumber acuan dan cakupannya:**
  | Dokumen | Dipakai untuk | Di repo? |
  |---|---|---|
  | `Rancangan_SIMRS_Laboratorium_Administrasi_Kesehatan.docx` (dari dosen, Bu Arum, 22 Des 2026) | **Acuan utama pilar A (simulasi)**: modul, menu, data, keluaran, peran simulasi, alur antarmodul, uji penerimaan | Tidak (hanya lokal) |
  | `docs/deck/rancangan.html` (+ `docs/Rancangan-Desain-SILAKES.pdf`) | Acuan visual (layout, komponen, mockup) dan pilar B (praktikum) & C (pengelolaan lab) | Ya |
  | `Panduan Standar Minimal Laboratorium Administrasi Kesehatan Universitas Ivet.pdf` (Prodi S1 Adminkes FIKES, 2024) | Dasar aturan lab; rujukan "Bab/Lampiran" di file ini mengacu ke sini | Tidak (hanya lokal) |
- Bila dokumen Bu Arum dan deck berbeda soal simulasi, **ikuti dokumen Bu Arum**. Bila soal warna, **ikuti §8 file ini** (deck sudah diperbarui ke ungu).
- **Masukan dosen 22 Des 2026:** (1) warna dasar **ungu** sesuai warna fakultas; (2) **manajemen mutu ditunda**: simulasi U-04 dan fitur mutu lab (indikator, audit, RTL, survei, dokumen terkendali) belum dikerjakan sampai dikonfirmasi ke mitra; (3) tampilan **tidak kaku**: pakai ilustrasi/gambar (sementara buatan sendiri, nanti diganti sesuai keinginan dosen).
- Referensi gaya: https://simrscendana.id/ (nuansa aplikasi rumah sakit modern; hanya acuan gaya umum).
- "SILAKES" masih **nama kerja**. Simpan di `config('app.name')` agar mudah diganti.

### Aturan Git
- Commit message dan deskripsi PR **tidak boleh memuat atribusi AI** (tanpa `Co-Authored-By: Claude`, tanpa "Generated with Claude Code"). Commit hanya atas nama identitas Git user.
- Jangan commit file yang ada di `.gitignore` (PDF panduan kampus, logo universitas, dokumen dosen, `.env`).
- Repo: `github.com/ahmad-imtiyaz/silakes` (publik). Branch utama `main`.

## 1. Ringkasan produk

Web pembelajaran dan pengelolaan **laboratorium simulasi** Prodi Administrasi Kesehatan. Lab ini **bukan klinik**: tidak ada pelayanan, diagnosis, atau tindakan medis nyata (Bab I 1.4, Bab 8.4). Ada tiga pilar:

| Pilar | Isi | Acuan |
|---|---|---|
| A. Simulasi Praktik | Satu aplikasi praktik (mini-SIMRS + mini-SIMPUS) dengan **dua fasilitas fiktif: rumah sakit dan Puskesmas**. Data antarmodul saling tersambung | Dokumen Bu Arum, Bab II 2.3, Bab IV |
| B. Pembelajaran Praktikum | Kelas, skenario, paket data, sesi, presensi, peran simulasi, pengumpulan, rubrik, nilai | Deck, Bab VI |
| C. Pengelolaan Lab | Jadwal/booking, inventaris, peminjaman, pemeliharaan, kerusakan, logbook, checklist | Deck, Bab VII 7.3, Lampiran 2–3 |

### Enam unit praktik → delapan modul + satu komponen bersama

| Kode | Unit | Modul / fitur inti (dokumen Bu Arum) | Status |
|---|---|---|---|
| — | Komponen bersama | Masuk & pilih sesi, hak akses per peran simulasi, data induk bersama, data & lampiran, jejak aktivitas, paket data praktik + reset, cadangan & pemulihan | Tahap 1 (cadangan: Tahap 2) |
| U-01 | Administrasi Pelayanan Kesehatan / Mini Klinik | Registrasi pasien (cek duplikasi), pendaftaran & antrean, administrasi rawat jalan (status, alih poli, rujukan), pelayanan penunjang (order lab/radiologi/farmasi), admisi & tempat tidur, pindah & pulang rawat inap, serah terima ke RME dan kasir | Tahap 1 |
| U-02 | Rekam Medis & Informasi Kesehatan | Indeks & pencarian, penyimpanan berkas fisik + tracer, formulir RME latihan, klasifikasi & kode, assembling/kelengkapan, finalisasi + adendum, kerahasiaan & pelepasan data (log akses) | Tahap 1 |
| U-03 | Sistem Informasi Manajemen Kesehatan | Mode demonstrasi (RS & Puskesmas), impor & kamus data, validasi & koreksi, pengolahan & rekap, dasbor operasional, pelaporan & ekspor, demo pertukaran data (respons tiruan) | Rekap/dasbor/laporan: Tahap 1 · impor & pertukaran data: Tahap 2 |
| U-04 | Manajemen Mutu & Keselamatan Pasien | Profil indikator, dasbor mutu, audit internal, register risiko, insiden, RCA, FMEA, tindak lanjut | **DITUNDA** (menunggu konfirmasi mitra) |
| U-05A | Manajemen SDM | Data pegawai & organisasi, analisis jabatan, analisis beban kerja, jadwal & shift, kehadiran/cuti/lembur, dokumen & kompetensi (STR/SIP), dasbor ketenagaan | Tahap 2 |
| U-05B | Manajemen Keuangan | Akun/pusat biaya/tarif, rencana anggaran, tagihan layanan, kasir & penerimaan, belanja & utang pemasok, biaya layanan & unit cost, rekonsiliasi & laporan | Tarif + tagihan + kasir: Tahap 1 · sisanya: Tahap 2 |
| U-05C | Manajemen Logistik | Data barang & pemasok, perencanaan & pengadaan, penerimaan barang (bets, kedaluwarsa), penyimpanan & stok (FEFO/FIFO), permintaan & distribusi, stok opname, retur & penarikan, dasbor persediaan | Tahap 2 |
| U-06 | Manajemen Puskesmas & Program Kesehatan | Profil fasilitas & wilayah, pendaftaran & pelayanan dasar, profil program & indikator, RUK/RPK, pencatatan kegiatan & sasaran, pelaporan & profil Puskesmas, evaluasi & tindak lanjut | Tahap 2 |

### Alur data antarmodul (wajib dijaga konsistensinya)

Data dicatat **di sumbernya** dan dipakai ulang oleh modul lain. Dua pengenal kunci: **nomor RM** (melekat pada pasien, tidak pernah berubah) dan **nomor kunjungan** (baru setiap kunjungan).

| Aliran | Data yang dipakai ulang | Pengenal penghubung |
|---|---|---|
| U-01 → U-02 | Identitas pasien, unit, jenis layanan, waktu, status kunjungan membuka RME yang sesuai | No. RM, no. kunjungan |
| U-01 → U-05B | Layanan berstatus selesai menjadi rincian tagihan sesuai tarif berlaku | No. kunjungan, kode layanan |
| U-01 & U-02 → U-03 (dan U-04 nanti) | Waktu alur layanan, jumlah kunjungan, kelengkapan RME untuk rekap/indikator | No. kunjungan, kode unit, periode |
| U-05A → U-05B | Rekap lembur/biaya tenaga yang disetujui untuk biaya & pembebanan unit | ID pegawai, kode unit, periode |
| U-05C → U-05B | Pesanan, penerimaan, tagihan pemasok untuk pencocokan belanja; pemakaian untuk biaya unit | No. pesanan, no. penerimaan, kode barang |
| U-06 → U-03 | Rekap kegiatan & cakupan program dengan penanda fasilitas Puskesmas | Kode fasilitas, program, wilayah, periode |

### Pemetaan mata kuliah ke unit (Bab 6.3), untuk data seed

Manajemen Rumah Sakit → U-01, U-04, U-05 · Administrasi Pelayanan Kesehatan → U-01 · Manajemen Rekam Medis → U-02 · Sistem Informasi Kesehatan → U-03 · Manajemen Mutu Pelayanan Kesehatan → U-04 · Manajemen SDM Kesehatan → U-05 · Manajemen Keuangan/Pembiayaan Kesehatan → U-05 · Manajemen Logistik Kesehatan → U-05 · Manajemen Puskesmas → U-06 · Perencanaan dan Evaluasi Program Kesehatan → U-03, U-06 · Statistik/Epidemiologi Kesehatan → U-03, U-06 · Kebijakan Kesehatan → U-04, U-06

## 2. Aturan wajib (non-negotiable)

1. **Hanya data fiktif.** Pasien, pegawai, pemasok, dan wilayah dibuat oleh seeder/generator (Faker `id_ID`) atau impor tervalidasi. NIK, no. kartu JKN, dan no. RM fiktif memakai pola yang jelas tidak valid (NIK berawalan `9999`; no. RM berawalan `SIM-`; no. kunjungan `KJ-`). Saat impor, tolak/peringatkan nilai yang tampak seperti NIK asli (16 digit dengan kode wilayah valid).
2. **Label simulasi.** Setiap layar di layout simulasi, setiap dokumen cetak/PDF, dan setiap ekspor dari data simulasi wajib memuat teks persis: `DATA SIMULASI – BUKAN DATA PASIEN NYATA` (Bab 8.3 butir 3). Implementasikan sebagai komponen `<x-sim.banner />` di layout, bukan per halaman.
3. **Tidak ada pengambilan keputusan klinis.** Isi klinis di RME, hasil penunjang, dan kode diagnosis/tindakan hanyalah **teks fiktif yang disiapkan dosen** di paket data (latihan administrasi & pengodean). Aplikasi tidak boleh memberi diagnosis, saran terapi, interaksi obat, atau perhitungan dosis.
4. **Tidak ada integrasi produksi.** "Bridging" BPJS/SATUSEHAT/INA-CBG hanya tiruan lokal (respons palsu deterministik). Sandbox SATUSEHAT resmi hanya boleh ditambahkan nanti atas permintaan eksplisit user, dan tetap dengan data fiktif.
5. **Dua lapis akses.** (a) Peran aplikasi (§4.1) lewat middleware + Policy di setiap route/model. (b) Peran simulasi (§4.2) membatasi menu dan tindakan di dalam workspace. Mahasiswa hanya mengakses sesi, kelompok, dan workspace miliknya. Contoh wajib lolos: petugas loket **tidak bisa** membuka isi klinis RME.
6. **Jejak aktivitas.** Perubahan penting di simulasi (akses RME, finalisasi, pembatalan, persetujuan, koreksi saldo/stok/tagihan) wajib tercatat: pengguna, peran simulasi, waktu, tindakan, alasan. Data final tidak diubah langsung; koreksi lewat adendum atau transaksi koreksi.
7. **Bahasa.** Teks UI dalam Bahasa Indonesia baku dan sopan. Kode (kelas, tabel, kolom, variabel) dalam bahasa Inggris. Format tanggal `d M Y`, zona waktu `Asia/Jakarta`, locale `id`, mata uang `Rp1.234.567`.
8. **Tanpa React.** Frontend memakai Blade + Livewire + Alpine.js + Tailwind CSS.
9. **Fitur yang ditunda tidak dibangun** (U-04 dan mutu lab, §10). Boleh menyisakan tempat di skema/menu, tapi jangan membuat halaman setengah jadi yang tampil ke pengguna.

## 3. Stack teknis

| Lapisan | Pilihan |
|---|---|
| Framework | Laravel 13 (PHP ≥ 8.4.1, dikunci `config.platform` 8.4.1; mesin dev: PHP 8.5, Composer 2.9) |
| UI reaktif | Livewire (versi stabil terbaru yang kompatibel Laravel 13) + Alpine.js |
| Styling | Tailwind CSS (v4, via Vite) |
| Database | MySQL/MariaDB (dev: MariaDB via XAMPP); test: SQLite in-memory |
| Auth | Starter kit Livewire bawaan Laravel. **Registrasi publik dimatikan**: akun dibuat admin atau diimpor |
| Role/permission aplikasi | `spatie/laravel-permission` |
| Audit trail | `spatie/laravel-activitylog` (log `sim` untuk simulasi, log `app` untuk nilai & inventaris) |
| PDF | `barryvdh/laravel-dompdf` |
| Excel/CSV | `maatwebsite/excel` (atau `openspout/openspout` bila lebih ringan) |
| Animasi halaman publik | `three` (Three.js vanilla, bukan React) untuk diorama 3D hero beranda + modul `motion.js` sendiri (IntersectionObserver, tanpa pustaka animasi) |
| Grafik | Komponen Blade HTML/CSS sendiri (`x-chart.bars`, `x-chart.columns`, `x-chart.segmented`): ringan, ikut tercetak, warna dari token. Chart.js hanya bila nanti butuh grafik interaktif yang rumit |
| Backup | Format sendiri `App\Backup` (zip JSON per tabel + dokumen; uji pemulihan ke SQLite). `spatie/laravel-backup` tidak dipakai karena butuh `mysqldump` (Langkah 20, `docs/erd/16-cadangan-pemulihan.md`) |
| Test | Pest |
| Node | v24 (dev) |

Jika starter kit Livewire memasang Flux UI, komponen gratisnya boleh dipakai selama tampilannya disesuaikan dengan token desain §8. Bila bentrok, utamakan komponen Blade sendiri.

### Setup awal (saat build dimulai)

Folder root sudah berisi `AGENT.md`, `docs/`, `.gitignore`, dan dokumen lokal. Buat proyek di folder sementara lalu pindahkan isinya ke root **tanpa menimpa** file yang sudah ada (gabungkan `.gitignore`). Tambahkan `CLAUDE.md` berisi `@AGENT.md` agar Claude Code memuatnya otomatis.

## 4. Peran & hak akses

### 4.1 Peran aplikasi

Slug: `kepala_lab` (termasuk admin sistem), `dosen`, `mahasiswa`, `laboran`. Satu user boleh memegang lebih dari satu peran; tampilkan pemilih "Masuk sebagai" di topbar.

| Fitur | kepala_lab | dosen | mahasiswa | laboran |
|---|---|---|---|---|
| Pengguna & data induk akademik (unit, MK, CPMK, semester, ruang) | kelola | lihat | – | lihat |
| Kelas, skenario, paket data simulasi | lihat | kelola (miliknya) | kerjakan | – |
| Sesi praktikum, peran simulasi, reset, pantau | lihat | kelola | ikut | lihat (kesiapan) |
| Penilaian & rekap | rekap | kelola | nilai sendiri | – |
| Jadwal & booking | lihat/setujui | ajukan | – | kelola/setujui |
| Inventaris, pemeliharaan, kerusakan | lihat | lapor kerusakan | lapor kerusakan, ajukan pinjam | kelola |
| Peminjaman alat | lihat | ajukan | ajukan | kelola |
| Logbook & checklist | lihat | lihat | – | kelola |
| Pengaturan tampilan (gambar, §8.4) | kelola | – | – | – |

Login memakai **NIM** (mahasiswa), **NIDN** (dosen), atau email + kata sandi. Terapkan rate limit pada login.

### 4.2 Peran simulasi (di dalam workspace)

Mahasiswa **memerankan** petugas fasilitas. Dosen menetapkan peran per anggota saat menyiapkan sesi (tabel `sim_role_assignments`). Pada mode individu, mahasiswa boleh memegang beberapa peran dan berganti lewat pemilih "Bertugas sebagai", dan setiap tindakan dicatat dengan peran aktifnya.

| Modul | Peran simulasi (slug) |
|---|---|
| U-01 | `front_desk` (petugas loket), `admission` (admisi/bangsal), `ancillary` (petugas penunjang), `cashier` (kasir) |
| U-02 | `medical_records` (petugas rekam medis), `coder` (petugas pengodean), `care_provider` (petugas pelayanan: mengisi isi klinis fiktif) |
| U-03 | `data_operator`, `analyst`, `executive` (pimpinan, akses agregat) |
| U-05A | `hr_officer` (Bagian SDM), `unit_head` (Kepala Unit), `employee` (Pegawai) (+ `executive` Pimpinan: dasbor & persetujuan uraian jabatan; keputusan user 28 Des 2026) |
| U-05B | `finance_officer`, `procurement`, `approver` (+ `cashier`) |
| U-05C | `pharmacy_warehouse` (gudang farmasi), `general_warehouse` (gudang umum), `requesting_unit` (unit pemakai), `procurement` (pengadaan), `approver` (pemberi persetujuan) (+ `finance_officer` melihat; keputusan user 28 Des 2026) |
| U-06 | `puskesmas_officer`, `program_pic`, `data_manager`, `puskesmas_head` |

Peta peran → izin disimpan di kode (`app/Simulation/SimPermissions.php` atau enum `SimRole` dengan method `can(SimAbility)`), bukan di spatie, agar bisa diuji. Dosen pada sesi miliknya selalu bisa membaca semua data workspace.

## 5. Model domain (rancangan tabel)

> Rincian kolom, tipe, indeks, dan relasi ada di ERD (`docs/erd/`) dan migrasi (`database/migrations/2026_12_23_*`). Kolom status/jenis disimpan sebagai string + enum PHP, bukan enum database. Nama tabel dalam bahasa Inggris. Semua tabel memakai `id` + `timestamps`; `softDeletes` pada data master.

### 5.1 Data induk akademik & lab
- `users`: name, email (unique), nim (nullable, unique), nidn (nullable, unique), password, is_active, last_login_at, avatar_path
- `units`: code (`U-01`…`U-06`), name, focus, description, color, illustration_path
- `courses`: code, name, credits · pivot `course_unit`
- `cpmks`: course_id, code, description
- `academic_terms`: name ("Genap 2026/2027"), starts_on, ends_on, is_active
- `rooms`: name, zone, capacity, area_m2, notes (Bab 3.2: 2,5 m²/mahasiswa; validasi kapasitas booking)
- `practicum_classes`: course_id, academic_term_id, lecturer_id, name (rombel) · pivot `practicum_class_student`
- `practicum_groups`: practicum_class_id, name · pivot `practicum_group_user` (bukan `groups`: kata khusus MySQL 8)

### 5.2 Skenario, sesi, workspace (Bab 6.2 + komponen bersama)
- `scenarios`: owner_id, course_id, title, objective, briefing (rich text), mode (`individual`|`group`), duration_minutes, type (`practicum`|`exam`), status (`draft`|`published`), rubric_id, sim_dataset_id, facility_type (`hospital`|`puskesmas`|`both`)
- pivot `scenario_unit` (skenario bisa lintas unit), pivot `cpmk_scenario`, `scenario_steps` (position, instruction, required_sim_role, auto_check_key), `scenario_attachments`, pivot `inventory_item_scenario`, `scenario_role_templates` (peran simulasi yang dibutuhkan)
- `practicum_sessions`: scenario_id, practicum_class_id, room_id, starts_at, ends_at, status (`planned`|`ready`|`running`|`closed`|`evaluated`), attendance_code
- `attendances`: practicum_session_id, user_id, checked_in_at, method (`code`|`qr`|`manual`)
- `sim_workspaces`: practicum_session_id, owner_type (`user`|`group`), owner_id, seeded_at, reset_count. **Sandbox**: semua tabel `sim_*` menunjuk ke workspace.
- `sim_role_assignments`: sim_workspace_id, user_id, role (enum `SimRole`)
- `sim_workspace_archives`: sim_workspace_id, snapshot (JSON/berkas), archived_by, reason. **Reset wajib membuat arsip dulu** (dokumen Bu Arum: "setelah salinan hasil praktik disimpan").
- `submissions`: sim_workspace_id, status (`in_progress`|`submitted`|`graded`), submitted_at, reflection, final_score, feedback, graded_by, graded_at
- `step_progress`: sim_workspace_id, scenario_step_id, done_at, done_by

### 5.3 Rubrik & nilai (Bab 6.4)
- `rubrics`: owner_id, name, is_template · `rubric_criteria`: rubric_id, name, weight (persen; total 100) · `rubric_levels`: rubric_criterion_id, score (1–4), descriptor
- `assessment_scores`: submission_id, rubric_criterion_id, score
- `member_score_adjustments`: submission_id, user_id, adjusted_score, reason
- Nilai akhir = Σ (score / max_score × weight). Contoh: 3/4×30 + 2/4×30 + 4/4×20 + 4/4×20 = **77,5**. Wajib ada test.

### 5.4 Paket data simulasi
- `sim_datasets`: owner_id, name, facility_type, source (`package`|`generated`|`imported`), payload (JSON: data induk simulasi + entitas awal + isi klinis/hasil penunjang fiktif), traps (JSON: kesalahan sengaja), expected_results (JSON: hasil yang diharapkan untuk umpan balik/penilaian)
- `SimWorkspaceSeeder` menyalin payload ke tabel `sim_*` milik workspace saat sesi dimulai atau di-reset.
- `reference_codes` (global, read-only, bukan per workspace): system (`diagnosis_practice`|`procedure_practice`), code, description. Hanya daftar kode yang dipakai paket praktik.

### 5.5 Tabel simulasi

Semua tabel `sim_*` punya `sim_workspace_id` + trait `BelongsToWorkspace` + global scope `WorkspaceScope`. Transaksi juga menyimpan `sim_facility_id`.

**Data induk simulasi (disalin dari paket data):**
`sim_facilities` (type `hospital`|`puskesmas`, code, name fiktif, logo_path), `sim_service_units` (poli, IGD, penunjang, bangsal, gudang, unit kerja; type), `sim_wards` (class) · `sim_beds` (status `available`|`occupied`|`cleaning`|`blocked`), `sim_employees` (no. pegawai, profesi, jabatan, unit, jenis hubungan kerja, status), `sim_payers` (umum/JKN tiruan/asuransi), `sim_service_types` (kode layanan), `sim_tariffs` (service_type, payer, valid_from, valid_to, amount), `sim_number_sequences` (penghitung nomor per workspace, dipakai `SimNumberGenerator`), `sim_cost_centers`, `sim_accounts`, `sim_items`, `sim_suppliers`, `sim_stock_locations`

**U-01 (Tahap 1):**
- `sim_patients`: rm_number (unik per workspace), name, nik, birth_date, sex, address, phone, default_payer_id, jkn_number. Cek calon duplikasi (nama + tgl lahir + NIK) sebelum membuat pasien baru.
- `sim_visits`: visit_number (unik), patient, facility, service_unit, doctor (employee), visit_type (`outpatient`|`emergency`|`inpatient_direct`), payer, status (`registered`|`waiting`|`in_service`|`done`|`cancelled`), registered_at, called_at, started_at, finished_at, cancel_reason
- `sim_queue_tickets` (visit, service_unit, number, status `waiting|called|served|skipped`) · `sim_visit_transfers` (alih poli) · `sim_referrals` (rujukan keluar)
- `sim_ancillary_orders`: visit, type (`lab`|`radiology`|`pharmacy`), status (`requested`|`processing`|`done`), result_text (dari paket data)
- `sim_visit_services`: visit, service_type, qty, unit_price (**dibekukan dari tarif saat transaksi**), status → sumber tagihan U-05B
- `sim_admissions`: visit, ward, class, admitted_at, discharged_at, discharge_status · `sim_bed_occupancies` (admission, bed, from_at, to_at). **Satu tempat tidur tidak boleh dipakai dua episode aktif** (validasi + test).

**U-02 (Tahap 1):**
- `sim_record_files` (patient, shelf, status `active|inactive`) · `sim_record_loans` (tracer: borrower_unit, out_at, due_at, back_at)
- `sim_medical_records`: visit, form (JSON), status (`draft`|`verified`|`final`), verified_by/at, finalized_by/at
- `sim_record_addenda`: medical_record, previous_version (JSON), author, reason. Koreksi record final **hanya** lewat adendum.
- `sim_record_codes`: medical_record, reference_code, kind (`diagnosis`|`procedure`), coder, verification_status
- `sim_completeness_checks`: medical_record, checklist (JSON), is_complete, returned_to, notes
- `sim_record_access_logs` (setiap buka isi klinis) · `sim_release_requests` (permintaan salinan + persetujuan)
- `sim_record_attachments`: lampiran simulasi RME (PDF/JPG/PNG maks. 2 MB, disk privat). Dibuka hanya peran yang boleh melihat isi klinis, setiap pembukaan masuk log akses; terkunci setelah RME final; berkas tidak dihapus saat reset agar arsip utuh

**U-03:** dasbor & rekap **dihitung dari data workspace** (tanpa tabel duplikat). Tabel: `sim_reports` (type, filters JSON, status `draft|final`, generated_at, source_note) · Tahap 2: `sim_imports` (template, period, status `review|final`) · `sim_import_rows` (row_number, original_data + data JSON, errors JSON, status `accepted|rejected|corrected|excluded`) · kamus data **dibaca dari definisi templat di kode** (tanpa tabel `sim_data_dictionary`, agar kamus = aturan pemeriksa) · `sim_exchange_logs` (demo pertukaran data, respons tiruan). Rincian: `docs/erd/09-u03-impor-validasi.md`

**U-04: DITUNDA.** Jangan buat migrasi sampai dikonfirmasi. Rencana kasar dari dokumen Bu Arum: profil indikator, pengukuran, audit + temuan, register risiko (awal & residual), insiden, RCA, FMEA (RPN = S×O×D), tindak lanjut + verifikasi.

**U-05A (Tahap 2, rincian `docs/erd/13-u05a-sdm.md`):** `sim_job_descriptions`, `sim_workload_analyses` + `sim_workload_activities` (volume, norma waktu, waktu kerja efektif), `sim_shifts` (employee, unit, date, shift, required_competency), `sim_employee_attendances`, `sim_leave_requests` (type `leave|overtime`, status, approved_by), `sim_employee_documents` (type, number, expires_on)

**U-05B:** Tahap 1: `sim_bills` (visit, total, paid, balance, status) · `sim_bill_items` (dari `sim_visit_services`) · `sim_payments` (method, amount, receipt_number; koreksi berotorisasi). Tahap 2: `sim_budgets` + `sim_budget_lines`, `sim_supplier_invoices`, `sim_cost_entries` (direct|shared, allocation_base, period). Unit cost = (biaya langsung + alokasi biaya bersama) / volume. Contoh test: (8.000.000 + 2.000.000) / 100 = **Rp100.000**.

**U-05C (Tahap 2, rincian `docs/erd/11-u05c-logistik.md`):** `sim_suppliers`, `sim_stock_locations`, `sim_items`, `sim_procurement_plans` + lines, `sim_demand_proposals`, `sim_purchase_orders` + lines, `sim_goods_receipts` + lines (accepted_qty, batch, expires_on), `sim_stock_batches` (item, location, batch, expires_on, qty), `sim_stock_movements` (ledger: `opening|receipt|transfer_out|transfer_in|usage|adjustment|hold_out|hold_in|return|disposal`, qty, balance_after), `sim_stock_transfers` + lines (status `submitted|approved|rejected|in_transit|received|cancelled`), `sim_stock_usages`, `sim_stock_opnames` + lines, `sim_stock_holds`. Pengeluaran FEFO, lalu FIFO. Contoh test: gudang 20 + terima 100 − kirim 30 = **90**; IGD 5 + 30 = **35**.

**U-06 (Tahap 2, rincian `docs/erd/14-u06-puskesmas.md`):** `sim_regions` (desa/kelurahan, penduduk, sumber & periode data), `sim_network_units` (Posyandu, Pustu, Poskesdes), `sim_target_estimates` (tabel sasaran), `sim_program_targets` (sasaran per orang, pengenal `SAS-`), `sim_programs` + `sim_program_indicators` (masalah prioritas, klaster, pembilang, penyebut, target, PIC), `sim_activity_plans` + lines (RUK/RPK), `sim_program_activities`, `sim_activity_participants`, `sim_program_evaluations` + lines, `sim_follow_up_actions` (RTL). Kunjungan Puskesmas memakai `sim_visits` dengan fasilitas bertipe `puskesmas`. Contoh test: Desa A 45/50 = **90%**, Desa B 33/50 = **66%**, gabungan 78/100 = **78%** (target 85%).

### 5.6 Pengelolaan lab (Bab VII, Lampiran 2–3)
- `bookings`: room_id, requester_id, purpose (`practicum`|`research`|`community_service`|`training`), starts_at, ends_at, attendees, status (`pending`|`approved`|`rejected`), approved_by, practicum_session_id nullable. Tolak bentrok ruang dan peserta melebihi kapasitas.
- `inventory_items` (Lampiran 2): code (`U03-001`), name, specification, brand, unit_id, room_id, quantity, condition (`good`|`minor_damage`|`major_damage`|`in_service`), pic_id, acquired_on, funding_source, qr_label, photo_path
- `loans`, `maintenance_plans`, `maintenance_logs`, `damage_reports` (dengan foto)
- `checklist_templates` (type `readiness`|`closing`|`k3`, items JSON) · `checklist_runs` (results JSON, all_ok)
- `logbook_entries` (Lampiran 3): dibuat otomatis saat sesi `closed`, bisa juga diisi manual.

### 5.7 Mutu lab (Bab IX, Lampiran 1 & 4): **DITUNDA**
`controlled_documents`, `indicators` + `indicator_snapshots` (7 indikator Bab 9.1), `audits` + `audit_items`, `action_plans` (RTL), `surveys`. Jangan dibangun sampai dikonfirmasi.

### 5.8 Tampilan
- `site_images`: slot (lihat §8.4), path, alt_text, updated_by. Bila kosong, pakai gambar bawaan di `public/images/`.

## 6. Struktur route & halaman

```
Publik      /  ·  /unit/{code}  ·  /jadwal  ·  /tata-tertib  ·  /login
Mahasiswa   /mahasiswa  ·  /mahasiswa/praktikum  ·  /mahasiswa/praktikum/{session}  ·  /mahasiswa/logbook  ·  /mahasiswa/nilai  ·  /mahasiswa/pinjam
Dosen       /dosen  ·  /dosen/kelas  ·  /dosen/skenario  ·  /dosen/skenario/buat (wizard)  ·  /dosen/data-simulasi  ·  /dosen/sesi/{session}  (peran, reset, arsip)  ·  /dosen/sesi/{session}/pantau  ·  /dosen/penilaian  ·  /dosen/booking
Laboran     /lab  ·  /lab/jadwal  ·  /lab/inventaris  ·  /lab/peminjaman  ·  /lab/pemeliharaan  ·  /lab/kerusakan  ·  /lab/logbook  ·  /lab/checklist
Kepala Lab  /admin  ·  /admin/pengguna  ·  /admin/data-induk/*  ·  /admin/tampilan  ·  /admin/laporan
Simulasi    /simulasi/ws/{workspace}                     (beranda fasilitas + pilih peran)
            /simulasi/ws/{workspace}/{modul}/...          modul: pelayanan (U-01), rekam-medis (U-02), sim-data (U-03), sdm, keuangan, logistik, puskesmas
```

Otorisasi simulasi: `SimWorkspacePolicy` (pemilik workspace / dosen sesi) + cek peran simulasi aktif per tindakan. Halaman utama mengikuti mockup deck (hal. 7–15).

## 7. Arsitektur kode

- Halaman = Livewire full-page component di `app/Livewire/{Area}/...` (Area: `Public`, `Student`, `Lecturer`, `Lab`, `Admin`, `Simulation/{Module}`).
- Logika bisnis di Action class (`app/Actions/...`): mis. `RegisterVisit`, `AdmitPatient`, `TransferBed`, `FinalizeMedicalRecord`, `AddRecordAddendum`, `GenerateBill`, `RecordPayment`, `StartPracticumSession`, `ArchiveAndResetWorkspace`, `GradeSubmission`. Komponen Livewire tetap tipis.
- Penomoran (RM, kunjungan, antrean, kuitansi) lewat service `SimNumberGenerator` per workspace, aman dari balapan (lock/transaksi DB).
- Validasi lewat Livewire Form Objects atau `rules()`; otorisasi lewat Policy + `SimRole`.
- Enum PHP untuk status dengan method `label()` (Bahasa Indonesia) dan `color()` untuk chip.
- `WorkspaceScope` + trait `BelongsToWorkspace` untuk semua model `Sim*`. Workspace aktif dari route, disimpan di container (`CurrentWorkspace`), begitu juga peran simulasi aktif (`CurrentSimRole`).
- Umpan balik otomatis: `TrapChecker` per modul membaca `sim_datasets.traps` / `expected_results`.
- Pantau sesi: polling Livewire `wire:poll.10s`. Websocket (Reverb) baru dipertimbangkan nanti.
- Cegah N+1 (eager loading), pagination di semua daftar panjang.

## 8. Sistem desain (wajib)

Sumber visual: `docs/deck/rancangan.html` (sudah memakai palet ungu di bawah). Daftarkan token di Tailwind `@theme`. Semua warna hanya dari token ini, jangan hardcode, agar mudah disesuaikan bila fakultas memberi kode warna resmi.

### 8.1 Warna (ungu fakultas, sudah dicek kontras WCAG AA)

| Token | Nilai | Pakai untuk | Kontras |
|---|---|---|---|
| `primary-50` | `#F5F1FE` | latar menu aktif, chip info, latar lembut | — |
| `primary-100` | `#EBE3FD` | latar kartu sorotan | — |
| `primary-200` | `#D7C8FB` | border aksen, garis fokus | — |
| `primary-300` | `#B9A0F5` | ilustrasi, grafik sekunder | — |
| `primary-500` | `#8B5CF0` | ikon, elemen dekoratif, grafik | — |
| `primary` (600) | `#6D3FD8` | tombol utama, link, menu aktif, angka penting | putih di atasnya 6,3:1 |
| `primary-700` | `#5A2FBA` | hover, teks di atas `primary-50` | 8,2:1 |
| `primary-800` | `#462494` | teks judul berwarna | 10,8:1 |
| `primary-900` | `#2B1760` | sidebar layout simulasi, hero gradient | 15:1 |
| `ink` | `#1B1726` | teks utama | 17,5:1 |
| `ink-2` | `#3E3850` | teks sekunder | 11,1:1 |
| `muted` | `#6B6580` | label, keterangan | 5,5:1 |
| `line` | `#E6E2EE` | border | — |
| `surface` | `#F8F6FC` | latar area konten | — |
| `success` | `#0F9F5F` / bg `#E3F8EE` / teks `#067647` | status baik | teks 5,1:1 |
| `warning` | `#F5A524` / bg `#FFF4DE` / teks `#92400E` | menunggu, banner simulasi | teks 6,5:1 |
| `danger` | `#D92D20` / bg `#FDECEA` / teks `#B42318` | rusak, gagal | teks 5,8:1 |
| aksen `teal` | `#0E8F8A` (teks `#0B7A75`) | pilar B, fasilitas Puskesmas | — |
| aksen `sky` | `#0B7BC4` | pilar C, info sekunder | 4,5:1 |

Gradient hero: `#2B1760 → #6D3FD8`. Bayangan kartu lembut bernuansa ungu: `0 8px 24px rgba(43,23,96,.08)`.

### 8.2 Tipografi & layout
- **Font**: judul `Raleway` (700/800), isi `Heebo` (400–700). Self-host via `@fontsource` atau Bunny Fonts.
- **Layout aplikasi**: sidebar putih 240px (brand + label peran + menu berikon; item aktif `primary-50` + teks `primary-700`), topbar (judul halaman + semester aktif + avatar), konten `surface`, kartu putih `rounded-2xl border-line`.
- **Layout simulasi**: sidebar `primary-900` dengan logo & nama fasilitas fiktif (mis. "RSU Sehat Bersama" / "Puskesmas Sukamaju"), pemilih "Bertugas sebagai", `<x-sim.banner />` kuning di atas konten, tombol kembali ke halaman praktikum.
- **Layout publik**: navbar putih, hero gradient dengan ilustrasi, kartu 6 unit bergambar, footer.

### 8.3 Tidak kaku: hidup tapi tetap rapi
- Setiap halaman utama punya **unsur visual**: ilustrasi hero, ilustrasi unit pada kartu, ikon pada menu & statistik, foto alat di inventaris, avatar pengguna.
- **State kosong bergambar** (ilustrasi + kalimat ramah + tombol aksi), bukan teks polos.
- Dekorasi halus: bentuk/gradient lembut di hero, kartu dengan hover terangkat, transisi `150–250ms`, skeleton loading. Hormati `prefers-reduced-motion`.
- Banner sambutan di beranda tiap peran (ilustrasi + nama + ringkasan hari ini).
- Jangan berlebihan: maksimal satu ilustrasi besar per layar kerja; tabel transaksi tetap bersih dan padat.

### 8.4 Gambar & ilustrasi (sementara buatan sendiri, nanti diganti dosen)
- Semua gambar bawaan **dibuat sendiri** sebagai **SVG orisinal** bergaya flat memakai palet §8.1, disimpan di `public/images/` dengan nama slot tetap. Sejak Langkah 12, slot halaman publik (`hero-foto`, `hero-beranda`, `unit-u01`…`unit-u06`, `tata-tertib`) juga punya **ilustrasi raster `{slot}.jpg` buatan tim** (dibangkitkan AI oleh user, tanpa logo/orang nyata) yang dipakai lebih dulu daripada SVG. Contoh: `hero-beranda.svg`, `login.svg`, `unit-u01.svg`…`unit-u06.svg`, `fasilitas-rs.svg`, `fasilitas-puskesmas.svg`, `logo-rs-simulasi.svg`, `logo-puskesmas-simulasi.svg`, `sambutan-{peran}.svg`, `kosong-*.svg`, `error-403.svg`/`404`/`500`, `avatar-default.svg`.
- Panggil gambar lewat helper `site_image('slot')` / komponen `<x-ui.image name="..."/>` (`App\Support\SiteImages`) yang membaca `site_images` dulu, lalu `{slot}.jpg`, lalu `{slot}.svg`. Daftar slot yang bisa diunggah: `App\Support\SiteImageSlots`. Dengan begitu, mengganti gambar cukup lewat **/admin/tampilan** (upload) atau menimpa file dengan nama yang sama, tanpa mengubah kode.
- Daftar slot + ukuran rekomendasi dicatat di `docs/gambar.md` agar dosen tahu gambar apa yang bisa diganti.
- Semua `<img>` wajib punya `alt` Bahasa Indonesia, `loading="lazy"` (kecuali hero), dan ukuran tetap agar tidak bergeser. Foto unggahan dikonversi/dikompres (maks. lebar 1600px).
- **Dilarang**: gambar dari internet tanpa lisensi jelas, foto pasien/orang nyata tanpa izin, logo BPJS/Kemenkes/SATUSEHAT, dan logo universitas sebelum disetujui Prodi.

### 8.5 Komponen Blade
`resources/views/components/ui/`: `button` (primary/outline/ghost/danger), `card`, `stat` (dengan ikon), `chip` (info/success/warning/danger/gray), `table`, `input`, `select`, `textarea`, `modal`, `page-header`, `empty-state` (dengan ilustrasi), `progress`, `image`, `avatar`, `welcome-banner`, plus `sim/banner`, `sim/role-switcher`, `sim/facility-badge`.

Setiap daftar dan tabel wajib punya state kosong, loading (`wire:loading`/skeleton), dan error. Kontras teks minimal AA, target klik ≥ 36px. Responsif: utamakan komputer lab (≥1280px), nyaman di laptop 1366px, bisa dibuka di tablet.

## 9. Seeder & data contoh

- `RoleSeeder`, `UnitSeeder` (6 unit), `CourseSeeder` (12 MK + pemetaan §1 + contoh CPMK), `ChecklistTemplateSeeder` (kesiapan, penutupan, K3 dari Bab 7.2 & 8.2), `InventorySeeder` (alat Bab IV per unit), `RoomSeeder` (Ruang Praktik Terpadu 50 m²/20 orang, Area Komputer), `ReferenceCodeSeeder` (daftar kode latihan).
- `SimDatasetSeeder`: paket "RSU Sehat Bersama – Poli Umum & Rawat Inap" (fasilitas RS fiktif: poli, IGD, 2 bangsal + tempat tidur, pegawai, penjamin, tarif, 20 pasien, isi klinis & hasil penunjang fiktif, 1–2 jebakan) dan paket "Puskesmas Sukamaju" (Tahap 2: wilayah Desa A/B, posyandu, sasaran balita).
- `DemoSeeder` (lokal/demo saja): 1 kepala lab, 3 dosen, 1 laboran, 40 mahasiswa fiktif, 2 kelas, skenario contoh mengikuti **bukti praktik dokumen Bu Arum**:
  - U-01: "Pasien lama → rawat inap → pindah tempat tidur → pulang" (tanpa membuat no. RM baru)
  - U-02: "Telusuri berkas, lengkapi RME, finalisasi, lalu adendum"
  - Alur lintas unit: "Satu pasien dari pendaftaran sampai tagihan lunas dan masuk laporan"
- Jangan memakai nama dosen atau pejabat asli dari PDF panduan/dokumen dosen di data contoh.

## 10. Tahapan build

Cara kerja tiap langkah: **rancangan → backend (migrasi → model/enum/policy → action → test) → frontend (komponen Livewire + view) → cek tampilan di browser terhadap mockup.**

**Langkah 0 – Rancangan teknis (sekarang):** ERD Tahap 1 di `docs/erd/`, alur utama (sesi praktikum, alur satu pasien), kamus tabel dengan penjelasan sederhana. Disepakati user sebelum coding.

**Tahap 1 – MVP: "satu pasien dari loket sampai laporan"**
1. Fondasi: scaffold, auth (tanpa registrasi publik), 4 peran aplikasi, token desain ungu, layout publik/aplikasi/simulasi, komponen UI, gambar bawaan + `site_image()`
2. Data induk akademik & lab: pengguna (+ impor Excel), unit, MK, CPMK, semester, ruang
3. Kelas, kelompok, wizard skenario, rubrik + template
4. Sesi praktikum: booking ruang, presensi kode, workspace/sandbox, peran simulasi, paket data, **arsip lalu reset**, jejak aktivitas
5. Data induk simulasi (fasilitas, unit layanan, bangsal, tempat tidur, pegawai, penjamin, layanan, tarif)
6. **U-01** lengkap (registrasi → antrean → rawat jalan → penunjang → admisi → pindah → pulang)
7. **U-02** lengkap (indeks, berkas & tracer, RME, kode, kelengkapan, finalisasi + adendum, log akses)
8. **U-05B bagian tagihan & kasir** (layanan selesai → tagihan → pembayaran → kuitansi → rekap kas)
9. **U-03 bagian rekap, dasbor, laporan & ekspor** dari data U-01/U-02/U-05B
10. Pengumpulan, penilaian rubrik, rekap nilai + ekspor Excel/PDF
11. Lab (Panduan Bab 7.3 mewajibkan semuanya): jadwal/booking (bentrok & kapasitas), inventaris (+ QR & foto), peminjaman & pengembalian, pemeliharaan, laporan kerusakan, checklist kesiapan/penutupan/K3, logbook otomatis, laporan kegiatan
12. Beranda tiap peran + halaman publik + /admin/tampilan

**Tahap 2 – Modul lanjutan:** U-03 impor/validasi/kamus data + demo pertukaran data; U-05A SDM; U-05B lengkap (anggaran, belanja & utang, unit cost, rekonsiliasi); U-05C logistik; U-06 SIMPUS; pantau sesi langsung; cadangan & uji pemulihan.

**Tahap 3 – Pengembangan:** analitik nilai per CPMK, laporan semester untuk Prodi/Fakultas, fitur "Pengembangan" di dokumen Bu Arum (rekrutmen/kinerja, jurnal & buku besar, kode batang, dsb.), sandbox SATUSEHAT opsional.

**DITUNDA (menunggu konfirmasi mitra/dosen):** simulasi U-04 Mutu & Keselamatan Pasien; mutu lab (dokumen terkendali, 7 indikator Bab 9.1, audit kelayakan, RTL, survei kepuasan).

## 11. Definition of Done per fitur

- Migrasi, factory, seeder tersedia; `php artisan migrate:fresh --seed` berhasil.
- Policy, middleware, dan izin peran simulasi terpasang, dengan test untuk peran yang diizinkan dan ditolak.
- Test Pest untuk alur utama dan rumus (nilai rubrik, bentrok booking, tagihan = layanan × tarif saat transaksi, unit cost, saldo stok, cakupan program).
- **Uji penerimaan dokumen Bu Arum** untuk modul terkait lolos sebagai feature test:
  - U-01: pasien lama memakai no. RM lama, kunjungan dapat nomor baru, tempat tidur tidak bisa dipakai dua episode aktif.
  - U-02: RME bisa difinalisasi, koreksi menghasilkan adendum, pengguna tanpa hak tidak bisa melihat isi klinis.
  - U-03: baris impor salah bisa ditelusuri; rekap dasbor dan ekspor dengan filter yang sama menghasilkan angka yang sama.
  - U-05: kebutuhan tenaga bisa dihitung ulang; tagihan cocok dengan transaksi; pengiriman & penerimaan menghasilkan saldo tepat.
  - U-06: satu kegiatan bisa ditelusuri dari rencana sampai laporan; cakupan bisa dihitung ulang per sasaran, wilayah, periode.
  - Lintas unit: reset memulihkan data awal sesi; hasil kelas lain tetap bisa diakses sesuai peran; (Tahap 2) cadangan bisa dipulihkan di ruang uji.
- Tampilan sesuai token & mockup, ada unsur visual (§8.3), teks UI Bahasa Indonesia, state kosong/loading/error ada.
- Layar simulasi menampilkan banner; cetak/ekspor memuat label simulasi.
- `vendor/bin/pint` bersih.

## 12. Hal yang tidak boleh dilakukan

- Mengisi atau menyarankan data pasien nyata, termasuk untuk "contoh realistis".
- Memanggil API BPJS/SATUSEHAT/Kemenkes sungguhan.
- Membangun fitur yang ditunda (U-04, mutu lab) tanpa konfirmasi user.
- Menambah React/Inertia-React atau framework CSS lain selain Tailwind.
- Menyalin aset, logo, atau teks dari simrscendana.id atau situs lain; memakai gambar tanpa lisensi.
- Menampilkan logo/nama universitas dengan cara yang menyiratkan dokumen resmi sebelum disetujui Prodi.
- Menambahkan atribusi AI di commit/PR (lihat §0 Aturan Git).

## 13. Keputusan

**Sudah diputuskan**
- [x] Rancangan disetujui dosen (Des 2026)
- [x] Dokumen Bu Arum = acuan detail simulasi; deck = acuan visual + pilar B & C (22 Des 2026)
- [x] Warna dasar ungu sesuai warna fakultas, palet §8.1 (22 Des 2026; ganti bila fakultas memberi kode resmi)
- [x] U-04 dan mutu lab ditunda (22 Des 2026)
- [x] Tahap 1 = alur satu pasien U-01 → U-02 → tagihan U-05B → laporan U-03
- [x] Tampilan memakai ilustrasi; gambar bawaan buatan tim (SVG + ilustrasi raster), bisa diganti lewat /admin/tampilan (selesai Langkah 12)

**Masih terbuka**
- [ ] Nama final aplikasi (sementara: SILAKES)
- [ ] Kode warna resmi fakultas (bila ada)
- [ ] Konfirmasi mitra soal manajemen mutu (U-04 & mutu lab)
- [ ] Paket kasus/SOP/isi klinis fiktif dari dosen pengampu
- [ ] Format rubrik & bobot standar prodi; format ekspor nilai (SIAKAD?)
- [ ] Login: akun lokal vs SSO kampus
- [x] Tahap 1 diperiksa di hosting publik, bukan lokal (keputusan user 26 Des 2026; panduan `docs/hosting.md`)
- [ ] Penyedia hosting dan domain resmi untuk pemakaian sungguhan
- [ ] Kebijakan retensi data sesi (arsip/hapus di akhir semester)
