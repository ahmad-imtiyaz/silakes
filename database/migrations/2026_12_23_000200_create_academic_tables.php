<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Data induk akademik & lab (docs/erd/01-akademik-dan-akun.md):
 * unit praktik, mata kuliah, CPMK, semester, ruang, kelas praktikum, kelompok.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('units', function (Blueprint $table) {
            $table->id();
            $table->string('code', 10)->unique(); // U-01 s.d. U-06
            $table->string('name');
            $table->text('focus')->nullable();
            $table->text('description')->nullable();
            $table->string('color', 20)->nullable();
            $table->string('illustration_path')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('courses', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name');
            $table->unsignedTinyInteger('credits')->default(2);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('course_unit', function (Blueprint $table) {
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->foreignId('unit_id')->constrained()->cascadeOnDelete();
            $table->primary(['course_id', 'unit_id']);
        });

        Schema::create('cpmks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->string('code', 20);
            $table->text('description');
            $table->timestamps();
            $table->unique(['course_id', 'code']);
        });

        Schema::create('academic_terms', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // mis. "Genap 2026/2027"
            $table->date('starts_on');
            $table->date('ends_on');
            $table->boolean('is_active')->default(false);
            $table->timestamps();
        });

        Schema::create('rooms', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('zone')->nullable();
            $table->unsignedSmallInteger('capacity');
            $table->decimal('area_m2', 8, 2)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('practicum_classes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained()->restrictOnDelete();
            $table->foreignId('academic_term_id')->constrained()->restrictOnDelete();
            $table->foreignId('lecturer_id')->constrained('users')->restrictOnDelete();
            $table->string('name', 50); // rombel, mis. "4A"
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('practicum_class_student', function (Blueprint $table) {
            $table->foreignId('practicum_class_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->primary(['practicum_class_id', 'user_id']);
        });

        // "groups" adalah kata khusus di MySQL 8, jadi dipakai nama practicum_groups.
        Schema::create('practicum_groups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('practicum_class_id')->constrained()->cascadeOnDelete();
            $table->string('name', 50);
            $table->timestamps();
            $table->unique(['practicum_class_id', 'name']);
        });

        Schema::create('practicum_group_user', function (Blueprint $table) {
            $table->foreignId('practicum_group_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->primary(['practicum_group_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('practicum_group_user');
        Schema::dropIfExists('practicum_groups');
        Schema::dropIfExists('practicum_class_student');
        Schema::dropIfExists('practicum_classes');
        Schema::dropIfExists('rooms');
        Schema::dropIfExists('academic_terms');
        Schema::dropIfExists('cpmks');
        Schema::dropIfExists('course_unit');
        Schema::dropIfExists('courses');
        Schema::dropIfExists('units');
    }
};
