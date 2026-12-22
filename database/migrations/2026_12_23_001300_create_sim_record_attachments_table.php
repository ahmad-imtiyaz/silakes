<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lampiran simulasi pada RME (dokumen Bu Arum: "lampiran simulasi" di formulir RME dan
 * "lampiran per transaksi dengan akses terbatas"). Berkas disimpan di disk privat.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sim_record_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_medical_record_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('original_name');
            $table->string('path');
            $table->string('mime', 100);
            $table->unsignedInteger('size');
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('uploader_sim_role', 30)->nullable();
            $table->timestamps();
            $table->index(['sim_workspace_id', 'sim_medical_record_id'], 'sim_record_attachments_record_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sim_record_attachments');
    }
};
