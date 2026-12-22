<?php

use App\Enums\BedClass;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimPayer;
use App\Models\Simulation\SimServiceType;
use App\Models\Simulation\SimTariff;
use App\Simulation\SimNumberGenerator;
use App\Simulation\TariffResolver;
use Carbon\CarbonImmutable;

beforeEach(function () {
    $this->numbers = app(SimNumberGenerator::class);
});

it('melanjutkan No. RM setelah 20 pasien bawaan paket', function () {
    $workspace = seededWorkspace();

    expect($this->numbers->rmNumber($workspace))->toBe('SIM-000021')
        ->and($this->numbers->rmNumber($workspace))->toBe('SIM-000022');
});

it('memberi nomor kunjungan baru setiap kunjungan, urut per hari', function () {
    $workspace = createWorkspace();
    $day1 = CarbonImmutable::parse('2027-02-15 08:00');
    $day2 = CarbonImmutable::parse('2027-02-16 08:00');

    expect($this->numbers->visitNumber($workspace, $day1))->toBe('KJ-20270215-0001')
        ->and($this->numbers->visitNumber($workspace, $day1))->toBe('KJ-20270215-0002')
        ->and($this->numbers->visitNumber($workspace, $day2))->toBe('KJ-20270216-0001');
});

it('menghitung antrean terpisah per unit layanan', function () {
    $workspace = createWorkspace();
    $today = CarbonImmutable::parse('2027-02-15');

    expect($this->numbers->queueNumber($workspace, 'POLI-UMUM', $today))->toBe(1)
        ->and($this->numbers->queueNumber($workspace, 'POLI-UMUM', $today))->toBe(2)
        ->and($this->numbers->queueNumber($workspace, 'POLI-ANAK', $today))->toBe(1);
});

it('tidak mencampur nomor antar workspace', function () {
    $a = createWorkspace('A');
    $b = createWorkspace('B');

    $this->numbers->rmNumber($a);
    $this->numbers->rmNumber($a);

    expect($this->numbers->rmNumber($b))->toBe('SIM-000001')
        ->and($this->numbers->current($a, 'rm'))->toBe(2);
});

it('membuat nomor tagihan dan kuitansi per bulan', function () {
    $workspace = createWorkspace();
    $at = CarbonImmutable::parse('2027-02-15');

    expect($this->numbers->billNumber($workspace, $at))->toBe('TG-202702-0001')
        ->and($this->numbers->receiptNumber($workspace, $at))->toBe('KW-202702-0001')
        ->and($this->numbers->receiptNumber($workspace, $at->addMonth()))->toBe('KW-202703-0001');
});

describe('pencarian tarif', function () {
    beforeEach(function () {
        $this->workspace = seededWorkspace();
        $this->at = CarbonImmutable::parse('2027-02-15');
    });

    it('memakai tarif umum dari paket data', function () {
        inWorkspace($this->workspace, function () {
            $type = SimServiceType::query()->where('code', 'KONS-UMUM')->first();

            expect((float) app(TariffResolver::class)->resolve($type, null, null, $this->at)->amount)->toBe(75000.0);
        });
    });

    it('memilih tarif kamar sesuai kelas', function () {
        inWorkspace($this->workspace, function () {
            $room = SimServiceType::query()->where('code', 'KMR')->first();
            $resolver = app(TariffResolver::class);

            expect((float) $resolver->resolve($room, null, BedClass::Class3, $this->at)->amount)->toBe(150000.0)
                ->and((float) $resolver->resolve($room, null, BedClass::Vip, $this->at)->amount)->toBe(750000.0);
        });
    });

    it('mendahulukan tarif khusus penjamin dan tarif terbaru', function () {
        inWorkspace($this->workspace, function () {
            $type = SimServiceType::query()->where('code', 'KONS-UMUM')->first();
            $jkn = SimPayer::query()->where('code', 'JKN')->first();
            $umum = SimPayer::query()->where('code', 'UMUM')->first();

            SimTariff::query()->create(['sim_service_type_id' => $type->id, 'sim_payer_id' => $jkn->id, 'amount' => 60000, 'valid_from' => '2026-01-01']);
            SimTariff::query()->create(['sim_service_type_id' => $type->id, 'amount' => 80000, 'valid_from' => '2027-02-01']);
            SimTariff::query()->create(['sim_service_type_id' => $type->id, 'amount' => 99000, 'valid_from' => '2027-03-01']); // belum berlaku

            $resolver = app(TariffResolver::class);

            expect((float) $resolver->resolve($type, $jkn, null, $this->at)->amount)->toBe(60000.0)
                ->and((float) $resolver->resolve($type, $umum, null, $this->at)->amount)->toBe(80000.0)
                ->and((float) $resolver->resolve($type, $umum, null, CarbonImmutable::parse('2027-01-10'))->amount)->toBe(75000.0);
        });
    });

    it('menolak layanan yang tarifnya belum diatur', function () {
        inWorkspace($this->workspace, function () {
            $type = SimServiceType::query()->create(['code' => 'BARU', 'name' => 'Layanan Baru', 'category' => 'procedure']);

            expect(fn () => app(TariffResolver::class)->resolve($type, null, null, $this->at))
                ->toThrow(BusinessRuleException::class, 'Tarif layanan "Layanan Baru" belum diatur');
        });
    });
});
