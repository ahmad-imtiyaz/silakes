<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Gambar tampilan yang bisa diganti Kepala Lab (AGENT.md §8.4).
 */
#[Fillable(['slot', 'path', 'alt_text', 'updated_by'])]
class SiteImage extends Model
{
    /**
     * @return BelongsTo<User, $this>
     */
    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
