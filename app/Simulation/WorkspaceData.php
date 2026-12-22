<?php

namespace App\Simulation;

use App\Models\SimWorkspace;
use Illuminate\Support\Facades\DB;

/**
 * Membaca (untuk arsip) dan mengosongkan (untuk reset) seluruh data simulasi satu workspace.
 */
class WorkspaceData
{
    /**
     * Salinan lengkap data workspace, per tabel.
     *
     * @return array<string, list<array<string, mixed>>>
     */
    public function snapshot(SimWorkspace $workspace): array
    {
        $tables = [];

        foreach ([...SimTables::inDependencyOrder(), 'step_progress'] as $table) {
            $tables[$table] = array_values(DB::table($table)
                ->where('sim_workspace_id', $workspace->id)
                ->orderBy('id')
                ->get()
                ->map(fn (object $row): array => get_object_vars($row))
                ->all());
        }

        return $tables;
    }

    /**
     * Hapus semua data simulasi workspace, dari tabel turunan ke tabel induk.
     */
    public function wipe(SimWorkspace $workspace): void
    {
        DB::transaction(function () use ($workspace): void {
            // Koreksi pembayaran menunjuk ke pembayaran lain di tabel yang sama.
            DB::table('sim_payments')->where('sim_workspace_id', $workspace->id)->update(['corrects_payment_id' => null]);

            foreach (array_reverse(SimTables::inDependencyOrder()) as $table) {
                DB::table($table)->where('sim_workspace_id', $workspace->id)->delete();
            }
        });
    }
}
