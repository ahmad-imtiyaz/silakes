<?php

use App\Actions\Practicum\PrepareSession;
use App\Actions\Practicum\StartSession;
use App\Enums\ReportStatus;
use App\Enums\SimRole;
use App\Livewire\Simulation\Reports\Dashboard;
use App\Livewire\Simulation\Reports\Recap;
use App\Livewire\Simulation\Reports\ReportShow;
use App\Livewire\Simulation\Reports\SourceData;
use App\Models\SimRoleAssignment;
use App\Models\Simulation\SimReport;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;

beforeEach(function () {
    $session = createPracticumSession(studentCount: 1, groupSize: 1, roles: [SimRole::Analyst]);
    $session->scenario->update(['sim_dataset_id' => monthDataset()->id]);
    $lecturer = $session->practicumClass->lecturer;
    app(PrepareSession::class)->handle($session, $lecturer);
    app(StartSession::class)->handle($session->refresh(), $lecturer);

    $this->ws = $session->workspaces()->firstOrFail();
    $this->student = $this->ws->members()->firstOrFail();
    $this->lecturer = $lecturer;

    foreach ([SimRole::FrontDesk, SimRole::Executive] as $role) {
        SimRoleAssignment::query()->create(['sim_workspace_id' => $this->ws->id, 'user_id' => $this->student->id, 'sim_role' => $role]);
    }

    session(['sim_role.'.$this->ws->id => SimRole::Analyst->value]);
});

/**
 * Isi CSV ekspor sebagai baris-baris kolom.
 *
 * @return list<list<string>>
 */
function csvRows(TestResponse $response): array
{
    $content = ltrim((string) $response->streamedContent(), "\xEF\xBB\xBF");

    return array_values(array_map(fn (string $line) => str_getcsv($line, ';', '"', ''), array_filter(preg_split('/\r?\n/', $content))));
}

function csvTotalRow(TestResponse $response): array
{
    return collect(csvRows($response))->first(fn (array $row) => $row[0] === 'Total');
}

it('menampilkan menu Sistem Informasi hanya untuk peran yang berhak', function () {
    $this->actingAs($this->student)->get(route('sim.home', $this->ws))
        ->assertOk()->assertSee('Sistem Informasi (U-03)')->assertSee('Rekap &amp; Indikator', false)->assertSee('Data Sumber');

    $asFrontDesk = $this->actingAs($this->student)->withSession(['sim_role.'.$this->ws->id => SimRole::FrontDesk->value]);
    $asFrontDesk->get(route('sim.home', $this->ws))->assertOk()->assertDontSee('Sistem Informasi (U-03)');
    $asFrontDesk->get(route('sim.reports.dashboard', $this->ws))->assertForbidden();
    $asFrontDesk->get(route('sim.reports.recap.export', [$this->ws, 'csv']))->assertForbidden();
});

it('pimpinan melihat dasbor agregat tetapi tidak bisa membuka data sumber', function () {
    $asExecutive = $this->actingAs($this->student)->withSession(['sim_role.'.$this->ws->id => SimRole::Executive->value]);

    $asExecutive->get(route('sim.reports.dashboard', $this->ws))
        ->assertOk()->assertSee('Dasbor operasional')->assertDontSee('Lihat data sumber');
    $asExecutive->get(route('sim.home', $this->ws))->assertSee('Dasbor')->assertDontSee('Data Sumber');
    $asExecutive->get(route('sim.reports.source', $this->ws))->assertForbidden();
    $asExecutive->get(route('sim.reports.recap', $this->ws))->assertOk()->assertDontSee('Simpan sebagai laporan');
});

it('menampilkan dasbor dengan angka, label simulasi, dan tautan data sumber', function () {
    $this->actingAs($this->student)->get(route('sim.reports.dashboard', $this->ws))
        ->assertOk()
        ->assertSee('DATA SIMULASI – BUKAN DATA PASIEN NYATA')
        ->assertSee('Median waktu tunggu')
        ->assertSee('BOR')
        ->assertSee('10 besar diagnosis')
        ->assertSee('Lihat data sumber');
});

it('angka dasbor sama dengan angka ekspor untuk saringan yang sama', function () {
    $unitId = inWorkspace($this->ws, fn () => simUnit('IGD')->id);
    $payerId = inWorkspace($this->ws, fn () => simPayer('JKN')->id);

    foreach ([[null, null], [$unitId, null], [null, $payerId]] as [$unit, $payer]) {
        $page = Livewire::actingAs($this->student)->withQueryParams(array_filter(['unit' => $unit, 'penjamin' => $payer]))
            ->test(Dashboard::class, ['workspace' => $this->ws]);
        $visits = $page->viewData('visits');
        $revenue = $page->viewData('revenue');
        expect($visits['total'])->toBeGreaterThan(0);

        $params = $page->instance()->filterParams();
        $visitCsv = csvTotalRow($this->actingAs($this->student)->get(route('sim.reports.recap.export', [$this->ws, 'csv', 'jenis' => 'visits', ...$params]))->assertOk());
        $revenueCsv = csvTotalRow($this->actingAs($this->student)->get(route('sim.reports.recap.export', [$this->ws, 'csv', 'jenis' => 'revenue', ...$params]))->assertOk());

        expect((int) $visitCsv[1])->toBe($visits['total'])
            ->and((float) str_replace(',', '.', end($revenueCsv)))->toBe($revenue['net']);
    }
});

it('mengekspor Excel dan CSV berlabel simulasi', function () {
    $csv = $this->actingAs($this->student)->get(route('sim.reports.recap.export', [$this->ws, 'csv', 'jenis' => 'bed_indicators']))->assertOk();
    $rows = csvRows($csv);
    expect($rows[0][0])->toBe('DATA SIMULASI – BUKAN DATA PASIEN NYATA')
        ->and(end($rows)[0])->toBe('DATA SIMULASI – BUKAN DATA PASIEN NYATA')
        ->and(collect($rows)->pluck(0))->toContain('BOR (Bed Occupancy Rate)');

    $this->actingAs($this->student)->get(route('sim.reports.recap.export', [$this->ws, 'xlsx', 'jenis' => 'top_diagnoses']))
        ->assertOk()->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
        ->assertHeaderContains('content-disposition', 'simulasi-10-besar-diagnosis-');

    $this->actingAs($this->student)->get(route('sim.reports.recap.print', [$this->ws, 'jenis' => 'wait_time']))
        ->assertOk()->assertSee('DATA SIMULASI – BUKAN DATA PASIEN NYATA')->assertSee('Waktu tunggu');
});

it('menyusun rekap, menyimpannya sebagai draf, lalu memfinalisasi', function () {
    Livewire::actingAs($this->student)->test(Recap::class, ['workspace' => $this->ws])
        ->assertSee('Rekap kunjungan per unit')
        ->set('type', 'record_completeness')
        ->assertSee('Kelengkapan RME per unit')
        ->set('type', 'kamus')
        ->assertSee('Bed Occupancy Rate')
        ->set('type', 'bed_indicators')
        ->call('openSave')
        ->assertSet('title', fn (string $title) => str_starts_with($title, 'Indikator tempat tidur'))
        ->set('notes', 'BOR masih di bawah acuan.')
        ->call('save')
        ->assertHasNoErrors();

    $report = inWorkspace($this->ws, fn () => SimReport::query()->sole());
    expect($report->status)->toBe(ReportStatus::Draft)->and($report->notes)->toBe('BOR masih di bawah acuan.');

    $this->actingAs($this->student)->get(route('sim.reports.index', $this->ws))->assertOk()->assertSee($report->title);

    Livewire::actingAs($this->student)->test(ReportShow::class, ['workspace' => $this->ws, 'report' => $report->id])
        ->assertSee('Ini masih')
        ->call('finalize')
        ->assertSee('dibekukan');

    expect(inWorkspace($this->ws, fn () => $report->fresh()->status))->toBe(ReportStatus::Final);

    $this->actingAs($this->student)->get(route('sim.reports.export', [$this->ws, $report->id, 'csv']))->assertOk();
    $this->actingAs($this->student)->get(route('sim.reports.print', [$this->ws, $report->id]))
        ->assertOk()->assertSee('BOR masih di bawah acuan.')->assertSee('Final');
});

it('jumlah baris data sumber sama dengan angka dasbor', function () {
    $dashboard = Livewire::actingAs($this->student)->test(Dashboard::class, ['workspace' => $this->ws]);

    $source = Livewire::actingAs($this->student)->test(SourceData::class, ['workspace' => $this->ws]);
    expect($source->viewData('rows')->total())->toBe($dashboard->viewData('visits')['total']);

    $source->set('tab', 'pembayaran');
    expect($source->viewData('rows')->total())->toBe($dashboard->viewData('revenue')['receipts']);

    $source->set('tab', 'rme')->assertOk();

    $beds = $dashboard->viewData('beds');
    $source->set('tab', 'rawat-inap')->assertSee('Masuk');
    expect($source->viewData('totals'))->toBe([
        'Hari perawatan' => number_format($beds['patient_days'], 0, ',', '.'),
        'Pasien keluar' => number_format($beds['discharges'], 0, ',', '.'),
    ]);
});

it('dosen melihat laporan tanpa bisa menyusunnya', function () {
    $this->actingAs($this->lecturer)->get(route('sim.reports.dashboard', $this->ws))->assertOk();
    $this->actingAs($this->lecturer)->get(route('sim.reports.source', $this->ws))->assertOk();
    $this->actingAs($this->lecturer)->get(route('sim.reports.recap', $this->ws))->assertOk()->assertDontSee('Simpan sebagai laporan');
});
