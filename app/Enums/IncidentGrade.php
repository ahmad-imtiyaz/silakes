<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Grading risiko insiden: matriks dampak 1–5 × probabilitas 1–5 (pola Permenkes 11/2017 / pedoman
 * pelaporan IKP, skala latihan; rancangan 21 tafsiran 5). Biru & Hijau cukup investigasi sederhana,
 * Kuning & Merah wajib RCA.
 */
enum IncidentGrade: string
{
    use HasOptions;

    case Blue = 'blue';
    case Green = 'green';
    case Yellow = 'yellow';
    case Red = 'red';

    /** Dampak 1–5 (indeks = nilai). */
    public const IMPACTS = [1 => 'Tidak signifikan', 2 => 'Minor', 3 => 'Moderat', 4 => 'Mayor', 5 => 'Katastropik'];

    /** Probabilitas 1–5. */
    public const PROBABILITIES = [1 => 'Sangat jarang (> 5 tahun sekali)', 2 => 'Jarang (2–5 tahun sekali)', 3 => 'Mungkin (1–2 tahun sekali)', 4 => 'Sering (beberapa kali setahun)', 5 => 'Sangat sering (tiap minggu/bulan)'];

    /**
     * Matriks: probabilitas => [dampak 1..5 => warna].
     *
     * @var array<int, list<string>>
     */
    private const MATRIX = [
        5 => ['green', 'green', 'yellow', 'red', 'red'],
        4 => ['green', 'green', 'yellow', 'red', 'red'],
        3 => ['blue', 'green', 'yellow', 'red', 'red'],
        2 => ['blue', 'blue', 'green', 'yellow', 'red'],
        1 => ['blue', 'blue', 'green', 'yellow', 'red'],
    ];

    public static function fromMatrix(int $impact, int $probability): self
    {
        return self::from(self::MATRIX[max(1, min(5, $probability))][max(1, min(5, $impact)) - 1]);
    }

    public function label(): string
    {
        return match ($this) {
            self::Blue => 'Biru',
            self::Green => 'Hijau',
            self::Yellow => 'Kuning',
            self::Red => 'Merah',
        };
    }

    /** Tingkat risiko yang diwakili warna. */
    public function riskLabel(): string
    {
        return match ($this) {
            self::Blue => 'Rendah',
            self::Green => 'Moderat',
            self::Yellow => 'Tinggi',
            self::Red => 'Ekstrem',
        };
    }

    /** Tindak lanjut menurut pedoman (skala latihan). */
    public function followUp(): string
    {
        return match ($this) {
            self::Blue => 'Investigasi sederhana oleh unit, paling lama 1 minggu',
            self::Green => 'Investigasi sederhana oleh unit, paling lama 2 minggu',
            self::Yellow => 'RCA oleh Tim Mutu, paling lama 45 hari',
            self::Red => 'RCA oleh Tim Mutu, paling lama 45 hari; laporkan ke Pimpinan',
        };
    }

    public function requiresRca(): bool
    {
        return $this === self::Yellow || $this === self::Red;
    }

    public function color(): string
    {
        return match ($this) {
            self::Blue => 'sky',
            self::Green => 'success',
            self::Yellow => 'warning',
            self::Red => 'danger',
        };
    }

    /** Kelas latar sel matriks (tampilan & cetak). */
    public function cellClass(): string
    {
        return match ($this) {
            self::Blue => 'bg-sky-bg text-sky',
            self::Green => 'bg-success-bg text-success-text',
            self::Yellow => 'bg-warning-bg text-warning-text',
            self::Red => 'bg-danger-bg text-danger-text',
        };
    }
}
