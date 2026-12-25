<?php

use App\Actions\Rubrics\DeleteRubricTemplate;
use App\Actions\Rubrics\DuplicateRubricTemplate;
use App\Actions\Rubrics\SaveRubricTemplate;
use App\Exceptions\BusinessRuleException;
use App\Grading\RubricCopier;
use App\Livewire\Lecturer\Rubrics\RubricEditor;
use App\Livewire\Lecturer\Rubrics\RubricIndex;
use App\Models\Rubric;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

/**
 * @return list<array{name: string, weight: int, levels: array<int, string>}>
 */
function rubricCriteria(array $weights = [30, 30, 20, 20]): array
{
    return array_map(fn (int $weight, int $i) => [
        'name' => 'Kriteria '.($i + 1),
        'weight' => $weight,
        'levels' => [1 => 'Kurang', 2 => 'Cukup', 3 => 'Baik', 4 => 'Sangat baik'],
    ], $weights, array_keys($weights));
}

it('membuat dan mengubah templat; total bobot wajib 100% dan deskriptor wajib lengkap', function () {
    $lecturer = User::factory()->dosen()->create();

    $template = app(SaveRubricTemplate::class)->handle('Rubrik Prosedur', rubricCriteria(), null, $lecturer);
    expect($template->is_template)->toBeTrue()
        ->and($template->owner_id)->toBe($lecturer->id)
        ->and($template->criteria()->count())->toBe(4)
        ->and(RubricCopier::toForm($template)[0]['levels'][4])->toBe('Sangat baik');

    app(SaveRubricTemplate::class)->handle('Rubrik Prosedur v2', rubricCriteria([50, 50]), $template, $lecturer);
    expect($template->refresh()->name)->toBe('Rubrik Prosedur v2')->and($template->criteria()->count())->toBe(2);

    $errors = function (array $criteria, string $name = 'X') use ($lecturer): array {
        try {
            app(SaveRubricTemplate::class)->handle($name, $criteria, null, $lecturer);
        } catch (ValidationException $e) {
            return array_keys($e->errors());
        }

        return [];
    };

    $incomplete = rubricCriteria([100]);
    $incomplete[0]['levels'][3] = '';

    expect($errors(rubricCriteria([30, 30])))->toContain('criteria')
        ->and($errors($incomplete))->toContain('criteria.0.levels.3')
        ->and($errors(rubricCriteria(), ''))->toContain('name')
        ->and($errors([]))->toContain('criteria');
});

it('hanya pemilik yang bisa mengubah/menghapus; dosen lain bisa menyalin', function () {
    $owner = User::factory()->dosen()->create(['name' => 'Pemilik']);
    $other = User::factory()->dosen()->create();
    $template = app(SaveRubricTemplate::class)->handle('Rubrik Bersama', rubricCriteria(), null, $owner);

    expect(fn () => app(SaveRubricTemplate::class)->handle('Diubah', rubricCriteria(), $template, $other))->toThrow(AuthorizationException::class)
        ->and(fn () => app(DeleteRubricTemplate::class)->handle($template, $other))->toThrow(AuthorizationException::class);

    $copy = app(DuplicateRubricTemplate::class)->handle($template, $other);
    expect($copy->owner_id)->toBe($other->id)
        ->and($copy->name)->toBe('Salinan Rubrik Bersama')
        ->and($copy->is_template)->toBeTrue()
        ->and($copy->criteria()->count())->toBe(4);

    app(DeleteRubricTemplate::class)->handle($template, $owner);
    expect(Rubric::query()->find($template->id))->toBeNull()->and(Rubric::query()->find($copy->id))->not->toBeNull();
});

it('mengubah templat tidak mengubah rubrik skenario yang sudah memakainya', function () {
    $session = createPracticumSession();
    $lecturer = $session->scenario->owner;
    $template = app(SaveRubricTemplate::class)->handle('Templat Awal', rubricCriteria(), null, $lecturer);

    $scenarioRubric = RubricCopier::copy($template, $lecturer, 'Rubrik: Skenario Uji');
    $session->scenario->update(['rubric_id' => $scenarioRubric->id]);

    app(SaveRubricTemplate::class)->handle('Templat Awal', rubricCriteria([100]), $template, $lecturer);

    expect($session->scenario->refresh()->rubric->criteria()->count())->toBe(4);

    // Data lama yang menunjuk templat langsung: templat tidak bisa dihapus.
    $session->scenario->update(['rubric_id' => $template->id]);
    expect(fn () => app(DeleteRubricTemplate::class)->handle($template, $lecturer))->toThrow(BusinessRuleException::class);
});

it('halaman templat rubrik: daftar, editor, dan akses', function () {
    $lecturer = User::factory()->dosen()->create();
    $other = User::factory()->dosen()->create(['name' => 'Dosen Tetangga']);
    $mine = app(SaveRubricTemplate::class)->handle('Rubrik Saya', rubricCriteria(), null, $lecturer);
    $theirs = app(SaveRubricTemplate::class)->handle('Rubrik Tetangga', rubricCriteria(), null, $other);

    $this->actingAs($lecturer)->get(route('lecturer.rubrics.index'))->assertOk()->assertSee('Rubrik Saya')->assertDontSee('Rubrik Tetangga');
    $this->actingAs($lecturer)->get(route('lecturer.rubrics.index', ['tab' => 'lain']))->assertOk()->assertSee('Rubrik Tetangga')->assertSee('Dosen Tetangga');
    $this->actingAs($lecturer)->get(route('lecturer.rubrics.edit', $theirs))->assertForbidden();
    $this->actingAs(User::factory()->mahasiswa()->create())->get(route('lecturer.rubrics.index'))->assertForbidden();

    Livewire::actingAs($lecturer)->test(RubricEditor::class)
        ->set('name', 'Rubrik Baru')
        ->set('criteria.0.name', 'Ketepatan')
        ->set('criteria.0.weight', 60)
        ->set('criteria.0.levels', [1 => 'a', 2 => 'b', 3 => 'c', 4 => 'd'])
        ->call('save')
        ->assertHasErrors('criteria')
        ->call('addCriterion')
        ->set('criteria.1', ['name' => 'Kerja tim', 'weight' => 40, 'levels' => [1 => 'a', 2 => 'b', 3 => 'c', 4 => 'd']])
        ->assertSee('Total bobot 100%')
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('lecturer.rubrics.index'));

    expect(Rubric::query()->where('name', 'Rubrik Baru')->where('is_template', true)->exists())->toBeTrue();

    Livewire::actingAs($lecturer)->test(RubricIndex::class, ['tab' => 'lain'])
        ->call('duplicate', $theirs->id)
        ->assertRedirect(route('lecturer.rubrics.edit', Rubric::query()->where('name', 'Salinan Rubrik Tetangga')->firstOrFail()));

    Livewire::actingAs($lecturer)->test(RubricEditor::class, ['rubric' => $mine])->assertSet('name', 'Rubrik Saya')->assertCount('criteria', 4);
});
