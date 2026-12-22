<?php

namespace App\Models;

use App\Enums\ChecklistType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Templat checklist kesiapan/penutupan/K3.
 */
#[Fillable(['type', 'name', 'items'])]
class ChecklistTemplate extends Model
{
    use SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => ChecklistType::class,
            'items' => 'array',
        ];
    }

    /**
     * @return HasMany<ChecklistRun, $this>
     */
    public function runs(): HasMany
    {
        return $this->hasMany(ChecklistRun::class);
    }
}
