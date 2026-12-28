<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * U-03 demo pertukaran data (dokumen Bu Arum: "Tampilkan pemetaan data pasien, kunjungan dan
 * diagnosis simulasi serta status kirim atau gagal. Gunakan respons tiruan.") dan cek kepesertaan
 * JKN tiruan. Rancangan: docs/erd/10-u03-pertukaran-data.md.
 *
 * Log hanya bertambah: request menyimpan salinan pesan saat dikirim, response menyimpan
 * jawaban penerima tiruan. Tidak ada data yang dikirim keluar aplikasi.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sim_exchange_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_facility_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 30);
            $table->foreignId('sim_visit_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('sim_patient_id')->nullable()->constrained()->nullOnDelete();
            $table->string('reference', 50);
            $table->string('status', 20);
            $table->string('summary');
            $table->json('request');
            $table->json('response');
            $table->foreignId('sent_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('sim_role', 30)->nullable();
            $table->timestamps();
            $table->index(['sim_workspace_id', 'type', 'status']);
            $table->index(['sim_workspace_id', 'sim_visit_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sim_exchange_logs');
    }
};
