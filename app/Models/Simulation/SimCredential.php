<?php

namespace App\Models\Simulation;

use App\Enums\CredentialKind;
use App\Enums\CredentialStatus;
use App\Models\Concerns\BelongsToWorkspace;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Berkas kredensial tenaga kesehatan (KRD-): pemeriksaan KR-1/KR-2 oleh Bagian SDM, rekomendasi kewenangan
 * oleh Kepala Unit, lalu Surat Penugasan Klinis (SPK-) yang ditetapkan Pimpinan (berlaku 3 tahun, angka
 * latihan). SPK lama yang tergantikan rekredensial tetap berlaku sampai sehari sebelum SPK baru.
 */
#[Fillable(['sim_workspace_id', 'credential_number', 'sim_employee_id', 'kind', 'status', 'checks', 'spk_number', 'valid_from', 'valid_until', 'superseded_on', 'is_history', 'prepared_by', 'preparer_sim_role', 'submitted_at', 'recommended_by', 'recommender_sim_role', 'recommended_at', 'recommendation_note', 'decided_by', 'decider_sim_role', 'decided_at', 'decision_note'])]
class SimCredential extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kind' => CredentialKind::class,
            'status' => CredentialStatus::class,
            'checks' => 'array',
            'valid_from' => 'date',
            'valid_until' => 'date',
            'superseded_on' => 'date',
            'is_history' => 'boolean',
            'submitted_at' => 'datetime',
            'recommended_at' => 'datetime',
            'decided_at' => 'datetime',
        ];
    }

    /** Sudah menjadi SPK (berlaku, berakhir, atau digantikan). */
    public function hasSpk(): bool
    {
        return $this->spk_number !== null && in_array($this->status, [CredentialStatus::Established, CredentialStatus::Superseded], true);
    }

    /** Berkas yang masih berjalan (belum ditetapkan atau ditolak). */
    public function isInProgress(): bool
    {
        return in_array($this->status, [CredentialStatus::Draft, CredentialStatus::Submitted, CredentialStatus::Recommended, CredentialStatus::Returned], true);
    }

    /** Hari terakhir SPK ini berlaku: tanggal akhir, atau sehari sebelum SPK pengganti berlaku. */
    public function effectiveUntil(): ?CarbonImmutable
    {
        if ($this->valid_until === null) {
            return null;
        }

        $until = CarbonImmutable::instance($this->valid_until)->startOfDay();

        return $this->superseded_on !== null ? $until->min(CarbonImmutable::instance($this->superseded_on)->subDay()->startOfDay()) : $until;
    }

    /** SPK berlaku pada tanggal itu. */
    public function isValidOn(CarbonInterface $date): bool
    {
        if (! $this->hasSpk() || $this->valid_from === null) {
            return false;
        }

        $day = CarbonImmutable::parse($date->format('Y-m-d'));
        $until = $this->effectiveUntil();

        return $this->valid_from->lte($day) && $until !== null && $until->gte($day);
    }

    /**
     * @return BelongsTo<SimEmployee, $this>
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(SimEmployee::class, 'sim_employee_id')->withTrashed();
    }

    /**
     * @return HasMany<SimCredentialPrivilege, $this>
     */
    public function privileges(): HasMany
    {
        return $this->hasMany(SimCredentialPrivilege::class, 'sim_credential_id')->orderBy('position');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function preparer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'prepared_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function recommender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recommended_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }
}
