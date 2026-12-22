<?php

use App\Actions\Simulation\Billing\CorrectPayment;
use App\Actions\Simulation\Billing\FinalizeBill;
use App\Actions\Simulation\Billing\GenerateBill;
use App\Actions\Simulation\Billing\RecordPayment;
use App\Actions\Simulation\Reports\FinalizeReport;
use App\Actions\Simulation\Reports\SaveReport;
use App\Enums\PaymentMethod;
use App\Enums\ReportStatus;
use App\Enums\ReportType;
use App\Enums\SimRole;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimVisit;
use App\Models\User;
use App\Simulation\Reports\OperationalStats;
use App\Simulation\Reports\ReportBuilder;
use App\Simulation\Reports\ReportFilters;
use App\Simulation\Reports\ReportTable;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;

test('median waktu tunggu memakai nilai tengah', function () {
    expect(OperationalStats::describe([30, 10, 20]))->toMatchArray(['count' => 3, 'median' => 20.0, 'average' => 20.0, 'max' => 30])
        ->and(OperationalStats::describe([10, 20, 30, 40])['median'])->toBe(25.0)
        ->and(OperationalStats::describe([])['median'])->toBeNull();
});

test('format angka laporan memakai gaya Indonesia', function () {
    expect(ReportTable::format(1234, 'int'))->toBe('1.234')
        ->and(ReportTable::format(60.25, 'percent'))->toBe('60,3%')
        ->and(ReportTable::format(3.0, 'number'))->toBe('3')
        ->and(ReportTable::format(190000, 'money'))->toBe('Rp190.000')
        ->and(ReportTable::format(null, 'number'))->toBe('–');
});

test('indikator tempat tidur dihitung dengan rumus Barber-Johnson', function () {
    // Paket dasar: satu riwayat rawat inap (SIM-000003) masuk 5 hari lalu, pulang 3 hari kemudian.
    $workspace = seededWorkspace();

    $beds = inWorkspace($workspace, fn () => (new OperationalStats(ReportFilters::lastDays(30)))->bedIndicators());

    expect($beds)->toMatchArray([
        'beds' => 10,
        'days' => 30,
        'patient_days' => 3,   // tanggal pulang tidak dihitung
        'discharges' => 1,
        'los_days' => 3,
        'bor' => 1.0,          // 3 ÷ (10 × 30) × 100%
        'alos' => 3.0,         // 3 ÷ 1
        'bto' => 0.1,          // 1 ÷ 10
        'toi' => 297.0,        // ((10 × 30) − 3) ÷ 1
    ]);
});

test('indikator dengan penyebut nol ditandai tidak dapat dihitung', function () {
    $workspace = seededWorkspace();
    $long = new ReportFilters(CarbonImmutable::today()->subDays(120), CarbonImmutable::today()->subDays(90));

    $beds = inWorkspace($workspace, fn () => (new OperationalStats($long))->bedIndicators());

    expect($beds['discharges'])->toBe(0)
        ->and($beds['alos'])->toBeNull()
        ->and($beds['toi'])->toBeNull()
        ->and($beds['bor'])->toBe(0.0);
});

test('waktu tunggu = jam mulai dilayani dikurangi jam daftar', function () {
    // Riwayat paket dasar: semua kunjungan mulai dilayani 15 menit setelah daftar.
    $workspace = seededWorkspace();

    $wait = inWorkspace($workspace, fn () => (new OperationalStats(ReportFilters::lastDays(30)))->waitTimes());

    expect($wait['count'])->toBe(5)
        ->and($wait['median'])->toBe(15.0)
        ->and($wait['max'])->toBe(15);
});

test('rekap kunjungan konsisten: per unit, per hari, dan per penjamin berjumlah sama', function () {
    $workspace = monthWorkspace();

    $data = inWorkspace($workspace, fn () => (new OperationalStats(ReportFilters::lastDays(30)))->visitSummary());

    expect($data['total'])->toBeGreaterThan(100)
        ->and(array_sum(array_column($data['by_unit'], 'total')))->toBe($data['total'])
        ->and(array_sum($data['by_day']))->toBe($data['total'])
        ->and(array_sum(array_column($data['by_payer'], 'total')))->toBe($data['total'])
        ->and($data['new_patients'] + $data['returning'])->toBe($data['total']);

    // Saringan unit hanya menghitung kunjungan unit itu.
    $poli = inWorkspace($workspace, fn () => simUnit('POLI-UMUM'));
    $filtered = inWorkspace($workspace, fn () => (new OperationalStats(ReportFilters::lastDays(30, $poli->id)))->visitSummary());
    expect($filtered['total'])->toBe(collect($data['by_unit'])->firstWhere('id', $poli->id)['total']);
});

test('riwayat sebulan menghasilkan indikator tempat tidur di sekitar rentang ideal', function () {
    $workspace = monthWorkspace();

    $beds = inWorkspace($workspace, fn () => (new OperationalStats(ReportFilters::lastDays(31)))->bedIndicators());

    expect($beds['discharges'])->toBeGreaterThan(20)
        ->and($beds['bor'])->toBeGreaterThan(40.0)->toBeLessThan(90.0)
        ->and($beds['alos'])->toBeGreaterThan(2.0);
});

test('pendapatan mengikuti pembayaran dan koreksi', function () {
    $workspace = seededWorkspace();
    $visit = inWorkspace($workspace, fn () => SimVisit::query()->whereRelation('patient', 'rm_number', 'SIM-000002')->sole());

    $payment = asSimRole($workspace, SimRole::Cashier, function () use ($visit) {
        $bill = app(GenerateBill::class)->handle($visit);
        app(FinalizeBill::class)->handle($bill);

        return app(RecordPayment::class)->handle($bill->refresh(), PaymentMethod::Cash, 190000);
    });

    $today = ReportFilters::lastDays(1);
    $revenue = inWorkspace($workspace, fn () => (new OperationalStats($today))->revenue());
    expect($revenue['net'])->toBe(190000.0)->and($revenue['by_method']['cash'])->toBe(190000.0)->and($revenue['receipts'])->toBe(1);

    asSimRole($workspace, SimRole::Executive, fn () => app(CorrectPayment::class)->handle($payment, 'Salah input nominal'));

    $revenue = inWorkspace($workspace, fn () => (new OperationalStats($today))->revenue());
    expect($revenue['net'])->toBe(0.0)->and($revenue['corrections'])->toBe(-190000.0);
});

test('laporan final membekukan angka walau data bertambah', function () {
    $workspace = monthWorkspace();
    $filters = ReportFilters::lastDays(30);
    $this->actingAs(User::factory()->mahasiswa()->create());

    $report = asSimRole($workspace, SimRole::Analyst, function () use ($filters) {
        $report = app(SaveReport::class)->handle(ReportType::Visits, $filters, '');

        return app(FinalizeReport::class)->handle($report);
    });

    expect($report->status)->toBe(ReportStatus::Final)
        ->and($report->title)->toContain('Kunjungan')
        ->and($report->finalized_by)->not->toBeNull();
    $frozen = inWorkspace($workspace, fn () => $report->fresh()->table()->total['total']);

    registerAndStart($workspace, 'SIM-000007'); // kunjungan baru hari ini

    $live = inWorkspace($workspace, fn () => app(ReportBuilder::class)->build(ReportType::Visits, $filters)->total['total']);
    expect($live)->toBe($frozen + 1)
        ->and(inWorkspace($workspace, fn () => $report->fresh()->table()->total['total']))->toBe($frozen);

    expect(fn () => asSimRole($workspace, SimRole::Analyst, fn () => app(SaveReport::class)->handle(ReportType::Visits, $filters, 'Ubah', null, $report->fresh())))
        ->toThrow(BusinessRuleException::class, 'Laporan final tidak bisa diubah');
});

test('hanya operator data dan analis yang menyusun laporan', function () {
    $workspace = monthWorkspace();

    foreach ([SimRole::Executive, SimRole::FrontDesk, SimRole::Cashier] as $role) {
        expect(fn () => asSimRole($workspace, $role, fn () => app(SaveReport::class)->handle(ReportType::Visits, ReportFilters::lastDays(7), 'Uji')))
            ->toThrow(AuthorizationException::class);
    }

    $report = asSimRole($workspace, SimRole::DataOperator, fn () => app(SaveReport::class)->handle(ReportType::Revenue, ReportFilters::lastDays(7), 'Uji operator'));
    expect($report->status)->toBe(ReportStatus::Draft);
});
