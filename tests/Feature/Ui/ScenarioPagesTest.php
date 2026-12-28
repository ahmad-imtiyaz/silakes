<?php

use App\Enums\ScenarioStatus;
use App\Livewire\Lecturer\Scenarios\ScenarioIndex;
use App\Livewire\Lecturer\Scenarios\ScenarioShow;
use App\Livewire\Lecturer\Scenarios\ScenarioWizard;
use App\Models\Room;
use App\Models\Scenario;
use App\Models\Unit;
use App\Models\User;
use Livewire\Livewire;

it('menampilkan halaman skenario untuk dosen dan menolak mahasiswa', function () {
    $lecturer = User::factory()->dosen()->create();
    completeScenario($lecturer);

    $this->actingAs($lecturer)->get(route('lecturer.scenarios.index'))->assertOk()->assertSee('Registrasi pasien rawat jalan peserta JKN');
    $this->actingAs($lecturer)->get(route('lecturer.scenarios.create'))->assertOk()->assertSee('Skenario Baru');
    $this->actingAs(User::factory()->mahasiswa()->create())->get(route('lecturer.scenarios.index'))->assertForbidden();
});

it('membuat draf dari langkah identitas lalu membuka langkah briefing', function () {
    $lecturer = User::factory()->dosen()->create();
    $course = wizardCourse();

    Livewire::actingAs($lecturer)->test(ScenarioWizard::class)
        ->set('title', 'Skenario dari wizard')
        ->set('courseId', (string) $course->id)
        ->assertSet('cpmkIds', $course->cpmks()->pluck('id')->map(fn ($id) => (string) $id)->all())
        ->assertSet('unitIds', [])
        ->call('save', true)
        ->assertHasNoErrors()
        ->assertRedirect(route('lecturer.scenarios.edit', ['scenario' => Scenario::query()->value('id'), 'langkah' => 'briefing']));

    expect(Scenario::query()->first())->title->toBe('Skenario dari wizard')->status->toBe(ScenarioStatus::Draft);
});

it('menampilkan error di kolom yang salah tanpa pindah langkah', function () {
    $lecturer = User::factory()->dosen()->create();
    $scenario = completeScenario($lecturer);

    Livewire::actingAs($lecturer)->withQueryParams(['langkah' => 'rubrik'])->test(ScenarioWizard::class, ['scenario' => $scenario])
        ->set('criteria.0.weight', 40)
        ->call('save', true)
        ->assertHasErrors(['criteria'])
        ->assertSet('step', 'rubrik')
        ->assertSee('Total bobot harus 100%. Sekarang 110%.');
});

it('menyimpan otomatis saat pindah langkah bila ada perubahan', function () {
    $lecturer = User::factory()->dosen()->create();
    $scenario = completeScenario($lecturer);

    Livewire::actingAs($lecturer)->withQueryParams(['langkah' => 'briefing'])->test(ScenarioWizard::class, ['scenario' => $scenario])
        ->set('briefing', 'Briefing baru')
        ->assertSet('dirty', true)
        ->call('goTo', 'data')
        ->assertSet('step', 'data')
        ->assertSet('dirty', false);

    expect($scenario->refresh()->briefing)->toBe('Briefing baru');
});

it('menerbitkan lalu menjadwalkan sesi dari wizard', function () {
    $session = createPracticumSession();
    $lecturer = $session->practicumClass->lecturer;
    $room = Room::query()->create(['name' => 'Ruang Praktik Terpadu', 'capacity' => 20]);
    $scenario = completeScenario($lecturer, $session->practicumClass->course);

    Livewire::actingAs($lecturer)->test(ScenarioWizard::class, ['scenario' => $scenario])
        ->call('confirmPublish')
        ->call('publish')
        ->assertSet('step', 'jadwal')
        ->set('classId', (string) $session->practicum_class_id)
        ->set('roomId', (string) $room->id)
        ->set('date', now()->addWeek()->format('Y-m-d'))
        ->set('startTime', '09:00')
        ->assertSet('endTime', '11:30')
        ->call('schedule')
        ->assertHasNoErrors()
        ->assertSee('Direncanakan');

    expect($scenario->refresh()->status)->toBe(ScenarioStatus::Published)
        ->and($scenario->sessions()->count())->toBe(1);
});

it('menolak wizard skenario milik dosen lain tetapi mengizinkan pratinjau skenario terbit', function () {
    $owner = User::factory()->dosen()->create();
    $other = User::factory()->dosen()->create();
    $draft = completeScenario($owner);

    $this->actingAs($other)->get(route('lecturer.scenarios.edit', $draft))->assertForbidden();
    $this->actingAs($other)->get(route('lecturer.scenarios.show', $draft))->assertForbidden();

    $draft->update(['status' => ScenarioStatus::Published]);
    $this->actingAs($other)->get(route('lecturer.scenarios.show', $draft))->assertOk()->assertSee('Salin ke skenario saya');

    Livewire::actingAs($other)->test(ScenarioIndex::class)->call('setTab', 'lain')->assertSee($draft->title);
    Livewire::actingAs($other)->test(ScenarioShow::class, ['scenario' => $draft])->call('duplicate')->assertRedirect();

    expect(Scenario::query()->where('owner_id', $other->id)->count())->toBe(1);
});

it('menampilkan briefing Markdown dan lampiran di halaman praktikum mahasiswa', function () {
    $session = createPracticumSession();
    $session->scenario->update(['briefing' => "**Kasus penting.**\n\n- Cari pasien lama"]);
    $session->scenario->attachments()->create(['file_path' => 'scenario-attachments/x/a.pdf', 'original_name' => 'SOP Loket.pdf']);

    $this->actingAs($session->practicumClass->students()->first())
        ->get(route('student.practicum.show', $session))
        ->assertOk()
        ->assertSee('<strong>Kasus penting.</strong>', false)
        ->assertSee('SOP Loket.pdf');
});

it('wizard menawarkan unit U-06 Puskesmas, tetapi tidak U-04 yang ditunda', function () {
    $lecturer = User::factory()->dosen()->create();
    $course = wizardCourse('ADK-209');
    $puskesmas = Unit::query()->firstOrCreate(['code' => 'U-06'], ['name' => 'Manajemen Puskesmas dan Program Kesehatan']);
    Unit::query()->firstOrCreate(['code' => 'U-04'], ['name' => 'Manajemen Mutu dan Keselamatan Pasien']);
    $course->units()->sync([$puskesmas->id]);

    $wizard = Livewire::actingAs($lecturer)->test(ScenarioWizard::class);
    expect($wizard->instance()->units->pluck('code')->all())->toContain('U-06')->not->toContain('U-04');

    $wizard->set('title', 'Program gizi balita')
        ->set('courseId', (string) $course->id)
        ->assertSet('unitIds', [(string) $puskesmas->id])
        ->call('save', true)
        ->assertHasNoErrors();

    expect(Scenario::query()->first()->units->pluck('code')->all())->toBe(['U-06']);
});
