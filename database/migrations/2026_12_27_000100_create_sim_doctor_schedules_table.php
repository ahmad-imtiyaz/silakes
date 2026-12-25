<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Jadwal praktik dokter simulasi per poli (dokumen Bu Arum, U-01 "Pendaftaran dan antrean":
 * pilih tujuan, poli, jadwal, dokter simulasi). Disalin dari paket data ke setiap workspace.
 * Kunjungan menyimpan jadwal yang dipilih agar kuota per hari bisa dihitung.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sim_doctor_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_employee_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_service_unit_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('day_of_week'); // 1 = Senin … 7 = Minggu (ISO-8601)
            $table->time('starts_at');
            $table->time('ends_at');
            $table->unsignedSmallInteger('quota')->nullable(); // null = tanpa batas
            $table->timestamps();
            $table->index(['sim_workspace_id', 'sim_service_unit_id', 'day_of_week'], 'sim_doctor_schedules_unit_day_index');
        });

        Schema::table('sim_visits', function (Blueprint $table) {
            $table->foreignId('sim_doctor_schedule_id')->nullable()->after('doctor_id')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('sim_visits', function (Blueprint $table) {
            $table->dropConstrainedForeignId('sim_doctor_schedule_id');
        });

        Schema::dropIfExists('sim_doctor_schedules');
    }
};
