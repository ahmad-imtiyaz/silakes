<?php

namespace App\Support;

/**
 * Ukuran berkas yang mudah dibaca (format angka Indonesia).
 */
final class Bytes
{
    public static function label(int $bytes): string
    {
        return match (true) {
            $bytes >= 1_073_741_824 => angka($bytes / 1_073_741_824, 1).' GB',
            $bytes >= 1_048_576 => angka($bytes / 1_048_576, 1).' MB',
            $bytes === 0 => '0 KB',
            default => angka(max(1, $bytes) / 1024, 0).' KB',
        };
    }
}
