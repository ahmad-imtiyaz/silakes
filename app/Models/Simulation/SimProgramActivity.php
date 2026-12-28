<?php

namespace App\Models\Simulation;

use App\Enums\ActivitySetting;
use App\Models\Concerns\BelongsToWorkspace;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Kegiatan program yang sudah dilaksanakan (KGT-), dalam atau luar gedung, boleh menunjuk baris RPK
 * yang dilaksanakannya (tanpa baris RPK = "di luar rencana").
 */
#[Fillable(['sim_workspace_id', 'activity_number', 'sim_program_id', 'sim_activity_plan_line_id', 'activity_kind', 'setting', 'held_on', 'sim_region_id', 'sim_network_unit_id', 'sim_service_unit_id', 'executor_employee_id', 'result_summary', 'follow_up', 'recorded_by', 'recorder_sim_role'])]
class SimProgramActivity extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'setting' => ActivitySetting::class,
            'held_on' => 'date',
        ];
    }

    /**
     * @return BelongsTo<SimProgram, $this>
     */
    public function program(): BelongsTo
    {
        return $this->belongsTo(SimProgram::class, 'sim_program_id');
    }

    /**
     * @return BelongsTo<SimActivityPlanLine, $this>
     */
    public function planLine(): BelongsTo
    {
        return $this->belongsTo(SimActivityPlanLine::class, 'sim_activity_plan_line_id');
    }

    /**
     * @return BelongsTo<SimRegion, $this>
     */
    public function region(): BelongsTo
    {
        return $this->belongsTo(SimRegion::class, 'sim_region_id');
    }

    /**
     * @return BelongsTo<SimNetworkUnit, $this>
     */
    public function networkUnit(): BelongsTo
    {
        return $this->belongsTo(SimNetworkUnit::class, 'sim_network_unit_id');
    }

    /**
     * @return BelongsTo<SimServiceUnit, $this>
     */
    public function serviceUnit(): BelongsTo
    {
        return $this->belongsTo(SimServiceUnit::class, 'sim_service_unit_id');
    }

    /**
     * @return BelongsTo<SimEmployee, $this>
     */
    public function executor(): BelongsTo
    {
        return $this->belongsTo(SimEmployee::class, 'executor_employee_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    /**
     * @return HasMany<SimActivityParticipant, $this>
     */
    public function participants(): HasMany
    {
        return $this->hasMany(SimActivityParticipant::class);
    }
}
