<?php

namespace App\Models;

use App\Enums\LabAuditItemStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu butir pemeriksaan audit kelayakan (Lampiran 1) dengan bukti objektif, risiko, dan rekomendasi.
 */
#[Fillable(['lab_audit_id', 'aspect', 'position', 'item_text', 'status', 'evidence', 'risk', 'recommendation', 'file_path', 'file_name'])]
class LabAuditItem extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['status' => LabAuditItemStatus::class];
    }

    /**
     * @return BelongsTo<LabAudit, $this>
     */
    public function audit(): BelongsTo
    {
        return $this->belongsTo(LabAudit::class, 'lab_audit_id');
    }
}
