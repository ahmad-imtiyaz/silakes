<?php

use App\Actions\Practicum\ArchiveAndResetWorkspace;
use App\Actions\Practicum\PrepareSession;
use App\Actions\Practicum\StartSession;
use App\Actions\Simulation\Exchange\CheckJknEligibility;
use App\Actions\Simulation\Exchange\SendVisitData;
use App\Actions\Simulation\MedicalRecords\AssignRecordCode;
use App\Actions\Simulation\MedicalRecords\VerifyRecordCode;
use App\Enums\ExchangeStatus;
use App\Enums\ExchangeType;
use App\Enums\SimRole;
use App\Enums\VisitStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\ReferenceCode;
use App\Models\Simulation\SimExchangeLog;
use App\Models\Simulation\SimVisit;
use App\Models\SimWorkspace;
use App\Simulation\Datasets\RsuSehatBersamaDataset;
use App\Simulation\Exchange\MockExchangeReceiver;
use App\Simulation\Exchange\VisitMessageMapper;
use Database\Seeders\ReferenceCodeSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\Models\Activity;

/**
 * Uji U-03 demo pertukaran data dan cek kepesertaan JKN tiruan (langkah 14-2).
 * Rancangan: docs/erd/10-u03-pertukaran-data.md.
 */
beforeEach(function () {
    $this->seed(ReferenceCodeSeeder::class);
    // Tidak boleh ada sambungan keluar sama sekali (AGENT.md §2 butir 4).
    Http::preventStrayRequests();
});

/** Kunjungan riwayat pertama milik pasien ber-No. RM tertentu. */
function exchangeVisit(SimWorkspace $workspace, string $rm): SimVisit
{
    return inWorkspace($workspace, fn () => SimVisit::query()->whereHas('patient', fn ($q) => $q->where('rm_number', $rm))->orderBy('id')->firstOrFail());
}

function exchangeSend(SimWorkspace $workspace, SimVisit $visit, SimRole $role = SimRole::DataOperator): SimExchangeLog
{
    return asSimRole($workspace, $role, fn () => app(SendVisitData::class)->handle($visit));
}

function exchangeCheckCard(SimWorkspace $workspace, string $rm, SimRole $role = SimRole::FrontDesk): SimExchangeLog
{
    return asSimRole($workspace, $role, fn () => app(CheckJknEligibility::class)->handle(simPatient($rm)));
}

test('pemetaan mengonversi pasien, kunjungan, dan diagnosis sesuai rancangan', function () {
    $workspace = seededWorkspace();
    $visit = exchangeVisit($workspace, 'SIM-000004');
    $mapped = inWorkspace($workspace, fn () => app(VisitMessageMapper::class)->map($visit));

    $resources = collect($mapped->message['entry'])->pluck('resource')->keyBy('resourceType');
    $patient = inWorkspace($workspace, fn () => simPatient('SIM-000004'));

    expect($mapped->message['meta']['tag'][0]['display'])->toBe(RsuSehatBersamaDataset::LABEL)
        ->and($resources['Patient']['gender'])->toBe($patient->sex->value)
        ->and($resources['Patient']['birthDate'])->toBe($patient->birth_date->toDateString())
        ->and(collect($resources['Patient']['identifier'])->firstWhere('system', VisitMessageMapper::SYSTEM_NIK)['value'])->toBe($patient->nik)
        ->and($resources['Encounter']['status'])->toBe('finished')
        ->and($resources['Encounter']['class']['code'])->toBe('AMB')
        ->and($resources['Encounter']['subject']['reference'])->toBe('Patient/SIM-000004')
        ->and($resources['Encounter']['period']['start'])->toEndWith('+07:00')
        ->and($resources['Encounter']['diagnosis'])->toBe([['condition' => ['reference' => 'Condition/1'], 'rank' => 1]])
        ->and($resources['Condition']['code']['coding'][0])->toMatchArray(['system' => VisitMessageMapper::SYSTEM_CODE, 'code' => 'I10'])
        ->and($resources['Condition']['verificationStatus'])->toBe('confirmed')
        // Kode tindakan (89.7) tidak dikirim: teks Bu Arum hanya pasien, kunjungan, diagnosis.
        ->and(json_encode($mapped->message))->not->toContain('89.7')
        ->and($mapped->sections['conditions'])->toHaveCount(1)
        ->and($mapped->missingCount())->toBe(0);

    // Telepon dan no. kartu JKN tidak ikut dikirim (hanya data yang diperlukan).
    $jknVisit = exchangeVisit($workspace, 'SIM-000001');
    $jknPatient = inWorkspace($workspace, fn () => simPatient('SIM-000001'));
    $json = json_encode(inWorkspace($workspace, fn () => app(VisitMessageMapper::class)->map($jknVisit))->message);
    expect($jknPatient->jkn_number)->not->toBeNull()
        ->and($json)->not->toContain($jknPatient->jkn_number)
        ->and($json)->not->toContain((string) $jknPatient->phone);
});

test('kunjungan lengkap terkirim dengan ID tiruan yang selalu sama, tanpa sambungan keluar', function () {
    Http::fake();
    $workspace = seededWorkspace();
    $visit = exchangeVisit($workspace, 'SIM-000004');

    $log = exchangeSend($workspace, $visit);

    expect($log->status)->toBe(ExchangeStatus::Success)
        ->and($log->type)->toBe(ExchangeType::VisitBundle)
        ->and($log->reference)->toBe($visit->visit_number)
        ->and($log->sim_role)->toBe(SimRole::DataOperator->value)
        ->and($log->response['note'])->toBe(MockExchangeReceiver::NOTE)
        ->and($log->response['parts']['patient']['id'])->toStartWith('TIRUAN-PSN-')
        ->and($log->response['parts']['encounter']['id'])->toStartWith('TIRUAN-KJN-')
        ->and($log->response['parts']['conditions']['ids'])->toHaveCount(1)
        ->and($log->summary)->toStartWith('Terkirim');

    // Dihitung ulang dari pesan yang sama → ID yang sama.
    $again = asSimRole($workspace, SimRole::DataOperator, fn () => app(MockExchangeReceiver::class)->receiveVisitBundle($log->request));
    expect($again->response['parts'])->toEqual($log->response['parts']);

    expect(Activity::query()->where('event', 'exchange_sent')->where('subject_id', $log->id)->exists())->toBeTrue();
    Http::assertNothingSent();

    // Sudah terkirim → tidak bisa dikirim lagi.
    expect(fn () => exchangeSend($workspace, $visit))->toThrow(BusinessRuleException::class, 'sudah terkirim');
});

test('kunjungan yang belum dikode gagal, lalu terkirim setelah dikode dan diverifikasi di U-02', function () {
    $workspace = seededWorkspace();
    $visit = exchangeVisit($workspace, 'SIM-000001');

    $failed = exchangeSend($workspace, $visit);
    expect($failed->status)->toBe(ExchangeStatus::Failed)
        ->and(collect($failed->response['parts']['conditions']['errors'])->pluck('code')->all())->toBe(['D-1'])
        ->and($failed->response['parts']['patient']['ok'])->toBeTrue()
        ->and($failed->response['parts'])->not->toHaveKey('patient.id')
        ->and($failed->response['parts']['patient'])->not->toHaveKey('id')
        ->and($failed->summary)->toContain('Diagnosis utama belum dikode');
    expect(Activity::query()->where('event', 'exchange_failed')->exists())->toBeTrue();

    // Dikode tetapi belum diverifikasi → D-2.
    $record = inWorkspace($workspace, fn () => $visit->medicalRecord()->firstOrFail());
    $code = asSimRole($workspace, SimRole::Coder, fn () => app(AssignRecordCode::class)->handle($record, ReferenceCode::query()->where('code', 'J06.9')->firstOrFail(), primary: true));
    expect(collect(exchangeSend($workspace, $visit)->response['parts']['conditions']['errors'])->pluck('code')->all())->toBe(['D-2']);

    asSimRole($workspace, SimRole::MedicalRecords, fn () => app(VerifyRecordCode::class)->handle($code, approve: true));
    $sent = exchangeSend($workspace, $visit);

    expect($sent->status)->toBe(ExchangeStatus::Success)
        ->and(inWorkspace($workspace, fn () => SimExchangeLog::query()->where('sim_visit_id', $visit->id)->count()))->toBe(3)
        ->and(inWorkspace($workspace, fn () => SimExchangeLog::sentFor($visit)?->id))->toBe($sent->id);
});

test('semua pelanggaran dilaporkan sekaligus dan log menyimpan salinan pesan saat dikirim', function () {
    $workspace = seededWorkspace();
    $visit = exchangeVisit($workspace, 'SIM-000001');
    inWorkspace($workspace, fn () => simPatient('SIM-000001')->update(['nik' => null]));
    inWorkspace($workspace, fn () => SimVisit::query()->whereKey($visit->id)->update(['doctor_id' => null]));

    $log = exchangeSend($workspace, $visit->refresh());
    $codes = collect($log->response['parts'])->flatMap(fn ($part) => collect($part['errors'])->pluck('code'))->all();

    expect($log->status)->toBe(ExchangeStatus::Failed)
        ->and($codes)->toBe(['P-1', 'K-1', 'D-1']);

    // Data diubah sesudahnya: log tetap menunjukkan pesan yang dulu dikirim.
    $originalName = inWorkspace($workspace, fn () => simPatient('SIM-000001')->name);
    inWorkspace($workspace, fn () => simPatient('SIM-000001')->update(['name' => 'Nama Sesudah Diubah']));
    $stored = inWorkspace($workspace, fn () => SimExchangeLog::query()->findOrFail($log->id));
    expect(collect($stored->request['entry'])->firstWhere('resource.resourceType', 'Patient')['resource']['name'][0]['text'])->toBe($originalName);
});

test('hanya kunjungan selesai yang bisa dikirim', function () {
    $workspace = seededWorkspace();
    $visit = registerAndStart($workspace, 'SIM-000005');

    expect($visit->status)->toBe(VisitStatus::InService)
        ->and(fn () => exchangeSend($workspace, $visit))->toThrow(BusinessRuleException::class, 'Hanya kunjungan berstatus Selesai');
});

test('hanya Operator Data yang bisa mengirim', function () {
    $workspace = seededWorkspace();
    $visit = exchangeVisit($workspace, 'SIM-000004');

    foreach ([SimRole::Analyst, SimRole::Executive, SimRole::FrontDesk] as $role) {
        expect(fn () => exchangeSend($workspace, $visit, $role))->toThrow(AuthorizationException::class);
    }

    expect(inWorkspace($workspace, fn () => SimExchangeLog::query()->count()))->toBe(0);
});

test('cek kepesertaan JKN tiruan: tidak aktif, aktif, dan nomor tidak ditemukan', function () {
    $workspace = seededWorkspace();

    $inactive = exchangeCheckCard($workspace, 'SIM-000012');
    expect($inactive->type)->toBe(ExchangeType::Eligibility)
        ->and($inactive->status)->toBe(ExchangeStatus::Success)
        ->and($inactive->response['active'])->toBeFalse()
        ->and($inactive->summary)->toBe('Peserta tidak aktif: Iuran peserta tertunggak (tiruan)')
        ->and($inactive->reference)->toBe('9999000000012');

    $active = exchangeCheckCard($workspace, 'SIM-000001');
    expect($active->response['active'])->toBeTrue()->and($active->summary)->toBe('Peserta aktif');

    // Nomor kartu bukan 13 angka → tidak ditemukan.
    inWorkspace($workspace, fn () => simPatient('SIM-000002')->update(['jkn_number' => '9999123456']));
    $unknown = exchangeCheckCard($workspace, 'SIM-000002', SimRole::Admission);
    expect($unknown->status)->toBe(ExchangeStatus::Failed)->and($unknown->response['found'])->toBeFalse();

    // Tanpa nomor kartu → tidak bisa dicek; peran tanpa izin pendaftaran ditolak.
    inWorkspace($workspace, fn () => simPatient('SIM-000004')->update(['jkn_number' => null]));
    expect(fn () => exchangeCheckCard($workspace, 'SIM-000004'))->toThrow(BusinessRuleException::class, 'belum diisi')
        ->and(fn () => exchangeCheckCard($workspace, 'SIM-000001', SimRole::DataOperator))->toThrow(AuthorizationException::class);

    expect(Activity::query()->where('event', 'eligibility_checked')->count())->toBe(3);
});

test('log kelompok terpisah, ikut diarsipkan, dan dihapus saat reset', function () {
    Storage::fake(ArchiveAndResetWorkspace::DISK);
    $session = createPracticumSession(studentCount: 2, groupSize: 1);
    $lecturer = $session->practicumClass->lecturer;
    [$workspace, $other] = app(PrepareSession::class)->handle($session, $lecturer)->all();
    app(StartSession::class)->handle($session->refresh(), $lecturer);

    exchangeSend($workspace, exchangeVisit($workspace, 'SIM-000004'));
    exchangeCheckCard($workspace, 'SIM-000012');

    expect(inWorkspace($workspace, fn () => SimExchangeLog::query()->count()))->toBe(2)
        ->and(inWorkspace($other, fn () => SimExchangeLog::query()->count()))->toBe(0);

    $archive = app(ArchiveAndResetWorkspace::class)->handle($workspace, $lecturer, 'Mengulang demo pertukaran data');
    $snapshot = json_decode(Storage::disk('local')->get($archive->snapshot_path), true);

    expect($snapshot['tables']['sim_exchange_logs'])->toHaveCount(2)
        ->and(inWorkspace($workspace, fn () => SimExchangeLog::query()->count()))->toBe(0);
});

test('paket data menyimpan kartu tidak aktif milik pasien jebakan', function () {
    $patients = collect(RsuSehatBersamaDataset::payload()['patients'])->keyBy('rm_number');
    $inactive = RsuSehatBersamaDataset::payload()['mock_services']['jkn_inactive'];
    $trap = collect(RsuSehatBersamaDataset::traps())->firstWhere('key', 'inactive_jkn');

    expect(array_column($inactive, 'card_number'))->toBe([$patients[$trap['rm_number']]['jkn_number']])
        ->and(RsuSehatBersamaDataset::monthPayload()['mock_services'])->toBe(RsuSehatBersamaDataset::payload()['mock_services']);
});
