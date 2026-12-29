<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Umpan balik otomatis ke mahasiswa (Langkah 21, rancangan 17 bagian B):
 * - submissions.auto_feedback: cuplikan kunci jawaban yang sudah disaring, dibekukan saat hasil dikumpulkan;
 * - scenarios.show_auto_feedback: dosen boleh mematikan umpan balik per skenario (bawaan: tampil setelah sesi ditutup).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('submissions', function (Blueprint $table) {
            $table->json('auto_feedback')->nullable()->after('feedback');
        });

        Schema::table('scenarios', function (Blueprint $table) {
            $table->boolean('show_auto_feedback')->default(true)->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('submissions', function (Blueprint $table) {
            $table->dropColumn('auto_feedback');
        });

        Schema::table('scenarios', function (Blueprint $table) {
            $table->dropColumn('show_auto_feedback');
        });
    }
};
