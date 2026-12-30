<?php

namespace App\Models;

use App\Enums\ControlledDocumentState;
use App\Enums\ControlledDocumentType;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Dokumen terkendali lab (daftar kendali dokumen, Panduan Bab 9.1 indikator 1). Berkas revisi berlaku
 * disimpan di disk privat; revisi lama di riwayat `controlled_document_revisions`.
 */
#[Fillable(['code', 'title', 'type', 'revision', 'effective_on', 'review_on', 'owner_id', 'is_required', 'status', 'file_path', 'file_name', 'notes'])]
class ControlledDocument extends Model
{
    use SoftDeletes;

    public const DISK = 'local';

    /** Tinjau ulang bawaan: satu tahun setelah tanggal berlaku. */
    public const REVIEW_MONTHS = 12;

    /** Peringatan "segera ditinjau" sebelum tanggal tinjau ulang. */
    public const REVIEW_SOON_DAYS = 30;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => ControlledDocumentType::class,
            'effective_on' => 'date',
            'review_on' => 'date',
            'is_required' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /**
     * @return HasMany<ControlledDocumentRevision, $this>
     */
    public function revisions(): HasMany
    {
        return $this->hasMany(ControlledDocumentRevision::class)->orderByDesc('revision');
    }

    public function isWithdrawn(): bool
    {
        return $this->status === 'withdrawn';
    }

    /**
     * Keadaan dokumen pada tanggal tertentu: dicabut, belum ada berkas, belum berlaku, perlu ditinjau ulang, atau berlaku.
     */
    public function stateOn(?CarbonInterface $date = null): ControlledDocumentState
    {
        $date ??= today();

        return match (true) {
            $this->isWithdrawn() => ControlledDocumentState::Withdrawn,
            $this->file_path === null || $this->effective_on === null => ControlledDocumentState::Missing,
            $this->effective_on->gt($date) => ControlledDocumentState::Pending,
            $this->review_on !== null && $this->review_on->lt($date->copy()->startOfDay()) => ControlledDocumentState::ReviewDue,
            default => ControlledDocumentState::Active,
        };
    }

    public function reviewSoon(): bool
    {
        return $this->stateOn() === ControlledDocumentState::Active && $this->review_on !== null
            && $this->review_on->lte(today()->addDays(self::REVIEW_SOON_DAYS));
    }
}
