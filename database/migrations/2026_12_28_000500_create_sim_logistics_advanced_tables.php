<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * U-05C Manajemen Logistik, bagian lanjutan (langkah 15-4): usulan kebutuhan unit, rencana
 * kebutuhan + tautan pesanan ke rencananya, stok opname, dan stok tertahan (retur/pemusnahan).
 * Rancangan: docs/erd/11-u05c-logistik.md.
 *
 * Koreksi opname, tahan, retur, dan pemusnahan tetap lewat kartu stok (sim_stock_movements):
 * saldo lama tidak pernah diubah langsung.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sim_demand_proposals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_facility_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('sim_stock_location_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_item_id')->constrained()->cascadeOnDelete();
            $table->date('period');
            $table->unsignedInteger('quantity');
            $table->string('note')->nullable();
            $table->foreignId('proposed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('proposer_sim_role', 30)->nullable();
            $table->timestamps();
            $table->unique(['sim_workspace_id', 'sim_stock_location_id', 'sim_item_id', 'period'], 'sim_demand_proposals_unique');
            $table->index(['sim_workspace_id', 'period']);
        });

        Schema::create('sim_procurement_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_facility_id')->nullable()->constrained()->nullOnDelete();
            $table->string('plan_number', 20);
            $table->date('period');
            $table->date('consumption_month');
            $table->string('status', 20);
            $table->dateTime('calculated_at');
            $table->foreignId('prepared_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('preparer_sim_role', 30)->nullable();
            $table->dateTime('submitted_at')->nullable();
            $table->dateTime('decided_at')->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('decision_note')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['sim_workspace_id', 'plan_number']);
            $table->index(['sim_workspace_id', 'period', 'status']);
        });

        Schema::create('sim_procurement_plan_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_procurement_plan_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_item_id')->constrained()->cascadeOnDelete();
            $table->integer('stock_on_hand');
            $table->unsignedInteger('consumption');
            $table->unsignedInteger('unit_proposal');
            $table->unsignedInteger('min_stock');
            $table->unsignedInteger('calculated_quantity');
            $table->unsignedInteger('proposed_quantity');
            $table->string('adjust_reason')->nullable();
            $table->decimal('unit_price', 14, 2)->default(0);
            $table->timestamps();
            $table->unique(['sim_procurement_plan_id', 'sim_item_id'], 'sim_plan_lines_plan_item_unique');
        });

        Schema::table('sim_purchase_orders', function (Blueprint $table) {
            $table->foreignId('sim_procurement_plan_id')->nullable()->after('sim_supplier_id')->constrained()->nullOnDelete();
        });

        Schema::create('sim_stock_opnames', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_facility_id')->nullable()->constrained()->nullOnDelete();
            $table->string('opname_number', 20);
            $table->foreignId('sim_stock_location_id')->constrained()->cascadeOnDelete();
            $table->string('status', 20);
            $table->dateTime('started_at');
            $table->foreignId('counted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('counter_sim_role', 30)->nullable();
            $table->dateTime('submitted_at')->nullable();
            $table->dateTime('decided_at')->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('decision_note')->nullable();
            $table->dateTime('cancelled_at')->nullable();
            $table->text('cancel_reason')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['sim_workspace_id', 'opname_number']);
            $table->index(['sim_workspace_id', 'sim_stock_location_id', 'status'], 'sim_stock_opnames_location_status_index');
        });

        Schema::create('sim_stock_opname_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_stock_opname_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_stock_batch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_item_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('system_quantity');
            $table->unsignedInteger('physical_quantity')->nullable();
            $table->string('difference_reason')->nullable();
            $table->unsignedInteger('quantity_after')->nullable();
            $table->timestamps();
            $table->unique(['sim_stock_opname_id', 'sim_stock_batch_id'], 'sim_opname_lines_opname_batch_unique');
        });

        Schema::create('sim_stock_holds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_facility_id')->nullable()->constrained()->nullOnDelete();
            $table->string('hold_number', 20);
            $table->foreignId('sim_item_id')->constrained()->cascadeOnDelete();
            $table->string('batch_number', 40);
            $table->date('expires_on')->nullable();
            $table->foreignId('source_location_id')->constrained('sim_stock_locations')->cascadeOnDelete();
            $table->foreignId('quarantine_location_id')->constrained('sim_stock_locations')->cascadeOnDelete();
            $table->foreignId('quarantine_batch_id')->nullable()->constrained('sim_stock_batches')->nullOnDelete();
            $table->unsignedInteger('quantity');
            $table->string('reason', 20);
            $table->text('cause');
            $table->string('status', 30);
            $table->dateTime('held_at');
            $table->foreignId('held_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('holder_sim_role', 30)->nullable();
            $table->dateTime('disposal_requested_at')->nullable();
            $table->foreignId('disposal_requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('disposal_request_note')->nullable();
            $table->dateTime('decided_at')->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('decision_note')->nullable();
            $table->foreignId('sim_supplier_id')->nullable()->constrained()->nullOnDelete();
            $table->string('follow_up_number', 20)->nullable();
            $table->dateTime('follow_up_at')->nullable();
            $table->foreignId('follow_up_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('follow_up_note')->nullable();
            $table->timestamps();
            $table->unique(['sim_workspace_id', 'hold_number']);
            $table->index(['sim_workspace_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sim_stock_holds');
        Schema::dropIfExists('sim_stock_opname_lines');
        Schema::dropIfExists('sim_stock_opnames');

        Schema::table('sim_purchase_orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('sim_procurement_plan_id');
        });

        Schema::dropIfExists('sim_procurement_plan_lines');
        Schema::dropIfExists('sim_procurement_plans');
        Schema::dropIfExists('sim_demand_proposals');
    }
};
