<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * U-01 Administrasi Pelayanan (docs/erd/04-u01-pelayanan.md):
 * pasien, kunjungan, antrean, alih poli, rujukan, penunjang, layanan, admisi, hunian tempat tidur.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sim_patients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->string('rm_number', 20); // SIM-000123, tetap seumur hidup
            $table->string('name');
            $table->string('nik', 16)->nullable(); // fiktif, berawalan 9999
            $table->date('birth_date');
            $table->string('sex', 10); // male | female
            $table->text('address')->nullable();
            $table->string('phone', 20)->nullable();
            $table->foreignId('default_payer_id')->nullable()->constrained('sim_payers')->nullOnDelete();
            $table->string('jkn_number', 20)->nullable(); // fiktif
            $table->timestamps();
            $table->unique(['sim_workspace_id', 'rm_number']);
            $table->index(['sim_workspace_id', 'name', 'birth_date']); // cek calon duplikat
        });

        Schema::create('sim_visits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->string('visit_number', 30); // KJ-20261222-0001, baru tiap kunjungan
            $table->foreignId('sim_patient_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_facility_id')->constrained()->restrictOnDelete();
            $table->foreignId('sim_service_unit_id')->constrained()->restrictOnDelete(); // poli tujuan saat ini
            $table->foreignId('doctor_id')->nullable()->constrained('sim_employees')->nullOnDelete();
            $table->foreignId('sim_payer_id')->constrained()->restrictOnDelete();
            $table->string('visit_type', 20); // outpatient | emergency | inpatient
            $table->string('status', 20)->default('registered'); // registered | waiting | in_service | done | cancelled
            $table->dateTime('registered_at');
            $table->dateTime('called_at')->nullable();
            $table->dateTime('started_at')->nullable();
            $table->dateTime('finished_at')->nullable();
            $table->dateTime('cancelled_at')->nullable();
            $table->text('cancel_reason')->nullable();
            $table->timestamps();
            $table->unique(['sim_workspace_id', 'visit_number']);
            $table->index(['sim_workspace_id', 'status', 'registered_at']);
        });

        Schema::create('sim_queue_tickets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_visit_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_service_unit_id')->constrained()->cascadeOnDelete();
            $table->date('queue_date');
            $table->unsignedInteger('number');
            $table->string('status', 20)->default('waiting'); // waiting | called | skipped | done
            $table->timestamps();
            $table->unique(['sim_workspace_id', 'sim_service_unit_id', 'queue_date', 'number'], 'sim_queue_tickets_number_unique');
        });

        Schema::create('sim_visit_transfers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_visit_id')->constrained()->cascadeOnDelete();
            $table->foreignId('from_unit_id')->constrained('sim_service_units')->cascadeOnDelete();
            $table->foreignId('to_unit_id')->constrained('sim_service_units')->cascadeOnDelete();
            $table->text('reason')->nullable();
            $table->dateTime('transferred_at');
            $table->timestamps();
        });

        Schema::create('sim_referrals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_visit_id')->constrained()->cascadeOnDelete();
            $table->string('destination'); // faskes tujuan (fiktif)
            $table->text('reason')->nullable();
            $table->dateTime('referred_at');
            $table->timestamps();
        });

        Schema::create('sim_ancillary_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_visit_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_service_unit_id')->constrained()->restrictOnDelete(); // lab / radiologi / farmasi
            $table->foreignId('sim_service_type_id')->constrained()->restrictOnDelete();
            $table->string('status', 20)->default('requested'); // requested | processing | done
            $table->dateTime('requested_at');
            $table->dateTime('processing_at')->nullable();
            $table->dateTime('completed_at')->nullable();
            $table->text('result_text')->nullable(); // fiktif, dari paket data
            $table->timestamps();
        });

        Schema::create('sim_visit_services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_visit_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_service_type_id')->constrained()->restrictOnDelete();
            $table->foreignId('sim_ancillary_order_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->decimal('qty', 10, 2)->default(1);
            $table->decimal('unit_price', 15, 2); // DIBEKUKAN dari tarif saat transaksi
            $table->decimal('amount', 15, 2); // qty x unit_price
            $table->string('status', 20)->default('pending'); // pending | done | cancelled
            $table->dateTime('performed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('sim_admissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_visit_id')->unique()->constrained()->cascadeOnDelete(); // satu admisi per kunjungan
            $table->string('entry_source', 20)->default('from_visit'); // from_visit | direct
            $table->string('bed_class_entitlement', 20)->nullable(); // hak kelas
            $table->dateTime('admitted_at');
            $table->dateTime('discharged_at')->nullable();
            $table->string('discharge_status', 20)->nullable(); // recovered | referred | own_request | deceased | other
            $table->timestamps();
        });

        Schema::create('sim_bed_occupancies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_admission_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_bed_id')->constrained()->restrictOnDelete();
            $table->dateTime('from_at');
            $table->dateTime('to_at')->nullable(); // kosong = masih menempati
            $table->text('move_reason')->nullable();
            // Kolom bantu: berisi sim_bed_id selama to_at kosong, NULL setelahnya.
            // Indeks unik di bawah membuat DATABASE menolak satu tempat tidur dipakai dua episode aktif.
            $table->unsignedBigInteger('active_bed_id')->nullable()
                ->storedAs('CASE WHEN to_at IS NULL THEN sim_bed_id ELSE NULL END');
            $table->timestamps();
            $table->unique(['sim_workspace_id', 'active_bed_id'], 'sim_bed_occupancies_active_bed_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sim_bed_occupancies');
        Schema::dropIfExists('sim_admissions');
        Schema::dropIfExists('sim_visit_services');
        Schema::dropIfExists('sim_ancillary_orders');
        Schema::dropIfExists('sim_referrals');
        Schema::dropIfExists('sim_visit_transfers');
        Schema::dropIfExists('sim_queue_tickets');
        Schema::dropIfExists('sim_visits');
        Schema::dropIfExists('sim_patients');
    }
};
