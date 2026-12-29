<?php

namespace App\Livewire\Simulation\Hr;

use App\Actions\Simulation\Hr\PrepareCredential;
use App\Enums\CredentialStatus;
use App\Enums\SimAbility;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Models\Simulation\SimCredential;
use App\Models\Simulation\SimEmployee;
use App\Models\Simulation\SimServiceUnit;
use App\Models\SimWorkspace;
use App\Simulation\Hr\Credentials;
use App\Simulation\Hr\HrAccess;
use App\Simulation\Hr\HrSettings;
use App\Simulation\Hr\SpkState;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Menu "Kredensial" (dokumen Bu Arum, pengembangan U-05A: "kredensial"; rancangan 19 D, ✅ Keputusan 2):
 * keadaan SPK setiap tenaga kesehatan berizin (berlaku, segera berakhir ≤ 90 hari, berakhir, belum dikredensial)
 * dan berkas kredensial (KRD-) yang sedang berjalan. Tanpa SPK berlaku, tenaga kesehatan tidak sah dijadwalkan (B-5).
 */
class CredentialIndex extends Component
{
    use InteractsWithSimulation;

    public const TABS = ['spk' => 'SPK tenaga kesehatan', 'berkas' => 'Berkas kredensial'];

    #[Url(as: 'tab')]
    public string $tab = 'spk';

    #[Url(as: 'unit')]
    public string $unit = '';

    #[Url(as: 'keadaan')]
    public string $state = '';

    #[Url(as: 'cari')]
    public string $search = '';

    public function mount(SimWorkspace $workspace): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
        abort_unless(HrAccess::canOpenLifecycle(), 403, 'Halaman ini untuk Bagian SDM, Kepala Unit, Pimpinan, dan Pegawai (U-05A).');

        if (! array_key_exists($this->tab, self::TABS)) {
            $this->tab = 'spk';
        }
    }

    public function prepare(int $employee, PrepareCredential $prepare): void
    {
        $credential = $this->attempt(fn () => $prepare->handle($employee));

        if ($credential instanceof SimCredential) {
            $this->redirectRoute('sim.hr.credential', [$this->workspace, $credential->id], navigate: true);
        }
    }

    /**
     * Baris SPK per tenaga kesehatan aktif yang sudah mulai bekerja (dipakai juga dasbor).
     *
     * @return Collection<int, array{employee: SimEmployee, state: SpkState, current: ?SimCredential, latest: ?SimCredential, open: ?SimCredential}>
     */
    public static function spkRows(SimWorkspace $workspace, string $unit = ''): Collection
    {
        $settings = HrSettings::for($workspace);
        $credentials = app(Credentials::class);

        return SimEmployee::query()
            ->with(['serviceUnit', 'credentials'])
            ->where('is_active', true)
            ->whereDate('started_on', '<=', now())
            ->when(ctype_digit($unit), fn ($q) => $q->where('sim_service_unit_id', (int) $unit))
            ->orderBy('employee_number')
            ->get()
            ->filter(fn (SimEmployee $employee) => $settings->requiresLicense($employee->profession))
            ->map(fn (SimEmployee $employee) => [
                'employee' => $employee,
                'state' => $credentials->state($employee, $settings->reminderDays),
                'current' => $credentials->validSpk($employee, now()),
                'latest' => $credentials->latestSpk($employee),
                'open' => $employee->credentials->first(fn (SimCredential $credential) => $credential->isInProgress()),
            ])
            ->values();
    }

    public function render(): View
    {
        $all = self::spkRows($this->workspace);
        $rows = ctype_digit($this->unit) ? $all->filter(fn (array $row) => $row['employee']->sim_service_unit_id === (int) $this->unit) : $all;
        $rows = SpkState::tryFrom($this->state) !== null ? $rows->filter(fn (array $row) => $row['state'] === SpkState::from($this->state)) : $rows;
        $search = mb_strtolower(trim($this->search));
        $rows = $search !== '' ? $rows->filter(fn (array $row) => str_contains(mb_strtolower($row['employee']->employee_number.' '.$row['employee']->name), $search)) : $rows;
        $order = [SpkState::Expired->value => 0, SpkState::None->value => 1, SpkState::Expiring->value => 2, SpkState::Valid->value => 3];

        $files = SimCredential::query()
            ->with(['employee.serviceUnit'])
            ->where('is_history', false)
            ->orderByDesc('id')
            ->get();

        $settings = HrSettings::for($this->workspace);

        return $this->simView('livewire.simulation.hr.credential-index', 'Kredensial', [
            'tabs' => self::TABS,
            'rows' => $rows->sortBy(fn (array $row) => sprintf('%d|%s', $order[$row['state']->value], $row['employee']->employee_number))->values(),
            'files' => $files,
            'states' => SpkState::cases(),
            'units' => SimServiceUnit::query()->whereHas('employees')->orderBy('code')->get(),
            'reminderDays' => $settings->reminderDays,
            'required' => $settings->credentialsRequired,
            'canPrepare' => HrAccess::allows(SimAbility::ManageCredentials),
            'canRecommend' => HrAccess::allows(SimAbility::RecommendCredentials),
            'canDecide' => HrAccess::allows(SimAbility::ApproveHrDecisions),
            'stats' => [
                'valid' => $all->where('state', SpkState::Valid)->count(),
                'expiring' => $all->where('state', SpkState::Expiring)->count(),
                'missing' => $all->filter(fn (array $row) => in_array($row['state'], [SpkState::Expired, SpkState::None], true))->count(),
                'submitted' => $files->where('status', CredentialStatus::Submitted)->count(),
                'recommended' => $files->where('status', CredentialStatus::Recommended)->count(),
            ],
        ]);
    }
}
