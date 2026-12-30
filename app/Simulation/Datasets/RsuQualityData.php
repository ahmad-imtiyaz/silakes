<?php

namespace App\Simulation\Datasets;

/**
 * Data U-04 Mutu & Keselamatan Pasien untuk paket RSU Sehat Bersama (dasar dan Data Sebulan).
 *
 * - Master Indikator Mutu RS per Unit dari Bu Arum (30 Des 2026): 75 indikator, 41 unit pengelola, teks
 *   disalin apa adanya (kategori INM mengacu Permenkes 30/2022). Hanya indikator yang unitnya ada di
 *   RSU Sehat Bersama yang AKTIF (keputusan user 30 Des 2026); unit Kamar Operasi ditambahkan sebagai
 *   data induk agar INM-06 (target ≤ 5%) bisa dilatihkan.
 * - Riwayat pengukuran 5 periode (tervalidasi) + draf bulan lalu untuk latihan validasi. SEMUA ANGKA FIKTIF
 *   buatan sendiri. Periode ditulis relatif terhadap saat data dimuat (periods_ago: 1 = bulan/semester lalu).
 *
 * Rancangan: docs/erd/21-u04-mutu.md.
 */
final class RsuQualityData
{
    /**
     * Unit pengelola yang ada di RSU Sehat Bersama: [kode unit layanan, nomor pegawai penanggung jawab].
     */
    private const UNIT_LINKS = [
        'Pendaftaran dan Admisi' => ['ADM', 'PGW-007'],
        'Rawat Jalan' => ['POLI-UMUM', 'PGW-006'],
        'Rawat Inap' => [null, 'PGW-007'],
        'Instalasi Gawat Darurat (IGD)' => ['IGD', 'PGW-013'],
        'Laboratorium' => ['LAB', 'PGW-010'],
        'Radiologi' => ['RAD', 'PGW-024'],
        'Farmasi' => ['FARM', 'PGW-025'],
        'Rekam Medis dan Informasi Kesehatan' => ['RM', 'PGW-008'],
        'Gudang dan Logistik' => [null, 'PGW-026'],
        'Keuangan dan Kasir' => ['KASIR', 'PGW-009'],
        'Penjaminan dan Klaim' => ['KASIR', 'PGW-027'],
        'Komite Mutu dan Keselamatan Pasien' => [null, 'PGW-002'],
        'Pencegahan dan Pengendalian Infeksi (PPI)' => [null, 'PGW-017'],
        'Kamar Operasi' => ['OK', 'PGW-001'],
        'Komite Medik' => [null, 'PGW-001'],
        'Rujukan dan Manajemen Pelayanan Pasien' => [null, 'PGW-006'],
    ];

    /** Indikator aktif di RSU Sehat Bersama (unitnya ada). */
    public const ACTIVE = [
        'REG-01', 'REG-02', 'INM-05', 'INM-07', 'INM-11', 'RIN-01', 'IGD-01', 'IGD-02', 'INM-08', 'LAB-01', 'RAD-01', 'RAD-02',
        'FRM-01', 'FRM-02', 'INM-09', 'RM-01', 'RM-02', 'LOG-01', 'LOG-02', 'PBJ-01', 'KNG-01', 'CLM-01', 'SDM-01', 'SDM-02',
        'INM-03', 'MUT-01', 'MUT-02', 'INM-01', 'INM-02', 'INM-12', 'INM-13', 'INM-06', 'REF-01', 'INM-10',
    ];

    /** Indikator yang pembilang & penyebutnya diambil dari data aplikasi (App\Simulation\Quality\AutoIndicatorSources). */
    public const AUTO_SOURCES = [
        'REG-01' => 'registration_complete',
        'REG-02' => 'registration_unique',
        'INM-05' => 'outpatient_wait',
        'RM-01' => 'discharge_summary',
        'RM-02' => 'primary_code',
        'LOG-01' => 'request_fulfilled',
        'LOG-02' => 'opname_match',
        'PBJ-01' => 'receipt_match',
        'SDM-01' => 'orientation_on_time',
        'SDM-02' => 'credential_complete',
        'CLM-01' => 'claim_first_pass',
        'MUT-01' => 'incident_review_on_time',
        'MUT-02' => 'audit_action_on_time',
    ];

    private const IGD = 'Instalasi Gawat Darurat (IGD)';

    private const INPATIENT = 'Rawat Inap';

    private const OUTPATIENT = 'Rawat Jalan';

    /**
     * Riwayat tervalidasi: kode => [unit sumber (null = unit pengelola) => [[A, B] periode ke-6 … ke-2 yang lalu]].
     * INM-01: IGD sengaja turun terus, sehingga rekap RS turun setiap bulan (89,86% → 86,23%); bila draf bulan
     * lalu divalidasi + IGD diisi 31/38 dari lembar pengumpulan data, rekap bulan lalu 106/126 = 84,13% (tidak tercapai).
     */
    private const HISTORY = [
        'REG-01' => [null => [[118, 120], [125, 125], [110, 112], [130, 130], [121, 122]]],
        'REG-02' => [null => [[60, 60], [58, 59], [64, 64], [55, 55], [61, 61]]],
        'INM-05' => [null => [[70, 85], [72, 84], [75, 88], [80, 90], [78, 92]]],
        'INM-07' => [null => [[51, 60], [50, 60], [49, 60], [52, 60], [50, 60]]],
        'INM-11' => [null => [[30, 30], [28, 28], [29, 30], [31, 31], [30, 30]]],
        'RIN-01' => [null => [[58, 60], [57, 60], [56, 60], [58, 60], [59, 60]]],
        'IGD-01' => [null => [[77, 80], [78, 80], [76, 80], [75, 80], [77, 80]]],
        'IGD-02' => [null => [[76, 80], [77, 80], [78, 80], [76, 80], [77, 80]]],
        'INM-08' => [null => [[3, 3], [2, 2], [4, 4], [1, 1], [2, 2]]],
        'LAB-01' => [null => [[245, 250], [240, 246], [238, 244], [250, 255], [247, 251]]],
        'RAD-01' => [null => [[54, 60], [55, 60], [52, 60], [56, 60], [57, 60]]],
        'RAD-02' => [null => [[58, 60], [59, 60], [58, 60], [60, 60], [59, 60]]],
        'FRM-01' => [null => [[190, 200], [192, 200], [188, 200], [195, 200], [194, 200]]],
        'FRM-02' => [null => [[19, 20], [20, 20], [18, 20], [19, 20], [20, 20]]],
        'INM-09' => [null => [[410, 500], [420, 500], [405, 500], [430, 500], [425, 500]]],
        'RM-01' => [null => [[18, 18], [17, 18], [20, 20], [19, 19], [18, 19]]],
        'RM-02' => [null => [[95, 100], [97, 100], [94, 100], [96, 100], [98, 100]]],
        'LOG-01' => [null => [[38, 40], [39, 40], [40, 40], [37, 40], [39, 40]]],
        'LOG-02' => [null => [[49, 50], [50, 50], [48, 50], [50, 50], [49, 50]]],
        'PBJ-01' => [null => [[28, 30], [29, 30], [30, 30], [29, 30], [28, 29]]],
        'KNG-01' => [null => [[30, 30], [31, 31], [29, 30], [30, 30], [31, 31]]],
        'CLM-01' => [null => [[38, 40], [39, 40], [37, 40], [40, 40], [39, 40]]],
        'SDM-01' => [null => [[1, 1], [0, 0], [2, 2], [1, 1], [1, 1]]],
        'SDM-02' => [null => [[20, 21], [21, 21], [21, 21], [20, 21], [21, 21]]],
        'INM-03' => [
            self::IGD => [[40, 40], [39, 40], [40, 40], [40, 40], [38, 40]],
            self::INPATIENT => [[30, 30], [30, 30], [29, 30], [30, 30], [30, 30]],
            self::OUTPATIENT => [[50, 50], [49, 50], [50, 50], [50, 50], [50, 50]],
        ],
        'MUT-01' => [null => [[4, 4], [3, 3], [2, 3], [5, 5], [3, 4]]],
        'MUT-02' => [null => [[3, 3], [2, 3], [4, 4], [3, 3], [1, 2]]],
        'INM-01' => [
            self::IGD => [[45, 50], [44, 50], [43, 50], [41, 50], [40, 50]],
            self::INPATIENT => [[43, 48], [43, 48], [43, 48], [43, 48], [43, 48]],
            self::OUTPATIENT => [[36, 40], [36, 40], [36, 40], [36, 40], [36, 40]],
        ],
        'INM-02' => [
            self::IGD => [[20, 20], [20, 20], [19, 20], [20, 20], [20, 20]],
            self::INPATIENT => [[25, 25], [24, 25], [25, 25], [25, 25], [25, 25]],
        ],
        'INM-12' => [null => [[9, 10], [8, 10], [7, 10], [9, 11], [8, 10]]],
        'INM-06' => [null => [[2, 48], [1, 45], [2, 50], [2, 47], [2, 48]]],
        'REF-01' => [null => [[9, 10], [10, 10], [12, 12], [11, 12], [10, 10]]],
        'INM-10' => [null => [[16, 20], [17, 20], [15, 20], [18, 20], [17, 20]]],
    ];

    /**
     * Draf bulan lalu dari Kepala Unit, menunggu validasi Tim Mutu: kode => [unit sumber => [A, B, data lengkap]].
     * Indikator otomatis tidak punya draf (diambil dari data aplikasi); INM-01 IGD dikosongkan (diisi
     * mahasiswa dari lembar pengumpulan data); MUT-01/MUT-02 otomatis dari menu Insiden & Audit (riwayat di bawah).
     * JEBAKAN: INM-08 penyebut 0 tetapi belum ditandai lengkap (seharusnya Tidak Berlaku), INM-06 6% (≤ 5%: tidak tercapai).
     */
    private const DRAFTS = [
        'INM-07' => [null => [49, 60, true]],
        'INM-11' => [null => [29, 29, true]],
        'RIN-01' => [null => [57, 60, true]],
        'IGD-01' => [null => [78, 80, true]],
        'IGD-02' => [null => [77, 80, true]],
        'INM-08' => [null => [0, 0, false]],
        'LAB-01' => [null => [249, 253, true]],
        'RAD-01' => [null => [55, 60, true]],
        'RAD-02' => [null => [58, 60, true]],
        'FRM-01' => [null => [196, 200, true]],
        'FRM-02' => [null => [19, 20, true]],
        'INM-09' => [null => [415, 500, true]],
        'KNG-01' => [null => [31, 31, true]],
        'INM-03' => [self::IGD => [40, 40, true], self::INPATIENT => [29, 30, true], self::OUTPATIENT => [50, 50, true]],
        'INM-01' => [self::INPATIENT => [41, 48, true], self::OUTPATIENT => [34, 40, true]],
        'INM-02' => [self::IGD => [20, 20, true], self::INPATIENT => [25, 25, true]],
        'INM-12' => [null => [7, 9, true]],
        'INM-06' => [null => [3, 50, true]],
        'REF-01' => [null => [11, 11, true]],
        'INM-10' => [null => [17, 20, true]],
    ];

    /**
     * @return array<string, mixed>
     */
    public static function payload(): array
    {
        return [
            'quality' => [
                'units' => self::units(),
                'indicators' => array_map(fn (array $row) => array_combine(self::COLUMNS, $row), self::MASTER),
                'active' => self::ACTIVE,
                'auto_sources' => self::AUTO_SOURCES,
                'history' => self::history(),
                'drafts' => self::drafts(),
                // Lembar pengumpulan data bulan lalu (ditampilkan di menu Indikator Mutu, tanpa jawaban).
                'collection_sheet' => [
                    ['code' => 'INM-01', 'unit' => self::IGD, 'text' => 'Observasi kebersihan tangan di IGD bulan lalu (petugas PPI): 38 peluang (moment) diamati, 31 dilakukan dengan benar.'],
                    ['code' => 'INM-08', 'unit' => 'Laboratorium', 'text' => 'Register pelaporan hasil kritis laboratorium bulan lalu sudah ditutup dan diperiksa lengkap: tidak ada hasil kritis pada bulan itu.'],
                ],
                // Insiden, audit, risiko, tindak lanjut riwayat + kasus latihan (langkah 27-4).
                'safety' => RsuQualitySafetyData::payload(),
            ],
        ];
    }

    /**
     * Unit pengelola sesuai urutan kemunculan di master (+ tautan unit layanan & penanggung jawab).
     *
     * @return list<array{name: string, service_unit: ?string, pic: ?string}>
     */
    private static function units(): array
    {
        $names = array_values(array_unique(array_column(self::MASTER, 1)));

        return array_map(fn (string $name) => [
            'name' => $name,
            'service_unit' => self::UNIT_LINKS[$name][0] ?? null,
            'pic' => self::UNIT_LINKS[$name][1] ?? null,
        ], $names);
    }

    /**
     * @return list<array{code: string, unit: ?string, periods_ago: int, numerator: int|float, denominator: int|float}>
     */
    private static function history(): array
    {
        $rows = [];
        foreach (self::HISTORY as $code => $units) {
            foreach ($units as $unit => $pairs) {
                foreach ($pairs as $index => [$numerator, $denominator]) {
                    $rows[] = ['code' => $code, 'unit' => $unit === '' ? null : $unit, 'periods_ago' => 6 - $index, 'numerator' => $numerator, 'denominator' => $denominator];
                }
            }
        }

        // INM-13 kepuasan pasien (semesteran, indeks × 25): A = total nilai persepsi, B = responden × unsur.
        $rows[] = ['code' => 'INM-13', 'unit' => null, 'periods_ago' => 2, 'numerator' => 3050, 'denominator' => 1000];
        $rows[] = ['code' => 'INM-13', 'unit' => null, 'periods_ago' => 1, 'numerator' => 3128, 'denominator' => 1000];

        return $rows;
    }

    /**
     * @return list<array{code: string, unit: ?string, numerator: int|float, denominator: int|float, data_complete: bool}>
     */
    private static function drafts(): array
    {
        $rows = [];
        foreach (self::DRAFTS as $code => $units) {
            foreach ($units as $unit => [$numerator, $denominator, $complete]) {
                $rows[] = ['code' => $code, 'unit' => $unit === '' ? null : $unit, 'numerator' => $numerator, 'denominator' => $denominator, 'data_complete' => $complete];
            }
        }

        return $rows;
    }

    /** Kunci kolom master (urutan kolom berkas Bu Arum). */
    private const COLUMNS = ['code', 'unit', 'name', 'category', 'target_operator', 'target_value', 'unit_label', 'period_type', 'numerator_definition', 'denominator_definition', 'formula_text', 'data_source', 'definition', 'target_reference'];

    /**
     * Master Indikator Mutu RS per Unit (Bu Arum, 30 Des 2026), disalin apa adanya.
     * [kode, unit pengelola, nama, kategori, operator, nilai target, satuan, periode, pembilang, penyebut, rumus, sumber data, definisi, acuan target]
     */
    private const MASTER = [
        ['AMB-01', 'Ambulans dan Transportasi Pasien', 'Kelengkapan pemeriksaan kesiapan ambulans', 'internal', 'gte', 100, '%', 'monthly', 'Jadwal pemeriksaan yang selesai dengan seluruh butir wajib tercatat', 'Seluruh jadwal pemeriksaan kesiapan ambulans', '(A ÷ B) × 100', 'Daftar tilik kesiapan ambulans', 'Hitung per kendaraan dan jadwal pemeriksaan.', 'Usulan target praktikum'],
        ['AMB-02', 'Ambulans dan Transportasi Pasien', 'Kelengkapan dokumentasi transfer pasien', 'internal', 'gte', 95, '%', 'monthly', 'Transfer dengan waktu, tujuan, dan petugas penyerah atau penerima tercatat sesuai prosedur', 'Transfer pasien yang diaudit', '(A ÷ B) × 100', 'Register ambulans dan dokumen transfer', 'Gunakan daftar tilik yang sesuai dengan jenis transfer.', 'Usulan target praktikum'],
        ['ANS-01', 'Anestesi dan Ruang Pulih', 'Kelengkapan dokumentasi asesmen pra-anestesi', 'internal', 'gte', 100, '%', 'monthly', 'Tindakan anestesi dengan asesmen pra-anestesi lengkap sebelum tindakan', 'Tindakan anestesi yang wajib menjalani asesmen dan diaudit', '(A ÷ B) × 100', 'Formulir pra-anestesi dan log tindakan', 'Gunakan daftar isian wajib yang ditetapkan layanan anestesi.', 'Usulan target praktikum'],
        ['ANS-02', 'Anestesi dan Ruang Pulih', 'Kelengkapan catatan pemindahan dari ruang pulih', 'internal', 'gte', 95, '%', 'monthly', 'Pemindahan dengan penilaian dan persetujuan pemindahan terdokumentasi', 'Pemindahan dari ruang pulih yang diaudit', '(A ÷ B) × 100', 'Lembar pemantauan dan transfer ruang pulih', 'Gunakan kriteria dokumentasi sesuai prosedur rumah sakit.', 'Usulan target praktikum'],
        ['BDR-01', 'Bank Darah Rumah Sakit (BDRS)', 'Kelengkapan ketertelusuran distribusi komponen darah', 'internal', 'gte', 100, '%', 'monthly', 'Unit komponen darah dengan identitas komponen, waktu keluar, dan penerima terdokumentasi lengkap', 'Unit komponen darah yang diserahkan dan diaudit', '(A ÷ B) × 100', 'Register pengeluaran komponen darah', 'Gunakan nomor identifikasi komponen sebagai pengenal unik.', 'Usulan target praktikum'],
        ['BDR-02', 'Bank Darah Rumah Sakit (BDRS)', 'Kelengkapan dokumentasi pengembalian komponen darah', 'internal', 'gte', 95, '%', 'monthly', 'Unit komponen yang dikembalikan dengan alasan, waktu, dan keputusan penerimaan tercatat', 'Unit komponen yang dikembalikan pada periode pengukuran', '(A ÷ B) × 100', 'Register pengembalian komponen darah', 'Aktifkan jika layanan memiliki alur pengembalian komponen darah.', 'Usulan target praktikum'],
        ['END-01', 'Endoskopi', 'Kelengkapan dokumentasi pemeriksaan endoskopi', 'internal', 'gte', 95, '%', 'monthly', 'Pemeriksaan dengan daftar tilik persiapan dan laporan tindakan lengkap', 'Pemeriksaan endoskopi selesai yang diaudit', '(A ÷ B) × 100', 'Daftar tilik dan laporan tindakan endoskopi', 'Aktifkan bila RS memiliki layanan endoskopi.', 'Usulan target praktikum'],
        ['FRM-01', 'Farmasi', 'Pemeriksaan ulang sebelum penyerahan obat', 'internal', 'gte', 95, '%', 'monthly', 'Resep yang pemeriksaan ulangnya dicatat sebelum penyerahan', 'Resep yang wajib diperiksa ulang dan diaudit', '(A ÷ B) × 100', 'Log telaah, pemeriksaan ulang, dan penyerahan obat', 'Tentukan jenis resep yang wajib diperiksa ulang pada skenario simulasi.', 'Usulan target praktikum'],
        ['FRM-02', 'Farmasi', 'Ketersediaan obat pelacak', 'internal', 'gte', 95, '%', 'monthly', 'Item obat pelacak dengan saldo stok siap pakai lebih dari nol', 'Item obat pelacak dalam daftar pemantauan', '(A ÷ B) × 100', 'Kartu stok dan daftar obat pelacak', 'Gunakan posisi stok pada tanggal tutup periode.', 'Usulan target praktikum'],
        ['INM-09', 'Farmasi', 'Kepatuhan penggunaan Formularium Nasional', 'inm', 'gte', 80, '%', 'monthly', 'Item resep (R/) yang sesuai Formularium Nasional', 'Item resep (R/) yang diobservasi dan memenuhi kriteria', '(A ÷ B) × 100', 'Resep elektronik dan daftar Formularium Nasional', 'Gunakan item resep sebagai satuan hitung. Terapkan pengecualian pada profil nasional.', 'https://jdih.kemkes.go.id/documents/peraturan-menteri-kesehatan-nomor-30-tahun-2022'],
        ['GZ-01', 'Gizi', 'Ketepatan distribusi makanan sesuai pesanan diet', 'internal', 'gte', 100, '%', 'monthly', 'Porsi yang sesuai identitas pasien dan pesanan diet aktif saat distribusi', 'Porsi yang diperiksa saat distribusi', '(A ÷ B) × 100', 'Daftar diet aktif dan daftar tilik distribusi', 'Catat observasi per porsi. Gunakan pesanan diet yang aktif saat distribusi.', 'Usulan target praktikum'],
        ['GZ-02', 'Gizi', 'Ketepatan waktu distribusi makanan pasien', 'internal', 'gte', 95, '%', 'monthly', 'Distribusi makanan yang tiba dalam jendela jadwal', 'Distribusi makanan pasien yang dipantau', '(A ÷ B) × 100', 'Jadwal makan dan log distribusi', 'Tetapkan jendela jadwal untuk setiap waktu makan.', 'Usulan target praktikum'],
        ['LOG-01', 'Gudang dan Logistik', 'Ketepatan pemenuhan permintaan barang', 'internal', 'gte', 95, '%', 'monthly', 'Permintaan yang dipenuhi sesuai jumlah dan tenggat', 'Permintaan barang yang jatuh tempo', '(A ÷ B) × 100', 'Formulir permintaan dan bukti pengeluaran barang', 'Tetapkan satu permintaan sebagai satu observasi.', 'Usulan target praktikum'],
        ['LOG-02', 'Gudang dan Logistik', 'Kesesuaian stok fisik dengan catatan', 'internal', 'gte', 98, '%', 'monthly', 'Item yang jumlah fisiknya sesuai dengan saldo sistem saat penghitungan', 'Item yang diperiksa saat stok opname', '(A ÷ B) × 100', 'Daftar stok opname dan saldo persediaan', 'Bandingkan pada waktu penghitungan yang sama dan dalam satuan yang sama.', 'Usulan target praktikum'],
        ['HD-01', 'Hemodialisis', 'Kelengkapan dokumentasi sesi hemodialisis', 'internal', 'gte', 95, '%', 'monthly', 'Sesi dengan catatan sebelum, selama, dan setelah tindakan lengkap', 'Sesi hemodialisis selesai yang diaudit', '(A ÷ B) × 100', 'Lembar pemantauan hemodialisis', 'Gunakan elemen dokumentasi pada prosedur unit.', 'Usulan target praktikum'],
        ['HD-02', 'Hemodialisis', 'Ketepatan waktu mulai sesi hemodialisis', 'internal', 'gte', 90, '%', 'monthly', 'Sesi yang dimulai dalam batas toleransi jadwal unit', 'Sesi terjadwal dengan pasien hadir sesuai ketentuan', '(A ÷ B) × 100', 'Jadwal unit dan log mulai tindakan', 'Tentukan batas toleransi operasional unit sebelum pengukuran.', 'Usulan target praktikum'],
        ['IGD-01', 'Instalasi Gawat Darurat (IGD)', 'Kelengkapan dokumentasi triase', 'internal', 'gte', 95, '%', 'monthly', 'Kunjungan dengan waktu, kategori, dan identitas petugas triase terisi', 'Kunjungan IGD yang wajib ditriase dan diaudit', '(A ÷ B) × 100', 'Formulir triase elektronik', 'Terapkan data wajib sesuai formulir triase yang digunakan.', 'Usulan target praktikum'],
        ['IGD-02', 'Instalasi Gawat Darurat (IGD)', 'Kelengkapan dokumentasi disposisi pasien IGD', 'internal', 'gte', 95, '%', 'monthly', 'Kunjungan selesai dengan tujuan akhir, waktu keputusan, dan petugas tercatat', 'Kunjungan IGD selesai yang diaudit', '(A ÷ B) × 100', 'Register IGD dan catatan disposisi', 'Tujuan akhir dapat berupa pulang, rawat inap, rujuk, atau disposisi lain yang tercatat.', 'Usulan target praktikum'],
        ['INM-04', 'Kamar Operasi', 'Waktu tanggap operasi seksio sesarea emergensi', 'inm', 'gte', 80, '%', 'monthly', 'Pasien seksio sesarea emergensi kategori I dengan waktu keputusan hingga insisi ≤30 menit', 'Seluruh pasien yang diputuskan menjalani seksio sesarea emergensi kategori I sesuai kriteria', '(A ÷ B) × 100', 'Log keputusan operasi dan waktu insisi', 'Aktifkan apabila RS memberikan layanan terkait. Ukur dari keputusan operasi hingga awal insisi.', 'https://jdih.kemkes.go.id/documents/peraturan-menteri-kesehatan-nomor-30-tahun-2022'],
        ['INM-06', 'Kamar Operasi', 'Penundaan operasi elektif', 'inm', 'lte', 5, '%', 'monthly', 'Pasien operasi elektif yang operasinya tertunda lebih dari 1 jam dari jadwal', 'Pasien operasi elektif sesuai kriteria', '(A ÷ B) × 100', 'Jadwal dan log waktu operasi', 'Gunakan jadwal operasi yang ditetapkan dan kriteria eksklusi dalam profil nasional.', 'https://jdih.kemkes.go.id/documents/peraturan-menteri-kesehatan-nomor-30-tahun-2022'],
        ['OK-01', 'Kamar Operasi', 'Kelengkapan daftar tilik keselamatan operasi', 'internal', 'gte', 100, '%', 'monthly', 'Operasi dengan tahap sebelum anestesi, sebelum insisi, dan sebelum keluar ruang operasi terdokumentasi lengkap', 'Operasi yang memerlukan daftar tilik dan diaudit', '(A ÷ B) × 100', 'Daftar tilik keselamatan operasi', 'Hitung satu tindakan operasi sebagai satu observasi.', 'Usulan target praktikum'],
        ['SEC-01', 'Keamanan', 'Kelengkapan dokumentasi respons kejadian keamanan', 'internal', 'gte', 95, '%', 'monthly', 'Kejadian dengan waktu, tindakan, dan petugas respons tercatat lengkap', 'Kejadian keamanan yang dilaporkan', '(A ÷ B) × 100', 'Log kejadian keamanan', 'Simpan hanya data yang relevan bagi penanganan kejadian.', 'Usulan target praktikum'],
        ['HK-01', 'Kebersihan dan Housekeeping', 'Ketepatan penyelesaian pembersihan terjadwal', 'internal', 'gte', 95, '%', 'monthly', 'Pekerjaan pembersihan yang selesai dan tercatat sesuai jadwal', 'Pekerjaan pembersihan yang jatuh tempo', '(A ÷ B) × 100', 'Jadwal kebersihan dan log pekerjaan', 'Gunakan jadwal per area yang ditetapkan unit.', 'Usulan target praktikum'],
        ['MAT-01', 'Kebidanan dan Ruang Bersalin', 'Kelengkapan dokumentasi pemantauan persalinan', 'internal', 'gte', 95, '%', 'monthly', 'Kasus dengan catatan pemantauan persalinan lengkap sesuai fase dan jenis kasus', 'Kasus persalinan yang wajib dipantau dan diaudit', '(A ÷ B) × 100', 'Partograf atau formulir pemantauan persalinan yang digunakan RS', 'Gunakan instrumen yang sesuai dengan kasus dan protokol fasilitas.', 'Usulan target praktikum'],
        ['MAT-02', 'Kebidanan dan Ruang Bersalin', 'Kelengkapan serah terima pasien pascapersalinan', 'internal', 'gte', 95, '%', 'monthly', 'Transfer pascapersalinan dengan formulir serah terima lengkap', 'Transfer pascapersalinan ke unit lain yang diaudit', '(A ÷ B) × 100', 'Formulir transfer dan rekam medis', 'Periksa seluruh elemen wajib pada formulir transfer.', 'Usulan target praktikum'],
        ['SNL-01', 'Kesehatan Lingkungan dan Sanitasi', 'Kepatuhan pemilahan limbah di titik sumber', 'internal', 'gte', 95, '%', 'monthly', 'Titik yang memilah limbah sesuai jenis wadah dan label', 'Titik pemilahan yang diaudit', '(A ÷ B) × 100', 'Daftar tilik sanitasi dan limbah', 'Gunakan jadwal audit dan lokasi sumber limbah yang didefinisikan rumah sakit.', 'Usulan target praktikum'],
        ['SNL-02', 'Kesehatan Lingkungan dan Sanitasi', 'Kelengkapan ketertelusuran serah terima limbah medis', 'internal', 'gte', 100, '%', 'monthly', 'Serah terima dengan dokumen pengangkutan dan tujuan tercatat lengkap', 'Serah terima limbah medis yang diaudit', '(A ÷ B) × 100', 'Register limbah dan dokumen serah terima', 'Hitung setiap serah terima sebagai satu observasi.', 'Usulan target praktikum'],
        ['K3-01', 'Keselamatan dan Kesehatan Kerja RS (K3RS)', 'Ketepatan penyelesaian temuan inspeksi K3', 'internal', 'gte', 90, '%', 'monthly', 'Temuan yang ditindaklanjuti dan diverifikasi sebelum atau pada tenggat', 'Temuan inspeksi K3 yang jatuh tempo', '(A ÷ B) × 100', 'Register inspeksi dan tindak lanjut K3', 'Gunakan tanggal verifikasi penyelesaian untuk menentukan ketepatan waktu.', 'Usulan target praktikum'],
        ['KNG-01', 'Keuangan dan Kasir', 'Ketepatan rekonsiliasi transaksi penerimaan', 'internal', 'gte', 100, '%', 'monthly', 'Hari operasional dengan rekonsiliasi penerimaan selesai dan terdokumentasi sesuai tenggat', 'Hari operasional yang wajib direkonsiliasi', '(A ÷ B) × 100', 'Laporan kas, buku penerimaan, dan berita acara', 'Gunakan satu hari operasional sebagai satu observasi.', 'Usulan target praktikum'],
        ['INM-10', 'Komite Medik', 'Kepatuhan terhadap alur klinis (clinical pathway)', 'inm', 'gte', 80, '%', 'monthly', 'Pelayanan oleh profesional pemberi asuhan (PPA) yang sesuai alur klinis', 'Seluruh pelayanan oleh PPA pada alur klinis yang diobservasi', '(A ÷ B) × 100', 'Formulir alur klinis dan audit rekam medis', 'Gunakan alur klinis yang ditetapkan dan kriteria kasus dalam profil nasional.', 'https://jdih.kemkes.go.id/documents/peraturan-menteri-kesehatan-nomor-30-tahun-2022'],
        ['MED-01', 'Komite Medik', 'Ketepatan telaah kasus yang dijadwalkan', 'internal', 'gte', 95, '%', 'monthly', 'Kasus yang ditelaah dan memiliki catatan hasil dalam tenggat', 'Kasus yang dijadwalkan untuk ditelaah dan jatuh tempo', '(A ÷ B) × 100', 'Register telaah kasus dan notulen', 'Jenis kasus mengikuti agenda evaluasi mutu Komite Medik.', 'Usulan target praktikum'],
        ['INM-03', 'Komite Mutu dan Keselamatan Pasien', 'Kepatuhan identifikasi pasien', 'inm', 'gte', 100, '%', 'monthly', 'Pemberi pelayanan yang melakukan identifikasi pasien dengan benar selama observasi', 'Seluruh pemberi pelayanan yang diobservasi', '(A ÷ B) × 100', 'Daftar tilik identifikasi pasien', 'Nilai praktik identifikasi menggunakan minimal dua identitas sesuai profil nasional. Data dikumpulkan lintas unit.', 'https://jdih.kemkes.go.id/documents/peraturan-menteri-kesehatan-nomor-30-tahun-2022'],
        ['MUT-01', 'Komite Mutu dan Keselamatan Pasien', 'Ketepatan telaah awal laporan insiden keselamatan pasien', 'internal', 'gte', 95, '%', 'monthly', 'Laporan dengan telaah awal selesai pada atau sebelum tenggat', 'Laporan yang tenggat telaah awalnya jatuh pada periode pengukuran', '(A ÷ B) × 100', 'Register insiden dan log telaah', 'Gunakan tenggat menurut tingkat risiko yang ditetapkan RS.', 'Usulan target praktikum'],
        ['MUT-02', 'Komite Mutu dan Keselamatan Pasien', 'Ketepatan penyelesaian tindak lanjut audit mutu', 'internal', 'gte', 90, '%', 'monthly', 'Tindak lanjut audit yang selesai sesuai tenggat dan memiliki bukti', 'Tindak lanjut audit yang jatuh tempo', '(A ÷ B) × 100', 'Register audit, tindak lanjut, dan dokumen bukti', 'Simpan tanggal selesai dan bukti. Catat efektivitas pada evaluasi terpisah.', 'Usulan target praktikum'],
        ['INM-08', 'Laboratorium', 'Pelaporan hasil kritis laboratorium', 'inm', 'gte', 100, '%', 'monthly', 'Hasil kritis yang dilaporkan dalam ≤30 menit', 'Hasil kritis laboratorium yang diobservasi', '(A ÷ B) × 100', 'Log pembacaan dan pelaporan hasil kritis', 'Hitung sejak hasil keluar dan dibaca petugas berwenang hingga dilaporkan kepada dokter peminta.', 'https://jdih.kemkes.go.id/documents/peraturan-menteri-kesehatan-nomor-30-tahun-2022'],
        ['LAB-01', 'Laboratorium', 'Penerimaan spesimen tanpa penolakan', 'internal', 'gte', 98, '%', 'monthly', 'Spesimen yang diterima dan lolos pemeriksaan awal', 'Seluruh spesimen yang tercatat saat tiba di laboratorium', '(A ÷ B) × 100', 'Register penerimaan dan penolakan spesimen', 'Catat semua spesimen yang tiba, termasuk spesimen yang kemudian ditolak.', 'Usulan target praktikum'],
        ['LDY-01', 'Laundry dan Linen', 'Ketepatan pemenuhan permintaan linen bersih', 'internal', 'gte', 95, '%', 'monthly', 'Permintaan linen terpenuhi sesuai jumlah dan jadwal', 'Permintaan linen yang tercatat dan jatuh tempo', '(A ÷ B) × 100', 'Register permintaan dan distribusi linen', 'Bedakan jadwal rutin dan permintaan tambahan pada register.', 'Usulan target praktikum'],
        ['LDY-02', 'Laundry dan Linen', 'Kepatuhan pemilahan linen di lokasi pengumpulan', 'internal', 'gte', 95, '%', 'monthly', 'Observasi pengumpulan linen dengan pemilahan sesuai prosedur', 'Seluruh observasi pengumpulan linen', '(A ÷ B) × 100', 'Daftar tilik linen', 'Gunakan kategori pemilahan yang ditetapkan rumah sakit.', 'Usulan target praktikum'],
        ['ONK-01', 'Onkologi dan Kemoterapi', 'Kelengkapan dokumentasi verifikasi sebelum pemberian kemoterapi', 'internal', 'gte', 100, '%', 'monthly', 'Pemberian dengan verifikasi wajib terdokumentasi sebelum pemberian', 'Pemberian kemoterapi yang diaudit', '(A ÷ B) × 100', 'Daftar tilik verifikasi pemberian kemoterapi', 'Aktifkan bila RS memiliki layanan kemoterapi. Butir verifikasi mengikuti prosedur unit.', 'Usulan target praktikum'],
        ['PSR-01', 'Pemeliharaan Sarana dan Peralatan (IPSRS)', 'Ketepatan pemeliharaan preventif', 'internal', 'gte', 95, '%', 'monthly', 'Pekerjaan pemeliharaan preventif yang selesai sesuai tenggat', 'Pekerjaan pemeliharaan preventif yang jatuh tempo', '(A ÷ B) × 100', 'Register aset dan jadwal pemeliharaan', 'Gunakan daftar aset aktif dan jadwal yang dibekukan pada awal periode.', 'Usulan target praktikum'],
        ['PSR-02', 'Pemeliharaan Sarana dan Peralatan (IPSRS)', 'Kalibrasi alat ukur sebelum masa berlaku berakhir', 'internal', 'gte', 100, '%', 'monthly', 'Alat yang kalibrasinya diperbarui sebelum masa berlaku berakhir', 'Alat aktif yang masa kalibrasinya berakhir pada periode pengukuran', '(A ÷ B) × 100', 'Inventaris alat dan catatan kalibrasi', 'Masukkan alat yang memerlukan kalibrasi menurut daftar rumah sakit.', 'Usulan target praktikum'],
        ['FER-01', 'Pemulasaraan Jenazah', 'Kelengkapan verifikasi identitas sebelum serah terima jenazah', 'internal', 'gte', 100, '%', 'monthly', 'Serah terima dengan hasil verifikasi identitas dan penerima terdokumentasi', 'Serah terima jenazah yang diaudit', '(A ÷ B) × 100', 'Register pemulasaraan dan berita acara serah terima', 'Gunakan daftar tilik verifikasi identitas dan kewenangan penerima.', 'Usulan target praktikum'],
        ['INM-01', 'Pencegahan dan Pengendalian Infeksi (PPI)', 'Kepatuhan kebersihan tangan', 'inm', 'gte', 85, '%', 'monthly', 'Tindakan kebersihan tangan yang dilakukan', 'Seluruh peluang kebersihan tangan selama observasi', '(A ÷ B) × 100', 'Lembar observasi kebersihan tangan', 'Gunakan peluang berdasarkan indikasi kebersihan tangan. PPI mengoordinasikan pengukuran lintas unit.', 'https://jdih.kemkes.go.id/documents/peraturan-menteri-kesehatan-nomor-30-tahun-2022'],
        ['INM-02', 'Pencegahan dan Pengendalian Infeksi (PPI)', 'Kepatuhan penggunaan alat pelindung diri (APD)', 'inm', 'gte', 100, '%', 'monthly', 'Petugas terindikasi yang menggunakan APD sesuai ketentuan', 'Seluruh petugas terindikasi menggunakan APD yang diobservasi', '(A ÷ B) × 100', 'Lembar observasi penggunaan APD', 'Observasi petugas yang memiliki indikasi penggunaan APD sesuai tugas dan prosedur.', 'https://jdih.kemkes.go.id/documents/peraturan-menteri-kesehatan-nomor-30-tahun-2022'],
        ['PPI-01', 'Pencegahan dan Pengendalian Infeksi (PPI)', 'Ketepatan pengiriman laporan surveilans infeksi dari unit', 'internal', 'gte', 95, '%', 'monthly', 'Laporan surveilans yang diterima lengkap dan tepat waktu', 'Laporan surveilans yang jatuh tempo', '(A ÷ B) × 100', 'Register penerimaan laporan surveilans', 'Tetapkan unit pelapor, jenis laporan, dan tenggat sebelum periode dimulai.', 'Usulan target praktikum'],
        ['REG-01', 'Pendaftaran dan Admisi', 'Kelengkapan data pendaftaran', 'internal', 'gte', 100, '%', 'monthly', 'Pendaftaran dengan seluruh data wajib terisi', 'Pendaftaran yang diaudit', '(A ÷ B) × 100', 'Log pendaftaran dan daftar tilik kelengkapan', 'Tetapkan daftar kolom wajib sesuai jenis pendaftaran.', 'Usulan target praktikum'],
        ['REG-02', 'Pendaftaran dan Admisi', 'Pendaftaran tanpa nomor rekam medis ganda', 'internal', 'gte', 99, '%', 'monthly', 'Pendaftaran pasien dengan nomor rekam medis tunggal sesuai hasil pemeriksaan', 'Pendaftaran yang diperiksa potensi duplikasinya', '(A ÷ B) × 100', 'Indeks pasien utama dan log pemeriksaan duplikat', 'Gunakan hasil pemeriksaan duplikasi untuk mengonfirmasi identitas pasien.', 'Usulan target praktikum'],
        ['PBJ-01', 'Pengadaan', 'Ketepatan penerimaan barang sesuai pesanan', 'internal', 'gte', 95, '%', 'monthly', 'Baris pesanan yang diterima lengkap dan sesuai spesifikasi sebelum atau pada tenggat', 'Baris pesanan yang jatuh tempo', '(A ÷ B) × 100', 'Pesanan pembelian dan berita acara penerimaan', 'Ukur per baris pesanan agar penerimaan parsial dapat dinilai.', 'Usulan target praktikum'],
        ['INM-12', 'Pengaduan dan Pengalaman Pasien', 'Kecepatan waktu tanggap komplain', 'inm', 'gte', 80, '%', 'monthly', 'Komplain yang ditanggapi dan ditindaklanjuti dalam batas waktu sesuai tingkat risiko', 'Komplain yang disurvei sesuai kriteria', '(A ÷ B) × 100', 'Register pengaduan dan log tindak lanjut', 'Batas waktu sesuai tingkat risiko yaitu merah 1 × 24 jam, kuning 3 hari, dan hijau 7 hari.', 'https://jdih.kemkes.go.id/documents/peraturan-menteri-kesehatan-nomor-30-tahun-2022'],
        ['INM-13', 'Pengaduan dan Pengalaman Pasien', 'Kepuasan pasien', 'inm', 'gte', 76.61, 'indeks (0–100)', 'semester', 'Total nilai persepsi semua responden', 'Total unsur yang terisi dari semua responden', '(A ÷ B) × 25', 'Kuesioner survei kepuasan pasien', 'Hasil berupa indeks. Gunakan profil nasional untuk instrumen, kriteria responden, dan penarikan sampel.', 'https://jdih.kemkes.go.id/documents/peraturan-menteri-kesehatan-nomor-30-tahun-2022'],
        ['CLM-01', 'Penjaminan dan Klaim', 'Kelengkapan berkas sebelum pengajuan klaim', 'internal', 'gte', 95, '%', 'monthly', 'Berkas klaim yang lengkap pada pemeriksaan pertama sebelum diajukan', 'Berkas klaim yang diperiksa pertama kali', '(A ÷ B) × 100', 'Daftar tilik klaim dan register verifikasi', 'Gunakan daftar dokumen sesuai jenis penjamin.', 'Usulan target praktikum'],
        ['CLM-02', 'Penjaminan dan Klaim', 'Ketepatan tindak lanjut klaim yang perlu perbaikan', 'internal', 'gte', 95, '%', 'monthly', 'Berkas yang diperbaiki dan diajukan ulang dalam tenggat yang berlaku', 'Berkas perbaikan klaim yang jatuh tempo', '(A ÷ B) × 100', 'Register klaim dikembalikan dan log pengajuan ulang', 'Tenggat mengikuti ketentuan penjamin atau target operasional yang disetujui untuk simulasi.', 'Usulan target praktikum'],
        ['ICU-01', 'Perawatan Intensif (ICU/HCU)', 'Kelengkapan dokumentasi pemantauan harian', 'internal', 'gte', 95, '%', 'monthly', 'Hari perawatan dengan semua elemen pemantauan wajib terisi', 'Hari perawatan ICU/HCU yang diaudit', '(A ÷ B) × 100', 'Lembar pemantauan harian', 'Gunakan satu pasien-hari sebagai satu observasi.', 'Usulan target praktikum'],
        ['ICU-02', 'Perawatan Intensif (ICU/HCU)', 'Kelengkapan serah terima pasien keluar dari perawatan intensif', 'internal', 'gte', 95, '%', 'monthly', 'Transfer keluar dengan formulir serah terima lengkap', 'Transfer keluar ke unit lain yang diaudit', '(A ÷ B) × 100', 'Formulir transfer antarunit', 'Kelengkapan mengikuti daftar tilik serah terima transfer.', 'Usulan target praktikum'],
        ['NEO-01', 'Perinatologi dan NICU', 'Kelengkapan pencocokan identitas bayi dan ibu', 'internal', 'gte', 100, '%', 'monthly', 'Bayi yang pencocokan identitasnya dengan ibu terdokumentasi lengkap', 'Bayi yang memerlukan pencocokan dan diaudit', '(A ÷ B) × 100', 'Gelang identitas dan daftar tilik ibu-bayi', 'Ukur dokumentasi pencocokan sesuai prosedur identifikasi yang berlaku.', 'Usulan target praktikum'],
        ['NEO-02', 'Perinatologi dan NICU', 'Kelengkapan serah terima perawatan bayi', 'internal', 'gte', 95, '%', 'monthly', 'Transfer bayi dengan catatan serah terima lengkap', 'Transfer bayi ke atau dari unit yang diaudit', '(A ÷ B) × 100', 'Formulir serah terima neonatal', 'Hitung tiap perpindahan sebagai satu observasi.', 'Usulan target praktikum'],
        ['GIG-01', 'Poliklinik Gigi dan Mulut', 'Kelengkapan dokumentasi tindakan gigi dan mulut', 'internal', 'gte', 95, '%', 'monthly', 'Tindakan dengan jenis tindakan, lokasi, dan petugas tercatat lengkap', 'Tindakan gigi dan mulut yang diaudit', '(A ÷ B) × 100', 'Rekam medis gigi dan log tindakan', 'Gunakan elemen wajib sesuai jenis tindakan yang dilakukan.', 'Usulan target praktikum'],
        ['PKR-01', 'Promosi Kesehatan Rumah Sakit (PKRS)', 'Kelengkapan dokumentasi edukasi pasien dan keluarga', 'internal', 'gte', 95, '%', 'monthly', 'Episode dengan topik, penerima, dan petugas edukasi tercatat', 'Episode yang wajib mendapat edukasi dan diaudit', '(A ÷ B) × 100', 'Formulir edukasi pada rekam medis', 'Tentukan episode yang wajib diedukasi sesuai kebijakan fasilitas.', 'Usulan target praktikum'],
        ['RAD-01', 'Radiologi', 'Ketepatan waktu penerbitan hasil radiologi', 'internal', 'gte', 90, '%', 'monthly', 'Pemeriksaan dengan hasil tervalidasi dalam tenggat sesuai jenis pemeriksaan', 'Pemeriksaan selesai yang memenuhi kriteria pengukuran', '(A ÷ B) × 100', 'Log waktu pemeriksaan dan validasi hasil', 'Gunakan tenggat yang disepakati untuk tiap jenis pemeriksaan sebelum mulai menghitung.', 'Usulan target praktikum'],
        ['RAD-02', 'Radiologi', 'Kelengkapan identitas dan area pemeriksaan pada permintaan radiologi', 'internal', 'gte', 95, '%', 'monthly', 'Permintaan dengan identitas pasien dan area pemeriksaan lengkap', 'Permintaan radiologi yang diaudit', '(A ÷ B) × 100', 'Formulir atau order radiologi elektronik', 'Gunakan jenis pemeriksaan dan lokasi anatomi sesuai isian wajib setempat.', 'Usulan target praktikum'],
        ['INM-07', 'Rawat Inap', 'Kepatuhan waktu visite dokter', 'inm', 'gte', 80, '%', 'monthly', 'Pasien yang mendapat visite dokter antara pukul 06.00 dan 14.00', 'Pasien rawat inap yang diobservasi dan memenuhi kriteria', '(A ÷ B) × 100', 'Catatan visite dalam rekam medis', 'Keluarkan pasien yang baru masuk rawat inap pada hari pengukuran dan pasien konsul sesuai profil nasional.', 'https://jdih.kemkes.go.id/documents/peraturan-menteri-kesehatan-nomor-30-tahun-2022'],
        ['INM-11', 'Rawat Inap', 'Kepatuhan upaya pencegahan risiko pasien jatuh', 'inm', 'gte', 100, '%', 'monthly', 'Pasien rawat inap berisiko tinggi jatuh yang mendapat ketiga upaya pencegahan', 'Pasien rawat inap berisiko tinggi jatuh yang diobservasi', '(A ÷ B) × 100', 'Lembar asesmen dan dokumentasi intervensi', 'Ketiga upaya adalah asesmen awal, asesmen ulang, dan intervensi pencegahan jatuh.', 'https://jdih.kemkes.go.id/documents/peraturan-menteri-kesehatan-nomor-30-tahun-2022'],
        ['RIN-01', 'Rawat Inap', 'Kelengkapan serah terima antarshift', 'internal', 'gte', 95, '%', 'monthly', 'Serah terima yang mengisi semua unsur wajib', 'Serah terima antarshift yang diaudit', '(A ÷ B) × 100', 'Catatan serah terima pasien', 'Daftar unsur wajib mengikuti instrumen simulasi.', 'Usulan target praktikum'],
        ['INM-05', 'Rawat Jalan', 'Waktu tunggu rawat jalan', 'inm', 'gte', 80, '%', 'monthly', 'Pasien rawat jalan yang mulai dilayani dokter setelah menunggu ≤60 menit', 'Pasien rawat jalan yang diobservasi dan memenuhi kriteria', '(A ÷ B) × 100', 'Log pendaftaran atau konfirmasi kehadiran dan waktu mulai pelayanan dokter', 'Awal pengukuran mengikuti jalur pendaftaran. Terapkan kriteria eksklusi INM.', 'https://jdih.kemkes.go.id/documents/peraturan-menteri-kesehatan-nomor-30-tahun-2022'],
        ['RJL-01', 'Rawat Jalan', 'Ketepatan waktu mulai sesi pelayanan poliklinik', 'internal', 'gte', 90, '%', 'monthly', 'Sesi poliklinik yang mulai pada atau sebelum jam terjadwal saat sudah ada pasien siap dilayani', 'Sesi terjadwal yang memiliki pasien siap dilayani pada jam mulai', '(A ÷ B) × 100', 'Jadwal poli dan log awal layanan', 'Ukur per sesi poliklinik. Pukul mulai adalah awal pelayanan pasien pertama pada sesi tersebut.', 'Usulan target praktikum'],
        ['RH-01', 'Rehabilitasi Medik', 'Kelengkapan dokumentasi sesi rehabilitasi', 'internal', 'gte', 95, '%', 'monthly', 'Sesi selesai dengan tindakan, waktu, dan petugas terdokumentasi', 'Sesi rehabilitasi selesai yang diaudit', '(A ÷ B) × 100', 'Register terapi dan catatan rehabilitasi', 'Gunakan satu sesi layanan sebagai satu observasi.', 'Usulan target praktikum'],
        ['RM-01', 'Rekam Medis dan Informasi Kesehatan', 'Kelengkapan ringkasan pulang', 'internal', 'gte', 100, '%', 'monthly', 'Ringkasan pulang dengan semua unsur wajib terisi', 'Ringkasan pulang yang diaudit', '(A ÷ B) × 100', 'Rekam medis elektronik dan daftar tilik', 'Gunakan unsur wajib pada formulir ringkasan pulang rumah sakit.', 'Usulan target praktikum'],
        ['RM-02', 'Rekam Medis dan Informasi Kesehatan', 'Ketepatan pengodean diagnosis utama', 'internal', 'gte', 95, '%', 'monthly', 'Episode yang kode diagnosis utamanya sesuai hasil audit', 'Episode yang diaudit kode diagnosis utamanya', '(A ÷ B) × 100', 'Data pengodean dan lembar audit koding', 'Gunakan pedoman pengodean yang diterapkan rumah sakit.', 'Usulan target praktikum'],
        ['REF-01', 'Rujukan dan Manajemen Pelayanan Pasien', 'Kelengkapan paket dokumen rujukan keluar', 'internal', 'gte', 95, '%', 'monthly', 'Rujukan keluar dengan dokumen wajib lengkap sebelum keberangkatan', 'Rujukan keluar yang diaudit', '(A ÷ B) × 100', 'Register rujukan dan daftar tilik dokumen', 'Tentukan paket dokumen wajib menurut jenis rujukan.', 'Usulan target praktikum'],
        ['SDM-01', 'SDM dan Diklat', 'Kepatuhan penyelesaian orientasi staf baru', 'internal', 'gte', 95, '%', 'monthly', 'Staf baru yang menuntaskan orientasi sebelum atau pada tenggat', 'Staf baru yang tenggat orientasinya jatuh pada periode pengukuran', '(A ÷ B) × 100', 'Register orientasi dan bukti penyelesaian', 'Tetapkan paket orientasi wajib menurut kategori staf.', 'Usulan target praktikum'],
        ['SDM-02', 'SDM dan Diklat', 'Kelengkapan berkas kompetensi dan kewenangan staf', 'internal', 'gte', 100, '%', 'monthly', 'Staf dalam sampel dengan seluruh dokumen wajib tersedia dan masih berlaku bila relevan', 'Staf yang berkasnya diaudit', '(A ÷ B) × 100', 'Berkas SDM dan register kewenangan', 'Sesuaikan daftar dokumen dengan jenis jabatan dan kewenangan.', 'Usulan target praktikum'],
        ['CSS-01', 'Sterilisasi Sentral (CSSD)', 'Kelengkapan ketertelusuran paket steril', 'internal', 'gte', 100, '%', 'monthly', 'Paket steril berlabel lengkap dan dapat ditelusuri ke siklus sterilisasi', 'Paket steril yang diaudit', '(A ÷ B) × 100', 'Register siklus dan label paket steril', 'Pastikan identitas siklus, label, dan catatan distribusi saling terhubung.', 'Usulan target praktikum'],
        ['CSS-02', 'Sterilisasi Sentral (CSSD)', 'Kelengkapan dokumentasi pelepasan beban steril', 'internal', 'gte', 100, '%', 'monthly', 'Siklus dengan hasil pemantauan dan keputusan pelepasan yang dicatat lengkap', 'Siklus sterilisasi yang diaudit', '(A ÷ B) × 100', 'Log pemantauan sterilisasi dan pelepasan beban', 'Nilai kelengkapan dokumen pelepasan menurut prosedur CSSD.', 'Usulan target praktikum'],
        ['TI-01', 'Teknologi Informasi dan SIMRS', 'Ketersediaan layanan SIMRS', 'internal', 'gte', 99, '%', 'monthly', 'Menit layanan terjadwal ketika SIMRS tersedia', 'Menit layanan SIMRS yang dijadwalkan pada periode pengukuran', '(A ÷ B) × 100', 'Log pemantauan layanan dan insiden TI', 'Tetapkan ruang lingkup layanan, jam layanan, dan perlakuan untuk pemeliharaan terjadwal.', 'Usulan target praktikum'],
        ['TI-02', 'Teknologi Informasi dan SIMRS', 'Keberhasilan pencadangan data sesuai jadwal', 'internal', 'gte', 100, '%', 'monthly', 'Pencadangan terjadwal yang berhasil dan tercatat', 'Pencadangan yang dijadwalkan', '(A ÷ B) × 100', 'Log pencadangan sistem', 'Gunakan status akhir tiap pekerjaan pencadangan yang dijadwalkan.', 'Usulan target praktikum'],
    ];

    /**
     * Jebakan U-04 (rancangan 21, *Paket data & kasus latihan*).
     *
     * @return list<array<string, mixed>>
     */
    public static function traps(): array
    {
        return [
            [
                'key' => 'upper_bound_target',
                'unit' => 'U-04',
                'indicator' => 'INM-06',
                'message' => 'INM-06 Penundaan operasi elektif bertarget ≤ 5%: capaian bulan lalu 3/50 = 6% berarti TIDAK tercapai (makin kecil makin baik). Validasi apa adanya, lalu buat tindak lanjut perbaikan.',
            ],
            [
                'key' => 'zero_denominator',
                'unit' => 'U-04',
                'indicator' => 'INM-08',
                'message' => 'INM-08 bulan lalu tidak punya hasil kritis (penyebut 0) dan register sudah diperiksa lengkap: tandai data lengkap sehingga capaiannya Tidak Berlaku, bukan 0% atau tidak tercapai.',
            ],
        ];
    }

    /**
     * Hasil yang diharapkan U-04 (kunci jawaban buatan sendiri, rancangan 21).
     *
     * @return array<string, mixed>
     */
    public static function expectedResults(): array
    {
        return [
            'incident' => ['case_code' => 'KASUS-U04-01', 'incident_type' => 'knc', 'investigation' => 'rca'],
            'fmea' => ['case_key' => 'labeling', 'process' => 'Alur pelabelan berkas rekam medis'],
            'validation' => ['period' => 'previous_month'],
            'upper_bound' => ['indicator' => 'INM-06', 'numerator' => 3, 'denominator' => 50, 'result' => 6.0, 'target' => 5],
            'zero_denominator' => ['indicator' => 'INM-08'],
            'overdue_action' => ['action_number' => 'TLP-0004'],
        ];
    }
}
