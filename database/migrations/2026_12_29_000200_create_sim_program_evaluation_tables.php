<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * U-06 lanjutan (docs/erd/14-u06-puskesmas.md, Langkah 18-4): lembar evaluasi per indikator + bulan
 * (target vs realisasi per desa, kendala, lokakarya mini) dan rencana tindak lanjut (RTL).
 * Laporan bulanan memakai tabel sim_reports (jenis program_coverage), tanpa tabel baru.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sim_program_evaluations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->string('evaluation_number', 20); // EVL-0001
            $table->foreignId('sim_program_indicator_id')->constrained()->restrictOnDelete();
            $table->date('period_start'); // tanggal 1 bulan yang dievaluasi
            $table->date('meeting_on')->nullable(); // tanggal lokakarya mini
            $table->text('meeting_notes')->nullable(); // hasil lokakarya mini
            $table->string('status', 10)->default('draft'); // draft | final
            $table->foreignId('prepared_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('preparer_sim_role', 30)->nullable();
            $table->foreignId('finalized_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('finalizer_sim_role', 30)->nullable();
            $table->dateTime('finalized_at')->nullable();
            $table->timestamps();
            $table->unique(['sim_workspace_id', 'evaluation_number'], 'sim_prog_eval_number_unique');
            $table->unique(['sim_workspace_id', 'sim_program_indicator_id', 'period_start'], 'sim_prog_eval_indicator_month_unique');
        });

        Schema::create('sim_program_evaluation_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_program_evaluation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_region_id')->constrained()->restrictOnDelete();
            $table->decimal('target_percent', 5, 2);
            $table->unsignedInteger('numerator')->nullable(); // dibekukan saat final
            $table->unsignedInteger('denominator')->nullable(); // dibekukan saat final
            $table->unsignedInteger('visits')->nullable(); // kunjungan dilayani, dibekukan saat final
            $table->decimal('coverage', 5, 1)->nullable(); // dibekukan saat final
            $table->text('constraints')->nullable(); // kendala
            $table->timestamps();
            $table->unique(['sim_program_evaluation_id', 'sim_region_id'], 'sim_prog_eval_lines_region_unique');
        });

        Schema::create('sim_follow_up_actions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->string('action_number', 20); // RTL-0001
            $table->foreignId('sim_program_evaluation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_region_id')->nullable()->constrained()->nullOnDelete();
            $table->text('problem'); // masalah
            $table->text('action'); // tindakan perbaikan
            $table->foreignId('pic_employee_id')->nullable()->constrained('sim_employees')->nullOnDelete();
            $table->date('due_on'); // tenggat
            $table->string('status', 15)->default('planned'); // planned | in_progress | done
            $table->text('status_note')->nullable();
            $table->date('done_on')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('creator_sim_role', 30)->nullable();
            $table->timestamps();
            $table->unique(['sim_workspace_id', 'action_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sim_follow_up_actions');
        Schema::dropIfExists('sim_program_evaluation_lines');
        Schema::dropIfExists('sim_program_evaluations');
    }
};
