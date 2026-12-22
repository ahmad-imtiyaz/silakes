<?php

namespace App\Simulation;

use App\Enums\SimAbility;
use App\Models\SimWorkspace;
use Illuminate\Database\Eloquent\Model;
use LogicException;

/**
 * Paket alat yang dipakai semua action simulasi: workspace & peran aktif, cek izin,
 * jejak aktivitas, penomoran, dan pencarian tarif.
 */
class SimContext
{
    public function __construct(
        public readonly CurrentWorkspace $current,
        public readonly SimGate $gate,
        public readonly SimActivity $activity,
        public readonly SimNumberGenerator $numbers,
        public readonly TariffResolver $tariffs,
    ) {}

    public function workspace(): SimWorkspace
    {
        return $this->current->get() ?? throw new LogicException('Tindakan simulasi harus dijalankan di dalam workspace.');
    }

    public function authorize(SimAbility $ability): void
    {
        $this->gate->authorize($ability);
    }

    /**
     * Pengaman tambahan: data yang diolah harus milik workspace aktif.
     */
    public function assertInWorkspace(Model ...$models): void
    {
        foreach ($models as $model) {
            if ((int) $model->getAttribute('sim_workspace_id') !== $this->workspace()->id) {
                throw new LogicException('Data '.class_basename($model).' bukan milik workspace aktif.');
            }
        }
    }
}
