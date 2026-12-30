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
    private const SUPERVISOR_ABILITIES = [SimAbility::ViewClinicalContent, SimAbility::ViewReports, SimAbility::ViewSourceData, SimAbility::ViewStock, SimAbility::ViewInventoryDashboard, SimAbility::ViewFinance, SimAbility::ViewReconciliation, SimAbility::ViewLedger, SimAbility::ViewPayroll, SimAbility::ViewClaims, SimAbility::ViewFinancialStatements, SimAbility::ViewHr, SimAbility::ViewHrPlanning, SimAbility::ViewSchedule, SimAbility::ViewAttendance, SimAbility::ViewHrDashboard, SimAbility::ViewPuskesmas, SimAbility::ViewQuality, SimAbility::ViewQualityDashboard, SimAbility::ViewIncidentRegister, SimAbility::ViewIncidentDetails];

    /** Kemampuan membaca saja: satu-satunya yang tetap berlaku di mode baca anggota. */
    private const READ_ABILITIES = self::SUPERVISOR_ABILITIES;

    public function __construct(private CurrentWorkspace $current) {}

    public function allows(SimAbility $ability): bool
    {
        if (! $this->current->has()) {
            return false;
        }

        if ($this->current->isSupervisor()) {
            return in_array($ability, self::SUPERVISOR_ABILITIES, true);
        }

        if ($this->current->isReadOnly() && ! in_array($ability, self::READ_ABILITIES, true)) {
            return false;
        }

        return $this->current->role()?->can($ability) ?? false;
    }

    /**
     * Boleh membuka menu/halaman yang berkaitan dengan kemampuan ini. Sama dengan allows(),
     * kecuali di mode baca anggota: halaman perannya tetap terbuka walau tombolnya nonaktif.
     */
    public function canView(SimAbility $ability): bool
    {
        if ($this->current->isReadOnly() && ! $this->current->isSupervisor()) {
            return $this->current->role()?->can($ability) ?? false;
        }

        return $this->allows($ability);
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

        $who = match (true) {
            $this->current->isSupervisor() => 'Dosen pengampu (mode baca)',
            $this->current->isReadOnly() => 'Mode baca',
            $this->current->role() !== null => 'Peran '.$this->current->role()->label(),
            default => 'Anda',
        };

        throw new AuthorizationException("{$who} tidak berhak {$ability->label()}.");
    }
}
