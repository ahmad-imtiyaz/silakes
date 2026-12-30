<?php

namespace App\Simulation\Datasets;

/**
 * Data keselamatan pasien & perbaikan U-04 paket RSU Sehat Bersama (rancangan 21, buatan sendiri): riwayat
 * insiden, audit kelengkapan RME bulan lalu dengan dua temuan, register risiko, tindak lanjut riwayat,
 * kasus latihan KASUS-U04-01 (berkas tertukar) dan kasus FMEA alur pelabelan berkas.
 *
 * Tanggal: ['m' => bulan relatif (−1 = bulan lalu), 'd' => tanggal, 't' => jam] atau ['days' => hari
 * relatif terhadap hari data dimuat].
 *
 * Angka yang dipakai uji/kunci jawaban: MUT-01 bulan lalu 1 dari 2 laporan ditelaah ≤ 2 × 24 jam (INS-0003
 * belum ditelaah); MUT-02 bulan lalu 1 dari 2 tindak lanjut temuan audit selesai tepat waktu (TLP-0004
 * lewat tenggat); audit AUD-0001 kepatuhan 17/20 = 85%; RSK-0002 Sangat tinggi (16).
 */
final class RsuQualitySafetyData
{
    private const RM = 'Rekam Medis dan Informasi Kesehatan';

    /**
     * @return array<string, mixed>
     */
    public static function payload(): array
    {
        return [
            'incident_case' => [
                'code' => 'KASUS-U04-01',
                'title' => 'Berkas rekam medis tertukar sebelum pelayanan',
                'unit' => 'Rawat Jalan',
                'time' => '08:15',
                'text' => [
                    'Hari ini pukul 08.15 di Poli Umum, petugas rekam medis mengantar berkas dua pasien perempuan bernama mirip yang terdaftar berurutan.',
                    'Saat cek identitas sebelum pemeriksaan, perawat poli mendapati tanggal lahir di sampul berkas tidak sama dengan kartu pasien. Kedua berkas ternyata tertukar.',
                    'Berkas ditukar kembali sebelum dokter memeriksa; tidak ada pelayanan yang diberikan dengan berkas yang salah. Perawat poli diminta melaporkan kejadian ini dengan kode kasus di atas.',
                ],
            ],
            'fmea_cases' => [
                'labeling' => [
                    'process' => 'Alur pelabelan berkas rekam medis',
                    'scope' => 'Rencana perubahan: label sampul berkas memuat nama, No. RM, dan tanggal lahir, ditambah penanda khusus untuk pasien bernama mirip. FMEA dilakukan sebelum perubahan diterapkan.',
                    'team' => 'Kepala Unit Rekam Medis, petugas rekam medis, perawat poli, Tim Mutu',
                    'steps' => [
                        'Cetak label berkas saat pasien terdaftar',
                        'Tempel label di sampul berkas',
                        'Ambil berkas di rak penyimpanan',
                        'Antar berkas ke poli tujuan',
                        'Cocokkan berkas dengan pasien di poli',
                    ],
                    'change_in_days' => 14,
                ],
            ],
            'incidents' => self::incidents(),
            'audits' => [self::audit()],
            'risks' => self::risks(),
            'actions' => self::actions(),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function incidents(): array
    {
        return [
            [
                'number' => 'INS-0001', 'case_code' => 'KASUS-R01', 'unit' => 'Rawat Inap', 'type' => 'knc', 'reporter' => 'Perawat Rawat Inap (fiktif)',
                'occurred' => ['m' => -2, 'd' => 10, 't' => '09:20'], 'reported' => ['m' => -2, 'd' => 10, 't' => '10:05'], 'reviewed' => ['m' => -2, 'd' => 11, 't' => '08:30'],
                'chronology' => 'Gelang identitas pasien tidak terpasang setelah pasien dipindah dari IGD ke bangsal. Perawat bangsal menyadarinya saat serah terima dan memasang gelang baru sebelum tindakan apa pun.',
                'immediate' => 'Gelang identitas dipasang ulang dan dicocokkan dengan dua identitas pasien.',
                'impact' => 1, 'probability' => 3, 'investigation' => 'simple',
                'review_note' => 'KNC, tidak ada pelayanan dengan identitas salah. Investigasi sederhana oleh unit rawat inap.',
                'findings' => 'Serah terima pindah ruang belum memakai daftar periksa identitas; gelang dilepas saat pasien berganti baju dan lupa dipasang ulang.',
                'closed' => ['m' => -2, 'd' => 27, 't' => '10:00'],
            ],
            [
                'number' => 'INS-0002', 'case_code' => 'KASUS-R02', 'unit' => 'Instalasi Gawat Darurat (IGD)', 'type' => 'knc', 'reporter' => 'Perawat IGD (fiktif)',
                'occurred' => ['m' => -1, 'd' => 6, 't' => '13:40'], 'reported' => ['m' => -1, 'd' => 6, 't' => '14:10'], 'reviewed' => ['m' => -1, 'd' => 7, 't' => '10:00'],
                'chronology' => 'Pasien hampir terjatuh saat turun dari brankar karena pengaman sisi brankar belum dinaikkan. Petugas sempat memegang pasien sehingga pasien tidak jatuh.',
                'immediate' => 'Pasien dibantu kembali ke brankar, pengaman dinaikkan, keluarga diberi penjelasan.',
                'impact' => 2, 'probability' => 3, 'investigation' => 'simple',
                'review_note' => 'KNC berulang di IGD menurut catatan unit. Grading Hijau, investigasi sederhana.',
                'findings' => 'Pengecekan pengaman brankar tidak termasuk serah terima shift; tidak ada penanda pengingat di brankar.',
                'closed' => null,
            ],
            [
                'number' => 'INS-0003', 'case_code' => 'KASUS-R03', 'unit' => 'Rawat Jalan', 'type' => 'kpc', 'reporter' => 'Petugas Poli Umum (fiktif)',
                'occurred' => ['m' => -1, 'd' => 20, 't' => '21:15'], 'reported' => ['m' => -1, 'd' => 20, 't' => '22:00'], 'reviewed' => null,
                'chronology' => 'Lantai koridor Poli Umum licin setelah dipel tanpa papan peringatan. Belum ada pasien atau pengunjung yang terpeleset.',
                'immediate' => 'Petugas kebersihan memasang papan peringatan dan mengeringkan lantai.',
                'impact' => null, 'probability' => null, 'investigation' => null, 'review_note' => null, 'findings' => null, 'closed' => null,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function audit(): array
    {
        $samples = [];
        foreach (range(1, 5) as $n) {
            $samples[] = "Sampel {$n} – RME rawat jalan Poli Umum (kode sampel AUD1-S{$n})";
        }

        return [
            'number' => 'AUD-0001',
            'title' => 'Audit kelengkapan RME rawat jalan',
            'unit' => self::RM,
            'scope' => 'RME rawat jalan Poli Umum bulan sebelumnya: identitas pasien, ringkasan pemeriksaan, kode diagnosis, dan autentikasi petugas.',
            'scheduled' => ['m' => -1, 'd' => 3, 't' => '09:00'],
            'reported' => ['m' => -1, 'd' => 5, 't' => '15:00'],
            'sample_note' => 'Lima berkas dipilih acak dari register kunjungan rawat jalan.',
            'criteria' => [
                'Identitas pasien (nama, No. RM, tanggal lahir) lengkap di setiap lembar',
                'Ringkasan pemeriksaan diisi',
                'Kode diagnosis utama tercatat',
                'Nama terang dan tanda tangan petugas ada di lembar pemeriksaan',
            ],
            'samples' => $samples,
            // [butir, sampel] tidak sesuai (1-based) + bukti; sisanya sesuai → 17/20 = 85%.
            'nonconforming' => [
                [4, 2, 'Nama terang dan tanda tangan petugas tidak ada di lembar pemeriksaan.'],
                [4, 4, 'Tanda tangan ada, nama terang petugas tidak ditulis.'],
                [2, 5, 'Kolom ringkasan pemeriksaan kosong.'],
            ],
            'conclusion' => 'Kepatuhan 17 dari 20 butir (85%). Dua ketidaksesuaian autentikasi petugas dan satu ringkasan pemeriksaan kosong.',
            'findings' => [
                ['number' => 'TMU-0001', 'criterion' => 4, 'category' => 'minor', 'description' => 'Autentikasi (nama terang dan tanda tangan) petugas tidak lengkap pada 2 dari 5 sampel.', 'recommendation' => 'Tambahkan pemeriksaan autentikasi pada assembling harian dan sosialisasikan ke petugas poli.'],
                ['number' => 'TMU-0002', 'criterion' => 2, 'category' => 'minor', 'description' => 'Ringkasan pemeriksaan kosong pada 1 dari 5 sampel.', 'recommendation' => 'Kembalikan berkas ke pemberi pelayanan dan pantau ringkasan saat finalisasi RME.'],
            ],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function risks(): array
    {
        return [
            ['number' => 'RSK-0001', 'unit' => 'Pendaftaran dan Admisi', 'owner' => 'PGW-007', 'process' => 'Pendaftaran pasien', 'risk' => 'Salah identifikasi pasien karena nama mirip', 'cause' => 'Pencarian pasien hanya memakai nama; tanggal lahir tidak dicocokkan', 'impact_text' => 'Kunjungan tercatat di rekam medis pasien lain', 'controls' => 'Cek NIK bila pasien membawa kartu identitas', 'l' => 3, 'i' => 4, 'rl' => 2, 'ri' => 4, 'residual' => 'estimated'],
            ['number' => 'RSK-0002', 'unit' => self::RM, 'owner' => 'PGW-008', 'process' => 'Distribusi berkas rekam medis ke poli', 'risk' => 'Berkas rekam medis tertukar antarpasien bernama mirip', 'cause' => 'Label berkas hanya memuat nama dan No. RM; tidak ada penanda nama mirip', 'impact_text' => 'Petugas membaca riwayat pasien lain sebelum pelayanan', 'controls' => 'Tracer mencatat peminjaman berkas', 'l' => 4, 'i' => 4, 'rl' => null, 'ri' => null, 'residual' => null],
            ['number' => 'RSK-0003', 'unit' => 'Farmasi', 'owner' => 'PGW-025', 'process' => 'Penyimpanan obat', 'risk' => 'Obat kedaluwarsa tidak terdeteksi di rak', 'cause' => 'Pengecekan tanggal kedaluwarsa tidak terjadwal', 'impact_text' => 'Obat kedaluwarsa terambil untuk diserahkan', 'controls' => 'Kartu stok dan pengeluaran FEFO', 'l' => 2, 'i' => 3, 'rl' => null, 'ri' => null, 'residual' => null],
            ['number' => 'RSK-0004', 'unit' => 'Instalasi Gawat Darurat (IGD)', 'owner' => 'PGW-013', 'process' => 'Pemindahan pasien di IGD', 'risk' => 'Pasien jatuh dari brankar', 'cause' => 'Pengaman sisi brankar tidak dinaikkan', 'impact_text' => 'Pasien cedera', 'controls' => 'Edukasi keluarga pasien', 'l' => 3, 'i' => 3, 'rl' => null, 'ri' => null, 'residual' => null],
            ['number' => 'RSK-0005', 'unit' => 'Keuangan dan Kasir', 'owner' => 'PGW-009', 'process' => 'Penerimaan pembayaran', 'risk' => 'Pembayaran tagihan tercatat ganda', 'cause' => 'Kasir tidak memeriksa riwayat pembayaran tagihan', 'impact_text' => 'Kelebihan bayar dan selisih kas', 'controls' => 'Rekonsiliasi kas harian', 'l' => 3, 'i' => 2, 'rl' => 1, 'ri' => 2, 'residual' => 'assessed'],
        ];
    }

    /**
     * Tindak lanjut riwayat dengan status beragam (dibuka, menunggu verifikasi, ditutup, lewat tenggat).
     *
     * @return list<array<string, mixed>>
     */
    private static function actions(): array
    {
        return [
            ['number' => 'TLP-0001', 'source' => 'incident', 'ref' => 'INS-0001', 'kind' => 'preventive', 'unit' => 'Rawat Inap', 'pic' => 'PGW-007',
                'title' => 'Tambahkan butir cek gelang identitas pada formulir serah terima pindah ruang',
                'created' => ['m' => -2, 'd' => 12, 't' => '09:00'], 'due' => ['m' => -2, 'd' => 24], 'evidence' => ['m' => -2, 'd' => 20, 't' => '14:00'], 'closed' => ['m' => -2, 'd' => 26, 't' => '10:00'],
                'evidence_text' => 'Formulir serah terima pindah ruang direvisi dan dipakai di semua bangsal.', 'doc' => 'FRM-SRT-01 rev.2', 'verify' => 'Observasi 10 serah terima: gelang terpasang di semua pasien.'],
            ['number' => 'TLP-0002', 'source' => 'incident', 'ref' => 'INS-0002', 'kind' => 'corrective', 'unit' => 'Instalasi Gawat Darurat (IGD)', 'pic' => 'PGW-013',
                'title' => 'Pasang penanda pengingat pengaman brankar dan cek pengaman tiap serah terima shift',
                'created' => ['m' => -1, 'd' => 8, 't' => '09:00'], 'due' => ['days' => 10], 'evidence' => null, 'closed' => null],
            ['number' => 'TLP-0003', 'source' => 'finding', 'ref' => 'TMU-0001', 'kind' => 'corrective', 'unit' => self::RM, 'pic' => 'PGW-008', 'verifier' => 'auditor',
                'title' => 'Tambah butir autentikasi petugas di daftar periksa assembling harian',
                'created' => ['m' => -1, 'd' => 6, 't' => '09:00'], 'due' => ['m' => -1, 'd' => 25], 'evidence' => ['m' => -1, 'd' => 22, 't' => '11:00'], 'closed' => ['m' => -1, 'd' => 27, 't' => '13:00'],
                'evidence_text' => 'Daftar periksa assembling diperbarui; petugas rekam medis mengembalikan berkas tanpa autentikasi ke poli.', 'doc' => 'DP-ASM-03', 'verify' => 'Cek ulang 10 berkas: autentikasi lengkap.'],
            ['number' => 'TLP-0004', 'source' => 'finding', 'ref' => 'TMU-0002', 'kind' => 'corrective', 'unit' => 'Rawat Jalan', 'pic' => 'PGW-006',
                'title' => 'Sosialisasi pengisian ringkasan pemeriksaan ke petugas Poli Umum',
                'created' => ['m' => -1, 'd' => 6, 't' => '09:30'], 'due' => ['m' => -1, 'd' => 28], 'evidence' => null, 'closed' => null],
            ['number' => 'TLP-0005', 'source' => 'risk', 'ref' => 'RSK-0005', 'kind' => 'preventive', 'unit' => 'Keuangan dan Kasir', 'pic' => 'PGW-009',
                'title' => 'Periksa riwayat pembayaran tagihan sebelum menerima pembayaran',
                'created' => ['m' => -1, 'd' => 2, 't' => '09:00'], 'due' => ['m' => -1, 'd' => 15], 'evidence' => ['m' => -1, 'd' => 12, 't' => '10:00'], 'closed' => ['m' => -1, 'd' => 16, 't' => '09:00'],
                'evidence_text' => 'Langkah cek riwayat pembayaran ditambahkan ke SOP kasir.', 'doc' => 'SOP-KSR-04 rev.1', 'verify' => 'Rekonsiliasi dua minggu: tidak ada pembayaran ganda.'],
            ['number' => 'TLP-0006', 'source' => 'risk', 'ref' => 'RSK-0001', 'kind' => 'preventive', 'unit' => 'Pendaftaran dan Admisi', 'pic' => 'PGW-007',
                'title' => 'Wajibkan dua identitas (nama + tanggal lahir) saat mencari pasien di loket',
                'created' => ['days' => -12, 't' => '09:00'], 'due' => ['days' => 20], 'evidence' => ['days' => -2, 't' => '15:00'], 'closed' => null,
                'evidence_text' => 'SOP pendaftaran direvisi dan disosialisasikan ke empat petugas loket.', 'doc' => 'SOP-REG-02 rev.1'],
        ];
    }
}
