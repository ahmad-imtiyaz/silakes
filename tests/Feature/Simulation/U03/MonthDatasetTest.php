<?php

use App\Actions\Simulation\Registration\RegisterPatient;
use App\Enums\BillStatus;
use App\Enums\MedicalRecordStatus;
use App\Enums\SimRole;
use App\Enums\VisitStatus;
use App\Models\Simulation\SimAdmission;
use App\Models\Simulation\SimBedOccupancy;
use App\Models\Simulation\SimBill;
use App\Models\Simulation\SimCompletenessCheck;
use App\Models\Simulation\SimMedicalRecord;
use App\Models\Simulation\SimPatient;
use App\Models\Simulation\SimPayment;
use App\Models\Simulation\SimVisit;
use App\Models\Simulation\SimVisitService;
use App\Simulation\Datasets\MonthlyHistory;
use App\Simulation\SimNumberGenerator;

test('riwayat sebulan selalu sama karena benihnya tetap', function () {
    expect((new MonthlyHistory)->generate())->toBe((new MonthlyHistory)->generate());
});

test('paket data sebulan mengisi riwayat 30 hari yang sudah tuntas', function () {
    $workspace = monthWorkspace();
    $history = (new MonthlyHistory)->generate();

    inWorkspace($workspace, function () use ($history) {
        // 20 pasien latihan + 40 pasien riwayat.
        expect(SimPatient::query()->count())->toBe(60);

        // 6 kunjungan riwayat paket dasar + 7 kunjungan klaim bulan lalu (U-05B) + riwayat sebulan.
        expect(SimVisit::query()->count())->toBe(13 + count($history['visits']));
        expect(SimVisit::query()->where('status', '!=', VisitStatus::Done->value)->count())->toBe(0);

        // Riwayat sebulan sudah lunas; 5 kunjungan paket dasar tetap siap ditagih, tagihan
        // SIM-000014 (jebakan pembayaran ganda U-05B) dan 7 tagihan kunjungan klaim bulan lalu sudah lunas dari paket.
        expect(SimBill::query()->count())->toBe(count($history['visits']) + 8)
            ->and(SimBill::query()->where('status', '!=', BillStatus::Paid->value)->count())->toBe(0);

        // Total tagihan = jumlah layanan setiap kunjungan; pembayaran = total tagihan, kecuali
        // kelebihan Rp100.000 dari jebakan pembayaran ganda SIM-000014.
        $billed = (float) SimBill::query()->sum('total_amount');
        $services = (float) SimVisitService::query()->whereHas('visit', fn ($q) => $q->has('bill'))->sum('amount');
        expect(round($billed, 2))->toBe(round($services, 2))
            ->and(round((float) SimPayment::query()->sum('amount'), 2))->toBe(round($billed + 100000, 2));

        // RME riwayat final; sebagian baru lengkap pada cek kedua.
        expect(SimMedicalRecord::query()->where('status', MedicalRecordStatus::Final->value)->count())->toBeGreaterThan(count($history['visits']))
            ->and(SimCompletenessCheck::query()->where('is_complete', false)->count())->toBeGreaterThan(0);

        // Tidak ada tempat tidur yang dipakai dua episode pada waktu yang sama.
        $occupancies = SimBedOccupancy::query()->orderBy('from_at')->get()->groupBy('sim_bed_id');
        foreach ($occupancies as $list) {
            $list->values()->each(function ($occupancy, $i) use ($list) {
                if ($i > 0) {
                    expect($occupancy->from_at->greaterThanOrEqualTo($list[$i - 1]->to_at))->toBeTrue();
                }
            });
        }
        expect(SimAdmission::query()->whereNull('discharged_at')->count())->toBe(0);

        // Biaya kamar = tarif kelas × jumlah hari menurut tanggal.
        $admission = SimAdmission::query()->with(['visit.services.serviceType', 'occupancies.bed'])->first();
        $room = $admission->visit->services->firstWhere('serviceType.code', 'KMR');
        $days = max(1, (int) $admission->admitted_at->startOfDay()->diffInDays($admission->discharged_at->startOfDay()));
        expect((float) $room->qty)->toBe((float) $days);
    });
});

test('nomor baru melanjutkan setelah riwayat sebulan', function () {
    $workspace = monthWorkspace();

    $visit = registerAndStart($workspace, 'SIM-000007');
    expect($visit->visit_number)->toBe('KJ-'.now()->format('Ymd').'-0001');

    $patient = asSimRole($workspace, SimRole::FrontDesk, fn () => app(RegisterPatient::class)->handle([
        'name' => 'Pasien Uji Lanjutan', 'nik' => '9999111122223333', 'birth_date' => '1990-01-01', 'sex' => 'female',
    ]));
    expect($patient->rm_number)->toBe('SIM-000061');

    $lastBill = inWorkspace($workspace, fn () => SimBill::query()->where('bill_number', 'like', 'TG-'.now()->format('Ym').'-%')->max('bill_number'));
    $next = app(SimNumberGenerator::class)->billNumber($workspace, now());
    expect($next > $lastBill)->toBeTrue();
});
