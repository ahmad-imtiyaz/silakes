<?php

namespace App\Models;

use App\Enums\LabActionSource;
use App\Enums\LabActionStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Rencana tindak lanjut temuan (Panduan Lampiran 4): temuan/kesenjangan, risiko/dampak, tindakan korektif,
 * PIC, target waktu, bukti penyelesaian.
 */
#[Fillable(['number', 'academic_term_id', 'source_type', 'source_id', 'source_label', 'finding', 'risk', 'corrective_action', 'pic_id', 'due_on', 'status', 'evidence', 'evidence_file_path', 'evidence_file_name', 'completed_at', 'verified_at', 'verified_by', 'verify_note', 'created_by'])]
class LabActionPlan extends Model
{
    public const DISK = 'local';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'source_type' => LabActionSource::class,
            'status' => LabActionStatus::class,
            'due_on' => 'date',
            'completed_at' => 'datetime',
            'verified_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function pic(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pic_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    /**
     * @return BelongsTo<AcademicTerm, $this>
     */
    public function term(): BelongsTo
    {
        return $this->belongsTo(AcademicTerm::class, 'academic_term_id');
    }

    /**
     * @param  Builder<LabActionPlan>  $query
     * @param  int|list<int>  $id
     */
    public function scopeFromSource(Builder $query, LabActionSource $source, int|array $id): void
    {
        $query->where('source_type', $source->value)->whereIn('source_id', (array) $id);
    }

    public function hasPicAndTarget(): bool
    {
        return $this->pic_id !== null && $this->due_on !== null;
    }

    public function isOverdue(): bool
    {
        return $this->status !== LabActionStatus::Done && $this->due_on !== null && $this->due_on->lt(today());
    }
}
