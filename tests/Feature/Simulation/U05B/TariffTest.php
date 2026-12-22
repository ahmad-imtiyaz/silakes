<?php

use App\Actions\Simulation\Billing\SetTariff;
use App\Actions\Simulation\Registration\AddVisitService;
use App\Enums\BedClass;
use App\Enums\SimRole;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimTariff;
use App\Models\SimWorkspace;
use App\Models\User;
use App\Simulation\TariffResolver;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Spatie\Activitylog\Models\Activity;

beforeEach(function () {
    $this->travelTo(now()->setDate(2027, 2, 15)->setTime(9, 0));
    $this->ws = seededWorkspace();
    $this->actingAs(User::factory()->mahasiswa()->create());
});

/**
 * @param  array<string, mixed>  $overrides
 */
function setTariff(SimWorkspace $ws, array $overrides = [], SimRole $role = SimRole::FinanceOfficer): SimTariff
{
    return asSimRole($ws, $role, fn () => app(SetTariff::class)->handle([
        'serviceTypeId' => simServiceType($overrides['code'] ?? 'KONS-UMUM')->id,
        'payerId' => $overrides['payerId'] ?? null,
        'bedClass' => $overrides['bedClass'] ?? null,
        'amount' => $overrides['amount'] ?? 90000,
        'validFrom' => $overrides['validFrom'] ?? '2027-02-16',
        'reason' => $overrides['reason'] ?? 'Penyesuaian tarif tahun anggaran',
    ]));
}

function tariffOn(SimWorkspace $ws, string $code, string $date, ?BedClass $class = null): float
{
    return inWorkspace($ws, fn () => (float) app(TariffResolver::class)->resolve(simServiceType($code), null, $class, Carbon::parse($date))->amount);
}

it('menutup tarif lama sehari sebelum tarif baru berlaku dan mencatat alasannya', function () {
    $new = setTariff($this->ws);

    expect(tariffOn($this->ws, 'KONS-UMUM', '2027-02-15'))->toBe(75000.0)
        ->and(tariffOn($this->ws, 'KONS-UMUM', '2027-02-16'))->toBe(90000.0)
        ->and($new->valid_to)->toBeNull();

    inWorkspace($this->ws, function () {
        $periods = SimTariff::query()->whereRelation('serviceType', 'code', 'KONS-UMUM')->whereNull('sim_payer_id')->orderBy('valid_from')->get();
        expect($periods)->toHaveCount(2)
            ->and($periods[0]->valid_to->toDateString())->toBe('2027-02-15');
    });

    $log = Activity::query()->where('event', 'tariff_changed')->sole();
    expect($log->description)->toBe('Tarif Konsultasi dokter umum (Semua penjamin · Semua kelas) Rp75.000 → Rp90.000 mulai 16 Feb 2027')
        ->and($log->properties['reason'])->toBe('Penyesuaian tarif tahun anggaran')
        ->and($log->properties['sim_role'])->toBe('finance_officer');
});

it('membekukan harga layanan yang sudah tercatat walau tarif berubah hari itu juga', function () {
    $first = registerAndStart($this->ws, 'SIM-000006');
    $before = asSimRole($this->ws, SimRole::CareProvider, fn () => app(AddVisitService::class)->handle($first, simServiceType('KONS-UMUM')));

    setTariff($this->ws, ['validFrom' => '2027-02-15', 'amount' => 90000]);

    $second = registerAndStart($this->ws, 'SIM-000007');
    $after = asSimRole($this->ws, SimRole::CareProvider, fn () => app(AddVisitService::class)->handle($second, simServiceType('KONS-UMUM')));

    expect((float) $before->refresh()->unit_price)->toBe(75000.0)
        ->and((float) $after->unit_price)->toBe(90000.0);
});

it('mengoreksi tarif pada tanggal berlaku yang sama tanpa menambah periode', function () {
    setTariff($this->ws, ['amount' => 90000]);
    setTariff($this->ws, ['amount' => 85000]);

    expect(tariffOn($this->ws, 'KONS-UMUM', '2027-02-16'))->toBe(85000.0);
    inWorkspace($this->ws, fn () => expect(SimTariff::query()->whereRelation('serviceType', 'code', 'KONS-UMUM')->whereNull('sim_payer_id')->count())->toBe(2));
});

it('memisahkan tarif kamar per kelas', function () {
    setTariff($this->ws, ['code' => 'KMR', 'bedClass' => BedClass::Class3->value, 'amount' => 175000]);

    expect(tariffOn($this->ws, 'KMR', '2027-02-16', BedClass::Class3))->toBe(175000.0)
        ->and(tariffOn($this->ws, 'KMR', '2027-02-16', BedClass::Vip))->toBe(750000.0);
});

it('menolak tanggal lampau, tanggal sebelum tarif terakhir, dan tarif yang sama', function () {
    expect(fn () => setTariff($this->ws, ['validFrom' => '2027-02-14']))
        ->toThrow(ValidationException::class, 'Tarif baru berlaku paling cepat hari ini.');

    setTariff($this->ws, ['validFrom' => '2027-03-01']);

    expect(fn () => setTariff($this->ws, ['validFrom' => '2027-02-20', 'amount' => 80000]))
        ->toThrow(BusinessRuleException::class, 'yang mulai berlaku 01 Mar 2027. Tarif baru harus mulai sesudah tanggal itu.')
        ->and(fn () => setTariff($this->ws, ['code' => 'REG', 'amount' => (int) tariffOn($this->ws, 'REG', '2027-02-15')]))
        ->toThrow(BusinessRuleException::class, 'Tarif baru sama dengan tarif yang sedang berlaku.');
});

it('hanya Bagian Keuangan yang boleh mengubah tarif', function () {
    expect(fn () => setTariff($this->ws, role: SimRole::Cashier))
        ->toThrow(AuthorizationException::class, 'Peran Kasir tidak berhak mengubah tarif layanan.');
});
