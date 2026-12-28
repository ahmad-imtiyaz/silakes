<?php

use App\Actions\Practicum\PrepareSession;
use App\Actions\Practicum\StartSession;
use App\Enums\ImportRowStatus;
use App\Enums\ImportStatus;
use App\Enums\ImportTemplate;
use App\Enums\SimRole;
use App\Livewire\Simulation\Imports\ImportIndex;
use App\Livewire\Simulation\Imports\ImportShow;
use App\Models\SimRoleAssignment;
use App\Models\Simulation\SimImport;
use App\Models\Simulation\SimImportRow;
use App\Models\SimWorkspace;
use App\Simulation\CurrentWorkspace;
use App\Simulation\Datasets\RsuSehatBersamaDataset;
use App\Simulation\Imports\ImportFileWriter;
use App\Simulation\Imports\PracticeFiles;
use Database\Seeders\ReferenceCodeSeeder;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use OpenSpout\Reader\XLSX\Reader;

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

    foreach ([SimRole::Analyst, SimRole::Executive, SimRole::FrontDesk] as $role) {
        SimRoleAssignment::query()->create(['sim_workspace_id' => $this->ws->id, 'user_id' => $this->student->id, 'sim_role' => $role]);
    }

    session(['sim_role.'.$this->ws->id => SimRole::DataOperator->value]);
});

/** Berkas latihan dasar sebagai unggahan palsu. */
function practiceUpload(SimWorkspace $workspace, string $format = 'csv'): UploadedFile
{
    [$start] = PracticeFiles::period($workspace);
    $path = ImportFileWriter::toFile($format, ImportTemplate::Visits->definition(), PracticeFiles::rows(PracticeFiles::BASIC, $start));
    $content = (string) file_get_contents($path);
    @unlink($path);

    return UploadedFile::fake()->createWithContent("latihan-dasar.{$format}", $content);
}

/** Unggah berkas latihan dasar lewat halaman impor sebagai Operator Data. */
function uploadThroughPage(object $test): SimImport
{
    Livewire::actingAs($test->student)->test(ImportIndex::class, ['workspace' => $test->ws])
        ->call('openUpload')
        ->set('file', practiceUpload($test->ws))
        ->call('submitUpload')
        ->assertHasNoErrors()
        ->assertRedirect();

    return SimImport::query()->withoutGlobalScopes()->where('sim_workspace_id', $test->ws->id)->latest('id')->firstOrFail();
}

function rowOf(SimImport $import, int $rowNumber): SimImportRow
{
    return SimImportRow::query()->withoutGlobalScopes()->where('sim_import_id', $import->id)->where('row_number', $rowNumber)->firstOrFail();
}

it('menampilkan menu impor dan kamus hanya untuk peran U-03', function () {
    $this->actingAs($this->student)->get(route('sim.home', $this->ws))
        ->assertOk()->assertSee('Impor &amp; Validasi', false)->assertSee('Kamus Data');

    $asFrontDesk = $this->actingAs($this->student)->withSession(['sim_role.'.$this->ws->id => SimRole::FrontDesk->value]);
    $asFrontDesk->get(route('sim.home', $this->ws))->assertOk()->assertDontSee('Impor &amp; Validasi', false);
    $asFrontDesk->get(route('sim.imports.index', $this->ws))->assertForbidden();
    $asFrontDesk->get(route('sim.imports.dictionary', $this->ws))->assertForbidden();
    $asFrontDesk->get(route('sim.imports.template', [$this->ws, 'xlsx']))->assertForbidden();
});

it('kamus data memuat templat, definisi kolom, kode referensi, pengenal unik, format tanggal, dan periode laporan', function () {
    $this->actingAs($this->student)->get(route('sim.imports.dictionary', $this->ws))
        ->assertOk()
        ->assertSeeInOrder(['1. Templat', '2. Definisi kolom', '3. Kode referensi', '4. Pengenal unik', '5. Format tanggal', '6. Periode laporan'])
        ->assertSee('no_kunjungan')->assertSee('waktu_dilayani')
        ->assertSee('POLI-UMUM')->assertSee('JKN')->assertSee('J06.9')
        ->assertSee('Urutan tanggal keliru')
        ->assertSee('Latihan dasar (20 baris)')
        ->assertSee(RsuSehatBersamaDataset::LABEL);
});

it('templat dan berkas latihan yang diunduh memuat label simulasi', function () {
    $csv = $this->actingAs($this->student)->get(route('sim.imports.template', [$this->ws, 'csv']))->assertOk();
    $lines = array_map(fn (string $line) => str_getcsv($line, ';', '"', ''), preg_split('/\r?\n/', trim(ltrim((string) file_get_contents($csv->baseResponse->getFile()->getPathname()), "\xEF\xBB\xBF"))));
    expect($lines[0])->toBe([RsuSehatBersamaDataset::LABEL])
        ->and(array_slice($lines[1], 0, 4))->toBe(['no_kunjungan', 'no_rm', 'nama_pasien', 'waktu_daftar'])
        ->and($lines)->toHaveCount(2);

    $practice = $this->actingAs($this->student)->get(route('sim.imports.practice', [$this->ws, 'dasar', 'csv']))->assertOk();
    expect($practice->headers->get('content-disposition'))->toContain('latihan-impor-dasar-')
        ->and(preg_split('/\r?\n/', trim((string) file_get_contents($practice->baseResponse->getFile()->getPathname()))))->toHaveCount(22);

    $this->actingAs($this->student)->get(route('sim.imports.template', [$this->ws, 'xlsx']))->assertOk()->assertDownload('templat-impor-visits.xlsx');
});

it('operator mengunggah lewat halaman, lalu baris gagal tampil terpisah', function () {
    $import = uploadThroughPage($this);

    expect($import->status)->toBe(ImportStatus::Review)
        ->and(app(CurrentWorkspace::class)->run($this->ws, fn () => $import->statusCounts()))->toMatchArray(['total' => 20, 'accepted' => 18, 'rejected' => 2]);

    Livewire::actingAs($this->student)->test(ImportShow::class, ['workspace' => $this->ws, 'import' => $import->id])
        ->assertSet('tab', 'gagal')
        ->assertSee('Masih ada')->assertSee('J069')
        ->assertSee('Di luar periode')->assertSee('Kode salah')
        ->assertDontSeeHtml('wire:click="finalize"');

    $this->actingAs($this->student)->get(route('sim.imports.index', $this->ws))->assertOk()->assertSee('IMP-0001')->assertSee('18 diterima')->assertSee('2 gagal');
});

it('unggahan berformat lain ditolak sebelum dibaca', function () {
    Livewire::actingAs($this->student)->test(ImportIndex::class, ['workspace' => $this->ws])
        ->set('file', UploadedFile::fake()->createWithContent('catatan.txt', 'bukan data'))
        ->call('submitUpload')
        ->assertHasErrors(['file' => 'extensions']);

    expect(SimImport::query()->withoutGlobalScopes()->count())->toBe(0);
});

it('koreksi wajib beralasan, baris bisa dibuang dan dikembalikan, lalu Analis memfinalisasi', function () {
    $import = uploadThroughPage($this);
    [$start] = PracticeFiles::period($this->ws);
    $answers = collect(PracticeFiles::answerKey(PracticeFiles::BASIC, $start))->keyBy('row');

    $page = Livewire::actingAs($this->student)->test(ImportShow::class, ['workspace' => $this->ws, 'import' => $import->id]);

    // Alasan wajib.
    $page->call('openCorrection', rowOf($import, 15)->id)
        ->assertSet('values.kode_diagnosis', 'J069')
        ->set('values.kode_diagnosis', $answers[15]['fix'])
        ->call('saveCorrection')
        ->assertHasErrors(['reason' => 'required']);
    expect(rowOf($import, 15)->status)->toBe(ImportRowStatus::Rejected);

    $page->set('reason', 'Titik kode hilang, disesuaikan dengan register poli.')->call('saveCorrection')->assertHasNoErrors();
    expect(rowOf($import, 15)->status)->toBe(ImportRowStatus::Corrected);

    // Buang lalu kembalikan baris 9.
    $page->call('openExclude', rowOf($import, 9)->id)->set('reason', 'Coba buang')->call('saveExclude');
    expect(rowOf($import, 9)->status)->toBe(ImportRowStatus::Excluded);
    $page->call('restore', rowOf($import, 9)->id);
    expect(rowOf($import, 9)->status)->toBe(ImportRowStatus::Rejected);

    $page->call('openCorrection', rowOf($import, 9)->id)
        ->set('values.waktu_daftar', $answers[9]['fix'])
        ->set('reason', 'Tahun salah ketik.')
        ->call('saveCorrection');

    $page->set('tab', 'diubah')->assertSee('Tahun salah ketik.')->assertSee('Titik kode hilang');

    // Analis memfinalisasi.
    session(['sim_role.'.$this->ws->id => SimRole::Analyst->value]);
    Livewire::actingAs($this->student)
        ->test(ImportShow::class, ['workspace' => $this->ws, 'import' => $import->id])
        ->assertSeeHtml('wire:click="finalize"')
        ->assertDontSeeHtml('wire:click="openCorrection')
        ->call('finalize')
        ->assertSee('Data impor ini terkunci');

    expect($import->refresh()->status)->toBe(ImportStatus::Final);
});

it('daftar kesalahan per baris diekspor dengan kesalahan awal, isi asli, koreksi, dan alasannya', function () {
    $import = uploadThroughPage($this);

    Livewire::actingAs($this->student)->test(ImportShow::class, ['workspace' => $this->ws, 'import' => $import->id])
        ->call('openCorrection', rowOf($import, 15)->id)
        ->set('values.kode_diagnosis', 'J06.9')
        ->set('reason', 'Titik kode hilang.')
        ->call('saveCorrection');

    $response = $this->actingAs($this->student)->get(route('sim.imports.errors', [$this->ws, $import->id]))
        ->assertOk()->assertDownload('daftar-kesalahan-imp-0001.xlsx');

    $reader = new Reader;
    $reader->open($response->baseResponse->getFile()->getPathname());
    $lines = [];
    foreach ($reader->getSheetIterator() as $sheet) {
        foreach ($sheet->getRowIterator() as $row) {
            $lines[] = array_map(fn ($value) => (string) ($value instanceof DateTimeInterface ? $value->format('c') : $value), $row->toArray());
        }
    }
    $reader->close();

    $row15 = collect($lines)->first(fn (array $line) => $line[0] === '15');
    $row9 = collect($lines)->first(fn (array $line) => $line[0] === '9');

    expect($lines[0][0])->toBe(RsuSehatBersamaDataset::LABEL)
        ->and($row15[1])->toBe('Dikoreksi')
        ->and($row15[2])->toBe('Kode salah')
        ->and($row15[4])->toBe('') // tidak ada kesalahan tersisa
        ->and($row15[5])->toBe('kode_diagnosis: J069')
        ->and($row15[6])->toBe('kode_diagnosis: J06.9')
        ->and($row15[7])->toBe('Titik kode hilang.')
        ->and($row9[1])->toBe('Gagal')
        ->and($row9[2])->toBe('Di luar periode');
});

it('pimpinan melihat jumlah per status tanpa baris tingkat pasien', function () {
    $import = uploadThroughPage($this);
    $asExecutive = $this->actingAs($this->student)->withSession(['sim_role.'.$this->ws->id => SimRole::Executive->value]);

    $asExecutive->get(route('sim.imports.index', $this->ws))->assertOk()->assertSee('IMP-0001')->assertDontSee('Impor berkas');
    $asExecutive->get(route('sim.imports.show', [$this->ws, $import->id]))
        ->assertOk()->assertSee('Pimpinan melihat angka agregat')->assertDontSee('SIM-000001')->assertDontSee('J069');
    $asExecutive->get(route('sim.imports.errors', [$this->ws, $import->id]))->assertForbidden();
    $asExecutive->get(route('sim.imports.dictionary', $this->ws))->assertOk();
});

it('dosen pengampu membaca hasil impor tanpa bisa mengubahnya', function () {
    $import = uploadThroughPage($this);

    Livewire::actingAs($this->lecturer)->test(ImportShow::class, ['workspace' => $this->ws, 'import' => $import->id])
        ->assertSee('J069')
        ->assertDontSeeHtml('wire:click="openCorrection')
        ->assertDontSeeHtml('wire:click="finalize"')
        ->call('openCorrection', rowOf($import, 15)->id)
        ->set('values.kode_diagnosis', 'J06.9')
        ->set('reason', 'Coba')
        ->call('saveCorrection');

    expect(rowOf($import, 15)->status)->toBe(ImportRowStatus::Rejected);
});

it('operator bisa menghapus impor yang belum final dari halaman pemeriksaan', function () {
    $import = uploadThroughPage($this);

    Livewire::actingAs($this->student)->test(ImportShow::class, ['workspace' => $this->ws, 'import' => $import->id])
        ->call('delete')
        ->assertRedirect(route('sim.imports.index', $this->ws));

    expect(SimImport::query()->withoutGlobalScopes()->count())->toBe(0);
});
