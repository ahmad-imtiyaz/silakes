<?php

use App\Actions\Simulation\Ancillary\CompleteAncillaryOrder;
use App\Actions\Simulation\Ancillary\OrderAncillary;
use App\Actions\Simulation\Ancillary\StartAncillaryOrder;
use App\Actions\Simulation\Registration\AddVisitService;
use App\Actions\Simulation\Registration\CallQueueTicket;
use App\Actions\Simulation\Registration\CancelVisit;
use App\Actions\Simulation\Registration\FinishVisit;
use App\Actions\Simulation\Registration\RegisterPatient;
use App\Actions\Simulation\Registration\RegisterVisit;
use App\Actions\Simulation\Registration\SkipQueueTicket;
use App\Actions\Simulation\Registration\StartService;
use App\Actions\Simulation\Registration\TransferVisitUnit;
use App\Actions\Simulation\Registration\UpdatePatientIdentity;
use App\Enums\QueueStatus;
use App\Enums\SimRole;
use App\Enums\VisitServiceStatus;
use App\Enums\VisitStatus;
use App\Exceptions\BusinessRuleException;
use App\Exceptions\DuplicatePatientException;
use App\Models\Simulation\SimPatient;
use App\Models\Simulation\SimTariff;
use App\Simulation\Datasets\RsuSehatBersamaDataset;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;
use Spatie\Activitylog\Models\Activity;

beforeEach(function () {
    $this->ws = seededWorkspace();
    $this->travelTo(now()->setDate(2027, 2, 15)->setTime(8, 0));
});

describe('uji penerimaan U-01', function () {
    it('memakai No. RM lama untuk pasien lama, dan setiap kunjungan mendapat nomor baru', function () {
        $first = registerAndStart($this->ws, 'SIM-000007');
        asSimRole($this->ws, SimRole::CareProvider, fn () => app(FinishVisit::class)->handle($first));

        $this->travelTo(now()->addDays(7));
        $second = registerAndStart($this->ws, 'SIM-000007');

        inWorkspace($this->ws, function () use ($first, $second) {
            expect($first->patient->rm_number)->toBe('SIM-000007')
                ->and($second->patient->rm_number)->toBe('SIM-000007')
                ->and($second->visit_number)->not->toBe($first->visit_number)
                ->and(SimPatient::query()->count())->toBe(20)
                // 1 kunjungan riwayat bulan lalu (kasus klaim U-05B) + 2 kunjungan baru.
                ->and(simPatient('SIM-000007')->visits()->count())->toBe(3);
        });
    });
});

describe('registrasi pasien', function () {
    it('menolak membuat pasien baru untuk pasien yang sudah ada (jebakan paket data)', function () {
        $trap = collect(RsuSehatBersamaDataset::traps())->firstWhere('key', 'duplicate_patient');

        asSimRole($this->ws, SimRole::FrontDesk, function () use ($trap) {
            try {
                app(RegisterPatient::class)->handle(['name' => 'SITI  Rahmawati', 'birth_date' => '1988-04-21', 'sex' => 'female']);
                $this->fail('Seharusnya ditolak sebagai calon duplikat.');
            } catch (DuplicatePatientException $e) {
                expect($e->blocking)->toBeFalse()
                    ->and($e->candidates->pluck('rm_number')->all())->toBe([$trap['rm_number']]);
            }
        });
    });

    it('selalu menolak NIK yang sudah terdaftar, walau dikonfirmasi', function () {
        asSimRole($this->ws, SimRole::FrontDesk, function () {
            expect(fn () => app(RegisterPatient::class)->handle(
                ['name' => 'Nama Lain', 'birth_date' => '2001-01-01', 'sex' => 'male', 'nik' => simPatient('SIM-000003')->nik],
                confirmedDifferentPerson: true,
            ))->toThrow(DuplicatePatientException::class, 'NIK ini sudah terdaftar');
        });
    });

    it('membuat pasien baru dengan No. RM berikutnya dan berkas rekam medisnya', function () {
        $patient = asSimRole($this->ws, SimRole::FrontDesk, fn () => app(RegisterPatient::class)->handle([
            'name' => 'Bunga Lestari', 'birth_date' => '1999-09-09', 'sex' => 'female', 'nik' => '9999123412341234',
        ]));

        expect($patient->rm_number)->toBe('SIM-000021')
            ->and($patient->recordFile->shelf_code)->toBe('RAK-21');
    });

    it('mencatat bila petugas tetap mendaftarkan orang berbeda yang mirip', function () {
        $patient = asSimRole($this->ws, SimRole::FrontDesk, fn () => app(RegisterPatient::class)->handle(
            ['name' => 'Siti Rahmawati', 'birth_date' => '1988-04-21', 'sex' => 'female'],
            confirmedDifferentPerson: true,
        ));

        expect($patient->rm_number)->toBe('SIM-000021')
            ->and(Activity::query()->where('event', 'duplicate_override')->sole()->properties['candidates'])->toBe(['SIM-000007']);
    });

    it('menolak NIK yang tampak asli', function () {
        asSimRole($this->ws, SimRole::FrontDesk, function () {
            expect(fn () => app(RegisterPatient::class)->handle(['name' => 'Uji', 'birth_date' => '2000-01-01', 'sex' => 'male', 'nik' => '3374010101000001']))
                ->toThrow(ValidationException::class, 'NIK harus fiktif');
        });
    });

    it('hanya boleh dilakukan petugas loket atau admisi', function () {
        asSimRole($this->ws, SimRole::Cashier, function () {
            expect(fn () => app(RegisterPatient::class)->handle(['name' => 'Uji', 'birth_date' => '2000-01-01', 'sex' => 'male']))
                ->toThrow(AuthorizationException::class);
        });
    });

    it('memperbaiki identitas tanpa mengubah No. RM dan mencatat nilai lamanya', function () {
        asSimRole($this->ws, SimRole::FrontDesk, function () {
            $patient = simPatient('SIM-000002');
            app(UpdatePatientIdentity::class)->handle($patient, [...$patient->only(['name', 'sex', 'nik']), 'birth_date' => '1978-07-25', 'name' => 'Budi Santosa'], 'Salah ketik nama');

            expect($patient->refresh()->name)->toBe('Budi Santosa')->and($patient->rm_number)->toBe('SIM-000002');

            $log = Activity::query()->where('event', 'patient_identity_updated')->sole();
            expect($log->properties['before']['name'])->toBe('Budi Santoso')
                ->and($log->properties['reason'])->toBe('Salah ketik nama')
                ->and($log->properties['sim_role'])->toBe('front_desk');
        });
    });
});

describe('kunjungan dan antrean', function () {
    it('menerbitkan antrean per poli dan mencatat biaya pendaftaran', function () {
        asSimRole($this->ws, SimRole::FrontDesk, function () {
            $a = app(RegisterVisit::class)->handle(simPatient('SIM-000001'), simUnit('POLI-UMUM'), simPayer('UMUM'));
            $b = app(RegisterVisit::class)->handle(simPatient('SIM-000002'), simUnit('POLI-UMUM'), simPayer('UMUM'));
            $c = app(RegisterVisit::class)->handle(simPatient('SIM-000003'), simUnit('POLI-ANAK'), simPayer('JKN'));
            $igd = app(RegisterVisit::class)->handle(simPatient('SIM-000004'), simUnit('IGD'), simPayer('ASR'));

            expect($a->visit_number)->toBe('KJ-20270215-0001')
                ->and($a->queueTickets->sole()->number)->toBe(1)
                ->and($b->queueTickets->sole()->number)->toBe(2)
                ->and($c->queueTickets->sole()->number)->toBe(1)
                ->and($igd->queueTickets)->toBeEmpty()
                ->and($a->status)->toBe(VisitStatus::Waiting)
                ->and((float) $a->services->sole()->amount)->toBe(25000.0);
        });
    });

    it('menolak tujuan bukan poli/IGD dan kunjungan aktif ganda di poli yang sama', function () {
        asSimRole($this->ws, SimRole::FrontDesk, function () {
            expect(fn () => app(RegisterVisit::class)->handle(simPatient('SIM-000001'), simUnit('LAB'), simPayer('UMUM')))
                ->toThrow(BusinessRuleException::class, 'bukan tujuan pendaftaran');

            app(RegisterVisit::class)->handle(simPatient('SIM-000001'), simUnit('POLI-UMUM'), simPayer('UMUM'));

            expect(fn () => app(RegisterVisit::class)->handle(simPatient('SIM-000001'), simUnit('POLI-UMUM'), simPayer('UMUM')))
                ->toThrow(BusinessRuleException::class, 'masih memiliki kunjungan aktif');
        });
    });

    it('memanggil, melewati, memanggil ulang, lalu melayani', function () {
        asSimRole($this->ws, SimRole::FrontDesk, function () {
            $visit = app(RegisterVisit::class)->handle(simPatient('SIM-000001'), simUnit('POLI-UMUM'), simPayer('UMUM'));
            $ticket = $visit->queueTickets->sole();

            $this->travelTo(now()->addMinutes(10));
            app(CallQueueTicket::class)->handle($ticket);
            app(SkipQueueTicket::class)->handle($ticket);
            expect($ticket->status)->toBe(QueueStatus::Skipped);

            $this->travelTo(now()->addMinutes(5));
            app(CallQueueTicket::class)->handle($ticket);
            app(StartService::class)->handle($visit->refresh());

            expect($ticket->refresh()->status)->toBe(QueueStatus::Done)
                ->and($visit->status)->toBe(VisitStatus::InService)
                ->and($visit->called_at->format('H:i'))->toBe('08:10') // panggilan pertama
                ->and($visit->started_at->format('H:i'))->toBe('08:15');
        });
    });

    it('mengalihkan poli dengan antrean baru di poli tujuan', function () {
        asSimRole($this->ws, SimRole::FrontDesk, function () {
            $visit = app(RegisterVisit::class)->handle(simPatient('SIM-000001'), simUnit('POLI-UMUM'), simPayer('UMUM'));
            $transfer = app(TransferVisitUnit::class)->handle($visit, simUnit('POLI-PD'), 'Perlu dokter spesialis (simulasi)');

            $visit->refresh();
            expect($visit->serviceUnit->code)->toBe('POLI-PD')
                ->and($transfer->fromUnit->code)->toBe('POLI-UMUM')
                ->and($visit->queueTickets()->where('status', 'waiting')->sole()->serviceUnit->code)->toBe('POLI-PD')
                ->and($visit->visit_number)->toBe('KJ-20270215-0001');
        });
    });

    it('membatalkan kunjungan yang belum dilayani dengan alasan dan jejak', function () {
        asSimRole($this->ws, SimRole::FrontDesk, function () {
            $visit = app(RegisterVisit::class)->handle(simPatient('SIM-000001'), simUnit('POLI-UMUM'), simPayer('UMUM'));

            expect(fn () => app(CancelVisit::class)->handle($visit, ' '))->toThrow(BusinessRuleException::class, 'Alasan');

            app(CancelVisit::class)->handle($visit, 'Salah memilih poli');

            expect($visit->refresh()->status)->toBe(VisitStatus::Cancelled)
                ->and($visit->services->sole()->status)->toBe(VisitServiceStatus::Cancelled)
                ->and(Activity::query()->where('event', 'visit_cancelled')->sole()->properties['reason'])->toBe('Salah memilih poli');
        });
    });
});

describe('penunjang dan layanan', function () {
    it('meminta, memproses, dan menyelesaikan pemeriksaan dengan hasil fiktif dari paket data', function () {
        $visit = registerAndStart($this->ws, 'SIM-000001');

        $order = asSimRole($this->ws, SimRole::CareProvider, fn () => app(OrderAncillary::class)->handle($visit, simUnit('LAB'), simServiceType('LAB-DL')));

        asSimRole($this->ws, SimRole::CareProvider, function () use ($visit) {
            expect(fn () => app(FinishVisit::class)->handle($visit))->toThrow(BusinessRuleException::class, 'belum selesai');
        });

        asSimRole($this->ws, SimRole::Ancillary, function () use ($order) {
            app(StartAncillaryOrder::class)->handle($order);
            app(CompleteAncillaryOrder::class)->handle($order);
        });

        expect($order->refresh()->result_text)->toBe(RsuSehatBersamaDataset::payload()['ancillary_results']['LAB-DL'])
            ->and((float) $order->visitService->unit_price)->toBe(90000.0);
    });

    it('membatasi permintaan penunjang ke petugas pelayanan dan pemrosesan ke petugas penunjang', function () {
        $visit = registerAndStart($this->ws, 'SIM-000001');

        asSimRole($this->ws, SimRole::FrontDesk, function () use ($visit) {
            expect(fn () => app(OrderAncillary::class)->handle($visit, simUnit('LAB'), simServiceType('LAB-DL')))->toThrow(AuthorizationException::class);
        });

        $order = asSimRole($this->ws, SimRole::CareProvider, fn () => app(OrderAncillary::class)->handle($visit, simUnit('LAB'), simServiceType('LAB-DL')));

        asSimRole($this->ws, SimRole::CareProvider, function () use ($order) {
            expect(fn () => app(StartAncillaryOrder::class)->handle($order))->toThrow(AuthorizationException::class);
        });
    });

    it('menghasilkan rincian rawat jalan yang cocok dengan kunci tagihan paket data', function () {
        $visit = registerAndStart($this->ws, 'SIM-000001');

        asSimRole($this->ws, SimRole::CareProvider, function () use ($visit) {
            app(AddVisitService::class)->handle($visit, simServiceType('KONS-UMUM'));
            $order = app(OrderAncillary::class)->handle($visit, simUnit('LAB'), simServiceType('LAB-DL'));
            asSimRole($this->ws, SimRole::Ancillary, function () use ($order) {
                app(StartAncillaryOrder::class)->handle($order);
                app(CompleteAncillaryOrder::class)->handle($order);
            });
            app(FinishVisit::class)->handle($visit->refresh());
        });

        $expected = RsuSehatBersamaDataset::expectedResults()['U-05B']['example_outpatient_bill'];

        inWorkspace($this->ws, function () use ($visit, $expected) {
            expect((float) $visit->services()->where('status', 'done')->sum('amount'))->toBe((float) $expected['total'])
                ->and($visit->refresh()->status)->toBe(VisitStatus::Done);
        });
    });

    it('membekukan harga: perubahan tarif tidak mengubah layanan yang sudah dicatat', function () {
        $visit = registerAndStart($this->ws, 'SIM-000001');
        $service = asSimRole($this->ws, SimRole::CareProvider, fn () => app(AddVisitService::class)->handle($visit, simServiceType('KONS-UMUM')));

        inWorkspace($this->ws, fn () => SimTariff::query()->where('sim_service_type_id', simServiceType('KONS-UMUM')->id)->update(['amount' => 500000]));

        expect((float) $service->refresh()->unit_price)->toBe(75000.0);
    });

    it('tidak mencatat layanan penunjang atau kamar secara manual', function () {
        $visit = registerAndStart($this->ws, 'SIM-000001');

        asSimRole($this->ws, SimRole::CareProvider, function () use ($visit) {
            expect(fn () => app(AddVisitService::class)->handle($visit, simServiceType('KMR')))->toThrow(BusinessRuleException::class, 'otomatis');
        });
    });
});
