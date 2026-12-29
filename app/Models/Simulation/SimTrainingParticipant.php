<?php

namespace App\Models\Simulation;

use App\Enums\TrainingNeedSource;
use App\Enums\TrainingResult;
use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Peserta pelatihan: asal kebutuhannya (P-1, P-2, atau di luar daftar + alasan), hasil, dan sertifikat
 * yang tercatat di register dokumen bila lulus.
 */
#[Fillable(['sim_workspace_id', 'sim_training_id', 'sim_employee_id', 'need_source', 'note', 'result', 'result_note', 'sim_employee_document_id'])]
class SimTrainingParticipant extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'need_source' => TrainingNeedSource::class,
            'result' => TrainingResult::class,
        ];
    }

    /**
     * @return BelongsTo<SimTraining, $this>
     */
    public function training(): BelongsTo
    {
        return $this->belongsTo(SimTraining::class, 'sim_training_id');
    }

    /**
     * @return BelongsTo<SimEmployee, $this>
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(SimEmployee::class, 'sim_employee_id')->withTrashed();
    }

    /**
     * @return BelongsTo<SimEmployeeDocument, $this>
     */
    public function certificate(): BelongsTo
    {
        return $this->belongsTo(SimEmployeeDocument::class, 'sim_employee_document_id');
    }
}
