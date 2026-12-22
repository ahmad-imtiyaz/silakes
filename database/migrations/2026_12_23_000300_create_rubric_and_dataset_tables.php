<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Rubrik penilaian, paket data simulasi, dan daftar kode referensi latihan
 * (docs/erd/02 dan 03). Dibuat lebih dulu karena dirujuk oleh tabel skenario.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rubrics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('users')->restrictOnDelete();
            $table->string('name');
            $table->boolean('is_template')->default(false);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('rubric_criteria', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rubric_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->decimal('weight', 5, 2); // persen; total per rubrik = 100
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::create('rubric_levels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rubric_criterion_id')->constrained('rubric_criteria')->cascadeOnDelete();
            $table->unsignedTinyInteger('score'); // 1 s.d. 4
            $table->text('descriptor');
            $table->timestamps();
            $table->unique(['rubric_criterion_id', 'score']);
        });

        Schema::create('sim_datasets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name');
            $table->string('facility_type', 20); // hospital | puskesmas | both
            $table->string('source', 20)->default('package'); // package | generated | imported
            $table->json('payload');
            $table->json('traps')->nullable();
            $table->json('expected_results')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        // Global (bukan per workspace) dan hanya-baca bagi mahasiswa.
        Schema::create('reference_codes', function (Blueprint $table) {
            $table->id();
            $table->string('system', 30); // diagnosis_practice | procedure_practice
            $table->string('code', 20);
            $table->string('description');
            $table->timestamps();
            $table->unique(['system', 'code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reference_codes');
        Schema::dropIfExists('sim_datasets');
        Schema::dropIfExists('rubric_levels');
        Schema::dropIfExists('rubric_criteria');
        Schema::dropIfExists('rubrics');
    }
};
