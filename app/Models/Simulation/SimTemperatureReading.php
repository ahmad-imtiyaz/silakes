<?php

namespace App\Models\Simulation;

use App\Enums\TemperatureSource;
use App\Models\Concerns\BelongsToWorkspace;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu bacaan suhu di titik pantau: dari sensor tiruan (tiap 30 menit) atau dicatat manual petugas.
 */
#[Fillable(['sim_workspace_id', 'sim_temperature_point_id', 'read_at', 'temperature', 'source', 'recorded_by', 'recorder_sim_role', 'note'])]
class SimTemperatureReading extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
            'temperature' => 'decimal:1',
            'source' => TemperatureSource::class,
        ];
    }

    /**
     * @return BelongsTo<SimTemperaturePoint, $this>
     */
    public function point(): BelongsTo
    {
        return $this->belongsTo(SimTemperaturePoint::class, 'sim_temperature_point_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
