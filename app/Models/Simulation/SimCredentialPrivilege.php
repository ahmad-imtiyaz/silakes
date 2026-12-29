<?php

namespace App\Models\Simulation;

use App\Enums\PrivilegeRecommendation;
use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu butir kewenangan dalam berkas kredensial (teks fiktif administratif dari paket) beserta rekomendasi
 * Kepala Unit. Aplikasi tidak menilai kemampuan klinis.
 */
#[Fillable(['sim_workspace_id', 'sim_credential_id', 'position', 'privilege', 'recommendation', 'note'])]
class SimCredentialPrivilege extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'recommendation' => PrivilegeRecommendation::class,
        ];
    }

    public function isGranted(): bool
    {
        return in_array($this->recommendation, [PrivilegeRecommendation::Independent, PrivilegeRecommendation::Supervised], true);
    }

    /**
     * @return BelongsTo<SimCredential, $this>
     */
    public function credential(): BelongsTo
    {
        return $this->belongsTo(SimCredential::class, 'sim_credential_id');
    }
}
