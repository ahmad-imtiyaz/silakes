<?php

namespace App\Actions\Grading;

use App\Models\Submission;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * Menyimpan draf refleksi (boleh berkali-kali sebelum dikumpulkan).
 */
class SaveReflection
{
    public const MAX_LENGTH = 5000;

    public function handle(Submission $submission, string $reflection, User $by): Submission
    {
        Gate::forUser($by)->authorize('work', $submission);

        $submission->update(['reflection' => trim($reflection) === '' ? null : trim($reflection)]);

        return $submission;
    }
}
