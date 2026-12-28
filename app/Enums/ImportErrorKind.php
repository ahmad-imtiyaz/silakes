<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Jenis kesalahan baris impor. Lima yang pertama disebut langsung di dokumen Bu Arum
 * ("data kosong, pengenal ganda, kode salah, urutan tanggal keliru, dan relasi yang putus");
 * format salah dan di luar periode turunan dari "format tanggal" dan "periode laporan".
 */
enum ImportErrorKind: string
{
    use HasOptions;

    case Empty = 'empty';
    case Duplicate = 'duplicate';
    case InvalidCode = 'invalid_code';
    case DateOrder = 'date_order';
    case BrokenRelation = 'broken_relation';
    case InvalidFormat = 'invalid_format';
    case OutOfPeriod = 'out_of_period';

    public function label(): string
    {
        return match ($this) {
            self::Empty => 'Data kosong',
            self::Duplicate => 'Pengenal ganda',
            self::InvalidCode => 'Kode salah',
            self::DateOrder => 'Urutan tanggal keliru',
            self::BrokenRelation => 'Relasi putus',
            self::InvalidFormat => 'Format salah',
            self::OutOfPeriod => 'Di luar periode',
        };
    }

    /** Penjelasan singkat untuk Kamus Data dan halaman pemeriksaan. */
    public function description(): string
    {
        return match ($this) {
            self::Empty => 'Kolom wajib tidak diisi.',
            self::Duplicate => 'Pengenal unik (No. kunjungan) sama dengan baris lain, atau sudah ada di impor lain yang sudah final.',
            self::InvalidCode => 'Kode unit, penjamin, atau diagnosis tidak ada di daftar kode referensi.',
            self::DateOrder => 'Waktu dilayani lebih awal daripada waktu daftar.',
            self::BrokenRelation => 'No. RM tidak ditemukan di Indeks Pasien, jadi baris tidak tersambung ke data pasien.',
            self::InvalidFormat => 'Isi tidak sesuai format, mis. tanggal tidak dikenali atau No. RM tidak berpola SIM-000000.',
            self::OutOfPeriod => 'Waktu daftar berada di luar periode laporan yang dipilih saat mengunggah.',
        };
    }
}
