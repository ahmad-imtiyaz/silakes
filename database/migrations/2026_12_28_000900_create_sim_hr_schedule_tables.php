<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * U-05A Manajemen SDM, bagian lanjutan (langkah 17-4): jenis shift & kebutuhan shift per unit,
 * jadwal dinas (penugasan + pengganti), cuti (CT-), kehadiran (presensi tiruan + koreksi), lembur (LB-),
 * dan rekap lembur yang diteruskan ke keuangan (RLB-). Rancangan: docs/erd/13-u05a-sdm.md.
 *
 * Rujukan antarbaris memakai nullOnDelete supaya reset workspace (hapus massal per workspace) tidak
 * tersangkut urutan baris yang saling merujuk (mis. penugasan pengganti → penugasan yang digantikan).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sim_shift_types', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->string('code', 10); // P | S | M
            $table->string('name', 40);
            $table->time('starts_at');
            $table->time('ends_at'); // lebih kecil dari starts_at = lewat tengah malam
            $table->unsignedTinyInteger('position')->default(0);
            $table->timestamps();
            $table->unique(['sim_workspace_id', 'code'], 'sim_shift_types_ws_code_unique');
        });

        Schema::create('sim_shift_requirements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_service_unit_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_shift_type_id')->constrained()->cascadeOnDelete();
            $table->string('profession', 60);
            $table->unsignedTinyInteger('required_count');
            $table->string('competency', 100)->nullable(); // mis. "BTCLS" (dicari di nama sertifikat)
            $table->timestamps();
        });

        Schema::create('sim_leave_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->string('leave_number', 20);
            $table->foreignId('sim_employee_id')->constrained()->cascadeOnDelete();
            $table->string('leave_type', 20); // annual | sick | important
            $table->date('start_date');
            $table->date('end_date');
            $table->unsignedSmallInteger('days'); // hari kalender (penyederhanaan latihan)
            $table->text('reason');
            $table->string('status', 20); // submitted | approved | rejected
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('requester_sim_role', 30)->nullable();
            $table->dateTime('requested_at')->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('decider_sim_role', 30)->nullable();
            $table->dateTime('decided_at')->nullable();
            $table->text('decision_note')->nullable();
            $table->timestamps();
            $table->unique(['sim_workspace_id', 'leave_number'], 'sim_leave_ws_number_unique');
            $table->index(['sim_employee_id', 'start_date']);
        });

        Schema::create('sim_shifts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_service_unit_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_employee_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_shift_type_id')->constrained()->cascadeOnDelete();
            $table->date('shift_date');
            $table->string('status', 30); // assigned | needs_replacement | replaced
            $table->foreignId('replaces_shift_id')->nullable()->constrained('sim_shifts')->nullOnDelete();
            $table->foreignId('sim_leave_request_id')->nullable()->constrained()->nullOnDelete(); // penyebab perlu pengganti
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('creator_sim_role', 30)->nullable();
            $table->timestamps();
            $table->index(['sim_workspace_id', 'shift_date']);
            $table->index(['sim_employee_id', 'shift_date']);
        });

        Schema::create('sim_employee_attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_employee_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_shift_id')->nullable()->constrained()->nullOnDelete(); // kosong = hadir di luar jadwal
            $table->date('work_date');
            $table->dateTime('clock_in')->nullable();
            $table->dateTime('clock_out')->nullable();
            $table->string('source', 20); // machine | manual
            $table->json('original')->nullable(); // nilai sebelum koreksi pertama
            $table->text('correction_reason')->nullable();
            $table->foreignId('corrected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('corrected_at')->nullable();
            $table->timestamps();
            $table->index(['sim_employee_id', 'work_date']);
        });

        Schema::create('sim_overtime_recaps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->string('recap_number', 20);
            $table->date('period'); // awal bulan
            $table->decimal('total_hours', 8, 2);
            $table->decimal('total_amount', 15, 2);
            $table->json('breakdown'); // per pusat biaya & pegawai (dibekukan saat diteruskan)
            $table->foreignId('forwarded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('forwarder_sim_role', 30)->nullable();
            $table->dateTime('forwarded_at');
            $table->timestamps();
            $table->unique(['sim_workspace_id', 'recap_number'], 'sim_ot_recap_ws_number_unique');
        });

        Schema::create('sim_overtime_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->string('overtime_number', 20);
            $table->foreignId('sim_employee_id')->constrained()->cascadeOnDelete();
            $table->date('work_date');
            $table->time('start_time');
            $table->time('end_time'); // lebih kecil dari start_time = lewat tengah malam
            $table->decimal('hours', 5, 2);
            $table->text('reason');
            $table->decimal('hourly_rate', 15, 2)->nullable(); // dibekukan saat disetujui
            $table->decimal('amount', 15, 2)->nullable();
            $table->string('status', 20); // submitted | approved | rejected
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('requester_sim_role', 30)->nullable();
            $table->dateTime('requested_at')->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('decider_sim_role', 30)->nullable();
            $table->dateTime('decided_at')->nullable();
            $table->text('decision_note')->nullable();
            $table->foreignId('sim_overtime_recap_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->unique(['sim_workspace_id', 'overtime_number'], 'sim_ot_ws_number_unique');
            $table->index(['sim_employee_id', 'work_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sim_overtime_requests');
        Schema::dropIfExists('sim_overtime_recaps');
        Schema::dropIfExists('sim_employee_attendances');
        Schema::dropIfExists('sim_shifts');
        Schema::dropIfExists('sim_leave_requests');
        Schema::dropIfExists('sim_shift_requirements');
        Schema::dropIfExists('sim_shift_types');
    }
};
