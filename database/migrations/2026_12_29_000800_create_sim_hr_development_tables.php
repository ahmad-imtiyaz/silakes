<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * U-05A pengembangan bagian pertama (langkah 23-2): rekrutmen (permintaan tenaga PTK- + lamaran fiktif
 * PLM- dari paket), orientasi pegawai baru (ORT- + kegiatan), dan pelatihan (PLT- + peserta, sertifikat
 * lulus masuk register dokumen). Rancangan: docs/erd/19-u05a-pengembangan.md.
 *
 * Rujukan antartabel memakai nullOnDelete supaya reset workspace (hapus massal per workspace) tidak
 * tersangkut urutan baris. Asal rekrutmen pegawai dibaca dari sim_applicants.sim_employee_id (tanpa kolom
 * balik di sim_employees, agar tidak ada rujukan melingkar).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sim_staff_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->string('request_number', 20);
            $table->foreignId('sim_service_unit_id')->constrained()->cascadeOnDelete();
            $table->string('profession', 60);
            $table->string('position', 100);
            $table->foreignId('sim_job_description_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('sim_workload_analysis_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedSmallInteger('quantity');
            $table->text('reason');
            $table->json('requirements'); // education_level, education_fields, str_required, min_experience_years
            $table->decimal('test_weight', 5, 2);
            $table->decimal('interview_weight', 5, 2);
            $table->decimal('pass_score', 5, 2);
            $table->string('status', 30); // draft | submitted | open | rejected | result_submitted | completed | cancelled
            $table->date('start_work_on')->nullable();
            $table->foreignId('prepared_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('preparer_sim_role', 30)->nullable();
            $table->dateTime('submitted_at')->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('decider_sim_role', 30)->nullable();
            $table->dateTime('decided_at')->nullable();
            $table->text('decision_note')->nullable();
            $table->dateTime('opened_at')->nullable();
            $table->foreignId('result_submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('result_submitted_at')->nullable();
            $table->foreignId('result_decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('result_decider_sim_role', 30)->nullable();
            $table->dateTime('result_decided_at')->nullable();
            $table->text('result_note')->nullable();
            $table->timestamps();
            $table->unique(['sim_workspace_id', 'request_number'], 'sim_staff_req_ws_number_unique');
        });

        Schema::create('sim_applicants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_staff_request_id')->constrained()->cascadeOnDelete();
            $table->string('applicant_code', 20); // dari paket, mis. PLM-0001
            $table->string('name');
            $table->string('sex', 1)->nullable();
            $table->string('education_level', 10); // sma | d3 | d4 | s1 | s2
            $table->string('education_field', 100);
            $table->string('str_profession', 60)->nullable(); // kosong = belum punya STR
            $table->string('str_number', 100)->nullable();
            $table->unsignedTinyInteger('experience_years')->default(0);
            $table->text('profile_note')->nullable();
            $table->decimal('test_score', 5, 2); // hasil tes tertulis tiruan dari paket
            $table->text('interview_brief')->nullable(); // catatan wawancara fiktif untuk Kepala Unit
            $table->date('applied_on');
            $table->string('admin_status', 20); // pending | passed | failed
            $table->json('admin_checks')->nullable(); // pencocokan syarat saat diputuskan (dibekukan)
            $table->text('admin_note')->nullable();
            $table->foreignId('screened_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('screened_at')->nullable();
            $table->decimal('interview_score', 5, 2)->nullable();
            $table->text('interview_note')->nullable();
            $table->foreignId('interviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('interviewed_at')->nullable();
            $table->decimal('final_score', 5, 2)->nullable(); // dibekukan saat hasil diajukan
            $table->unsignedSmallInteger('rank')->nullable();
            $table->string('decision', 20)->nullable(); // accepted | reserve | not_accepted
            $table->foreignId('sim_employee_id')->nullable()->constrained()->nullOnDelete(); // pegawai baru
            $table->timestamps();
            $table->unique(['sim_staff_request_id', 'applicant_code'], 'sim_applicants_req_code_unique');
        });

        Schema::create('sim_orientations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->string('orientation_number', 20);
            $table->foreignId('sim_employee_id')->constrained()->cascadeOnDelete();
            $table->foreignId('mentor_employee_id')->nullable()->constrained('sim_employees')->nullOnDelete();
            $table->date('starts_on');
            $table->date('planned_end_on');
            $table->string('status', 20); // in_progress | completed
            $table->unsignedTinyInteger('extension_count')->default(0);
            $table->text('evaluation_note')->nullable();
            $table->foreignId('completed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('completer_sim_role', 30)->nullable();
            $table->dateTime('completed_at')->nullable();
            $table->timestamps();
            $table->unique(['sim_workspace_id', 'orientation_number'], 'sim_orient_ws_number_unique');
        });

        Schema::create('sim_orientation_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_orientation_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('position');
            $table->string('category', 20); // general | unit
            $table->string('title');
            $table->text('description')->nullable();
            $table->dateTime('done_at')->nullable();
            $table->foreignId('done_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('doer_sim_role', 30)->nullable();
            $table->text('note')->nullable();
            $table->timestamps();
        });

        Schema::create('sim_trainings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->string('training_number', 20); // PLT-0001, riwayat paket PLT-H01
            $table->string('title');
            $table->string('kind', 20); // internal | external
            $table->string('organizer', 150);
            $table->date('starts_on');
            $table->date('ends_on');
            $table->decimal('hours', 5, 1); // jam pelajaran (JPL)
            $table->string('certificate_name', 150)->nullable();
            $table->unsignedTinyInteger('certificate_valid_years')->nullable();
            $table->decimal('cost', 15, 2)->nullable(); // keterangan, belum menjadi belanja
            $table->text('notes')->nullable();
            $table->string('status', 20); // draft | submitted | approved | rejected | completed | cancelled
            $table->boolean('is_history')->default(false);
            $table->foreignId('prepared_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('preparer_sim_role', 30)->nullable();
            $table->dateTime('submitted_at')->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('decider_sim_role', 30)->nullable();
            $table->dateTime('decided_at')->nullable();
            $table->text('decision_note')->nullable();
            $table->foreignId('completed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('completer_sim_role', 30)->nullable();
            $table->dateTime('completed_at')->nullable();
            $table->timestamps();
            $table->unique(['sim_workspace_id', 'training_number'], 'sim_trainings_ws_number_unique');
        });

        Schema::create('sim_training_participants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_training_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_employee_id')->constrained()->cascadeOnDelete();
            $table->string('need_source', 20); // competency (P-1) | development (P-2) | other
            $table->text('note')->nullable(); // alasan peserta di luar daftar kebutuhan
            $table->string('result', 20); // pending | passed | failed | absent
            $table->text('result_note')->nullable();
            $table->foreignId('sim_employee_document_id')->nullable()->constrained()->nullOnDelete(); // sertifikat
            $table->timestamps();
            $table->unique(['sim_training_id', 'sim_employee_id'], 'sim_training_part_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sim_training_participants');
        Schema::dropIfExists('sim_trainings');
        Schema::dropIfExists('sim_orientation_items');
        Schema::dropIfExists('sim_orientations');
        Schema::dropIfExists('sim_applicants');
        Schema::dropIfExists('sim_staff_requests');
    }
};
