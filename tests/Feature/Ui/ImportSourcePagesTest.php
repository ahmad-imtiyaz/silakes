<?php

use App\Actions\Practicum\PrepareSession;
use App\Actions\Practicum\StartSession;
use App\Actions\Simulation\Imports\CorrectImportRow;
use App\Actions\Simulation\Imports\FinalizeImport;
use App\Actions\Simulation\Imports\UploadImport;
use App\Enums\ImportTemplate;
use App\Enums\ReportType;
use App\Enums\SimRole;
use App\Livewire\Simulation\Imports\ImportShow;
use App\Livewire\Simulation\Reports\Dashboard;
use App\Livewire\Simulation\Reports\Recap;
use App\Livewire\Simulation\Reports\SourceData;
use App\Models\SimRoleAssignment;
use App\Models\Simulation\SimImport;
use App\Models\Simulation\SimImportRow;
use App\Models\Simulation\SimReport;
use App\Models\SimWorkspace;
use App\Simulation\Datasets\RsuSehatBersamaDataset;
use App\Simulation\Imports\ImportFileWriter;
use App\Simulation\Imports\PracticeFiles;
use App\Simulation\Reports\ReportFilters;
use Database\Seeders\ReferenceCodeSeeder;
use Livewire\Livewire;
use OpenSpout\Reader\XLSX\Reader;

/**
 * Halaman U-03 dengan sumber data impor (langkah 13-4).
 */
beforeEach(function () {
    $this->seed(ReferenceCodeSeeder::class);

    $session = createPracticumSession(studentCount: 1, groupSize: 1, roles: [SimRole::DataOperator]);
    $session->scenario->update(['sim_dataset_id' => rsuDataset()->id]);
    $lecturer = $session->practicumClass->lecturer;
    app(PrepareSession::class)->handle($session, $lecturer);
    app(StartSession::class)->handle($session->refresh(), $lecturer);

    $this->ws = $session->workspaces()->firstOrFail();
    $this->student = $this->ws->members()->firstOrFail();
    $this->lecturer = $lecturer;

    foreach ([SimRole::Analyst, SimRole::Executive] as $role) {
        SimRoleAssignment::query()->create(['sim_workspace_id' => $this->ws->id, 'user_id' => $this->student->id, 'sim_role' => $role]);
    }

    session(['sim_role.'.$this->ws->id => SimRole::Analyst->value]);
    [$this->start, $this->end] = PracticeFiles::period($this->ws);
});

/** Impor latihan dasar; bila $final, dikoreksi sesuai kunci jawaban lalu difinalisasi. */
function pageImport(SimWorkspace $workspace, bool $final = true): SimImport
{
    [$start, $end] = PracticeFiles::period($workspace);
    $path = ImportFileWriter::toFile('csv', ImportTemplate::Visits->definition(), PracticeFiles::rows(PracticeFiles::BASIC, $start));

    try {
        $import = asSimRole($workspace, SimRole::DataOperator, fn () => app(UploadImport::class)->handle(ImportTemplate::Visits, $start, $end, $path, 'csv', 'register-bulan-lalu.csv'));
    } finally {
        @unlink($path);
    }

    if (! $final) {
        return $import;
    }

    asSimRole($workspace, SimRole::DataOperator, function () use ($import, $start) {
        foreach (PracticeFiles::answerKey(PracticeFiles::BASIC, $start) as $answer) {
            $row = SimImportRow::query()->where('sim_import_id', $import->id)->where('row_number', $answer['row'])->firstOrFail();
            app(CorrectImportRow::class)->handle($row, [$answer['column'] => $answer['fix']], 'Disesuaikan dengan data sumber.');
        }
    });

    return asSimRole($workspace, SimRole::Analyst, fn () => app(FinalizeImport::class)->handle($import));
}

/** Parameter URL sumber impor + periodenya. */
function sourceParams(object $test, SimImport $import, array $extra = []): array
{
    return ['sumber' => $import->id, 'periode' => 'kustom', 'dari' => $test->start->toDateString(), 'sampai' => $test->end->toDateString(), ...$extra];
}

it('rekap menawarkan impor final sebagai sumber data dan mengisi periodenya', function () {
    $final = pageImport($this->ws);
    $draft = pageImport($this->ws, final: false);

    $page = Livewire::actingAs($this->student)->test(Recap::class, ['workspace' => $this->ws])
        ->assertSee('Sumber data')
        ->assertSee('Impor '.$final->import_number)
        ->assertDontSee('Impor '.$draft->import_number)
        ->assertSee(ReportFilters::SOURCE_APP);

    $page->set('dataSource', (string) $final->id)
        ->assertSet('preset', 'kustom')
        ->assertSet('from', $this->start->toDateString())
        ->assertSet('to', $this->end->toDateString())
        ->assertSee('Rekap kunjungan per unit (data impor)')
        ->assertSee('Impor '.$final->import_number.' · register-bulan-lalu.csv')
        ->assertSee('hanya rekap');

    // Jenis rekap yang tidak ada di data impor kembali ke Kunjungan.
    $page->set('type', ReportType::Revenue->value)->assertSet('type', ReportType::Visits->value);

    // Impor yang belum final tidak diterima lewat URL.
    Livewire::actingAs($this->student)->withQueryParams(['sumber' => $draft->id])->test(Recap::class, ['workspace' => $this->ws])
        ->assertSet('dataSource', '');
});

it('ekspor dan cetak rekap memuat baris sumber data dengan angka yang sama', function () {
    $import = pageImport($this->ws);

    $csv = $this->actingAs($this->student)->get(route('sim.reports.recap.export', [$this->ws, 'csv', ...sourceParams($this, $import, ['jenis' => 'visits'])]));
    $csv->assertOk();
    $lines = array_map(fn ($l) => str_getcsv($l, ';', '"', ''), preg_split('/\r?\n/', trim(ltrim($csv->streamedContent(), "\xEF\xBB\xBF"))));
    $byLabel = collect($lines)->keyBy(0);

    expect($byLabel['Sumber data'][1])->toContain($import->import_number)
        ->and($byLabel['Total'][1])->toBe('20')
        ->and($lines[0][0])->toBe(RsuSehatBersamaDataset::LABEL);

    $this->actingAs($this->student)->get(route('sim.reports.recap.print', [$this->ws, ...sourceParams($this, $import, ['jenis' => 'visits'])]))
        ->assertOk()->assertSee('Sumber data:')->assertSee($import->import_number);

    // Jenis rekap yang tidak ada di data impor ditolak.
    $this->actingAs($this->student)->get(route('sim.reports.recap.export', [$this->ws, 'xlsx', ...sourceParams($this, $import, ['jenis' => 'revenue'])]))
        ->assertStatus(422);
});

it('menyimpan laporan dari data impor beserta sumbernya', function () {
    $import = pageImport($this->ws);

    Livewire::actingAs($this->student)->withQueryParams(sourceParams($this, $import))->test(Recap::class, ['workspace' => $this->ws])
        ->call('openSave')
        ->set('title', 'Kunjungan dari impor')
        ->call('save')
        ->assertHasNoErrors();

    $report = SimReport::query()->withoutGlobalScopes()->where('sim_workspace_id', $this->ws->id)->latest('id')->firstOrFail();
    expect($report->filters['source'])->toBe($import->id);

    $this->actingAs($this->student)->get(route('sim.reports.show', [$this->ws, $report->id]))
        ->assertOk()->assertSee('Sumber data')->assertSee($import->import_number);
    $this->actingAs($this->student)->get(route('sim.reports.index', $this->ws))
        ->assertOk()->assertSee('Sumber: data impor');
});

it('data sumber menampilkan baris impor dan ekspor data berjumlah sama dengan total rekap', function () {
    $import = pageImport($this->ws);

    Livewire::actingAs($this->student)->withQueryParams(sourceParams($this, $import, ['tab' => 'pembayaran']))->test(SourceData::class, ['workspace' => $this->ws])
        ->assertSet('tab', 'kunjungan')
        ->assertSee('20</strong> baris', false)
        ->assertSee('Ekspor data (Excel)')
        ->assertSee('Status baris');

    $response = $this->actingAs($this->student)->get(route('sim.reports.source.export', [$this->ws, 'xlsx', ...sourceParams($this, $import)]));
    $response->assertOk();
    $path = $response->getFile()->getPathname();
    $reader = new Reader;
    $reader->open($path);
    $rows = [];
    foreach ($reader->getSheetIterator() as $sheet) {
        foreach ($sheet->getRowIterator() as $row) {
            $rows[] = $row->toArray();
        }
    }
    $reader->close();

    $data = array_filter($rows, fn (array $r) => is_int($r[0] ?? null) || (is_float($r[0] ?? null)));
    expect($rows[0][0])->toBe(RsuSehatBersamaDataset::LABEL)
        ->and(collect($rows)->firstWhere(0, 'Sumber data')[1])->toContain($import->import_number)
        ->and(collect($rows)->firstWhere(0, 'Jumlah baris')[1])->toEqual(20)
        ->and($data)->toHaveCount(20);

    // Dengan saringan unit, jumlah baris ekspor sama dengan total rekap dengan saringan yang sama.
    $unit = inWorkspace($this->ws, fn () => simUnit('POLI-UMUM')->id);
    $csv = $this->actingAs($this->student)->get(route('sim.reports.source.export', [$this->ws, 'csv', ...sourceParams($this, $import, ['unit' => $unit])]))->streamedContent();
    $recap = $this->actingAs($this->student)->get(route('sim.reports.recap.export', [$this->ws, 'csv', ...sourceParams($this, $import, ['unit' => $unit, 'jenis' => 'visits'])]))->streamedContent();
    $count = collect(preg_split('/\r?\n/', $csv))->map(fn ($l) => str_getcsv($l, ';', '"', ''))->filter(fn ($l) => ctype_digit((string) ($l[0] ?? '')))->count();
    $total = collect(preg_split('/\r?\n/', $recap))->map(fn ($l) => str_getcsv($l, ';', '"', ''))->firstWhere(0, 'Total')[1];

    expect($count)->toBeGreaterThan(0)->and((string) $count)->toBe($total);
});

it('ekspor data hanya untuk Operator Data, Analis, dan dosen', function () {
    $import = pageImport($this->ws);
    $url = route('sim.reports.source.export', [$this->ws, 'csv', ...sourceParams($this, $import)]);

    // Tanpa sumber impor tidak ada ekspor data.
    $this->actingAs($this->student)->get(route('sim.reports.source.export', [$this->ws, 'csv']))->assertNotFound();

    $this->actingAs($this->lecturer)->get($url)->assertOk();
    $this->actingAs($this->student)->withSession(['sim_role.'.$this->ws->id => SimRole::Executive->value])->get($url)->assertForbidden();
});

it('impor final punya tombol Olah di Rekap & Indikator; dasbor tetap dari transaksi aplikasi', function () {
    $import = pageImport($this->ws);

    Livewire::actingAs($this->student)->test(ImportShow::class, ['workspace' => $this->ws, 'import' => $import->id])
        ->assertSee('Olah di Rekap & Indikator', false)
        ->assertSee('sumber='.$import->id, false);

    Livewire::actingAs($this->student)->withQueryParams(['sumber' => $import->id])->test(Dashboard::class, ['workspace' => $this->ws])
        ->assertSet('dataSource', '');

    $draft = pageImport($this->ws, final: false);
    Livewire::actingAs($this->student)->test(ImportShow::class, ['workspace' => $this->ws, 'import' => $draft->id])
        ->assertDontSee('Olah di Rekap');
});
