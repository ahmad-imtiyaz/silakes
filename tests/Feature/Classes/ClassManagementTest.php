<?php

use App\Actions\Classes\AddClassStudents;
use App\Actions\Classes\AssignStudentGroup;
use App\Actions\Classes\DeleteGroup;
use App\Actions\Classes\DeletePracticumClass;
use App\Actions\Classes\GenerateGroups;
use App\Actions\Classes\RemoveClassStudent;
use App\Actions\Classes\SaveGroup;
use App\Actions\Classes\SavePracticumClass;
use App\Actions\Practicum\CheckInAttendance;
use App\Actions\Practicum\PrepareSession;
use App\Actions\Practicum\StartSession;
use App\Exceptions\BusinessRuleException;
use App\Models\AcademicTerm;
use App\Models\Course;
use App\Models\PracticumClass;
use App\Models\PracticumSession;
use App\Models\User;
use App\Support\PracticumSessions;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;
use Spatie\Activitylog\Models\Activity;

function classFixture(?User $lecturer = null, int $students = 0): PracticumClass
{
    $lecturer ??= User::factory()->dosen()->create();
    $course = Course::query()->firstOrCreate(['code' => 'TST-001'], ['name' => 'Mata Kuliah Uji', 'credits' => 2]);
    $term = AcademicTerm::query()->firstOrCreate(['name' => 'Semester Uji'], ['starts_on' => '2027-02-01', 'ends_on' => '2027-07-31', 'is_active' => true]);

    $class = app(SavePracticumClass::class)->handle(['courseId' => $course->id, 'termId' => $term->id, 'name' => '4A'], null, $lecturer);

    if ($students > 0) {
        $class->students()->attach(User::factory()->mahasiswa()->count($students)->create()->pluck('id'));
    }

    return $class;
}

it('membuat kelas milik dosen pembuat dan menolak kelas kembar', function () {
    $lecturer = User::factory()->dosen()->create();
    $class = classFixture($lecturer);

    expect($class->lecturer_id)->toBe($lecturer->id)
        ->and(Activity::query()->where('event', 'class_created')->exists())->toBeTrue();

    $other = User::factory()->dosen()->create(['name' => 'Dosen Lain']);
    expect(fn () => app(SavePracticumClass::class)->handle(['courseId' => $class->course_id, 'termId' => $class->academic_term_id, 'name' => '4A'], null, $other))
        ->toThrow(BusinessRuleException::class, 'sudah ada');

    expect(fn () => app(SavePracticumClass::class)->handle(['courseId' => $class->course_id, 'termId' => $class->academic_term_id, 'name' => ''], null, $lecturer))
        ->toThrow(ValidationException::class);
});

it('hanya dosen pengampu yang bisa mengubah kelas', function () {
    $class = classFixture();
    $stranger = User::factory()->dosen()->create();
    $head = User::factory()->kepalaLab()->create();

    expect(fn () => app(SavePracticumClass::class)->handle(['courseId' => $class->course_id, 'termId' => $class->academic_term_id, 'name' => '4C'], $class, $stranger))
        ->toThrow(AuthorizationException::class)
        ->and(fn () => app(SaveGroup::class)->handle($class, 'Kelompok X', null, $head))
        ->toThrow(AuthorizationException::class);
});

it('mengunci mata kuliah & semester setelah ada sesi, tetapi nama tetap bisa diubah, dan kelas tidak bisa dihapus', function () {
    $session = createPracticumSession();
    $class = $session->practicumClass;
    $lecturer = $class->lecturer;
    $otherCourse = Course::query()->create(['code' => 'TST-002', 'name' => 'Lain', 'credits' => 2]);

    expect(fn () => app(SavePracticumClass::class)->handle(['courseId' => $otherCourse->id, 'termId' => $class->academic_term_id, 'name' => $class->name], $class, $lecturer))
        ->toThrow(BusinessRuleException::class, 'tidak bisa diganti');

    app(SavePracticumClass::class)->handle(['courseId' => $class->course_id, 'termId' => $class->academic_term_id, 'name' => 'Kelas Uji Baru'], $class, $lecturer);
    expect($class->refresh()->name)->toBe('Kelas Uji Baru');

    expect(fn () => app(DeletePracticumClass::class)->handle($class, $lecturer))->toThrow(BusinessRuleException::class, 'tidak bisa dihapus');

    $empty = classFixture($lecturer);
    app(DeletePracticumClass::class)->handle($empty, $lecturer);
    expect(PracticumClass::query()->find($empty->id))->toBeNull();
});

it('menambahkan mahasiswa lewat NIM/email dan melaporkan yang dilewati', function () {
    $class = classFixture();
    $lecturer = $class->lecturer;
    $a = User::factory()->mahasiswa()->create(['name' => 'Ana']);
    $b = User::factory()->mahasiswa()->create(['name' => 'Budi', 'email' => 'budi@kampus.test']);
    $inactive = User::factory()->mahasiswa()->inactive()->create();
    $lecturerAccount = User::factory()->dosen()->create(['email' => 'dosen.x@kampus.test']);
    $class->students()->attach($a->id);

    $result = app(AddClassStudents::class)->handle($class, "{$a->nim}\nBUDI@kampus.test, {$inactive->nim}; 9999999999 dosen.x@kampus.test {$a->nim}", $lecturer);

    expect($result['added'])->toBe(['Budi'])
        ->and($result['already'])->toBe(['Ana'])
        ->and(collect($result['skipped'])->pluck('reason', 'value')->all())->toBe([
            $inactive->nim => 'akun nonaktif',
            '9999999999' => 'tidak ditemukan',
            'dosen.x@kampus.test' => 'bukan akun mahasiswa',
        ])
        ->and($class->students()->count())->toBe(2);

    expect(fn () => app(AddClassStudents::class)->handle($class, '  ', $lecturer))->toThrow(BusinessRuleException::class);
});

it('membagi kelompok otomatis dengan ukuran hampir sama dan setiap mahasiswa tepat satu kelompok', function () {
    $class = classFixture(students: 22);

    $groups = app(GenerateGroups::class)->handle($class, 5, 'name', $class->lecturer);

    expect(collect($groups)->pluck('name')->all())->toBe(['Kelompok 1', 'Kelompok 2', 'Kelompok 3', 'Kelompok 4', 'Kelompok 5'])
        ->and(collect($groups)->map(fn ($g) => $g->members()->count())->all())->toBe([5, 5, 4, 4, 4]);

    $memberIds = $class->groups()->with('members')->get()->flatMap(fn ($g) => $g->members->pluck('id'));
    expect($memberIds->count())->toBe(22)->and($memberIds->unique()->count())->toBe(22);

    // Dibagi ulang menjadi kelompok 4 orang: susunan lama diganti, tidak ada kelompok sisa.
    app(GenerateGroups::class)->handle($class, 4, 'random', $class->lecturer);
    expect($class->groups()->count())->toBe(6)
        ->and($class->groups()->withCount('members')->get()->sum('members_count'))->toBe(22);

    expect(fn () => app(GenerateGroups::class)->handle($class, 1, 'name', $class->lecturer))->toThrow(BusinessRuleException::class);
});

it('memindahkan mahasiswa antarkelompok dan mengelola kelompok manual', function () {
    $class = classFixture(students: 4);
    $lecturer = $class->lecturer;
    [$s1, $s2] = $class->students()->orderBy('users.id')->get()->all();

    $g1 = app(SaveGroup::class)->handle($class, 'Kelompok A', null, $lecturer);
    $g2 = app(SaveGroup::class)->handle($class, 'Kelompok B', null, $lecturer);
    expect(fn () => app(SaveGroup::class)->handle($class, 'Kelompok A', null, $lecturer))->toThrow(BusinessRuleException::class, 'sudah dipakai');

    app(AssignStudentGroup::class)->handle($class, $s1, $g1, $lecturer);
    app(AssignStudentGroup::class)->handle($class, $s1, $g2, $lecturer);
    app(AssignStudentGroup::class)->handle($class, $s2, $g2, $lecturer);

    expect($g1->members()->count())->toBe(0)->and($g2->members()->count())->toBe(2);

    app(AssignStudentGroup::class)->handle($class, $s2, null, $lecturer);
    expect($g2->members()->pluck('users.id')->all())->toBe([$s1->id]);

    app(SaveGroup::class)->handle($class, 'Tim Mawar', $g1, $lecturer);
    expect($g1->refresh()->name)->toBe('Tim Mawar');

    app(DeleteGroup::class)->handle($g2, $lecturer);
    expect($class->groups()->count())->toBe(1)->and($s1->practicumGroups()->count())->toBe(0);

    $outsider = User::factory()->mahasiswa()->create();
    expect(fn () => app(AssignStudentGroup::class)->handle($class, $outsider, $g1, $lecturer))->toThrow(BusinessRuleException::class, 'belum terdaftar');
});

it('membekukan anggota ruang simulasi saat sesi disiapkan: mengubah kelompok tidak memindahkan nilai sesi lama', function () {
    $session = createPracticumSession(studentCount: 6, groupSize: 3);
    $class = $session->practicumClass;
    $lecturer = $class->lecturer;
    app(PrepareSession::class)->handle($session, $lecturer);

    [$group1, $group2] = $class->groups()->orderBy('name')->get()->all();
    $mover = $group1->members()->orderBy('users.id')->first();
    $oldWorkspace = $session->workspaces()->where('owner_id', $group1->id)->firstOrFail();

    app(AssignStudentGroup::class)->handle($class, $mover, $group2, $lecturer);

    // Sesi lama: tetap di ruang simulasi kelompok 1, tidak masuk ruang kelompok 2.
    expect($oldWorkspace->fresh()->hasMember($mover))->toBeTrue()
        ->and($session->workspaces()->where('owner_id', $group2->id)->firstOrFail()->hasMember($mover))->toBeFalse()
        ->and(PracticumSessions::workspacesOf($mover)->pluck('id')->all())->toBe([$oldWorkspace->id]);

    // Sesi berikutnya memakai susunan baru.
    $next = PracticumSession::query()->create([
        'scenario_id' => $session->scenario_id, 'practicum_class_id' => $class->id,
        'starts_at' => now()->addWeek(), 'ends_at' => now()->addWeek()->addHours(2),
    ]);
    app(PrepareSession::class)->handle($next, $lecturer);

    expect($next->workspaces()->where('owner_id', $group2->id)->firstOrFail()->members()->count())->toBe(4)
        ->and($next->workspaces()->where('owner_id', $group1->id)->firstOrFail()->hasMember($mover))->toBeFalse();
});

it('menolak menghapus kelompok yang sudah dipakai sesi dan mengeluarkan mahasiswa yang sudah ikut sesi', function () {
    $session = createPracticumSession(studentCount: 6, groupSize: 3);
    $class = $session->practicumClass;
    $lecturer = $class->lecturer;
    $newcomer = User::factory()->mahasiswa()->create(['name' => 'Mahasiswa Baru']);
    app(AddClassStudents::class)->handle($class, [$newcomer->nim], $lecturer);

    app(PrepareSession::class)->handle($session, $lecturer);
    app(StartSession::class)->handle($session->refresh(), $lecturer);

    $group = $class->groups()->orderBy('name')->firstOrFail();
    $member = $group->members()->firstOrFail();

    expect(fn () => app(DeleteGroup::class)->handle($group, $lecturer))->toThrow(BusinessRuleException::class, 'sudah dipakai')
        ->and(fn () => app(RemoveClassStudent::class)->handle($class, $member, $lecturer))->toThrow(BusinessRuleException::class, 'sudah ikut sesi');

    // Presensi saja (tanpa kelompok) juga dihitung ikut sesi.
    app(CheckInAttendance::class)->handle($session->refresh(), $newcomer, $session->attendance_code);
    expect(fn () => app(RemoveClassStudent::class)->handle($class, $newcomer, $lecturer))->toThrow(BusinessRuleException::class, 'sudah ikut sesi');

    $fresh = User::factory()->mahasiswa()->create();
    app(AddClassStudents::class)->handle($class, [$fresh->nim], $lecturer);
    app(AssignStudentGroup::class)->handle($class, $fresh, $group, $lecturer);
    app(RemoveClassStudent::class)->handle($class, $fresh, $lecturer);

    expect($class->students()->whereKey($fresh->id)->exists())->toBeFalse()
        ->and($fresh->practicumGroups()->count())->toBe(0);
});
