<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * U-05B tagihan & kasir dan U-03 laporan (docs/erd/06-u05b-tagihan-u03-laporan.md).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sim_bills', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_visit_id')->unique()->constrained()->cascadeOnDelete(); // satu tagihan per kunjungan
            $table->string('bill_number', 30);
            $table->foreignId('sim_payer_id')->constrained()->restrictOnDelete();
            $table->decimal('total_amount', 15, 2)->default(0);
            $table->decimal('paid_amount', 15, 2)->default(0);
            $table->string('status', 20)->default('open'); // open | final | partially_paid | paid | cancelled
            $table->dateTime('finalized_at')->nullable();
            $table->timestamps();
            $table->unique(['sim_workspace_id', 'bill_number']);
        });

        Schema::create('sim_bill_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_bill_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_visit_service_id')->unique()->constrained()->restrictOnDelete(); // satu layanan sekali tagih
            $table->string('description');
            $table->decimal('qty', 10, 2);
            $table->decimal('unit_price', 15, 2);
            $table->decimal('amount', 15, 2);
            $table->timestamps();
        });

        Schema::create('sim_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_bill_id')->constrained()->cascadeOnDelete();
            $table->string('receipt_number', 30);
            $table->string('method', 20); // cash | non_cash | guarantor
            $table->decimal('amount', 15, 2); // negatif = koreksi
            $table->dateTime('paid_at');
            $table->foreignId('corrects_payment_id')->nullable()->constrained('sim_payments')->nullOnDelete();
            $table->text('correction_reason')->nullable();
            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete(); // wajib untuk koreksi
            $table->timestamps();
            $table->unique(['sim_workspace_id', 'receipt_number']);
        });

        Schema::create('sim_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_facility_id')->constrained()->cascadeOnDelete();
            $table->string('type', 40); // visits | wait_time | bed_indicators | top_diagnoses | revenue | record_completeness
            $table->date('period_start');
            $table->date('period_end');
            $table->json('filters')->nullable();
            $table->json('result_snapshot')->nullable(); // diisi saat final
            $table->string('status', 20)->default('draft'); // draft | final
            $table->foreignId('generated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('finalized_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sim_reports');
        Schema::dropIfExists('sim_payments');
        Schema::dropIfExists('sim_bill_items');
        Schema::dropIfExists('sim_bills');
    }
};
