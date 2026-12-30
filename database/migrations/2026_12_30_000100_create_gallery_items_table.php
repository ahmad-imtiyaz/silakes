<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Galeri kegiatan lab (Langkah 25b): foto & video kegiatan asli untuk beranda, /galeri, dan halaman unit.
 * `source` = bundled (berkas bawaan di public/) atau uploaded (unggahan Kepala Lab di disk privat "gallery/").
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gallery_items', function (Blueprint $table) {
            $table->id();
            $table->string('kind', 10);
            $table->string('source', 10);
            $table->string('path');
            $table->string('thumb_path')->nullable();
            $table->string('poster_path')->nullable();
            $table->string('title', 150);
            $table->foreignId('unit_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedSmallInteger('position')->default(0);
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_published')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['is_published', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gallery_items');
    }
};
