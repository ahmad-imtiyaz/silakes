<?php

namespace App\Actions\Simulation\Quality;

use App\Enums\QualityActionSource;
use App\Enums\RcaStatus;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimQualityAction;
use App\Models\Simulation\SimRcaSheet;
use App\Simulation\SimContext;

/**
 * Memfinalkan lembar RCA: kronologi, faktor penyebab dengan bukti, analisis "mengapa" bertingkat (≥ 2),
 * akar masalah, rekomendasi, dan paling sedikit satu tindak lanjut ber-PJ + tenggat ("membuat tindakan
 * yang tertaut ke laporan"). Lembar final dibekukan.
 */
class FinalizeRcaSheet
{
    public function __construct(private SimContext $sim) {}

    public function handle(SimRcaSheet $rca): SimRcaSheet
    {
        $this->sim->authorize(SimAbility::ReviewIncidents);
        QualityRules::facility();
        $this->sim->assertInWorkspace($rca);

        if ($rca->status !== RcaStatus::Draft) {
            throw new BusinessRuleException("Lembar {$rca->rca_number} sudah final.");
        }

        $missing = array_keys(array_filter([
            'kronologi' => count($rca->timeline ?? []) < 1,
            'faktor penyebab beserta bukti' => count($rca->causes ?? []) < 1,
            'analisis "mengapa" paling sedikit dua tingkat' => count($rca->whys ?? []) < 2,
            'akar masalah' => blank($rca->root_cause),
            'rekomendasi' => blank($rca->recommendation),
        ]));

        if ($missing !== []) {
            throw new BusinessRuleException('Lengkapi dulu: '.implode(', ', $missing).'.');
        }

        if (! SimQualityAction::query()->fromSource(QualityActionSource::Rca, $rca->id)->exists()) {
            throw new BusinessRuleException('Buat paling sedikit satu tindak lanjut dari RCA ini (penanggung jawab + tenggat) sebelum difinalkan.');
        }

        $rca->update([
            'status' => RcaStatus::Final,
            'finalized_by' => auth()->id(),
            'finalizer_sim_role' => $this->sim->current->role()?->value,
            'finalized_at' => now(),
        ]);

        $this->sim->activity->log('rca_finalized', "Memfinalkan lembar {$rca->rca_number} insiden {$rca->incident->incident_number}", $rca);

        return $rca;
    }
}
