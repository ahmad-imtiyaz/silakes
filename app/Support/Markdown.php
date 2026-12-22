<?php

namespace App\Support;

use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

/**
 * Menampilkan teks Markdown buatan dosen (briefing skenario) dengan aman:
 * HTML mentah tidak dijalankan, hanya ditampilkan sebagai teks.
 */
final class Markdown
{
    public static function render(?string $text): HtmlString
    {
        if (blank($text)) {
            return new HtmlString('');
        }

        return new HtmlString(Str::markdown($text, [
            'html_input' => 'escape',
            'allow_unsafe_links' => false,
            'max_nesting_level' => 10,
        ]));
    }
}
