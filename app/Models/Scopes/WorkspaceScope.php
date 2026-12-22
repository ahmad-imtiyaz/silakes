<?php

namespace App\Models\Scopes;

use App\Simulation\CurrentWorkspace;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * Membatasi query model Sim* ke workspace yang sedang aktif.
 *
 * Bila tidak ada workspace aktif (mis. halaman dosen yang melihat beberapa kelompok),
 * scope tidak memfilter: halaman seperti itu WAJIB memakai ->forWorkspace($workspace)
 * secara eksplisit dan dilindungi Policy.
 *
 * @implements Scope<Model>
 */
class WorkspaceScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $workspaceId = app(CurrentWorkspace::class)->id();

        if ($workspaceId !== null) {
            $builder->where($model->qualifyColumn('sim_workspace_id'), $workspaceId);
        }
    }
}
