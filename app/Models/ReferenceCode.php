<?php

namespace App\Models;

use App\Enums\ReferenceCodeSystem;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Kode diagnosis/tindakan LATIHAN (global, hanya-baca).
 */
#[Fillable(['system', 'code', 'description'])]
class ReferenceCode extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'system' => ReferenceCodeSystem::class,
        ];
    }
}
