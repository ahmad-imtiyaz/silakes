<?php

namespace App\Livewire\Simulation\Service;

use App\Actions\Simulation\Exchange\CheckJknEligibility;
use App\Actions\Simulation\Registration\RegisterPatient;
use App\Actions\Simulation\Registration\RegisterVisit;
use App\Enums\ExchangeType;
use App\Enums\PayerType;
use App\Enums\ServiceUnitType;
use App\Enums\Sex;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Exceptions\DuplicatePatientException;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Models\Simulation\SimDoctorSchedule;
use App\Models\Simulation\SimEmployee;
use App\Models\Simulation\SimExchangeLog;
use App\Models\Simulation\SimPatient;
use App\Models\Simulation\SimPayer;
use App\Models\Simulation\SimServiceUnit;
use App\Models\Simulation\SimVisit;
use App\Models\SimWorkspace;
use App\Simulation\CurrentWorkspace;
use App\Simulation\DoctorSchedules;
use App\Simulation\Examiners;
use App\Simulation\SimGate;
use Flux\Flux;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * @property-read Collection<int, SimPatient> $results
 * @property-read ?SimPatient $patient
 * @property-read Collection<int, SimServiceUnit> $units
 * @property-read Collection<int, SimEmployee> $doctors
 * @property-read ?Collection<int, SimDoctorSchedule> $schedules
 * @property-read Collection<int, SimPayer> $payers
 * @property-read ?SimVisit $lastVisit
 * @property-read ?SimExchangeLog $eligibility
 */
class Registration extends Component
{
    use InteractsWithSimulation;

    #[Url(as: 'cari')]
    public string $search = '';

    #[Locked]
    public ?int $patientId = null;

    /** Formulir kunjungan. Nilai dropdown disimpan sebagai teks ('' = belum dipilih) agar placeholder tampil benar. */
    public string $unitId = '';

    public string $payerId = '';

    public string $doctorId = '';

    /** Jadwal praktik yang dipilih (poli yang memakai jadwal). */
    public string $scheduleId = '';

    /** @var array<string, mixed> Formulir pasien baru. */
    public array $form = [];

    /** @var list<array{rm: string, name: string, birth: string, nik: ?string}> */
    public array $duplicates = [];

    public bool $duplicateBlocking = false;

    /** Kunjungan yang baru saja didaftarkan, untuk mencetak tiket antrean & kartu pasien. */
    #[Locked]
    public ?int $lastVisitId = null;

    public function mount(SimWorkspace $workspace): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
        abort_unless(self::canOpen(), 403, 'Halaman ini untuk petugas pendaftaran.');
        $this->resetPatientForm();
    }

    /**
     * Petugas loket/admisi, termasuk mode baca, dan dosen pengampu.
     */
    public static function canOpen(): bool
    {
        $gate = app(SimGate::class);

        return app(CurrentWorkspace::class)->isSupervisor()
            || $gate->canView(SimAbility::RegisterPatient)
            || $gate->canView(SimAbility::RegisterVisit);
    }

    #[Computed]
    public function lastVisit(): ?SimVisit
    {
        return $this->lastVisitId !== null
            ? SimVisit::query()->with(['patient', 'serviceUnit', 'queueTickets' => fn ($q) => $q->latest('id')])->find($this->lastVisitId)
            : null;
    }

    /**
     * @return Collection<int, SimPatient>
     */
    #[Computed]
    public function results(): Collection
    {
        $term = trim($this->search);

        if (mb_strlen($term) < 2) {
            return new Collection;
        }

        return SimPatient::query()
            ->where(fn (Builder $q) => $q->where('rm_number', 'like', "%{$term}%")
                ->orWhere('name', 'like', "%{$term}%")
                ->orWhere('nik', 'like', "{$term}%"))
            ->with('defaultPayer')
            ->orderBy('name')
            ->limit(10)
            ->get();
    }

    #[Computed]
    public function patient(): ?SimPatient
    {
        return $this->patientId ? SimPatient::query()->with(['defaultPayer', 'visits' => fn ($q) => $q->with('serviceUnit')->latest('registered_at')->limit(5)])->find($this->patientId) : null;
    }

    /**
     * @return Collection<int, SimServiceUnit>
     */
    #[Computed]
    public function units(): Collection
    {
        return SimServiceUnit::query()
            ->whereIn('type', [ServiceUnitType::OutpatientClinic->value, ServiceUnitType::Emergency->value])
            ->where('is_active', true)->orderBy('type')->orderBy('name')->get();
    }

    /**
     * @return Collection<int, SimEmployee>
     */
    #[Computed]
    public function doctors(): Collection
    {
        return $this->unitId !== ''
            ? Examiners::constrain(SimEmployee::query(), $this->workspace)->where('sim_service_unit_id', $this->unitId)->where('is_active', true)->orderBy('name')->get()
            : new Collection;
    }

    /**
     * Jadwal praktik poli terpilih untuk HARI INI, atau null bila tujuan bukan poli berjadwal (IGD, paket lama).
     *
     * @return ?Collection<int, SimDoctorSchedule>
     */
    #[Computed]
    public function schedules(): ?Collection
    {
        if ($this->unitId === '') {
            return null;
        }

        $unit = $this->units->firstWhere('id', (int) $this->unitId);
        $schedules = app(DoctorSchedules::class);

        if ($unit === null || $unit->type !== ServiceUnitType::OutpatientClinic || ! $schedules->hasSchedules($unit)) {
            return null;
        }

        return $schedules->forDay($unit, now());
    }

    /**
     * @return Collection<int, SimPayer>
     */
    #[Computed]
    public function payers(): Collection
    {
        return SimPayer::query()->orderBy('id')->get();
    }

    /**
     * Hasil cek kepesertaan JKN tiruan terakhir untuk pasien terpilih, selama nomor kartunya
     * masih sama (tambahan Langkah 14, docs/erd/10-u03-pertukaran-data.md).
     */
    #[Computed]
    public function eligibility(): ?SimExchangeLog
    {
        $patient = $this->patient;
        if ($patient === null || blank($patient->jkn_number)) {
            return null;
        }

        return SimExchangeLog::query()
            ->with('sender:id,name')
            ->where('type', ExchangeType::Eligibility->value)
            ->where('sim_patient_id', $patient->id)
            ->where('reference', trim((string) $patient->jkn_number))
            ->latest('id')
            ->first();
    }

    /** Apakah penjamin kunjungan yang dipilih adalah JKN (tiruan): tombol cek hanya muncul saat itu. */
    public function jknSelected(): bool
    {
        return $this->payers->firstWhere('id', (int) $this->payerId)?->type === PayerType::JknMock;
    }

    /** Cek kepesertaan hanya peringatan: pendaftaran tidak diblokir apa pun hasilnya. */
    public function checkEligibility(CheckJknEligibility $check): void
    {
        $patient = $this->patient;
        if ($patient === null) {
            return;
        }

        $log = $this->attempt(fn () => $check->handle($patient));
        unset($this->eligibility);

        if ($log instanceof SimExchangeLog) {
            $active = $log->response['active'] ?? null;
            Flux::toast($log->summary, heading: 'Cek kepesertaan JKN (tiruan)', variant: $active === true ? 'success' : 'warning');
        }
    }

    public function selectPatient(int $id): void
    {
        $patient = SimPatient::query()->findOrFail($id);
        $this->patientId = $patient->id;
        $this->payerId = (string) ($patient->default_payer_id ?? $this->payers->first()->id ?? '');
        $this->unitId = '';
        $this->doctorId = '';
        $this->scheduleId = '';
    }

    public function clearPatient(): void
    {
        $this->reset('patientId', 'unitId', 'doctorId', 'scheduleId', 'payerId');
    }

    public function updatedUnitId(): void
    {
        unset($this->schedules);

        if ($this->schedules !== null) {
            // Usulkan jadwal yang sedang praktik (atau yang akan mulai) dan masih ada kuotanya.
            $suggested = app(DoctorSchedules::class)->suggest($this->schedules, now());
            $this->scheduleId = (string) ($suggested->id ?? '');
            $this->doctorId = (string) ($suggested->sim_employee_id ?? '');

            return;
        }

        $this->scheduleId = '';
        $this->doctorId = (string) ($this->doctors->first()->id ?? '');
    }

    public function selectSchedule(int $id): void
    {
        $schedule = $this->schedules?->firstWhere('id', $id);
        if ($schedule === null || DoctorSchedules::isFull($schedule)) {
            return;
        }

        $this->scheduleId = (string) $schedule->id;
        $this->doctorId = (string) $schedule->sim_employee_id;
        $this->resetErrorBag('scheduleId');
    }

    public function registerVisit(RegisterVisit $register): void
    {
        $this->validate([
            'unitId' => ['required', 'integer'],
            'payerId' => ['required', 'integer'],
            'doctorId' => ['nullable', 'integer'],
            'scheduleId' => [$this->schedules !== null ? 'required' : 'nullable', 'integer'],
        ], [
            'scheduleId.required' => $this->schedules?->isEmpty() ? 'Poli ini tidak membuka praktik hari ini. Pilih poli lain.' : 'Pilih jadwal dokter yang praktik hari ini.',
        ], attributes: ['unitId' => 'tujuan', 'payerId' => 'penjamin', 'doctorId' => 'dokter', 'scheduleId' => 'jadwal dokter']);

        $schedule = $this->scheduleId !== '' && $this->schedules !== null ? SimDoctorSchedule::query()->findOrFail($this->scheduleId) : null;

        $visit = $this->attempt(fn () => $register->handle(
            SimPatient::query()->findOrFail($this->patientId),
            SimServiceUnit::query()->findOrFail($this->unitId),
            SimPayer::query()->findOrFail($this->payerId),
            $schedule === null && $this->doctorId !== '' ? SimEmployee::query()->findOrFail($this->doctorId) : null,
            $schedule,
        ));

        if ($visit !== null) {
            $this->lastVisitId = $visit->id;
            unset($this->lastVisit);
            $ticket = $visit->queueTickets()->latest('id')->first();
            Flux::toast(
                $ticket ? "Nomor antrean {$visit->serviceUnit->name}: {$ticket->number}." : 'Pasien langsung menuju IGD.',
                heading: "Kunjungan {$visit->visit_number} terdaftar",
                variant: 'success',
            );
            $this->clearPatient();
            $this->search = '';
        }
    }

    public function openNewPatient(): void
    {
        $this->resetPatientForm();
        $this->resetValidation();
        Flux::modal('new-patient')->show();
    }

    public function savePatient(RegisterPatient $register, bool $confirmed = false): void
    {
        $prefix = fn (array $items) => collect($items)->mapWithKeys(fn ($v, $k) => ["form.{$k}" => $v])->all();
        $data = $this->validate(
            $prefix(RegisterPatient::rules()),
            $prefix(RegisterPatient::messages()),
            $prefix(['name' => 'nama', 'birth_date' => 'tanggal lahir', 'sex' => 'jenis kelamin', 'nik' => 'NIK', 'address' => 'alamat', 'phone' => 'telepon', 'default_payer_id' => 'penjamin', 'jkn_number' => 'no. kartu JKN']),
        )['form'];

        try {
            $patient = $register->handle(array_filter($data, fn ($v) => $v !== '' && $v !== null), $confirmed);
        } catch (DuplicatePatientException $e) {
            $this->duplicates = array_values($e->candidates->map(fn (SimPatient $p) => [
                'rm' => $p->rm_number, 'name' => $p->name, 'birth' => $p->birth_date->translatedFormat('d M Y'), 'nik' => $p->nik,
            ])->all());
            $this->duplicateBlocking = $e->blocking;

            return;
        } catch (BusinessRuleException|AuthorizationException $e) {
            Flux::toast($e->getMessage(), heading: 'Tidak bisa diproses', variant: 'danger');

            return;
        }

        Flux::modal('new-patient')->close();
        Flux::toast("No. RM {$patient->rm_number} dibuat untuk {$patient->name}.", heading: 'Pasien baru terdaftar', variant: 'success');
        $this->selectPatient($patient->id);
    }

    public function useExisting(string $rmNumber): void
    {
        $patient = SimPatient::query()->where('rm_number', $rmNumber)->firstOrFail();
        Flux::modal('new-patient')->close();
        $this->search = $rmNumber;
        $this->selectPatient($patient->id);
    }

    public function render(): View
    {
        return $this->simView('livewire.simulation.service.registration', 'Pendaftaran pasien', [
            'canRegisterPatient' => $this->allows(SimAbility::RegisterPatient),
            'canRegisterVisit' => $this->allows(SimAbility::RegisterVisit),
            'sexes' => Sex::cases(),
        ]);
    }

    private function resetPatientForm(): void
    {
        $this->form = ['name' => '', 'birth_date' => '', 'sex' => '', 'nik' => '', 'address' => '', 'phone' => '', 'default_payer_id' => '', 'jkn_number' => ''];
        $this->duplicates = [];
        $this->duplicateBlocking = false;
    }
}
