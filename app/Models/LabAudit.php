<?php

namespace App\Models;

use App\Enums\LabAuditItemStatus;
use App\Enums\LabAuditStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Audit kelayakan lab per semester (Panduan Lampiran 1, Bab 9.2 butir 3).
 */
#[Fillable(['number', 'academic_term_id', 'audited_on', 'auditor_name', 'scope', 'conclusion', 'status', 'finalized_at', 'finalized_by', 'created_by'])]
class LabAudit extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'audited_on' => 'date',
            'status' => LabAuditStatus::class,
            'finalized_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<AcademicTerm, $this>
     */
    public function term(): BelongsTo
    {
        return $this->belongsTo(AcademicTerm::class, 'academic_term_id');
    }

    /**
     * @return HasMany<LabAuditItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(LabAuditItem::class)->orderBy('aspect')->orderBy('position');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function finalizer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'finalized_by');
    }

    public function isFinal(): bool
    {
        return $this->status === LabAuditStatus::Final;
    }

    /**
     * Ringkasan butir: sesuai, belum, N/A, belum dinilai, dan persen sesuai = sesuai ÷ (sesuai + belum).
     *
     * @return array{conforming: int, nonconforming: int, not_applicable: int, unrated: int, total: int, percent: float|null}
     */
    public function tally(?string $aspect = null): array
    {
        $items = $this->items->when($aspect !== null, fn ($c) => $c->where('aspect', $aspect));
        $yes = $items->where('status', LabAuditItemStatus::Conforming)->count();
        $no = $items->where('status', LabAuditItemStatus::Nonconforming)->count();

        return [
            'conforming' => $yes,
            'nonconforming' => $no,
            'not_applicable' => $items->where('status', LabAuditItemStatus::NotApplicable)->count(),
            'unrated' => $items->whereNull('status')->count(),
            'total' => $items->count(),
            'percent' => $yes + $no > 0 ? round($yes / ($yes + $no) * 100, 2) : null,
        ];
    }
}
