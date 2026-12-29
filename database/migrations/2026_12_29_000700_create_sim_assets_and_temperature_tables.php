<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * U-05C pengembangan bagian 2 (Langkah 22-4, rancangan docs/erd/18-u05c-pengembangan.md):
 * pemantauan suhu digital (titik pantau, bacaan sensor tiruan/manual, penyimpangan) dan integrasi aset
 * (register aset, mutasi, penghapusan, penetapan penyusutan bulanan).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sim_items', function (Blueprint $table) {
            $table->string('storage_condition', 10)->default('room')->after('max_stock');
            $table->string('stability_note', 255)->nullable()->after('storage_condition');
            $table->boolean('is_asset')->default(false)->after('stability_note');
            $table->string('asset_group', 20)->nullable()->after('is_asset');
            $table->unsignedSmallInteger('useful_life_months')->nullable()->after('asset_group');
            $table->decimal('residual_value', 14, 2)->nullable()->after('useful_life_months');
        });

        Schema::create('sim_assets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_facility_id')->nullable()->constrained()->nullOnDelete();
            $table->string('asset_number', 20);
            $table->foreignId('sim_item_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 150);
            $table->string('asset_group', 20);
            $table->string('serial_number', 50)->nullable();
            $table->foreignId('sim_stock_location_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_goods_receipt_line_id')->nullable()->constrained()->nullOnDelete();
            $table->date('acquired_on');
            $table->decimal('acquisition_cost', 14, 2);
            $table->unsignedSmallInteger('useful_life_months');
            $table->decimal('residual_value', 14, 2)->default(0);
            $table->string('condition', 20);
            $table->string('status', 20);
            $table->date('disposed_on')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['sim_workspace_id', 'asset_number'], 'sim_assets_number_unique');
            $table->index(['sim_workspace_id', 'status'], 'sim_assets_status_index');
        });

        Schema::create('sim_asset_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_facility_id')->nullable()->constrained()->nullOnDelete();
            $table->string('movement_number', 20);
            $table->foreignId('sim_asset_id')->constrained()->cascadeOnDelete();
            $table->foreignId('from_location_id')->nullable()->constrained('sim_stock_locations')->nullOnDelete();
            $table->foreignId('to_location_id')->constrained('sim_stock_locations')->cascadeOnDelete();
            $table->dateTime('moved_at');
            $table->string('reason', 255);
            $table->foreignId('moved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('mover_sim_role', 30)->nullable();
            $table->timestamps();
            $table->unique(['sim_workspace_id', 'movement_number'], 'sim_asset_movements_number_unique');
        });

        Schema::create('sim_asset_disposals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_facility_id')->nullable()->constrained()->nullOnDelete();
            $table->string('disposal_number', 20);
            $table->foreignId('sim_asset_id')->constrained()->cascadeOnDelete();
            $table->string('reason', 20);
            $table->text('explanation');
            $table->decimal('book_value', 14, 2)->nullable();
            $table->string('status', 20);
            $table->dateTime('requested_at');
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('requester_sim_role', 30)->nullable();
            $table->dateTime('decided_at')->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('decision_note')->nullable();
            $table->timestamps();
            $table->unique(['sim_workspace_id', 'disposal_number'], 'sim_asset_disposals_number_unique');
        });

        Schema::create('sim_depreciation_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_facility_id')->nullable()->constrained()->nullOnDelete();
            $table->string('run_number', 20);
            $table->date('period');
            $table->decimal('total', 16, 2);
            $table->unsignedInteger('asset_count');
            $table->dateTime('posted_at');
            $table->foreignId('posted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('poster_sim_role', 30)->nullable();
            $table->timestamps();
            $table->unique(['sim_workspace_id', 'run_number'], 'sim_depreciation_runs_number_unique');
            $table->unique(['sim_workspace_id', 'period'], 'sim_depreciation_runs_period_unique');
        });

        Schema::create('sim_asset_depreciations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_depreciation_run_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_asset_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_stock_location_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('sim_cost_center_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedSmallInteger('month_number');
            $table->decimal('amount', 14, 2);
            $table->decimal('accumulated', 14, 2);
            $table->decimal('book_value', 14, 2);
            $table->timestamps();
            $table->unique(['sim_depreciation_run_id', 'sim_asset_id'], 'sim_asset_depr_run_asset_unique');
            $table->index(['sim_workspace_id', 'sim_cost_center_id'], 'sim_asset_depr_center_index');
        });

        Schema::create('sim_temperature_points', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_facility_id')->nullable()->constrained()->nullOnDelete();
            $table->string('code', 20);
            $table->string('name', 150);
            $table->foreignId('sim_stock_location_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_asset_id')->nullable()->constrained()->nullOnDelete();
            $table->string('device_code', 30)->nullable();
            $table->string('storage_condition', 10);
            $table->decimal('min_temp', 4, 1);
            $table->decimal('max_temp', 4, 1);
            $table->unsignedSmallInteger('interval_minutes')->default(30);
            $table->json('sensor_events')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['sim_workspace_id', 'code'], 'sim_temperature_points_code_unique');
        });

        Schema::create('sim_temperature_readings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_temperature_point_id')->constrained()->cascadeOnDelete();
            $table->dateTime('read_at');
            $table->decimal('temperature', 4, 1);
            $table->string('source', 10);
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('recorder_sim_role', 30)->nullable();
            $table->string('note', 255)->nullable();
            $table->timestamps();
            $table->unique(['sim_temperature_point_id', 'source', 'read_at'], 'sim_temp_readings_point_source_time_unique');
            $table->index(['sim_temperature_point_id', 'read_at'], 'sim_temp_readings_point_time_index');
        });

        Schema::create('sim_temperature_excursions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_facility_id')->nullable()->constrained()->nullOnDelete();
            $table->string('excursion_number', 20);
            $table->foreignId('sim_temperature_point_id')->constrained()->cascadeOnDelete();
            $table->string('direction', 10);
            $table->dateTime('started_at');
            $table->dateTime('ended_at')->nullable();
            $table->decimal('peak_temp', 4, 1);
            $table->unsignedInteger('duration_minutes')->nullable();
            $table->unsignedSmallInteger('reading_count');
            $table->json('affected_batches');
            $table->dateTime('detected_at');
            $table->text('suspected_cause')->nullable();
            $table->text('immediate_action')->nullable();
            $table->json('batch_decisions')->nullable();
            $table->string('status', 20);
            $table->dateTime('handled_at')->nullable();
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('handler_sim_role', 30)->nullable();
            $table->dateTime('verified_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('verification_note')->nullable();
            $table->timestamps();
            $table->unique(['sim_workspace_id', 'excursion_number'], 'sim_temp_excursions_number_unique');
            $table->index(['sim_workspace_id', 'sim_temperature_point_id', 'status'], 'sim_temp_excursions_point_status_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sim_temperature_excursions');
        Schema::dropIfExists('sim_temperature_readings');
        Schema::dropIfExists('sim_temperature_points');
        Schema::dropIfExists('sim_asset_depreciations');
        Schema::dropIfExists('sim_depreciation_runs');
        Schema::dropIfExists('sim_asset_disposals');
        Schema::dropIfExists('sim_asset_movements');
        Schema::dropIfExists('sim_assets');

        Schema::table('sim_items', function (Blueprint $table) {
            $table->dropColumn(['storage_condition', 'stability_note', 'is_asset', 'asset_group', 'useful_life_months', 'residual_value']);
        });
    }
};
