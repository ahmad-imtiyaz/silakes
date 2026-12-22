<?php

namespace App\Models\Concerns;

use App\Models\Scopes\WorkspaceScope;
use App\Models\SimWorkspace;
use App\Simulation\CurrentWorkspace;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Dipakai semua model Sim*: data milik satu workspace (sandbox).
 *
 * - Query otomatis difilter ke workspace aktif (WorkspaceScope).
 * - Data baru otomatis diberi sim_workspace_id dari workspace aktif.
 * - Menyimpan data tanpa workspace ditolak, supaya tidak ada data simulasi "yatim".
 */
trait BelongsToWorkspace
{
    public static function bootBelongsToWorkspace(): void
    {
        static::addGlobalScope(new WorkspaceScope);

        static::creating(function (self $model): void {
            if ($model->getAttribute('sim_workspace_id') === null) {
                $model->setAttribute('sim_workspace_id', app(CurrentWorkspace::class)->id());
            }

            if ($model->getAttribute('sim_workspace_id') === null) {
                throw new LogicException(static::class.' harus dibuat di dalam workspace simulasi.');
            }
        });
    }

    /**
     * @return BelongsTo<SimWorkspace, $this>
     */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(SimWorkspace::class, 'sim_workspace_id');
    }

    /**
     * Query eksplisit untuk workspace tertentu (dipakai halaman dosen/pantau sesi).
     *
     * @param  Builder<static>  $query
     */
    public function scopeForWorkspace(Builder $query, SimWorkspace|int $workspace): void
    {
        $query->withoutGlobalScope(WorkspaceScope::class)
            ->where($this->qualifyColumn('sim_workspace_id'), $workspace instanceof SimWorkspace ? $workspace->id : $workspace);
    }
}
