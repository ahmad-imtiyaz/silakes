<?php

use App\Actions\Practicum\PrepareSession;
use App\Actions\Practicum\StartSession;
use App\Actions\Simulation\Hr\ForwardOvertimeRecap;
use App\Actions\Simulation\Hr\VerifyEmployeeDocument;
use App\Enums\CredentialStatus;
use App\Enums\EmploymentEndingStatus;
use App\Enums\PerformanceReviewStatus;
use App\Enums\SimRole;
use App\Enums\TransferStatus;
use App\Grading\AnswerKey;
use App\Grading\AnswerKeyCatalog;
use App\Grading\WorkSummary;
use App\Livewire\Simulation\Hr\CredentialIndex;
use App\Livewire\Simulation\Hr\CredentialShow;
use App\Livewire\Simulation\Hr\EmployeeTransferShow;
use App\Livewire\Simulation\Hr\EmploymentChangeIndex;
use App\Livewire\Simulation\Hr\EmploymentEndingShow;
use App\Livewire\Simulation\Hr\PerformanceShow;
use App\Models\SimRoleAssignment;
use App\Models\Simulation\SimCostCenter;
use App\Models\Simulation\SimCredential;
use App\Models\Simulation\SimEmployee;
use App\Models\Simulation\SimEmployeeDocument;
use App\Models\Simulation\SimEmployeeTransfer;
use App\Models\Simulation\SimEmploymentEnding;
use App\Models\Simulation\SimPerformanceReview;
use App\Models\SimWorkspace;
use Livewire\Livewire;

/**
 * Tampilan U-05A pengembangan bagian kedua (langkah 23-5): Kredensial, Penilaian Kinerja, Mutasi & Akhir Masa
 * Kerja beserta cetakannya, siklus pegawai di detail pegawai, dan dasbor. Rancangan: docs/erd/19-u05a-pengembangan.md.
 */
beforeEach(function () {
    $this->travelTo(now()->setDate(2027, 2, 15)->setTime(9, 0));

    $session = createPracticumSession(studentCount: 1, groupSize: 1, roles: [SimRole::HrOfficer]);
    $lecturer = $session->practicumClass->lecturer;
    app(PrepareSession::class)->handle($session, $lecturer);
    app(StartSession::class)->handle($session->refresh(), $lecturer);

    $this->ws = $session->workspaces()->firstOrFail();
    $this->student = $this->ws->members()->firstOrFail();

    foreach ([SimRole::UnitHead, SimRole::Executive, SimRole::Employee, SimRole::FinanceOfficer] as $role) {
        SimRoleAssignment::query()->create(['sim_workspace_id' => $this->ws->id, 'user_id' => $this->student->id, 'sim_role' => $role]);
    }

    $this->actingAs($this->student);
});

function hlpAs(SimWorkspace $ws, SimRole $role): void
{
    session(['sim_role.'.$ws->id => $role->value]);
}

function hlpEmployee(SimWorkspace $ws, string $number): SimEmployee
{
    return inWorkspace($ws, fn () => SimEmployee::query()->where('employee_number', $number)->firstOrFail());
}

it('membuka menu dan halaman baru', function () {
    hlpAs($this->ws, SimRole::HrOfficer);
    $this->get(route('sim.hr.credentials', $this->ws))->assertOk()->assertSeeInOrder(['Pelatihan', 'Kredensial', 'Penilaian Kinerja', 'Mutasi &amp; Akhir Masa Kerja'], false);
    $this->get(route('sim.hr.credentials', [$this->ws, 'tab' => 'berkas']))->assertOk();
    $this->get(route('sim.hr.performances', $this->ws))->assertOk();
    $this->get(route('sim.hr.performances', [$this->ws, 'tab' => 'pegawai']))->assertOk();
    $this->get(route('sim.hr.changes', $this->ws))->assertOk();
    $this->get(route('sim.hr.changes', [$this->ws, 'tab' => 'akhir']))->assertOk();
    $spk = inWorkspace($this->ws, fn () => SimCredential::query()->orderBy('id')->firstOrFail());
    $this->get(route('sim.hr.credential', [$this->ws, $spk->id]))->assertOk();
    $this->get(route('sim.hr.credential.print', [$this->ws, $spk->id]))->assertOk();
    $employee = hlpEmployee($this->ws, 'PGW-016');
    foreach (['jabatan', 'orientasi', 'pelatihan', 'spk', 'kinerja', 'mutasi'] as $tab) {
        $this->get(route('sim.hr.employee', [$this->ws, $employee->id, 'siklus' => $tab]))->assertOk();
    }
    $this->get(route('sim.hr.dashboard', $this->ws))->assertOk()->assertSee(['Siklus pegawai', 'Angka pergantian pegawai']);
    hlpAs($this->ws, SimRole::UnitHead);
    $this->get(route('sim.hr.performance.create', [$this->ws, 'pegawai' => $employee->id]))->assertOk();
});

it('membatasi halaman siklus pegawai per peran', function () {
    hlpAs($this->ws, SimRole::FinanceOfficer);
    foreach (['sim.hr.credentials', 'sim.hr.performances', 'sim.hr.changes'] as $name) {
        $this->get(route($name, $this->ws))->assertForbidden();
    }

    hlpAs($this->ws, SimRole::Employee);
    $this->get(route('sim.hr.credentials', $this->ws))->assertOk()->assertDontSee('Susun berkas');
    $this->get(route('sim.hr.performances', $this->ws))->assertOk();
    $this->get(route('sim.hr.changes', $this->ws))->assertOk()->assertSee('Ajukan pengunduran diri');
    $this->get(route('sim.hr.performance.create', $this->ws))->assertForbidden();

    hlpAs($this->ws, SimRole::HrOfficer);
    $this->get(route('sim.hr.performance.create', $this->ws))->assertForbidden();
    $this->get(route('sim.hr.changes', $this->ws))->assertOk()->assertSee(['Susun mutasi', 'Ajukan akhir masa kerja']);
});

it('kredensial Laras lewat tampilan: susun, ajukan, rekomendasi Kepala Unit, SPK ditetapkan Pimpinan, lalu cetak SPK', function () {
    $laras = hlpEmployee($this->ws, 'PGW-021');

    hlpAs($this->ws, SimRole::HrOfficer);
    $this->get(route('sim.hr.credentials', [$this->ws, 'keadaan' => 'none']))->assertOk()->assertSee($laras->name);

    Livewire::test(CredentialIndex::class, ['workspace' => $this->ws])->call('prepare', $laras->id)->assertRedirect();
    $credential = inWorkspace($this->ws, fn () => SimCredential::query()->where('sim_employee_id', $laras->id)->sole());

    // KR-1 belum lolos karena SIP belum diverifikasi: tombol ajukan ditolak dengan pesan.
    $page = Livewire::test(CredentialShow::class, ['workspace' => $this->ws, 'credential' => $credential->id])
        ->assertSee(['KR-1', 'KR-2'])
        ->call('submit');
    expect($credential->refresh()->status)->toBe(CredentialStatus::Draft);

    asSimRole($this->ws, SimRole::HrOfficer, fn () => app(VerifyEmployeeDocument::class)
        ->verify(SimEmployeeDocument::query()->where('sim_employee_id', $laras->id)->where('type', 'sip')->sole()));
    $page->call('submit');
    expect($credential->refresh()->status)->toBe(CredentialStatus::Submitted);

    hlpAs($this->ws, SimRole::UnitHead);
    $ids = inWorkspace($this->ws, fn () => $credential->privileges()->orderBy('id')->pluck('id')->all());
    Livewire::test(CredentialShow::class, ['workspace' => $this->ws, 'credential' => $credential->id])
        ->set("items.{$ids[0]}.recommendation", 'independent')
        ->set("items.{$ids[1]}.recommendation", 'supervised')
        ->set("items.{$ids[1]}.note", 'Didampingi petugas senior (simulasi).')
        ->set("items.{$ids[2]}.recommendation", 'not_granted')
        ->call('recommend')->assertHasNoErrors();
    expect($credential->refresh()->status)->toBe(CredentialStatus::Recommended);

    hlpAs($this->ws, SimRole::Executive);
    Livewire::test(CredentialShow::class, ['workspace' => $this->ws, 'credential' => $credential->id])->call('establish');
    $credential->refresh();
    expect($credential->status)->toBe(CredentialStatus::Established)
        ->and($credential->spk_number)->not->toBeNull();

    $this->get(route('sim.hr.credential.print', [$this->ws, $credential->id]))->assertOk()
        ->assertSee([$credential->spk_number, $laras->name, 'DATA SIMULASI – BUKAN DATA PASIEN NYATA']);
    hlpAs($this->ws, SimRole::HrOfficer);
    $this->get(route('sim.hr.employee', [$this->ws, $laras->id, 'siklus' => 'spk']))->assertOk()->assertSee($credential->spk_number);

    $row = collect((new AnswerKey($this->ws->refresh()))->checks())->firstWhere('key', 'u05a.credential');
    expect($row['status'])->toBe('match')->and($row['actual'])->toContain($credential->spk_number);
});

it('penilaian kinerja Teguh lewat tampilan: susun dari uraian jabatan, ajukan, tanggapan pegawai, ditetapkan Bagian SDM', function () {
    $teguh = hlpEmployee($this->ws, 'PGW-016');

    hlpAs($this->ws, SimRole::UnitHead);
    $form = Livewire::test(PerformanceShow::class, ['workspace' => $this->ws])
        ->set('employeeId', (string) $teguh->id)
        ->assertSet('periodStart', '2026-11-16')
        ->assertSet('periodEnd', '2027-02-15')
        ->assertCount('goals', 2);
    $form->set('goals.0.output_unit', 'catatan')->set('goals.0.target', '120')->set('goals.0.actual', '108')
        ->set('goals.1.output_unit', 'lembar')->set('goals.1.target', '60')->set('goals.1.actual', '60')
        ->assertSee('93,33')
        ->call('save')->assertRedirect();

    $review = inWorkspace($this->ws, fn () => SimPerformanceReview::query()->where('sim_employee_id', $teguh->id)->sole());
    Livewire::test(PerformanceShow::class, ['workspace' => $this->ws, 'review' => $review->id])->call('submit');
    expect($review->refresh()->status)->toBe(PerformanceReviewStatus::Submitted)
        ->and((float) $review->score)->toBe(93.33);

    hlpAs($this->ws, SimRole::Employee);
    Livewire::test(PerformanceShow::class, ['workspace' => $this->ws, 'review' => $review->id])
        ->set('response', 'object')->call('respond')->assertHasErrors('decisionNote')
        ->set('response', 'agree')->call('respond')->assertHasNoErrors();
    expect($review->refresh()->status)->toBe(PerformanceReviewStatus::Responded);

    hlpAs($this->ws, SimRole::HrOfficer);
    Livewire::test(PerformanceShow::class, ['workspace' => $this->ws, 'review' => $review->id])->call('finalize');
    expect($review->refresh()->status)->toBe(PerformanceReviewStatus::Finalized);

    $this->get(route('sim.hr.performance.print', [$this->ws, $review->id]))->assertOk()->assertSee(['93,33', 'Sangat baik', $teguh->name]);
    $this->get(route('sim.hr.performances', [$this->ws, 'tab' => 'pegawai']))->assertOk()->assertSee('93,33');

    $row = collect((new AnswerKey($this->ws->refresh()))->checks())->firstWhere('key', 'u05a.performance');
    expect($row['status'])->toBe('match')->and($row['actual'])->toContain('93,33');
});

it('mutasi Nita dan pengunduran diri Eko lewat tampilan: shift dilepas, penyelesaian hak menunggu rekap lembur, SKK terbit', function () {
    $nita = hlpEmployee($this->ws, 'PGW-019');
    $eko = hlpEmployee($this->ws, 'PGW-020');
    $poli = inWorkspace($this->ws, fn () => simUnit('POLI-ANAK'));

    hlpAs($this->ws, SimRole::HrOfficer);
    Livewire::test(EmploymentChangeIndex::class, ['workspace' => $this->ws])
        ->call('openTransferForm')
        ->set('transferEmployee', (string) $nita->id)
        ->set('transferKind', 'rotation')
        ->set('transferUnit', (string) $poli->id)
        ->set('transferPosition', 'Perawat Poli')
        ->set('transferCostCenter', (string) inWorkspace($this->ws, fn () => SimCostCenter::query()->where('sim_service_unit_id', $poli->id)->value('id')))
        ->set('transferEffectiveOn', now()->addDays(10)->toDateString())
        ->set('transferReason', 'Pemerataan tenaga perawat Poli Anak (simulasi).')
        ->call('saveTransfer')->assertHasNoErrors()->assertRedirect();

    $transfer = inWorkspace($this->ws, fn () => SimEmployeeTransfer::query()->where('sim_employee_id', $nita->id)->sole());
    Livewire::test(EmployeeTransferShow::class, ['workspace' => $this->ws, 'transfer' => $transfer->id])->call('submit');
    hlpAs($this->ws, SimRole::Executive);
    Livewire::test(EmployeeTransferShow::class, ['workspace' => $this->ws, 'transfer' => $transfer->id])->call('establish')
        ->assertSee(['Penugasan yang perlu pengganti', '4 penugasan dilepas']);
    expect($transfer->refresh()->status)->toBe(TransferStatus::Established)
        ->and($transfer->released_shifts)->toBe(4);
    $this->get(route('sim.hr.transfer.print', [$this->ws, $transfer->id]))->assertOk()->assertSee([$transfer->transfer_number, 'Perawat Poli']);

    // Eko mengajukan sendiri dengan pemberitahuan kurang dari 30 hari.
    hlpAs($this->ws, SimRole::Employee);
    Livewire::test(EmploymentChangeIndex::class, ['workspace' => $this->ws, 'tab' => 'akhir'])
        ->call('openEndingForm')
        ->set('endingEmployee', (string) $eko->id)
        ->set('endingKind', 'resignation')
        ->set('endingLastDay', now()->addDays(9)->toDateString())
        ->assertSee('kurang dari 30 hari')
        ->set('endingReason', 'Melanjutkan pendidikan (fiktif).')
        ->call('saveEnding')->assertHasNoErrors()->assertRedirect();

    $ending = inWorkspace($this->ws, fn () => SimEmploymentEnding::query()->where('sim_employee_id', $eko->id)->sole());
    hlpAs($this->ws, SimRole::Executive);
    Livewire::test(EmploymentEndingShow::class, ['workspace' => $this->ws, 'ending' => $ending->id])->call('establish');
    expect($ending->refresh()->status)->toBe(EmploymentEndingStatus::Established)
        ->and($ending->released_shifts)->toBe(4);

    hlpAs($this->ws, SimRole::UnitHead);
    Livewire::test(EmploymentEndingShow::class, ['workspace' => $this->ws, 'ending' => $ending->id])
        ->set('handoverEmployee', (string) hlpEmployee($this->ws, 'PGW-008')->id)
        ->call('completeItem', 'handover');

    hlpAs($this->ws, SimRole::HrOfficer);
    $page = Livewire::test(EmploymentEndingShow::class, ['workspace' => $this->ws, 'ending' => $ending->id])
        ->assertSee('LB-0005')
        ->call('completeItem', 'return_items')
        ->set('notes.exit_interview', 'Ingin melanjutkan kuliah (fiktif).')
        ->call('completeItem', 'exit_interview')
        ->call('completeItem', 'settlement');
    expect(collect($ending->refresh()->checklist)->firstWhere('key', 'settlement')['done_at'])->toBeNull();

    asSimRole($this->ws, SimRole::HrOfficer, fn () => app(ForwardOvertimeRecap::class)->handle('2027-02'));
    $page->call('completeItem', 'settlement')->call('finish');
    $ending->refresh();
    expect($ending->status)->toBe(EmploymentEndingStatus::Completed)
        ->and($ending->certificate_number)->toBe('SKK-0001');

    $this->get(route('sim.hr.ending.print', [$this->ws, $ending->id]))->assertOk()->assertSee($ending->ending_number);
    $this->get(route('sim.hr.ending.certificate', [$this->ws, $ending->id]))->assertOk()->assertSee(['SKK-0001', $eko->name]);
    $this->get(route('sim.hr.employee', [$this->ws, $eko->id, 'siklus' => 'mutasi']))->assertOk()->assertSee($ending->ending_number);

    $rows = collect((new AnswerKey($this->ws->refresh()))->checks())->keyBy('key');
    expect($rows['u05a.transfer']['status'])->toBe('match')
        ->and($rows['u05a.ending']['status'])->toBe('match')
        ->and($rows['u05a.ending']['actual'])->toContain('SKK-0001');

    $outputs = collect((new WorkSummary($this->ws))->outputs())->pluck('value', 'label');
    expect($outputs['Mutasi ditetapkan (U-05A)'])->toBe(1)
        ->and($outputs['Akhir masa kerja ditetapkan (U-05A)'])->toBe(1);
});

it('kunci jawaban siklus pegawai dan kartu hasil kerja U-05A', function () {
    $keys = ['u05a.recruitment', 'trap.ineligible_applicant', 'u05a.orientation', 'u05a.training', 'u05a.credential', 'u05a.recredential', 'u05a.performance', 'u05a.transfer', 'u05a.ending'];
    $rows = fn () => collect((new AnswerKey($this->ws->refresh()))->checks())->whereIn('key', $keys)->keyBy('key');

    expect(array_diff($keys, AnswerKeyCatalog::keys()))->toBe([])
        ->and($rows()->keys()->all())->toBe($keys)
        ->and($rows()->pluck('status')->unique()->values()->all())->toBe(['pending'])
        ->and($rows()['trap.ineligible_applicant']['actual'])->toContain('Lowongan belum dibuka')
        ->and($rows()['u05a.performance']['expected'])->toContain('93,33');

    $labels = collect((new WorkSummary($this->ws))->outputs())->pluck('label');
    expect($labels)->toContain('Pegawai baru diterima (U-05A)', 'Orientasi selesai (U-05A)', 'Peserta pelatihan lulus (U-05A)', 'SPK ditetapkan (U-05A)',
        'Penilaian kinerja ditetapkan (U-05A)', 'Mutasi ditetapkan (U-05A)', 'Akhir masa kerja ditetapkan (U-05A)');
});
