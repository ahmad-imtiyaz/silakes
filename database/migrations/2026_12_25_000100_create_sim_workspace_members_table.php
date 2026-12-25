<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Anggota setiap ruang simulasi, dibekukan saat sesi disiapkan.
 *
 * Sebelumnya anggota dibaca langsung dari kelompok, sehingga mengubah susunan kelompok di tengah
 * semester ikut memindahkan akses dan nilai sesi lama. Dengan tabel ini, perubahan kelompok hanya
 * berlaku untuk sesi yang disiapkan sesudahnya.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sim_workspace_members', function (Blueprint $table) {
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->primary(['sim_workspace_id', 'user_id']);
        });

        // Isi dari data yang sudah ada: pemilik individu, atau anggota kelompok saat ini.
        DB::table('sim_workspaces')->orderBy('id')->each(function (object $workspace) {
            $userIds = $workspace->owner_type === 'user'
                ? [$workspace->owner_id]
                : DB::table('practicum_group_user')->where('practicum_group_id', $workspace->owner_id)->pluck('user_id')->all();

            DB::table('sim_workspace_members')->insertOrIgnore(array_map(
                fn ($userId) => ['sim_workspace_id' => $workspace->id, 'user_id' => $userId],
                $userIds,
            ));
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sim_workspace_members');
    }
};
