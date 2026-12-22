<?php

use App\Actions\Practicum\CancelPracticumSession;
use App\Actions\Practicum\PrepareSession;
use App\Actions\Practicum\SchedulePracticumSession;
use App\Enums\ScenarioStatus;
use App\Enums\SessionStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\AcademicTerm;
use App\Models\Course;
use App\Models\PracticumClass;
use App\Models\PracticumSession;
use App\Models\Room;
use App\Models\User;
use Illuminate\Validation\ValidationException;

function scheduleInput(PracticumSession $session, array $overrides = []): array
{
    return [
        'classId' => $session->practicum_class_id,
        'roomId' => null,
        'date' => now()->addWeek()->format('Y-m-d'),
        'startTime' => '08:00',
        'endTime' => '10:30',
        ...$overrides,
    ];
}

it('menjadwalkan sesi untuk kelas yang diampu', function () {
    $existing = createPracticumSession();
    $lecturer = $existing->practicumClass->lecturer;
    $room = Room::query()->create(['name' => 'Ruang Praktik Terpadu', 'capacity' => 20]);

    $session = app(SchedulePracticumSession::class)->handle($existing->scenario, scheduleInput($existing, ['roomId' => $room->id]), $lecturer);

    expect($session->status)->toBe(SessionStatus::Planned)
        ->and($session->room_id)->toBe($room->id)
        ->and($session->starts_at->format('Y-m-d H:i'))->toBe(now()->addWeek()->format('Y-m-d').' 08:00')
        ->and($session->ends_at->format('H:i'))->toBe('10:30');
});

it('belum bisa menjadwalkan skenario draf', function () {
    $existing = createPracticumSession();
    $existing->scenario->update(['status' => ScenarioStatus::Draft]);

    app(SchedulePracticumSession::class)->handle($existing->scenario, scheduleInput($existing), $existing->practicumClass->lecturer);
})->throws(BusinessRuleException::class, 'Terbitkan skenario dulu');

it('menolak kelas yang diampu dosen lain', function () {
    $existing = createPracticumSession();
    $class = PracticumClass::query()->create([
        'course_id' => $existing->practicumClass->course_id, 'academic_term_id' => AcademicTerm::query()->value('id'),
        'lecturer_id' => User::factory()->dosen()->create()->id, 'name' => 'Kelas Lain',
    ]);

    app(SchedulePracticumSession::class)->handle($existing->scenario, scheduleInput($existing, ['classId' => $class->id]), $existing->practicumClass->lecturer);
})->throws(BusinessRuleException::class, 'kelas yang Anda ampu');

it('menolak kelas dari mata kuliah lain', function () {
    $existing = createPracticumSession();
    $lecturer = $existing->practicumClass->lecturer;
    $course = Course::query()->create(['code' => 'TST-009', 'name' => 'MK Lain', 'credits' => 2]);
    $class = PracticumClass::query()->create(['course_id' => $course->id, 'academic_term_id' => AcademicTerm::query()->value('id'), 'lecturer_id' => $lecturer->id, 'name' => 'Kelas MK Lain']);

    app(SchedulePracticumSession::class)->handle($existing->scenario, scheduleInput($existing, ['classId' => $class->id]), $lecturer);
})->throws(BusinessRuleException::class, 'untuk mata kuliah TST-009');

it('menolak ruang yang kapasitasnya kurang', function () {
    $existing = createPracticumSession(studentCount: 6);
    $room = Room::query()->create(['name' => 'Area Kecil', 'capacity' => 4]);

    expect(fn () => app(SchedulePracticumSession::class)->handle($existing->scenario, scheduleInput($existing, ['roomId' => $room->id]), $existing->practicumClass->lecturer))
        ->toThrow(fn (BusinessRuleException $e) => expect($e->getMessage())->toStartWith('Ruang Area Kecil berkapasitas 4 orang, sedangkan kelas ini 6 mahasiswa.'));
});

it('menolak bentrok ruang tetapi mengizinkan sesi yang bersambung', function () {
    $existing = createPracticumSession();
    $lecturer = $existing->practicumClass->lecturer;
    $room = Room::query()->create(['name' => 'Ruang Praktik Terpadu', 'capacity' => 20]);
    $date = now()->addWeek()->format('Y-m-d');

    $other = createPracticumSession();
    $other->update(['room_id' => $room->id, 'starts_at' => "{$date} 09:00", 'ends_at' => "{$date} 11:00"]);

    expect(fn () => app(SchedulePracticumSession::class)->handle($existing->scenario, scheduleInput($existing, ['roomId' => $room->id, 'startTime' => '10:00', 'endTime' => '12:00']), $lecturer))
        ->toThrow(fn (BusinessRuleException $e) => expect($e->getMessage())->toBe('Ruang Praktik Terpadu sudah dipakai TST-001 Kelas Uji pada 09:00–11:00.'));

    $session = app(SchedulePracticumSession::class)->handle($existing->scenario, scheduleInput($existing, ['roomId' => $room->id, 'startTime' => '11:00', 'endTime' => '12:40']), $lecturer);
    expect($session->exists)->toBeTrue();
});

it('menolak dua sesi kelas yang sama pada waktu yang beririsan', function () {
    $existing = createPracticumSession();

    app(SchedulePracticumSession::class)->handle($existing->scenario, scheduleInput($existing, [
        'date' => $existing->starts_at->format('Y-m-d'), 'startTime' => $existing->starts_at->format('H:i'), 'endTime' => $existing->ends_at->format('H:i'),
    ]), $existing->practicumClass->lecturer);
})->throws(BusinessRuleException::class, 'Kelas Kelas Uji sudah punya sesi')->skip(fn () => now()->format('H') >= 22, 'Sesi uji melewati tengah malam.');

it('menolak tanggal yang sudah lewat dan jam selesai sebelum jam mulai', function () {
    $existing = createPracticumSession();

    try {
        app(SchedulePracticumSession::class)->handle($existing->scenario, scheduleInput($existing, [
            'date' => now()->subDay()->format('Y-m-d'), 'startTime' => '10:00', 'endTime' => '09:00',
        ]), $existing->practicumClass->lecturer);
        $this->fail('Seharusnya ditolak.');
    } catch (ValidationException $e) {
        expect($e->errors()['date'][0])->toBe('Tanggal sesi tidak boleh sebelum hari ini.')
            ->and($e->errors()['endTime'][0])->toBe('Jam selesai harus setelah jam mulai.');
    }
});

it('hanya membatalkan sesi yang masih direncanakan', function () {
    $session = createPracticumSession();
    $lecturer = $session->practicumClass->lecturer;
    $planned = app(SchedulePracticumSession::class)->handle($session->scenario, scheduleInput($session), $lecturer);

    app(CancelPracticumSession::class)->handle($planned, $lecturer);
    expect(PracticumSession::query()->find($planned->id))->toBeNull();

    app(PrepareSession::class)->handle($session, $lecturer);
    expect(fn () => app(CancelPracticumSession::class)->handle($session->refresh(), $lecturer))
        ->toThrow(BusinessRuleException::class, 'sudah disiapkan tidak bisa dibatalkan');
});
