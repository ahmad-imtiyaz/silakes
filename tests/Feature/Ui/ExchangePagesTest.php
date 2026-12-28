<?php

use App\Actions\Practicum\PrepareSession;
use App\Actions\Practicum\StartSession;
use App\Actions\Simulation\Exchange\SendVisitData;
use App\Enums\SimRole;
use App\Grading\AnswerKey;
use App\Grading\WorkSummary;
use App\Livewire\Simulation\Exchange\ExchangeIndex;
use App\Livewire\Simulation\Exchange\ExchangeShow;
use App\Livewire\Simulation\Service\Registration;
use App\Models\SimRoleAssignment;
use App\Models\Simulation\SimExchangeLog;
use App\Models\Simulation\SimVisit;
use App\Models\SimWorkspace;
use App\Simulation\Datasets\RsuSehatBersamaDataset;
use Database\Seeders\ReferenceCodeSeeder;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

/**
 * Halaman U-03 demo pertukaran data dan tombol cek kepesertaan di Pendaftaran (langkah 14-3).
 */
beforeEach(function () {
    $this->seed(ReferenceCodeSeeder::class);
    Http::preventStrayRequests();

    $session = createPracticumSession(studentCount: 1, groupSize: 1, roles: [SimRole::DataOperator]);
    $lecturer = $session->practicumClass->lecturer;
    app(PrepareSession::class)->handle($session, $lecturer);
    app(StartSession::class)->handle($session->refresh(), $lecturer);

    $this->ws = $session->workspaces()->firstOrFail();
    $this->student = $this->ws->members()->firstOrFail();
    $this->lecturer = $lecturer;

    foreach ([SimRole::Analyst, SimRole::Executive, SimRole::FrontDesk] as $role) {
        SimRoleAssignment::query()->create(['sim_workspace_id' => $this->ws->id, 'user_id' => $this->student->id, 'sim_role' => $role]);
    }

    $this->coded = exchangePageVisit($this->ws, 'SIM-000004');   // I10 terverifikasi → bisa terkirim
    $this->uncoded = exchangePageVisit($this->ws, 'SIM-000001'); // belum dikode → gagal D-1
});

function exchangePageVisit(SimWorkspace $ws, string $rm): SimVisit
{
    return inWorkspace($ws, fn () => SimVisit::query()->whereRelation('patient', 'rm_number', $rm)->orderBy('id')->firstOrFail());
}

function bertugas(SimWorkspace $ws, SimRole $role): void
{
    session(['sim_role.'.$ws->id => $role->value]);
}

it('Operator Data melihat kunjungan selesai, memetakan, lalu mengirim ke penerima tiruan', function () {
    bertugas($this->ws, SimRole::DataOperator);

    $this->actingAs($this->student)->get(route('sim.reports.dashboard', $this->ws))->assertOk()->assertSee('Pertukaran Data');

    Livewire::actingAs($this->student)->test(ExchangeIndex::class, ['workspace' => $this->ws])
        ->assertSee($this->coded->visit_number)
        ->assertSee($this->uncoded->visit_number)
        ->assertSee('Belum dikode')
        ->assertSee('Terverifikasi')
        ->assertSee('Petakan &amp; kirim', false);

    $page = Livewire::actingAs($this->student)->test(ExchangeShow::class, ['workspace' => $this->ws, 'visit' => $this->coded->id])
        ->assertSee('Pemetaan data')
        ->assertSee('Patient.identifier (NIK)')
        ->assertSee('Encounter.period.end')
        ->assertSee('Contoh pesan')
        ->assertSee(RsuSehatBersamaDataset::LABEL)
        ->assertSee('Kirim (respons tiruan)')
        ->call('send');

    $log = inWorkspace($this->ws, fn () => SimExchangeLog::sentFor($this->coded));
    expect($log)->not->toBeNull();
    $page->assertSee('Terkirim')->assertSee($log->response['parts']['encounter']['id'])->assertSee('salinan yang terkirim');

    // Kirim kedua ditolak; tidak ada log baru.
    $page->call('send');
    expect(inWorkspace($this->ws, fn () => SimExchangeLog::query()->count()))->toBe(1);

    Livewire::actingAs($this->student)->withQueryParams(['status' => 'terkirim'])->test(ExchangeIndex::class, ['workspace' => $this->ws])
        ->assertSee($this->coded->visit_number)
        ->assertDontSee($this->uncoded->visit_number)
        ->set('tab', 'log')
        ->assertSee('Kirim data kunjungan')
        ->assertSee('Ekspor log (Excel)');
});

it('kunjungan dengan isian kosong ditandai dan pengiriman gagal dengan alasannya', function () {
    bertugas($this->ws, SimRole::DataOperator);

    Livewire::actingAs($this->student)->test(ExchangeShow::class, ['workspace' => $this->ws, 'visit' => $this->uncoded->id])
        ->assertSee('isian wajib masih kosong')
        ->assertSee('Kosong')
        ->call('send')
        ->assertSee('Ditolak')
        ->assertSee('D-1')
        ->assertSee('Diagnosis utama belum dikode');

    Livewire::actingAs($this->student)->test(ExchangeIndex::class, ['workspace' => $this->ws])
        ->set('state', 'gagal')
        ->assertSee($this->uncoded->visit_number)
        ->assertDontSee($this->coded->visit_number);

    Http::assertNothingSent();
});

it('Analis dan dosen hanya melihat; Pimpinan hanya kartu jumlah; Petugas Loket tidak bisa membuka', function () {
    bertugas($this->ws, SimRole::Analyst);
    Livewire::actingAs($this->student)->test(ExchangeShow::class, ['workspace' => $this->ws, 'visit' => $this->coded->id])
        ->assertSee('Pemetaan data')
        ->assertDontSee('Kirim (respons tiruan)')
        ->call('send');
    expect(inWorkspace($this->ws, fn () => SimExchangeLog::query()->count()))->toBe(0);

    Livewire::actingAs($this->lecturer)->test(ExchangeIndex::class, ['workspace' => $this->ws])
        ->assertSee($this->coded->visit_number)
        ->assertSee('Lihat pemetaan');

    bertugas($this->ws, SimRole::Executive);
    Livewire::actingAs($this->student)->test(ExchangeIndex::class, ['workspace' => $this->ws])
        ->assertSee('Kunjungan terkirim')
        ->assertSee('Rincian hanya untuk Operator Data dan Analis')
        ->assertDontSee($this->coded->visit_number);
    $this->actingAs($this->student)->get(route('sim.exchange.show', [$this->ws, $this->coded->id]))->assertForbidden();
    $this->actingAs($this->student)->get(route('sim.exchange.print', [$this->ws, $this->coded->id]))->assertForbidden();
    $this->actingAs($this->student)->get(route('sim.exchange.export', [$this->ws, 'csv']))->assertForbidden();

    bertugas($this->ws, SimRole::FrontDesk);
    $this->actingAs($this->student)->get(route('sim.exchange.index', $this->ws))->assertForbidden();
});

it('cetak pemetaan dan ekspor log memuat label simulasi dan angka yang sama dengan log', function () {
    asSimRole($this->ws, SimRole::DataOperator, fn () => app(SendVisitData::class)->handle($this->coded));
    asSimRole($this->ws, SimRole::DataOperator, fn () => app(SendVisitData::class)->handle($this->uncoded));
    bertugas($this->ws, SimRole::Analyst);

    $this->actingAs($this->student)->get(route('sim.exchange.print', [$this->ws, $this->uncoded->id]))
        ->assertOk()
        ->assertSee(RsuSehatBersamaDataset::LABEL)
        ->assertSee('Pemetaan data kunjungan '.$this->uncoded->visit_number)
        ->assertSee('KOSONG')
        ->assertSee('Diagnosis utama belum dikode');

    $csv = $this->actingAs($this->student)->get(route('sim.exchange.export', [$this->ws, 'csv', 'hasil' => 'failed']));
    $csv->assertOk();
    $lines = array_map(fn ($l) => str_getcsv($l, ';', '"', ''), preg_split('/\r?\n/', trim(ltrim($csv->streamedContent(), "\xEF\xBB\xBF"))));
    $byLabel = collect($lines)->keyBy(0);

    expect($lines[0][0])->toBe(RsuSehatBersamaDataset::LABEL)
        ->and($byLabel['Jumlah baris'][1])->toBe('1')
        ->and($byLabel['Saringan'][1])->toContain('Gagal')
        ->and(collect($lines)->pluck(2))->toContain($this->uncoded->visit_number)
        ->and(collect($lines)->pluck(2))->not->toContain($this->coded->visit_number);

    $this->actingAs($this->student)->get(route('sim.exchange.export', [$this->ws, 'xlsx']))->assertOk();
});

it('Pendaftaran: cek kepesertaan JKN tiruan hanya peringatan dan tercatat di kunci jawaban', function () {
    bertugas($this->ws, SimRole::FrontDesk);
    $patient = inWorkspace($this->ws, fn () => simPatient('SIM-000012'));
    $umum = inWorkspace($this->ws, fn () => simPayer('UMUM'));

    $page = Livewire::actingAs($this->student)->test(Registration::class, ['workspace' => $this->ws])
        ->call('selectPatient', $patient->id)
        ->assertSee('Cek kepesertaan (tiruan)')
        ->call('checkEligibility')
        ->assertSee('Peserta tidak aktif')
        ->assertSee('Iuran peserta tertunggak (tiruan)')
        ->assertSee('Pendaftaran tetap bisa dilanjutkan');

    // Penjamin selain JKN: tombol hilang.
    $page->set('payerId', (string) $umum->id)->assertDontSee('Cek kepesertaan (tiruan)');

    // Hanya peringatan: kunjungan tetap bisa didaftarkan dengan penjamin JKN.
    $jkn = inWorkspace($this->ws, fn () => simPayer('JKN'));
    $page->set('payerId', (string) $jkn->id)
        ->set('unitId', inWorkspace($this->ws, fn () => simUnit('IGD')->id))
        ->call('registerVisit')
        ->assertHasNoErrors();
    expect(inWorkspace($this->ws, fn () => SimVisit::query()->where('sim_patient_id', $patient->id)->where('sim_payer_id', $jkn->id)->exists()))->toBeTrue();

    $row = collect((new AnswerKey($this->ws->refresh()))->checks())->firstWhere('title', 'Jebakan: kepesertaan JKN tidak aktif');
    expect($row['actual'])->toContain('kepesertaan dicek: peserta tidak aktif')
        ->and($row['status'])->toBe('mismatch');

    // Peran lain di U-03 tetap melihat cek ini di log pengiriman.
    bertugas($this->ws, SimRole::Analyst);
    Livewire::actingAs($this->student)->withQueryParams(['tab' => 'log'])->test(ExchangeIndex::class, ['workspace' => $this->ws])
        ->assertSee('Cek kepesertaan JKN')
        ->assertSee('Tidak aktif');
});

it('hasil kerja menghitung data terkirim U-03', function () {
    asSimRole($this->ws, SimRole::DataOperator, fn () => app(SendVisitData::class)->handle($this->coded));
    asSimRole($this->ws, SimRole::DataOperator, fn () => app(SendVisitData::class)->handle($this->uncoded));

    $outputs = collect((new WorkSummary($this->ws->refresh()))->outputs())->pluck('value', 'label');
    expect($outputs['Data terkirim (U-03)'])->toBe(1);
});
