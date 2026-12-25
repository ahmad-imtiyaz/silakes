<?php

use App\Actions\Academic\ActivateAcademicTerm;
use App\Actions\Academic\DeleteAcademicTerm;
use App\Actions\Academic\DeleteCourse;
use App\Actions\Academic\DeleteCpmk;
use App\Actions\Academic\DeleteRoom;
use App\Actions\Academic\SaveAcademicTerm;
use App\Actions\Academic\SaveCourse;
use App\Actions\Academic\SaveCpmk;
use App\Actions\Academic\SaveRoom;
use App\Actions\Academic\SaveUnit;
use App\Exceptions\BusinessRuleException;
use App\Livewire\Academic\AcademicData;
use App\Models\AcademicTerm;
use App\Models\Course;
use App\Models\PracticumSession;
use App\Models\Room;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

beforeEach(function () {
    $this->head = User::factory()->kepalaLab()->create();
});

/**
 * @return list<string> kunci error validasi
 */
function validationKeys(callable $callback): array
{
    try {
        $callback();
    } catch (ValidationException $e) {
        return array_keys($e->errors());
    }

    return [];
}

it('kepala lab mengelola, dosen & laboran hanya melihat, mahasiswa ditolak', function () {
    foreach (['unit', 'mata-kuliah', 'semester', 'ruang'] as $tab) {
        $this->actingAs($this->head)->get(route('admin.academic', ['tab' => $tab]))->assertOk()->assertDontSee('Mode lihat');
    }

    $this->actingAs(User::factory()->dosen()->create())->get(route('lecturer.academic', ['tab' => 'mata-kuliah']))->assertOk()->assertSee('Mode lihat');
    $this->actingAs(User::factory()->laboran()->create())->get(route('lab.academic', ['tab' => 'ruang']))->assertOk()->assertSee('Mode lihat');
    $this->actingAs(User::factory()->mahasiswa()->create())->get(route('lecturer.academic'))->assertForbidden();
    $this->actingAs(User::factory()->dosen()->create())->get(route('admin.academic'))->assertForbidden();

    Livewire::actingAs(User::factory()->dosen()->create())->test(AcademicData::class, ['tab' => 'mata-kuliah'])
        ->call('openCourse')->assertForbidden();
    expect(fn () => app(SaveRoom::class)->handle(['name' => 'X', 'capacity' => 5], null, User::factory()->laboran()->create()))
        ->toThrow(AuthorizationException::class);
});

it('mengubah unit dengan warna dari palet saja', function () {
    $unit = Unit::query()->create(['code' => 'U-01', 'name' => 'Lama', 'color' => '#6D3FD8']);

    app(SaveUnit::class)->handle($unit, ['name' => 'Administrasi Pelayanan', 'focus' => 'Registrasi', 'color' => '#0E8F8A'], $this->head);
    expect($unit->refresh()->only(['name', 'color']))->toBe(['name' => 'Administrasi Pelayanan', 'color' => '#0E8F8A']);

    expect(validationKeys(fn () => app(SaveUnit::class)->handle($unit, ['name' => 'A', 'color' => '#123456'], $this->head)))->toContain('color');
});

it('menambah mata kuliah dengan unit, menolak kode kembar, dan menolak hapus bila dipakai kelas', function () {
    $u1 = Unit::query()->create(['code' => 'U-01', 'name' => 'Unit 1']);
    $u3 = Unit::query()->create(['code' => 'U-03', 'name' => 'Unit 3']);

    $course = app(SaveCourse::class)->handle(['code' => ' adk-213 ', 'name' => 'Biostatistik', 'credits' => '3', 'unitIds' => [(string) $u1->id, (string) $u3->id]], null, $this->head);

    expect($course->code)->toBe('ADK-213')
        ->and($course->units()->pluck('code')->sort()->values()->all())->toBe(['U-01', 'U-03'])
        ->and(Activity::query()->where('event', 'course_created')->exists())->toBeTrue();

    expect(validationKeys(fn () => app(SaveCourse::class)->handle(['code' => 'ADK-213', 'name' => 'Lain', 'credits' => 2], null, $this->head)))->toContain('code')
        ->and(validationKeys(fn () => app(SaveCourse::class)->handle(['code' => 'ADK 1', 'name' => 'Lain', 'credits' => 9], null, $this->head)))->toContain('code', 'credits');

    // Dipakai kelas → tidak bisa dihapus; mata kuliah kosong bisa.
    $session = createPracticumSession();
    expect(fn () => app(DeleteCourse::class)->handle($session->practicumClass->course, $this->head))->toThrow(BusinessRuleException::class, 'tidak bisa dihapus');

    app(DeleteCourse::class)->handle($course, $this->head);
    expect(Course::query()->find($course->id))->toBeNull()
        ->and(validationKeys(fn () => app(SaveCourse::class)->handle(['code' => 'ADK-213', 'name' => 'Ulang', 'credits' => 2], null, $this->head)))->toContain('code');
});

it('mengelola CPMK: kode unik per mata kuliah, tidak bisa dihapus bila dipakai skenario', function () {
    $session = createPracticumSession();
    $course = $session->practicumClass->course;

    $cpmk = app(SaveCpmk::class)->handle($course, ['code' => 'cpmk1', 'description' => 'Mahasiswa mampu mendaftarkan pasien.'], null, $this->head);
    expect($cpmk->code)->toBe('CPMK1');

    $other = Course::query()->create(['code' => 'TST-009', 'name' => 'Lain', 'credits' => 2]);
    app(SaveCpmk::class)->handle($other, ['code' => 'CPMK1', 'description' => 'Boleh sama di mata kuliah lain.'], null, $this->head);
    expect(validationKeys(fn () => app(SaveCpmk::class)->handle($course, ['code' => 'CPMK1', 'description' => 'Ganda'], null, $this->head)))->toContain('code');

    $session->scenario->cpmks()->attach($cpmk->id);
    expect(fn () => app(DeleteCpmk::class)->handle($cpmk, $this->head))->toThrow(BusinessRuleException::class, 'skenario');

    $free = app(SaveCpmk::class)->handle($course, ['code' => 'CPMK2', 'description' => 'Belum dipakai.'], null, $this->head);
    app(DeleteCpmk::class)->handle($free, $this->head);
    expect($course->cpmks()->pluck('code')->all())->toBe(['CPMK1']);
});

it('mengelola semester: tidak tumpang tindih, satu yang aktif, dan aturan hapus', function () {
    $first = app(SaveAcademicTerm::class)->handle(['name' => 'Ganjil 2026/2027', 'startsOn' => '2026-08-24', 'endsOn' => '2027-01-31'], null, $this->head);
    $second = app(SaveAcademicTerm::class)->handle(['name' => 'Genap 2026/2027', 'startsOn' => '2027-02-01', 'endsOn' => '2027-07-31'], null, $this->head);

    expect($first->is_active)->toBeTrue()->and($second->is_active)->toBeFalse();

    expect(fn () => app(SaveAcademicTerm::class)->handle(['name' => 'Pendek', 'startsOn' => '2027-07-01', 'endsOn' => '2027-08-31'], null, $this->head))
        ->toThrow(BusinessRuleException::class, 'tumpang tindih')
        ->and(validationKeys(fn () => app(SaveAcademicTerm::class)->handle(['name' => 'Salah', 'startsOn' => '2028-02-01', 'endsOn' => '2028-01-01'], null, $this->head)))->toContain('endsOn');

    app(ActivateAcademicTerm::class)->handle($second, $this->head);
    expect($first->refresh()->is_active)->toBeFalse()->and($second->refresh()->is_active)->toBeTrue()
        ->and(AcademicTerm::query()->where('is_active', true)->count())->toBe(1);

    expect(fn () => app(DeleteAcademicTerm::class)->handle($second, $this->head))->toThrow(BusinessRuleException::class, 'aktif');
    app(DeleteAcademicTerm::class)->handle($first, $this->head);
    expect(AcademicTerm::query()->count())->toBe(1);
});

it('membatasi kapasitas ruang ±2,5 m² per orang dan menolak hapus ruang yang masih dipakai', function () {
    $room = app(SaveRoom::class)->handle(['name' => 'Ruang Praktik Baru', 'capacity' => '20', 'area' => '50'], null, $this->head);
    expect($room->capacity)->toBe(20)->and(SaveRoom::maxCapacity(50))->toBe(20)->and(SaveRoom::maxCapacity(37.5))->toBe(15);

    expect(validationKeys(fn () => app(SaveRoom::class)->handle(['name' => 'Sempit', 'capacity' => '21', 'area' => '50'], null, $this->head)))->toContain('capacity')
        ->and(validationKeys(fn () => app(SaveRoom::class)->handle(['name' => 'Ruang Praktik Baru', 'capacity' => '5'], null, $this->head)))->toContain('name');

    $session = createPracticumSession();
    $session->update(['room_id' => $room->id]);
    expect(fn () => app(DeleteRoom::class)->handle($room, $this->head))->toThrow(BusinessRuleException::class, 'masih dipakai');

    // Setelah sesi selesai, ruang boleh dihapus dan namanya tetap tampil di riwayat sesi.
    $session->update(['status' => 'closed']);
    app(DeleteRoom::class)->handle($room, $this->head);
    expect(Room::query()->find($room->id))->toBeNull()
        ->and(PracticumSession::query()->findOrFail($session->id)->room?->name)->toBe('Ruang Praktik Baru');
});

it('menampilkan pesan validasi di kolom form yang tepat', function () {
    Course::query()->create(['code' => 'ADK-202', 'name' => 'Ada', 'credits' => 3]);

    Livewire::actingAs($this->head)->test(AcademicData::class, ['tab' => 'mata-kuliah'])
        ->call('openCourse')
        ->set('courseCode', 'ADK-202')->set('courseName', 'Kembar')->set('courseCredits', '3')
        ->call('saveCourse')
        ->assertHasErrors('courseCode')
        ->set('courseCode', 'ADK-299')
        ->call('saveCourse')
        ->assertHasNoErrors();

    expect(Course::query()->where('code', 'ADK-299')->exists())->toBeTrue();

    Livewire::actingAs($this->head)->test(AcademicData::class, ['tab' => 'ruang'])
        ->call('openRoom')
        ->set('roomName', 'Lab Kecil')->set('roomArea', '20')->set('roomCapacity', '10')
        ->assertSee('muat paling banyak')
        ->call('saveRoom')
        ->assertHasErrors('roomCapacity');
});
