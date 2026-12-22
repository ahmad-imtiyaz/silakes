<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kolom identitas kampus untuk pengguna: NIM (mahasiswa), NIDN (dosen),
 * status aktif, waktu login terakhir, foto profil, dan soft delete.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('nim', 20)->nullable()->unique()->after('email');
            $table->string('nidn', 20)->nullable()->unique()->after('nim');
            $table->string('avatar_path')->nullable()->after('password');
            $table->boolean('is_active')->default(true)->after('avatar_path');
            $table->timestamp('last_login_at')->nullable()->after('is_active');
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['nim']);
            $table->dropUnique(['nidn']);
            $table->dropColumn(['nim', 'nidn', 'avatar_path', 'is_active', 'last_login_at', 'deleted_at']);
        });
    }
};
