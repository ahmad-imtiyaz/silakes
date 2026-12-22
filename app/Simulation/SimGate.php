<?php

namespace App\Simulation;

use App\Enums\SimAbility;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * Lapis kedua hak akses: apakah peran simulasi yang sedang aktif boleh melakukan sebuah tindakan.
 * (Lapis pertama adalah Policy: apakah pengguna boleh masuk workspace ini.)
 */
class SimGate
{
    /**
     * Dosen pengampu hanya membaca: isi klinis dan laporan, tanpa mengubah data.
     */
    private const SUPERVISOR_ABILITIES = [SimAbility::ViewClinicalContent, SimAbility::ViewReports, SimAbility::ViewSourceData];

    public function __construct(private CurrentWorkspace $current) {}

    public function allows(SimAbility $ability): bool
    {
        if (! $this->current->has()) {
            return false;
        }

        if ($this->current->isSupervisor()) {
            return in_array($ability, self::SUPERVISOR_ABILITIES, true);
        }

        return $this->current->role()?->can($ability) ?? false;
    }

    public function denies(SimAbility $ability): bool
    {
        return ! $this->allows($ability);
    }

    /**
     * @throws AuthorizationException
     */
    public function authorize(SimAbility $ability): void
    {
        if ($this->allows($ability)) {
            return;
        }

        $who = $this->current->isSupervisor()
            ? 'Dosen pengampu (mode baca)'
            : ($this->current->role() !== null ? 'Peran '.$this->current->role()->label() : 'Anda');

        throw new AuthorizationException("{$who} tidak berhak {$ability->label()}.");
    }
}
