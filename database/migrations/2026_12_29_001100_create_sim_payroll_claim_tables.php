<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * U-05B pengembangan bagian kedua (langkah 24-4): penggajian dan klaim penjamin.
 * Rancangan: docs/erd/20-u05b-pengembangan.md bagian E dan F.
 *
 * - sim_employees.base_salary/allowance/payroll_group: data gaji fiktif pegawai (diubah Bagian SDM).
 * - sim_payrolls + sim_payroll_lines: daftar gaji DG-tahun-bulan, angka dibekukan saat diajukan;
 *   pembayaran gaji & setoran potongan bernomor BKK- (nomor sama dengan bukti kas keluar pemasok).
 * - sim_claim_tariffs: tarif paket latihan JKN tiruan per kelompok kasus (bukan INA-CBG).
 * - sim_claims + sim_claim_items: berkas klaim KLM- per penjamin + bulan pelayanan, hasil verifikator
 *   tiruan per kunjungan, pembayaran klaim BKM-.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sim_employees', function (Blueprint $table) {
            $table->decimal('base_salary', 15, 2)->nullable()->after('overtime_rate');
            $table->decimal('allowance', 15, 2)->nullable()->after('base_salary');
            $table->string('payroll_group', 20)->default('salary')->after('allowance'); // salary | honorarium | none
        });

        Schema::create('sim_payrolls', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_facility_id')->nullable()->constrained()->nullOnDelete();
            $table->string('payroll_number', 20); // DG-2026-11
            $table->date('period'); // awal bulan gaji
            $table->string('status', 20); // draft | submitted | approved | returned | paid | cancelled
            $table->json('settings'); // persentase & batas latihan, dibekukan saat disusun/dihitung ulang
            $table->json('checks')->nullable(); // PG-1..PG-4
            $table->unsignedSmallInteger('employee_count')->default(0);
            $table->decimal('total_salary', 16, 2)->default(0); // gaji & tunjangan (setelah prorata)
            $table->decimal('total_overtime', 16, 2)->default(0);
            $table->decimal('total_gross', 16, 2)->default(0);
            $table->decimal('total_contribution', 16, 2)->default(0);
            $table->decimal('total_tax', 16, 2)->default(0);
            $table->decimal('total_net', 16, 2)->default(0);
            $table->text('notes')->nullable();
            $table->foreignId('prepared_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('preparer_sim_role', 30)->nullable();
            $table->dateTime('calculated_at')->nullable();
            $table->dateTime('submitted_at')->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('decider_sim_role', 30)->nullable();
            $table->dateTime('decided_at')->nullable();
            $table->text('decision_note')->nullable();
            $table->string('payment_number', 20)->nullable(); // BKK- gaji
            $table->dateTime('paid_at')->nullable();
            $table->foreignId('paid_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('remittance_number', 20)->nullable(); // BKK- setoran potongan
            $table->dateTime('remitted_at')->nullable();
            $table->foreignId('remitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('cancelled_at')->nullable();
            $table->timestamps();
            $table->unique(['sim_workspace_id', 'payroll_number'], 'sim_payrolls_number_unique');
            $table->index(['sim_workspace_id', 'period', 'status'], 'sim_payrolls_period_status_index');
        });

        Schema::create('sim_payroll_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_payroll_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_employee_id')->constrained()->restrictOnDelete();
            $table->string('employee_number', 30); // dibekukan untuk slip
            $table->string('employee_name');
            $table->string('profession', 60);
            $table->string('position', 100)->nullable();
            $table->string('payroll_group', 20);
            $table->foreignId('sim_cost_center_id')->nullable()->constrained()->nullOnDelete(); // pusat biaya akhir bulan
            $table->json('cost_split'); // [{cost_center_id, code, name, days, salary, overtime}]
            $table->unsignedTinyInteger('days_in_month');
            $table->unsignedTinyInteger('days_paid');
            $table->decimal('base_salary', 15, 2)->default(0);
            $table->decimal('allowance', 15, 2)->default(0);
            $table->decimal('salary_amount', 15, 2)->default(0); // (pokok + tunjangan) × prorata
            $table->decimal('overtime', 15, 2)->default(0);
            $table->json('overtime_numbers')->nullable(); // LB-/RLB- asal lembur
            $table->decimal('gross', 15, 2)->default(0);
            $table->decimal('contribution', 15, 2)->default(0);
            $table->decimal('tax', 15, 2)->default(0);
            $table->decimal('net', 15, 2)->default(0);
            $table->timestamps();
            $table->unique(['sim_payroll_id', 'sim_employee_id'], 'sim_payroll_lines_employee_unique');
        });

        Schema::create('sim_claim_tariffs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->string('code', 20); // RJ-01 / RI-01
            $table->string('name');
            $table->string('care_type', 20); // outpatient | inpatient
            $table->string('bed_class', 20)->nullable(); // rawat inap: class_3 | class_2 | class_1
            $table->json('diagnosis_codes');
            $table->decimal('amount', 15, 2);
            $table->timestamps();
            $table->unique(['sim_workspace_id', 'code', 'bed_class'], 'sim_claim_tariffs_code_class_unique');
        });

        Schema::create('sim_claims', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_facility_id')->nullable()->constrained()->nullOnDelete();
            $table->string('claim_number', 20); // KLM-0001
            $table->foreignId('sim_payer_id')->constrained()->restrictOnDelete();
            $table->date('service_month'); // awal bulan pelayanan
            $table->string('kind', 20); // regular | resubmission
            $table->string('status', 20); // draft | verified | paid | closed
            $table->decimal('guarantor_amount', 16, 2)->default(0); // Σ bagian penjamin kunjungan
            $table->decimal('approved_amount', 16, 2)->default(0); // Σ disetujui kunjungan layak
            $table->text('notes')->nullable();
            $table->foreignId('prepared_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('preparer_sim_role', 30)->nullable();
            $table->dateTime('submitted_at')->nullable();
            $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('verification_reference', 40)->nullable(); // nomor hasil verifikasi tiruan
            $table->string('receipt_number', 20)->nullable(); // BKM-0001
            $table->date('paid_on')->nullable();
            $table->dateTime('payment_recorded_at')->nullable();
            $table->foreignId('payment_recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('closed_at')->nullable();
            $table->timestamps();
            $table->unique(['sim_workspace_id', 'claim_number'], 'sim_claims_number_unique');
            $table->index(['sim_workspace_id', 'sim_payer_id', 'service_month'], 'sim_claims_payer_month_index');
        });

        Schema::create('sim_claim_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_claim_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_visit_id')->constrained()->restrictOnDelete();
            $table->foreignId('sim_bill_id')->constrained()->restrictOnDelete();
            $table->decimal('bill_amount', 15, 2)->default(0);
            $table->decimal('guarantor_amount', 15, 2)->default(0); // bagian penjamin saat diajukan
            $table->foreignId('sim_claim_tariff_id')->nullable()->constrained()->nullOnDelete();
            $table->string('diagnosis_code', 20)->nullable();
            $table->decimal('approved_amount', 15, 2)->default(0);
            $table->decimal('difference', 15, 2)->default(0); // disetujui − bagian penjamin
            $table->string('result', 20)->nullable(); // eligible | pending | rejected (null = belum diajukan)
            $table->json('reasons')->nullable(); // [{code, passed, message}]
            $table->string('follow_up', 30)->nullable(); // resubmitted | transferred_to_patient
            $table->foreignId('follow_up_claim_id')->nullable()->constrained('sim_claims')->nullOnDelete();
            $table->dateTime('followed_up_at')->nullable();
            $table->timestamps();
            $table->unique(['sim_claim_id', 'sim_visit_id'], 'sim_claim_items_visit_unique');
            $table->index(['sim_workspace_id', 'sim_visit_id'], 'sim_claim_items_ws_visit_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sim_claim_items');
        Schema::dropIfExists('sim_claims');
        Schema::dropIfExists('sim_claim_tariffs');
        Schema::dropIfExists('sim_payroll_lines');
        Schema::dropIfExists('sim_payrolls');

        Schema::table('sim_employees', function (Blueprint $table) {
            $table->dropColumn(['base_salary', 'allowance', 'payroll_group']);
        });
    }
};
