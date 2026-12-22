<?php

use App\Actions\Scenarios\AddScenarioAttachment;
use App\Actions\Scenarios\DeleteScenario;
use App\Actions\Scenarios\DuplicateScenario;
use App\Actions\Scenarios\PublishScenario;
use App\Actions\Scenarios\SaveScenarioBriefing;
use App\Actions\Scenarios\SaveScenarioIdentity;
use App\Actions\Scenarios\SaveScenarioRubric;
use App\Actions\Scenarios\SaveScenarioSteps;
use App\Actions\Scenarios\UnpublishScenario;
use App\Enums\ScenarioStatus;
use App\Enums\SimRole;
use App\Exceptions\BusinessRuleException;
use App\Models\Rubric;
use App\Models\Scenario;
use App\Models\User;
use App\Scenarios\ScenarioReadiness;
use App\Support\Markdown;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Spatie\Activitylog\Models\Activity;

function validationErrors(Closure $callback): array
{
    try {
        $callback();
    } catch (ValidationException $e) {
        return $e->errors();
    }

    throw new RuntimeException('ValidationException tidak terjadi.');
}

it('membuat draf skenario dari identitas minimal', function () {
    $lecturer = User::factory()->dosen()->create();
    $course = wizardCourse();

    $scenario = app(SaveScenarioIdentity::class)->handle([
        'title' => 'Skenario baru', 'courseId' => $course->id, 'mode' => 'group', 'type' => 'practicum', 'duration' => 100,
    ], null, $lecturer);

    $readiness = ScenarioReadiness::for($scenario);

    expect($scenario->status)->toBe(ScenarioStatus::Draft)
        ->and($scenario->owner_id)->toBe($lecturer->id)
        ->and($readiness->issuesFor('identitas'))->toBe(['Pilih minimal satu unit praktik.', 'Tautkan minimal satu CPMK.', 'Tujuan praktik belum diisi.'])
        ->and($readiness->publishIssues())->toContain('Briefing kasus belum ditulis.', 'Paket data simulasi belum dipilih.', 'Rubrik penilaian belum disusun.')
        ->and($readiness->completedCount())->toBe(0);
});

it('menolak CPMK dari mata kuliah lain', function () {
    $lecturer = User::factory()->dosen()->create();
    $course = wizardCourse();
    $other = wizardCourse('TST-002');

    $errors = validationErrors(fn () => app(SaveScenarioIdentity::class)->handle([
        'title' => 'X', 'courseId' => $course->id, 'cpmkIds' => [$other->cpmks()->value('id')],
        'mode' => 'group', 'type' => 'practicum', 'duration' => 100,
    ], null, $lecturer));

    expect($errors['cpmkIds.0'][0])->toBe('CPMK yang dipilih bukan milik mata kuliah ini.');
});

it('hanya dosen yang bisa membuat skenario', function () {
    app(SaveScenarioIdentity::class)->handle([
        'title' => 'X', 'courseId' => wizardCourse()->id, 'mode' => 'group', 'type' => 'practicum', 'duration' => 100,
    ], null, User::factory()->mahasiswa()->create());
})->throws(AuthorizationException::class);

it('menerbitkan skenario yang lengkap dan menolak yang belum', function () {
    $lecturer = User::factory()->dosen()->create();
    $draft = app(SaveScenarioIdentity::class)->handle([
        'title' => 'Belum lengkap', 'courseId' => wizardCourse()->id, 'mode' => 'group', 'type' => 'practicum', 'duration' => 100,
    ], null, $lecturer);

    expect(fn () => app(PublishScenario::class)->handle($draft, $lecturer))
        ->toThrow(BusinessRuleException::class, 'Skenario belum bisa diterbitkan. Pilih minimal satu unit praktik.');

    $scenario = completeScenario($lecturer);
    expect(ScenarioReadiness::for($scenario)->completedCount())->toBe(5);

    app(PublishScenario::class)->handle($scenario, $lecturer);

    expect($scenario->refresh()->status)->toBe(ScenarioStatus::Published)
        ->and(Activity::query()->where('event', 'scenario_published')->where('subject_id', $scenario->id)->exists())->toBeTrue();
});

it('menyimpan langkah berurutan, mempertahankan id lama, dan menambah peran dari langkah', function () {
    $lecturer = User::factory()->dosen()->create();
    $scenario = completeScenario($lecturer);
    [$first, $second] = $scenario->steps()->orderBy('position')->get()->all();

    expect($scenario->roleTemplates()->pluck('sim_role')->map->value->sort()->values()->all())->toBe(['cashier', 'front_desk']);

    $added = app(SaveScenarioSteps::class)->handle($scenario, [
        ['id' => $second->id, 'instruction' => 'Refleksi (diubah)', 'role' => SimRole::Admission->value],
        ['id' => null, 'instruction' => 'Langkah baru', 'role' => null],
    ], [SimRole::Cashier->value], $lecturer);

    $steps = $scenario->steps()->orderBy('position')->get();

    expect($added)->toBe(['admission'])
        ->and($steps->pluck('instruction')->all())->toBe(['Refleksi (diubah)', 'Langkah baru'])
        ->and($steps->first()->id)->toBe($second->id)
        ->and($scenario->steps()->whereKey($first->id)->exists())->toBeFalse()
        ->and($scenario->roleTemplates()->pluck('sim_role')->map->value->sort()->values()->all())->toBe(['admission', 'cashier']);
});

it('mewajibkan total bobot rubrik 100 persen', function () {
    $lecturer = User::factory()->dosen()->create();
    $scenario = completeScenario($lecturer);

    $errors = validationErrors(fn () => app(SaveScenarioRubric::class)->handle($scenario, rubricInput([30, 30, 30]), $lecturer));

    expect($errors['criteria'][0])->toBe('Total bobot harus 100%. Sekarang 90%.');
});

it('mewajibkan deskriptor setiap skor', function () {
    $lecturer = User::factory()->dosen()->create();
    $scenario = completeScenario($lecturer);
    $criteria = rubricInput([50, 50]);
    $criteria[1]['levels'][3] = '';

    $errors = validationErrors(fn () => app(SaveScenarioRubric::class)->handle($scenario, $criteria, $lecturer));

    expect($errors['criteria.1.levels.3'][0])->toBe('Deskriptor skor ini wajib diisi.');
});

it('bisa menyimpan rubrik sekaligus sebagai templat', function () {
    $lecturer = User::factory()->dosen()->create();
    $scenario = completeScenario($lecturer);

    app(SaveScenarioRubric::class)->handle($scenario, rubricInput([40, 30, 30]), $lecturer, 'Templat Prosedur Saya');

    $template = Rubric::query()->where('is_template', true)->where('name', 'Templat Prosedur Saya')->firstOrFail();

    expect($template->owner_id)->toBe($lecturer->id)
        ->and($template->criteria()->pluck('weight')->map(fn ($w) => (int) $w)->all())->toBe([40, 30, 30])
        ->and($template->criteria()->first()->levels()->count())->toBe(4)
        ->and($scenario->refresh()->rubric->is_template)->toBeFalse();
});

it('tidak mengubah templat yang kebetulan dipakai langsung oleh skenario', function () {
    $lecturer = User::factory()->dosen()->create();
    $scenario = completeScenario($lecturer);
    $template = createRubric($lecturer);
    $template->update(['is_template' => true]);
    $scenario->update(['rubric_id' => $template->id]);

    app(SaveScenarioRubric::class)->handle($scenario->refresh(), rubricInput([50, 50]), $lecturer);

    expect($scenario->refresh()->rubric_id)->not->toBe($template->id)
        ->and($template->criteria()->count())->toBe(4);
});

it('menjaga skenario terbit tetap lengkap', function () {
    $lecturer = User::factory()->dosen()->create();
    $scenario = completeScenario($lecturer, publish: true);

    expect(fn () => app(SaveScenarioSteps::class)->handle($scenario, [], [], $lecturer))
        ->toThrow(BusinessRuleException::class, 'Skenario sudah terbit, jadi bagian ini harus tetap lengkap.');

    expect($scenario->steps()->count())->toBe(2)
        ->and($scenario->roleTemplates()->count())->toBe(2);
});

it('mengunci skenario yang sudah dipakai sesi berjalan', function () {
    $session = runningGradableSession();
    $lecturer = $session->practicumClass->lecturer;

    expect($session->scenario->isLocked())->toBeTrue();

    expect(fn () => app(SaveScenarioBriefing::class)->handle($session->scenario, 'Baru', $lecturer))
        ->toThrow(BusinessRuleException::class, 'Buat salinan untuk menyusun versi baru.');
});

it('melarang dosen lain mengubah skenario', function () {
    $scenario = completeScenario(User::factory()->dosen()->create());

    app(SaveScenarioBriefing::class)->handle($scenario, 'Diubah', User::factory()->dosen()->create());
})->throws(AuthorizationException::class);

it('menyalin skenario terbit menjadi draf milik penyalin dengan rubrik sendiri', function () {
    $owner = User::factory()->dosen()->create();
    $other = User::factory()->dosen()->create();
    $source = completeScenario($owner, publish: true);

    $copy = app(DuplicateScenario::class)->handle($source, $other);

    expect($copy->owner_id)->toBe($other->id)
        ->and($copy->status)->toBe(ScenarioStatus::Draft)
        ->and($copy->title)->toBe('Salinan – '.$source->title)
        ->and($copy->steps()->pluck('instruction')->all())->toBe($source->steps()->orderBy('position')->pluck('instruction')->all())
        ->and($copy->roleTemplates()->count())->toBe(2)
        ->and($copy->cpmks()->count())->toBe(2)
        ->and($copy->sim_dataset_id)->toBe($source->sim_dataset_id)
        ->and($copy->rubric_id)->not->toBe($source->rubric_id)
        ->and($copy->rubric->criteria()->count())->toBe(4);

    app(SaveScenarioRubric::class)->handle($copy, rubricInput([100]), $other);
    expect($source->rubric->criteria()->count())->toBe(4);
});

it('tidak bisa menyalin draf milik dosen lain', function () {
    $draft = completeScenario(User::factory()->dosen()->create());

    app(DuplicateScenario::class)->handle($draft, User::factory()->dosen()->create());
})->throws(AuthorizationException::class);

it('menghapus draf, tetapi menolak skenario yang sudah dijadwalkan', function () {
    $lecturer = User::factory()->dosen()->create();
    $draft = completeScenario($lecturer);

    app(DeleteScenario::class)->handle($draft, $lecturer);
    expect(Scenario::query()->find($draft->id))->toBeNull()
        ->and(Scenario::withTrashed()->find($draft->id))->not->toBeNull();

    $session = createPracticumSession();
    expect(fn () => app(DeleteScenario::class)->handle($session->scenario, $session->practicumClass->lecturer))
        ->toThrow(BusinessRuleException::class, 'dipakai 1 sesi praktikum');
    expect(fn () => app(UnpublishScenario::class)->handle($session->scenario, $session->practicumClass->lecturer))
        ->toThrow(BusinessRuleException::class);
});

it('menyimpan lampiran secara privat dan hanya bisa diunduh yang berhak', function () {
    Storage::fake('local');
    $session = createPracticumSession();
    $lecturer = $session->practicumClass->lecturer;
    $scenario = $session->scenario;

    $attachment = app(AddScenarioAttachment::class)->handle($scenario, UploadedFile::fake()->create('SOP Pendaftaran.pdf', 120, 'application/pdf'), $lecturer);
    Storage::disk('local')->assertExists($attachment->file_path);

    $this->actingAs($lecturer)->get(route('scenarios.attachment', $attachment))->assertOk()->assertDownload('SOP Pendaftaran.pdf');
    $this->actingAs($session->practicumClass->students()->first())->get(route('scenarios.attachment', $attachment))->assertOk();
    $this->actingAs(User::factory()->mahasiswa()->create())->get(route('scenarios.attachment', $attachment))->assertForbidden();
});

it('menolak lampiran berjenis lain dan lebih dari lima berkas', function () {
    Storage::fake('local');
    $lecturer = User::factory()->dosen()->create();
    $scenario = completeScenario($lecturer);

    $errors = validationErrors(fn () => app(AddScenarioAttachment::class)->handle($scenario, UploadedFile::fake()->create('virus.exe', 10), $lecturer));
    expect($errors['upload'][0])->toContain('PDF, Word, Excel');

    foreach (range(1, 5) as $i) {
        app(AddScenarioAttachment::class)->handle($scenario, UploadedFile::fake()->create("lampiran-{$i}.pdf", 10, 'application/pdf'), $lecturer);
    }

    expect(fn () => app(AddScenarioAttachment::class)->handle($scenario, UploadedFile::fake()->create('keenam.pdf', 10, 'application/pdf'), $lecturer))
        ->toThrow(BusinessRuleException::class, 'Lampiran maksimal 5 berkas.');
});

it('menampilkan briefing Markdown tanpa menjalankan HTML', function () {
    $html = (string) Markdown::render("**Kasus.** Pasien datang.\n\n- Cari pasien lama\n\n<script>alert(1)</script> [tautan](javascript:alert(1))");

    expect($html)->toContain('<strong>Kasus.</strong>', '<li>Cari pasien lama</li>', '&lt;script&gt;')
        ->not->toContain('<script>')
        ->not->toContain('href="javascript');
});
