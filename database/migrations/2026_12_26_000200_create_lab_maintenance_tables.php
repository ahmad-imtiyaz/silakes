<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Laporan kerusakan alat dan pemeliharaan berkala (Panduan Bab 7.2 & 7.3).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('damage_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inventory_item_id')->constrained('inventory_items');
            $table->foreignId('reporter_id')->constrained('users');
            $table->unsignedSmallInteger('quantity')->default(1);
            $table->string('severity', 20);
            $table->text('description');
            $table->string('photo_path')->nullable();
            $table->string('status', 20)->default('reported')->index();
            $table->foreignId('handled_by')->nullable()->constrained('users');
            $table->dateTime('handled_at')->nullable();
            $table->text('resolution_note')->nullable();
            $table->dateTime('resolved_at')->nullable();
            $table->timestamps();

            $table->index(['inventory_item_id', 'status']);
        });

        Schema::create('maintenance_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inventory_item_id')->nullable()->constrained('inventory_items');
            $table->string('title', 150);
            $table->text('description')->nullable();
            $table->string('frequency', 20);
            $table->date('next_due_on')->index();
            $table->foreignId('pic_id')->nullable()->constrained('users');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('maintenance_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('maintenance_plan_id')->nullable()->constrained('maintenance_plans')->nullOnDelete();
            $table->foreignId('inventory_item_id')->nullable()->constrained('inventory_items');
            $table->foreignId('damage_report_id')->nullable()->constrained('damage_reports')->nullOnDelete();
            $table->string('kind', 20);
            $table->date('performed_on')->index();
            $table->string('title', 150);
            $table->text('description')->nullable();
            $table->string('performer', 150)->nullable();
            $table->string('condition_after', 20)->nullable();
            $table->unsignedInteger('cost')->nullable();
            $table->foreignId('recorded_by')->constrained('users');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('maintenance_logs');
        Schema::dropIfExists('maintenance_plans');
        Schema::dropIfExists('damage_reports');
    }
};
