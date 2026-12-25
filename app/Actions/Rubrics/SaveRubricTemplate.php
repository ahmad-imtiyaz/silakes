<?php

namespace App\Actions\Rubrics;

use App\Grading\RubricCopier;
use App\Grading\RubricValidator;
use App\Models\Rubric;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Membuat atau mengubah templat rubrik. Skenario yang sudah memakai templat ini tidak ikut berubah
 * karena skenario menyimpan salinannya sendiri.
 */
class SaveRubricTemplate
{
    /**
     * @param  array<int, mixed>  $criteria
     */
    public function handle(string $name, array $criteria, ?Rubric $template, User $by): Rubric
    {
        $template === null
            ? Gate::forUser($by)->authorize('create', Rubric::class)
            : Gate::forUser($by)->authorize('update', $template);

        /** @var array{criteria: list<array{name: string, weight: int|string, levels: array<int|string, string>}>, name: string} $data */
        $data = RubricValidator::validate(
            $criteria,
            ['name' => trim($name)],
            ['name' => ['required', 'string', 'max:120']],
            ['name' => 'nama templat'],
        );

        return DB::transaction(function () use ($data, $template, $by): Rubric {
            $created = $template === null;
            $template = $created
                ? Rubric::query()->create(['owner_id' => $by->id, 'name' => $data['name'], 'is_template' => true])
                : tap($template)->update(['name' => $data['name']]);

            RubricCopier::fill($template, $data['criteria']);

            activity('app')->event($created ? 'rubric_template_created' : 'rubric_template_updated')->causedBy($by)->performedOn($template)
                ->log(($created ? 'Templat rubrik dibuat: ' : 'Templat rubrik diubah: ').$template->name);

            return $template;
        });
    }
}
