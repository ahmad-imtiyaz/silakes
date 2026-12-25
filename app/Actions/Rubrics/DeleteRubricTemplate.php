<?php

namespace App\Actions\Rubrics;

use App\Exceptions\BusinessRuleException;
use App\Models\Rubric;
use App\Models\Scenario;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * Menghapus templat rubrik milik sendiri. Skenario yang pernah memakainya aman karena menyimpan salinan.
 */
class DeleteRubricTemplate
{
    public function handle(Rubric $template, User $by): void
    {
        Gate::forUser($by)->authorize('delete', $template);

        // Jaga-jaga untuk data lama yang menunjuk templat secara langsung.
        if (Scenario::withTrashed()->where('rubric_id', $template->id)->exists()) {
            throw new BusinessRuleException('Templat ini masih dipakai langsung oleh skenario, jadi tidak bisa dihapus.');
        }

        activity('app')->event('rubric_template_deleted')->causedBy($by)->performedOn($template)->log("Templat rubrik dihapus: {$template->name}");

        $template->delete();
    }
}
