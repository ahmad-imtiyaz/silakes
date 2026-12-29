# 19 · U-05A Pengembangan (Langkah 23)

> Acuan: dokumen Bu Arum, bagian **U-05A Manajemen SDM** baris *Pengembangan*: "Rekrutmen, orientasi, pelatihan, kredensial, kinerja, mutasi, dan akhir masa kerja." Juga baris *Peran* U-05A ("Bagian SDM, kepala unit, pegawai, dan pimpinan"), tabel aliran **U-05A ke U-05B**, uji penerimaan U-05 ("Kebutuhan tenaga dapat dihitung ulang"), dan kalimat urutan pengembangan. Melanjutkan rancangan [13 · U-05A SDM](13-u05a-sdm.md).
> Status: **rancangan disepakati** (empat keputusan user 29 Des 2026); **backend 23-2 selesai** (lihat *Catatan pembangunan 23-2*); **tampilan 23-3 selesai** (lihat *Catatan pembangunan 23-3*); **backend 23-4 selesai** (lihat *Catatan pembangunan 23-4*); **tampilan 23-5 selesai** (lihat *Catatan pembangunan 23-5*), jadi seluruh Langkah 23 selesai. Rencana sub-langkah: 23-1 rancangan, 23-2 backend rekrutmen + orientasi + pelatihan, 23-3 tampilannya, 23-4 backend kredensial + kinerja + mutasi + akhir masa kerja, 23-5 tampilannya + dasbor + kunci jawaban + hasil kerja.

## Gambaran singkat

Teks Bu Arum untuk pengembangan U-05A **hanya berisi tujuh nama fitur**, tanpa rincian fungsi, keluaran, atau bukti praktik. Jadi hampir semua isi rancangan ini adalah **tafsiran**, termasuk kasus latihan dan angka kunci jawabannya (dibuat sendiri, ditandai *buatan sendiri*). Urutan tujuh fitur dalam teks sama dengan **siklus hidup pegawai**, jadi fiturnya disambung menjadi satu siklus di atas modul SDM Tahap 2 (pegawai, uraian jabatan, ABK, jadwal, kehadiran, dokumen) tanpa mengubah aturan yang sudah ada:

```
ABK: kurang 2 perekam medis → Rekrutmen → pegawai baru → Orientasi → Kredensial (SPK) → boleh dijadwalkan
                                                        ↘ Pelatihan → sertifikat masuk register dokumen ↗
Pegawai aktif → Penilaian kinerja (sasaran + data kehadiran, pelatihan, dokumen) → rencana pengembangan → Pelatihan
Pegawai aktif → Mutasi (pindah unit/jabatan) / Akhir masa kerja → shift sesudahnya perlu pengganti
```

| Fitur | Isi singkat | Analogi |
|---|---|---|
| **A. Rekrutmen** | Kekurangan tenaga dari lembar ABK menjadi **permintaan tenaga** yang disetujui Pimpinan. Lamaran fiktif dari paket diseleksi bertahap (administrasi, tes, wawancara), lalu yang diterima otomatis menjadi pegawai baru | Seperti seleksi masuk kampus: syarat berkas dulu, baru nilai tes dan wawancara, lalu peringkat |
| **B. Orientasi** | Pegawai baru menjalani program orientasi (umum rumah sakit + unit) dengan pendamping. Selesai bila semua kegiatan tercentang dan Kepala Unit menyatakan layak bekerja mandiri | Seperti masa pengenalan kampus (PKKMB) untuk karyawan baru |
| **C. Pelatihan** | Daftar **kebutuhan pelatihan** dihitung dari data (kompetensi wajib jadwal yang belum dimiliki atau segera berakhir, rencana pengembangan dari penilaian kinerja). Kegiatan pelatihan disetujui, hasilnya dicatat, dan peserta yang lulus otomatis mendapat sertifikat di register dokumen | Seperti memperpanjang SIM: ikut ujian, lulus, kartu baru tercatat |
| **D. Kredensial** | Pemeriksaan berkas tenaga kesehatan (dokumen terverifikasi, orientasi selesai) → rekomendasi kewenangan oleh Kepala Unit → **Surat Penugasan Klinis (SPK)** ditetapkan Pimpinan, berlaku 3 tahun. Tanpa SPK berlaku, dokter/perawat/tenaga kesehatan lain **tidak dihitung sah di jadwal** | Seperti "izin mengemudi khusus" di perusahaan: punya SIM saja belum cukup, perusahaan harus menyatakan kamu boleh membawa truk |
| **E. Kinerja** | Penilaian kinerja per pegawai per periode: **sasaran kerja** dari hasil kerja uraian jabatan (target vs realisasi) + indikator otomatis dari data aplikasi (kehadiran, jam pelatihan, dokumen izin). Nilai berbobot → predikat. Pegawai menanggapi, Bagian SDM menetapkan | Seperti rapor: sebagian nilai dari tugas (sasaran), sebagian dari absensi yang tercatat otomatis |
| **F. Mutasi** | Pindah unit, naik jabatan, atau penyesuaian jabatan, ditetapkan Pimpinan. Pada tanggal efektif, unit, jabatan, dan pusat biaya pegawai berubah; shift di unit lama sesudah tanggal itu menjadi **perlu pengganti** | Seperti pindah kelas: jadwal piket di kelas lama harus diisi orang lain |
| **G. Akhir masa kerja** | Mengundurkan diri, pensiun, kontrak berakhir, meninggal dunia, atau diberhentikan. Ditetapkan Pimpinan, ada daftar periksa keluar (serah terima, hak cuti, lembur yang belum direkap), surat keterangan kerja, dan pegawai **nonaktif** sejak tanggal efektif | Seperti lulus atau pindah sekolah: kembalikan buku perpustakaan, urus surat keterangan, lalu nama keluar dari daftar kelas |

## Pencocokan dengan teks dokumen Bu Arum

| Teks Bu Arum | Di SILAKES | Catatan |
|---|---|---|
| "Rekrutmen" | Menu **Rekrutmen**: permintaan tenaga `PTK-` (bisa disusun dari lembar ABK final), lamaran fiktif dari paket, seleksi administrasi → tes → wawancara → peringkat berbobot, hasil seleksi disetujui Pimpinan, pelamar diterima menjadi pegawai baru | ✅ Keputusan 1 |
| "orientasi" | Menu **Orientasi**: program `ORT-` per pegawai baru dari templat paket (orientasi umum + unit), pendamping, centang kegiatan, evaluasi akhir oleh Kepala Unit | Tafsiran bawaan 1 |
| "pelatihan" | Menu **Pelatihan**: kebutuhan pelatihan otomatis, kegiatan `PLT-` (jam pelajaran, sertifikat yang dihasilkan), persetujuan, hasil per peserta, sertifikat masuk register dokumen, rekap jam pelatihan | Tafsiran bawaan 2 |
| "kredensial" | Menu **Kredensial**: berkas kredensial `KRD-` (awal atau rekredensial) dengan pemeriksaan KR-1–KR-2, rekomendasi kewenangan per butir oleh Kepala Unit, **SPK** `SPK-` ditetapkan Pimpinan (berlaku 3 tahun), pengingat rekredensial ≤ 90 hari; aturan jadwal baru **B-5** | ✅ Keputusan 2. Aplikasi tidak menilai kemampuan klinis; daftar kewenangan hanya teks fiktif dari paket |
| "kinerja" | Menu **Penilaian Kinerja**: lembar `PKP-` per pegawai per periode, sasaran dari uraian jabatan + indikator otomatis, nilai berbobot, predikat, tanggapan pegawai, penetapan | ✅ Keputusan 3 |
| "mutasi" | Menu **Mutasi & Akhir Masa Kerja**, tab Mutasi: `MPG-` rotasi/promosi/penyesuaian jabatan, ditetapkan Pimpinan, berlaku otomatis pada tanggal efektif, riwayat jabatan di detail pegawai | ✅ Keputusan 4 |
| "akhir masa kerja" | Menu yang sama, tab Akhir masa kerja: `AMK-` lima jenis, daftar periksa keluar, surat keterangan kerja `SKK-`, pegawai nonaktif pada tanggal efektif | ✅ Keputusan 4 |
| Peran U-05A: "Bagian SDM, kepala unit, pegawai, dan pimpinan." | **Tidak ada peran baru.** Komite kredensial diperankan Kepala Unit (asesor) + Pimpinan (penetap). Pembagian tugas di *Peran dan hak akses* | Tafsiran bawaan 3 |
| Aliran **U-05A ke U-05B**: "Rekap lembur atau biaya tenaga yang disetujui menjadi bahan perhitungan biaya dan pembebanan unit." | Pegawai baru, mutasi (pusat biaya per tanggal), dan akhir masa kerja menjadi bahan **penggajian** di Langkah 24. Daftar periksa keluar memastikan lembur yang disetujui sudah masuk rekap `RLB-` sebelum pegawai keluar | Penggajian dibangun di Langkah 24 (U-05B pengembangan) |
| Uji penerimaan U-05: "Kebutuhan tenaga dapat dihitung ulang." | Permintaan tenaga yang disusun dari lembar ABK memakai selisih yang dihitung ulang; pegawai baru, mutasi, dan akhir masa kerja mengubah "tenaga tersedia" pada lembar ABK berikutnya | — |
| Urutan pengembangan: "Tambahkan … otomasi lanjutan setelah seluruh latihan inti dapat dijalankan." | Kebutuhan pelatihan otomatis, indikator kinerja otomatis, dan perubahan data pada tanggal efektif termasuk "otomasi lanjutan". Tidak ada sambungan ke sistem kepegawaian sungguhan | — |

## Keputusan user (29 Des 2026)

1. ✅ **Rekrutmen dari ABK + pelamar paket.** Permintaan tenaga disusun dari usulan tenaga lembar ABK final (kasus: Unit Rekam Medis kurang 2 perekam medis) dan disetujui Pimpinan. Lamaran fiktif sudah ada di paket data dan masuk saat lowongan dibuka. Seleksi bertahap: administrasi dicocokkan dengan syarat jabatan, nilai tes dari paket, nilai wawancara diisi Kepala Unit, lalu peringkat berbobot. Hasil seleksi disetujui Pimpinan, pelamar diterima otomatis menjadi pegawai baru. Jebakan: pelamar bernilai tertinggi tanpa STR dan pelamar dengan ijazah bidang lain.
2. ✅ **Kredensial menjadi syarat jadwal.** Profesi yang wajib STR & SIP juga wajib punya **SPK berlaku** agar penugasannya dihitung sah (aturan benturan **B-5**). Pegawai lama di paket sudah punya SPK, jadi jadwal paket tidak berubah. Pegawai baru dan pegawai yang belum dikredensial harus melalui alur kredensial dulu.
3. ✅ **Kinerja = sasaran kerja + data aplikasi.** Sasaran dari hasil kerja uraian jabatan (target vs realisasi diisi Kepala Unit) berbobot 60%, kehadiran sesuai jadwal 20%, jam pelatihan 10%, dokumen izin berlaku 10%. Pegawai memberi tanggapan, Bagian SDM menetapkan.
4. ✅ **Mutasi & akhir masa kerja berlaku otomatis pada tanggal efektif.** Unit, jabatan, dan pusat biaya (mutasi) atau status aktif (akhir masa kerja) berubah pada tanggal efektif; shift sesudah tanggal itu menjadi "perlu pengganti" saat ditetapkan, sama seperti cuti. Riwayat tetap tersimpan.

## Tafsiran bawaan (bisa dikoreksi user)

1. **Orientasi tanpa lama minimum.** Program orientasi punya tanggal rencana selesai (bawaan 30 hari, angka latihan) hanya sebagai keterangan. Orientasi selesai bila semua kegiatan sudah dicentang dan Kepala Unit menyatakan "layak bekerja mandiri" (atau "perpanjang orientasi" dengan tanggal baru). Pegawai yang masuk sebelum tanggal muat paket dianggap sudah selesai orientasi.
2. **Pelatihan tanpa rencana tahunan terpisah.** Kebutuhan pelatihan langsung menjadi kegiatan pelatihan. Biaya pelatihan dicatat sebagai keterangan saja (belum menjadi belanja anggaran); jurnalnya diputuskan di Langkah 24. Target jam pelatihan **20 jam per pegawai per tahun** adalah angka latihan di paket.
3. **Tanpa peran baru**, mengikuti daftar peran di teks: komite kredensial diperankan **Kepala Unit** (memberi rekomendasi kewenangan) dan **Pimpinan** (menetapkan SPK). Semua penetapan (permintaan tenaga, hasil seleksi, pelatihan, SPK, mutasi, akhir masa kerja) oleh **Pimpinan**.
4. **SPK untuk semua tenaga kesehatan berizin.** Penyederhanaan: profesi yang wajib STR & SIP di paket (dokter, perawat, perekam medis, analis laboratorium, radiografer, apoteker, tenaga teknis kefarmasian) memakai satu bentuk "Surat Penugasan Klinis + rincian kewenangan". Di rumah sakit sungguhan prosesnya dibagi per komite (medik, keperawatan, tenaga kesehatan lain).
5. **Perubahan pada tanggal efektif diterapkan saat jatuh tempo.** Bila tanggal efektif ≤ hari ini, perubahan langsung diterapkan saat ditetapkan. Bila di masa depan, perubahan disimpan dan diterapkan otomatis saat halaman SDM atau jadwal dibuka pada/sesudah tanggal itu (pemeriksaan "perubahan jatuh tempo"). Shift sesudah tanggal efektif langsung ditandai "perlu pengganti" saat ditetapkan.
6. **Formulir ubah pegawai tetap ada untuk koreksi data.** Pindah unit/jabatan dan penonaktifan sebaiknya lewat Mutasi atau Akhir masa kerja agar riwayatnya lengkap; status aktif di formulir dikunci untuk pegawai yang punya akhir masa kerja ditetapkan.

## Peran dan hak akses

| Peran simulasi | Tambahan kewenangan |
|---|---|
| **Bagian SDM** `hr_officer` | Susun permintaan tenaga (dari lembar ABK atau manual beralasan); jalankan seleksi administrasi; ajukan hasil seleksi; centang kegiatan orientasi umum; susun kegiatan pelatihan dan catat hasilnya; siapkan & ajukan berkas kredensial; tetapkan penilaian kinerja; susun mutasi dan akhir masa kerja; kerjakan daftar periksa keluar; terbitkan surat keterangan kerja |
| **Kepala Unit** `unit_head` | Isi nilai wawancara; tunjuk pendamping orientasi, centang kegiatan orientasi unit, dan nyatakan orientasi selesai; melihat kebutuhan pelatihan unitnya; beri rekomendasi kewenangan kredensial; **susun penilaian kinerja** (sasaran, target, realisasi, rencana pengembangan); centang serah terima tugas pada daftar periksa keluar |
| **Pegawai** `employee` | **Tanggapi penilaian kinerja** (setuju/keberatan + tanggapan); **ajukan pengunduran diri**; melihat orientasi, pelatihan, dan SPK pegawai fiktif yang dipilihnya (pola Keputusan 2 Langkah 17: pegawai dipilih di formulir) |
| **Pimpinan** `executive` | Setujui/tolak permintaan tenaga, hasil seleksi, dan kegiatan pelatihan; **tetapkan SPK**; tetapkan mutasi dan akhir masa kerja; dasbor & laporan SDM |
| **Bagian Keuangan** `finance_officer` | Tidak berubah di langkah ini (penggajian di Langkah 24) |
| Dosen pengampu | Membaca semua halaman |

**Pemisahan tugas:** yang menyusun tidak menetapkan. Bagian SDM menyusun permintaan, hasil seleksi, pelatihan, mutasi, dan akhir masa kerja → Pimpinan menetapkan. Kepala Unit menilai kinerja → Bagian SDM menetapkan. Kepala Unit merekomendasikan kewenangan → Pimpinan menetapkan SPK.

Izin baru (enum `SimAbility`): `manage_recruitment` (Bagian SDM), `interview_applicants` (Kepala Unit), `manage_orientation` (Bagian SDM & Kepala Unit; kegiatan umum vs unit dibedakan di aturan), `manage_training` (Bagian SDM), `manage_credentials` (Bagian SDM), `recommend_credentials` (Kepala Unit), `assess_performance` (Kepala Unit), `respond_performance` (Pegawai), `finalize_performance` (Bagian SDM), `manage_employment_changes` (Bagian SDM), `submit_resignation` (Pegawai), `approve_hr_decisions` (Pimpinan). Halaman dibuka dengan izin baca SDM yang sudah ada (`view_hr`), Pimpinan lewat `view_hr_planning`.

## Aturan perhitungan

### A. Rekrutmen

- **Permintaan tenaga** `PTK-`: unit, profesi, jabatan, jumlah, alasan, syarat, bobot seleksi.
  - *Susun dari lembar ABK*: memilih lembar ABK **final** yang selisihnya negatif → unit, profesi, dan jumlah = |selisih| terisi otomatis (kasus: RM, Perekam medis, 2). Permintaan manual (tanpa ABK) wajib beralasan, mis. menggantikan pegawai yang keluar.
  - **Jabatan wajib punya uraian jabatan disetujui** (rujukan kualifikasi; uraian jabatan Perekam Medis Pelaksana disusun mahasiswa di bukti praktik Tahap 2). Bila belum ada, permintaan tidak bisa diajukan dengan pesan "Susun dan setujui uraian jabatan dulu".
  - **Syarat administrasi terstruktur** (bawaan dari paket per profesi, bisa diubah sebelum diajukan): pendidikan minimal (jenjang SMA < D3 < D4 = S1 < S2), bidang pendidikan yang diterima, STR profesi wajib (otomatis untuk profesi berizin), pengalaman minimal (tahun, boleh 0).
  - **Bobot seleksi** bawaan: tes 40%, wawancara 60%, **nilai minimal 70** (angka latihan, buatan sendiri).
  - Alur: draf → diajukan → **disetujui Pimpinan** (lowongan dibuka) / ditolak beralasan.
- **Lamaran masuk**: saat lowongan dibuka, lamaran fiktif di paket untuk profesi itu otomatis tercatat di permintaan (nomor `PLM-` dari paket) beserta **nilai tes tertulis** (hasil tes tiruan, angka tetap dari paket). Lamaran tidak diketik mahasiswa.
- **Seleksi administrasi** (Bagian SDM): aplikasi menampilkan pencocokan setiap syarat (✓/✗) dari data pelamar. Keputusan lolos/tidak lolos tetap diambil petugas; menyatakan lolos padahal ada syarat ✗ wajib beralasan (tidak diblokir, dinilai lewat kunci jawaban).
- **Wawancara** (Kepala Unit): nilai 0–100 untuk pelamar yang lolos administrasi. Lembar kasus memuat catatan wawancara fiktif + nilai rujukan.
- **Nilai akhir** = tes × bobot tes + wawancara × bobot wawancara (2 desimal). **Peringkat** di antara pelamar lolos administrasi dengan nilai akhir ≥ nilai minimal; bila sama: nilai wawancara lebih tinggi → pengalaman lebih lama → kode pelamar. Peringkat 1 sampai jumlah kebutuhan = **diterima**, berikutnya = **cadangan**, sisanya = **tidak diterima**.
- **Hasil seleksi** diajukan Bagian SDM (angka dibekukan, tanggal mulai kerja bawaan hari ini, paling lambat 30 hari ke depan) → **disetujui Pimpinan** → setiap pelamar diterima menjadi **pegawai baru**:
  - nomor pegawai berikutnya (`PGW-030`, …), unit/profesi/jabatan dari permintaan, pusat biaya dari unit, **hubungan kerja Kontrak**, tarif lembur dari profesi, aktif; dihitung "tenaga tersedia" mulai tanggal mulai kerja;
  - dokumen ijazah & STR pelamar tercatat **belum diverifikasi**; **kontrak kerja** baru tercatat terverifikasi (berlaku 1 tahun); SIP belum ada (diurus sesudah diterima);
  - **program orientasi** `ORT-` dibuat otomatis dari templat.

### B. Orientasi

- Templat paket: **kegiatan umum** (dicentang Bagian SDM) dan **kegiatan unit** (dicentang Kepala Unit atau pendamping), mis. visi-misi & tata tertib, K3 dan tanggap darurat, pencegahan infeksi, keselamatan pasien, sistem informasi (umum); alur kerja unit, SOP unit, pengenalan alat & ruang (unit). Teks fiktif.
- **Pendamping**: pegawai aktif dengan profesi sama di unit yang sama, ditunjuk Kepala Unit (wajib sebelum kegiatan unit dicentang).
- **Selesai**: semua kegiatan tercentang → Kepala Unit memilih *layak bekerja mandiri* (status selesai) atau *perpanjang orientasi* (tanggal rencana baru + catatan). Selama orientasi berjalan, kredensial tidak bisa diajukan (KR-2).

### C. Pelatihan

- **Kebutuhan pelatihan** (dihitung, tidak disimpan):
  - **P-1 Kompetensi wajib jadwal**: pegawai aktif di unit yang kebutuhan shiftnya mewajibkan kompetensi (mis. perawat IGD → BTCLS) tetapi sertifikatnya tidak ada, belum diverifikasi, atau berakhir ≤ 90 hari.
  - **P-2 Rencana pengembangan**: pelatihan yang ditulis di penilaian kinerja yang sudah ditetapkan.
  - Ditampilkan juga **jam pelatihan 12 bulan terakhir** per pegawai vs target 20 jam (keterangan, bukan kebutuhan).
- **Kegiatan pelatihan** `PLT-`: judul, internal/eksternal, penyelenggara fiktif, tanggal mulai–selesai, **jam pelajaran (JPL)**, sertifikat yang dihasilkan (nama + masa berlaku tahun, boleh kosong), biaya (keterangan), peserta (dipilih dari daftar kebutuhan atau pegawai aktif lain + alasan).
  - Alur: draf → diajukan → **disetujui Pimpinan** / ditolak → **hasil dicatat** (Bagian SDM, setelah tanggal selesai lewat atau hari ini): per peserta *lulus / tidak lulus / tidak hadir* → selesai.
  - Peserta **lulus** mendapat jam pelatihan = JPL kegiatan dan, bila kegiatan menghasilkan sertifikat, **sertifikat otomatis tercatat di register dokumen** (jenis sertifikat, nomor `{PLT}/{nomor urut}`, terbit = tanggal selesai, berlaku sampai = terbit + masa berlaku, status **terverifikasi** oleh pencatat hasil). Sertifikat ini langsung dipakai pemeriksaan kompetensi jadwal (B-4).
- **Jam pelatihan** pegawai = jumlah JPL kegiatan yang ia lulus dalam periode (termasuk riwayat paket).

### D. Kredensial

- **Wajib kredensial**: profesi yang di paket wajib STR & SIP.
- **Berkas kredensial** `KRD-`: pegawai, jenis (**awal** / **rekredensial**), daftar **kewenangan** dari paket per profesi (teks fiktif).
- **Pemeriksaan otomatis** saat diajukan (Bagian SDM), dibekukan di berkas:
  - **KR-1 Dokumen**: semua dokumen wajib profesi (ijazah, STR, SIP; kontrak bila bukan pegawai tetap) ada, **terverifikasi**, dan berlaku hari ini;
  - **KR-2 Orientasi**: tidak ada program orientasi yang masih berjalan.

  Bila ada yang gagal, berkas tidak bisa diajukan (pesan menyebut syarat yang kurang).
- **Rekomendasi** (Kepala Unit) per kewenangan: *mandiri* / *dengan supervisi* / *tidak diberikan*, + catatan. Minimal satu kewenangan mandiri atau dengan supervisi. Kepala Unit juga bisa **mengembalikan** berkas beralasan.
- **Penetapan** (Pimpinan): **SPK** `SPK-` berlaku dari tanggal penetapan sampai **3 tahun** kemudian dikurangi satu hari (angka latihan di paket). Rekredensial: SPK baru menggantikan SPK lama mulai tanggal penetapan; yang lama tetap tersimpan "digantikan".
- **Pengingat rekredensial**: SPK berakhir ≤ 90 hari (kuning), sudah berakhir (merah), sama seperti pengingat dokumen.
- **Aturan jadwal baru B-5 Kredensial**: pegawai dengan profesi wajib kredensial tanpa SPK berlaku pada tanggal shift. Penugasan baru ditolak; penugasan lama ditandai benturan dan masuk daftar kekosongan; calon pengganti hanya yang SPK-nya berlaku. Pegawai lama di paket sudah punya SPK berlaku melewati akhir jadwal paket, jadi daftar kekosongan paket tidak berubah.

### E. Kinerja

- **Lembar penilaian** `PKP-` per pegawai aktif + **periode** (tanggal mulai–selesai, maks. 12 bulan, selesai ≤ hari ini; **bawaan 3 bulan terakhir** karena data jadwal paket hanya mencakup 2 minggu ke belakang; di rumah sakit sungguhan biasanya per semester/tahun).
- Jabatan pegawai **wajib punya uraian jabatan disetujui** yang berlaku pada akhir periode (sumber sasaran).
- **Komponen dan bobot** (buatan sendiri):

  | Komponen | Bobot | Sumber | Skor 0–100 |
  |---|---|---|---|
  | **S Sasaran kerja** | 60% | Setiap butir **hasil kerja** uraian jabatan menjadi satu sasaran (boleh ditambah sasaran lain, maks. 6 butir). Kepala Unit mengisi target dan realisasi | rata-rata capaian; capaian butir = min(realisasi ÷ target, 1) × 100 |
  | **H Kehadiran** | 20% | Jadwal dinas & presensi (Tahap 2) dalam periode | penugasan **hadir tanpa catatan** ÷ penugasan yang sudah selesai dan bukan cuti × 100 (terlambat, pulang cepat, presensi tidak lengkap, dan tidak hadir menurunkan skor) |
  | **L Pelatihan** | 10% | Jam pelatihan lulus dalam periode | min(jam ÷ target prorata, 1) × 100; target prorata = 20 jam × hari periode ÷ 365, dibulatkan ke 0,5 jam |
  | **D Dokumen izin** | 10% | Register dokumen | dokumen wajib terverifikasi & berlaku pada akhir periode ÷ dokumen wajib × 100 |

- **Komponen tanpa data** (mis. pegawai tanpa jadwal dalam periode) tidak dihitung; bobotnya dibagi ulang proporsional ke komponen lain (pola evaluasi pemasok E-1–E-4).
- **Nilai** = Σ skor × bobot efektif (2 desimal). **Predikat** (buatan sendiri): ≥ 90 *Sangat baik*, ≥ 76 *Baik*, ≥ 61 *Cukup*, < 61 *Kurang*.
- Alur: draf (Kepala Unit; indikator otomatis bisa **dihitung ulang**) → **diajukan ke pegawai** → **Pegawai menanggapi** (*setuju* / *keberatan* + tanggapan wajib) → **Bagian SDM menetapkan** (angka dibekukan; bila ada keberatan, catatan penetapan wajib) atau **mengembalikan** ke Kepala Unit. Kepala Unit juga mengisi **rencana pengembangan** (judul pelatihan) yang menjadi kebutuhan pelatihan P-2.

### F. Mutasi

- **Mutasi pegawai** `MPG-`: jenis (**rotasi** = pindah unit; **promosi**; **penyesuaian jabatan**), unit tujuan, jabatan tujuan, pusat biaya tujuan (bawaan dari unit tujuan), **tanggal efektif**, alasan. Data asal (unit, jabatan, pusat biaya) dibekukan di catatan mutasi.
- Alur: draf (Bagian SDM) → diajukan → **ditetapkan Pimpinan** / ditolak beralasan.
- Saat ditetapkan: semua penugasan pegawai itu **di unit asal** pada tanggal ≥ tanggal efektif yang masih "bertugas" menjadi **perlu pengganti** (pola cuti disetujui). Mutasi tanpa pindah unit tidak melepas shift.
- **Penerapan** (pada tanggal efektif, lihat tafsiran bawaan 5): unit, jabatan, dan pusat biaya pegawai berubah. **Riwayat jabatan** di detail pegawai = mulai kerja + daftar mutasi.
- Satu pegawai tidak boleh punya dua mutasi yang belum diterapkan, dan mutasi tidak boleh untuk pegawai yang punya akhir masa kerja ditetapkan.

### G. Akhir masa kerja

- **Akhir masa kerja** `AMK-`: jenis (**mengundurkan diri**, **pensiun**, **kontrak berakhir**, **meninggal dunia**, **diberhentikan**), tanggal pemberitahuan, **hari kerja terakhir** (pegawai nonaktif mulai hari berikutnya), alasan.
  - **Pengunduran diri** diajukan **Pegawai** (pegawai fiktif dipilih di formulir); jenis lain disusun Bagian SDM.
  - Pemberitahuan pengunduran diri kurang dari **30 hari** (angka latihan) diberi **peringatan**, tidak diblokir.
  - Alur: diajukan → **ditetapkan Pimpinan** / ditolak beralasan.
- Saat ditetapkan: penugasan pegawai sesudah hari kerja terakhir yang masih "bertugas" menjadi **perlu pengganti**; cuti yang belum dimulai sesudah tanggal itu dibatalkan otomatis dengan catatan.
- **Daftar periksa keluar** (templat paket):
  1. serah terima tugas kepada pegawai lain di unit yang sama (Kepala Unit);
  2. pengembalian kartu identitas, kunci, dan seragam (fiktif; Bagian SDM);
  3. wawancara keluar, khusus pengunduran diri (catatan; Bagian SDM);
  4. **penyelesaian hak** (Bagian SDM): sisa cuti tahunan dihitung otomatis lalu dibekukan; **lembur yang sudah disetujui wajib sudah masuk rekap `RLB-`**, bila belum butir ini tidak bisa dicentang (pesan menyebut nomor pengajuan lembur).
- **Selesai**: semua butir tercentang → nomor **surat keterangan kerja** `SKK-` terbit (cetak). Status pegawai menjadi **nonaktif** pada hari setelah hari kerja terakhir (diterapkan saat jatuh tempo), dengan tanggal dan alasan keluar tersimpan.

## Tabel baru dan kolom tambahan

> Semua tabel punya `sim_workspace_id` (tidak digambar), terdaftar di `SimTables` (arsip, reset, cadangan). Status/jenis disimpan sebagai string + enum PHP. Nomor dibuat `SimNumberGenerator::hrNumber`. Nama kolom & indeks bisa disesuaikan di 23-2/23-4.

```mermaid
erDiagram
    sim_workload_analyses ||--o{ sim_staff_requests : "dasar"
    sim_job_descriptions ||--o{ sim_staff_requests : "jabatan"
    sim_staff_requests ||--|{ sim_applicants : "lamaran"
    sim_applicants |o--o| sim_employees : "diterima jadi"
    sim_employees ||--o{ sim_orientations : ""
    sim_orientations ||--|{ sim_orientation_items : ""
    sim_trainings ||--|{ sim_training_participants : ""
    sim_employees ||--o{ sim_training_participants : ""
    sim_training_participants |o--o| sim_employee_documents : "sertifikat"
    sim_employees ||--o{ sim_credentials : ""
    sim_credentials ||--|{ sim_credential_privileges : ""
    sim_employees ||--o{ sim_performance_reviews : ""
    sim_performance_reviews ||--|{ sim_performance_goals : ""
    sim_employees ||--o{ sim_employee_transfers : ""
    sim_employees ||--o{ sim_employment_endings : ""

    sim_staff_requests {
        string request_number "PTK-0001"
        bigint sim_service_unit_id FK
        string profession
        string position
        bigint sim_job_description_id FK
        bigint sim_workload_analysis_id FK "nullable"
        int quantity
        text reason
        json requirements "jenjang, bidang, STR, pengalaman"
        decimal test_weight "40"
        decimal interview_weight "60"
        decimal pass_score "70"
        enum status "draft | submitted | open | rejected | result_submitted | completed | cancelled"
        date start_work_on "tanggal mulai kerja pegawai baru"
        string decided_by "persetujuan permintaan & hasil: siapa, kapan, catatan"
    }
    sim_applicants {
        bigint sim_staff_request_id FK
        string applicant_code "PLM-0001 (dari paket)"
        string name "fiktif"
        string education_level
        string education_field
        string str_profession "nullable"
        int experience_years
        decimal test_score "dari paket"
        decimal interview_score "Kepala Unit"
        enum admin_status "pending | passed | failed"
        text admin_note
        decimal final_score "dibekukan"
        int rank
        enum decision "accepted | reserve | not_accepted"
        bigint sim_employee_id FK "pegawai baru"
    }
    sim_orientations {
        string orientation_number "ORT-0001"
        bigint sim_employee_id FK
        bigint mentor_employee_id FK
        date starts_on
        date planned_end_on
        enum status "in_progress | completed"
        text evaluation_note
        datetime completed_at
    }
    sim_orientation_items {
        int position
        enum category "general | unit"
        string title
        datetime done_at
        bigint done_by FK
        text note
    }
    sim_trainings {
        string training_number "PLT-0001 / PLT-H01 riwayat"
        string title
        enum kind "internal | external"
        string organizer
        date starts_on
        date ends_on
        decimal hours "JPL"
        string certificate_name "nullable"
        int certificate_valid_years "nullable"
        decimal cost "keterangan"
        enum status "draft | submitted | approved | rejected | completed | cancelled"
        bool is_history
    }
    sim_training_participants {
        bigint sim_training_id FK
        bigint sim_employee_id FK
        string need_source "P-1 | P-2 | lain"
        enum result "pending | passed | failed | absent"
        bigint sim_employee_document_id FK "sertifikat"
    }
    sim_credentials {
        string credential_number "KRD-0001"
        bigint sim_employee_id FK
        enum kind "initial | recredential"
        enum status "draft | submitted | recommended | returned | established | rejected | superseded"
        json checks "KR-1, KR-2 dibekukan"
        string spk_number "SPK-0001"
        date valid_from
        date valid_until
    }
    sim_credential_privileges {
        int position
        string privilege "teks fiktif dari paket"
        enum recommendation "independent | supervised | not_granted"
        text note
    }
    sim_performance_reviews {
        string review_number "PKP-0001"
        bigint sim_employee_id FK
        bigint sim_job_description_id FK
        date period_start
        date period_end
        json components "S, H, L, D + bobot efektif, dibekukan"
        decimal score
        enum rating "very_good | good | fair | poor"
        enum status "draft | submitted | responded | finalized | returned"
        enum employee_response "agree | object"
        text response_note
        text development_plan
    }
    sim_performance_goals {
        int position
        string description
        string output_unit
        decimal target
        decimal actual
    }
    sim_employee_transfers {
        string transfer_number "MPG-0001"
        bigint sim_employee_id FK
        enum kind "rotation | promotion | adjustment"
        bigint from_unit_id FK
        string from_position
        bigint from_cost_center_id FK
        bigint to_unit_id FK
        string to_position
        bigint to_cost_center_id FK
        date effective_on
        enum status "draft | submitted | established | rejected | applied"
        int released_shifts
    }
    sim_employment_endings {
        string ending_number "AMK-0001"
        bigint sim_employee_id FK
        enum kind "resignation | retirement | contract_end | death | dismissal"
        date notified_on
        date last_working_day
        enum status "submitted | established | rejected | completed"
        json checklist "butir + siapa/kapan"
        bigint handover_employee_id FK
        decimal leave_balance_days "dibekukan"
        string certificate_number "SKK-0001"
        bool applied
    }
```

Kolom tambahan:
- `sim_employees`: `ended_on` (date, nullable), `end_reason` (string, nullable), `sim_applicant_id` (nullable, asal rekrutmen).
- Kolom persetujuan di setiap tabel mengikuti pola yang sudah ada (`…_by`, `…_sim_role`, `…_at`, `…_note`).

## Paket data (tambahan, RSU Sehat Bersama)

Semua tanggal relatif terhadap tanggal muat paket (pola Tahap 2). Semua nama dan angka **fiktif, buatan sendiri**.

- **Syarat rekrutmen per profesi** (`recruitment_requirements`), mis. Perekam medis: minimal D3, bidang *Rekam Medis dan Informasi Kesehatan* atau *Manajemen Informasi Kesehatan*, STR perekam medis wajib, pengalaman 0 tahun.
- **Lamaran fiktif** (`applicants`, profesi Perekam medis), dengan nilai tes tertulis tiruan dan nilai wawancara rujukan untuk lembar kasus:

  | Kode | Nama (fiktif) | Pendidikan | STR | Pengalaman | Tes | Wawancara rujukan | Nilai akhir (40/60) | Hasil yang benar |
  |---|---|---|---|---|---|---|---|---|
  | PLM-0001 | Anisa Rahmawati | D3 RMIK | ada | 2 th | 82 | 85 | 83,80 | **diterima** (1) |
  | PLM-0002 | Bima Aryasena | D3 RMIK | ada | 0 th | 75 | 78 | 76,80 | cadangan (3) |
  | PLM-0003 | Citra Ayuningtyas | D3 RMIK | **belum ada** | 0 th | 92 | 88 | 89,60 | tidak lolos administrasi (jebakan) |
  | PLM-0004 | Dani Kurniawan | D4 MIK | ada | 3 th | 80 | 82 | 81,20 | **diterima** (2) |
  | PLM-0005 | Eka Fitriyani | **D3 Keperawatan** | STR perawat | 1 th | 85 | 80 | 82,00 | tidak lolos administrasi (jebakan) |
  | PLM-0006 | Fajar Hidayatullah | D3 RMIK | ada | 1 th | 68 | 70 | 69,20 | tidak diterima (< 70) |

- **Pegawai baru masa orientasi**: `PGW-029` perawat IGD, kontrak, mulai kerja 7 hari sebelum tanggal muat; ijazah, STR, SIP, dan kontrak terverifikasi; **belum punya BTCLS dan SPK**; `ORT-0001` dengan 4 dari 9 kegiatan sudah dicentang, pendamping belum ditunjuk. Tidak dijadwalkan di jadwal paket. *Dampak:* jumlah pegawai paket menjadi 29 (aktif 28); test yang menghitung pegawai disesuaikan.
- **Templat orientasi** (5 kegiatan umum + 4 kegiatan unit) dan **templat daftar periksa keluar**.
- **Riwayat pelatihan** (`is_history`, tanpa persetujuan ulang): `PLT-H01` *Pencegahan dan Pengendalian Infeksi Dasar* 4 JPL, 40 hari sebelum tanggal muat, peserta semua perawat lama (lulus); `PLT-H02` *Komunikasi Efektif* 3 JPL, 60 hari sebelumnya, peserta perekam medis dan kasir (lulus).
- **Daftar kewenangan per profesi** (`credential_privileges`, teks fiktif administratif, mis. perekam medis: penyediaan dan penyimpanan berkas rekam medis; pengodean diagnosis dan tindakan latihan; pelepasan informasi sesuai prosedur).
- **SPK pegawai lama**: semua pegawai aktif berprofesi berizin **kecuali PGW-021** (SIP belum diverifikasi, belum dikredensial) dan PGW-029 punya SPK berlaku (terbit 1–2 tahun lalu, berlaku 3 tahun). **SPK PGW-005 (dr. Fajar) berakhir 45 hari lagi** → kasus rekredensial. Nomor `SPK-0001`… dan `KRD-0001`… dipakai paket, jadi nomor buatan mahasiswa melanjutkan.
- **Lembur PGW-020** 2 jam disetujui beberapa hari sebelum tanggal muat, belum direkap (bahan daftar periksa keluar). Tanggal pastinya dipilih di 23-4 agar tidak mengubah rekap lembur bulan lalu PB-04 (Rp425.000) yang sudah jadi kunci jawaban.
- **Jebakan** (`traps`): `ineligible_applicant` (PLM-0003 tanpa STR dengan nilai tertinggi, PLM-0005 ijazah bidang lain).

## Bukti praktik buatan sendiri → kunci jawaban dosen

| Kode | Kasus | Hasil yang diharapkan |
|---|---|---|
| `u05a.recruitment` | Lembar ABK RM final (kurang 2) → permintaan tenaga Perekam Medis Pelaksana 2 orang disetujui → seleksi → hasil disetujui | Diterima **PLM-0001 & PLM-0004** (dengan nilai wawancara rujukan), PLM-0002 cadangan; dua pegawai baru aktif di RM |
| `trap.ineligible_applicant` | Jebakan pelamar | PLM-0003 dan PLM-0005 **tidak lolos administrasi** dan tidak diterima |
| `u05a.orientation` | `ORT-0001` PGW-029 | Pendamping ditunjuk, 9/9 kegiatan selesai, dinyatakan *layak bekerja mandiri* |
| `u05a.training` | Kebutuhan P-1 BTCLS: PGW-016 (berakhir 30 hari) & PGW-029 (belum ada) → *Pelatihan BTCLS (simulasi)* 16 JPL, sertifikat 2 tahun | Disetujui, keduanya lulus, sertifikat BTCLS baru terverifikasi di register dokumen |
| `u05a.credential` | PGW-021 Laras (SIP belum diverifikasi) | SIP diverifikasi → KR-1 lolos → rekomendasi Kepala Unit RM → **SPK ditetapkan**; sesudahnya Laras bisa dijadwalkan di RM |
| `u05a.recredential` | SPK dr. Fajar (PGW-005) berakhir 45 hari lagi | Rekredensial ditetapkan, SPK baru berlaku 3 tahun, SPK lama "digantikan" |
| `u05a.performance` | Penilaian kinerja PGW-016 Teguh (Perawat Pelaksana IGD, uraian `UJ-0001`), periode bawaan 3 bulan; lembar kasus: catatan asuhan keperawatan target 120 realisasi 108, lembar serah terima target 60 realisasi 60 | S = 95; H dari presensi paket (1 kali tidak hadir); L dari riwayat PPI 4 JPL vs target 5 jam (atau 100 bila BTCLS sudah lulus); D = 100 → nilai ± 93 *Sangat baik*. Angka pasti dihitung dan dicatat di *Catatan pembangunan 23-4*; kunci jawaban menerima nilai yang sesuai rumus dari angka yang dibekukan |
| `u05a.transfer` | Rotasi PGW-019 Nita (perawat IGD) ke Poli Anak mulai hari ke-10 | Mutasi ditetapkan; shift IGD Nita sejak hari ke-10 menjadi perlu pengganti (jumlah pasti di 23-4) |
| `u05a.ending` | Pengunduran diri PGW-020 Eko (perekam medis), hari kerja terakhir hari ke-9, diajukan Pegawai | Ditetapkan (dengan peringatan pemberitahuan < 30 hari); shift RM Eko sesudah hari ke-9 perlu pengganti; lembur 2 jam masuk rekap `RLB-` sebelum daftar periksa selesai; `SKK-` terbit |

Rangkaian kasus sengaja saling menyambung: kekurangan RM dari ABK → rekrutmen; Eko keluar → shift RM perlu pengganti → Laras baru bisa mengisi setelah dikredensial; PGW-029 baru bisa dijadwalkan di IGD setelah orientasi, BTCLS, dan SPK.

## Tambahan di luar teks (disebut terang-terangan)

- Aturan jadwal **B-5 Kredensial** dan pengingat rekredensial (akibat Keputusan 2).
- **Daftar kebutuhan pelatihan** otomatis (P-1, P-2) dan rekap jam pelatihan vs target.
- **Riwayat jabatan** dan tab baru di detail pegawai (orientasi, pelatihan & jam, SPK, kinerja, mutasi, akhir masa kerja).
- **Dasbor Ketenagaan** mendapat bagian *Siklus pegawai*: lowongan terbuka, pelamar, pegawai baru, masa orientasi, SPK berakhir ≤ 90 hari, jam pelatihan rata-rata, sebaran predikat kinerja, mutasi, pegawai keluar, dan **angka pergantian pegawai** (keluar ÷ rata-rata pegawai aktif periode × 100). Laporan SDM per periode ikut memuatnya (cetak + ekspor dari sumber angka yang sama).
- **Cetak** (semua berlabel simulasi): permintaan tenaga, berita acara hasil seleksi, lembar orientasi, daftar peserta & hasil pelatihan, sertifikat pelatihan (bertulisan SIMULASI), SPK + rincian kewenangan, lembar penilaian kinerja, SK mutasi, SK akhir masa kerja, surat keterangan kerja.
- **Kunci jawaban** 9 baris di atas + kartu **Hasil kerja**: pegawai baru diterima, orientasi selesai, peserta pelatihan lulus, SPK ditetapkan, penilaian kinerja ditetapkan, mutasi ditetapkan, akhir masa kerja ditetapkan (semua bertanda "(U-05A)").

## Halaman

Grup menu "SDM (U-05A)" ditambah 6 menu setelah Dasbor Ketenagaan, urut siklus pegawai (hanya ruang RS, pola Langkah 22):

| Menu | Rute | Isi |
|---|---|---|
| **Rekrutmen** | `sdm/rekrutmen`, `sdm/rekrutmen/{id}` | Daftar permintaan tenaga + *Susun dari lembar ABK*; detail: syarat, persetujuan, tab lamaran (pencocokan syarat ✓/✗, lolos/tidak lolos), tab wawancara, tab hasil (peringkat, nilai akhir, diterima/cadangan), ajukan & setujui hasil, pegawai baru yang terbentuk; cetak |
| **Orientasi** | `sdm/orientasi`, `sdm/orientasi/{id}` | Daftar program (berjalan/selesai); detail: pendamping, kegiatan umum & unit dengan centang, evaluasi akhir; cetak lembar orientasi |
| **Pelatihan** | `sdm/pelatihan`, `sdm/pelatihan/{id}` | Tab kebutuhan (P-1, P-2, jam vs target), tab kegiatan; detail: peserta, persetujuan, catat hasil, sertifikat yang terbit; cetak daftar peserta & sertifikat |
| **Kredensial** | `sdm/kredensial`, `sdm/kredensial/{id}` | Tab SPK (berlaku/segera berakhir/berakhir, belum dikredensial), tab berkas; detail: KR-1–KR-2, kewenangan + rekomendasi, penetapan; cetak SPK + rincian kewenangan |
| **Penilaian Kinerja** | `sdm/kinerja`, `sdm/kinerja/{id}` | Daftar lembar per periode; detail: sasaran (target/realisasi), indikator otomatis dengan dokumen asal angka, hitung ulang, tanggapan pegawai, penetapan, rencana pengembangan; cetak |
| **Mutasi & Akhir Masa Kerja** | `sdm/mutasi`, `sdm/mutasi/{id}`, `sdm/akhir-kerja/{id}` | Tab mutasi, tab akhir masa kerja; detail mutasi: data asal → tujuan, shift yang dilepas; detail akhir masa kerja: daftar periksa, sisa cuti, lembur belum direkap, surat keterangan kerja; cetak SK & surat |

Halaman lama yang berubah: **Data Pegawai** (detail: tab baru, riwayat jabatan; status aktif terkunci bila ada akhir masa kerja), **Jadwal & Shift** (benturan B-5, calon pengganti memeriksa SPK), **Dokumen & Kompetensi** (sertifikat dari pelatihan bertanda asal `PLT-`), **Analisis Beban Kerja** (tombol *Buat permintaan tenaga* pada lembar final yang kurang), **Dasbor Ketenagaan** + laporan SDM.

## Yang sengaja **tidak** dibuat

- Portal lamaran publik, tes daring, dan unggah berkas lamaran (lamaran fiktif dari paket; dokumen hanya dicatat).
- Penilaian kemampuan klinis, logbook tindakan, dan peran komite medik/keperawatan terpisah (aplikasi tidak memberi keputusan klinis; AGENT.md §2 butir 3).
- Gaji, pesangon, dan hak keuangan akhir masa kerja (penggajian di Langkah 24; pesangon tidak dihitung).
- Rencana pelatihan tahunan beranggaran, e-learning, dan penilaian 360 derajat.
- Mutasi antar-fasilitas, sambungan ke BPJS Ketenagakerjaan atau sistem kepegawaian sungguhan.

## Uji (Pest) yang harus lolos

- Rekrutmen: susun dari lembar ABK final (jumlah = |selisih|), wajib uraian jabatan disetujui, lamaran masuk saat lowongan dibuka, pencocokan syarat (jenjang, bidang, STR), lolos dengan syarat ✗ wajib beralasan, nilai akhir & peringkat & batas nilai, diterima ≤ kebutuhan, hasil disetujui → pegawai baru + dokumen + kontrak + orientasi; kasus paket menghasilkan PLM-0001 & PLM-0004.
- Orientasi: kegiatan unit butuh pendamping; selesai hanya bila semua kegiatan tercentang; perpanjangan.
- Pelatihan: kebutuhan P-1 dari kebutuhan shift + sertifikat; peserta lulus → sertifikat terverifikasi di register dan B-4 terpenuhi; jam pelatihan & riwayat.
- Kredensial: KR-1 gagal bila SIP belum diverifikasi, KR-2 gagal saat orientasi berjalan; SPK berlaku 3 tahun; rekredensial menggantikan; **B-5** menolak penugasan tanpa SPK dan menandai penugasan lama; jadwal paket tanpa benturan B-5 baru.
- Kinerja: rumus S/H/L/D, bobot dibagi ulang tanpa data, predikat, angka beku saat ditetapkan, keberatan wajib tanggapan, pemisahan tugas.
- Mutasi: shift unit asal sejak tanggal efektif jadi perlu pengganti; perubahan diterapkan saat jatuh tempo; riwayat; tolak mutasi ganda.
- Akhir masa kerja: nonaktif sesudah hari kerja terakhir, shift dilepas, cuti mendatang dibatalkan, sisa cuti dibekukan, lembur belum direkap memblokir butir penyelesaian hak, `SKK-` terbit.
- Izin per peran (diizinkan & ditolak), jejak aktivitas untuk setiap penetapan, tabel baru ikut arsip/reset/cadangan.

## Pembagian langkah

| Langkah | Isi |
|---|---|
| **23-1** | Rancangan ini |
| **23-2** | Backend rekrutmen, orientasi, pelatihan: migrasi, model, enum, izin, action, layanan (seleksi, kebutuhan pelatihan, jam pelatihan), paket (syarat, lamaran, PGW-029, templat orientasi, riwayat pelatihan), test |
| **23-3** | Tampilan Rekrutmen, Orientasi, Pelatihan + cetak; tombol *Buat permintaan tenaga* di ABK; test tampilan |
| **23-4** | Backend kredensial (+ B-5), kinerja, mutasi, akhir masa kerja: migrasi, action, layanan (penerapan jatuh tempo), paket (kewenangan, SPK lama, lembur PGW-020), test |
| **23-5** | Tampilan Kredensial, Penilaian Kinerja, Mutasi & Akhir Masa Kerja + cetak; detail pegawai & dasbor; kunci jawaban; hasil kerja; test tampilan; cek di browser |

## Catatan pembangunan 23-2 (backend rekrutmen, orientasi, pelatihan)

- **Tabel** (migrasi `2026_12_29_000800`): `sim_staff_requests` (`PTK-`), `sim_applicants` (`PLM-` dari paket), `sim_orientations` (`ORT-`) + `sim_orientation_items`, `sim_trainings` (`PLT-`, riwayat `PLT-H01`…) + `sim_training_participants`; semuanya terdaftar di `SimTables`. **Asal rekrutmen pegawai dibaca dari `sim_applicants.sim_employee_id`** (relasi `SimEmployee::applicant()`); kolom balik `sim_employees.sim_applicant_id` tidak dibuat agar tidak ada rujukan melingkar saat reset/cadangan. Kolom `ended_on`/`end_reason` menyusul di 23-4.
- **Izin** yang dibuat di 23-2: `manage_recruitment`, `manage_orientation`, `manage_training` (Bagian SDM), `interview_applicants`, `manage_orientation` (Kepala Unit), `approve_hr_decisions` (Pimpinan). Tujuh izin lainnya dibuat di 23-4. Kegiatan orientasi umum vs unit dibedakan dari **peran yang sedang aktif** (Bagian SDM / Kepala Unit), karena keduanya memegang `manage_orientation`.
- **Paket** (`RsuHrData::development()`): `hr_development` (bobot tes 40, nilai minimal 70, mulai kerja ≤ 30 hari, kontrak 1 tahun, orientasi 30 hari, target 20 jam), `recruitment_requirements` (perekam medis, perawat, analis laboratorium, administrasi keuangan; profesi lain bawaan D3 bidang apa saja), 6 `applicants`, `orientation_template` (5 umum + 4 unit), `orientations` (ORT-0001 PGW-029, 4 kegiatan umum selesai), `training_history` (PLT-H01 untuk 10 perawat aktif, PLT-H02 untuk 3 perekam medis aktif + 2 kasir, tanpa sertifikat), tarif lembur per profesi untuk pegawai baru. **PGW-029** Putri Anggraeni (fiktif): mulai kerja 7 hari sebelum tanggal muat (kolom paket `started_days_ago`), ijazah/STR/SIP/kontrak terverifikasi, kontrak berakhir tepat 1 tahun setelah mulai kerja, tanpa BTCLS. Jebakan `ineligible_applicant` dan kunci jawaban (`expected_results`) **ditambahkan di 23-5** bersama pemeriksanya, supaya kunci jawaban tidak sempat memuat baris "periksa manual".
- **Permintaan tenaga dari lembar ABK** memakai **usulan tenaga** (`proposed_change`) lembar final: jumlah boleh dikurangi tetapi tidak melebihi usulan, dan satu lembar ABK hanya dipakai satu permintaan yang masih berjalan. Jabatan bawaan = jabatan terbanyak pegawai aktif profesi itu di unitnya. Uraian jabatan disetujui yang **sedang berlaku** wajib saat diajukan (bukan saat draf disimpan).
- **Lamaran masuk** saat Pimpinan menyetujui permintaan: lamaran paket dengan profesi sama yang belum pernah masuk ke permintaan lain di workspace itu. Catatan wawancara fiktif di lamaran memuat **nilai rujukan lembar kasus** (mis. "Nilai rujukan lembar kasus: 85."), agar kasus bisa dikerjakan tanpa lembar kertas terpisah.
- **Seleksi administrasi**: keputusan yang berbeda dari hasil pencocokan wajib beralasan **dua arah** (lolos padahal ada syarat ✗, atau tidak lolos padahal semua ✓). STR dicocokkan dengan profesi yang diminta (STR perawat tidak memenuhi syarat STR perekam medis). Keputusan administrasi dan nilai wawancara boleh diubah selama lowongan dibuka.
- **Hasil seleksi** minimal satu pelamar diterima; tanggal mulai kerja hari ini sampai +30 hari. Pimpinan bisa **mengembalikan** hasil (beralasan) → lowongan dibuka lagi dan angka yang dibekukan dikosongkan.
- **Pegawai baru**: nomor `PGW-` berikutnya (termasuk pegawai terhapus), pusat biaya aktif milik unit, tarif lembur profesi dari paket; ijazah & STR dari berkas lamaran bertanggal terbit = tanggal lamaran dan **belum diverifikasi**; kontrak kerja berlaku dari tanggal mulai kerja sampai 1 tahun dikurangi 1 hari, terverifikasi. `StaffCounter` (tenaga tersedia ABK) kini hanya menghitung pegawai yang **sudah mulai bekerja**, jadi pegawai baru bertanggal mulai di masa depan belum mengubah lembar ABK.
- **Pelatihan**: kegiatan yang sudah berlangsung boleh dicatat sampai 60 hari ke belakang (agar hasil bisa dicatat dalam satu sesi praktik), paling lama 30 hari, JPL kelipatan 0,5. Peserta dicocokkan dengan kebutuhan P-1 bila judul atau nama sertifikat kegiatan memuat nama kompetensinya; selain itu "di luar daftar kebutuhan" dan wajib beralasan. Sertifikat lulus bernomor `PLT-0001/01`, terbit = tanggal selesai, berlaku sampai terbit + masa berlaku (tahun). Agar sertifikat lama tergantikan di register (pengingat hilang), nama sertifikat sebaiknya sama dengan yang lama (mis. "Sertifikat BTCLS"); tampilan 23-3 mengisinya otomatis dari kebutuhan. Kebutuhan P-2 (rencana pengembangan) ditambahkan di 23-4. Pembatalan kegiatan (draf/diajukan/disetujui) beralasan.
- **Perbaikan yang ditemukan test**: copier paket membaca pengaturan langsung dari payload (`HrDevelopmentSettings::fromPayload`), karena membacanya lewat `$workspace->datasetPayload()` ikut memuat relasi sesi saat status masih "direncanakan" dan membuat cek izin reset sesudahnya keliru.
- **Test lama yang disesuaikan** karena PGW-029: jumlah pegawai 29/aktif 28, IGD 11 orang (perawat 8), kontrak 5, jumlah model 144; test formulir pegawai memakai nomor uji `PGW-040` (placeholder formulir kini "mis. PGW-030").

## Catatan pembangunan 23-3 (tampilan rekrutmen, orientasi, pelatihan)

Yang dibangun mengikuti tabel *Halaman* di atas untuk tiga menu pertama. Tafsiran tampilan yang perlu diketahui dosen:

- **Siapa membuka menu.** Rekrutmen dibuka peran yang punya izin `view_hr_planning` (Bagian SDM, Kepala Unit, Pimpinan); Pegawai tidak membukanya karena berisi data pelamar. Orientasi dan Pelatihan dibuka juga oleh Pegawai (izin `view_schedule`) sebagai pembaca, agar pegawai baru bisa melihat lembar orientasinya dan daftar pelatihan. Ketiganya hanya muncul di ruang rumah sakit.
- **Rekrutmen** (`sdm/rekrutmen`): kartu angka (lowongan dibuka, menunggu keputusan Pimpinan, pegawai baru dari rekrutmen), kartu **Usulan tenaga dari lembar ABK final** (lembar final dengan usulan tambah; tombol *Susun permintaan tenaga* atau chip "Dipakai PTK-…"), saringan status, tombol *Permintaan tenaga manual*. Pimpinan melihat pemberitahuan bila ada yang menunggu keputusannya.
- **Formulir permintaan tenaga** (`sdm/rekrutmen/baru`, `?abk=` untuk dari lembar ABK): unit, profesi, jabatan, jumlah, syarat bawaan dari paket per profesi (boleh diubah), bobot tes (bobot wawancara = sisanya) dan nilai akhir minimal. Panel samping menunjukkan uraian jabatan yang berlaku; bila belum ada, pengajuan ditolak dengan petunjuk ke menu Analisis Jabatan (draf tetap tersimpan). Mengganti profesi atau unit pada permintaan manual mengisi ulang syarat bawaan.
- **Detail permintaan tenaga**: tiga tab mengikuti urutan seleksi. *Lamaran & seleksi administrasi*: pencocokan syarat per pelamar sebagai chip ✓/✗ dan jendela *Periksa* (syarat diminta vs data pelamar, keputusan lolos/tidak lolos, alasan wajib bila berbeda dari pencocokan). *Wawancara*: catatan wawancara fiktif dari paket + *Isi nilai* oleh Kepala Unit. *Hasil seleksi*: peringkat langsung (pratinjau, belum dibekukan) dengan rumus tertulis; pelamar yang nilainya belum lengkap bertanda "Belum lengkap" (bukan "Tidak diterima"). Bagian SDM mengisi tanggal mulai kerja saat mengajukan hasil; Pimpinan menyetujui atau mengembalikan beralasan. Setelah disetujui, baris pelamar diterima menautkan ke **pegawai baru** dan **lembar orientasinya**.
- **Orientasi** (`sdm/orientasi`): kartu angka (berjalan, belum ada pendamping, selesai), daftar dengan bilah kemajuan. Detail: kegiatan umum dicentang **Bagian SDM**, kegiatan unit dicentang **Kepala Unit** dan baru bisa dicentang setelah pendamping ditunjuk (kotak centang dinonaktifkan sebelumnya). Pendamping dipilih dari pegawai aktif berprofesi sama di unit yang sama, dan boleh diganti lewat pilihan yang sama. Ada juga *Centang dengan catatan*. Evaluasi akhir oleh Kepala Unit: *Layak bekerja mandiri* (aktif bila semua kegiatan tercentang) atau *Perpanjang orientasi* (rencana selesai bawaan +14 hari, alasan wajib).
- **Pelatihan** (`sdm/pelatihan`): kartu angka (kebutuhan P-1, belum direncanakan, menunggu persetujuan, rata-rata jam 12 bulan vs target). Tiga tab: *Kebutuhan pelatihan* (P-1 per pegawai + tombol per kompetensi, mis. "BTCLS (2 pegawai)", yang membuka formulir terisi), *Kegiatan pelatihan*, *Jam pelatihan* (pegawai yang sudah mulai kerja, jam 12 bulan terakhir vs target, urut dari yang paling kurang); saringan unit.
- **Formulir pelatihan** (`sdm/pelatihan/baru`, `?kompetensi=`): bawaan penyelenggara "Diklat RSU Sehat Bersama (fiktif)" dan tanggal hari ini. Dari kompetensi, judul "Pelatihan X (simulasi)", nama sertifikat "Sertifikat X" (sama dengan nama sertifikat lama agar register menggantikannya), dan peserta dari kebutuhan yang belum direncanakan terisi otomatis. Setiap peserta menampilkan kebutuhan yang cocok; peserta di luar daftar kebutuhan wajib beralasan. Hasil per peserta (lulus/tidak lulus/tidak hadir) baru bisa dicatat setelah pelatihan disetujui dan tanggal selesai lewat.
- **Cetak** (semua berlabel simulasi): permintaan tenaga; berita acara hasil seleksi (hanya setelah hasil diajukan); lembar orientasi dengan tanda tangan pegawai, pendamping, Kepala Unit; kebutuhan & jam pelatihan (bisa per unit); daftar peserta & hasil pelatihan; sertifikat pelatihan (satu halaman per peserta lulus, bertanda air "SIMULASI").
- **Halaman lama yang berubah**: Analisis Beban Kerja (lembar final yang kurang tenaga: tombol *Buat permintaan tenaga*, atau tautan ke permintaan yang sudah ada); Dokumen & Kompetensi (sertifikat dari pelatihan bertanda chip "Dari pelatihan PLT-…").

## Catatan pembangunan 23-4 (backend kredensial, kinerja, mutasi, akhir masa kerja)

- **Tabel** (migrasi `2026_12_29_000900`): `sim_credentials` (`KRD-`, SPK `SPK-`) + `sim_credential_privileges`, `sim_performance_reviews` (`PKP-`) + `sim_performance_goals`, `sim_employee_transfers` (`MPG-`), `sim_employment_endings` (`AMK-`, surat keterangan kerja `SKK-`); kolom tambahan `sim_shifts.sim_employee_transfer_id` + `sim_employment_ending_id` (penyebab "perlu pengganti"), `sim_employees.ended_on` + `end_reason`, `sim_leave_requests.cancel_note` (status cuti baru **Dibatalkan**). Mutasi & akhir masa kerja didaftarkan di `SimTables` **sebelum** `sim_shifts` karena dirujuk penugasan; jumlah model 150.
- **Izin** yang dibuat di 23-4: `manage_credentials`, `finalize_performance`, `manage_employment_changes` (Bagian SDM), `recommend_credentials`, `assess_performance` (Kepala Unit), `respond_performance`, `submit_resignation` (Pegawai). **Tambahan satu izin di luar daftar rancangan**: `confirm_handover` (Kepala Unit) untuk butir *serah terima tugas* di daftar periksa keluar, karena butir itu milik Kepala Unit sementara butir lain milik Bagian SDM. `approve_hr_decisions` kini juga mencakup penetapan SPK, mutasi, dan akhir masa kerja.
- **B-5 hanya aktif bila paket memintanya** (`hr_development.credentials_required`, RSU: ya), jadi paket lain tidak berubah. Profesi wajib kredensial = profesi yang wajib SIP. SPK berlaku pada tanggal *d* bila terbit ≤ *d* ≤ akhir efektif; akhir efektif = tanggal akhir SPK, atau sehari sebelum SPK pengganti (rekredensial) berlaku. Penolakan penugasan baru, tanda benturan pada penugasan lama, daftar kekosongan, dan calon pengganti semuanya memakai aturan `problems()` yang sama, jadi B-5 ikut otomatis. Keadaan SPK untuk pengingat: berlaku · segera berakhir (≤ 90 hari, sama dengan batas pengingat dokumen) · berakhir · belum dikredensial.
- **Kredensial**: jenis ditentukan otomatis (awal bila belum pernah punya SPK, rekredensial bila pernah). Rekredensial baru boleh disiapkan bila SPK berakhir ≤ 90 hari lagi atau sudah berakhir; satu pegawai hanya satu berkas yang berjalan; profesi tanpa izin ditolak. Pemeriksaan KR-1 (dokumen wajib profesi + kontrak bila bukan pegawai tetap, terverifikasi dan berlaku hari itu) dan KR-2 (tidak ada orientasi berjalan) **dijalankan saat diajukan** dan dibekukan di berkas; bila ada yang gagal, berkas tidak bisa diajukan (pesan menyebut kode dan penyebabnya). Kepala Unit memberi rekomendasi per butir (paling sedikit satu mandiri/dengan supervisi) atau mengembalikan beralasan; berkas yang dikembalikan diajukan ulang dengan pemeriksaan baru. Pimpinan menetapkan: SPK berlaku dari hari penetapan sampai 3 tahun dikurangi 1 hari; SPK lama berstatus *digantikan* mulai hari itu. Penolakan beralasan.
- **Paket**: `credential_privileges` per profesi berizin (teks fiktif administratif, 2–3 butir); **24 SPK riwayat** (`SPK-0001`–`SPK-0024`, urut tanggal terbit) untuk semua tenaga kesehatan aktif kecuali PGW-021 dan PGW-029, terbit 365–730 hari sebelum tanggal muat (tidak sebelum 30 hari sesudah mulai kerja), semua butir *mandiri*; **SPK PGW-005 berakhir tepat 45 hari lagi**. Jadwal paket tetap tanpa benturan B-5 (diuji). `exit_checklist` empat butir (wawancara keluar khusus pengunduran diri). Pengaturan `credential_valid_years` 3, `resignation_notice_days` 30, `performance` (bobot, ambang predikat, periode bawaan 3 bulan, maks. 6 sasaran).
- **Lembur Eko**: `LB-0005` PGW-020, 3 hari sebelum tanggal muat, 14.00–16.00, disetujui, 2 jam × Rp30.000 = **Rp60.000**, belum direkap. Penanda paket baru `same_month` menahan tanggalnya di **bulan berjalan** (bila tanggal muat tanggal 1–3, jatuh pada tanggal 1), jadi rekap lembur bulan lalu PB-04 Rp425.000 tidak berubah. Pengajuan lembur baru mahasiswa kini mulai `LB-0006` (test jadwal disesuaikan).
- **Kinerja**: Kepala Unit menyusun lembar (periode ≤ 12 bulan, selesai ≤ hari ini, tidak sebelum mulai kerja; 1–6 sasaran; rencana pengembangan ≤ 3 judul). **Uraian jabatan disetujui yang berlaku pada akhir periode wajib ada** (sumber sasaran); sasaran bawaan = hasil kerja uraian jabatan itu. Satu pegawai hanya satu penilaian yang belum ditetapkan. **Tafsiran:** angka komponen dihitung dan **dibekukan saat diajukan ke pegawai** (bukan saat ditetapkan), supaya pegawai menanggapi angka yang sama dengan yang nanti ditetapkan; selama draf, tampilan 23-5 memakai pratinjau hitungan yang sama. Keberatan pegawai wajib beralasan; penetapan atas keberatan wajib bercatatan; pengembalian ke Kepala Unit mengosongkan tanggapan dan angka dihitung ulang saat diajukan lagi. Komponen tanpa data (mis. tanpa jadwal) tidak dihitung dan bobotnya dibagi ulang. Angka komponen disimpan sebagai JSON (100.0 terbaca 100).
- **Angka kasus Teguh (PGW-016)**, periode bawaan 16 Nov 2026–15 Feb 2027 bila dimuat 15 Feb 2027, sasaran 120/108 dan 60/60: S = (90 + 100) ÷ 2 = **95**; H = 11 dari 12 penugasan hadir tanpa catatan (1 tidak hadir) = **91,67**; L = PLT-H01 4 JPL ÷ target prorata 5,0 jam (20 × 92 ÷ 365 = 5,04 → 5,0) = **80**; D = 3/3 = **100**; nilai = 57 + 18,33 + 8 + 10 = **93,33 Sangat baik**. Angka H bergantung pada jumlah hari jadwal yang sudah lewat, jadi kunci jawaban 23-5 menerima nilai yang sesuai rumus dari angka yang dibekukan.
- **P-2**: judul rencana pengembangan dari penilaian yang **ditetapkan** (pegawai aktif) menjadi kebutuhan pelatihan P-2, satu per pegawai + judul (penetapan terbaru), dan hilang setelah pegawai lulus pelatihan yang cocok (judul/nama sertifikat memuat judul kebutuhan) yang selesai pada/sesudah hari penetapan. Urutan daftar: P-1 dulu (urutan lama tidak berubah), lalu P-2. Formulir pelatihan otomatis mengenali peserta P-2.
- **Mutasi**: satu pegawai hanya satu perubahan yang belum berlaku (mutasi draf/diajukan/ditetapkan, atau akhir masa kerja diajukan/ditetapkan/selesai). Tanggal efektif hari ini sampai +180 hari; rotasi wajib beda unit, promosi/penyesuaian wajib beda jabatan; pusat biaya tujuan bawaan = pusat biaya aktif unit tujuan (tetap bila unit sama). Draf boleh dihapus. Saat ditetapkan, penugasan **di unit asal** pada tanggal ≥ maks(tanggal efektif, hari ini) yang masih bertugas menjadi perlu pengganti; mutasi tanpa pindah unit tidak melepas shift. **Kasus Nita (PGW-019)** rotasi ke Poli Anak mulai hari ke-10: **4 shift IGD** dilepas (hari ke-10 S, 11 S, 12 M, 13 M).
- **Akhir masa kerja**: hari kerja terakhir hari ini sampai +365 hari; alasan wajib; pemberitahuan pengunduran diri < 30 hari dicatat sebagai peringatan (`short_notice` di jejak aktivitas, ditampilkan di 23-5). Saat ditetapkan: penugasan sesudah hari kerja terakhir dilepas, cuti diajukan/disetujui yang dimulai sesudah hari itu **dibatalkan** dengan catatan (penugasan yang tadinya dikosongkan cuti itu kini bertanda akhir masa kerja). Daftar periksa: serah terima (Kepala Unit, penerima pegawai aktif lain di unit yang sama), pengembalian barang, wawancara keluar, penyelesaian hak (sisa cuti tahunan tahun hari kerja terakhir dibekukan; ditolak selama ada lembur disetujui yang belum direkap, pesan menyebut nomornya). `SKK-` terbit setelah semua butir selesai (boleh sebelum hari kerja terakhir). **Kasus Eko (PGW-020)** hari kerja terakhir hari ke-9: **4 shift RM** dilepas (hari ke-10 S, 11 P, 12 S, 13 P), penyelesaian hak tertahan sampai rekap lembur bulan berjalan diteruskan, sisa cuti 12 hari.
- **Perubahan jatuh tempo** (`EmploymentChanges::applyDue()`): mutasi ditetapkan yang tanggal efektifnya sudah tiba → unit, jabatan, pusat biaya pegawai berubah (status *berlaku*); akhir masa kerja yang hari kerja terakhirnya sudah lewat → pegawai nonaktif + tanggal & alasan keluar. Dipanggil langsung saat penetapan bila tanggalnya sudah tiba, dan oleh halaman SDM/jadwal di 23-5. Formulir ubah pegawai menolak perubahan status aktif bila ada akhir masa kerja ditetapkan (tafsiran 6).
- **Halaman lama yang ikut berubah kecil**: penjelasan kode benturan dan teks Jadwal & Shift kini menyebut B-5.

## Catatan pembangunan 23-5 (tampilan kredensial, kinerja, mutasi, akhir masa kerja, dasbor, kunci jawaban)

Yang dibangun mengikuti tabel *Halaman* di atas untuk tiga menu terakhir, ditambah detail pegawai, dasbor, kunci jawaban, dan hasil kerja. Tafsiran yang perlu diketahui dosen:

- **Menu & akses.** Kredensial, Penilaian Kinerja, Mutasi & Akhir Masa Kerja muncul sesudah Pelatihan (hanya ruang rumah sakit) untuk peran yang punya `view_hr_planning` atau `view_schedule` (Bagian SDM, Kepala Unit, Pimpinan, Pegawai). Pegawai membaca dan hanya bisa menanggapi penilaian serta mengajukan pengunduran diri; tombol lain disembunyikan, dan jendela isian hanya dirender untuk peran yang berhak. Peran lain (mis. Bagian Keuangan) ditolak 403.
- **Kredensial** (`sdm/kredensial`): kartu angka (SPK berlaku, segera berakhir ≤ 90 hari, belum dikredensial/berakhir = tidak sah dijadwalkan B-5, berkas menunggu keputusan), tab *SPK tenaga kesehatan* (satu baris per tenaga kesehatan aktif yang sudah mulai kerja, saringan unit, keadaan SPK, dan pencarian `?cari=`; tombol *Siapkan kredensial/rekredensial* hanya bila boleh) dan tab *Berkas kredensial*. Detail berkas: KR-1/KR-2 dihitung langsung selama draf/dikembalikan dan **dibekukan** setelah diajukan; Kepala Unit memilih rekomendasi per butir kewenangan; Pimpinan menetapkan/menolak beralasan. Cetak **SPK** (rincian kewenangan + tanda tangan) hanya setelah SPK ada.
- **Penilaian Kinerja** (`sdm/kinerja`): tab *Penilaian* dan tab *Per pegawai* (penilaian ditetapkan terakhir + yang berjalan, tautan *Susun penilaian*). Formulir `sdm/kinerja/baru?pegawai=` (Kepala Unit) mengisi periode bawaan dan sasaran dari uraian jabatan berlaku; **pratinjau nilai** S/H/L/D dihitung langsung dengan rumus yang sama dan dibekukan saat diajukan ke pegawai. Tanggapan pegawai (setuju/keberatan beralasan), penetapan Bagian SDM (catatan wajib bila keberatan), pengembalian ke Kepala Unit beralasan. Cetak lembar penilaian.
- **Mutasi & Akhir Masa Kerja** (`sdm/mutasi`): tab *Mutasi* (Bagian SDM menyusun: pegawai, jenis, unit, jabatan, pusat biaya bawaan unit tujuan, tanggal efektif bawaan +7 hari, alasan) dan tab *Akhir masa kerja* (Pegawai hanya bisa memilih pengunduran diri; Bagian SDM jenis lain; hari kerja terakhir bawaan +30 hari; peringatan langsung bila pemberitahuan < 30 hari). Pilihan pegawai tidak memuat pegawai yang masih punya perubahan belum berlaku. Detail mutasi `sdm/mutasi/{id}` (nama komponen `EmployeeTransferShow` karena `TransferShow` sudah dipakai menu logistik): asal (dibekukan) → tujuan, draf bisa diubah/dihapus, daftar **penugasan yang perlu pengganti** dengan tautan ke daftar kekosongan, cetak SK mutasi. Detail akhir masa kerja `sdm/akhir-kerja/{id}`: daftar periksa keluar (serah terima oleh Kepala Unit dengan pilihan penerima di unit yang sama, butir lain oleh Bagian SDM), panel penyelesaian hak (sisa cuti langsung atau beku, lembur disetujui yang belum direkap dengan tautan ke tab rekap), penugasan yang dilepas, cetak SK akhir masa kerja dan **surat keterangan kerja `SKK-`** (bertanda air SIMULASI).
- **Perubahan jatuh tempo diterapkan saat halaman dibuka.** Halaman Data Pegawai, detail pegawai, Jadwal & Shift, Kehadiran, Dasbor, Penilaian Kinerja, dan Mutasi & Akhir Masa Kerja memanggil `applyDue()` lebih dulu. **Tafsiran:** dilewati untuk dosen (pengawas) dan ruang yang hanya-baca, supaya membuka halaman tidak mengubah data kelompok; perubahan diterapkan saat anggota kelompok membuka halaman.
- **Detail pegawai**: bagian **Siklus pegawai** dengan tab *Riwayat jabatan* (penempatan awal + mutasi ditetapkan/berlaku + akhir masa kerja, yang belum berlaku bertanda), *Orientasi*, *Pelatihan* (jam 12 bulan vs target), *SPK* (keadaan + daftar SPK), *Kinerja*, *Mutasi & akhir masa kerja*. Status pegawai menunjukkan hari kerja terakhir & alasan keluar, atau "terkunci" bila ada akhir masa kerja yang ditetapkan.
- **Dasbor Ketenagaan**: kartu **Siklus pegawai**. Definisi (tafsiran): lowongan terbuka = permintaan berstatus dibuka/hasil diajukan (+ jumlah pelamarnya); pegawai baru = mulai kerja dalam bulan terpilih (+ orientasi berjalan); SPK = keadaan hari ini untuk tenaga kesehatan aktif; rata-rata jam pelatihan = 12 bulan terakhir per pegawai aktif yang sudah mulai kerja; predikat = penilaian ditetapkan terakhir per pegawai; mutasi = ditetapkan/berlaku dengan tanggal efektif dalam bulan itu; pegawai keluar = akhir masa kerja ditetapkan/selesai dengan hari kerja terakhir dalam bulan itu. **Angka pergantian pegawai** = keluar ÷ rata-rata pegawai aktif awal dan akhir bulan × 100; pegawai dihitung aktif pada suatu tanggal bila sudah mulai kerja dan (bila ada akhir masa kerja ditetapkan) hari kerja terakhirnya belum lewat. Bagian yang sama masuk **laporan SDM** cetak dan ekspor (angka layar = cetak = ekspor).
- **Halaman lama yang berubah kecil**: Orientasi selesai untuk tenaga kesehatan berizin menautkan ke Kredensial (KR-2 kini terpenuhi); keterangan P-2 di Pelatihan menyebut menu Penilaian Kinerja.
- **Kunci jawaban** (9 baris baru di `HrLifecycleAnswerChecks`, dipanggil dari `HrAnswerChecks`, kode didaftarkan di `AnswerKeyCatalog` sehingga ikut saringan unit + peran skenario): `u05a.recruitment` (permintaan selesai, diterima PLM-0001 & PLM-0004), jebakan **`trap.ineligible_applicant`** (baru di paket: PLM-0003 tanpa STR, PLM-0005 berijazah keperawatan; *sesuai* bila keduanya sudah diperiksa dan tidak lolos, *tidak sesuai* bila salah satu lolos/diterima), `u05a.orientation` (ORT-0001 selesai), `u05a.training` (pelatihan BTCLS selesai, PGW-016 & PGW-029 lulus bersertifikat), `u05a.credential` (SPK Laras), `u05a.recredential` (SPK baru dr. Fajar + SPK lama digantikan), `u05a.performance` (*sesuai* bila nilai = Σ skor × bobot efektif dari angka beku dan S = 95; *periksa manual* bila rumus cocok tetapi S berbeda), `u05a.transfer` (unit, tanggal efektif hari ke-10, 4 shift), `u05a.ending` (SKK terbit, hari ke-9, 4 shift). `expected_results['U-05A']` di paket diperluas dengan angka kasus ini.
- **Hasil kerja** (7 kartu U-05A): pegawai baru diterima, orientasi selesai, peserta pelatihan lulus, SPK ditetapkan, penilaian kinerja ditetapkan, mutasi ditetapkan, akhir masa kerja ditetapkan. Supaya bisa dihitung per orang, jejak aktivitas kini juga mencatat `new_hire_registered` (per pegawai baru saat hasil seleksi disetujui) dan `training_participant_passed` (per peserta lulus).
- **Uji**: `tests/Feature/Ui/HrLifecyclePagesTest.php` (akses per peran, alur kredensial Laras, penilaian Teguh 93,33, mutasi Nita + pengunduran diri Eko sampai SKK, kunci jawaban & hasil kerja) + kunci jawaban rekrutmen/orientasi/pelatihan di `HrDevelopmentPagesTest` dan rekredensial di `HrLifecycleTest`. Dicek di browser (data salinan, 1366 px).
