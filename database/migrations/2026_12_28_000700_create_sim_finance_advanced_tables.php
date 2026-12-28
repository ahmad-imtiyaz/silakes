<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * U-05B Manajemen Keuangan lanjutan, bagian lanjutan (langkah 16-4): koreksi rincian tagihan
 * layanan (KTG-), lembar biaya layanan/unit beserta barisnya (LBY-), dan berita rekonsiliasi (REK-).
 * Rancangan: docs/erd/12-u05b-keuangan-lanjutan.md.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sim_bill_adjustments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->string('adjustment_number', 20);
            $table->foreignId('sim_bill_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_bill_item_id')->nullable()->constrained()->nullOnDelete();
            $table->string('description');
            $table->decimal('amount', 15, 2); // + atau −
            $table->text('reason');
            $table->string('status', 20); // requested | approved | rejected
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('requester_sim_role', 30)->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('decider_sim_role', 30)->nullable();
            $table->dateTime('decided_at')->nullable();
            $table->text('decision_note')->nullable();
            $table->timestamps();
            $table->unique(['sim_workspace_id', 'adjustment_number'], 'sim_bill_adj_ws_number_unique');
            $table->index(['sim_bill_id', 'status']);
        });

        Schema::create('sim_cost_sheets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->string('sheet_number', 20);
            $table->foreignId('sim_cost_center_id')->constrained()->restrictOnDelete();
            $table->foreignId('sim_service_type_id')->constrained()->restrictOnDelete();
            $table->date('period_start');
            $table->date('period_end');
            $table->unsignedInteger('volume')->nullable();
            $table->string('volume_source', 20)->nullable(); // services | manual
            $table->string('volume_note')->nullable();
            $table->decimal('tariff_amount', 15, 2)->nullable(); // dibekukan saat final
            $table->string('status', 20); // draft | final
            $table->text('notes')->nullable();
            $table->foreignId('prepared_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('preparer_sim_role', 30)->nullable();
            $table->foreignId('finalized_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('finalized_at')->nullable();
            $table->timestamps();
            $table->unique(['sim_workspace_id', 'sheet_number'], 'sim_cost_sheets_ws_number_unique');
        });

        Schema::create('sim_cost_sheet_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_cost_sheet_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 20); // direct | shared
            $table->foreignId('sim_account_id')->nullable()->constrained()->nullOnDelete();
            $table->string('description');
            $table->decimal('amount', 15, 2); // langsung: nilai; bersama: total biaya bersama
            $table->string('allocation_base')->nullable(); // bersama: mis. luas ruangan (m²)
            $table->decimal('base_value', 15, 2)->nullable(); // bersama: nilai dasar unit ini
            $table->decimal('base_total', 15, 2)->nullable(); // bersama: total dasar
            $table->decimal('allocated_amount', 15, 2); // langsung = amount
            $table->string('source', 20); // manual | stock_usage | overtime
            $table->json('source_meta')->nullable(); // rujukan PKI-, periode
            $table->timestamps();
        });

        Schema::create('sim_reconciliations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->string('reconciliation_number', 20);
            $table->date('period_start');
            $table->date('period_end');
            $table->json('summary');
            $table->json('findings');
            $table->text('notes')->nullable();
            $table->foreignId('prepared_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('preparer_sim_role', 30)->nullable();
            $table->dateTime('finalized_at');
            $table->timestamps();
            // Nama indeks dipendekkan: batas MySQL/MariaDB 64 karakter.
            $table->unique(['sim_workspace_id', 'reconciliation_number'], 'sim_recon_ws_number_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sim_reconciliations');
        Schema::dropIfExists('sim_cost_sheet_lines');
        Schema::dropIfExists('sim_cost_sheets');
        Schema::dropIfExists('sim_bill_adjustments');
    }
};
