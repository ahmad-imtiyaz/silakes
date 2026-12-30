<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Riwayat revisi dokumen terkendali: setiap unggahan berkas baru menambah satu baris.
 */
#[Fillable(['controlled_document_id', 'revision', 'effective_on', 'file_path', 'file_name', 'change_note', 'uploaded_by'])]
class ControlledDocumentRevision extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['effective_on' => 'date'];
    }

    /**
     * @return BelongsTo<ControlledDocument, $this>
     */
    public function document(): BelongsTo
    {
        return $this->belongsTo(ControlledDocument::class, 'controlled_document_id')->withTrashed();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
