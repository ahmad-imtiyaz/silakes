<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Penghitung nomor per workspace (No. RM, No. kunjungan, antrean, tagihan, kuitansi).
 * Satu baris per jenis nomor; dikunci saat dipakai agar nomor tidak pernah ganda.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sim_number_sequences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->string('key', 80); // mis. rm, visit:20270215, queue:POLI-UMUM:20270215
            $table->unsignedInteger('last_value')->default(0);
            $table->timestamps();
            $table->unique(['sim_workspace_id', 'key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sim_number_sequences');
    }
};
