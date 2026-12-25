<?php

namespace App\Actions\Academic;

use App\Models\Course;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Menambah atau mengubah mata kuliah beserta pemetaan unit praktiknya (Panduan Bab 6.3).
 */
class SaveCourse
{
    /**
     * @param  array<string, mixed>  $input  code, name, credits, unitIds
     */
    public function handle(array $input, ?Course $course, User $by): Course
    {
        Gate::forUser($by)->authorize('manage-academic-data');

        $input['code'] = Str::upper(trim((string) ($input['code'] ?? '')));
        $input['name'] = trim((string) ($input['name'] ?? ''));

        /** @var array{code: string, name: string, credits: int|string, unitIds?: list<int|string>} $data */
        $data = Validator::make($input, [
            // Kode unik termasuk mata kuliah yang sudah dihapus (kolom unik di basis data).
            'code' => ['required', 'string', 'max:20', 'regex:/^[A-Z0-9.\-]+$/', Rule::unique('courses', 'code')->ignore($course?->id)],
            'name' => ['required', 'string', 'max:150'],
            'credits' => ['required', 'integer', 'min:1', 'max:6'],
            'unitIds' => ['array'],
            'unitIds.*' => ['integer', Rule::exists('units', 'id')->whereNull('deleted_at')],
        ], [
            'code.regex' => 'Kode hanya boleh huruf besar, angka, titik, dan tanda hubung (mis. ADK-202).',
            'code.unique' => 'Kode mata kuliah ini sudah dipakai (mungkin oleh mata kuliah yang sudah dihapus).',
        ], ['code' => 'kode', 'name' => 'nama mata kuliah', 'credits' => 'SKS', 'unitIds' => 'unit'])->validate();

        return DB::transaction(function () use ($data, $course, $by): Course {
            $attributes = ['code' => $data['code'], 'name' => $data['name'], 'credits' => (int) $data['credits']];
            $created = $course === null;

            $course = $created ? Course::query()->create($attributes) : tap($course)->update($attributes);
            $course->units()->sync(array_map('intval', $data['unitIds'] ?? []));

            activity('app')->event($created ? 'course_created' : 'course_updated')->causedBy($by)->performedOn($course)
                ->log(($created ? 'Mata kuliah ditambahkan: ' : 'Mata kuliah diubah: ')."{$course->code} {$course->name}");

            return $course;
        });
    }
}
