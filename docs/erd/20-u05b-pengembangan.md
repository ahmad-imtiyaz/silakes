# 20 · U-05B Pengembangan (Langkah 24)

> Acuan: dokumen Bu Arum, bagian **U-05B Manajemen Keuangan** baris *Pengembangan*: "Jurnal berpasangan, buku besar, laporan keuangan, penggajian, dan pengelolaan klaim dalam simulasi." Juga baris *Peran* U-05B ("Petugas unit, kasir, pengadaan, bagian keuangan, dan pejabat pemberi persetujuan"), tabel aliran **U-01 → U-05B**, **U-05A → U-05B**, **U-05C → U-05B**, uji penerimaan U-05 ("Tagihan cocok dengan transaksi"), dan kalimat urutan pengembangan. Melanjutkan rancangan [12 · U-05B keuangan lanjutan](12-u05b-keuangan-lanjutan.md), [18 · U-05C pengembangan](18-u05c-pengembangan.md) (aset & penyusutan), dan [19 · U-05A pengembangan](19-u05a-pengembangan.md) (pegawai baru, mutasi, akhir masa kerja).
> Status: **rancangan disepakati** (empat keputusan user 29 Des 2026); **backend jurnal + buku besar selesai (24-2)**, **tampilan jurnal + buku besar selesai (24-3)**, lihat *Catatan pembangunan 24-2* dan *24-3* di akhir. Rencana sub-langkah: 24-1 rancangan, 24-2 backend jurnal + buku besar, 24-3 tampilannya, 24-4 backend penggajian + klaim + laporan keuangan, 24-5 tampilannya + kunci jawaban + hasil kerja.

## Gambaran singkat

Teks Bu Arum untuk pengembangan U-05B **hanya berisi lima nama fitur**, tanpa rincian fungsi, keluaran, atau bukti praktik. Jadi hampir semua isi rancangan ini adalah **tafsiran**, termasuk kasus latihan dan angka kunci jawabannya (dibuat sendiri, ditandai *buatan sendiri*). Kata "dalam simulasi" dipakai sebagai batas: klaim memakai **verifikator tiruan** dan **tarif paket latihan**, bukan INA-CBG atau sistem BPJS sungguhan (AGENT.md §2 butir 4).

Langkah 24 sengaja dikerjakan **terakhir** di Tahap 3 karena jurnal mengambil transaksi dari semua modul yang sudah ada. Aplikasi tidak meminta mahasiswa mengetik ulang transaksi: setiap **dokumen sumber** (tagihan, kuitansi, tagihan pemasok, bukti kas keluar, penyusutan, daftar gaji, pembayaran klaim) diubah menjadi **usulan jurnal** yang diperiksa lalu diposting ke buku besar.

```
U-01 kunjungan → U-05B tagihan & kasir ─┐
U-05C pesanan → tagihan pemasok → BKK ──┤
U-05C aset → penyusutan PSY- ───────────┼→ Usulan jurnal → Posting → Buku besar → Neraca saldo → Laporan keuangan bulanan
U-05A pegawai + rekap lembur → Gaji DG- ┤                                                         (laba rugi, neraca, arus kas)
U-02 RME final berkode → Klaim KLM- ────┘
```

| Fitur | Isi singkat | Analogi |
|---|---|---|
| **A. Jurnal berpasangan** | Setiap transaksi dicatat dua sisi: debit dan kredit dengan jumlah sama. Usulan jurnal dibuat otomatis dari dokumen sumber, diperiksa Bagian Keuangan, lalu diposting. Jurnal umum manual (penyesuaian) disetujui Pemberi Persetujuan. Jurnal yang sudah diposting tidak bisa diubah, koreksinya lewat **jurnal balik** | Seperti timbangan: setiap rupiah yang masuk ke satu sisi harus tercatat juga di sisi lain |
| **B. Buku besar** | Kumpulan semua baris jurnal per akun: saldo awal, mutasi debit/kredit, saldo akhir, dan tautan ke dokumen asal. Ringkasannya adalah **neraca saldo** | Seperti buku tabungan per rekening: setiap baris punya tanggal, keterangan, dan saldo berjalan |
| **C. Laporan keuangan** | Setiap bulan disusun **neraca saldo, laporan laba rugi, neraca, dan laporan arus kas** dari buku besar. Sebelum ditetapkan ada pemeriksaan LK-1–LK-8 (seimbang, semua dokumen sudah dijurnal, kas/piutang/utang/aset cocok dengan catatan modul). Setelah disetujui, buku bulan itu ditutup | Seperti rapor akhir semester: disusun dari nilai harian, diperiksa wali kelas, lalu dikunci |
| **D. Penggajian** | Daftar gaji bulanan `DG-` disusun dari data pegawai U-05A: gaji pokok + tunjangan tetap (fiktif) + lembur dari rekap `RLB-` − potongan latihan, dengan prorata untuk pegawai yang masuk atau keluar di tengah bulan. Disetujui, dibayar, dicetak slip gajinya, dan bebannya masuk ke pusat biaya pegawai | Seperti uang saku bulanan yang dihitung dari hari masuk, ditambah uang lembur, dikurangi iuran kas kelas |
| **E. Pengelolaan klaim** | Tagihan yang ditanggung penjamin dikumpulkan per bulan pelayanan menjadi **berkas klaim** `KLM-`. Verifikator tiruan memberi hasil *layak / pending / tidak layak* beserta alasannya. JKN tiruan dibayar sesuai **tarif paket latihan** per kelompok kasus (muncul selisih dengan tagihan rumah sakit), asuransi dibayar sesuai tagihan. Pembayaran klaim melunasi piutang penjamin | Seperti mengajukan penggantian biaya ke kantor: kuitansi dikumpulkan, diperiksa, ada yang diganti penuh, ada yang diganti sesuai plafon, ada yang dikembalikan untuk dilengkapi |

## Pencocokan dengan teks dokumen Bu Arum

| Teks Bu Arum | Di SILAKES | Catatan |
|---|---|---|
| "Jurnal berpasangan" | Menu **Jurnal**: daftar dokumen sumber yang belum dijurnal → usulan jurnal debit/kredit dari pemetaan akun → posting; jurnal umum manual dengan persetujuan; jurnal balik; nomor `JU-`; jurnal saldo awal `SA-` dari paket | ✅ Keputusan 1 |
| "buku besar" | Menu **Buku Besar**: per akun (saldo awal, mutasi, saldo berjalan, dokumen asal) dan tab **Neraca saldo** per bulan; cetak & ekspor | Tafsiran bawaan 1–3 |
| "laporan keuangan" | Menu **Laporan Keuangan**: neraca saldo, laba rugi, neraca, arus kas per bulan; pemeriksaan LK-1–LK-8; penetapan oleh Pemberi Persetujuan menutup buku bulan itu; laporan final `LKB-` dibekukan, dicetak, diekspor | ✅ Keputusan 4. Format umum, tidak mengklaim mengikuti standar akuntansi tertentu |
| "penggajian" | Menu **Penggajian**: daftar gaji `DG-tahun-bulan` dari data pegawai U-05A, pemeriksaan PG-1–PG-4, persetujuan, pembayaran (bukti kas keluar `BKK-`), setoran potongan, slip gaji, rekap per pusat biaya | ✅ Keputusan 2. Potongan berupa persentase latihan, bukan aturan PPh 21 atau iuran resmi |
| "pengelolaan klaim dalam simulasi" | Menu **Klaim Penjamin**: daftar tagihan siap diklaim per penjamin + bulan pelayanan, berkas `KLM-`, pratinjau pemeriksaan VK-1–VK-5, verifikator tiruan, pembayaran klaim (bukti kas masuk `BKM-`), selisih tarif paket, tindak lanjut pending (klaim susulan) dan tidak layak (dialihkan ke tanggungan pasien) | ✅ Keputusan 3. Tanpa INA-CBG, tanpa sambungan BPJS |
| Peran U-05B: "Petugas unit, kasir, pengadaan, bagian keuangan, dan pejabat pemberi persetujuan." | **Tidak ada peran baru.** Bagian Keuangan menyusun jurnal, gaji, klaim, dan laporan; Pemberi Persetujuan menyetujui jurnal umum, jurnal balik, daftar gaji, dan laporan keuangan. Pimpinan hanya membaca laporan keuangan | Tafsiran bawaan 6 |
| Aliran **U-01 → U-05B**: "Layanan berstatus selesai menjadi rincian tagihan sesuai tarif berlaku." | Tagihan final menjadi jurnal pendapatan per akun pendapatan jenis layanan; pembayaran kasir dan pengalihan ke penjamin menjadi jurnal kas dan piutang | — |
| Aliran **U-05A → U-05B**: "Rekap lembur atau biaya tenaga yang disetujui menjadi bahan perhitungan biaya dan pembebanan unit." | Rekap lembur `RLB-` yang sudah diteruskan masuk ke daftar gaji; beban gaji dibebankan ke pusat biaya pegawai per tanggal (ikut mutasi); lembar biaya U-05B mendapat tombol **Tarik gaji & tunjangan** | Lembur tetap ditarik lewat tombol yang sudah ada agar tidak terhitung dua kali |
| Aliran **U-05C → U-05B**: pesanan, penerimaan, tagihan pemasok untuk pencocokan belanja; pemakaian untuk biaya unit | Tagihan pemasok yang disetujui menjadi jurnal belanja/aset dan utang; `BKK-` menjadi jurnal pelunasan utang; penyusutan `PSY-` dan penghapusan aset `PHA-` ikut dijurnal | — |
| Uji penerimaan U-05: "Tagihan cocok dengan transaksi." | Pemeriksaan LK-4–LK-7 mencocokkan buku besar dengan rekap kas, daftar piutang, daftar utang pemasok, dan register aset. Klaim mencocokkan tagihan dengan pembayaran penjamin per kunjungan | — |
| Urutan pengembangan: "Tambahkan integrasi sandbox dan otomasi lanjutan setelah seluruh latihan inti dapat dijalankan." | Usulan jurnal otomatis, daftar gaji dari data SDM, dan verifikator klaim tiruan termasuk "otomasi lanjutan". **Sandbox SATUSEHAT/BPJS tidak dibangun** (hanya atas permintaan eksplisit) | — |

## Keputusan user (29 Des 2026)

1. ✅ **Jurnal: usulan otomatis, diperiksa.** Bagian Keuangan menarik dokumen sumber yang belum dijurnal, aplikasi mengusulkan debit/kredit dari pemetaan akun, lalu usulan diperiksa dan diposting ke buku besar. Jurnal umum manual (penyesuaian) disetujui Pemberi Persetujuan. Jurnal yang sudah diposting tidak bisa diubah; koreksi lewat jurnal balik.
2. ✅ **Penggajian: gaji pokok + tunjangan + lembur − potongan latihan.** Gaji pokok dan tunjangan fiktif dari paket data, lembur dari rekap `RLB-`, potongan iuran dan pajak dengan persentase latihan tetap (bukan aturan PPh 21/BPJS resmi). Prorata untuk pegawai baru atau keluar, disetujui Pemberi Persetujuan, slip gaji dicetak, beban masuk ke pusat biaya.
3. ✅ **Klaim: JKN tarif paket latihan.** Berkas klaim per bulan pelayanan dari tagihan yang ditanggung penjamin. Syarat RME final dan berkode (menyambung U-02). Verifikator tiruan memberi hasil layak/pending/tidak layak beserta alasan. JKN tiruan dibayar sesuai tarif paket latihan per kelompok kasus (fiktif), sehingga muncul selisih tagihan rumah sakit vs klaim; asuransi dibayar sesuai tagihan. Pembayaran klaim mengurangi piutang penjamin.
4. ✅ **Laporan: neraca saldo, laba rugi, neraca, arus kas.** Empat laporan bulanan berformat umum. Sebelum ditetapkan ada pemeriksaan: seimbang, semua dokumen sumber sudah dijurnal, kas & piutang di buku besar cocok dengan rekap kas dan daftar piutang. Tidak mengklaim mengikuti standar akuntansi tertentu.

## Tafsiran bawaan (bisa dikoreksi user)

1. **Basis akrual sederhana.** Pendapatan diakui saat **tagihan pasien difinalisasi**, beban belanja saat **tagihan pemasok disetujui**, beban gaji saat **daftar gaji disetujui**, penyusutan saat **`PSY-` ditetapkan**. Kas bergerak saat kuitansi, `BKK-`, dan `BKM-` dibuat. Anggaran tetap memakai aturan rancangan 12 (realisasi = saat dibayar); keduanya sengaja berbeda dan dijelaskan di halaman Laporan Keuangan.
2. **Persediaan tidak dicatat di neraca (metode pembelian).** Pembelian obat, BMHP, dan barang umum langsung menjadi beban belanja saat tagihan pemasok disetujui, sama dengan pemetaan akun belanja yang sudah ada. Nilai persediaan tetap dibaca dari kartu stok U-05C. Penyesuaian persediaan akhir bulan tidak dibuat (lihat *Yang sengaja tidak dibuat*).
3. **Barang aset dikapitalisasi.** Baris tagihan pemasok untuk barang aset (akun anggaran `5.3.01` belanja modal) dijurnal ke **`1.3.01` Aset tetap peralatan**, bukan beban, lalu dibebankan bertahap lewat penyusutan. Realisasi anggaran tetap membaca `5.3.01`.
4. **Saldo awal di awal bulan lalu.** Paket memuat jurnal saldo awal `SA-0001` bertanggal hari pertama bulan lalu: kas dan bank dari paket (fiktif), piutang, utang pemasok, aset tetap, dan akumulasi penyusutan **dihitung dari data paket per tanggal itu**, dan ekuitas menjadi penyeimbang. Dokumen bertanggal sebelum saldo awal tidak dijurnal. Bulan lalu menjadi periode pertama yang bisa ditutup.
5. **Pengalihan ke penjamin lewat akun piutang.** Tagihan final selalu mendebit **Piutang pasien**. Pembayaran tunai/non-tunai di kasir mengkredit piutang pasien; pembayaran cara *penjamin* memindahkan piutang pasien ke **Piutang penjamin**. Pembayaran klaim melunasi piutang penjamin; selisih tarif paket masuk ke akun **Selisih klaim penjamin**. Dengan begitu pembayaran campuran (sebagian ditanggung, sebagian dibayar pasien) tetap tercatat tepat.
6. **Tanpa peran baru**, mengikuti daftar peran U-05B di teks. **Bagian Keuangan** menyusun jurnal, daftar gaji, berkas klaim, dan laporan; **Pemberi Persetujuan** menyetujui jurnal umum, jurnal balik, daftar gaji, dan penetapan laporan (tutup buku). **Pimpinan** hanya membaca laporan keuangan. Gaji pokok dan tunjangan pegawai adalah data induk pegawai yang diubah **Bagian SDM** di Data Pegawai.
7. **Posting usulan otomatis tanpa persetujuan kedua.** Dokumen sumbernya sudah melalui persetujuan di modul asalnya, jadi usulan jurnal otomatis cukup diperiksa dan diposting Bagian Keuangan. Jurnal umum manual dan jurnal balik tetap butuh persetujuan.
8. **Buku ditutup berurutan.** Bulan hanya bisa ditutup bila bulan sebelumnya (sejak saldo awal) sudah ditutup. Dokumen sumber yang tanggalnya jatuh di bulan yang sudah ditutup dijurnal dengan tanggal hari pertama bulan terbuka berikutnya dan diberi keterangan *terlambat*.

## Peran dan hak akses

| Tindakan | Bagian Keuangan | Pemberi Persetujuan | Kasir | Bagian SDM | Pimpinan | Dosen |
|---|---|---|---|---|---|---|
| Lihat Jurnal & Buku Besar | ✓ | ✓ | – | – | – | baca |
| Usulkan & posting jurnal otomatis | ✓ | – | – | – | – | – |
| Susun & ajukan jurnal umum / jurnal balik | ✓ | – | – | – | – | – |
| Setujui / tolak jurnal umum & jurnal balik | – | ✓ | – | – | – | – |
| Ubah pemetaan akun jurnal | ✓ | – | – | – | – | – |
| Ubah gaji pokok & tunjangan pegawai (Data Pegawai) | baca | – | – | ✓ | – | baca |
| Susun, ajukan, bayar daftar gaji; setor potongan | ✓ | – | – | – | – | – |
| Setujui / kembalikan daftar gaji | – | ✓ | – | – | – | – |
| Susun, ajukan berkas klaim; catat pembayaran klaim | ✓ | – | – | – | – | – |
| Alihkan klaim tidak layak ke tanggungan pasien (koreksi pembayaran jaminan yang sudah ada) | – | ✓ | – | – | ✓ | – |
| Lihat Laporan Keuangan | ✓ | ✓ | – | – | ✓ | baca |
| Ajukan penetapan laporan | ✓ | – | – | – | – | – |
| Setujui penetapan (tutup buku) | – | ✓ | – | – | – | – |

Izin baru (nama sementara, bisa disesuaikan di 24-2/24-4): `manage_journals` (Bagian Keuangan), `approve_journals` (Pemberi Persetujuan), `view_ledger` (Bagian Keuangan, Pemberi Persetujuan), `manage_payroll` (Bagian Keuangan), `approve_payroll` (Pemberi Persetujuan), `manage_claims` (Bagian Keuangan), `view_financial_statements` (Bagian Keuangan, Pemberi Persetujuan, Pimpinan), `close_books` (Pemberi Persetujuan). Persetujuan boleh memakai `approve_finance` yang sudah ada bila lebih sederhana. Semua menu baru hanya di ruang rumah sakit.

## Aturan perhitungan

### A. Akun dan pemetaan jurnal

- Jenis akun ditambah **`equity`** (ekuitas). Setiap akun punya **saldo normal** debit atau kredit (bawaan dari jenis; `1.3.02` Akumulasi penyusutan = kredit).
- Akun baru di paket: `2.1.02` Utang gaji, `2.1.03` Utang potongan gaji, `3.1.01` Ekuitas, `4.1.06` Selisih klaim penjamin (pendapatan; bisa bersaldo debit atau kredit), `5.4.01` Beban piutang tak tertagih, `5.4.02` Kerugian penghapusan aset.
- **Pemetaan akun jurnal** (di paket, bisa diubah Bagian Keuangan): akun kas tunai `1.1.01`, akun bank `1.1.02` (non-tunai, transfer, klaim, gaji), piutang pasien `1.2.01`, piutang penjamin `1.2.02`, utang pemasok `2.1.01`, dst. Akun pendapatan per jenis layanan dan akun belanja per barang memakai pemasangan yang sudah ada sejak Langkah 16.

### B. Dokumen sumber → usulan jurnal

| Dokumen sumber (modul) | Saat dijurnal | Debit | Kredit |
|---|---|---|---|
| Tagihan pasien final `TG-` (U-05B) | Tanggal finalisasi | `1.2.01` Piutang pasien (total) | Pendapatan per akun jenis layanan (per baris rincian; pusat biaya dari jenis layanan) |
| Koreksi rincian `KTG-` disetujui | Tanggal disetujui | Piutang pasien (bila +) / akun pendapatan baris (bila −) | Sebaliknya |
| Kuitansi tunai / non-tunai `KW-` | Tanggal bayar | `1.1.01` Kas / `1.1.02` Bank | `1.2.01` Piutang pasien |
| Kuitansi cara penjamin `KW-` | Tanggal bayar | `1.2.02` Piutang penjamin | `1.2.01` Piutang pasien |
| Koreksi pembayaran (baris negatif) | Tanggal koreksi | Kebalikan jurnal kuitansi asal | |
| Tagihan pemasok disetujui (U-05B/U-05C) | Tanggal disetujui | Akun belanja per baris (barang aset → `1.3.01`) | `2.1.01` Utang pemasok |
| Bukti kas keluar pemasok `BKK-` | Tanggal bayar | `2.1.01` Utang pemasok | Bank / Kas (sesuai cara bayar) |
| Penetapan penyusutan `PSY-` (U-05C) | Akhir bulan penyusutan | `5.2.04` Beban penyusutan (per pusat biaya aset) | `1.3.02` Akumulasi penyusutan |
| Penghapusan aset `PHA-` disetujui (U-05C) | Tanggal disetujui | `1.3.02` (akumulasi) + `5.4.02` (nilai buku) | `1.3.01` (nilai perolehan) |
| Daftar gaji `DG-` disetujui | Akhir bulan gaji | `5.2.01` Beban pegawai (per pusat biaya) | `2.1.02` Utang gaji (neto) + `2.1.03` Utang potongan |
| Pembayaran gaji `BKK-` | Tanggal bayar | `2.1.02` Utang gaji | Bank |
| Setoran potongan `BKK-` | Tanggal setor | `2.1.03` Utang potongan | Bank |
| Pembayaran klaim `BKM-` | Tanggal terima | Bank (jumlah diterima) | `1.2.02` Piutang penjamin (bagian penjamin kunjungan layak) ± `4.1.06` Selisih klaim |

- Satu dokumen sumber + satu peristiwa = **satu jurnal** (kunci unik; tidak bisa dijurnal dua kali). Dokumen yang jurnalnya sudah dibalik boleh dijurnal ulang.
- **Usulkan semua** membuat usulan untuk semua dokumen yang tersaring (per jenis, per bulan). Usulan bisa dihapus sebelum diposting. Posting bisa satu per satu atau sekaligus.
- **Seimbang wajib**: Σ debit = Σ kredit, minimal dua baris, jumlah > 0, akun aktif, tanggal di periode terbuka.
- **Jurnal umum manual** `JU-` (kind *umum*): disusun Bagian Keuangan dengan keterangan dan lampiran keterangan dokumen pendukung, diajukan → disetujui/ditolak Pemberi Persetujuan → otomatis terposting saat disetujui.
- **Jurnal balik**: membalik semua baris jurnal terposting dengan tanggal periode terbuka, wajib alasan, disetujui Pemberi Persetujuan. Jurnal asal ditandai *dibalik*.

### C. Buku besar dan neraca saldo

- Saldo akun pada tanggal T = Σ debit − Σ kredit semua baris jurnal **terposting** sampai T (dibalik tanda untuk akun bersaldo normal kredit).
- Buku besar per akun per periode: saldo awal (sebelum periode), baris mutasi urut tanggal + nomor jurnal, saldo berjalan, saldo akhir; setiap baris menautkan ke jurnal dan dokumen asal. Saringan pusat biaya.
- Neraca saldo per akhir bulan: semua akun dengan saldo ≠ 0 atau ada mutasi, kolom debit & kredit, total keduanya.

### D. Laporan keuangan bulanan

- **Laba rugi**: pendapatan (`4.x`) − beban (`5.x`) periode = **surplus/defisit**. Rincian per akun dan per pusat biaya (tab tambahan).
- **Neraca** per akhir bulan: aset (kas, bank, piutang, aset tetap − akumulasi penyusutan), kewajiban (utang pemasok, utang gaji, utang potongan), ekuitas (`3.1.01` + surplus/defisit kumulatif sejak saldo awal). Jurnal penutup tahunan tidak dibuat.
- **Arus kas** (metode langsung) dari baris jurnal akun kas & bank, dikelompokkan menurut jenis dokumen asal: operasi (penerimaan pasien, penerimaan klaim, pembayaran pemasok barang, gaji, potongan, jurnal umum kas), investasi (pembayaran tagihan pemasok yang barisnya barang aset). Saldo awal kas & bank + kenaikan bersih = saldo akhir di neraca.
- **Pemeriksaan sebelum penetapan** (blok = tidak bisa diajukan; peringatan = wajib catatan, ikut tercetak):

| Kode | Pemeriksaan | Sifat |
|---|---|---|
| LK-1 | Neraca saldo seimbang (Σ debit = Σ kredit) | Blok |
| LK-2 | Semua dokumen sumber bertanggal di bulan itu sudah dijurnal dan diposting | Blok |
| LK-3 | Tidak ada jurnal umum / jurnal balik yang masih menunggu persetujuan di bulan itu | Blok |
| LK-4 | Mutasi kas & bank di buku besar = penerimaan kasir + klaim − pembayaran pemasok − gaji − setoran potongan ± jurnal umum kas | Peringatan |
| LK-5 | Saldo piutang pasien dan piutang penjamin di buku besar = daftar piutang per akhir bulan | Peringatan |
| LK-6 | Saldo utang pemasok di buku besar = daftar utang pemasok per akhir bulan | Peringatan |
| LK-7 | Aset tetap & akumulasi penyusutan di buku besar = register aset; penyusutan bulan itu sudah ditetapkan | Peringatan |
| LK-8 | Neraca seimbang: aset = kewajiban + ekuitas | Blok |

- Bagian Keuangan **mengajukan penetapan** → Pemberi Persetujuan **menyetujui** (buku bulan itu ditutup, angka keempat laporan + hasil pemeriksaan dibekukan sebagai laporan final `LKB-tahun-bulan`) atau **mengembalikan** dengan catatan. Laporan bulan berjalan bisa dilihat kapan saja dengan tanda *sementara*.

### E. Penggajian

- Data gaji per pegawai (fiktif, di paket per profesi dan jabatan, bisa diubah Bagian SDM): **gaji pokok**, **tunjangan tetap**, dan **kelompok penggajian**: *gaji* (tetap & kontrak), *honorarium* (honorer: honor tetap, tanpa tunjangan dan tanpa iuran), *tidak digaji* (dokter mitra; jasa medis tidak dihitung).
- Pegawai baru hasil rekrutmen mendapat gaji pokok & tunjangan dari tabel paket per profesi/jabatan.
- Per pegawai per bulan:
  - **Hari dibayar** = hari kalender sejak mulai kerja sampai akhir masa kerja di bulan itu (prorata = hari dibayar ÷ hari dalam bulan).
  - **Gaji & tunjangan** = (gaji pokok + tunjangan) × prorata, dibulatkan ke rupiah.
  - **Lembur** = jumlah lembur pegawai itu di rekap `RLB-` bulan itu yang **sudah diteruskan ke keuangan**.
  - **Bruto** = gaji & tunjangan + lembur.
  - **Iuran latihan** = 3% × gaji & tunjangan (kelompok *gaji* saja).
  - **Pajak latihan** = 5% × (bruto − Rp4.500.000) bila positif.
  - **Neto** = bruto − iuran − pajak.
- Persentase dan batas di atas adalah **angka latihan dari paket**, dicatat di daftar gaji saat disusun (dibekukan), bukan aturan pajak atau iuran resmi.
- Beban dibebankan ke **pusat biaya pegawai per tanggal**: bila ada mutasi di tengah bulan, gaji dibagi menurut hari di setiap pusat biaya.
- Pemeriksaan daftar gaji:

| Kode | Pemeriksaan | Sifat |
|---|---|---|
| PG-1 | Ada lembur disetujui di bulan itu yang belum masuk rekap `RLB-` yang diteruskan | Peringatan (lembur itu tidak ikut dibayar) |
| PG-2 | Pegawai aktif kelompok *gaji/honorarium* tanpa gaji pokok | Blok |
| PG-3 | Pegawai masuk atau keluar di tengah bulan (prorata) | Info |
| PG-4 | Daftar gaji bulan itu sudah ada (bukan dibatalkan) | Blok |

- Alur: susun (draf, bisa *Hitung ulang*) → ajukan (angka dibekukan) → Pemberi Persetujuan setujui/kembalikan → Bagian Keuangan **bayar** (`BKK-`, satu bukti untuk total neto) → **setor potongan** (`BKK-`). Slip gaji per pegawai bisa dicetak setelah disetujui.
- Lembar biaya U-05B mendapat sumber baru **Tarik gaji & tunjangan** (daftar gaji disetujui, per pusat biaya + bulan, **tanpa lembur** karena lembur sudah ditarik dari `RLB-`).

### F. Klaim penjamin

- **Siap diklaim**: kunjungan bulan pelayanan dengan tagihan final/lunas yang punya pembayaran cara *penjamin* bersih > 0, penjamin bukan Umum, dan belum ada di berkas klaim aktif. Bagian penjamin per kunjungan = jumlah bersih pembayaran cara penjamin.
- **Berkas klaim** `KLM-` per penjamin + bulan pelayanan (jenis *reguler* atau *susulan*). Bagian Keuangan memilih kunjungan, melihat **pratinjau pemeriksaan**, lalu mengajukan. Verifikator tiruan (`MockClaimVerifier`, deterministik, tanpa sambungan keluar) langsung memberi hasil per kunjungan dengan aturan yang sama:

| Kode | Pemeriksaan | Hasil bila gagal |
|---|---|---|
| VK-1 | Kepesertaan aktif pada tanggal pelayanan (daftar kartu tidak aktif tiruan di paket; JKN saja) | Tidak layak |
| VK-2 | Kunjungan belum pernah diklaim di berkas lain yang tidak ditolak | Tidak layak (klaim ganda) |
| VK-3 | RME kunjungan sudah final | Pending |
| VK-4 | Ada kode diagnosis utama dan (JKN) masuk salah satu kelompok kasus latihan | Pending |
| VK-5 | Rawat inap: pasien sudah pulang (tanggal pulang tercatat) | Pending |

- **Jumlah disetujui** per kunjungan layak: JKN tiruan = **tarif paket latihan** sesuai kelompok kasus (kode diagnosis utama) + jenis rawat (+ kelas untuk rawat inap; kelas VIP dibayar tarif kelas 1); asuransi tiruan = bagian penjamin. **Selisih** = jumlah disetujui − bagian penjamin.
- **Pembayaran klaim**: Bagian Keuangan mencatat tanggal terima → `BKM-` sebesar total jumlah disetujui; piutang penjamin kunjungan layak lunas, selisih ke `4.1.06`.
- **Tindak lanjut**: kunjungan *pending* bisa diajukan lagi di **berkas susulan** setelah penyebabnya dibereskan (mis. RME difinalkan di U-02); kunjungan *tidak layak* dialihkan ke **tanggungan pasien** lewat koreksi pembayaran jaminan yang sudah ada (oleh Pemberi Persetujuan/Pimpinan, alasan otomatis menyebut nomor klaim), sehingga piutang pindah ke pasien. Penghapusan piutang memakai jurnal umum yang disetujui.
- **Daftar piutang** (rancangan 12) diperbaiki: piutang penjamin = pembayaran cara penjamin − pembayaran klaim per kunjungan − koreksinya.

## Tabel baru dan kolom tambahan

> Semua tabel punya `sim_workspace_id` (tidak digambar), terdaftar di `SimTables` (arsip, reset, cadangan). Status/jenis disimpan sebagai string + enum PHP. Nomor dibuat `SimNumberGenerator::financeNumber` (dan bentuk per bulan untuk `DG-`/`LKB-`, pola `PSY-`). Nama kolom & indeks bisa disesuaikan di 24-2/24-4.

```mermaid
erDiagram
    sim_accounts ||--o{ sim_journal_lines : ""
    sim_cost_centers |o--o{ sim_journal_lines : ""
    sim_journals ||--|{ sim_journal_lines : ""
    sim_journals |o--o| sim_journals : "membalik"
    sim_accounting_periods ||--o{ sim_journals : "bulan"
    sim_payrolls ||--|{ sim_payroll_lines : ""
    sim_employees ||--o{ sim_payroll_lines : ""
    sim_claims ||--|{ sim_claim_items : ""
    sim_visits ||--o{ sim_claim_items : ""
    sim_claim_tariffs |o--o{ sim_claim_items : "kelompok kasus"

    sim_journals {
        string journal_number "SA-0001 / JU-0001"
        date journal_date
        string period "2026-11"
        string kind "opening | auto | general | reversal"
        string source_type "bill | bill_adjustment | payment | supplier_invoice | supplier_payment | depreciation | asset_disposal | payroll | payroll_payment | deduction_remittance | claim_payment"
        bigint source_id "nullable"
        string source_number "nomor dokumen asal"
        string source_event "unik bersama source_type + source_id"
        text description
        string status "proposed | submitted | posted | rejected"
        bigint reverses_journal_id FK "nullable"
        boolean is_late "dokumen dari bulan tertutup"
        decimal total_debit
        decimal total_credit
        string posted_by "siapa, peran, kapan; approved_by untuk umum/balik"
    }
    sim_journal_lines {
        bigint sim_journal_id FK
        bigint sim_account_id FK
        bigint sim_cost_center_id FK "nullable"
        decimal debit
        decimal credit
        string description
    }
    sim_accounting_periods {
        string period "2026-11"
        string status "open | submitted | closed"
        string statement_number "LKB-2026-11"
        json checks "LK-1..LK-8 + catatan, dibekukan"
        json statements "neraca saldo, laba rugi, neraca, arus kas, dibekukan"
        string decided_by "pengaju, penyetuju, kapan, catatan"
    }
    sim_payrolls {
        string payroll_number "DG-2026-11"
        string period
        string status "draft | submitted | approved | returned | paid | cancelled"
        json settings "persentase & batas latihan, dibekukan"
        json checks "PG-1..PG-4"
        decimal total_gross
        decimal total_contribution
        decimal total_tax
        decimal total_net
        string payment_number "BKK- gaji, nullable"
        string remittance_number "BKK- setoran potongan, nullable"
    }
    sim_payroll_lines {
        bigint sim_payroll_id FK
        bigint sim_employee_id FK
        json cost_split "pusat biaya × hari"
        int days_paid
        decimal base_salary
        decimal allowance
        decimal overtime
        decimal gross
        decimal contribution
        decimal tax
        decimal net
    }
    sim_claim_tariffs {
        string code "RJ-01 / RI-01"
        string name
        string care_type "outpatient | inpatient"
        string bed_class "nullable"
        json diagnosis_codes
        decimal amount
    }
    sim_claims {
        string claim_number "KLM-0001"
        bigint sim_payer_id FK
        string service_month "2026-11"
        string kind "regular | resubmission"
        string status "draft | verified | paid | closed"
        datetime submitted_at
        decimal approved_amount
        string receipt_number "BKM-0001"
        date paid_on
    }
    sim_claim_items {
        bigint sim_claim_id FK
        bigint sim_visit_id FK
        bigint sim_bill_id FK
        decimal guarantor_amount "bagian penjamin"
        bigint sim_claim_tariff_id FK "nullable"
        decimal approved_amount
        decimal difference
        string result "eligible | pending | rejected"
        json reasons "VK-n + kalimat"
        string follow_up "resubmitted | transferred_to_patient | written_off | nullable"
    }
```

Kolom tambahan: `sim_accounts.normal_balance` (debit/kredit); `sim_employees.base_salary`, `allowance`, `payroll_group` (*salary/honorarium/none*). Pemetaan akun jurnal dan tarif paket latihan disimpan di pengaturan paket ruang (pola `HrSettings`/`PuskesmasSettings`) atau tabel di atas.

## Paket data (buatan sendiri, semua fiktif)

- **Akun baru** (lihat Aturan A) + saldo normal; **pemetaan akun jurnal**.
- **Saldo awal** hari pertama bulan lalu: Kas **Rp25.000.000**, Bank **Rp450.000.000**; piutang, utang pemasok, aset tetap & akumulasi dihitung dari data paket per tanggal itu; ekuitas = penyeimbang.
- **Gaji fiktif per profesi**: dokter umum Rp6.000.000, apoteker Rp5.000.000, perawat Rp3.500.000, analis laboratorium & radiografer Rp3.400.000, perekam medis Rp3.200.000, administrasi keuangan & tenaga teknis kefarmasian Rp3.000.000. **Tunjangan tetap**: bawaan Rp500.000; Dokter Poli Umum Rp750.000; Dokter Jaga IGD Rp1.000.000; Apoteker Penanggung Jawab Rp1.250.000; Kepala Ruang IGD Rp1.500.000. Honorer: honor tetap Rp2.500.000. Dokter spesialis mitra (PGW-003, PGW-004): tidak digaji.
- **Tarif paket latihan JKN tiruan** (bukan tarif INA-CBG):

| Kode | Kelompok kasus latihan | Jenis rawat | Kode diagnosis latihan | Tarif |
|---|---|---|---|---|
| RJ-01 | Infeksi saluran napas & demam | Rawat jalan | J06.9, J18.9, R50.9 | Rp120.000 |
| RJ-02 | Gangguan pencernaan | Rawat jalan | A09, K29.7 | Rp130.000 |
| RJ-03 | Kontrol penyakit kronis | Rawat jalan | I10, E11.9 | Rp180.000 |
| RJ-04 | Nyeri punggung & otot | Rawat jalan | M54.5 | Rp150.000 |
| RI-01 | Demam & infeksi | Rawat inap | A91, R50.9, J18.9 | kelas 3 Rp900.000 · kelas 2 Rp1.080.000 · kelas 1 Rp1.260.000 |
| RI-02 | Gangguan pencernaan | Rawat inap | A09, K29.7 | kelas 3 Rp800.000 · kelas 2 Rp960.000 · kelas 1 Rp1.120.000 |

  `Z00.0` (pemeriksaan umum) tidak masuk kelompok mana pun → VK-4 pending.
- **Kunjungan klaim bulan lalu** (riwayat baru, selesai, tagihan final dan sudah dialihkan ke penjamin di kasir):

| Pasien | Penjamin | Layanan & kode latihan | Tagihan | Keadaan berkas |
|---|---|---|---|---|
| SIM-000006 Fitri Handayani | JKN | Poli Umum: REG, KONS-UMUM, FARM-RESEP · J06.9 | Rp115.000 | RME final berkode |
| SIM-000007 Siti Rahmawati | JKN | Poli Umum: REG, KONS-UMUM, FARM-RESEP · K29.7 | Rp115.000 | RME final berkode |
| SIM-000010 Joko Susilo | JKN | Poli Penyakit Dalam: REG, KONS-SPES, LAB-GDS · E11.9 | Rp210.000 | RME final berkode |
| SIM-000017 Rina Marlina | JKN | IGD → rawat inap kelas 3 tiga hari: REG, IGD-TRIASE, LAB-DL, ADM-RI, KMR×3 · A91 | Rp740.000 | RME final berkode, sudah pulang |
| SIM-000019 Tri Wahyuni | JKN | Poli Umum: REG, KONS-UMUM · J06.9 | Rp100.000 | **RME masih draf** (jebakan) |
| SIM-000012 Lukman Hakim | JKN | Poli Umum: REG, KONS-UMUM · M54.5 | Rp100.000 | Kartu JKN **tidak aktif** (jebakan, kartu yang sama dengan jebakan cek kepesertaan) |
| SIM-000008 Hendra Wijaya | Asuransi | Poli Penyakit Dalam: REG, KONS-SPES · I10 | Rp175.000 | RME final berkode |

- **Kasus jurnal umum**: memo *Tagihan listrik bulan lalu (tiruan)* Rp4.800.000, dibayar lewat bank tanggal 20 bulan lalu, beban pusat biaya PB-10 Bagian Umum. Memo ini tampil di halaman Jurnal sebagai "transaksi tanpa dokumen di aplikasi".
- **Jebakan baru**: `claim_inactive_member` (SIM-000012) dan `claim_record_not_final` (SIM-000019).

Penambahan tujuh kunjungan riwayat mengubah beberapa hitungan paket (jumlah kunjungan riwayat, nomor kunjungan/kuitansi bulan lalu). Urutan pembuatan dijaga agar nomor yang dipakai kunci jawaban lama tidak bergeser (pola Langkah 16 dan 23); angka pasti dicatat di *Catatan pembangunan 24-4*.

## Bukti praktik buatan sendiri → kunci jawaban dosen

| Kode | Kasus | Hasil yang diharapkan |
|---|---|---|
| `u05b.journal_sources` | Jurnal dokumen sumber bulan lalu | Tidak ada dokumen sumber bulan lalu yang belum dijurnal; jurnal penyusutan bulan lalu **Dr 5.2.04 / Cr 1.3.02 Rp523.750** terposting |
| `u05b.general_journal` | Memo tagihan listrik bulan lalu | Jurnal umum **Dr 5.2.02 (PB-10) / Cr 1.1.02 Rp4.800.000**, disetujui Pemberi Persetujuan |
| `u05b.payroll` | Daftar gaji bulan lalu `DG-` | **25 pegawai** digaji (tanpa dua dokter mitra dan PGW-022 nonaktif); gaji & tunjangan **Rp114.050.000**, lembur **Rp425.000** (dari `RLB-` bulan lalu yang diteruskan di U-05A), bruto **Rp114.475.000**, iuran **Rp3.346.500**, pajak latihan **Rp725.000**, neto **Rp110.403.500**; disetujui dan dibayar. Contoh baris: PGW-016 Teguh bruto Rp4.070.000, neto Rp3.950.000; PGW-005 dr. Fajar bruto Rp7.250.000, iuran Rp210.000, pajak Rp137.500, neto Rp6.902.500 |
| `u05b.claim_jkn` | Berkas klaim JKN bulan lalu (6 kunjungan, tagihan Rp1.380.000) | **4 layak**: tagihan Rp1.180.000, tarif paket **Rp1.330.000**, selisih **+Rp150.000**; 1 pending, 1 tidak layak; pembayaran klaim Rp1.330.000 dicatat (`BKM-`) |
| `trap.claim_record_not_final` | SIM-000019 RME masih draf | **Pending** (VK-3), tidak ikut dibayar; bila RME difinalkan di U-02, kunjungan ini layak di berkas susulan (RJ-01 Rp120.000) |
| `trap.claim_inactive_member` | SIM-000012 kartu tidak aktif | **Tidak layak** (VK-1) dan dialihkan ke tanggungan pasien: piutang pasien SIM-000012 Rp100.000 |
| `u05b.claim_insurance` | Berkas klaim asuransi bulan lalu | SIM-000008 layak, dibayar sesuai tagihan **Rp175.000**, selisih Rp0 |
| `u05b.financial_statements` | Laporan keuangan bulan lalu | Pemeriksaan LK-1–LK-8 lolos (peringatan bercatatan), laporan `LKB-` ditetapkan Pemberi Persetujuan, neraca seimbang, surplus/defisit = pendapatan − beban |

Angka gaji di atas berlaku bila paket dimuat sesudah tanggal 7 (PGW-029 mulai kerja 7 hari sebelum tanggal muat; bila jatuh di bulan lalu, ia ikut digaji prorata dan kunci jawaban menghitung ulang dari aturan). Rangkaian kasus sengaja menyambung: rekap lembur yang diteruskan di U-05A → gaji; RME yang difinalkan di U-02 → klaim susulan; penyusutan di U-05C → jurnal; semuanya → laporan keuangan.

## Tambahan di luar teks (disebut terang-terangan)

- **Pemeriksaan LK-1–LK-8, PG-1–PG-4, VK-1–VK-5** (agar laporan, gaji, dan klaim bisa dicocokkan dan dinilai).
- **Tutup buku** per bulan dan laporan final yang dibekukan.
- **Slip gaji** per pegawai dan rekap gaji per pusat biaya; sumber baru **Tarik gaji & tunjangan** di lembar biaya.
- **Klaim susulan** dan pengalihan klaim tidak layak ke tanggungan pasien.
- **Daftar piutang** dan tab **Kas** di Rekonsiliasi & Laporan ikut membaca pembayaran klaim, gaji, dan setoran potongan.
- **Cetak** (semua berlabel simulasi): bukti jurnal, buku besar per akun, neraca saldo, keempat laporan keuangan, daftar gaji, slip gaji, bukti kas keluar gaji/setoran, berkas klaim, hasil verifikasi tiruan, bukti kas masuk klaim. **Ekspor** .xlsx/.csv untuk buku besar, neraca saldo, laporan keuangan, daftar gaji.
- **Kunci jawaban** 8 baris di atas + kartu **Hasil kerja**: jurnal diposting, jurnal umum disetujui, daftar gaji dibayar, berkas klaim diajukan, pembayaran klaim diterima, laporan keuangan ditetapkan (semua bertanda "(U-05B)").

## Halaman

Grup menu "Keuangan (U-05B)" ditambah 5 menu setelah Rekonsiliasi & Laporan, **urut teks Bu Arum** (hanya ruang RS):

| Menu | Rute | Isi |
|---|---|---|
| **Jurnal** | `keuangan/jurnal`, `keuangan/jurnal/{id}` | Tab *Belum dijurnal* (dokumen sumber per jenis & bulan, *Usulkan* / *Usulkan semua*, pratinjau debit-kredit, *Posting*), tab *Daftar jurnal* (saringan periode, jenis, status, nomor dokumen), tab *Jurnal umum* (susun, ajukan, setujui/tolak; memo transaksi tanpa dokumen); detail: baris, dokumen asal, jurnal balik; cetak bukti jurnal |
| **Buku Besar** | `keuangan/buku-besar` | Pilih akun + bulan (+ pusat biaya): saldo awal, mutasi, saldo berjalan, tautan jurnal & dokumen; tab *Neraca saldo*; cetak + ekspor |
| **Laporan Keuangan** | `keuangan/laporan-keuangan` | Pilih bulan: pemeriksaan LK-1–LK-8 dengan catatan, tab neraca saldo / laba rugi / neraca / arus kas, keterangan basis akrual vs anggaran, ajukan → setujui/kembalikan (tutup buku), daftar laporan final; cetak + ekspor (.xlsx empat lembar) |
| **Penggajian** | `keuangan/penggajian`, `keuangan/penggajian/{id}` | Daftar gaji per bulan, *Susun daftar gaji*; detail: pemeriksaan PG-1–PG-4, baris per pegawai (prorata, lembur dengan nomor `RLB-`), rekap per pusat biaya, ajukan → setujui/kembalikan → bayar → setor potongan; cetak daftar gaji, slip gaji, bukti kas keluar |
| **Klaim Penjamin** | `keuangan/klaim`, `keuangan/klaim/{id}` | Tab *Siap diklaim* (per penjamin + bulan pelayanan), tab *Berkas klaim*, tab *Tarif paket latihan*; detail: kunjungan + pratinjau VK-1–VK-5, ajukan, hasil verifikasi tiruan per kunjungan, catat pembayaran (`BKM-`), tindak lanjut pending (susulan) & tidak layak (alihkan ke pasien); cetak berkas, hasil verifikasi, bukti kas masuk |

Halaman lama yang berubah: **Akun, Pusat Biaya & Tarif** (jenis ekuitas, saldo normal, tab *Pemetaan jurnal*), **Biaya Layanan & Unit** (tombol *Tarik gaji & tunjangan*), **Rekonsiliasi & Laporan** (piutang penjamin dikurangi pembayaran klaim; tab Kas memuat klaim, gaji, setoran), **Data Pegawai** (gaji pokok, tunjangan, kelompok penggajian di formulir & detail; tab *Gaji* di siklus pegawai), **Tagihan & Kasir** (detail tagihan menampilkan status klaim kunjungan).

## Yang sengaja **tidak** dibuat

- INA-CBG, grouper, e-Klaim, V-Claim, SEP, dan sambungan BPJS/asuransi sungguhan (AGENT.md §2 butir 4). Tarif paket hanyalah tabel latihan.
- Aturan PPh 21, PTKP, iuran BPJS Kesehatan/Ketenagakerjaan resmi, THR, pesangon, jasa medis/remunerasi, dan pembayaran ke dokter mitra.
- Persediaan di neraca, harga pokok, dan penyesuaian persediaan akhir bulan (metode pembelian; nilai persediaan tetap di U-05C).
- Jurnal penutup tahunan, laporan perubahan ekuitas terpisah, catatan atas laporan keuangan, konsolidasi, dan format laporan BLUD/SAP (LRA, LO, LAK, LPE).
- Pajak atas pendapatan/belanja, rekonsiliasi bank dengan rekening koran, kas kecil, dan multi-mata uang.
- Penggajian dan klaim di ruang Puskesmas (kapitasi/non-kapitasi).

## Uji (Pest) yang harus lolos

- Jurnal: setiap jenis dokumen sumber menghasilkan usulan seimbang dengan akun sesuai tabel B; satu dokumen tidak bisa dijurnal dua kali; barang aset ke `1.3.01`; pembayaran penjamin memindahkan piutang; koreksi pembayaran membalik; jurnal umum butuh persetujuan; jurnal balik membebaskan dokumen untuk dijurnal ulang; posting ke bulan tertutup ditolak dan dokumen terlambat pindah ke bulan terbuka.
- Buku besar: saldo per akun = saldo awal + mutasi; neraca saldo seimbang; saldo awal paket seimbang dan cocok dengan register aset.
- Laporan keuangan: laba rugi = pendapatan − beban; neraca seimbang dengan surplus kumulatif; arus kas = perubahan kas & bank; LK-2 menangkap dokumen belum dijurnal; LK-5/LK-6/LK-7 menangkap selisih; tutup buku berurutan dan membekukan angka.
- Penggajian: kasus paket menghasilkan angka kunci jawaban; prorata pegawai baru/keluar; mutasi membagi pusat biaya; lembur hanya dari `RLB-` yang diteruskan (PG-1); honorer & mitra; daftar ganda ditolak; slip = baris; tarik gaji di lembar biaya tanpa lembur.
- Klaim: siap diklaim hanya bagian penjamin; VK-1–VK-5; tarif paket per kelompok + kelas; selisih; pembayaran melunasi piutang penjamin; klaim ganda tidak layak; susulan setelah RME final; pengalihan ke pasien memindahkan piutang; daftar piutang berkurang.
- Izin per peran (diizinkan & ditolak), jejak aktivitas setiap posting/persetujuan/pembayaran/penetapan, tabel baru ikut arsip/reset/cadangan, menu tersembunyi di ruang Puskesmas.

## Pembagian langkah

| Langkah | Isi |
|---|---|
| **24-1** | Rancangan ini |
| **24-2** | Backend jurnal + buku besar: akun & saldo normal, pemetaan, saldo awal `SA-`, pemeta dokumen sumber → usulan (tagihan, KTG, kuitansi, tagihan & pembayaran pemasok, penyusutan, penghapusan aset), posting, jurnal umum + persetujuan, jurnal balik, periode, buku besar & neraca saldo, paket, test |
| **24-3** | Tampilan Jurnal + Buku Besar + tab Pemetaan jurnal + cetak/ekspor; test tampilan; cek di browser |
| **24-4** | Backend penggajian (data gaji pegawai, daftar gaji, bayar, setor, sumber lembar biaya), klaim (tarif paket, kunjungan klaim paket, verifikator tiruan, pembayaran, tindak lanjut, daftar piutang), laporan keuangan (pemeriksaan LK, tutup buku), jurnal dari gaji & klaim, test |
| **24-5** | Tampilan Penggajian, Klaim Penjamin, Laporan Keuangan + cetak/ekspor; Data Pegawai & halaman lama yang berubah; kunci jawaban; hasil kerja; test tampilan; cek di browser |

## Catatan pembangunan 24-2

Hal yang diputuskan saat membangun (tafsiran kecil, bisa dikoreksi user):

1. **Nama kolom**: kunci "satu dokumen satu jurnal" disimpan di `sim_journals.source_key` (`jenis:id`, unik per ruang), bukan `source_event`. Status jurnal ditambah `draft` (jurnal umum yang belum diajukan). Kolom `support_note` = keterangan dokumen pendukung jurnal umum, `reason` = alasan jurnal balik.
2. **Penomoran**: usulan otomatis belum bernomor dan mendapat `JU-` saat **diposting**; jurnal umum mendapat `JU-` saat **diajukan**; jurnal balik saat **diajukan**. Saldo awal `SA-0001`. Jadi nomor `JU-` urut waktu kejadian di buku, bukan waktu dokumen.
3. **Usulan tidak bisa diubah**: bila akunnya salah, hapus usulan, perbaiki pemetaan/pemasangan akun, lalu usulkan ulang. Dokumen yang pemasangan akunnya belum lengkap (jenis layanan tanpa akun pendapatan, barang tanpa akun belanja) **dilewati dan dilaporkan** per dokumen, dokumen lain tetap terusul.
4. **Jurnal balik disetujui** mengosongkan `source_key` jurnal asal, sehingga dokumennya kembali ke daftar "belum dijurnal" dan bisa dijurnal ulang. Saldo awal dan jurnal balik tidak bisa dibalik; hanya satu jurnal balik yang boleh menunggu per jurnal.
5. **Bulan tertutup**: dokumen bertanggal di bulan yang sudah ditutup dijurnal pada hari pertama bulan terbuka berikutnya dan ditandai *terlambat* (`is_late`, tanggal asli tetap di `source_date`). Jurnal umum & jurnal balik bertanggal di bulan tertutup, sebelum saldo awal, atau setelah hari ini ditolak. Tutup buku sendiri dibangun di 24-4.
6. **Tagihan pemasok** dijurnal pada tanggal **disetujui** (`decided_at`), sesuai tabel B. Catatan untuk LK-6 di 24-4: bandingkan saldo `2.1.01` dengan tagihan yang **sudah disetujui** dan belum dibayar, bukan dengan daftar utang menu Belanja (yang juga memuat tagihan tercatat/diajukan).
7. **Penghapusan aset** memakai akumulasi = nilai perolehan − nilai buku saat disetujui. Ini mengandaikan penyusutan bulan-bulan sebelumnya sudah dijurnal; bila belum, selisihnya akan terlihat di pemeriksaan LK-7 (24-4).
8. **Pusat biaya** hanya disimpan pada baris akun pendapatan & beban (baris neraca tanpa pusat biaya), juga di jurnal umum.
9. **Saldo awal `SA-0001`** (hari pertama bulan lalu) disusun saat paket dimuat, setelah semua riwayat: kas Rp25.000.000 & bank Rp450.000.000 dari paket; aset tetap = nilai perolehan aset yang diperoleh sebelum tanggal itu dan belum dihapus; akumulasi = penyusutan s.d. akhir bulan sebelumnya (`DepreciationSchedule`); piutang/utang dari dokumen riwayat bertanggal sebelum saldo awal (aturan jurnal yang sama, hanya baris piutang/utang); ekuitas penyeimbang. Dengan paket RSU: aset tetap Rp33.660.000, akumulasi Rp16.040.000, ekuitas Rp492.620.000.
10. **Riwayat paket sesudah saldo awal ikut menunggu dijurnal**, mis. tagihan SIM-000014 dan dua kuitansi gandanya. Di buku besar, piutang pasien jadi bersaldo kredit Rp100.000 sampai pembayaran ganda dikoreksi. Ini sengaja: jebakan `duplicate_payment` ikut terlihat di buku besar.
11. **Neraca saldo**: jurnal saldo awal selalu masuk kolom *saldo awal*, bukan mutasi, walau tanggalnya hari pertama bulan pertama. Bulan buku yang bisa dipilih: dari bulan saldo awal sampai bulan berjalan.
12. **Izin**: `manage_journals` (Bagian Keuangan: usulkan, posting, jurnal umum, jurnal balik, pemetaan), `approve_journals` (Pemberi Persetujuan), `view_ledger` (keduanya). Kasir dan Pimpinan tidak melihat jurnal; Pimpinan nanti melihat laporan keuangan (24-4).
13. **Kasus jurnal umum** dibaca dari paket `general_journal_cases`: tagihan utilitas tiruan `UTL-SIM-0001` hari ke-20 bulan lalu, Rp4.800.000, Dr `5.2.02` PB-10 / Cr `1.1.02`. Hasil yang diharapkan disimpan di `expected_results['U-05B']['ledger']` (saldo awal, jurnal penyusutan bulan lalu Rp523.750, jurnal umum utilitas). Baris kunci jawaban dibuat di 24-5.

## Catatan pembangunan 24-3

Tampilan menu **Jurnal** dan **Buku Besar** (tambahan kecil di luar rancangan ditandai *tambahan*):

1. **Menu**: *Jurnal* dan *Buku Besar* tampil setelah Rekonsiliasi & Laporan, hanya di ruang RS, untuk peran dengan `view_ledger` (Bagian Keuangan, Pemberi Persetujuan). **Dosen pengampu juga membaca** (izin `view_ledger` masuk daftar baca dosen), tanpa tombol tindakan. Kasir dan Pimpinan tidak melihat menu ini.
2. **Jurnal › Belum dijurnal**: kotak tiga langkah (usulkan → periksa → posting); kartu *Usulan menunggu posting* (centang, *Hapus terpilih*, *Posting terpilih*, *Posting semua*) dengan baris debit-kredit tiap usulan; daftar dokumen sumber dengan saringan jenis + bulan, pratinjau debit-kredit yang bisa dibuka-tutup sebelum diusulkan, *Usulkan terpilih* / *Usulkan semua*. Dokumen yang gagal diusulkan (mis. akun layanan belum dipasang) tampil sebagai peringatan dengan alasannya. Nomor dokumen asal menaut ke halaman sumbernya bila peran boleh membukanya (`JournalSourceLinks`).
3. **Jurnal › Daftar jurnal**: saringan bulan buku (bawaan bulan berjalan), jenis, status, pencarian nomor/dokumen/keterangan; cetak & ekspor **buku jurnal** satu bulan (*tambahan*: rancangan hanya menyebut cetak bukti jurnal).
4. **Jurnal › Jurnal umum & balik**: kartu kasus latihan dari paket (dokumen tiruan, tanggal, jumlah, keterangan, status sudah/belum disusun) **tanpa menyebut akunnya**, supaya mahasiswa memilih sendiri; tombol *Susun dari kasus ini*. Daftar jurnal umum + jurnal balik, yang menunggu persetujuan di atas.
5. **Formulir jurnal umum** (`keuangan/jurnal/umum/baru`, ubah draf `…/{id}/ubah`): tanggal (bulan terbuka), keterangan, dokumen pendukung, 2–20 baris (akun dikelompokkan per jenis, pusat biaya hanya aktif untuk akun pendapatan/beban), jumlah debit/kredit langsung + chip *Seimbang* / *Selisih*; *Simpan draf* atau *Simpan & ajukan*. Dari kasus, tanggal dan keterangan terisi otomatis. Kotak *Ingat aturan debit-kredit* hanya berisi aturan umum, bukan jawaban kasus.
6. **Detail jurnal**: status + langkah berikutnya, dokumen asal (tertaut), penyusun/pengaju/pemutus/pemosting dengan peran simulasinya, baris debit-kredit (baris kredit menjorok), chip seimbang. Tindakan sesuai status dan peran: posting/hapus usulan, ubah/ajukan/hapus draf, setujui/tolak (alasan wajib) oleh Pemberi Persetujuan, **ajukan jurnal balik** (alasan + tanggal, bawaan hari ini) untuk jurnal terposting yang belum dibalik; jurnal saldo awal tidak bisa dibalik. Cetak **bukti jurnal** dengan tanda tangan disusun/disetujui/diposting.
7. **Buku Besar › Buku besar per akun**: pilih bulan buku + akun (bawaan akun kas) + pusat biaya (hanya akun pendapatan/beban); kartu saldo awal, mutasi debit, mutasi kredit, saldo akhir; tabel saldo awal → mutasi (tertaut ke jurnal & dokumen asal) → saldo berjalan **dibaca menurut saldo normal**; saldo yang berlawanan dengan saldo normal berwarna merah (mis. piutang pasien karena pembayaran ganda SIM-000014).
8. **Buku Besar › Neraca saldo**: saldo awal, mutasi, saldo akhir per akun (debit/kredit), jumlah, pemeriksaan seimbang; klik kode akun membuka buku besarnya. Hanya jurnal terposting yang dihitung.
9. **Cetak & ekspor** (`SimLedgerController`, `LedgerReports`): neraca saldo, buku besar satu akun, buku jurnal satu bulan (cetak + .xlsx/.csv), bukti jurnal (cetak). Angka layar dan cetak dibaca dari objek yang sama (`Ledger`); sisi debit/kredit yang nol dikosongkan di cetak & ekspor seperti di layar. Semua memuat label DATA SIMULASI.
10. **Akun, Pusat Biaya & Tarif**: tab baru *Pemetaan jurnal* (15 kunci, dipakai untuk apa, jenis akun yang diterima, pilihan akun aktif yang jenisnya sesuai; diubah Bagian Keuangan, peran lain hanya melihat; berlaku untuk usulan berikutnya). Daftar akun mendapat kolom *Saldo normal*; formulir akun mendapat pilihan saldo normal (*Sesuai jenis akun* / Debit / Kredit) untuk akun pengurang seperti akumulasi penyusutan. **Jenis akun yang sudah dipakai di baris jurnal tidak bisa diubah** (aturan yang sama dengan akun yang dipakai layanan/barang/anggaran).
11. Ruang yang dimuat sebelum fitur ini (tanpa `SA-0001`) menampilkan keadaan kosong *Saldo awal jurnal belum ada* dengan saran arsipkan lalu reset; formulir jurnal umum memberi 404.


## Catatan pembangunan 24-4

Backend penggajian, klaim penjamin, laporan keuangan & tutup buku. Aturan kecil yang tidak tertulis di rancangan (tafsiran) dicatat di sini:

**Penggajian**

1. **Kolom gaji pegawai**: `sim_employees.base_salary`, `allowance`, `payroll_group` (`salary` gaji bulanan, `honorarium` honor tetap, `none` tidak digaji). Diisi dari tabel paket `payroll_settings` per profesi + jabatan: tenaga mitra tidak digaji, tenaga honorer menerima honor tetap Rp2.500.000 tanpa tunjangan. **Pegawai baru dari rekrutmen dan pegawai yang ditambah manual** mendapat angka dari tabel yang sama; Bagian SDM bisa mengubahnya lewat formulir pegawai (isian tampil di 24-5).
2. **Siapa yang digaji** satu bulan: kelompok gaji ≠ tidak digaji, mulai kerja paling lambat akhir bulan, dan masih aktif **atau** punya tanggal akhir masa kerja di bulan itu atau sesudahnya. Pegawai nonaktif tanpa tanggal akhir tidak dibayar. Hari terakhir dibayar = tanggal akhir masa kerja, atau hari kerja terakhir di `AMK-` yang sudah ditetapkan.
3. **Prorata** = (gaji pokok + tunjangan) × hari dibayar ÷ jumlah hari kalender bulan itu, dibulatkan ke rupiah. **Iuran latihan 3%** hanya untuk kelompok gaji, dari gaji setelah prorata (tanpa lembur); **pajak latihan 5%** dari bruto di atas Rp4.500.000, juga untuk honorer.
4. **Lembur** diambil dari rekap `RLB-` yang sudah diteruskan Bagian SDM untuk bulan kerja lembur itu. Lembur disetujui yang belum masuk rekap muncul di **PG-1** (peringatan, tidak ikut dibayar). Hitung ulang daftar gaji draf/dikembalikan membaca rekap terbaru.
5. **Pembagian beban per pusat biaya** menurut hari: mutasi `MPG-` yang sudah ditetapkan/diterapkan memindahkan pusat biaya mulai tanggal efektifnya; lembur dibebankan ke pusat biaya rekapnya.
6. **Pemeriksaan**: PG-1 lembur belum direkap (peringatan), PG-2 gaji pokok kosong (blok), PG-3 prorata (info), PG-4 sudah ada daftar gaji lain yang tidak batal untuk bulan itu (blok, juga menolak penyusunan kedua). Semua pemeriksaan disimpan, termasuk yang lolos (rinciannya kosong).
7. **Bulan gaji**: bulan berjalan boleh disusun (gaji dibayar akhir bulan), bulan yang belum berjalan dan bulan sebelum saldo awal jurnal ditolak. Nomor `DG-tahun-bulan`; bila daftar sebelumnya dibatalkan, nomor berikutnya `DG-tahun-bulan-2`, `-3`, dst.
8. **Tanggal jurnal beban gaji** = akhir bulan gaji, atau tanggal disetujui bila lebih awal (daftar gaji bulan berjalan). Pembayaran gaji dan setoran potongan memakai nomor `BKK-` (urutan bersama pembayaran pemasok) dan dijurnal pada tanggal bayar/setor.
9. **Lembar biaya**: sumber baru *Gaji & tunjangan (penggajian)* menjumlah bagian gaji per pusat biaya dari daftar gaji disetujui/dibayar bulan itu **tanpa lembur**, supaya tidak dobel dengan tombol tarik lembur (U-05A). Tombolnya di layar dibuat di 24-5.
10. **Izin**: `view_payroll` (*tambahan*, Bagian Keuangan, Pemberi Persetujuan, dosen), `manage_payroll` (Bagian Keuangan), `approve_payroll` (Pemberi Persetujuan). Mengembalikan daftar gaji wajib beralasan.

**Klaim penjamin**

11. **Kunjungan siap diklaim**: tagihan final/dibayar sebagian/lunas yang punya pembayaran cara penjamin. Bagian penjamin = jumlah pembayaran penjamin setelah koreksinya. Penjamin berkas = penjamin tagihan; **bulan pelayanan = bulan kunjungan didaftarkan**. Berkas *reguler* memuat kunjungan yang belum pernah masuk berkas mana pun; berkas *susulan* memuat kunjungan yang hasil terakhirnya pending dan belum ditindaklanjuti. Kunjungan yang sedang ada di draf lain tidak ditawarkan.
12. **Verifikator tiruan** (`MockClaimVerifier`, tanpa HTTP, hasil tetap): VK-1 kartu JKN tiruan tidak aktif (daftar `mock_services.jkn_inactive` paket) → tidak layak; VK-2 kunjungan sudah diklaim di berkas lain yang **bukan draf** dengan hasil layak/tidak layak → tidak layak; VK-3 RME belum final, VK-4 tidak ada diagnosis utama atau (JKN) kodenya tidak masuk kelompok kasus, VK-5 rawat inap belum pulang → pending. Nomor rujukan `TIRUAN-VRF-…`. Alasan per pemeriksaan disimpan lengkap (lolos/gagal + pesan).
13. **Tarif paket latihan JKN** dicari dari kode diagnosis utama + jenis rawat (rawat inap bila kunjungan rawat inap atau punya admisi) + kelas tempat tidur terakhir (VIP dihitung kelas 1, tanpa kelas → kelas 3). Asuransi disetujui sebesar bagian penjamin. Selisih = disetujui − bagian penjamin.
14. **Pembayaran klaim** dicatat sekali per berkas (`BKM-`, awalan baru) sebesar jumlah disetujui; tanggal terima tidak boleh sebelum berkas diajukan dan tidak melewati hari ini. Daftar piutang kini **mengurangi piutang penjamin** dengan bagian penjamin kunjungan layak yang klaimnya sudah dibayar.
15. **Dialihkan ke tanggungan pasien** (kunjungan tidak layak) dilakukan pemegang izin koreksi pembayaran (Pemberi Persetujuan, Pimpinan): pembayaran penjamin dikoreksi lewat koreksi pembayaran Tahap 1 dengan alasan otomatis, sehingga tagihan kembali bersisa dan masuk piutang pasien.
16. **Status berkas**: Draf → Diverifikasi → Dibayar → **Selesai** bila tidak ada lagi yang perlu dibayar (sudah dibayar atau disetujui nol) dan semua kunjungan pending/tidak layak sudah ditindaklanjuti (diajukan ulang atau dialihkan ke pasien).
17. **Izin**: `view_claims` (*tambahan*, Bagian Keuangan, Pemberi Persetujuan, Pimpinan, dosen), `manage_claims` (Bagian Keuangan). Laporan kas & ringkasan kas U-05B kini memuat klaim diterima, pembayaran gaji, dan setoran potongan.

**Laporan keuangan & tutup buku**

18. **Empat laporan** dihitung langsung dari jurnal terposting (`FinancialStatements`): neraca saldo; laba rugi per akun + per pusat biaya; neraca dengan ekuitas = akun ekuitas + **surplus/defisit kumulatif sejak saldo awal** (tanpa jurnal penutup); arus kas metode langsung dari baris akun kas & bank, dikelompokkan menurut dokumen asal. Bagian **investasi** = porsi barang aset pada pembayaran pemasok. Saldo akhir arus kas selalu dicocokkan dengan kas & bank di neraca.
19. **Pemeriksaan LK**: LK-4 mutasi kas & bank vs dokumen kas bulan itu (kasir tunai/non-tunai, klaim, pemasok, gaji, setoran, ± jurnal umum yang menyentuh kas); LK-5 piutang pasien & penjamin vs daftar piutang per akhir bulan (kelebihan bayar disebut terpisah); LK-6 `2.1.01` vs tagihan pemasok **disetujui** yang belum dibayar; LK-7 aset tetap & akumulasi vs register aset (penyusutan s.d. bulan itu) + penyusutan bulan itu sudah ditetapkan. LK-1, LK-2, LK-3, LK-8 memblokir; LK-4–LK-7 peringatan yang wajib diberi catatan (min. 5 karakter).
20. **Bulan yang bisa ditetapkan**: sejak bulan saldo awal, sudah berakhir, dan **berurutan** (bulan sebelumnya harus sudah ditutup). Bulan berjalan tampil sebagai laporan sementara.
21. **Selama diajukan** (*tambahan*), posting usulan, jurnal umum, dan jurnal balik bertanggal bulan itu ditolak, supaya angka yang diperiksa Pemberi Persetujuan tidak berubah. Mengembalikan wajib beralasan dan membuka bulan lagi.
22. **Penetapan** (`close_books`, Pemberi Persetujuan) menghitung ulang dari buku besar, membekukan keempat laporan + hasil pemeriksaan + catatan di `sim_accounting_periods`, memberi nomor `LKB-tahun-bulan`, dan menutup buku. Dokumen bertanggal bulan tertutup sesudahnya dijurnal terlambat di bulan terbuka berikutnya (aturan 24-2). Mengajukan memakai izin `manage_journals` (Bagian Keuangan); membaca laporan `view_financial_statements` (Bagian Keuangan, Pemberi Persetujuan, Pimpinan, dosen).
23. **Paket**: 7 kunjungan riwayat bulan lalu untuk klaim (6 JKN + 1 asuransi) ditambahkan di **akhir** riwayat. Pasien Poli Umum J06.9 diganti dari SIM-000001 (rancangan awal) ke **SIM-000006**, karena SIM-000001 sudah punya kunjungan riwayat latihan RME draf dan latihan U-01/U-02/U-05B lama menganggap pasien itu hanya punya satu kunjungan riwayat. Riwayat baru ditaruh di akhir, jadi nomor kunjungan/tagihan/kuitansi riwayat lama tidak bergeser. Kodenya dibaca dari daftar kode latihan (`reference_codes`), jadi test yang memeriksa klaim mengisi `ReferenceCodeSeeder` dulu. Dengan paket RSU, buku bulan lalu yang lengkap (gaji disetujui, penyusutan ditetapkan, jurnal umum utilitas) menghasilkan pendapatan Rp1.555.000, beban Rp119.798.750, defisit Rp118.243.750, aset Rp488.851.250 = kewajiban Rp114.475.000 + ekuitas Rp374.376.250.
24. **Kunci jawaban dua jebakan klaim dibuat lebih awal** (rencananya 24-5, karena katalog kunci jawaban wajib mengenal setiap jebakan paket): `trap.claim_record_not_final` sesuai bila kunjungan SIM-000019 akhirnya layak (lewat berkas susulan, atau langsung bila RME sudah difinalkan sebelum diklaim), menunggu selama belum diklaim atau masih pending; `trap.claim_inactive_member` sesuai bila kunjungan SIM-000012 tidak layak lalu dialihkan ke tanggungan pasien. Baris kunci jawaban penggajian, klaim, dan laporan keuangan lainnya tetap dibuat di 24-5.

## Catatan pembangunan 24-5

Dikerjakan dalam tiga bagian (keputusan user 30 Des 2026): **24-5a** penggajian, **24-5b** klaim penjamin, **24-5c** laporan keuangan + kunci jawaban + hasil kerja.

1. **Penggajian** (`keuangan/penggajian`): daftar `DG-` per bulan dengan PG-1–PG-4, susun/hitung ulang/ajukan (Bagian Keuangan) → setujui/kembalikan (Pemberi Persetujuan) → bayar & setor potongan `BKK-`, batal (nomor berikutnya `DG-tahun-bulan-2`). Slip gaji **per pegawai + Cetak semua slip** (satu slip per halaman) setelah disetujui (keputusan user). Cetak daftar gaji kecil-huruf agar muat satu lebar halaman, ekspor .xlsx/.csv.
2. **Isian gaji di Data Pegawai** (kelompok, gaji pokok/honor, tunjangan) hanya terlihat dan bisa diubah **Bagian SDM**, dibaca dosen (keputusan user); Kepala Unit & Pegawai tidak melihat angka gaji.
3. **Lembar biaya**: tombol *Tarik gaji & tunjangan (penggajian)*, sumber `payroll` (bagian gaji & tunjangan per pusat biaya dari daftar gaji disetujui/dibayar; lembur tetap dari `RLB-`).
4. **Klaim Penjamin** (`keuangan/klaim`): tab *Siap diklaim* (per penjamin + bulan pelayanan, tombol susun berkas reguler/susulan yang langsung memuat semua kunjungan siap), *Berkas klaim*, *Tarif paket latihan*. Draf menampilkan **pratinjau VK-1–VK-5** per kunjungan (verifikator tiruan yang sama dipakai saat diajukan), centang kunjungan, simpan/ajukan/hapus. Setelah diajukan: hasil per kunjungan dengan alasan VK, disetujui & selisih tarif paket, tautan berkas susulan, *Catat pembayaran klaim* (tanggal terima ≥ tanggal ajuan) → `BKM-`, *Alihkan ke pasien* hanya Pemberi Persetujuan. Cetak berkas/hasil verifikasi (VK lolos diringkas satu baris) dan bukti kas masuk. Detail tagihan memuat kartu **Status klaim penjamin**.
5. **Laporan Keuangan** (`keuangan/laporan-keuangan`, menu di antara Buku Besar dan Penggajian): pilih bulan (bawaan = bulan tertua yang sudah berakhir dan belum ditutup), 4 angka utama, kartu pemeriksaan LK-1–LK-8 dengan isian catatan untuk setiap peringatan, *Ajukan penetapan* (Bagian Keuangan, bukan bulan berjalan) → *Tetapkan* / *Kembalikan* beralasan (Pemberi Persetujuan), kartu penjelasan *Laba rugi ≠ realisasi anggaran* (tambahan, karena realisasi anggaran dicatat saat dibayar), tab empat laporan, daftar laporan yang sudah ditetapkan. Bulan yang diajukan/ditutup dibaca dari angka beku `statements`. Cetak 4 laporan + LK + tanda tangan, ekspor .xlsx 4 lembar / .csv (`StatementReports`).
6. **Tautan jurnal** (`JournalSourceLinks`): daftar gaji, pembayaran gaji, setoran potongan → detail daftar gaji; pembayaran klaim → detail berkas.
7. **Kunci jawaban** (`FinanceDevelopmentAnswerChecks`, 6 baris + 2 jebakan klaim dari 24-4): `u05b.journal_sources` (tidak ada dokumen bulan lalu yang belum dijurnal + jurnal penyusutan Dr 5.2.04 / Cr 1.3.02 Rp523.750 — jumlah per akun karena jurnal dipecah per pusat biaya), `u05b.general_journal` (Dr 5.2.02 PB-10 / Cr 1.1.02 Rp4.800.000 disetujui), `u05b.payroll` (25 pegawai, bruto Rp114.475.000, neto Rp110.403.500, dibayar), `u05b.claim_jkn` (berkas reguler bulan lalu, 4 layak Rp1.330.000, dibayar), `u05b.claim_insurance` (SIM-000008 Rp175.000 selisih Rp0, dibayar), `u05b.financial_statements` (LKB- ditetapkan, neraca seimbang). Katalog peran: Bagian Keuangan, Pemberi Persetujuan.
8. **Hasil kerja**: 6 kartu U-05B baru — jurnal diposting, jurnal umum disetujui, daftar gaji dibayar, berkas klaim diajukan, pembayaran klaim diterima, laporan keuangan ditetapkan.
9. **Perbaikan sampingan**: `RunRestoreTest` tidak lagi menurunkan batas waktu PHP (sebelumnya memaksa 300 detik sehingga test penuh terhenti).
