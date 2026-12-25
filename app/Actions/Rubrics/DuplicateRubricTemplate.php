<?php

namespace App\Actions\Rubrics;

use App\Grading\RubricCopier;
use App\Models\Rubric;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

/**
 * Menyalin templat rubrik (milik sendiri atau dosen lain) menjadi templat baru milik penyalin.
 */
class DuplicateRubricTemplate
{
    public function handle(Rubric $template, User $by): Rubric
    {
        Gate::forUser($by)->authorize('duplicate', $template);

        $copy = RubricCopier::copy($template, $by, Str::limit('Salinan '.$template->name, 120, ''), asTemplate: true);

        activity('app')->event('rubric_template_created')->causedBy($by)->performedOn($copy)
            ->withProperties(['source_id' => $template->id])
            ->log("Templat rubrik disalin dari \"{$template->name}\"");

        return $copy;
    }
}
