<?php

namespace App\Livewire\Simulation\Puskesmas;

use App\Actions\Simulation\Puskesmas\BuildRpkFromRuk;
use App\Actions\Simulation\Puskesmas\SaveActivityPlan;
use App\Enums\ActivityPlanStatus;
use App\Enums\ActivityPlanType;
use App\Enums\SimAbility;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Models\Simulation\SimActivityPlan;
use App\Models\Simulation\SimProgram;
use App\Models\SimWorkspace;
use App\Simulation\Puskesmas\ActivityCalendar;
use App\Simulation\Puskesmas\ActivityRegister;
use App\Simulation\Puskesmas\PuskesmasAccess;
use Carbon\CarbonImmutable;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Menu "Perencanaan Kegiatan" (dokumen Bu Arum U-06: "Susun usulan kegiatan, jadwal pelaksanaan, pelaksana,
 * lokasi, kebutuhan sumber daya, dan target. RUK disetujui sebelum menjadi RPK." Keluaran: "RUK, RPK, dan
 * kalender kegiatan"). Tab Rencana = RUK & RPK per program per tahun; tab Kalender = baris RPK disetujui per
 * bulan beserta realisasinya.
 */
class PlanIndex extends Component
{
    use InteractsWithSimulation;

    public const TABS = ['rencana' => 'RUK & RPK', 'kalender' => 'Kalender kegiatan'];

    #[Url(as: 'tab')]
    public string $tab = 'rencana';

    #[Url(as: 'tahun')]
    public string $year = '';

    #[Url(as: 'bulan')]
    public string $month = '';

    #[Url(as: 'program')]
    public string $program = '';

    // Formulir RUK baru
    public string $newProgram = '';

    public string $newYear = '';

    public string $newNotes = '';

    public function mount(SimWorkspace $workspace): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
        PuskesmasAccess::ensure();

        if (! array_key_exists($this->tab, self::TABS)) {
            $this->tab = 'rencana';
        }

        $this->year = (string) self::year($this->year);
        $this->month = self::calendarMonth($this->month)->format('Y-m');
    }

    /** Tahun rencana dari URL (bawaan tahun ini). */
    public static function year(string $value): int
    {
        $year = (int) $value;

        return $year >= 2000 && $year <= 2100 ? $year : (int) now()->year;
    }

    /** Bulan kalender dari URL (bawaan bulan ini, tidak seperti register kegiatan yang memakai bulan lalu bila kosong). */
    public static function calendarMonth(string $value): CarbonImmutable
    {
        return preg_match('/^\d{4}-\d{2}$/', $value) === 1 ? ActivityRegister::month($value) : now()->toImmutable()->startOfMonth();
    }

    public function openCreate(?int $program = null): void
    {
        if (! PuskesmasAccess::allows(SimAbility::ManageActivityPlans)) {
            return;
        }

        $this->resetValidation();
        $this->newProgram = (string) ($program ?? (ctype_digit($this->program) ? $this->program : SimProgram::query()->where('is_active', true)->orderBy('code')->value('id')));
        $this->newYear = $this->year;
        $this->newNotes = '';

        Flux::modal('plan-create')->show();
    }

    public function create(SaveActivityPlan $save): void
    {
        $plan = $this->attempt(fn () => $save->handle(['sim_program_id' => $this->newProgram, 'year' => $this->newYear, 'notes' => $this->newNotes]));

        if ($plan instanceof SimActivityPlan) {
            Flux::modal('plan-create')->close();
            Flux::toast("{$plan->plan_number} dibuat. Tambahkan baris kegiatannya.", variant: 'success');
            $this->redirectRoute('sim.puskesmas.plan', [$this->workspace, $plan->id], navigate: true);
        }
    }

    public function buildRpk(int $ruk, BuildRpkFromRuk $build): void
    {
        $source = SimActivityPlan::query()->findOrFail($ruk);
        $rpk = $this->attempt(fn () => $build->handle($source));

        if ($rpk instanceof SimActivityPlan) {
            Flux::toast("{$rpk->plan_number} disusun dari {$source->plan_number}. Isi tanggal pelaksanaan setiap baris, lalu ajukan.", variant: 'success');
            $this->redirectRoute('sim.puskesmas.plan', [$this->workspace, $rpk->id], navigate: true);
        }
    }

    public function render(): View
    {
        PuskesmasAccess::ensure();
        $year = self::year($this->year);
        $programs = SimProgram::query()->orderBy('code')->get();
        $canManage = PuskesmasAccess::allows(SimAbility::ManageActivityPlans);
        $data = [
            'tabs' => self::TABS,
            'programs' => $programs,
            'canManage' => $canManage,
            'canApprove' => PuskesmasAccess::allows(SimAbility::ApproveActivityPlans),
        ];

        if ($this->tab === 'rencana') {
            $plans = SimActivityPlan::query()->with(['program', 'preparer:id,name'])->withCount('lines')->withSum('lines', 'cost_estimate')
                ->where('year', $year)->when(ctype_digit($this->program), fn ($q) => $q->where('sim_program_id', (int) $this->program))
                ->orderBy('plan_number')->get();

            $data += [
                'yearValue' => $year,
                'years' => range((int) now()->year - 1, (int) now()->year + 1),
                'rows' => $programs->filter(fn (SimProgram $p) => ! ctype_digit($this->program) || $p->id === (int) $this->program)->map(fn (SimProgram $p) => [
                    'program' => $p,
                    'ruk' => $plans->first(fn (SimActivityPlan $plan) => $plan->sim_program_id === $p->id && $plan->type === ActivityPlanType::Ruk),
                    'rpk' => $plans->first(fn (SimActivityPlan $plan) => $plan->sim_program_id === $p->id && $plan->type === ActivityPlanType::Rpk),
                ])->values(),
                'stats' => [
                    'ruk' => $plans->where('type', ActivityPlanType::Ruk)->count(),
                    'rpk' => $plans->where('type', ActivityPlanType::Rpk)->count(),
                    'submitted' => $plans->where('status', ActivityPlanStatus::Submitted)->count(),
                    'approved' => $plans->where('status', ActivityPlanStatus::Approved)->count(),
                ],
            ];
        } else {
            $month = self::calendarMonth($this->month);
            $entries = ActivityCalendar::month($month, ctype_digit($this->program) ? (int) $this->program : null);
            $data += [
                'monthStart' => $month,
                'entries' => $entries,
                'counts' => collect($entries)->countBy('status')->all(),
            ];
        }

        return $this->simView('livewire.simulation.puskesmas.plan-index', 'Perencanaan Kegiatan', $data);
    }
}
