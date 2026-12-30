<?php

namespace App\Simulation\Quality;

/**
 * Aturan FMEA skala latihan (rancangan 21 tafsiran 10): S (keparahan), O (kemungkinan), D (deteksi,
 * 10 = paling sulit terdeteksi) masing-masing 1–10; RPN = S × O × D; mode dengan RPN ≥ 100 atau
 * S ≥ 9 wajib punya tindakan sebelum lembar difinalkan.
 */
final class FmeaPriority
{
    public const RPN_THRESHOLD = 100;

    public const SEVERITY_THRESHOLD = 9;

    public const SEVERITY = [1 => 'Tidak berdampak', 3 => 'Ringan, tertangani langsung', 5 => 'Sedang, pelayanan tertunda', 7 => 'Berat, berisiko cedera', 9 => 'Sangat berat, cedera serius', 10 => 'Katastropik'];

    public const OCCURRENCE = [1 => 'Hampir tidak pernah', 3 => 'Jarang (sekali setahun)', 5 => 'Kadang (sebulan sekali)', 7 => 'Sering (seminggu sekali)', 9 => 'Sangat sering (tiap hari)', 10 => 'Hampir pasti terjadi'];

    public const DETECTION = [1 => 'Hampir pasti terdeteksi', 3 => 'Mudah terdeteksi', 5 => 'Kadang terdeteksi', 7 => 'Sulit terdeteksi', 9 => 'Sangat sulit terdeteksi', 10 => 'Tidak terdeteksi'];

    public static function rpn(int $severity, int $occurrence, int $detection): int
    {
        return $severity * $occurrence * $detection;
    }

    public static function requiresAction(int $severity, int $rpn): bool
    {
        return $rpn >= self::RPN_THRESHOLD || $severity >= self::SEVERITY_THRESHOLD;
    }
}
