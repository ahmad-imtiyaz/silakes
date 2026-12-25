<?php

namespace App\Actions\Classes;

use App\Exceptions\BusinessRuleException;
use App\Models\Course;
use App\Models\PracticumClass;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Membuat atau mengubah kelas praktikum (mata kuliah + semester + rombel) milik dosen pengampu.
 */
class SavePracticumClass
{
    /**
     * @param  array<string, mixed>  $input  courseId, termId, name
     */
    public function handle(array $input, ?PracticumClass $class, User $by): PracticumClass
    {
        $class === null
            ? Gate::forUser($by)->authorize('create', PracticumClass::class)
            : Gate::forUser($by)->authorize('manage', $class);

        $input['name'] = trim((string) ($input['name'] ?? ''));

        /** @var array{courseId: int|string, termId: int|string, name: string} $data */
        $data = Validator::make($input, [
            'courseId' => ['required', 'integer', Rule::exists('courses', 'id')->whereNull('deleted_at')],
            'termId' => ['required', 'integer', Rule::exists('academic_terms', 'id')],
            'name' => ['required', 'string', 'max:50'],
        ], [], [
            'courseId' => 'mata kuliah',
            'termId' => 'semester',
            'name' => 'nama kelas',
        ])->validate();

        $courseId = (int) $data['courseId'];
        $termId = (int) $data['termId'];

        if ($class !== null && $class->sessions()->exists() && ($class->course_id !== $courseId || $class->academic_term_id !== $termId)) {
            throw new BusinessRuleException('Kelas ini sudah punya sesi praktikum, jadi mata kuliah dan semesternya tidak bisa diganti. Nama kelas tetap bisa diubah.');
        }

        $twin = PracticumClass::query()->with('lecturer:id,name')
            ->where('course_id', $courseId)->where('academic_term_id', $termId)->where('name', $data['name'])
            ->when($class !== null, fn ($q) => $q->whereKeyNot($class->id))
            ->first();

        if ($twin !== null) {
            $course = Course::query()->findOrFail($courseId);
            $owner = $twin->lecturer_id === $by->id ? 'Anda' : $twin->lecturer->name;

            throw new BusinessRuleException("Kelas {$course->code} {$data['name']} di semester itu sudah ada (diampu {$owner}). Pakai nama rombel lain.");
        }

        $attributes = ['course_id' => $courseId, 'academic_term_id' => $termId, 'name' => $data['name']];

        if ($class === null) {
            $class = PracticumClass::query()->create([...$attributes, 'lecturer_id' => $by->id]);
            $event = 'class_created';
        } else {
            $class->update($attributes);
            $event = 'class_updated';
        }

        $class->load('course');
        activity('app')->event($event)->causedBy($by)->performedOn($class)
            ->log(($event === 'class_created' ? 'Kelas dibuat: ' : 'Kelas diubah: ')."{$class->course->code} {$class->name}");

        return $class;
    }
}
