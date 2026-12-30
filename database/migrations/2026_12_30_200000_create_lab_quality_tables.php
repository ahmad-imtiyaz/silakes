<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Mutu laboratorium (Langkah 28, docs/erd/22-mutu-lab.md): dokumen terkendali, 7 indikator Bab 9.1,
 * audit kelayakan Lampiran 1, RTL Lampiran 4, survei kepuasan. Data lab sungguhan (bukan ruang simulasi).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('controlled_documents', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('title', 200);
            $table->string('type', 30);
            $table->unsignedSmallInteger('revision')->default(0);
            $table->date('effective_on')->nullable();
            $table->date('review_on')->nullable();
            $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('is_required')->default(false)->index();
            $table->string('status', 20)->default('active');
            $table->string('file_path')->nullable();
            $table->string('file_name')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('controlled_document_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('controlled_document_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('revision');
            $table->date('effective_on');
            $table->string('file_path');
            $table->string('file_name');
            $table->text('change_note')->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('lab_indicators', function (Blueprint $table) {
            $table->id();
            $table->string('code', 10)->unique();
            $table->string('name', 200);
            $table->decimal('target_value', 8, 2);
            $table->string('unit_label', 10)->default('%');
            $table->string('target_text', 150);
            $table->string('source_text', 150);
            $table->unsignedTinyInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::create('lab_indicator_snapshots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lab_indicator_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_term_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('numerator')->nullable();
            $table->unsignedInteger('denominator')->nullable();
            $table->decimal('result', 8, 2)->nullable();
            $table->decimal('target_value', 8, 2);
            $table->string('outcome', 20);
            $table->json('details')->nullable();
            $table->foreignId('set_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('set_at');
            $table->timestamps();
            $table->unique(['lab_indicator_id', 'academic_term_id']);
        });

        Schema::create('lab_audits', function (Blueprint $table) {
            $table->id();
            $table->string('number', 20)->unique();
            $table->foreignId('academic_term_id')->constrained()->restrictOnDelete();
            $table->date('audited_on');
            $table->string('auditor_name', 150);
            $table->string('scope', 255)->nullable();
            $table->text('conclusion')->nullable();
            $table->string('status', 20)->default('draft');
            $table->dateTime('finalized_at')->nullable();
            $table->foreignId('finalized_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('lab_audit_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lab_audit_id')->constrained()->cascadeOnDelete();
            $table->char('aspect', 1);
            $table->unsignedTinyInteger('position');
            $table->string('item_text', 255);
            $table->string('status', 20)->nullable();
            $table->text('evidence')->nullable();
            $table->text('risk')->nullable();
            $table->text('recommendation')->nullable();
            $table->string('file_path')->nullable();
            $table->string('file_name')->nullable();
            $table->timestamps();
        });

        Schema::create('lab_action_plans', function (Blueprint $table) {
            $table->id();
            $table->string('number', 20)->unique();
            $table->foreignId('academic_term_id')->nullable()->constrained()->nullOnDelete();
            $table->string('source_type', 30);
            $table->unsignedBigInteger('source_id')->nullable();
            $table->string('source_label', 255)->nullable();
            $table->text('finding');
            $table->text('risk')->nullable();
            $table->text('corrective_action')->nullable();
            $table->foreignId('pic_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('due_on')->nullable();
            $table->string('status', 30)->default('open');
            $table->text('evidence')->nullable();
            $table->string('evidence_file_path')->nullable();
            $table->string('evidence_file_name')->nullable();
            $table->dateTime('completed_at')->nullable();
            $table->dateTime('verified_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('verify_note')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['source_type', 'source_id']);
        });

        Schema::create('lab_surveys', function (Blueprint $table) {
            $table->id();
            $table->string('title', 200);
            $table->foreignId('academic_term_id')->constrained()->restrictOnDelete();
            $table->string('audience', 20);
            $table->json('questions');
            $table->date('opens_on')->nullable();
            $table->date('closes_on')->nullable();
            $table->string('status', 20)->default('draft');
            $table->dateTime('closed_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('lab_survey_responses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lab_survey_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('respondent_role', 20);
            $table->json('answers');
            $table->dateTime('submitted_at');
            $table->timestamps();
            $table->unique(['lab_survey_id', 'user_id']);
        });

        Schema::table('maintenance_logs', function (Blueprint $table) {
            $table->date('due_on')->nullable()->after('performed_on');
        });
    }

    public function down(): void
    {
        Schema::table('maintenance_logs', function (Blueprint $table) {
            $table->dropColumn('due_on');
        });
        Schema::dropIfExists('lab_survey_responses');
        Schema::dropIfExists('lab_surveys');
        Schema::dropIfExists('lab_action_plans');
        Schema::dropIfExists('lab_audit_items');
        Schema::dropIfExists('lab_audits');
        Schema::dropIfExists('lab_indicator_snapshots');
        Schema::dropIfExists('lab_indicators');
        Schema::dropIfExists('controlled_document_revisions');
        Schema::dropIfExists('controlled_documents');
    }
};
