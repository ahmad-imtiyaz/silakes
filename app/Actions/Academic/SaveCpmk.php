<?php

namespace App\Actions\Academic;

use App\Models\Course;
use App\Models\Cpmk;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Menambah atau mengubah CPMK sebuah mata kuliah. CPMK dipilih dosen di wizard skenario.
 */
class SaveCpmk
{
    /**
     * @param  array<string, mixed>  $input  code, description
     */
    public function handle(Course $course, array $input, ?Cpmk $cpmk, User $by): Cpmk
    {
        Gate::forUser($by)->authorize('manage-academic-data');

        $input['code'] = Str::upper(trim((string) ($input['code'] ?? '')));
        $input['description'] = trim((string) ($input['description'] ?? ''));

        /** @var array{code: string, description: string} $data */
        $data = Validator::make($input, [
            'code' => ['required', 'string', 'max:20', Rule::unique('cpmks', 'code')->where('course_id', $course->id)->ignore($cpmk?->id)],
            'description' => ['required', 'string', 'max:1000'],
        ], [
            'code.unique' => 'Kode CPMK ini sudah ada di mata kuliah tersebut.',
        ], ['code' => 'kode CPMK', 'description' => 'rumusan CPMK'])->validate();

        $created = $cpmk === null;
        $cpmk = $created ? $course->cpmks()->create($data) : tap($cpmk)->update($data);

        activity('app')->event($created ? 'cpmk_created' : 'cpmk_updated')->causedBy($by)->performedOn($course)
            ->withProperties(['cpmk_id' => $cpmk->id])
            ->log(($created ? 'CPMK ditambahkan: ' : 'CPMK diubah: ')."{$course->code} {$cpmk->code}");

        return $cpmk;
    }
}
