# ERD SILAKES — Tahap 1

> Rancangan database untuk **Tahap 1 (MVP): "satu pasien dari loket sampai laporan"**.
> Acuan: `AGENT.md` §5 dan §10. Status: **draf untuk disepakati** sebelum coding.

## Apa itu ERD?

**ERD (Entity Relationship Diagram)** adalah peta database.

- **Kotak** = satu tabel. Bayangkan satu *sheet* di Excel, misalnya sheet "Pasien".
- **Baris di dalam kotak** = kolom tabel, misalnya nama, tanggal lahir.
- **Garis** = hubungan antartabel, misalnya "satu pasien punya banyak kunjungan".

### Cara membaca garis

| Simbol di kode Mermaid | Arti | Contoh |
|---|---|---|
| `\|\|--o{` | satu ke banyak (boleh nol) | satu pasien punya nol atau banyak kunjungan |
| `\|\|--\|{` | satu ke banyak (minimal satu) | satu rubrik punya minimal satu kriteria |
| `\|\|--o\|` | satu ke nol-atau-satu | satu kunjungan punya maksimal satu RME |
| `}o--o{` | banyak ke banyak (lewat tabel penghubung/pivot) | satu mata kuliah bisa ke banyak unit, dan sebaliknya |

### Arti tanda di kolom

| Tanda | Kepanjangan | Arti sederhana |
|---|---|---|
| `PK` | Primary Key | "nomor KTP" baris itu, unik, biasanya `id` |
| `FK` | Foreign Key | kolom yang **menunjuk** ke tabel lain, misalnya `sim_patient_id` menunjuk ke pasien |
| `UK` | Unique Key | nilainya tidak boleh kembar, misalnya email |

### Catatan teknis

- Kolom bertipe `enum` di diagram **disimpan sebagai teks pendek (string)** di database, dan pilihan nilainya dijaga oleh *enum* PHP. Dengan begitu, menambah pilihan baru tidak perlu mengubah struktur tabel.

### Kolom standar yang tidak digambar (supaya diagram tidak penuh)

- Semua tabel punya `id`, `created_at`, `updated_at`.
- Tabel data master (pengguna, unit, mata kuliah, ruang, alat, data induk simulasi) juga punya `deleted_at` (*soft delete*: dihapus tapi masih bisa dipulihkan).
- **Semua tabel berawalan `sim_` punya `sim_workspace_id`** (lihat "Dua dunia data" di bawah). Kolom ini hanya digambar di file 03.

## Peta besar

```mermaid
flowchart LR
    A["01 Akun & Akademik<br/>pengguna, kelas, kelompok"] --> B["02 Skenario, Sesi & Nilai<br/>skenario, sesi, presensi, rubrik"]
    B --> W(["Workspace<br/>(sandbox per kelompok)"])
    W --> M["03 Data induk simulasi<br/>fasilitas, poli, bangsal, tarif"]
    M --> U1["04 U-01 Pelayanan<br/>pasien, kunjungan, antrean, rawat inap"]
    U1 --> U2["05 U-02 Rekam Medis<br/>berkas, RME, kode, adendum"]
    U1 --> U5["06 U-05B Tagihan & Kasir"]
    U1 --> U3["06 U-03 Rekap & Laporan"]
    U2 --> U3
    U5 --> U3
    L["07 Pengelolaan Lab<br/>booking, alat, checklist, logbook"] -.-> B
```

## Dua "dunia" data

| | Data kampus (global) | Data simulasi (per workspace) |
|---|---|---|
| Contoh | akun, kelas, jadwal ruang, alat lab, nilai | pasien fiktif, kunjungan, RME, tagihan |
| Nama tabel | biasa (`users`, `bookings`) | berawalan `sim_` (`sim_patients`) |
| Sifat | tetap, satu untuk semua | **setiap kelompok punya salinannya sendiri** |

**Analogi:** paket data simulasi itu seperti **dokumen master rumah sakit**. Setiap kelompok dapat **fotokopiannya sendiri**, itulah *workspace*. Mencoret-coret fotokopian tidak mengubah master, dan tidak mengganggu kelompok lain. **Reset** artinya fotokopian lama disimpan ke arsip dulu, lalu kelompok dapat fotokopian baru.

Secara teknis: setiap tabel `sim_*` punya kolom `sim_workspace_id`, dan Laravel otomatis memfilter data hanya milik workspace yang sedang dibuka (*global scope*).

## Keputusan desain penting (bahasa sederhana)

1. **Nomor RM ≠ nomor kunjungan.** No. RM (`SIM-000123`) melekat pada pasien dan tidak pernah berubah. Setiap kunjungan dapat nomor baru (`KJ-...`). Semua modul lain menyambung lewat **nomor kunjungan**.
2. **Harga dibekukan saat transaksi.** Saat layanan dicatat, harganya disalin ke `sim_visit_services.unit_price`. Kalau tarif naik bulan depan, tagihan lama tidak ikut berubah.
3. **Data final tidak ditimpa.** RME yang sudah final hanya bisa dikoreksi lewat **adendum**, dan versi lamanya disimpan. Pembayaran yang salah dikoreksi dengan **transaksi koreksi**, bukan dengan menghapus data.
4. **Satu tempat tidur tidak bisa dipakai dua pasien.** Riwayat hunian dicatat di `sim_bed_occupancies`. Kolom bantu `active_bed_id` diisi hanya selama pasien masih menempati tempat tidur itu, dan dibuat **unik**, sehingga database sendiri menolak kalau ada yang dobel.
5. **Dua lapis peran.** Peran aplikasi (mahasiswa/dosen/...) disimpan lewat paket spatie. Peran simulasi (petugas loket, kasir, ...) disimpan di `sim_role_assignments` per workspace.
6. **Dasbor dihitung, bukan disalin.** Angka dasbor U-03 dihitung langsung dari data kunjungan, RME, dan tagihan, sehingga selalu cocok dengan sumbernya. Laporan yang sudah **final** disimpan salinan angkanya (`result_snapshot`) supaya tidak berubah lagi.
7. **Nomor unik per workspace.** No. RM `SIM-000001` boleh ada di kelompok A dan kelompok B sekaligus, tapi tidak boleh kembar dalam satu kelompok. Indeksnya: `unique(sim_workspace_id, rm_number)`.
8. **Skenario memakai salinan rubrik.** Saat skenario dibuat dari template rubrik, rubriknya disalin. Mengubah template nanti tidak mengubah nilai yang sudah diberikan.
9. **Isi formulir RME disimpan sebagai JSON.** Formulir latihan bisa berbeda-beda (ringkasan masuk-keluar, catatan perkembangan, resume pulang), jadi isinya disimpan fleksibel dan bentuk formulirnya ditentukan di paket data.

## Daftar file

| File | Isi | Jumlah tabel |
|---|---|---|
| [01-akademik-dan-akun.md](01-akademik-dan-akun.md) | pengguna, peran, unit, mata kuliah, CPMK, semester, ruang, kelas, kelompok | 13 |
| [02-skenario-sesi-nilai.md](02-skenario-sesi-nilai.md) | skenario, paket data, sesi, presensi, workspace, peran simulasi, arsip, pengumpulan, rubrik, nilai | 19 |
| [03-simulasi-data-induk.md](03-simulasi-data-induk.md) | fasilitas, unit layanan, bangsal, tempat tidur, pegawai, penjamin, layanan, tarif, kode referensi | 9 |
| [04-u01-pelayanan.md](04-u01-pelayanan.md) | pasien, kunjungan, antrean, alih poli, rujukan, penunjang, layanan, admisi, hunian tempat tidur | 9 |
| [05-u02-rekam-medis.md](05-u02-rekam-medis.md) | berkas fisik, peminjaman (tracer), RME, adendum, kode, kelengkapan, log akses, pelepasan data | 8 |
| [06-u05b-tagihan-u03-laporan.md](06-u05b-tagihan-u03-laporan.md) | tagihan, rincian, pembayaran, laporan + rumus dasbor | 4 |
| [07-pengelolaan-lab.md](07-pengelolaan-lab.md) | booking, inventaris, checklist, logbook, gambar tampilan, jejak aktivitas | 8 |
| [08-alur-utama.md](08-alur-utama.md) | alur sesi praktikum, alur satu pasien, perubahan status, proses reset | — |

**Total Tahap 1: ± 70 tabel** (termasuk tabel pivot dan tabel bawaan paket).

### Tahap 2 (ditambah per langkah)

| File | Isi | Jumlah tabel |
|---|---|---|
| [09-u03-impor-validasi.md](09-u03-impor-validasi.md) | U-03 impor, kamus data, validasi & koreksi, rekap data impor, berkas latihan | 2 |
| [10-u03-pertukaran-data.md](10-u03-pertukaran-data.md) | U-03 demo pertukaran data (pemetaan, penerima tiruan, log pengiriman) + cek kepesertaan JKN tiruan | 2 |
| [11-u05c-logistik.md](11-u05c-logistik.md) | U-05C manajemen logistik (barang & pemasok, pengadaan, penerimaan, bets & kartu stok FEFO/FIFO, distribusi, opname, retur & penarikan, dasbor) | 2 |
| [12-u05b-keuangan-lanjutan.md](12-u05b-keuangan-lanjutan.md) | U-05B keuangan lanjutan (akun & pusat biaya, anggaran & realisasi, tagihan & utang pemasok, koreksi rincian tagihan & piutang, lembar biaya / unit cost, rekonsiliasi & laporan) | 2 |
| [13-u05a-sdm.md](13-u05a-sdm.md) | U-05A manajemen SDM (pegawai & organisasi, uraian jabatan, analisis beban kerja pola ABK Kes, jadwal & shift + pengganti, kehadiran/cuti/lembur + rekap lembur ke keuangan, dokumen & kompetensi, dasbor ketenagaan) | 2 |
| [14-u06-puskesmas.md](14-u06-puskesmas.md) | U-06 manajemen Puskesmas & program kesehatan (ruang simulasi Puskesmas, profil fasilitas & wilayah + tabel sasaran, register kunjungan & rujukan, profil program & kamus indikator, RUK/RPK & kalender, kegiatan & register sasaran, laporan bulanan + validasi V-1–V-5, evaluasi & RTL, cakupan ke U-03) | 2 |
| [15-pantau-sesi.md](15-pantau-sesi.md) | Pantau sesi langsung (progres langkah & hasil kerja per kelompok, aktivitas terakhir, tanda perlu perhatian, catatan observasi dosen, cetak daftar hadir & observasi) | 2 |
| [16-cadangan-pemulihan.md](16-cadangan-pemulihan.md) | Cadangan & pemulihan (cadangan basis data + dokumen, uji pemulihan di ruang uji SQLite K-1–K-6, catatan uji, pemulihan ruang simulasi sesi praktik, pemulihan penuh lewat terminal, jadwal harian) | 2 |
| [17-pembelajaran-lanjutan.md](17-pembelajaran-lanjutan.md) | Pembelajaran lanjutan (kunci jawaban disaring per unit + peran skenario, umpan balik otomatis ke mahasiswa setelah sesi ditutup, analitik nilai per CPMK + rekap kelas, laporan semester untuk Prodi/Fakultas) | 3 |
| [18-u05c-pengembangan.md](18-u05c-pengembangan.md) | U-05C pengembangan (kode batang Code 128 + pindai, usulan pemesanan ulang dengan titik pesan ulang, evaluasi pemasok E-1–E-4 dari transaksi, pemantauan suhu dengan sensor tiruan + penyimpangan, integrasi aset: aset dari penerimaan, mutasi, penghapusan, penyusutan → lembar biaya U-05B) | 9 |
| [19-u05a-pengembangan.md](19-u05a-pengembangan.md) | U-05A pengembangan (siklus pegawai: rekrutmen dari ABK, orientasi, pelatihan, kredensial + benturan B-5, penilaian kinerja, mutasi, akhir masa kerja) | 12 |
| [20-u05b-pengembangan.md](20-u05b-pengembangan.md) | U-05B pengembangan (jurnal berpasangan + buku besar, penggajian, klaim penjamin tiruan, laporan keuangan bulanan + tutup buku) | 9 |
| [21-u04-mutu.md](21-u04-mutu.md) | U-04 mutu & keselamatan pasien (master 75 indikator Bu Arum + impor, pengukuran otomatis/manual + validasi, dasbor mutu, tindak lanjut perbaikan, insiden + RCA, audit internal, register risiko, FMEA) | ± 18 |

## Yang sengaja belum ada di ERD ini

- ~~Ditunda: U-04 Mutu & Keselamatan Pasien, mutu lab~~ → dikonfirmasi Bu Arum 30 Des 2026: U-04 di [21-u04-mutu.md](21-u04-mutu.md), mutu lab menyusul (Langkah 28).
- **Tahap 2** (file terpisah mulai nomor 09, lihat tabel di atas): U-03 impor & validasi, U-05A SDM, U-05B anggaran/belanja/unit cost, U-05C logistik, U-06 Puskesmas, peminjaman alat, pemeliharaan, laporan kerusakan, cadangan.

Desainnya sudah menyiapkan sambungan untuk modul-modul itu (misalnya `sim_employees`, `sim_facilities` bertipe `puskesmas`), jadi nanti cukup ditambah tanpa membongkar yang lama.

## Pertanyaan untuk dosen (tidak menghambat, bisa pakai usulan dulu)

| Pertanyaan | Usulan sementara |
|---|---|
| Kelas rawat inap yang dipakai? | VIP, Kelas 1, Kelas 2, Kelas 3 |
| Jenis penjamin? | Umum (bayar sendiri), JKN (tiruan), Asuransi swasta (tiruan) |
| Formulir RME latihan apa saja? | Ringkasan masuk-keluar, catatan perkembangan terintegrasi, resume pulang |
| Status pulang rawat inap? | Sembuh/perbaikan, dirujuk, pulang atas permintaan sendiri, meninggal, lainnya |
