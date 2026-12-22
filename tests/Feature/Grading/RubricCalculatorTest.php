<?php

use App\Grading\RubricCalculator;
use App\Models\User;

it('menghitung contoh AGENT.md: 3/4×30 + 2/4×30 + 4/4×20 + 4/4×20 = 77,5', function () {
    $criteria = createRubric(User::factory()->dosen()->create())->criteria()->with('levels')->orderBy('position')->get();
    [$a, $b, $c, $d] = $criteria->modelKeys();

    expect(RubricCalculator::final($criteria, [$a => 3, $b => 2, $c => 4, $d => 4]))->toBe(77.5);
});

it('memberi 100 untuk skor penuh dan 25 untuk skor terendah', function () {
    $criteria = createRubric(User::factory()->dosen()->create())->criteria()->with('levels')->get();

    expect(RubricCalculator::final($criteria, array_fill_keys($criteria->modelKeys(), 4)))->toBe(100.0)
        ->and(RubricCalculator::final($criteria, array_fill_keys($criteria->modelKeys(), 1)))->toBe(25.0);
});

it('memakai skor maksimal dari deskriptor level, bukan selalu 4', function () {
    $rubric = createRubric(User::factory()->dosen()->create());
    $criterion = $rubric->criteria()->first();
    $criterion->levels()->create(['score' => 5, 'descriptor' => 'Istimewa']);
    $criterion->load('levels');

    expect(RubricCalculator::maxScore($criterion))->toBe(5)
        ->and(RubricCalculator::contribution($criterion, 4))->toBe(24.0)
        ->and(RubricCalculator::scale($criterion))->toBe([1, 2, 3, 4, 5]);
});
