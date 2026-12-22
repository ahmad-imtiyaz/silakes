<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Briefing skenario kini ditulis dalam Markdown sederhana (HTML mentah tidak dijalankan).
 * Briefing lama berbentuk HTML diubah menjadi teks biasa.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('scenarios')->where('briefing', 'like', '%<%')->orderBy('id')->each(function (object $row) {
            $text = preg_replace(['~</p>\s*<p[^>]*>~i', '~<br\s*/?>~i', '~<li[^>]*>~i'], ["\n\n", "\n", "\n- "], (string) $row->briefing);
            $text = trim(html_entity_decode(strip_tags((string) $text), ENT_QUOTES | ENT_HTML5, 'UTF-8'));

            DB::table('scenarios')->where('id', $row->id)->update(['briefing' => $text === '' ? null : $text]);
        });
    }

    public function down(): void
    {
        // Tidak dikembalikan: teks Markdown tetap terbaca sebagai teks biasa.
    }
};
