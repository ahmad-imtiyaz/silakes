<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * U-04 bagian keselamatan pasien & perbaikan (langkah 27-4): insiden + RCA, audit mutu internal
 * (kriteria, sampel, hasil, temuan), register risiko, FMEA, dan tindak lanjut perbaikan dari semua
 * sumber. Rancangan: docs/erd/21-u04-mutu.md.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sim_incidents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->string('incident_number', 20); // INS-0001
            $table->string('case_code', 30); // kode kasus latihan, mis. KASUS-U04-01 (bukan nama pasien)
            $table->foreignId('sim_patient_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('sim_quality_unit_id')->constrained()->restrictOnDelete(); // lokasi kejadian
            $table->dateTime('occurred_at');
            $table->dateTime('reported_at');
            $table->dateTime('review_due_at'); // 2 × 24 jam sejak dilaporkan (MUT-01)
            $table->string('reported_type', 20); // jenis menurut pelapor
            $table->string('incident_type', 20); // jenis setelah telaah
            $table->text('chronology');
            $table->text('immediate_action');
            $table->foreignId('reporter_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('reporter_sim_role', 30)->nullable();
            $table->string('reporter_label', 100)->nullable(); // riwayat paket: "Perawat IGD (fiktif)"
            $table->string('status', 20); // reported | investigating | closed
            $table->unsignedTinyInteger('impact')->nullable();
            $table->unsignedTinyInteger('probability')->nullable();
            $table->string('grade', 10)->nullable(); // blue | green | yellow | red
            $table->string('investigation', 10)->nullable(); // simple | rca
            $table->text('review_note')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('reviewer_sim_role', 30)->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('simple_findings')->nullable(); // hasil investigasi sederhana
            $table->text('closing_note')->nullable();
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('closed_at')->nullable();
            $table->boolean('is_history')->default(false);
            $table->timestamps();
            $table->unique(['sim_workspace_id', 'incident_number']);
        });

        Schema::create('sim_rca_sheets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->string('rca_number', 20); // RCA-0001
            $table->foreignId('sim_incident_id')->unique()->constrained()->cascadeOnDelete();
            $table->text('team')->nullable();
            $table->json('timeline')->nullable(); // [{time, event}]
            $table->json('causes')->nullable(); // [{category, description, evidence}]
            $table->json('whys')->nullable(); // analisis "mengapa" bertingkat
            $table->text('root_cause')->nullable();
            $table->text('recommendation')->nullable();
            $table->string('status', 10); // draft | final
            $table->foreignId('finalized_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('finalizer_sim_role', 30)->nullable();
            $table->timestamp('finalized_at')->nullable();
            $table->timestamps();
            $table->unique(['sim_workspace_id', 'rca_number']);
        });

        Schema::create('sim_audits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->string('audit_number', 20); // AUD-0001
            $table->string('title');
            $table->foreignId('sim_quality_unit_id')->nullable()->constrained()->nullOnDelete(); // unit yang diaudit
            $table->text('scope');
            $table->date('scheduled_on');
            $table->text('sample_note')->nullable(); // cara memilih sampel
            $table->string('status', 20); // planned | in_progress | reported | closed
            $table->text('conclusion')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('creator_sim_role', 30)->nullable();
            $table->foreignId('reported_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reported_at')->nullable();
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('closed_at')->nullable();
            $table->boolean('is_history')->default(false);
            $table->timestamps();
            $table->unique(['sim_workspace_id', 'audit_number']);
        });

        Schema::create('sim_audit_criteria', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_audit_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position');
            $table->text('criterion');
            $table->string('reference', 150)->nullable();
            $table->timestamps();
        });

        Schema::create('sim_audit_samples', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_audit_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position');
            $table->string('label', 150);
            $table->foreignId('sim_visit_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('sim_audit_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_audit_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_audit_criterion_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_audit_sample_id')->constrained()->cascadeOnDelete();
            $table->string('result', 20); // conforming | nonconforming | not_applicable
            $table->text('evidence')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['sim_audit_criterion_id', 'sim_audit_sample_id'], 'sim_audit_results_unique');
        });

        Schema::create('sim_audit_findings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_audit_id')->constrained()->cascadeOnDelete();
            $table->string('finding_number', 20); // TMU-0001
            $table->foreignId('sim_audit_criterion_id')->nullable()->constrained()->nullOnDelete();
            $table->string('category', 20); // major | minor | observation
            $table->text('description');
            $table->text('recommendation');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('creator_sim_role', 30)->nullable();
            $table->timestamps();
            $table->unique(['sim_workspace_id', 'finding_number']);
        });

        Schema::create('sim_risks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->string('risk_number', 20); // RSK-0001
            $table->foreignId('sim_quality_unit_id')->nullable()->constrained()->nullOnDelete();
            $table->string('process', 200);
            $table->text('risk');
            $table->text('cause');
            $table->text('impact_text');
            $table->text('existing_controls')->nullable();
            $table->unsignedTinyInteger('likelihood');
            $table->unsignedTinyInteger('impact');
            $table->unsignedTinyInteger('score');
            $table->string('level', 20);
            $table->unsignedTinyInteger('residual_likelihood')->nullable();
            $table->unsignedTinyInteger('residual_impact')->nullable();
            $table->unsignedTinyInteger('residual_score')->nullable();
            $table->string('residual_level', 20)->nullable();
            $table->string('residual_status', 20)->nullable(); // estimated | assessed
            $table->text('residual_note')->nullable();
            $table->foreignId('owner_employee_id')->nullable()->constrained('sim_employees')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('creator_sim_role', 30)->nullable();
            $table->boolean('is_history')->default(false);
            $table->timestamps();
            $table->unique(['sim_workspace_id', 'risk_number']);
        });

        Schema::create('sim_fmea_sheets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->string('fmea_number', 20); // FMEA-0001
            $table->string('process', 200);
            $table->text('scope')->nullable();
            $table->text('team')->nullable();
            $table->json('steps'); // langkah proses
            $table->date('change_effective_on')->nullable(); // rencana perubahan alur mulai berlaku
            $table->string('case_key', 30)->nullable(); // kasus latihan asal
            $table->string('status', 10); // draft | final
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('creator_sim_role', 30)->nullable();
            $table->foreignId('finalized_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('finalized_at')->nullable();
            $table->timestamps();
            $table->unique(['sim_workspace_id', 'fmea_number']);
        });

        Schema::create('sim_fmea_modes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_fmea_sheet_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position');
            $table->string('process_step', 200);
            $table->text('failure_mode');
            $table->text('effect');
            $table->text('cause');
            $table->text('controls')->nullable();
            $table->unsignedTinyInteger('severity');
            $table->unsignedTinyInteger('occurrence');
            $table->unsignedTinyInteger('detection');
            $table->unsignedSmallInteger('rpn');
            $table->unsignedTinyInteger('after_severity')->nullable();
            $table->unsignedTinyInteger('after_occurrence')->nullable();
            $table->unsignedTinyInteger('after_detection')->nullable();
            $table->unsignedSmallInteger('after_rpn')->nullable();
            $table->timestamps();
        });

        Schema::create('sim_quality_actions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->string('action_number', 20); // TLP-0001
            $table->string('source_type', 20); // measurement | incident | rca | finding | risk | fmea_mode | manual
            $table->unsignedBigInteger('source_id')->nullable();
            $table->string('source_label', 150)->nullable(); // nomor/uraian sumber saat dibuat
            $table->string('kind', 20); // corrective | preventive
            $table->string('title', 200);
            $table->text('description')->nullable();
            $table->foreignId('sim_quality_unit_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('pic_employee_id')->nullable()->constrained('sim_employees')->nullOnDelete();
            $table->date('due_on');
            $table->date('original_due_on'); // tenggat awal (MUT-02)
            $table->string('status', 30); // open | awaiting_verification | closed
            $table->text('evidence')->nullable();
            $table->string('evidence_doc_number', 100)->nullable();
            $table->foreignId('evidence_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('evidence_sim_role', 30)->nullable();
            $table->timestamp('evidence_at')->nullable();
            $table->timestamp('completed_at')->nullable(); // bukti pelaksanaan pertama (tidak terhapus bila tidak efektif)
            $table->text('effectiveness_note')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('verifier_sim_role', 30)->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->date('closed_on')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('creator_sim_role', 30)->nullable();
            $table->boolean('is_history')->default(false);
            $table->timestamps();
            $table->unique(['sim_workspace_id', 'action_number']);
            $table->index(['sim_workspace_id', 'source_type', 'source_id'], 'sim_qa_source_index');
        });

        Schema::create('sim_quality_action_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_quality_action_id')->constrained()->cascadeOnDelete();
            $table->string('event', 20); // created | evidence | ineffective | effective
            $table->text('note')->nullable();
            $table->date('previous_due_on')->nullable();
            $table->date('new_due_on')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('sim_role', 30)->nullable();
            $table->dateTime('occurred_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sim_quality_action_events');
        Schema::dropIfExists('sim_quality_actions');
        Schema::dropIfExists('sim_fmea_modes');
        Schema::dropIfExists('sim_fmea_sheets');
        Schema::dropIfExists('sim_risks');
        Schema::dropIfExists('sim_audit_findings');
        Schema::dropIfExists('sim_audit_results');
        Schema::dropIfExists('sim_audit_samples');
        Schema::dropIfExists('sim_audit_criteria');
        Schema::dropIfExists('sim_audits');
        Schema::dropIfExists('sim_rca_sheets');
        Schema::dropIfExists('sim_incidents');
    }
};
