<?php

namespace App\Support;

/**
 * Apa saja yang bisa dipraktikkan di SILAKES untuk tiap unit praktik, beserta statusnya.
 * Dipakai halaman publik (beranda & /unit/{kode}); ikuti tabel AGENT.md §1 bila status berubah.
 */
final class UnitCatalog
{
    /**
     * @var array<string, array{status: string, tone: string, features: list<array{0: string, 1: bool}>}>
     */
    private const UNITS = [
        'U-01' => ['status' => 'Siap dipakai', 'tone' => 'success', 'features' => [
            ['Registrasi pasien dengan cek calon duplikasi, nomor RM tetap', true],
            ['Pendaftaran kunjungan, tiket antrean, dan kartu pasien', true],
            ['Rawat jalan: panggil, layani, alih poli, rujukan', true],
            ['Order penunjang laboratorium, radiologi, dan farmasi', true],
            ['Admisi rawat inap, pindah tempat tidur, dan pulang', true],
        ]],
        'U-02' => ['status' => 'Siap dipakai', 'tone' => 'success', 'features' => [
            ['Indeks pasien dan indeks kasus (diagnosis, tindakan, dokter)', true],
            ['Berkas fisik dan tracer peminjaman berkas', true],
            ['RME latihan, lampiran simulasi, dan cek kelengkapan', true],
            ['Pengodean diagnosis dan tindakan dari daftar kode latihan', true],
            ['Finalisasi, adendum, kerahasiaan, dan log akses', true],
        ]],
        'U-03' => ['status' => 'Sebagian siap', 'tone' => 'info', 'features' => [
            ['Dasbor operasional dan indikator (BOR, ALOS, BTO, TOI)', true],
            ['Rekap, laporan draf/final, ekspor Excel, CSV, dan PDF', true],
            ['Impor, validasi, dan kamus data', false],
            ['Demo pertukaran data dengan respons tiruan', false],
        ]],
        'U-04' => ['status' => 'Ditunda', 'tone' => 'warning', 'features' => [
            ['Indikator mutu, audit internal, register risiko', false],
            ['Pelaporan insiden, RCA, FMEA, dan tindak lanjut', false],
        ]],
        'U-05' => ['status' => 'Sebagian siap', 'tone' => 'info', 'features' => [
            ['Tarif layanan per periode berlaku', true],
            ['Tagihan dari layanan, kasir, kuitansi, dan rekap kas', true],
            ['SDM: analisis jabatan, beban kerja, jadwal dinas', false],
            ['Keuangan: anggaran, belanja, unit cost, rekonsiliasi', false],
            ['Logistik: pengadaan, stok FEFO/FIFO, distribusi, opname', false],
        ]],
        'U-06' => ['status' => 'Tahap berikutnya', 'tone' => 'gray', 'features' => [
            ['Profil wilayah, sasaran, dan pelayanan dasar Puskesmas', false],
            ['Profil program, indikator, RUK/RPK', false],
            ['Pencatatan kegiatan, pelaporan, dan evaluasi program', false],
        ]],
    ];

    /**
     * @return array{status: string, tone: string, features: list<array{0: string, 1: bool}>}
     */
    public static function for(string $code): array
    {
        return self::UNITS[$code] ?? ['status' => 'Tahap berikutnya', 'tone' => 'gray', 'features' => []];
    }

    public static function slot(string $code): string
    {
        return 'unit-'.strtolower(str_replace('-', '', $code));
    }
}
