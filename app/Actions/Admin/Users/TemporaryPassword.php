<?php

namespace App\Actions\Admin\Users;

/**
 * Kata sandi sementara yang mudah dibacakan: tanpa karakter mirip (0/O, 1/l/I).
 */
final class TemporaryPassword
{
    private const ALPHABET = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public static function make(int $length = 10): string
    {
        $max = strlen(self::ALPHABET) - 1;

        do {
            $password = '';

            for ($i = 0; $i < $length; $i++) {
                $password .= self::ALPHABET[random_int(0, $max)];
            }
        } while (! preg_match('/[a-z]/', $password) || ! preg_match('/[A-Z]/', $password) || ! preg_match('/\d/', $password));

        return $password;
    }
}
