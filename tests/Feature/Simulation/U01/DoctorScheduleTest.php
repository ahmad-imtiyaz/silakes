<?php

use App\Actions\Practicum\PrepareSession;
use App\Actions\Practicum\StartSession;
use App\Actions\Simulation\Registration\CancelVisit;
use App\Actions\Simulation\Registration\RegisterVisit;
use App\Actions\Simulation\Registration\TransferVisitUnit;
use App\Enums\SimRole;
use App\Exceptions\BusinessRuleException;
use App\Livewire\Simulation\Service\Registration;
use App\Models\Simulation\SimDoctorSchedule;
use App\Models\Simulation\SimEmployee;
use App\Models\Simulation\SimPatient;
use App\Models\Simulation\SimVisit;
use Livewire\Livewire;

/*
 * Jadwal praktik dokter di pendaftaran U-01 (dokumen Bu Arum: "Pilih tujuan, poli, jadwal, dokter simulasi").
 * 15 Feb 2027 adalah hari Senin; 21 Feb 2027 hari Minggu.
 */

function simDoctor(string $number): SimEmployee
{
    return SimEmployee::query()->where('employee_number', $number)->firstOrFail();
}

function scheduleOf(string $doctor, string $unit, int $day): SimDoctorSchedule
{
    return SimDoctorSchedule::query()
        ->where('sim_employee_id', simDoctor($doctor)->id)
        ->where('sim_service_unit_id', simUnit($unit)->id)
        ->where('day_of_week', $day)
        ->firstOrFail();
}

function registerWithSchedule(string $rm, string $unit, ?SimEmployee $doctor = null, ?SimDoctorSchedule $schedule = null): SimVisit
{
    return app(RegisterVisit::class)->handle(simPatient($rm), simUnit($unit), simPayer('UMUM'), $doctor, $schedule);
}

beforeEach(function () {
    $this->ws = seededWorkspace();
    $this->travelTo(now()->setDate(2027, 2, 15)->setTime(8, 0));
});

it('menyalin jadwal praktik dari paket data, satu baris per hari', function () {
    inWorkspace($this->ws, function () {
        // PGW-001 6 hari + PGW-002 7 hari + PGW-003 3+3 hari + PGW-004 5+1 hari.
        expect(SimDoctorSchedule::query()->count())->toBe(25)
            ->and(scheduleOf('PGW-003', 'POLI-ANAK', 1)->timeRange())->toBe('08:00–12:00')
            ->and(scheduleOf('PGW-003', 'POLI-ANAK', 2)->timeRange())->toBe('13:00–16:00')
            ->and(SimDoctorSchedule::query()->where('sim_service_unit_id', simUnit('IGD')->id)->exists())->toBeFalse();
    });
});

it('memakai dokter yang praktik hari ini secara otomatis bila dokter tidak dipilih', function () {
    asSimRole($this->ws, SimRole::FrontDesk, function () {
        $morning = registerWithSchedule('SIM-000001', 'POLI-UMUM');
        expect($morning->doctor->employee_number)->toBe('PGW-001')
            ->and($morning->doctorSchedule->day_of_week)->toBe(1);

        // Pukul 15.00 yang sedang praktik di Poli Umum adalah dokter sif sore.
        $this->travelTo(now()->setTime(15, 0));
        expect(registerWithSchedule('SIM-000002', 'POLI-UMUM')->doctor->employee_number)->toBe('PGW-002')
            ->and(registerWithSchedule('SIM-000003', 'POLI-ANAK')->doctor->employee_number)->toBe('PGW-003');
    });
});

it('menolak poli yang tidak membuka praktik hari ini dan dokter yang tidak praktik', function () {
    $this->travelTo(now()->setDate(2027, 2, 21)->setTime(9, 0)); // Minggu

    asSimRole($this->ws, SimRole::FrontDesk, function () {
        expect(fn () => registerWithSchedule('SIM-000001', 'POLI-ANAK'))
            ->toThrow(BusinessRuleException::class, 'Poli Anak tidak membuka praktik hari Minggu');

        expect(fn () => registerWithSchedule('SIM-000001', 'POLI-UMUM', simDoctor('PGW-001')))
            ->toThrow(BusinessRuleException::class, 'tidak praktik di Poli Umum hari Minggu');

        expect(fn () => registerWithSchedule('SIM-000001', 'POLI-UMUM', schedule: scheduleOf('PGW-001', 'POLI-UMUM', 1)))
            ->toThrow(BusinessRuleException::class, 'bukan hari ini (Minggu)');

        // Dokter sif sore tetap praktik di hari Minggu.
        expect(registerWithSchedule('SIM-000001', 'POLI-UMUM')->doctor->employee_number)->toBe('PGW-002');
    });
});

it('menolak jadwal milik poli lain atau milik dokter lain', function () {
    asSimRole($this->ws, SimRole::FrontDesk, function () {
        expect(fn () => registerWithSchedule('SIM-000001', 'POLI-UMUM', schedule: scheduleOf('PGW-003', 'POLI-ANAK', 1)))
            ->toThrow(BusinessRuleException::class, 'bukan jadwal Poli Umum');

        expect(fn () => registerWithSchedule('SIM-000001', 'POLI-UMUM', simDoctor('PGW-002'), scheduleOf('PGW-001', 'POLI-UMUM', 1)))
            ->toThrow(BusinessRuleException::class, 'milik dr. Andika Pratama');
    });
});

it('menjaga kuota per hari, dan kunjungan yang dibatalkan membebaskan kuota', function () {
    asSimRole($this->ws, SimRole::FrontDesk, function () {
        $schedule = scheduleOf('PGW-003', 'POLI-ANAK', 1);
        $schedule->update(['quota' => 1]);

        $first = registerWithSchedule('SIM-000001', 'POLI-ANAK', schedule: $schedule);

        expect(fn () => registerWithSchedule('SIM-000002', 'POLI-ANAK', schedule: $schedule))
            ->toThrow(BusinessRuleException::class, 'sudah penuh (1/1 pasien)');

        app(CancelVisit::class)->handle($first, 'Pasien batal datang');
        expect(registerWithSchedule('SIM-000002', 'POLI-ANAK', schedule: $schedule)->sim_doctor_schedule_id)->toBe($schedule->id);

        // Kuota dihitung per tanggal: Senin berikutnya kuotanya kosong lagi.
        $this->travelTo(now()->addWeek());
        expect(registerWithSchedule('SIM-000003', 'POLI-ANAK', schedule: $schedule)->sim_doctor_schedule_id)->toBe($schedule->id);
    });
});

it('tidak memakai jadwal untuk IGD', function () {
    $this->travelTo(now()->setDate(2027, 2, 21)->setTime(23, 30));

    asSimRole($this->ws, SimRole::FrontDesk, function () {
        $visit = registerWithSchedule('SIM-000001', 'IGD', simDoctor('PGW-005'));

        expect($visit->sim_doctor_schedule_id)->toBeNull()
            ->and($visit->doctor->employee_number)->toBe('PGW-005');
    });
});

it('mengalihkan ke dokter poli tujuan yang praktik hari ini, dan menolak poli yang tutup', function () {
    asSimRole($this->ws, SimRole::FrontDesk, function () {
        $visit = registerWithSchedule('SIM-000001', 'POLI-UMUM');
        app(TransferVisitUnit::class)->handle($visit, simUnit('POLI-PD'), 'Perlu dokter spesialis (simulasi)');

        expect($visit->refresh()->doctor->employee_number)->toBe('PGW-004')
            ->and($visit->doctorSchedule->serviceUnit->code)->toBe('POLI-PD');
    });

    $this->travelTo(now()->setDate(2027, 2, 21)->setTime(15, 0)); // Minggu, Poli PD tutup

    asSimRole($this->ws, SimRole::FrontDesk, function () {
        $visit = registerWithSchedule('SIM-000002', 'POLI-UMUM');

        expect(fn () => app(TransferVisitUnit::class)->handle($visit, simUnit('POLI-PD')))
            ->toThrow(BusinessRuleException::class, 'Poli Penyakit Dalam tidak membuka praktik hari Minggu');
        expect($visit->refresh()->serviceUnit->code)->toBe('POLI-UMUM');
    });
});

describe('layar pendaftaran', function () {
    beforeEach(function () {
        $this->travelTo(now()->setDate(2027, 2, 15)->setTime(9, 0));
        $session = createPracticumSession(studentCount: 1, groupSize: 1, roles: [SimRole::FrontDesk]);
        $lecturer = $session->practicumClass->lecturer;
        app(PrepareSession::class)->handle($session, $lecturer);
        app(StartSession::class)->handle($session->refresh(), $lecturer);

        $this->session = $session->workspaces()->firstOrFail();
        $this->student = $this->session->members()->firstOrFail();
        session(['sim_role.'.$this->session->id => SimRole::FrontDesk->value]);
    });

    it('menampilkan jadwal dokter hari ini saat poli dipilih lalu mendaftar dengan jadwal itu', function () {
        $patient = inWorkspace($this->session, fn () => SimPatient::query()->where('rm_number', 'SIM-000007')->firstOrFail());
        [$unitId, $scheduleId] = inWorkspace($this->session, fn () => [simUnit('POLI-ANAK')->id, scheduleOf('PGW-003', 'POLI-ANAK', 1)->id]);

        $page = Livewire::actingAs($this->student)->test(Registration::class, ['workspace' => $this->session])
            ->call('selectPatient', $patient->id)
            ->set('unitId', (string) $unitId)
            ->assertSee('Jadwal dokter hari ini')
            ->assertSee('dr. Bayu Saputra')
            ->assertSee('08:00–12:00')
            ->assertSee('Sedang praktik')
            ->assertSet('scheduleId', (string) $scheduleId);

        $page->call('registerVisit')->assertHasNoErrors();

        $visit = inWorkspace($this->session, fn () => SimVisit::query()->where('sim_patient_id', $patient->id)->latest('id')->firstOrFail());
        expect($visit->sim_doctor_schedule_id)->toBe($scheduleId);
    });

    it('memberi tahu bila poli tidak praktik hari ini', function () {
        $this->travelTo(now()->setDate(2027, 2, 21)->setTime(9, 0));
        $patient = inWorkspace($this->session, fn () => SimPatient::query()->where('rm_number', 'SIM-000007')->firstOrFail());
        $unitId = inWorkspace($this->session, fn () => simUnit('POLI-ANAK')->id);

        Livewire::actingAs($this->student)->test(Registration::class, ['workspace' => $this->session])
            ->call('selectPatient', $patient->id)
            ->set('unitId', (string) $unitId)
            ->assertSee('Poli ini tidak membuka praktik hari ini')
            ->call('registerVisit')
            ->assertHasErrors('scheduleId');
    });

    it('menampilkan tabel jadwal dokter di data induk', function () {
        $this->actingAs($this->student)->get(route('sim.master', ['workspace' => $this->session, 'tab' => 'jadwal']))
            ->assertOk()
            ->assertSee('Jadwal praktik dokter')
            ->assertSee('dr. Lestari Wulan')
            ->assertSee('09:00–13:00')
            ->assertSee('DATA SIMULASI – BUKAN DATA PASIEN NYATA');
    });
});
