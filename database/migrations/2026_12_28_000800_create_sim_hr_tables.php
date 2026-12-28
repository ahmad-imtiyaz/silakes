<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * U-05A Manajemen SDM, bagian inti (langkah 17-2): pegawai ditautkan ke pusat biaya + tarif lembur
 * fiktif, register dokumen pegawai (STR, SIP, dll.), uraian jabatan berversi (UJ-), dan lembar
 * analisis beban kerja pola ABK Kes (ABK-) beserta kegiatannya. Rancangan: docs/erd/13-u05a-sdm.md.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sim_employees', function (Blueprint $table) {
            $table->foreignId('sim_cost_center_id')->nullable()->after('sim_service_unit_id')->constrained()->nullOnDelete();
            $table->decimal('overtime_rate', 15, 2)->nullable()->after('is_active'); // tarif lembur per jam (fiktif)
        });

        Schema::create('sim_employee_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_employee_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20); // contract | diploma | certificate | str | sip | other_permit
            $table->string('name'); // mis. "Sertifikat BTCLS"
            $table->string('number', 100);
            $table->date('issued_on');
            $table->date('expires_on')->nullable(); // kosong = tanpa tanggal akhir
            $table->string('verification_status', 20); // pending | verified | rejected
            $table->text('notes')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('verified_at')->nullable();
            $table->text('verification_note')->nullable();
            $table->timestamps();
            $table->index(['sim_employee_id', 'type']);
        });

        Schema::create('sim_job_descriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->string('job_number', 20);
            $table->string('position', 150); // nama jabatan
            $table->foreignId('sim_service_unit_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedSmallInteger('version');
            $table->text('purpose'); // tujuan jabatan
            $table->json('duties'); // tugas
            $table->json('responsibilities'); // tanggung jawab
            $table->json('outputs'); // hasil kerja
            $table->json('competencies'); // kompetensi
            $table->json('qualifications'); // kualifikasi
            $table->date('effective_from'); // tanggal berlaku
            $table->string('status', 20); // draft | submitted | approved | rejected
            $table->foreignId('prepared_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('preparer_sim_role', 30)->nullable();
            $table->dateTime('submitted_at')->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('decider_sim_role', 30)->nullable();
            $table->dateTime('decided_at')->nullable();
            $table->text('decision_note')->nullable();
            $table->timestamps();
            $table->unique(['sim_workspace_id', 'job_number'], 'sim_job_desc_ws_number_unique');
        });

        Schema::create('sim_workload_analyses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->string('analysis_number', 20);
            $table->foreignId('sim_service_unit_id')->constrained()->restrictOnDelete();
            $table->string('profession', 60);
            $table->unsignedSmallInteger('year');
            $table->unsignedSmallInteger('working_days'); // hari kerja setahun
            $table->unsignedSmallInteger('annual_leave_days');
            $table->unsignedSmallInteger('holiday_days');
            $table->unsignedSmallInteger('training_days');
            $table->unsignedSmallInteger('other_absence_days');
            $table->decimal('effective_hours_per_day', 4, 2); // jam kerja efektif per hari
            $table->decimal('required_staff', 8, 2)->nullable(); // dibekukan saat final
            $table->unsignedSmallInteger('available_staff')->nullable(); // dibekukan saat final
            $table->smallInteger('proposed_change')->nullable(); // usulan tenaga: + tambah, − kurangi
            $table->text('proposal_note')->nullable();
            $table->text('notes')->nullable();
            $table->string('status', 20); // draft | final
            $table->foreignId('prepared_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('preparer_sim_role', 30)->nullable();
            $table->foreignId('finalized_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('finalized_at')->nullable();
            $table->timestamps();
            $table->unique(['sim_workspace_id', 'analysis_number'], 'sim_workload_ws_number_unique');
        });

        Schema::create('sim_workload_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_workload_analysis_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 20); // main (kegiatan pokok) | support (tugas penunjang)
            $table->string('name');
            $table->decimal('volume', 12, 2); // volume / frekuensi setahun
            $table->string('output_unit', 40)->nullable(); // satuan hasil: berkas, kali
            $table->decimal('minutes_per_unit', 10, 2); // norma waktu (menit)
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sim_workload_activities');
        Schema::dropIfExists('sim_workload_analyses');
        Schema::dropIfExists('sim_job_descriptions');
        Schema::dropIfExists('sim_employee_documents');

        Schema::table('sim_employees', function (Blueprint $table) {
            $table->dropConstrainedForeignId('sim_cost_center_id');
            $table->dropColumn('overtime_rate');
        });
    }
};
