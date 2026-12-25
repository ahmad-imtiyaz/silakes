# Bab 14 · Tanya jawab & masalah umum

[← Bab 13](13-latihan-lengkap.md) · [Daftar isi](README.md) · [Bab 15 →](15-riwayat-pembaruan.md)

## Masuk & akun

**Saya tidak bisa login.**
- Periksa: NIM/NIDN/email benar? Kata sandi benar (huruf besar/kecil berpengaruh)?
- Salah 5× dalam 1 menit → tunggu sekitar 1 menit.
- Pesan *"Akun Anda sedang dinonaktifkan"* → minta Kepala Lab mengaktifkan ([Bab 4.3](04-kepala-lab.md#43-mengubah-membuat-kata-sandi-baru-menonaktifkan)).

**Saya lupa kata sandi.**
Minta Kepala Lab membuat **Kata sandi baru** (menu ⋯ di halaman Pengguna). Setelah masuk, ganti di
**Pengaturan akun › Keamanan**.

**Di mana tombol daftar akun?**
Memang tidak ada. Akun dibuat Kepala Lab ([Bab 4](04-kepala-lab.md)).

**Di mana tombol hapus akun?**
Sengaja tidak ada. Akun yang tidak dipakai lagi **dinonaktifkan** oleh Kepala Lab, agar presensi,
nilai, dan jejak aktivitasnya tetap tersimpan.

**Kenapa menu "Masuk sebagai" tidak muncul?**
Menu itu hanya muncul bila akunmu punya lebih dari satu peran aplikasi.

## Akses ditolak

![Halaman 403](img/90-error-403.jpg)

**Muncul "403 Akses tidak diizinkan".**
Kamu membuka halaman yang tidak boleh dibuka peranmu. Contoh:
- Dosen membuka sesi milik dosen lain.
- Mahasiswa membuka ruang simulasi kelompok lain.
- Peran simulasi aktif tidak berhak membuka halaman itu (contoh: Petugas Loket membuka halaman Tagihan).

Klik **Kembali** atau **Ke beranda**. Bila memang seharusnya boleh, periksa peran aplikasi
(**Masuk sebagai**) atau peran simulasi (**Bertugas sebagai**).

## Ruang simulasi

**Menu atau tombol yang saya cari tidak ada.**
Hampir selalu karena **peran simulasi aktif** tidak berhak. Cara tercepat: buka menu **Peran & Hak Akses**
di ruang simulasi ([Bab 8.8](08-ruang-simulasi.md#88-peran--hak-akses)) dan cari baris tindakannya.
Ringkasannya juga ada di tabel [Bab 8.4](08-ruang-simulasi.md#84-peran-simulasi-dan-menu-yang-muncul):

| Yang dicari | Peran yang dibutuhkan |
|---|---|
| Pendaftaran, **Cetak tiket antrean**, **Kartu pasien** | Petugas Loket / Admisi |
| Tombol **Selesai dilayani**, **Tambah layanan**, **Kirim permintaan** penunjang | Petugas Pelayanan (Selesai dilayani juga Petugas Loket) |
| Rawat Inap: **Admisi pasien**, **Pindah**, **Pulang** | Petugas Admisi/Bangsal |
| Penunjang: **Proses**, **Kirim hasil** | Petugas Penunjang |
| RME: **Simpan draf** | Petugas Pelayanan |
| RME: **Cek kelengkapan**, **Verifikasi**, **Finalisasi**, **Terima/Tolak** kode | Petugas Rekam Medis |
| RME: **Tambah kode** | Petugas Pengodean |
| RME: **Lampirkan** berkas | Petugas Pelayanan, Petugas Rekam Medis (selama RME belum final) |
| **Indeks Kasus** | Petugas Pelayanan, Rekam Medis, Pengodean |
| Tombol **Ubah tarif** | Bagian Keuangan |
| Tagihan & Kasir | Kasir (lihat saja: Pimpinan) |
| Tombol **Koreksi** pembayaran | Pimpinan |
| Dasbor, Rekap & Indikator, Laporan | Operator Data, Analis, Pimpinan |
| **Simpan sebagai laporan**, **Finalisasi** laporan, menu **Data Sumber** | Operator Data, Analis |

Bila peran itu tidak ada di pilihan **Bertugas sebagai**, minta dosen menambahkannya ([Bab 5.9](05-dosen.md#59-mengatur-peran-simulasi-mahasiswa)).

**Tombol tidak muncul padahal perannya sudah benar.**
Tombol juga bergantung pada **status data**. Contoh:
- **Selesai dilayani** hanya saat kunjungan *Dilayani*.
- **Batalkan kunjungan** hanya sebelum dilayani.
- **Rawat inap** hanya saat kunjungan rawat jalan/IGD sedang dilayani.
- **Verifikasi** hanya setelah cek kelengkapan *Lengkap*.
- **Terima pembayaran** hanya setelah tagihan *Final*.
- **Buat tagihan** hanya untuk kunjungan *Selesai*.

**"Selesai dilayani" gagal: ada pemeriksaan penunjang belum selesai.**
Minta Petugas Penunjang memproses dan **Kirim hasil** dulu ([Bab 9.4](09-u01-pelayanan.md#94-penunjang-petugas-penunjang)).

**Tempat tidur yang saya mau tidak ada di pilihan.**
Tempat tidur itu sedang **Terisi** atau **Dibersihkan**. Bila sudah siap, klik **Tandai siap** di papan tempat tidur.

**Isi klinis RME terkunci.**
Peran aktif tidak berhak (contoh Petugas Loket/Kasir). Ganti ke Petugas Pelayanan, Rekam Medis, atau Pengodean.
Percobaan tadi tercatat di log akses sebagai *Ditolak*. Itu normal dan memang bagian dari latihan kerahasiaan.

**RME tidak bisa diubah.**
RME yang sudah *Terverifikasi* atau *Final* tidak bisa diubah langsung. Setelah final, koreksi lewat
**Tambah adendum** ([Bab 10.8](10-u02-rekam-medis.md#108-adendum-koreksi-rme-final)).

**Finalisasi RME gagal.**
Baca pesannya. Penyebab paling umum: belum diverifikasi, belum ada diagnosis utama, ada kode yang belum
diperiksa atau ditolak ([Bab 10.7](10-u02-rekam-medis.md#107-memeriksa-kode--finalisasi-petugas-rekam-medis)).

**Kunjungan tidak muncul di "Siap ditagih".**
Kunjungan harus berstatus **Selesai** (sudah *Selesai dilayani* atau pasien *Pulang*). Kunjungan yang
sudah punya tagihan ada di tab **Belum lunas** / **Lunas**.

**Salah mencatat pembayaran.**
Jangan panik: Pimpinan bisa **Koreksi** ([Bab 11.6](11-u05b-tagihan-kasir.md#116-koreksi-pembayaran-pimpinan)), lalu kasir mencatat ulang yang benar.

**Data ruang simulasi berantakan dan ingin mengulang dari awal.**
Minta dosen klik **Reset** ([Bab 5.11](05-dosen.md#511-arsipkan-lalu-reset-ruang-simulasi)). Hasil kerja diarsipkan dulu, jadi tidak hilang.

**Apakah pekerjaan kelompok lain bisa mengganggu kelompok saya?**
Tidak. Setiap kelompok punya ruang simulasi dan data sendiri.

**Tarif sudah saya ubah, tetapi tagihan lama tetap memakai harga lama.**
Memang begitu aturannya. Harga layanan **dibekukan** saat layanan dicatat. Tarif baru hanya dipakai
layanan yang dicatat **pada atau sesudah** tanggal berlakunya ([Bab 11.8](11-u05b-tagihan-kasir.md#118-tarif-per-periode-bagian-keuangan)).

**Ubah tarif ditolak: "Tarif baru berlaku paling cepat hari ini".**
Tarif untuk tanggal yang sudah lewat tidak boleh diubah, karena transaksi di tanggal itu sudah memakai
tarif lama. Pilih tanggal hari ini atau sesudahnya.

**Lampiran gagal diunggah.**
Pastikan berkasnya **PDF, JPG, atau PNG** dan ukurannya **paling besar 2 MB**. Tunggu tulisan
*Mengunggah…* hilang sebelum klik **Lampirkan**. Formulir unggah tidak muncul bila RME sudah final atau
peran aktif bukan Petugas Pelayanan/Rekam Medis.

**Indeks Kasus kosong.**
Indeks disusun dari **kode RME**. Bila belum ada kode pada periode yang dipilih, indeks kosong. Perluas
**Periode** (mis. *90 hari terakhir*) atau minta Petugas Pengodean menambah kode. Kode yang **ditolak**
tidak dihitung.

## Dasbor & laporan (U-03)

**Dasbor saya sepi, angkanya kecil sekali.**
Ruang simulasi memakai paket data biasa (hanya 5 kunjungan riwayat). Minta dosen memakai skenario
dengan paket **Data Sebulan** ([Bab 12.0](12-u03-sistem-informasi.md#120-data-untuk-latihan-paket-data-sebulan)),
atau kerjakan dulu beberapa kunjungan di U-01 sampai kasir.

**BOR 60% tapi semua tempat tidur kosong. Salah hitung?**
Tidak. BOR menghitung pemakaian **selama periode**, sedangkan "Tempat tidur saat ini" adalah status
**hari ini**. Semua pasien riwayat sudah pulang.

**Angka di layar saya berbeda dengan gambar di manual.**
Wajar. Riwayat dibuat mundur dari hari ruang disiapkan/di-reset, dan "30 hari terakhir" selalu dihitung
dari hari ini. Yang penting: dasbor, rekap, ekspor, dan data sumber **saling cocok** untuk saringan yang sama.

**Laporan final salah, bagaimana mengubahnya?**
Tidak bisa diubah atau dihapus. Buat laporan baru dari halaman **Rekap & indikator**, lalu tulis di
catatan analisis bahwa laporan ini menggantikan laporan sebelumnya.

**Berkas CSV terbuka jadi satu kolom di Excel.**
Komputernya memakai pengaturan bahasa Inggris (pemisah koma). Unduh versi **Excel** saja.

**Menu Data Sumber tidak ada.**
Peran aktif kamu **Pimpinan**. Data sumber hanya untuk Operator Data dan Analis.

## Pengumpulan & penilaian

**Tombol Kumpulkan hasil tidak muncul.**
Kartu itu hanya bisa diisi saat sesi **Berjalan** dan hasilnya belum dikumpulkan. Kalau statusnya
sudah **Dikumpulkan**, salah satu anggota kelompokmu sudah mengumpulkan.

**Pesan "refleksi minimal 20 karakter".**
Refleksi wajib diisi sebelum mengumpulkan. Tulis minimal satu-dua kalimat tentang apa yang dipelajari.

**Sudah terlanjur mengumpulkan, padahal masih ada yang salah.**
Minta dosen klik **Kembalikan** di lembar penilaian (selama sesi masih berjalan dan belum dinilai).
Atau minta dosen me-**Reset** ruang simulasi untuk mengulang dari awal.

**Setelah mengumpulkan, saya tidak bisa menambah data di ruang simulasi.**
Memang begitu: ruang simulasi menjadi **mode baca** ([Bab 8.6](08-ruang-simulasi.md#86-mode-baca))
supaya yang dinilai dosen sama dengan yang dikumpulkan.

**Nilai saya berbeda dengan teman sekelompok.**
Dosen menyesuaikan nilaimu. Alasannya ada di menu **Nilai**, kotak **Nilai disesuaikan untuk Anda**.

**Dosen: tombol Simpan nilai tidak ada dan skor rubrik tidak bisa diklik.**
Hasil kerja masih **Dikerjakan** (belum dikumpulkan). Tunggu kelompok mengumpulkan, atau klik **Tutup sesi**.

**Dosen: kotak "Hasil kerja" semuanya 0, padahal kelompok sudah bekerja.**
Kotak itu menghitung tindakan **sejak data awal terakhir dimuat**. Bila ruang di-reset, hitungan mulai
dari nol lagi. Data bawaan paket juga tidak dihitung. Membaca dasbor dan rekap tanpa menyimpan
laporan memang tidak menambah angka; periksa langsung lewat **Buka ruang simulasi**.

**Dosen: rumus nilainya bagaimana?**
Nilai akhir = jumlah (skor ÷ skor maksimal × bobot). Skor 3, 2, 4, 4 dengan bobot 30, 30, 20, 20
menghasilkan **77,5** ([Bab 5.14](05-dosen.md#514-menilai-dengan-rubrik)).

**Dosen: format ekspor untuk SIAKAD?**
Belum ada format khusus karena masih menunggu ketentuan prodi. Gunakan berkas **Excel**: kolom NIM
dan Nilai akhir bisa disalin ke format yang diminta.

## Skenario & jadwal

**Pilihan CPMK kosong: "Belum ada CPMK".**
Mata kuliah itu belum punya CPMK di data induk. Skenario wajib menautkan minimal satu CPMK, jadi minta
Kepala Lab menambahkannya lewat **Data Induk › Mata kuliah & CPMK › CPMK**
([Bab 4.6 b](04-kepala-lab.md#b-mata-kuliah--cpmk)). Data demo sudah berisi contoh CPMK untuk ke-12 mata kuliah.

**Unit U-04 atau U-06 tidak bisa dipilih.**
U-04 Mutu & Keselamatan Pasien masih ditunda, U-06 Puskesmas masuk Tahap 2. Yang bisa dipilih hanya
unit yang modul simulasinya sudah ada: U-01, U-02, U-03, U-05.

**Rubrik tidak mau tersimpan.**
Periksa chip **Total bobot**: harus tepat **100%**. Semua kriteria juga wajib punya nama dan empat
deskriptor skor.

**Tombol Terbitkan memunculkan "Skenario belum lengkap".**
Baca daftarnya: setiap baris menyebut langkah dan apa yang kurang. Panel **Kelengkapan** di kanan
menunjukkan hal yang sama.

**Skenario tidak bisa diubah: "Isi skenario ini dikunci".**
Salah satu sesinya sudah disiapkan atau berjalan. Isinya dikunci supaya nilai mahasiswa tetap sesuai
skenario saat itu. Klik **Buat salinan** untuk menyusun versi revisi ([Bab 5.5](05-dosen.md#55-pratinjau-salin-hapus-dan-skenario-terkunci)).

**Skenario tidak bisa dihapus atau dikembalikan ke draf.**
Skenario itu sudah punya sesi. Batalkan dulu sesi yang masih **Direncanakan**; sesi yang sudah
disiapkan tidak bisa dibatalkan.

**Di langkah Jadwal muncul "Belum ada kelas untuk mata kuliah ini".**
Kamu belum mengampu kelas untuk mata kuliah skenario itu. Klik **Buat kelas** di kotak itu (atau menu
**Kelas**), buat kelasnya, isi mahasiswanya, lalu kembali ke skenario ([Bab 5.17](05-dosen.md#517-kelas--kelompok)).

**Jadwal ditolak karena kapasitas atau bentrok.**
Pesannya menyebut sebabnya: ruang terlalu kecil, ruang sudah dipakai kelas lain atau dipesan pada jam
itu, atau kelasmu sudah punya sesi di jam yang sama. Ganti ruang atau jamnya ([Bab 5.4](05-dosen.md#54-menjadwalkan-sesi-untuk-kelas)).

**Siapkan sesi gagal: "Kelas belum memiliki kelompok yang berisi anggota".**
Untuk mode kelompok, kelas harus sudah dibagi kelompok. Buka **Kelas** › kelasmu › tab **Kelompok** ›
**Bagi otomatis** ([Bab 5.17 c](05-dosen.md#c-membagi-kelompok)), lalu siapkan sesinya lagi.

## Kelas, kelompok & data induk

**Mahasiswa yang saya cari tidak muncul saat menambah ke kelas.**
Yang muncul hanya akun **mahasiswa aktif** yang belum masuk kelas itu. Kalau akunnya belum ada atau
nonaktif, minta Kepala Lab membuat/mengaktifkannya di menu **Pengguna** ([Bab 4](04-kepala-lab.md)).
Saat menempel daftar NIM, alasan tiap baris yang dilewati ditulis di ringkasan.

**Mahasiswa atau kelompok tidak bisa dihapus.**
Mahasiswa yang sudah ikut sesi, dan kelompok yang sudah punya ruang simulasi, dikunci agar presensi
dan nilainya tetap utuh. Kelompok seperti itu boleh dikosongkan; kelompok kosong tidak ikut sesi berikutnya.

**Saya memindah mahasiswa ke kelompok lain, tapi di sesi lama ia masih di kelompok lamanya.**
Memang begitu. Susunan anggota disimpan saat sesi disiapkan, supaya nilai dan hasil kerja lama tidak
berpindah. Perubahan kelompok berlaku untuk sesi yang disiapkan sesudahnya.

**Mata kuliah atau semester kelas tidak bisa diganti.**
Kelas itu sudah punya sesi. Nama rombel masih bisa diganti; untuk mata kuliah lain buat kelas baru.

**Kapasitas ruang ditolak padahal ruangnya muat.**
Kapasitas dibatasi luas ruang: ±2,5 m² per mahasiswa (Panduan Bab 3.2). Periksa kolom **Luas (m²)**
di **Data Induk › Ruang**; batasnya tertulis di bawah kolom luas ([Bab 4.6 d](04-kepala-lab.md#d-ruang)).

**Dosen atau laboran tidak bisa mengubah data induk.**
Data induk dikelola Kepala Lab. Dosen dan laboran melihatnya dalam **Mode lihat**.

**Templat rubrik orang lain tidak bisa saya ubah.**
Hanya pemilik yang bisa mengubah atau menghapus templat. Klik **Salin** untuk membuat salinan milikmu,
lalu ubah salinannya ([Bab 5.18](05-dosen.md#518-templat-rubrik)).

**Lampiran gagal diunggah.**
Pastikan berkas paling besar 10 MB, jenisnya PDF/Word/Excel/PowerPoint/JPG/PNG, dan lampiran belum lima.

## Pengelolaan lab

**Pemakaian ruang saya ditolak padahal kalendernya terlihat kosong.**
Bisa karena (1) jumlah peserta melebihi kapasitas ruang (±2,5 m² per orang), (2) ada sesi praktikum
atau pemesanan lain yang sudah disetujui dan beririsan meski hanya beberapa menit, atau (3) jam
mulainya sudah lewat. Alasan penolakan dari laboran tertulis di tab **Pengajuan saya**.

**Alat yang ingin saya pinjam tidak ada di menu Pinjam Alat.**
Yang tampil hanya alat bertanda **Boleh dipinjam**. Perabot, bahan habis pakai, dan alat yang tidak
boleh keluar lab memang disembunyikan. Alat berkondisi **Rusak berat** atau **Diperbaiki** tampil
dengan keterangan *Belum bisa dipinjam*. Tanyakan ke laboran bila memang diperlukan.

**"Hanya tersisa N unit pada waktu itu", padahal di inventaris jumlahnya lebih banyak.**
Stok tersedia = jumlah alat − unit yang sudah disetujui/dipinjam orang lain pada waktu yang
beririsan − unit yang dilaporkan rusak berat dan belum selesai. Coba waktu lain atau jumlah lebih kecil.

**Peminjaman saya tidak bisa dibatalkan.**
Pembatalan hanya bisa selama status **Menunggu persetujuan** atau **Siap diambil**. Bila alat sudah
**Dipinjam**, kembalikan langsung ke laboran.

**Laporan kerusakan saya tidak berubah statusnya.**
Status berubah saat laboran menanganinya: **Dilaporkan → Sedang ditangani → Selesai** (atau **Tidak
ditindaklanjuti** dengan alasan). Bila alat yang sama sudah dilaporkan orang lain, tidak perlu melapor lagi.

**Label QR saya pindai, tapi diminta masuk akun.**
Kartu alat hanya untuk pengguna SILAKES. Masuk dulu dengan NIM/NIDN/email, lalu kartu alat terbuka.

**Tombol "Penutupan" di checklist tidak muncul.**
Checklist penutupan baru bisa diisi setelah kegiatan dimulai. Sebelum itu tertulis *Setelah kegiatan*.

**Logbook sesi praktikum tidak muncul.**
Isian otomatis dibuat saat dosen **menutup sesi**. Sesi yang masih berjalan belum punya isian logbook.
Pastikan juga bulan yang dipilih sesuai tanggal sesi.

**Isian logbook tidak bisa diubah.**
Isian yang sudah **diparaf** dikunci agar menjadi bukti yang sah. Bila ada kekeliruan, tambahkan
isian manual baru dengan keterangan koreksi.

**Kepala Lab tidak bisa menambah alat atau memaraf logbook.**
Memang begitu: inventaris, peminjaman, kerusakan, pemeliharaan, checklist, dan logbook dikelola
laboran. Kepala Lab memantau dalam **Mode lihat**, tetapi bisa menyetujui pemakaian ruang.

## Tampilan

**Tampilan berantakan atau tanpa warna.**
Muat ulang halaman (`Ctrl + F5`). Di laptop pengembang, pastikan `composer run dev` berjalan atau
`npm run build` sudah dijalankan ([Bab 2.7](02-menyalakan-web.md#27-kalau-gagal-menyala)).

**Kenapa ada banner kuning di atas?**
Banner `DATA SIMULASI – BUKAN DATA PASIEN NYATA` wajib ada di setiap layar dan dokumen simulasi.
Tidak bisa dan tidak boleh dihilangkan.

**Layar apa yang disarankan?**
Komputer lab/laptop dengan lebar layar minimal 1280 px. Tablet bisa dipakai; menu samping bisa dibuka lewat tombol menu.

**Bagaimana mengganti gambar di beranda atau kartu unit?**
Masuk sebagai Kepala Lab, buka menu **Tampilan**, klik **Unggah/Ganti** pada gambarnya
([Bab 4.8](04-kepala-lab.md#48-mengganti-gambar-tampilan)). Tidak perlu mengubah kode.

**Gambar baru sudah diunggah tapi yang tampil masih yang lama.**
Muat ulang halaman dengan `Ctrl + F5`. Bila masih sama, periksa apakah unggahan berhasil (chip **Unggahan**
di kartu gambarnya).

**Unggah SVG ditolak.**
Memang disengaja: SVG bisa berisi skrip. Simpan gambarnya sebagai PNG (untuk latar transparan) atau JPG.

**Apakah jadwal lab di halaman publik menampilkan nama pemohon?**
Tidak. Halaman publik hanya menampilkan sesi praktikum (mata kuliah & kelas) dan pemakaian ruang yang
sudah disetujui, tanpa nama pemohon. Permintaan yang menunggu atau ditolak tidak tampil.

**Status "Ditunda" di kartu U-04 itu apa?**
Simulasi Mutu & Keselamatan Pasien sengaja belum dibuat, menunggu konfirmasi mitra. Lihat [Bab 16.6](16-kesesuaian-dokumen.md#166-u-04-manajemen-mutu--keselamatan-pasien).

[← Bab 13](13-latihan-lengkap.md) · [Daftar isi](README.md) · [Bab 15 →](15-riwayat-pembaruan.md)
