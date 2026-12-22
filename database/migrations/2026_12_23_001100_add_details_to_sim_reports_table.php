<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Laporan U-03 perlu judul, catatan analisis, dan siapa yang memfinalisasi
 * (dokumen Bu Arum: laporan mencatat tanggal pembuatan, sumber, dan status draf/final).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sim_reports', function (Blueprint $table) {
            $table->string('title', 150)->default('')->after('type');
            $table->text('notes')->nullable()->after('result_snapshot');
            $table->foreignId('finalized_by')->nullable()->after('generated_by')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('sim_reports', function (Blueprint $table) {
            $table->dropConstrainedForeignId('finalized_by');
            $table->dropColumn(['title', 'notes']);
        });
    }
};
