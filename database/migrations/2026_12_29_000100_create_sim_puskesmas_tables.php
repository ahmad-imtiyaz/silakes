<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * U-06 Manajemen Puskesmas & Program Kesehatan, bagian inti (langkah 18-2): profil fasilitas, wilayah
 * kerja (desa/kelurahan), jejaring (Posyandu, Pustu, Poskesdes), tabel sasaran, register sasaran per
 * orang (pengenal SAS-), profil program + kamus indikator, RUK/RPK, kegiatan program, dan pesertanya.
 * Tabel rencana & kegiatan sudah dibuat di sini karena paket data memuat kegiatan bulan lalu (bukti
 * praktik 45/50 dan 33/50); tindakannya menyusul di 18-4. Rancangan: docs/erd/14-u06-puskesmas.md.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sim_facilities', function (Blueprint $table) {
            // Kecamatan/kabupaten fiktif, kategori, kepala, telepon, luas wilayah, sumber & periode data.
            $table->json('profile')->nullable()->after('address');
        });

        Schema::create('sim_regions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_facility_id')->constrained()->restrictOnDelete();
            $table->string('code', 20); // mis. DS-A
            $table->string('name', 100);
            $table->string('type', 20); // village | urban_village
            $table->unsignedInteger('population')->nullable(); // jumlah penduduk
            $table->unsignedInteger('households')->nullable(); // jumlah KK
            $table->string('data_source', 150)->nullable();
            $table->unsignedSmallInteger('data_year')->nullable(); // periode data
            $table->timestamps();
            $table->unique(['sim_workspace_id', 'code']);
        });

        Schema::create('sim_network_units', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_region_id')->constrained()->restrictOnDelete();
            $table->string('type', 20); // posyandu | pustu | poskesdes | other
            $table->string('code', 20); // mis. PSY-01
            $table->string('name', 150);
            $table->string('address')->nullable();
            $table->unsignedSmallInteger('cadre_count')->nullable(); // jumlah kader (Posyandu)
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['sim_workspace_id', 'code']);
        });

        Schema::create('sim_target_estimates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_region_id')->constrained()->cascadeOnDelete();
            $table->string('target_group', 30); // kode kelompok sasaran dari paket (mis. balita)
            $table->unsignedSmallInteger('year');
            $table->unsignedInteger('estimated_count');
            $table->string('data_source', 150)->nullable();
            $table->timestamps();
            $table->unique(['sim_workspace_id', 'sim_region_id', 'target_group', 'year'], 'sim_target_est_unique');
        });

        Schema::create('sim_program_targets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->string('target_number', 20); // pengenal sasaran SAS-0001
            $table->string('target_group', 30);
            $table->string('name');
            $table->string('sex', 10);
            $table->date('birth_date')->nullable();
            $table->string('guardian_name')->nullable(); // orang tua/wali (fiktif)
            $table->string('address')->nullable();
            $table->foreignId('sim_region_id')->constrained()->restrictOnDelete(); // domisili
            $table->foreignId('sim_network_unit_id')->nullable()->constrained()->nullOnDelete(); // Posyandu
            $table->foreignId('sim_patient_id')->nullable()->constrained()->nullOnDelete(); // bila juga pasien
            $table->date('registered_on');
            $table->boolean('is_active')->default(true);
            $table->foreignId('duplicate_of_id')->nullable()->constrained('sim_program_targets')->nullOnDelete();
            $table->text('inactive_reason')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['sim_workspace_id', 'target_number']);
            $table->index(['sim_workspace_id', 'target_group', 'sim_region_id'], 'sim_prog_targets_group_region_idx');
        });

        Schema::create('sim_programs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->string('code', 20); // PRG-01
            $table->string('name', 150);
            $table->string('cluster', 100)->nullable(); // klaster (daftar di paket)
            $table->text('priority_problem'); // masalah prioritas
            $table->string('target_group', 30);
            $table->json('region_ids')->nullable(); // kosong = semua desa wilayah kerja
            $table->json('activity_kinds'); // [{code, name}]
            $table->foreignId('pic_employee_id')->nullable()->constrained('sim_employees')->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['sim_workspace_id', 'code']);
        });

        Schema::create('sim_program_indicators', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_program_id')->constrained()->cascadeOnDelete();
            $table->string('code', 20); // IND-01
            $table->string('name', 200);
            $table->text('definition')->nullable();
            $table->text('numerator_definition'); // pembilang
            $table->text('denominator_definition'); // penyebut
            $table->string('denominator_source', 20); // registered | estimate
            $table->string('target_group', 30);
            $table->json('counted_kinds'); // jenis kegiatan yang dihitung
            $table->decimal('target_percent', 5, 2);
            $table->string('frequency', 20)->default('monthly');
            $table->string('verification_source')->nullable(); // sumber verifikasi
            $table->foreignId('pic_employee_id')->nullable()->constrained('sim_employees')->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['sim_workspace_id', 'code']);
        });

        Schema::create('sim_activity_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->string('plan_number', 20); // RUK-0001 / RPK-0001
            $table->string('type', 10); // ruk | rpk
            $table->foreignId('sim_program_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('year');
            $table->foreignId('source_plan_id')->nullable()->constrained('sim_activity_plans')->nullOnDelete(); // RPK: RUK asal
            $table->string('status', 20); // draft | submitted | approved | returned
            $table->text('notes')->nullable();
            $table->foreignId('prepared_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('preparer_sim_role', 30)->nullable();
            $table->dateTime('submitted_at')->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('decider_sim_role', 30)->nullable();
            $table->dateTime('decided_at')->nullable();
            $table->text('decision_note')->nullable();
            $table->timestamps();
            $table->unique(['sim_workspace_id', 'plan_number']);
        });

        Schema::create('sim_activity_plan_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_activity_plan_id')->constrained()->cascadeOnDelete();
            $table->foreignId('ruk_line_id')->nullable()->constrained('sim_activity_plan_lines')->nullOnDelete(); // baris RPK: baris RUK asal
            $table->unsignedSmallInteger('position')->default(0);
            $table->string('activity_kind', 40);
            $table->string('name', 200);
            $table->text('objective')->nullable(); // tujuan
            $table->decimal('target_value', 12, 2)->nullable();
            $table->string('target_unit', 40)->nullable(); // balita, kali
            $table->foreignId('sim_region_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('sim_network_unit_id')->nullable()->constrained()->nullOnDelete();
            $table->string('location')->nullable();
            $table->json('planned_months')->nullable(); // RUK: bulan pelaksanaan (1–12)
            $table->date('planned_on')->nullable(); // RPK: tanggal pelaksanaan
            $table->foreignId('executor_employee_id')->nullable()->constrained('sim_employees')->nullOnDelete(); // pelaksana
            $table->decimal('cost_estimate', 15, 2)->nullable(); // kebutuhan biaya (fiktif)
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('sim_program_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->string('activity_number', 20); // KGT-0001
            $table->foreignId('sim_program_id')->constrained()->restrictOnDelete();
            $table->foreignId('sim_activity_plan_line_id')->nullable()->constrained()->nullOnDelete(); // baris RPK yang dilaksanakan
            $table->string('activity_kind', 40);
            $table->string('setting', 10); // inside | outside (dalam/luar gedung)
            $table->date('held_on');
            $table->foreignId('sim_region_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('sim_network_unit_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('sim_service_unit_id')->nullable()->constrained()->nullOnDelete(); // poli (dalam gedung)
            $table->foreignId('executor_employee_id')->nullable()->constrained('sim_employees')->nullOnDelete();
            $table->text('result_summary')->nullable(); // hasil
            $table->text('follow_up')->nullable(); // tindak lanjut
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('recorder_sim_role', 30)->nullable();
            $table->timestamps();
            $table->unique(['sim_workspace_id', 'activity_number']);
            $table->index(['sim_workspace_id', 'sim_program_id', 'held_on'], 'sim_prog_activities_program_date_idx');
        });

        Schema::create('sim_activity_participants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_program_activity_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_program_target_id')->nullable()->constrained()->nullOnDelete(); // pengenal sasaran
            $table->string('participant_name')->nullable(); // bila belum terdaftar sebagai sasaran
            $table->boolean('served')->default(true); // dilayani
            $table->text('result_note')->nullable();
            $table->boolean('referred')->default(false);
            $table->string('referral_destination')->nullable();
            $table->text('follow_up')->nullable();
            $table->foreignId('sim_visit_id')->nullable()->constrained()->nullOnDelete(); // dari kunjungan poli
            $table->timestamps();
            $table->unique(['sim_program_activity_id', 'sim_program_target_id'], 'sim_act_participants_target_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sim_activity_participants');
        Schema::dropIfExists('sim_program_activities');
        Schema::dropIfExists('sim_activity_plan_lines');
        Schema::dropIfExists('sim_activity_plans');
        Schema::dropIfExists('sim_program_indicators');
        Schema::dropIfExists('sim_programs');
        Schema::dropIfExists('sim_program_targets');
        Schema::dropIfExists('sim_target_estimates');
        Schema::dropIfExists('sim_network_units');
        Schema::dropIfExists('sim_regions');

        Schema::table('sim_facilities', function (Blueprint $table) {
            $table->dropColumn('profile');
        });
    }
};
