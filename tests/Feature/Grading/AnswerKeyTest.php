<?php

use App\Actions\Simulation\Billing\GenerateBill;
use App\Actions\Simulation\MedicalRecords\AssignRecordCode;
use App\Actions\Simulation\MedicalRecords\CheckRecordCompleteness;
use App\Actions\Simulation\Registration\RegisterPatient;
use App\Actions\Simulation\Registration\RegisterVisit;
use App\Enums\SimRole;
use App\Grading\AnswerKey;
use App\Livewire\Lecturer\Grading\GradingShow;
use App\Livewire\Student\PracticumShow;
use App\Models\ReferenceCode;
use App\Models\Simulation\SimMedicalRecord;
use App\Models\SimWorkspace;
use App\Simulation\MedicalRecordForm;
use Database\Seeders\ReferenceCodeSeeder;
use Livewire\Livewire;

/*
 * Kunci jawaban untuk dosen: hasil yang diharapkan & jebakan paket data disandingkan dengan data kelompok.
 */

/** @return array<string, string> judul baris => status */
function answerStatuses(SimWorkspace $ws): array
{
    return collect((new AnswerKey($ws->refresh()))->checks())->pluck('status', 'title')->all();
}

function keyRecord(string $rm): SimMedicalRecord
{
    return SimMedicalRecord::query()->with('visit')->whereHas('visit.patient', fn ($q) => $q->where('rm_number', $rm))->orderBy('id')->firstOrFail();
}

function keyCode(string $code): ReferenceCode
{
    return ReferenceCode::query()->where('code', $code)->firstOrFail();
}

beforeEach(function () {
    $this->seed(ReferenceCodeSeeder::class);
    $this->ws = seededWorkspace();
    $this->travelTo(now()->setDate(2027, 2, 15)->setTime(9, 0));
});

it('menampilkan kunci paket data; yang belum dikerjakan ditandai belum dikerjakan', function () {
    $key = new AnswerKey($this->ws);
    $statuses = answerStatuses($this->ws);

    expect($key->available())->toBeTrue()
        ->and($statuses['Pasien lama didaftarkan dengan No. RM lama'])->toBe('pending')
        ->and($statuses['Jebakan: pasien ganda'])->toBe('match')
        ->and($statuses['Jebakan: kepesertaan JKN tidak aktif'])->toBe('pending')
        ->and($statuses['Pasien baru selama praktik'])->toBe('info')
        ->and($statuses['Satu tempat tidur hanya untuk satu pasien aktif'])->toBe('match')
        ->and($statuses['Jebakan: RME belum disahkan'])->toBe('pending')
        ->and($statuses['Koreksi RME final SIM-000004'])->toBe('pending')
        ->and($statuses['Kode diagnosis latihan SIM-000001'])->toBe('pending')
        ->and($statuses['Kode diagnosis latihan SIM-000004'])->toBe('match') // sudah dikode di paket (I10)
        ->and($statuses['Tagihan kunjungan riwayat SIM-000002'])->toBe('pending')
        ->and($key->references())->toHaveCount(2)
        ->and($key->references()[0]['value'])->toBe('REG + KONS-UMUM + LAB-DL = Rp190.000');
});

it('menyandingkan hasil kerja kelompok dengan kunci', function () {
    asSimRole($this->ws, SimRole::FrontDesk, function () {
        app(RegisterVisit::class)->handle(simPatient('SIM-000007'), simUnit('POLI-UMUM'), simPayer('UMUM'));
        app(RegisterVisit::class)->handle(simPatient('SIM-000012'), simUnit('POLI-UMUM'), simPayer('JKN')); // kena jebakan
        app(RegisterPatient::class)->handle(['name' => 'Siti Rahmawati', 'birth_date' => '1988-04-21', 'sex' => 'female'], confirmedDifferentPerson: true);
    });

    asSimRole($this->ws, SimRole::MedicalRecords, function () {
        $record = keyRecord('SIM-000003');
        $marks = collect(MedicalRecordForm::checklist($record->visit))->map(fn ($label, $key) => $key !== 'signature')->all();
        app(CheckRecordCompleteness::class)->handle($record, $marks, 'Belum ditandatangani');
    });

    asSimRole($this->ws, SimRole::Coder, function () {
        app(AssignRecordCode::class)->handle(keyRecord('SIM-000001'), keyCode('J06.9'), primary: true);
        app(AssignRecordCode::class)->handle(keyRecord('SIM-000013'), keyCode('K29.7'), primary: true);
    });

    asSimRole($this->ws, SimRole::Cashier, fn () => app(GenerateBill::class)->handle(keyRecord('SIM-000002')->visit));

    $statuses = answerStatuses($this->ws);
    $rows = collect((new AnswerKey($this->ws))->checks())->keyBy('title');

    expect($statuses['Pasien lama didaftarkan dengan No. RM lama'])->toBe('match')
        ->and($statuses['Jebakan: kepesertaan JKN tidak aktif'])->toBe('mismatch')
        ->and($statuses['Jebakan: pasien ganda'])->toBe('mismatch')
        ->and($rows['Jebakan: pasien ganda']['actual'])->toContain('SIM-000021')
        ->and($rows['Pasien baru selama praktik']['actual'])->toBe('1 pasien baru didaftarkan')
        ->and($statuses['Jebakan: RME belum disahkan'])->toBe('match')
        ->and($statuses['Kode diagnosis latihan SIM-000001'])->toBe('match')
        ->and($statuses['Kode diagnosis latihan SIM-000013'])->toBe('mismatch')
        ->and($rows['Kode diagnosis latihan SIM-000013']['actual'])->toBe('K29.7')
        ->and($statuses['Tagihan kunjungan riwayat SIM-000002'])->toBe('match')
        ->and($rows['Tagihan kunjungan riwayat SIM-000002']['actual'])->toStartWith('Rp190.000');

    expect((new AnswerKey($this->ws))->tally())->toMatchArray(['mismatch' => 3]);
});

it('menampilkan panel kunci jawaban hanya di lembar penilaian dosen', function () {
    $session = runningGradableSession(studentCount: 3, groupSize: 3);
    $workspace = $session->workspaces()->with('submission')->firstOrFail();
    $student = $workspace->members()->first();
    $lecturer = $session->practicumClass->lecturer;

    Livewire::actingAs($lecturer)->test(GradingShow::class, ['submission' => $workspace->submission])
        ->assertSee('Kunci jawaban &amp; pembanding', false)
        ->assertSee('Jebakan: pasien ganda')
        ->assertSee('Contoh tagihan rawat jalan');

    Livewire::actingAs($student)->test(PracticumShow::class, ['session' => $session])
        ->assertDontSee('Kunci jawaban')
        ->assertDontSee('Jebakan: pasien ganda');
});
