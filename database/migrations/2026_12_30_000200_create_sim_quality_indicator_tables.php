<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * U-04 Manajemen Mutu & Keselamatan Pasien, bagian indikator (langkah 27-2): unit pengelola dari master
 * Bu Arum, kamus/master indikator, riwayat impor master, pengukuran per unit sumber per periode (terpisah
 * dari master, sesuai lembar Cara Pakai), dan catatan analisis tren. Rancangan: docs/erd/21-u04-mutu.md.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sim_quality_units', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->string('name', 150); // "Unit pengelola" di master (41 unit/fungsi RS)
            $table->foreignId('sim_service_unit_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('pic_employee_id')->nullable()->constrained('sim_employees')->nullOnDelete();
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();
            $table->unique(['sim_workspace_id', 'name']);
        });

        Schema::create('sim_quality_indicators', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_quality_unit_id')->constrained()->restrictOnDelete();
            $table->string('code', 20); // mis. INM-01, REG-02
            $table->string('name');
            $table->string('category', 20); // inm | internal
            $table->string('target_operator', 5); // gte | lte
            $table->decimal('target_value', 8, 2);
            $table->string('unit_label', 30); // % | indeks (0–100)
            $table->unsignedSmallInteger('factor')->default(100); // 100 (%) atau 25 (indeks)
            $table->string('period_type', 20); // monthly | semester
            $table->text('numerator_definition');
            $table->text('denominator_definition');
            $table->string('formula_text', 50);
            $table->text('data_source')->nullable();
            $table->text('definition')->nullable();
            $table->text('target_reference')->nullable();
            $table->string('auto_source', 40)->nullable(); // kunci sumber data aplikasi (App\Simulation\Quality\AutoIndicatorSources)
            $table->foreignId('pic_employee_id')->nullable()->constrained('sim_employees')->nullOnDelete();
            $table->boolean('is_active')->default(false);
            $table->unsignedSmallInteger('position')->default(0); // urutan baris master
            $table->timestamps();
            $table->unique(['sim_workspace_id', 'code']);
        });

        Schema::create('sim_quality_imports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->string('file_name');
            $table->unsignedSmallInteger('row_count');
            $table->unsignedSmallInteger('added_count');
            $table->unsignedSmallInteger('updated_count');
            $table->unsignedSmallInteger('unchanged_count');
            $table->json('added_units')->nullable(); // unit pengelola baru dari berkas
            $table->foreignId('imported_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('importer_sim_role', 30)->nullable();
            $table->timestamps();
        });

        Schema::create('sim_quality_measurements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_quality_indicator_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_quality_unit_id')->constrained()->restrictOnDelete(); // unit sumber
            $table->date('period_start');
            $table->date('period_end');
            $table->decimal('numerator', 14, 2)->nullable(); // Data A
            $table->decimal('denominator', 14, 2)->nullable(); // Data B
            $table->boolean('data_complete')->default(false); // penyebut nol + data lengkap = Tidak Berlaku
            $table->string('source', 10); // auto | manual
            $table->json('source_refs')->nullable(); // pengenal sumber pembilang & penyebut (panel Telusuri)
            $table->string('target_operator', 5); // dibekukan dari master saat diisi/divalidasi
            $table->decimal('target_value', 8, 2);
            $table->unsignedSmallInteger('factor');
            $table->decimal('result', 10, 4)->nullable();
            $table->string('outcome', 20); // achieved | not_achieved | not_applicable | no_data
            $table->string('status', 20); // draft | validated
            $table->text('note')->nullable(); // catatan pengisi (mis. alasan beda dari data aplikasi)
            $table->boolean('is_history')->default(false); // riwayat paket (sebelum sesi)
            $table->foreignId('entered_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('entered_sim_role', 30)->nullable();
            $table->timestamp('entered_at')->nullable();
            $table->foreignId('validated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('validator_sim_role', 30)->nullable();
            $table->timestamp('validated_at')->nullable();
            $table->text('validation_note')->nullable();
            $table->text('unvalidated_reason')->nullable();
            $table->timestamps();
            $table->unique(['sim_workspace_id', 'sim_quality_indicator_id', 'sim_quality_unit_id', 'period_start'], 'sim_qm_unique');
        });

        Schema::create('sim_quality_trend_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_quality_indicator_id')->constrained()->cascadeOnDelete();
            $table->date('period_start');
            $table->text('note');
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('author_sim_role', 30)->nullable();
            $table->timestamps();
            $table->unique(['sim_workspace_id', 'sim_quality_indicator_id', 'period_start'], 'sim_qtn_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sim_quality_trend_notes');
        Schema::dropIfExists('sim_quality_measurements');
        Schema::dropIfExists('sim_quality_imports');
        Schema::dropIfExists('sim_quality_indicators');
        Schema::dropIfExists('sim_quality_units');
    }
};
