<?php

namespace App\Livewire\Simulation\Records;

use App\Enums\CodeKind;
use App\Enums\MedicalRecordStatus;
use App\Enums\Sex;
use App\Enums\SimAbility;
use App\Enums\VerificationStatus;
use App\Enums\VisitStatus;
use App\Livewire\Concerns\HasReportFilters;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Models\ReferenceCode;
use App\Models\Simulation\SimEmployee;
use App\Models\Simulation\SimRecordCode;
use App\Models\Simulation\SimVisit;
use App\Models\SimWorkspace;
use App\Simulation\CurrentWorkspace;
use App\Simulation\Reports\OperationalStats;
use App\Simulation\SimGate;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Indeks kasus U-02 (dokumen Bu Arum: "indeks diagnosis, tindakan, petugas dan periode bagi
 * pengguna yang berwenang"). Disusun dari kode RME dan kunjungan di workspace, memakai saringan
 * periode yang sama dengan laporan U-03. Kode yang ditolak verifikator tidak dihitung.
 */
class CaseIndex extends Component
{
    use HasReportFilters;
    use InteractsWithSimulation;

    public const TABS = [
        'diagnosis' => 'Indeks diagnosis',
        'tindakan' => 'Indeks tindakan',
        'dokter' => 'Indeks dokter',
    ];

    #[Url]
    public string $tab = 'diagnosis';

    #[Url(as: 'cari')]
    public string $search = '';

    public function mount(SimWorkspace $workspace): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
        abort_unless(self::canOpen(), 403, 'Indeks kasus memuat diagnosis pasien, jadi hanya untuk peran yang boleh melihat isi klinis.');

        if (! array_key_exists($this->tab, self::TABS)) {
            $this->tab = 'diagnosis';
        }
        $this->initFilters();
    }

    public static function canOpen(): bool
    {
        return app(CurrentWorkspace::class)->isSupervisor() || app(SimGate::class)->canView(SimAbility::ViewClinicalContent);
    }

    /**
     * Kelompok kode beserta kasusnya untuk tab diagnosis/tindakan, urut dari kasus terbanyak.
     *
     * @return Collection<int, array{code: ReferenceCode, cases: EloquentCollection<int, SimRecordCode>, patients: int, male: int, female: int}>
     */
    private function codeGroups(CodeKind $kind): Collection
    {
        $stats = new OperationalStats($this->filters());
        $search = trim($this->search);

        $codes = SimRecordCode::query()
            ->where('kind', $kind->value)
            ->where('verification_status', '!=', VerificationStatus::Rejected->value)
            ->whereHas('medicalRecord.visit', fn (Builder $q) => $stats->applyVisitFilters($q))
            ->when($search !== '', fn (Builder $q) => $q->whereHas('referenceCode', fn (Builder $r) => $r->where(fn (Builder $w) => $w
                ->where('code', 'like', "%{$search}%")
                ->orWhere('description', 'like', "%{$search}%"))))
            ->with(['referenceCode', 'coder', 'medicalRecord.visit' => fn ($q) => $q->with(['patient', 'serviceUnit', 'doctor'])])
            ->get();

        $groups = [];
        foreach ($codes->groupBy('reference_code_id') as $items) {
            $code = $items->firstOrFail()->referenceCode;
            if ($code === null) {
                continue;
            }
            $patients = $items->map(fn (SimRecordCode $c) => $c->medicalRecord->visit->patient)->unique('id');

            $groups[] = [
                'code' => $code,
                'cases' => $items->sortByDesc(fn (SimRecordCode $c) => $c->medicalRecord->visit->registered_at)->values(),
                'patients' => $patients->count(),
                'male' => $patients->filter(fn ($p) => $p->sex === Sex::Male)->count(),
                'female' => $patients->filter(fn ($p) => $p->sex === Sex::Female)->count(),
            ];
        }

        return collect($groups)
            ->sortBy(fn (array $g) => sprintf('%06d-%s', 999999 - $g['cases']->count(), $g['code']->code))
            ->values();
    }

    /**
     * Kunjungan per dokter dalam periode, dengan diagnosis utama tiap kunjungan.
     *
     * @return Collection<int, array{doctor: SimEmployee, visits: EloquentCollection<int, SimVisit>, done: int, final: int}>
     */
    private function doctorGroups(): Collection
    {
        $stats = new OperationalStats($this->filters());
        $search = trim($this->search);

        $visits = $stats->applyVisitFilters(SimVisit::query())
            ->whereNotNull('doctor_id')
            ->when($search !== '', fn (Builder $q) => $q->whereHas('doctor', fn (Builder $d) => $d->where('name', 'like', "%{$search}%")))
            ->with([
                'doctor', 'patient', 'serviceUnit',
                'medicalRecord.codes' => fn ($q) => $q->with('referenceCode')
                    ->where('kind', CodeKind::Diagnosis->value)
                    ->where('verification_status', '!=', VerificationStatus::Rejected->value)
                    ->orderByDesc('is_primary')->orderBy('id'),
            ])
            ->latest('registered_at')
            ->get();

        $groups = [];
        foreach ($visits->groupBy('doctor_id') as $doctorVisits) {
            $doctor = $doctorVisits->firstOrFail()->doctor;
            if ($doctor === null) {
                continue;
            }

            $groups[] = [
                'doctor' => $doctor,
                'visits' => $doctorVisits->values(),
                'done' => $doctorVisits->filter(fn (SimVisit $v) => $v->status === VisitStatus::Done)->count(),
                'final' => $doctorVisits->filter(fn (SimVisit $v) => $v->medicalRecord?->status === MedicalRecordStatus::Final)->count(),
            ];
        }

        return collect($groups)->sortByDesc(fn (array $g) => $g['visits']->count())->values();
    }

    public function render(): View
    {
        $filters = $this->filters();

        return $this->simView('livewire.simulation.records.case-index', 'Indeks kasus', [
            'groups' => match ($this->tab) {
                'tindakan' => $this->codeGroups(CodeKind::Procedure),
                'dokter' => collect(),
                default => $this->codeGroups(CodeKind::Diagnosis),
            },
            'doctors' => $this->tab === 'dokter' ? $this->doctorGroups() : collect(),
            'period' => $filters->periodLabel(),
        ]);
    }
}
