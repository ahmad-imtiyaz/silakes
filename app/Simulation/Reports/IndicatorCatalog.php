<?php

namespace App\Simulation\Reports;

/**
 * Kamus indikator U-03: definisi, rumus, satuan, sumber, dan nilai acuan setiap angka.
 *
 * Dokumen Bu Arum: "Catat definisi, satuan, dan periode setiap indikator." Teks ini tampil
 * di dasbor (ikon i), halaman rekap, laporan, dan ikut tercetak/terekspor.
 */
final class IndicatorCatalog
{
    /**
     * @var array<string, array{name: string, definition: string, formula: string, unit: string, source: string, reference: ?string}>
     */
    public const INDICATORS = [
        'visits' => [
            'name' => 'Jumlah kunjungan',
            'definition' => 'Banyaknya kunjungan pasien yang didaftarkan pada periode, tidak termasuk kunjungan yang dibatalkan.',
            'formula' => 'Hitung kunjungan dengan tanggal daftar di dalam periode.',
            'unit' => 'kunjungan',
            'source' => 'Pendaftaran (U-01): data kunjungan',
            'reference' => null,
        ],
        'new_patients' => [
            'name' => 'Kunjungan pasien baru',
            'definition' => 'Kunjungan yang merupakan kunjungan pertama pasien di fasilitas ini.',
            'formula' => 'Hitung kunjungan yang tanggal daftarnya sama dengan kunjungan pertama pasien tersebut.',
            'unit' => 'kunjungan',
            'source' => 'Pendaftaran (U-01): data pasien & kunjungan',
            'reference' => null,
        ],
        'median_wait' => [
            'name' => 'Median waktu tunggu',
            'definition' => 'Nilai tengah lama pasien menunggu, dari saat didaftarkan sampai mulai dilayani di poli atau IGD.',
            'formula' => 'Urutkan (jam mulai dilayani − jam daftar) semua kunjungan, ambil nilai tengahnya.',
            'unit' => 'menit',
            'source' => 'Antrean & Poli (U-01): jam daftar dan jam mulai dilayani',
            'reference' => 'Rawat jalan ≤ 60 menit (standar pelayanan minimal RS)',
        ],
        'bor' => [
            'name' => 'BOR (Bed Occupancy Rate)',
            'definition' => 'Persentase pemakaian tempat tidur pada periode.',
            'formula' => 'Hari perawatan ÷ (jumlah tempat tidur × jumlah hari periode) × 100%',
            'unit' => '%',
            'source' => 'Rawat Inap (U-01): admisi dan data tempat tidur',
            'reference' => '60–85% (Barber-Johnson, Depkes RI)',
        ],
        'alos' => [
            'name' => 'ALOS (Average Length of Stay)',
            'definition' => 'Rata-rata lama dirawat pasien yang keluar (pulang) pada periode.',
            'formula' => 'Jumlah lama dirawat pasien keluar ÷ jumlah pasien keluar',
            'unit' => 'hari',
            'source' => 'Rawat Inap (U-01): tanggal masuk dan tanggal pulang',
            'reference' => '6–9 hari (Depkes RI)',
        ],
        'bto' => [
            'name' => 'BTO (Bed Turn Over)',
            'definition' => 'Berapa kali satu tempat tidur dipakai pada periode.',
            'formula' => 'Jumlah pasien keluar ÷ jumlah tempat tidur',
            'unit' => 'kali',
            'source' => 'Rawat Inap (U-01): pasien keluar dan data tempat tidur',
            'reference' => '40–50 kali per tahun (Depkes RI)',
        ],
        'toi' => [
            'name' => 'TOI (Turn Over Interval)',
            'definition' => 'Rata-rata hari tempat tidur kosong di antara dua pasien.',
            'formula' => '((jumlah tempat tidur × jumlah hari periode) − hari perawatan) ÷ jumlah pasien keluar',
            'unit' => 'hari',
            'source' => 'Rawat Inap (U-01): admisi dan data tempat tidur',
            'reference' => '1–3 hari (Depkes RI)',
        ],
        'top_diagnoses' => [
            'name' => '10 besar diagnosis',
            'definition' => 'Kode diagnosis utama yang paling sering muncul pada RME final.',
            'formula' => 'Hitung diagnosis utama terverifikasi per kode, urutkan dari yang terbanyak.',
            'unit' => 'kasus',
            'source' => 'Rekam Medis (U-02): kode diagnosis latihan',
            'reference' => null,
        ],
        'revenue' => [
            'name' => 'Pendapatan diterima',
            'definition' => 'Jumlah pembayaran yang diterima kasir pada periode, setelah dikurangi koreksi.',
            'formula' => 'Jumlah pembayaran (termasuk baris koreksi bernilai negatif) dengan tanggal bayar di dalam periode.',
            'unit' => 'rupiah',
            'source' => 'Tagihan & Kasir (U-05B): kuitansi pembayaran',
            'reference' => null,
        ],
        'record_first_pass' => [
            'name' => 'Kelengkapan RME saat pemeriksaan pertama',
            'definition' => 'Persentase RME yang sudah lengkap ketika pertama kali diperiksa petugas rekam medis.',
            'formula' => 'RME lengkap pada cek pertama ÷ RME yang sudah diperiksa × 100%',
            'unit' => '%',
            'source' => 'Rekam Medis (U-02): hasil cek kelengkapan',
            'reference' => '100% (target)',
        ],
        'record_final' => [
            'name' => 'RME final',
            'definition' => 'Persentase kunjungan selesai yang RME-nya sudah difinalisasi.',
            'formula' => 'RME final ÷ kunjungan selesai × 100%',
            'unit' => '%',
            'source' => 'Rekam Medis (U-02): status RME',
            'reference' => null,
        ],
        'program_coverage' => [
            'name' => 'Cakupan program (U-06)',
            'definition' => 'Persentase orang sasaran program yang dilayani pada bulan itu, per desa domisili sasaran dan gabungan.',
            'formula' => 'Orang sasaran berbeda yang dilayani (pengenal SAS-) ÷ penyebut indikator × 100%; gabungan = Σ pembilang ÷ Σ penyebut',
            'unit' => '%',
            'source' => 'Puskesmas (U-06): register sasaran dan peserta kegiatan program',
            'reference' => 'target indikator (mis. 85%)',
        ],
    ];

    /**
     * @return array{name: string, definition: string, formula: string, unit: string, source: string, reference: ?string}
     */
    public static function get(string $key): array
    {
        return self::INDICATORS[$key];
    }

    /**
     * Catatan definisi untuk laporan/ekspor.
     *
     * @param  list<string>  $keys
     * @return list<string>
     */
    public static function notes(array $keys): array
    {
        return array_map(function (string $key) {
            $i = self::INDICATORS[$key];

            return "{$i['name']} ({$i['unit']}): {$i['formula']}. Sumber: {$i['source']}."
                .($i['reference'] !== null ? " Nilai acuan: {$i['reference']}." : '');
        }, $keys);
    }
}
