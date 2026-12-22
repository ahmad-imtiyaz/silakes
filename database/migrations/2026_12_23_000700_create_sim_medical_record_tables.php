<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * U-02 Rekam Medis & Informasi Kesehatan (docs/erd/05-u02-rekam-medis.md):
 * berkas fisik, tracer, RME, adendum, kode latihan, kelengkapan, log akses, pelepasan data.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sim_record_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_patient_id')->unique()->constrained()->cascadeOnDelete(); // satu berkas per pasien
            $table->string('shelf_code', 30)->nullable();
            $table->string('status', 20)->default('active'); // active | inactive
            $table->dateTime('last_activity_at')->nullable();
            $table->timestamps();
        });

        Schema::create('sim_record_loans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_record_file_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_service_unit_id')->constrained()->restrictOnDelete(); // unit peminjam
            $table->string('borrower_name');
            $table->string('purpose')->nullable();
            $table->dateTime('out_at');
            $table->date('due_at');
            $table->dateTime('returned_at')->nullable(); // kosong = belum kembali
            $table->timestamps();
        });

        Schema::create('sim_medical_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_visit_id')->unique()->constrained()->cascadeOnDelete(); // satu RME per kunjungan
            $table->json('form')->nullable();
            $table->string('status', 20)->default('draft'); // draft | verified | final
            $table->unsignedInteger('version')->default(1);
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('verified_at')->nullable();
            $table->foreignId('finalized_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('finalized_at')->nullable();
            $table->timestamps();
        });

        Schema::create('sim_record_addenda', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_medical_record_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('version_number');
            $table->json('previous_form');
            $table->json('changes');
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('author_sim_role', 40);
            $table->text('reason'); // wajib
            $table->timestamps();
            $table->unique(['sim_medical_record_id', 'version_number']);
        });

        Schema::create('sim_record_codes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_medical_record_id')->constrained()->cascadeOnDelete();
            $table->foreignId('reference_code_id')->constrained()->restrictOnDelete();
            $table->string('kind', 20); // diagnosis | procedure
            $table->boolean('is_primary')->default(false);
            $table->foreignId('coded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('verification_status', 20)->default('pending'); // pending | verified | rejected
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['sim_medical_record_id', 'reference_code_id']);
        });

        Schema::create('sim_completeness_checks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_medical_record_id')->constrained()->cascadeOnDelete();
            $table->json('checklist');
            $table->boolean('is_complete')->default(false);
            $table->string('returned_to_sim_role', 40)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('checked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('checked_at');
            $table->timestamps();
        });

        Schema::create('sim_record_access_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_medical_record_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('sim_role', 40);
            $table->string('action', 20); // view | edit | print | export
            $table->boolean('was_allowed'); // percobaan yang ditolak juga dicatat
            $table->dateTime('accessed_at');
            $table->timestamps();
            $table->index(['sim_workspace_id', 'accessed_at']);
        });

        Schema::create('sim_release_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_medical_record_id')->constrained()->cascadeOnDelete();
            $table->string('requester_name'); // fiktif
            $table->string('purpose');
            $table->string('status', 20)->default('pending'); // pending | approved | rejected | released
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('released_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sim_release_requests');
        Schema::dropIfExists('sim_record_access_logs');
        Schema::dropIfExists('sim_completeness_checks');
        Schema::dropIfExists('sim_record_codes');
        Schema::dropIfExists('sim_record_addenda');
        Schema::dropIfExists('sim_medical_records');
        Schema::dropIfExists('sim_record_loans');
        Schema::dropIfExists('sim_record_files');
    }
};
