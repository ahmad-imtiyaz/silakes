<?php

namespace App\Actions\Simulation\Hr;

use App\Enums\SimAbility;
use App\Enums\WorkloadAnalysisStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimWorkloadAnalysis;
use App\Simulation\Hr\StaffCounter;
use App\Simulation\Hr\WorkloadCalculator;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Bagian SDM memfinalisasi lembar ABK: kebutuhan dan tenaga tersedia (pegawai aktif profesi itu di
 * unit itu) dibekukan, lalu usulan tenaga ditetapkan. Usulan kosong = sesuai hitungan; usulan yang
 * berbeda dari hitungan wajib disertai keterangan (rancangan 13, *Aturan lain untuk lembar ABK*).
 */
class FinalizeWorkloadAnalysis
{
    public function __construct(private SimContext $sim, private WorkloadCalculator $calculator, private StaffCounter $staff) {}

    public function handle(SimWorkloadAnalysis $analysis): SimWorkloadAnalysis
    {
        $this->sim->authorize(SimAbility::ManageWorkload);
        $this->sim->assertInWorkspace($analysis);

        return DB::transaction(function () use ($analysis): SimWorkloadAnalysis {
            $analysis = SimWorkloadAnalysis::query()->with(['activities', 'serviceUnit'])->lockForUpdate()->findOrFail($analysis->id);

            if (! $analysis->isDraft()) {
                throw new BusinessRuleException("Lembar ABK {$analysis->analysis_number} sudah final.");
            }

            $result = $this->calculator->forAnalysis($analysis);
            $available = $this->staff->available($analysis->sim_service_unit_id, $analysis->profession);
            $suggested = $result->suggestedChange($available);
            $proposed = $analysis->proposed_change ?? $suggested;

            if ($proposed !== $suggested && $analysis->proposal_note === null) {
                throw new BusinessRuleException("Usulan tenaga ({$this->signed($proposed)}) berbeda dari hitungan ({$this->signed($suggested)}). Tulis keterangan usulan sebelum finalisasi.");
            }

            $analysis->update([
                'required_staff' => $result->required,
                'available_staff' => $available,
                'proposed_change' => $proposed,
                'status' => WorkloadAnalysisStatus::Final,
                'finalized_by' => auth()->id(),
                'finalized_at' => now(),
            ]);

            $this->sim->activity->log('workload_finalized', "Memfinalisasi lembar ABK {$analysis->analysis_number} {$analysis->profession} {$analysis->serviceUnit->name}", $analysis, [
                'required' => $result->required,
                'required_rounded' => $result->requiredRounded,
                'available' => $available,
                'gap' => $result->gap($available),
                'proposed_change' => $proposed,
            ]);

            return $analysis;
        });
    }

    private function signed(int $value): string
    {
        return $value > 0 ? "+{$value}" : (string) $value;
    }
}
