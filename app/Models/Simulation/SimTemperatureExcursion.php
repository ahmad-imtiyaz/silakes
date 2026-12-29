<?php

namespace App\Models\Simulation;

use App\Enums\ExcursionDirection;
use App\Enums\TemperatureExcursionStatus;
use App\Models\Concerns\BelongsToWorkspace;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Penyimpangan suhu U-05C (PSU-): rangkaian bacaan berurutan di luar batas pada satu titik pantau.
 * `ended_at` null = masih berlangsung (atau lama belum diketahui). `affected_batches` dibekukan saat terdeteksi:
 * bets bersaldo di lokasi titik yang kondisi simpan barangnya sama dengan titik itu. `batch_decisions` = keputusan
 * petugas per bets (tahan/tetap dipakai + alasan + nomor TTH-). Aplikasi tidak menilai kelayakan barang.
 */
#[Fillable(['sim_workspace_id', 'sim_facility_id', 'excursion_number', 'sim_temperature_point_id', 'direction', 'started_at', 'ended_at', 'peak_temp', 'duration_minutes', 'reading_count', 'affected_batches', 'detected_at', 'suspected_cause', 'immediate_action', 'batch_decisions', 'status', 'handled_at', 'handled_by', 'handler_sim_role', 'verified_at', 'verified_by', 'verification_note'])]
class SimTemperatureExcursion extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'direction' => ExcursionDirection::class,
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
            'peak_temp' => 'decimal:1',
            'duration_minutes' => 'integer',
            'reading_count' => 'integer',
            'affected_batches' => 'array',
            'detected_at' => 'datetime',
            'batch_decisions' => 'array',
            'status' => TemperatureExcursionStatus::class,
            'handled_at' => 'datetime',
            'verified_at' => 'datetime',
        ];
    }

    public function isOngoing(): bool
    {
        return $this->ended_at === null;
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
    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
