<?php

namespace App\Models;

use App\Enums\DatasetSource;
use App\Enums\FacilityType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Paket data simulasi ("dokumen master" rumah sakit fiktif).
 */
#[Fillable(['owner_id', 'name', 'facility_type', 'source', 'payload', 'traps', 'expected_results'])]
class SimDataset extends Model
{
    use SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'facility_type' => FacilityType::class,
            'source' => DatasetSource::class,
            'payload' => 'array',
            'traps' => 'array',
            'expected_results' => 'array',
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
     * @return HasMany<Scenario, $this>
     */
    public function scenarios(): HasMany
    {
        return $this->hasMany(Scenario::class);
    }
}
