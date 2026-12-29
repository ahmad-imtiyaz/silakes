<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * U-05C pengembangan bagian 1 (Langkah 22-2, rancangan docs/erd/18-u05c-pengembangan.md):
 * usulan pemesanan ulang (titik pesan ulang), tanggal janji pesanan + dokumen riwayat, dan evaluasi pemasok.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sim_suppliers', function (Blueprint $table) {
            $table->unsignedSmallInteger('lead_time_days')->default(7)->after('address');
        });

        Schema::table('sim_items', function (Blueprint $table) {
            $table->unsignedInteger('max_stock')->nullable()->after('min_stock');
        });

        Schema::table('sim_purchase_orders', function (Blueprint $table) {
            $table->date('expected_at')->nullable()->after('ordered_at');
            $table->boolean('is_history')->default(false)->after('status');
        });

        Schema::table('sim_procurement_plans', function (Blueprint $table) {
            $table->string('kind', 20)->default('monthly')->after('plan_number');
        });

        Schema::table('sim_procurement_plan_lines', function (Blueprint $table) {
            $table->unsignedInteger('in_process')->nullable()->after('unit_proposal');
            $table->unsignedSmallInteger('lead_time_days')->nullable()->after('in_process');
            $table->unsignedInteger('reorder_point')->nullable()->after('lead_time_days');
            $table->unsignedInteger('max_stock')->nullable()->after('reorder_point');
        });

        Schema::create('sim_supplier_evaluations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_facility_id')->nullable()->constrained()->nullOnDelete();
            $table->string('evaluation_number', 20);
            $table->foreignId('sim_supplier_id')->constrained()->cascadeOnDelete();
            $table->date('period_start');
            $table->date('period_end');
            $table->json('criteria');
            $table->decimal('score', 5, 2)->nullable();
            $table->string('rating', 20)->nullable();
            $table->string('recommendation', 20)->nullable();
            $table->text('recommendation_reason')->nullable();
            $table->text('notes')->nullable();
            $table->string('status', 20);
            $table->dateTime('calculated_at');
            $table->foreignId('prepared_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('preparer_sim_role', 30)->nullable();
            $table->dateTime('submitted_at')->nullable();
            $table->dateTime('decided_at')->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('decision_note')->nullable();
            $table->timestamps();
            $table->unique(['sim_workspace_id', 'evaluation_number'], 'sim_supplier_evals_number_unique');
            $table->index(['sim_workspace_id', 'sim_supplier_id', 'status'], 'sim_supplier_evals_supplier_status_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sim_supplier_evaluations');

        Schema::table('sim_procurement_plan_lines', function (Blueprint $table) {
            $table->dropColumn(['in_process', 'lead_time_days', 'reorder_point', 'max_stock']);
        });

        Schema::table('sim_procurement_plans', function (Blueprint $table) {
            $table->dropColumn('kind');
        });

        Schema::table('sim_purchase_orders', function (Blueprint $table) {
            $table->dropColumn(['expected_at', 'is_history']);
        });

        Schema::table('sim_items', function (Blueprint $table) {
            $table->dropColumn('max_stock');
        });

        Schema::table('sim_suppliers', function (Blueprint $table) {
            $table->dropColumn('lead_time_days');
        });
    }
};
