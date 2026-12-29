<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * U-05A pengembangan bagian kedua (langkah 23-4): kredensial (KRD- + rincian kewenangan, SPK berlaku 3 tahun),
 * penilaian kinerja (PKP- + sasaran), mutasi pegawai (MPG-), dan akhir masa kerja (AMK-, daftar periksa keluar,
 * surat keterangan kerja SKK-). Rancangan: docs/erd/19-u05a-pengembangan.md.
 *
 * Penugasan jadwal yang dilepas karena mutasi atau akhir masa kerja menyimpan penyebabnya (pola cuti), jadi
 * tabel mutasi & akhir masa kerja ditaruh sebelum sim_shifts di SimTables (urutan pulih cadangan).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sim_credentials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->string('credential_number', 20);
            $table->foreignId('sim_employee_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 20); // initial | recredential
            $table->string('status', 20); // draft | submitted | recommended | returned | established | rejected | superseded
            $table->json('checks')->nullable(); // KR-1, KR-2 dibekukan saat diajukan
            $table->string('spk_number', 20)->nullable();
            $table->date('valid_from')->nullable();
            $table->date('valid_until')->nullable();
            $table->date('superseded_on')->nullable(); // SPK baru (rekredensial) berlaku mulai tanggal ini
            $table->boolean('is_history')->default(false); // SPK pegawai lama dari paket
            $table->foreignId('prepared_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('preparer_sim_role', 30)->nullable();
            $table->dateTime('submitted_at')->nullable();
            $table->foreignId('recommended_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('recommender_sim_role', 30)->nullable();
            $table->dateTime('recommended_at')->nullable();
            $table->text('recommendation_note')->nullable(); // catatan rekomendasi atau alasan pengembalian
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('decider_sim_role', 30)->nullable();
            $table->dateTime('decided_at')->nullable();
            $table->text('decision_note')->nullable();
            $table->timestamps();
            $table->unique(['sim_workspace_id', 'credential_number'], 'sim_cred_ws_number_unique');
        });

        Schema::create('sim_credential_privileges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_credential_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('position');
            $table->string('privilege'); // teks fiktif dari paket
            $table->string('recommendation', 20)->nullable(); // independent | supervised | not_granted
            $table->text('note')->nullable();
            $table->timestamps();
        });

        Schema::create('sim_performance_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->string('review_number', 20);
            $table->foreignId('sim_employee_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_job_description_id')->nullable()->constrained()->nullOnDelete();
            $table->date('period_start');
            $table->date('period_end');
            $table->json('components')->nullable(); // S, H, L, D + bobot efektif; dibekukan saat diajukan
            $table->decimal('score', 5, 2)->nullable();
            $table->string('rating', 20)->nullable(); // very_good | good | fair | poor
            $table->string('status', 20); // draft | submitted | responded | finalized | returned
            $table->json('development_plan')->nullable(); // judul pelatihan → kebutuhan P-2
            $table->string('employee_response', 20)->nullable(); // agree | object
            $table->text('response_note')->nullable();
            $table->foreignId('responded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('responder_sim_role', 30)->nullable();
            $table->dateTime('responded_at')->nullable();
            $table->foreignId('prepared_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('preparer_sim_role', 30)->nullable();
            $table->dateTime('submitted_at')->nullable();
            $table->foreignId('finalized_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('finalizer_sim_role', 30)->nullable();
            $table->dateTime('finalized_at')->nullable();
            $table->text('decision_note')->nullable(); // catatan penetapan atau alasan pengembalian
            $table->timestamps();
            $table->unique(['sim_workspace_id', 'review_number'], 'sim_perf_ws_number_unique');
        });

        Schema::create('sim_performance_goals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_performance_review_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('position');
            $table->string('description', 500);
            $table->string('output_unit', 50)->nullable();
            $table->decimal('target', 12, 2);
            $table->decimal('actual', 12, 2)->nullable();
            $table->boolean('from_job_description')->default(false);
            $table->timestamps();
        });

        Schema::create('sim_employee_transfers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->string('transfer_number', 20);
            $table->foreignId('sim_employee_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 20); // rotation | promotion | adjustment
            $table->foreignId('from_unit_id')->nullable()->constrained('sim_service_units')->nullOnDelete();
            $table->string('from_position', 100);
            $table->foreignId('from_cost_center_id')->nullable()->constrained('sim_cost_centers')->nullOnDelete();
            $table->foreignId('to_unit_id')->nullable()->constrained('sim_service_units')->nullOnDelete();
            $table->string('to_position', 100);
            $table->foreignId('to_cost_center_id')->nullable()->constrained('sim_cost_centers')->nullOnDelete();
            $table->date('effective_on');
            $table->text('reason');
            $table->string('status', 20); // draft | submitted | established | rejected | applied
            $table->unsignedSmallInteger('released_shifts')->default(0);
            $table->foreignId('prepared_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('preparer_sim_role', 30)->nullable();
            $table->dateTime('submitted_at')->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('decider_sim_role', 30)->nullable();
            $table->dateTime('decided_at')->nullable();
            $table->text('decision_note')->nullable();
            $table->dateTime('applied_at')->nullable();
            $table->timestamps();
            $table->unique(['sim_workspace_id', 'transfer_number'], 'sim_transfer_ws_number_unique');
        });

        Schema::create('sim_employment_endings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->string('ending_number', 20);
            $table->foreignId('sim_employee_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 20); // resignation | retirement | contract_end | death | dismissal
            $table->date('notified_on');
            $table->date('last_working_day');
            $table->text('reason');
            $table->string('status', 20); // submitted | established | rejected | completed
            $table->json('checklist')->nullable(); // butir daftar periksa keluar + siapa/kapan
            $table->foreignId('handover_employee_id')->nullable()->constrained('sim_employees')->nullOnDelete();
            $table->decimal('leave_balance_days', 5, 1)->nullable(); // sisa cuti tahunan, dibekukan
            $table->string('certificate_number', 20)->nullable(); // SKK-
            $table->unsignedSmallInteger('released_shifts')->default(0);
            $table->unsignedSmallInteger('cancelled_leaves')->default(0);
            $table->dateTime('applied_at')->nullable(); // pegawai dinonaktifkan
            $table->foreignId('prepared_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('preparer_sim_role', 30)->nullable();
            $table->dateTime('submitted_at')->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('decider_sim_role', 30)->nullable();
            $table->dateTime('decided_at')->nullable();
            $table->text('decision_note')->nullable();
            $table->foreignId('completed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('completed_at')->nullable();
            $table->timestamps();
            $table->unique(['sim_workspace_id', 'ending_number'], 'sim_ending_ws_number_unique');
        });

        Schema::table('sim_shifts', function (Blueprint $table) {
            $table->foreignId('sim_employee_transfer_id')->nullable()->after('sim_leave_request_id')->constrained()->nullOnDelete();
            $table->foreignId('sim_employment_ending_id')->nullable()->after('sim_employee_transfer_id')->constrained()->nullOnDelete();
        });

        Schema::table('sim_employees', function (Blueprint $table) {
            $table->date('ended_on')->nullable()->after('is_active');
            $table->string('end_reason', 100)->nullable()->after('ended_on');
        });

        Schema::table('sim_leave_requests', function (Blueprint $table) {
            $table->text('cancel_note')->nullable()->after('decision_note');
        });
    }

    public function down(): void
    {
        Schema::table('sim_leave_requests', function (Blueprint $table) {
            $table->dropColumn('cancel_note');
        });

        Schema::table('sim_employees', function (Blueprint $table) {
            $table->dropColumn(['ended_on', 'end_reason']);
        });

        Schema::table('sim_shifts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('sim_employment_ending_id');
            $table->dropConstrainedForeignId('sim_employee_transfer_id');
        });

        Schema::dropIfExists('sim_employment_endings');
        Schema::dropIfExists('sim_employee_transfers');
        Schema::dropIfExists('sim_performance_goals');
        Schema::dropIfExists('sim_performance_reviews');
        Schema::dropIfExists('sim_credential_privileges');
        Schema::dropIfExists('sim_credentials');
    }
};
