<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * U-05C Manajemen Logistik, bagian inti (langkah 15-2): data barang, pemasok, lokasi stok,
 * pesanan & penerimaan, bets, kartu stok, permintaan & distribusi, pemakaian di unit.
 * Rancangan: docs/erd/11-u05c-logistik.md. Rencana kebutuhan, opname, dan stok tertahan
 * menyusul di migrasi langkah 15-4.
 *
 * Saldo tidak pernah diubah tanpa jejak: setiap perubahan sim_stock_batches.quantity selalu
 * disertai satu baris sim_stock_movements (kartu stok) dengan saldo sesudahnya.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sim_suppliers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->string('code', 20);
            $table->string('name');
            $table->string('contact')->nullable();
            $table->string('address')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['sim_workspace_id', 'code']);
        });

        Schema::create('sim_stock_locations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_facility_id')->nullable()->constrained()->nullOnDelete();
            $table->string('code', 20);
            $table->string('name');
            $table->string('type', 20);
            $table->string('category', 20)->nullable();
            $table->foreignId('sim_service_unit_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->unique(['sim_workspace_id', 'code']);
        });

        Schema::create('sim_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->string('code', 20);
            $table->string('name');
            $table->string('category', 20);
            $table->string('base_unit', 20);
            $table->string('package_unit', 20)->nullable();
            $table->unsignedInteger('package_size')->default(1);
            $table->boolean('has_expiry')->default(false);
            $table->foreignId('default_supplier_id')->nullable()->constrained('sim_suppliers')->nullOnDelete();
            $table->foreignId('warehouse_id')->constrained('sim_stock_locations')->cascadeOnDelete();
            $table->string('rack', 30)->nullable();
            $table->unsignedInteger('min_stock')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['sim_workspace_id', 'code']);
        });

        Schema::create('sim_purchase_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_facility_id')->nullable()->constrained()->nullOnDelete();
            $table->string('po_number', 20);
            $table->foreignId('sim_supplier_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_stock_location_id')->constrained()->cascadeOnDelete();
            $table->string('status', 20);
            $table->dateTime('ordered_at');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('creator_sim_role', 30)->nullable();
            $table->dateTime('closed_at')->nullable();
            $table->text('close_reason')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['sim_workspace_id', 'po_number']);
            $table->index(['sim_workspace_id', 'status']);
        });

        Schema::create('sim_purchase_order_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_purchase_order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_item_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('quantity');
            $table->decimal('unit_price', 14, 2);
            $table->unsignedInteger('received_quantity')->default(0);
            $table->timestamps();
        });

        Schema::create('sim_goods_receipts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_facility_id')->nullable()->constrained()->nullOnDelete();
            $table->string('receipt_number', 20);
            $table->foreignId('sim_purchase_order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_stock_location_id')->constrained()->cascadeOnDelete();
            $table->string('delivery_note', 50)->nullable();
            $table->dateTime('received_at');
            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('receiver_sim_role', 30)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['sim_workspace_id', 'receipt_number']);
        });

        Schema::create('sim_goods_receipt_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_goods_receipt_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_purchase_order_line_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_item_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('delivered_quantity');
            $table->unsignedInteger('accepted_quantity');
            $table->unsignedInteger('rejected_quantity')->default(0);
            $table->string('condition_note')->nullable();
            $table->string('batch_number', 40)->nullable();
            $table->date('expires_on')->nullable();
            $table->decimal('unit_cost', 14, 2);
            $table->timestamps();
        });

        Schema::create('sim_stock_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_item_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_stock_location_id')->constrained()->cascadeOnDelete();
            $table->string('batch_number', 40);
            $table->date('expires_on')->nullable();
            $table->decimal('unit_cost', 14, 2);
            $table->dateTime('received_at');
            $table->integer('quantity')->default(0);
            $table->timestamps();
            $table->unique(['sim_workspace_id', 'sim_item_id', 'sim_stock_location_id', 'batch_number'], 'sim_stock_batches_unique');
            $table->index(['sim_workspace_id', 'sim_stock_location_id', 'sim_item_id'], 'sim_stock_batches_location_index');
        });

        Schema::create('sim_stock_transfers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_facility_id')->nullable()->constrained()->nullOnDelete();
            $table->string('transfer_number', 20);
            $table->foreignId('source_location_id')->constrained('sim_stock_locations')->cascadeOnDelete();
            $table->foreignId('destination_location_id')->constrained('sim_stock_locations')->cascadeOnDelete();
            $table->string('status', 20);
            $table->dateTime('requested_at');
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('requester_sim_role', 30)->nullable();
            $table->dateTime('decided_at')->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('decision_note')->nullable();
            $table->dateTime('shipped_at')->nullable();
            $table->foreignId('shipped_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('ship_note')->nullable();
            $table->dateTime('received_at')->nullable();
            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('receive_note')->nullable();
            $table->dateTime('cancelled_at')->nullable();
            $table->text('cancel_reason')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['sim_workspace_id', 'transfer_number']);
            $table->index(['sim_workspace_id', 'status']);
        });

        Schema::create('sim_stock_transfer_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_stock_transfer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_item_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('requested_quantity');
            $table->unsignedInteger('approved_quantity')->nullable();
            $table->unsignedInteger('shipped_quantity')->default(0);
            $table->timestamps();
        });

        Schema::create('sim_stock_usages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_facility_id')->nullable()->constrained()->nullOnDelete();
            $table->string('usage_number', 20);
            $table->foreignId('sim_stock_location_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_item_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('quantity');
            $table->string('purpose')->nullable();
            $table->dateTime('used_at');
            $table->foreignId('used_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('user_sim_role', 30)->nullable();
            $table->timestamps();
            $table->unique(['sim_workspace_id', 'usage_number']);
        });

        Schema::create('sim_stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_facility_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('sim_item_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_stock_location_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_stock_batch_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20);
            $table->integer('quantity');
            $table->integer('balance_after');
            $table->decimal('unit_cost', 14, 2);
            $table->string('reference_type', 30)->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->string('reference_number', 30)->nullable();
            $table->string('note')->nullable();
            $table->dateTime('moved_at');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('sim_role', 30)->nullable();
            $table->timestamps();
            $table->index(['sim_workspace_id', 'sim_item_id', 'sim_stock_location_id', 'moved_at'], 'sim_stock_movements_card_index');
            $table->index(['sim_workspace_id', 'reference_type', 'reference_id'], 'sim_stock_movements_reference_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sim_stock_movements');
        Schema::dropIfExists('sim_stock_usages');
        Schema::dropIfExists('sim_stock_transfer_lines');
        Schema::dropIfExists('sim_stock_transfers');
        Schema::dropIfExists('sim_stock_batches');
        Schema::dropIfExists('sim_goods_receipt_lines');
        Schema::dropIfExists('sim_goods_receipts');
        Schema::dropIfExists('sim_purchase_order_lines');
        Schema::dropIfExists('sim_purchase_orders');
        Schema::dropIfExists('sim_items');
        Schema::dropIfExists('sim_stock_locations');
        Schema::dropIfExists('sim_suppliers');
    }
};
