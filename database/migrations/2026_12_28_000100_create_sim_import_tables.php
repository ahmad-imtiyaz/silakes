<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * U-03 impor & validasi data (dokumen Bu Arum: "Impor CSV atau Excel ke area pemeriksaan awal",
 * "Pisahkan baris gagal dan simpan hasil koreksi"). Rancangan: docs/erd/09-u03-impor-validasi.md.
 *
 * Satu baris berkas = satu baris sim_import_rows. Isi asli (original_data) tidak pernah diubah;
 * hasil koreksi disimpan di data, sehingga dosen bisa membandingkan keduanya.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sim_imports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_facility_id')->nullable()->constrained()->nullOnDelete();
            $table->string('import_number', 20);
            $table->string('template', 30);
            $table->date('period_start');
            $table->date('period_end');
            $table->string('original_filename');
            $table->string('status', 20)->default('review');
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('uploader_sim_role', 30)->nullable();
            $table->foreignId('finalized_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('finalized_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['sim_workspace_id', 'import_number']);
            $table->index(['sim_workspace_id', 'status']);
        });

        Schema::create('sim_import_rows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_import_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('row_number');
            $table->json('original_data');
            $table->json('data');
            $table->json('errors')->nullable();
            $table->string('status', 20);
            $table->foreignId('corrected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('corrected_at')->nullable();
            $table->text('correction_note')->nullable();
            $table->text('exclusion_note')->nullable();
            $table->timestamps();
            $table->unique(['sim_import_id', 'row_number']);
            $table->index(['sim_workspace_id', 'sim_import_id', 'status'], 'sim_import_rows_status_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sim_import_rows');
        Schema::dropIfExists('sim_imports');
    }
};
