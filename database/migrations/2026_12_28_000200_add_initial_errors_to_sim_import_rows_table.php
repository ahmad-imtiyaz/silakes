<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kesalahan saat berkas pertama kali diunggah. Kolom errors berubah setiap pemeriksaan ulang
 * (kosong setelah dikoreksi), sedangkan "Daftar kesalahan per baris" (dokumen Bu Arum) harus
 * tetap menunjukkan kesalahan awalnya.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sim_import_rows', function (Blueprint $table) {
            $table->json('initial_errors')->nullable()->after('errors');
        });
    }

    public function down(): void
    {
        Schema::table('sim_import_rows', function (Blueprint $table) {
            $table->dropColumn('initial_errors');
        });
    }
};
