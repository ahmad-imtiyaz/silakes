<?php

use App\Actions\Grading\ToggleStep;
use App\Actions\Simulation\Registration\FinishVisit;
use App\Enums\SimRole;
use App\Grading\WorkSummary;

it('merangkum langkah, data yang dihasilkan, dan kontribusi anggota', function () {
    $session = runningGradableSession(studentCount: 3, groupSize: 3);
    $workspace = $session->workspaces()->firstOrFail();
    $frontDesk = $workspace->members()->first(fn ($m) => in_array(SimRole::FrontDesk, $workspace->rolesFor($m), true));
    $other = $workspace->members()->first(fn ($m) => ! $m->is($frontDesk));

    $this->travel(1)->minutes();
    $this->actingAs($frontDesk);
    $visit = registerAndStart($workspace, 'SIM-000001');
    asSimRole($workspace, SimRole::FrontDesk, fn () => app(FinishVisit::class)->handle($visit->refresh()));
    app(ToggleStep::class)->handle($workspace, $session->scenario->steps()->first(), $other, true);

    $summary = new WorkSummary($workspace->refresh());

    $steps = $summary->steps();
    expect($steps['total'])->toBe(3)
        ->and($steps['done'])->toBe(1)
        ->and($steps['items'][0]['progress']->done_by)->toBe($other->id)
        ->and($steps['items'][1]['progress'])->toBeNull();

    $outputs = collect($summary->outputs())->pluck('value', 'label');
    expect($outputs['Kunjungan baru'])->toBe(1)
        ->and($outputs['Kunjungan selesai dilayani'])->toBe(1)
        ->and($outputs['Pasien baru didaftarkan'])->toBe(0);

    $contributions = collect($summary->contributions())->keyBy(fn ($c) => $c['user']->id);
    expect($contributions[$frontDesk->id]['actions'])->toBe(2)
        ->and($contributions[$frontDesk->id]['roles'])->toBe([SimRole::FrontDesk->value])
        ->and($contributions[$other->id]['actions'])->toBe(0);

    expect($summary->period()['first'])->not->toBeNull();
});
