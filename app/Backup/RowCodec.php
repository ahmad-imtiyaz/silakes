<?php

namespace App\Backup;

/**
 * Mengubah satu baris tabel menjadi satu baris JSON dan sebaliknya.
 * Nilai biner (bukan UTF-8) disimpan sebagai {"__base64": "..."} agar tetap utuh.
 */
final class RowCodec
{
    private const BINARY_KEY = '__base64';

    /**
     * @param  array<string, mixed>  $row
     */
    public static function encode(array $row): string
    {
        foreach ($row as $column => $value) {
            if (is_string($value) && ! mb_check_encoding($value, 'UTF-8')) {
                $row[$column] = [self::BINARY_KEY => base64_encode($value)];
            }
        }

        return json_encode($row, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION | JSON_THROW_ON_ERROR);
    }

    /**
     * @return array<string, mixed>
     */
    public static function decode(string $line): array
    {
        /** @var array<string, mixed> $row */
        $row = json_decode($line, true, 512, JSON_THROW_ON_ERROR);

        foreach ($row as $column => $value) {
            if (is_array($value) && array_key_exists(self::BINARY_KEY, $value)) {
                $row[$column] = base64_decode((string) $value[self::BINARY_KEY], true);
            }
        }

        return $row;
    }
}
