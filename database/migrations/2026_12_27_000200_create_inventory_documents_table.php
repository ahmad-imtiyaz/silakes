<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Dokumen pengadaan alat (Panduan Bab VII 7.1): dokumen penerimaan/serah terima dan berita acara
 * pemeriksaan fungsi. Berkas disimpan di disk privat dan hanya dibuka laboran & Kepala Lab.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inventory_item_id')->constrained()->cascadeOnDelete();
            $table->string('type', 30);
            $table->string('title');
            $table->string('document_number', 100)->nullable();
            $table->date('document_date')->nullable();
            $table->string('original_name');
            $table->string('path');
            $table->string('mime', 100);
            $table->unsignedInteger('size');
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['inventory_item_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_documents');
    }
};
