<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Skenario, sesi praktikum, workspace (sandbox), peran simulasi, arsip,
 * pengumpulan, dan nilai (docs/erd/02-skenario-sesi-nilai.md).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scenarios', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('course_id')->constrained()->restrictOnDelete();
            $table->foreignId('sim_dataset_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('rubric_id')->nullable()->constrained()->nullOnDelete(); // salinan rubrik
            $table->string('title');
            $table->text('objective')->nullable();
            $table->longText('briefing')->nullable();
            $table->string('mode', 20)->default('group'); // individual | group
            $table->string('type', 20)->default('practicum'); // practicum | exam
            $table->string('facility_type', 20)->default('hospital'); // hospital | puskesmas | both
            $table->unsignedSmallInteger('duration_minutes')->default(100);
            $table->string('status', 20)->default('draft'); // draft | published
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('scenario_unit', function (Blueprint $table) {
            $table->foreignId('scenario_id')->constrained()->cascadeOnDelete();
            $table->foreignId('unit_id')->constrained()->cascadeOnDelete();
            $table->primary(['scenario_id', 'unit_id']);
        });

        Schema::create('cpmk_scenario', function (Blueprint $table) {
            $table->foreignId('cpmk_id')->constrained()->cascadeOnDelete();
            $table->foreignId('scenario_id')->constrained()->cascadeOnDelete();
            $table->primary(['cpmk_id', 'scenario_id']);
        });

        Schema::create('scenario_steps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('scenario_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position');
            $table->text('instruction');
            $table->string('required_sim_role', 40)->nullable();
            $table->string('auto_check_key', 60)->nullable();
            $table->timestamps();
        });

        Schema::create('scenario_role_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('scenario_id')->constrained()->cascadeOnDelete();
            $table->string('sim_role', 40);
            $table->string('notes')->nullable();
            $table->timestamps();
            $table->unique(['scenario_id', 'sim_role']);
        });

        Schema::create('scenario_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('scenario_id')->constrained()->cascadeOnDelete();
            $table->string('file_path');
            $table->string('original_name');
            $table->timestamps();
        });

        Schema::create('practicum_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('scenario_id')->constrained()->restrictOnDelete();
            $table->foreignId('practicum_class_id')->constrained()->restrictOnDelete();
            $table->foreignId('room_id')->nullable()->constrained()->nullOnDelete();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->string('status', 20)->default('planned'); // planned | ready | running | closed | evaluated
            $table->string('attendance_code', 12)->nullable();
            $table->timestamps();
            $table->index(['status', 'starts_at']);
        });

        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('practicum_session_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->dateTime('checked_in_at');
            $table->string('method', 10)->default('code'); // code | qr | manual
            $table->timestamps();
            $table->unique(['practicum_session_id', 'user_id']);
        });

        Schema::create('sim_workspaces', function (Blueprint $table) {
            $table->id();
            $table->foreignId('practicum_session_id')->constrained()->cascadeOnDelete();
            $table->morphs('owner'); // owner_type (user | group) + owner_id
            $table->dateTime('seeded_at')->nullable();
            $table->unsignedInteger('reset_count')->default(0);
            $table->timestamps();
            $table->unique(['practicum_session_id', 'owner_type', 'owner_id']);
        });

        Schema::create('sim_role_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('sim_role', 40);
            $table->timestamps();
            $table->unique(['sim_workspace_id', 'user_id', 'sim_role']);
        });

        Schema::create('sim_workspace_archives', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('reset_number');
            $table->string('snapshot_path');
            $table->text('reason')->nullable();
            $table->foreignId('archived_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('status', 20)->default('in_progress'); // in_progress | submitted | graded
            $table->dateTime('submitted_at')->nullable();
            $table->text('reflection')->nullable();
            $table->decimal('final_score', 5, 2)->nullable();
            $table->text('feedback')->nullable();
            $table->foreignId('graded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('graded_at')->nullable();
            $table->timestamps();
        });

        Schema::create('step_progress', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('scenario_step_id')->constrained()->cascadeOnDelete();
            $table->dateTime('done_at');
            $table->foreignId('done_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['sim_workspace_id', 'scenario_step_id']);
        });

        Schema::create('assessment_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('submission_id')->constrained()->cascadeOnDelete();
            $table->foreignId('rubric_criterion_id')->constrained('rubric_criteria')->cascadeOnDelete();
            $table->unsignedTinyInteger('score');
            $table->timestamps();
            $table->unique(['submission_id', 'rubric_criterion_id']);
        });

        Schema::create('member_score_adjustments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('submission_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->decimal('adjusted_score', 5, 2);
            $table->text('reason');
            $table->timestamps();
            $table->unique(['submission_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('member_score_adjustments');
        Schema::dropIfExists('assessment_scores');
        Schema::dropIfExists('step_progress');
        Schema::dropIfExists('submissions');
        Schema::dropIfExists('sim_workspace_archives');
        Schema::dropIfExists('sim_role_assignments');
        Schema::dropIfExists('sim_workspaces');
        Schema::dropIfExists('attendances');
        Schema::dropIfExists('practicum_sessions');
        Schema::dropIfExists('scenario_attachments');
        Schema::dropIfExists('scenario_role_templates');
        Schema::dropIfExists('scenario_steps');
        Schema::dropIfExists('cpmk_scenario');
        Schema::dropIfExists('scenario_unit');
        Schema::dropIfExists('scenarios');
    }
};
