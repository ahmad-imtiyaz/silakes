<?php

namespace App\Models\Simulation;

use App\Enums\ExchangeStatus;
use App\Enums\ExchangeType;
use App\Models\Concerns\BelongsToWorkspace;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu percobaan ke penerima tiruan U-03: kirim data kunjungan, atau cek kepesertaan JKN.
 * Log hanya bertambah; request adalah salinan pesan saat dikirim, response jawaban penerima tiruan.
 *
 * @property array<string, mixed> $request
 * @property array<string, mixed> $response
 */
#[Fillable(['sim_workspace_id', 'sim_facility_id', 'type', 'sim_visit_id', 'sim_patient_id', 'reference', 'status', 'summary', 'request', 'response', 'sent_by', 'sim_role'])]
class SimExchangeLog extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => ExchangeType::class,
            'status' => ExchangeStatus::class,
            'request' => 'array',
            'response' => 'array',
        ];
    }

    public function succeeded(): bool
    {
        return $this->status === ExchangeStatus::Success;
    }

    /** Pengiriman berhasil untuk kunjungan ini (null bila belum pernah terkirim). */
    public static function sentFor(SimVisit $visit): ?self
    {
        return self::query()
            ->where('type', ExchangeType::VisitBundle->value)
            ->where('sim_visit_id', $visit->id)
            ->where('status', ExchangeStatus::Success->value)
            ->first();
    }

    /**
     * @return BelongsTo<SimFacility, $this>
     */
    public function facility(): BelongsTo
    {
        return $this->belongsTo(SimFacility::class, 'sim_facility_id');
    }

    /**
     * @return BelongsTo<SimVisit, $this>
     */
    public function visit(): BelongsTo
    {
        return $this->belongsTo(SimVisit::class, 'sim_visit_id');
    }

    /**
     * @return BelongsTo<SimPatient, $this>
     */
    public function patient(): BelongsTo
    {
        return $this->belongsTo(SimPatient::class, 'sim_patient_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sent_by');
    }
}
