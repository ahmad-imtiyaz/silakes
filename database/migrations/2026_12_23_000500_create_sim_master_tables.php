<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Data induk simulasi (docs/erd/03-simulasi-data-induk.md).
 * Semua tabel sim_* milik satu workspace dan ikut terhapus bila workspace dihapus.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sim_facilities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20); // hospital | puskesmas
            $table->string('code', 20);
            $table->string('name');
            $table->text('address')->nullable();
            $table->string('logo_path')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['sim_workspace_id', 'code']);
        });

        Schema::create('sim_service_units', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_facility_id')->constrained()->cascadeOnDelete();
            $table->string('code', 20);
            $table->string('name');
            $table->string('type', 30); // outpatient_clinic | emergency | laboratory | radiology | pharmacy | medical_records | cashier | admission
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['sim_workspace_id', 'code']);
        });

        Schema::create('sim_wards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_facility_id')->constrained()->cascadeOnDelete();
            $table->string('code', 20);
            $table->string('name');
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['sim_workspace_id', 'code']);
        });

        Schema::create('sim_beds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_ward_id')->constrained()->cascadeOnDelete();
            $table->string('code', 20);
            $table->string('room_name')->nullable();
            $table->string('bed_class', 20); // vip | class_1 | class_2 | class_3
            $table->string('status', 20)->default('available'); // available | occupied | cleaning | blocked
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['sim_workspace_id', 'code']);
        });

        Schema::create('sim_employees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_facility_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_service_unit_id')->nullable()->constrained()->nullOnDelete();
            $table->string('employee_number', 30);
            $table->string('name');
            $table->string('profession', 60);
            $table->string('position', 100)->nullable();
            $table->string('employment_type', 30)->nullable(); // permanent | contract | ...
            $table->date('started_on')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['sim_workspace_id', 'employee_number']);
        });

        Schema::create('sim_payers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->string('code', 20);
            $table->string('name');
            $table->string('type', 20); // self_pay | jkn_mock | insurance
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['sim_workspace_id', 'code']);
        });

        Schema::create('sim_service_types', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->string('code', 20);
            $table->string('name');
            $table->string('category', 30); // registration | consultation | ancillary | room | procedure | administration
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['sim_workspace_id', 'code']);
        });

        Schema::create('sim_tariffs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_service_type_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_payer_id')->nullable()->constrained()->cascadeOnDelete(); // kosong = semua penjamin
            $table->string('bed_class', 20)->nullable(); // kosong = semua kelas
            $table->decimal('amount', 15, 2);
            $table->date('valid_from');
            $table->date('valid_to')->nullable(); // kosong = masih berlaku
            $table->timestamps();
            $table->index(['sim_workspace_id', 'sim_service_type_id', 'valid_from'], 'sim_tariffs_lookup_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sim_tariffs');
        Schema::dropIfExists('sim_service_types');
        Schema::dropIfExists('sim_payers');
        Schema::dropIfExists('sim_employees');
        Schema::dropIfExists('sim_beds');
        Schema::dropIfExists('sim_wards');
        Schema::dropIfExists('sim_service_units');
        Schema::dropIfExists('sim_facilities');
    }
};
