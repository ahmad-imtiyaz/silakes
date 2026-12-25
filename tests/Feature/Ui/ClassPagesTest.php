<?php

use App\Livewire\Admin\Classes\ClassOverview;
use App\Livewire\Lecturer\Classes\ClassIndex;
use App\Livewire\Lecturer\Classes\ClassShow;
use App\Models\AcademicTerm;
use App\Models\Course;
use App\Models\PracticumClass;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->lecturer = User::factory()->dosen()->create(['name' => 'Dosen Pengampu']);
    $this->course = Course::query()->create(['code' => 'ADK-202', 'name' => 'Administrasi Pelayanan Kesehatan', 'credits' => 3]);
    $this->term = AcademicTerm::query()->create(['name' => 'Genap 2026/2027', 'starts_on' => '2027-02-01', 'ends_on' => '2027-07-31', 'is_active' => true]);
    $this->class = PracticumClass::query()->create(['course_id' => $this->course->id, 'academic_term_id' => $this->term->id, 'lecturer_id' => $this->lecturer->id, 'name' => '4A']);
});

it('menampilkan kelas milik dosen dan menolak peran lain', function () {
    $otherLecturer = User::factory()->dosen()->create();
    PracticumClass::query()->create(['course_id' => $this->course->id, 'academic_term_id' => $this->term->id, 'lecturer_id' => $otherLecturer->id, 'name' => '4Z']);

    $this->actingAs($this->lecturer)->get(route('lecturer.classes.index'))
        ->assertOk()->assertSee('Kelas Praktikum')->assertSee('ADK-202 · Kelas 4A')->assertDontSee('Kelas 4Z');

    $this->actingAs(User::factory()->mahasiswa()->create())->get(route('lecturer.classes.index'))->assertForbidden();
    $this->actingAs($otherLecturer)->get(route('lecturer.classes.show', $this->class))->assertForbidden();
});

it('membuat kelas dari modal lalu membuka halaman kelas', function () {
    Livewire::actingAs($this->lecturer)->test(ClassIndex::class)
        ->call('openCreate')
        ->set('courseId', (string) $this->course->id)
        ->set('name', '4B')
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('lecturer.classes.show', PracticumClass::query()->where('name', '4B')->firstOrFail()));

    Livewire::actingAs($this->lecturer)->test(ClassIndex::class)
        ->call('openCreate')->set('courseId', (string) $this->course->id)->set('name', '4A')->call('save')
        ->assertHasErrors('name');
});

it('menambah mahasiswa, membagi kelompok, dan memindahkan anggota dari halaman kelas', function () {
    $students = User::factory()->mahasiswa()->count(6)->create();
    $first = $students->first();

    $page = Livewire::actingAs($this->lecturer)->test(ClassShow::class, ['practicumClass' => $this->class])
        ->set('search', $first->nim)
        ->assertSee($first->name)
        ->call('addStudent', $first->id)
        ->call('openBulk')
        ->set('bulk', $students->skip(1)->pluck('nim')->implode("\n")."\n1234")
        ->call('addBulk')
        ->assertSet('bulkResult.added', $students->skip(1)->pluck('name')->values()->all())
        ->assertSee('tidak ditemukan');

    expect($this->class->students()->count())->toBe(6);

    $page->set('size', '3')->call('generate')->assertSet('tab', 'kelompok')->assertSee('Kelompok 2');
    expect($this->class->groups()->count())->toBe(2);

    $group2 = $this->class->groups()->where('name', 'Kelompok 2')->firstOrFail();
    $page->call('moveStudent', $first->id, (string) $group2->id);
    expect($group2->members()->whereKey($first->id)->exists())->toBeTrue();

    $page->call('ungroup', $first->id)->assertSee('Belum berkelompok');
    expect($first->practicumGroups()->count())->toBe(0);
});

it('kepala lab melihat semua kelas dalam mode lihat dan tidak bisa mengubah', function () {
    $head = User::factory()->kepalaLab()->create();
    $student = User::factory()->mahasiswa()->create();

    $this->actingAs($head)->get(route('admin.classes.index'))->assertOk()->assertSee('Dosen Pengampu')->assertSee('ADK-202');

    // Jumlah mahasiswa/kelompok terhitung, dan pencarian nama rombel tidak ambigu meski tabel mata kuliah ikut di-join.
    $this->class->students()->attach(User::factory()->mahasiswa()->count(3)->create());
    $this->class->groups()->create(['name' => 'Kelompok 1']);
    $overview = Livewire::actingAs($head)->test(ClassOverview::class);
    $row = $overview->viewData('classes')->first();
    expect($row->students_count)->toBe(3)->and($row->groups_count)->toBe(1);
    $overview->set('search', '4A')->assertSee('Dosen Pengampu')->set('search', 'Pengampu')->assertSee('ADK-202')->set('search', 'zzz')->assertDontSee('Dosen Pengampu');
    $this->actingAs($head)->get(route('admin.classes.show', $this->class))->assertOk()->assertSee('Mode lihat')->assertDontSee('Tempel daftar NIM');

    Livewire::actingAs($head)->test(ClassShow::class, ['practicumClass' => $this->class])
        ->call('addStudent', $student->id)
        ->assertForbidden();

    $this->actingAs($this->lecturer)->get(route('admin.classes.index'))->assertForbidden();
});
