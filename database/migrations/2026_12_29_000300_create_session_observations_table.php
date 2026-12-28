<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pantau sesi langsung (Langkah 19, docs/erd/15-pantau-sesi.md): catatan observasi dosen selama sesi,
 * dan indeks jejak aktivitas agar pembaruan halaman pantau tiap 10 detik tetap ringan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('session_observations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('practicum_session_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_workspace_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('author_id')->constrained('users');
            $table->text('note');
            $table->timestamps();
        });

        Schema::table('activity_log', function (Blueprint $table) {
            $table->index(['log_name', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::table('activity_log', function (Blueprint $table) {
            $table->dropIndex(['log_name', 'created_at']);
        });

        Schema::dropIfExists('session_observations');
    }
};
