<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Cadangan & pemulihan (Langkah 20, docs/erd/16-cadangan-pemulihan.md): daftar berkas cadangan,
 * catatan uji pemulihan pada ruang uji, dan riwayat pemulihan ruang simulasi sesi praktik.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('backups', function (Blueprint $table) {
            $table->id();
            $table->string('file_name')->unique();
            $table->string('path');
            $table->unsignedBigInteger('size_bytes')->default(0);
            $table->string('kind', 20);
            $table->string('status', 20);
            $table->unsignedInteger('tables_count')->default(0);
            $table->unsignedBigInteger('rows_count')->default(0);
            $table->unsignedInteger('files_count')->default(0);
            $table->json('manifest')->nullable();
            $table->text('error')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('restore_tests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('backup_id')->constrained()->cascadeOnDelete();
            $table->string('status', 20);
            $table->json('checks');
            $table->json('tables');
            $table->unsignedInteger('duration_ms')->default(0);
            $table->text('notes')->nullable();
            $table->foreignId('tested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('workspace_restores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('backup_id')->nullable()->constrained()->nullOnDelete();
            $table->string('backup_file_name');
            $table->timestamp('backup_created_at');
            $table->foreignId('restore_test_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_workspace_archive_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('rows_restored')->default(0);
            $table->text('reason');
            $table->foreignId('restored_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('workspace_restores');
        Schema::dropIfExists('restore_tests');
        Schema::dropIfExists('backups');
    }
};
