<?php

namespace App\Actions\Simulation\MedicalRecords;

use App\Enums\RecordAccessAction;
use App\Enums\SimAbility;
use App\Models\Simulation\SimMedicalRecord;
use App\Models\Simulation\SimRecordAccessLog;
use App\Simulation\SimContext;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * Pintu masuk ke isi klinis RME. Setiap percobaan dicatat di log akses, termasuk yang
 * DITOLAK (uji kerahasiaan U-02: petugas loket tidak bisa melihat isi klinis).
 */
class AccessClinicalContent
{
    public const SUPERVISOR_ROLE = 'supervisor';

    public function __construct(private SimContext $sim) {}

    /**
     * Catat percobaan akses lalu kembalikan apakah peran aktif boleh melihat isi klinis.
     */
    public function attempt(SimMedicalRecord $record, RecordAccessAction $action = RecordAccessAction::View): bool
    {
        $this->sim->assertInWorkspace($record);

        $allowed = $this->sim->gate->allows(SimAbility::ViewClinicalContent);
        $this->log($record, $action, $allowed);

        return $allowed;
    }

    /**
     * @throws AuthorizationException
     */
    public function authorize(SimMedicalRecord $record, RecordAccessAction $action = RecordAccessAction::View): void
    {
        if (! $this->attempt($record, $action)) {
            $this->sim->authorize(SimAbility::ViewClinicalContent);
        }
    }

    public function log(SimMedicalRecord $record, RecordAccessAction $action, bool $allowed): SimRecordAccessLog
    {
        $current = $this->sim->current;

        return SimRecordAccessLog::query()->create([
            'sim_medical_record_id' => $record->id,
            'user_id' => auth()->id(),
            'sim_role' => $current->isSupervisor() ? self::SUPERVISOR_ROLE : ($current->role()->value ?? 'none'),
            'action' => $action,
            'was_allowed' => $allowed,
            'accessed_at' => now(),
        ]);
    }
}
