<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * U-05B Manajemen Keuangan lanjutan, bagian inti (langkah 16-2): akun, pusat biaya + pemasangannya
 * ke jenis layanan, barang, dan lokasi stok; rencana anggaran; tagihan pemasok (pencocokan dengan
 * pesanan & penerimaan logistik), persetujuan, dan pembayaran (bukti kas keluar).
 * Rancangan: docs/erd/12-u05b-keuangan-lanjutan.md.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sim_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->string('code', 20);
            $table->string('name');
            $table->string('type', 20); // cash | receivable | payable | revenue | expense
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['sim_workspace_id', 'code']);
        });

        Schema::create('sim_cost_centers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->string('code', 20);
            $table->string('name');
            $table->string('type', 20); // revenue | support | administrative
            $table->foreignId('sim_service_unit_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['sim_workspace_id', 'code']);
        });

        Schema::table('sim_service_types', function (Blueprint $table) {
            $table->foreignId('sim_account_id')->nullable()->after('category')->constrained()->nullOnDelete();
            $table->foreignId('sim_cost_center_id')->nullable()->after('sim_account_id')->constrained()->nullOnDelete();
        });

        Schema::table('sim_items', function (Blueprint $table) {
            $table->foreignId('sim_account_id')->nullable()->after('category')->constrained()->nullOnDelete();
        });

        Schema::table('sim_stock_locations', function (Blueprint $table) {
            $table->foreignId('sim_cost_center_id')->nullable()->after('sim_service_unit_id')->constrained()->nullOnDelete();
        });

        Schema::create('sim_budgets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_facility_id')->nullable()->constrained()->nullOnDelete();
            $table->string('budget_number', 20);
            $table->foreignId('sim_cost_center_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('fiscal_year');
            $table->string('status', 20);
            $table->foreignId('proposed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('proposer_sim_role', 30)->nullable();
            $table->dateTime('submitted_at')->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('decided_at')->nullable();
            $table->text('decision_note')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['sim_workspace_id', 'budget_number']);
            $table->index(['sim_workspace_id', 'fiscal_year', 'status'], 'sim_budgets_year_status_index');
        });

        Schema::create('sim_budget_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_budget_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_account_id')->constrained()->cascadeOnDelete();
            $table->string('description');
            $table->decimal('volume', 12, 2);
            $table->string('unit', 30);
            $table->decimal('unit_price', 15, 2);
            $table->decimal('amount', 15, 2);
            $table->string('funding_source', 30);
            $table->timestamps();
        });

        Schema::create('sim_supplier_invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_facility_id')->nullable()->constrained()->nullOnDelete();
            $table->string('invoice_number', 20);
            $table->string('supplier_invoice_number', 60);
            $table->foreignId('sim_supplier_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_purchase_order_id')->constrained()->cascadeOnDelete();
            $table->date('invoice_date');
            $table->date('due_date');
            $table->decimal('total_amount', 15, 2);
            $table->string('status', 20);
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('recorder_sim_role', 30)->nullable();
            $table->dateTime('submitted_at')->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('decided_at')->nullable();
            $table->text('decision_note')->nullable();
            $table->dateTime('returned_at')->nullable();
            $table->text('return_reason')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['sim_workspace_id', 'invoice_number']);
            $table->index(['sim_workspace_id', 'status', 'due_date'], 'sim_supplier_invoices_status_due_index');
        });

        Schema::create('sim_supplier_invoice_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_supplier_invoice_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_purchase_order_line_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('quantity');
            $table->decimal('unit_price', 15, 2);
            $table->decimal('amount', 15, 2);
            $table->timestamps();
        });

        Schema::create('sim_supplier_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_facility_id')->nullable()->constrained()->nullOnDelete();
            $table->string('payment_number', 20);
            $table->foreignId('sim_supplier_invoice_id')->unique()->constrained()->cascadeOnDelete();
            $table->decimal('amount', 15, 2);
            $table->string('method', 20); // transfer | cash
            $table->string('reference', 60)->nullable();
            $table->dateTime('paid_at');
            $table->foreignId('paid_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('payer_sim_role', 30)->nullable();
            $table->timestamps();
            $table->unique(['sim_workspace_id', 'payment_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sim_supplier_payments');
        Schema::dropIfExists('sim_supplier_invoice_lines');
        Schema::dropIfExists('sim_supplier_invoices');
        Schema::dropIfExists('sim_budget_lines');
        Schema::dropIfExists('sim_budgets');

        Schema::table('sim_stock_locations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('sim_cost_center_id');
        });

        Schema::table('sim_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('sim_account_id');
        });

        Schema::table('sim_service_types', function (Blueprint $table) {
            $table->dropConstrainedForeignId('sim_cost_center_id');
            $table->dropConstrainedForeignId('sim_account_id');
        });

        Schema::dropIfExists('sim_cost_centers');
        Schema::dropIfExists('sim_accounts');
    }
};
