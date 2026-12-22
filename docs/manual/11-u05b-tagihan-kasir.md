# Bab 11 · U-05B Tagihan & Kasir

[← Bab 10](10-u02-rekam-medis.md) · [Daftar isi](README.md) · [Bab 12 →](12-u03-sistem-informasi.md)

Modul ini melatih pekerjaan kasir: **layanan yang sudah selesai menjadi tagihan**, lalu kasir
**memfinalisasi**, **menerima pembayaran**, **menerbitkan kuitansi**, dan menyusun **rekap kas harian**.

Menu ada di grup **KEUANGAN (U-05B)**: **Tagihan & Kasir** dan **Rekap Kas**.

| Peran | Bisa apa |
|---|---|
| **Kasir** | Buat tagihan, perbarui rincian, finalisasi, terima pembayaran, cetak kuitansi, rekap kas |
| **Pimpinan** | Melihat tagihan & rekap kas, **menyetujui koreksi pembayaran** |
| Operator Data, Analis | Melihat rekap kas |
| Dosen (mode baca) | Melihat semuanya, tanpa mengubah |

## 11.0 Alur tagihan

```
 Kunjungan Selesai ──► Terbuka ──[Finalisasi]──► Final ──[bayar sebagian]──► Dibayar sebagian ──► Lunas
 (dari U-01)          rincian dari                dikunci,                      sisa masih ada       sisa Rp0
                      layanan selesai             siap dibayar
```

| Status | Artinya |
|---|---|
| **Terbuka** | Tagihan baru dibuat. Rincian masih bisa ditambah dengan **Perbarui rincian** |
| **Final** | Dikunci kasir. Rincian tidak bisa ditambah. Pembayaran bisa diterima |
| **Dibayar sebagian** | Sudah ada pembayaran, tetapi masih ada sisa |
| **Lunas** | Sisa tagihan Rp0 |

> 💡 **Harga beku:** harga setiap layanan diambil dari tarif yang berlaku **saat layanan diberikan**,
> bukan tarif hari ini. Jadi kalau tarif berubah setelahnya, tagihan tidak ikut berubah.

---

## 11.1 Daftar tagihan

Buka **Tagihan & Kasir**.

![Daftar siap ditagih](img/60-siap-ditagih.jpg)

Kartu angka di atas:

| Kartu | Artinya |
|---|---|
| **Siap ditagih** | Kunjungan selesai yang belum dibuatkan tagihan |
| **Tagihan belum lunas** | Tagihan Terbuka, Final, atau Dibayar sebagian |
| **Sisa tagihan** | Jumlah uang yang belum dibayar dari semua tagihan |
| **Penerimaan hari ini** | Total uang masuk hari ini (koreksi ikut dihitung) |

Tab:

| Tab | Isi |
|---|---|
| **Siap ditagih** | Kunjungan selesai tanpa tagihan: pasien, kunjungan, penjamin, jumlah layanan, **perkiraan total**, tombol **Buat tagihan** |
| **Belum lunas** | Tagihan Terbuka / Final / Dibayar sebagian |
| **Lunas** | Tagihan lunas |
| **Semua tagihan** | Semuanya |

Kotak cari menerima nama, No. RM, nomor kunjungan, atau nomor tagihan.

![Semua tagihan](img/69-semua-tagihan.jpg)

> 💡 Data awal sudah menyediakan **5 kunjungan riwayat siap ditagih** (lihat tabel di
> [Bab 8.5](08-ruang-simulasi.md#85-data-awal-di-setiap-ruang-simulasi)), jadi latihan kasir bisa
> langsung dimulai tanpa mengerjakan U-01 dulu.

## 11.2 Membuat tagihan

1. Di tab **Siap ditagih**, klik **Buat tagihan** pada baris pasien.
2. Tagihan baru (contoh `TG-202612-0002`) terbuka dengan status **Terbuka**:

   ![Tagihan terbuka](img/61-tagihan-terbuka.jpg)

| Bagian | Isi |
|---|---|
| Kartu kunjungan | Pasien, unit, dokter, waktu selesai/pulang, penjamin. **Lihat kunjungan →** membuka detail kunjungan |
| **Rincian layanan** | Layanan, jumlah, harga satuan (beku), subtotal, **Total tagihan** |
| **Pembayaran & kuitansi** | Daftar pembayaran (kosong di awal) |
| **Ringkasan** | Total tagihan, Sudah dibayar, **Sisa** + petunjuk cara bayar sesuai penjamin |
| **Alur tagihan** | Terbuka → Final → Lunas, dengan waktunya |

Cara lain membuat tagihan: buka detail kunjungan yang sudah selesai, lalu klik **Buat tagihan** atau
**Buka tagihan** (muncul untuk Kasir).

### Perbarui rincian

Bila setelah tagihan dibuat ada layanan selesai yang tercatat menyusul, muncul kotak kuning *"Ada x
layanan selesai yang belum masuk tagihan"*. Klik **Perbarui rincian (x)** agar layanan itu masuk ke
tagihan yang **sama**. Satu kunjungan selalu punya **satu tagihan**.

## 11.3 Finalisasi tagihan

Periksa rinciannya, lalu klik **Finalisasi tagihan** dan setujui konfirmasinya.

![Tagihan final](img/62-tagihan-final.jpg)

- Status menjadi **Final**, tombol **Terima pembayaran** muncul.
- ⚠️ Finalisasi ditolak bila masih ada layanan yang belum masuk tagihan. Klik **Perbarui rincian** dulu.
- ⚠️ Setelah final, rincian **tidak bisa ditambah lagi**.

## 11.4 Menerima pembayaran

1. Klik **Terima pembayaran**.

   ![Form pembayaran](img/63-modal-bayar.jpg)

2. **Cara bayar**:

   | Penjamin pasien | Pilihan | Keterangan |
   |---|---|---|
   | **Umum (bayar sendiri)** | **Tunai** atau **Non-tunai** | *Dijamin penjamin* tidak tersedia |
   | **JKN (tiruan)** / **Asuransi (tiruan)** | **Dijamin penjamin** (otomatis terpilih), Tunai, Non-tunai | *Dijamin penjamin* = biaya diklaim ke penjamin (tiruan). Selisih yang ditanggung pasien dibayar tunai/non-tunai |

3. **Jumlah dibayar (Rp)**: otomatis berisi sisa tagihan. Boleh diubah untuk **bayar sebagian**, tetapi
   **tidak boleh melebihi sisa**.
4. Khusus **Tunai**, isi **Uang diterima dari pasien** (opsional) untuk menghitung **Kembalian** otomatis.
   Contoh: tagihan Rp190.000, uang diterima Rp200.000 → kembalian **Rp10.000**.
   Bila uangnya kurang, muncul peringatan merah *"Uang kurang Rp…"*. Periksa lagi uangnya, atau ubah
   **Jumlah dibayar** menjadi pembayaran sebagian:

   ![Peringatan uang kurang](img/63b-uang-kurang.jpg)
5. Klik **Simpan & terbitkan kuitansi**.

![Tagihan lunas](img/64-lunas.jpg)

- Kuitansi bernomor (contoh `KW-202612-0002`) muncul di **Pembayaran & kuitansi**.
- Bila dibayar penuh → **Lunas**. Bila sebagian → **Dibayar sebagian**, dan sisanya bisa dibayar kemudian dengan cara yang sama.

## 11.5 Mencetak kuitansi

Klik **Kuitansi** (ikon printer) pada baris pembayaran. Kuitansi terbuka di tab baru:

![Kuitansi](img/65-kuitansi.jpg)

- Berisi identitas fasilitas fiktif, nomor kuitansi, pasien, nomor tagihan/kunjungan, rincian, jumlah
  dibayar, cara bayar, sisa tagihan, serta kolom tanda tangan kasir dan penyetor.
- Label `DATA SIMULASI – BUKAN DATA PASIEN NYATA` di atas dan bawah. Kuitansi ini **dokumen latihan**,
  tidak berlaku sebagai bukti pembayaran.
- Klik **Cetak / simpan PDF**. Untuk menyimpan sebagai PDF, pilih *Save as PDF* / *Microsoft Print to PDF*
  di jendela cetak. Klik **Tutup** untuk menutup tab.

## 11.6 Koreksi pembayaran (Pimpinan)

Bila kasir salah mencatat (contoh: salah nominal atau salah pasien), pembayaran **tidak dihapus atau
diubah**. Pimpinan membuat **baris koreksi bernilai negatif**.

1. Ganti **Bertugas sebagai** → **Pimpinan**, lalu buka tagihannya.
2. Klik **Koreksi** pada baris pembayaran yang salah.

   ![Form koreksi](img/67-koreksi.jpg)

3. Isi **Alasan koreksi** (wajib, minimal 5 huruf), contoh *Salah input nominal, seharusnya dibayar penjamin*.
4. Klik **Setujui koreksi**.

![Setelah koreksi](img/68-setelah-koreksi.jpg)

Hasilnya:
- Baris baru bernilai **negatif** (contoh **-Rp190.000**) dengan nomor kuitansi baru, alasan, dan nama penyetuju.
- Pembayaran lama tetap ada, bertanda **Sudah dikoreksi**.
- Sisa tagihan kembali bertambah. Status kembali ke **Final** atau **Dibayar sebagian**, lalu kasir
  bisa mencatat pembayaran yang benar.

> ⚠️ Satu pembayaran hanya bisa dikoreksi **sekali**. Baris koreksi tidak bisa dikoreksi lagi.
> Kasir **tidak bisa** mengoreksi sendiri; harus Pimpinan.

## 11.7 Rekap kas harian

Buka **Rekap Kas**.

![Rekap kas](img/66-rekap-kas.jpg)

- Pilih tanggal di kanan atas (default hari ini).
- Kartu: total **Tunai**, **Non-tunai**, **Dijamin penjamin** (+ jumlah kuitansi), dan **Total bersih**.
- Tabel: jam, nomor kuitansi (klik untuk membuka tagihannya), pasien, cara bayar, jumlah, kasir.
- **Koreksi tampil sebagai angka negatif** berlatar merah muda dan ikut mengurangi total:

  ![Rekap kas dengan koreksi](img/66b-rekap-kas-koreksi.jpg)

- **Cetak rekap** membuka versi cetak (dengan label simulasi). Angkanya selalu sama dengan layar.

## 11.8 Tarif per periode (Bagian Keuangan)

Setiap tarif punya **periode berlaku**. Tarif bisa dibedakan per penjamin dan per kelas rawat (contoh
kamar kelas 3 Rp150.000, VIP Rp750.000). Peran yang bisa mengubahnya hanya **Bagian Keuangan**. Peran
lain hanya bisa melihat.

1. Buka **Data Induk & Tarif** → tab **Layanan & Tarif**. Cari layanannya, contoh `KONS-UMUM`.
2. Klik **Ubah tarif** di baris tarif yang ingin diganti (atau **Tetapkan tarif** bila belum ada).
3. Isi jendela **Tarif baru**:

   | Kolom | Aturan |
   |---|---|
   | **Penjamin**, **Kelas rawat** | Otomatis mengikuti baris yang diklik. *Semua penjamin · Semua kelas* berarti berlaku umum |
   | **Tarif baru (Rp)** | Rupiah tanpa koma, contoh `90000` atau `90.000` |
   | **Berlaku mulai** | **Paling cepat hari ini.** Tarif untuk tanggal yang sudah lewat tidak boleh diubah |
   | **Alasan perubahan** | Wajib, minimal 5 karakter. Tercatat di jejak aktivitas |

4. Klik **Simpan tarif**.

![Ubah tarif: tanggal lampau ditolak](img/118-ubah-tarif-galat.jpg)

Hasilnya:

![Tarif baru terjadwal](img/119-ubah-tarif-berhasil.jpg)

- Tarif lama **otomatis berakhir sehari sebelum** tarif baru berlaku (contoh *Sejak 01 Jan 2026 s.d. 31 Des 2026*).
- Tarif baru tampil sebagai chip **Mulai 01 Jan 2027: Rp90.000** sampai tanggal itu tiba.
- Klik **Riwayat** di bawah baris untuk melihat tarif-tarif sebelumnya.

| Situasi | Yang terjadi |
|---|---|
| Tarif baru mulai **hari ini** | Layanan yang dicatat **mulai sekarang** memakai harga baru. Layanan yang sudah tercatat tetap memakai harga lama (harga dibekukan) |
| Salah ketik tarif yang **berlaku mulai tanggal yang sama** | Simpan lagi dengan tanggal yang sama: angkanya diperbaiki, tidak membuat periode baru |
| Tarif baru **sama** dengan tarif berlaku | Ditolak: *"Tarif baru sama dengan tarif yang sedang berlaku."* |
| Sudah ada tarif yang dijadwalkan lebih lambat | Ditolak: tarif baru harus mulai **sesudah** tanggal tarif terjadwal itu |

> 💡 Inilah sebabnya tagihan lama tidak berubah walau tarif naik: harga layanan **dibekukan** saat
> layanan dicatat ([Bab 8.7](08-ruang-simulasi.md#87-data-induk--tarif)).

[← Bab 10](10-u02-rekam-medis.md) · [Daftar isi](README.md) · [Bab 12 →](12-u03-sistem-informasi.md)
