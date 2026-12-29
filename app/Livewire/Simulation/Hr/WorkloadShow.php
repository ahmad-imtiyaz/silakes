<?php

namespace App\Livewire\Simulation\Hr;

use App\Actions\Simulation\Hr\FinalizeWorkloadAnalysis;
use App\Actions\Simulation\Hr\SaveWorkloadAnalysis;
use App\Enums\SimAbility;
use App\Enums\SimRole;
use App\Enums\StaffRequestStatus;
use App\Enums\WorkloadActivityKind;
use App\Exceptions\BusinessRuleException;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Models\Simulation\SimServiceUnit;
use App\Models\Simulation\SimStaffRequest;
use App\Models\Simulation\SimWorkloadActivity;
use App\Models\Simulation\SimWorkloadAnalysis;
use App\Models\SimWorkspace;
use App\Simulation\Hr\HrAccess;
use App\Simulation\Hr\HrSettings;
use App\Simulation\Hr\StaffCounter;
use App\Simulation\Hr\WorkloadCalculator;
use App\Simulation\Hr\WorkloadCase;
use App\Simulation\Hr\WorkloadResult;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Satu lembar analisis beban kerja: asumsi waktu kerja, kegiatan pokok, tugas penunjang, lalu hasil hitung
 * langsung (WKT, SBK, FTP, STP, kebutuhan, tenaga tersedia, selisih, usulan). Halaman yang sama dipakai
 * untuk menyusun lembar baru (tanpa nomor).
 */
class WorkloadShow extends Component
{
    use InteractsWithSimulation;

    #[Locked]
    public ?int $analysisId = null;

    #[Url(as: 'kasus')]
    public string $fromCase = '';

    public string $unit = '';

    public string $profession = '';

    public string $year = '';

    public string $workingDays = '';

    public string $annualLeaveDays = '';

    public string $holidayDays = '';

    public string $trainingDays = '';

    public string $otherAbsenceDays = '';

    public string $effectiveHours = '';

    /** @var list<array{kind: string, name: string, volume: string, output_unit: string, minutes_per_unit: string}> */
    public array $activities = [];

    public string $proposedChange = '';

    public string $proposalNote = '';

    public string $notes = '';

    public function mount(SimWorkspace $workspace, ?int $analysis = null): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
        abort_unless(HrAccess::canOpenPlanning(), 403, 'Halaman ini untuk Bagian SDM, Kepala Unit, dan Pimpinan (U-05A).');

        if ($analysis !== null) {
            $this->analysisId = SimWorkloadAnalysis::query()->findOrFail($analysis)->id;
            $this->fillForm();

            return;
        }

        abort_unless(HrAccess::allows(SimAbility::ManageWorkload), 403, 'Lembar ABK disusun oleh Bagian SDM.');
        $this->year = (string) ($workspace->seeded_at ?? now())->year;
        $this->annualLeaveDays = (string) HrSettings::for($workspace)->annualLeaveDays;
        $this->activities = [$this->blankActivity(WorkloadActivityKind::Main), $this->blankActivity(WorkloadActivityKind::Support)];

        $case = $this->fromCase !== '' ? WorkloadCase::for($workspace) : null;
        if ($case !== null) {
            $data = $case->formData();
            $this->unit = $data['sim_service_unit_id'];
            $this->profession = $data['profession'];
            $this->year = $data['year'];
            $this->fillAssumptions($data);
            $this->activities = $data['activities'];
            $this->notes = $data['notes'];
        }
    }

    private function fillForm(): void
    {
        $analysis = $this->analysis();
        $this->unit = (string) $analysis->sim_service_unit_id;
        $this->profession = $analysis->profession;
        $this->year = (string) $analysis->year;
        $this->fillAssumptions(array_map(fn (int|float $value) => (string) (float) $value, $analysis->assumptions()));
        $this->activities = array_values($analysis->activities->map(fn (SimWorkloadActivity $activity) => [
            'kind' => $activity->kind->value,
            'name' => $activity->name,
            'volume' => (string) (float) $activity->volume,
            'output_unit' => (string) $activity->output_unit,
            'minutes_per_unit' => (string) (float) $activity->minutes_per_unit,
        ])->all());
        $this->proposedChange = $analysis->proposed_change !== null ? (string) $analysis->proposed_change : '';
        $this->proposalNote = (string) $analysis->proposal_note;
        $this->notes = (string) $analysis->notes;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function fillAssumptions(array $data): void
    {
        $this->workingDays = (string) ($data['working_days'] ?? '');
        $this->annualLeaveDays = (string) ($data['annual_leave_days'] ?? '');
        $this->holidayDays = (string) ($data['holiday_days'] ?? '');
        $this->trainingDays = (string) ($data['training_days'] ?? '');
        $this->otherAbsenceDays = (string) ($data['other_absence_days'] ?? '');
        $this->effectiveHours = (string) ($data['effective_hours_per_day'] ?? '');
    }

    /**
     * @return array{kind: string, name: string, volume: string, output_unit: string, minutes_per_unit: string}
     */
    private function blankActivity(WorkloadActivityKind $kind): array
    {
        return ['kind' => $kind->value, 'name' => '', 'volume' => '', 'output_unit' => '', 'minutes_per_unit' => ''];
    }

    public function addMain(): void
    {
        $this->activities[] = $this->blankActivity(WorkloadActivityKind::Main);
    }

    public function addSupport(): void
    {
        $this->activities[] = $this->blankActivity(WorkloadActivityKind::Support);
    }

    public function removeActivity(int $index): void
    {
        $this->activities = array_values(array_filter($this->activities, fn (int $key): bool => $key !== $index, ARRAY_FILTER_USE_KEY));
    }

    public function save(SaveWorkloadAnalysis $save): void
    {
        $analysis = $this->persist($save);

        if ($analysis instanceof SimWorkloadAnalysis) {
            Flux::toast("Lembar ABK {$analysis->analysis_number} disimpan sebagai draf.", variant: 'success');

            if ($this->analysisId === null) {
                $this->redirectRoute('sim.hr.workload', [$this->workspace, $analysis->id], navigate: true);
            }
        }
    }

    public function finalize(SaveWorkloadAnalysis $save, FinalizeWorkloadAnalysis $finalize): void
    {
        $analysis = $this->persist($save);

        if (! $analysis instanceof SimWorkloadAnalysis) {
            return;
        }

        if ($this->attempt(fn () => $finalize->handle($analysis)) instanceof SimWorkloadAnalysis) {
            Flux::toast("Lembar ABK {$analysis->analysis_number} final. Kebutuhan dan tenaga tersedia dibekukan.", variant: 'success');
            $this->redirectRoute('sim.hr.workload', [$this->workspace, $analysis->id], navigate: true);
        } elseif ($this->analysisId === null) {
            $this->redirectRoute('sim.hr.workload', [$this->workspace, $analysis->id], navigate: true);
        }
    }

    private function persist(SaveWorkloadAnalysis $save): ?SimWorkloadAnalysis
    {
        $this->validate([
            'unit' => ['required', 'integer'],
            'profession' => ['required', 'string', 'max:60'],
            'year' => ['required', 'integer', 'min:2000', 'max:2100'],
            'workingDays' => ['required', 'integer', 'min:1', 'max:366'],
            'annualLeaveDays' => ['required', 'integer', 'min:0', 'max:366'],
            'holidayDays' => ['required', 'integer', 'min:0', 'max:366'],
            'trainingDays' => ['required', 'integer', 'min:0', 'max:366'],
            'otherAbsenceDays' => ['required', 'integer', 'min:0', 'max:366'],
            'effectiveHours' => ['required', 'numeric', 'min:0.5', 'max:24'],
            'activities' => ['required', 'array', 'min:1', 'max:40'],
            'activities.*.name' => ['required', 'string', 'max:255'],
            'activities.*.volume' => ['required', 'numeric', 'gt:0'],
            'activities.*.output_unit' => ['nullable', 'string', 'max:40'],
            'activities.*.minutes_per_unit' => ['required', 'numeric', 'gt:0'],
            'proposedChange' => ['nullable', 'integer', 'min:-99', 'max:99'],
            'proposalNote' => ['nullable', 'string', 'max:2000'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ], [
            'activities.required' => 'Isi paling sedikit satu kegiatan.',
        ], [
            'unit' => 'unit', 'profession' => 'profesi', 'year' => 'tahun', 'workingDays' => 'hari kerja setahun',
            'annualLeaveDays' => 'cuti tahunan', 'holidayDays' => 'libur nasional', 'trainingDays' => 'hari pelatihan',
            'otherAbsenceDays' => 'ketidakhadiran lain', 'effectiveHours' => 'jam kerja efektif',
            'activities.*.name' => 'nama kegiatan', 'activities.*.volume' => 'volume', 'activities.*.output_unit' => 'satuan',
            'activities.*.minutes_per_unit' => 'norma waktu', 'proposedChange' => 'usulan tenaga', 'proposalNote' => 'keterangan usulan',
        ]);

        return $this->attempt(fn () => $save->handle([
            'sim_service_unit_id' => $this->unit,
            'profession' => $this->profession,
            'year' => $this->year,
            ...$this->assumptionInput(),
            'activities' => $this->activities,
            'proposed_change' => $this->proposedChange,
            'proposal_note' => $this->proposalNote,
            'notes' => $this->notes,
        ], $this->analysisId !== null ? $this->analysis() : null));
    }

    /**
     * @return array{working_days: string, annual_leave_days: string, holiday_days: string, training_days: string, other_absence_days: string, effective_hours_per_day: string}
     */
    private function assumptionInput(): array
    {
        return [
            'working_days' => $this->workingDays,
            'annual_leave_days' => $this->annualLeaveDays,
            'holiday_days' => $this->holidayDays,
            'training_days' => $this->trainingDays,
            'other_absence_days' => $this->otherAbsenceDays,
            'effective_hours_per_day' => $this->effectiveHours,
        ];
    }

    public function delete(SaveWorkloadAnalysis $save): void
    {
        if ($this->analysisId === null) {
            return;
        }

        $number = $this->analysis()->analysis_number;
        $deleted = $this->attempt(function () use ($save): bool {
            $save->delete($this->analysis());

            return true;
        });

        if ($deleted === true) {
            Flux::toast("Draf {$number} dihapus.", variant: 'success');
            $this->redirectRoute('sim.hr.workloads', $this->workspace, navigate: true);
        }
    }

    private function analysis(): SimWorkloadAnalysis
    {
        return SimWorkloadAnalysis::query()->with(['activities', 'serviceUnit', 'preparer:id,name', 'finalizer:id,name'])->findOrFail($this->analysisId);
    }

    public function render(WorkloadCalculator $calculator, StaffCounter $staff): View
    {
        $analysis = $this->analysisId !== null ? $this->analysis() : null;
        $canEdit = HrAccess::allows(SimAbility::ManageWorkload) && ($analysis === null || $analysis->isDraft());
        [$result, $error, $skipped] = $canEdit ? $this->preview($calculator) : $this->stored($calculator, $analysis);

        $available = match (true) {
            $analysis !== null && ! $analysis->isDraft() => (int) $analysis->available_staff,
            ctype_digit($this->unit) && $this->profession !== '' => $staff->available((int) $this->unit, $this->profession),
            default => null,
        };

        return $this->simView('livewire.simulation.hr.workload-show', $analysis ? 'Lembar ABK '.$analysis->analysis_number : 'Susun lembar ABK', [
            'analysis' => $analysis,
            'canEdit' => $canEdit,
            // U-05A pengembangan: lembar final yang mengusulkan penambahan tenaga menjadi dasar permintaan tenaga.
            'staffRequest' => $analysis !== null && ! $analysis->isDraft()
                ? SimStaffRequest::query()->where('sim_workload_analysis_id', $analysis->id)
                    ->whereNotIn('status', [StaffRequestStatus::Rejected->value, StaffRequestStatus::Cancelled->value])->first()
                : null,
            'canRecruit' => $analysis !== null && ! $analysis->isDraft() && (int) $analysis->proposed_change > 0 && HrAccess::allows(SimAbility::ManageRecruitment),
            'result' => $result,
            'error' => $error,
            'skipped' => $skipped,
            'available' => $available,
            'units' => SimServiceUnit::query()->orderBy('code')->get(),
            'professions' => HrSettings::for($this->workspace)->professionNames(),
            'preparerRole' => $analysis !== null ? SimRole::tryFrom((string) $analysis->preparer_sim_role)?->label() : null,
            'nextStep' => match (true) {
                $analysis === null => 'Pilih unit, profesi, dan tahun. Isi asumsi waktu kerja, kegiatan pokok (volume setahun × norma waktu), dan tugas penunjang. Hasil hitung tampil di kanan.',
                $analysis->isDraft() => 'Draf. Periksa angka dan hasil hitung, lalu finalisasi agar kebutuhan dan tenaga tersedia dibekukan.',
                default => 'Final: asumsi, kegiatan, kebutuhan, dan tenaga tersedia dikunci. Untuk menghitung ulang dengan angka lain, susun lembar ABK baru.',
            },
        ]);
    }

    /**
     * Hasil hitung dari isian formulir (belum disimpan). Baris yang belum lengkap dilewati.
     *
     * @return array{0: ?WorkloadResult, 1: ?string, 2: int}
     */
    private function preview(WorkloadCalculator $calculator): array
    {
        $assumptions = [
            'working_days' => (int) (is_numeric($this->workingDays) ? $this->workingDays : 0),
            'annual_leave_days' => (int) (is_numeric($this->annualLeaveDays) ? $this->annualLeaveDays : 0),
            'holiday_days' => (int) (is_numeric($this->holidayDays) ? $this->holidayDays : 0),
            'training_days' => (int) (is_numeric($this->trainingDays) ? $this->trainingDays : 0),
            'other_absence_days' => (int) (is_numeric($this->otherAbsenceDays) ? $this->otherAbsenceDays : 0),
            'effective_hours_per_day' => (float) (is_numeric($this->effectiveHours) ? $this->effectiveHours : 0),
        ];

        $complete = array_values(array_filter($this->activities, fn (array $row) => trim($row['name']) !== ''
            && is_numeric($row['volume']) && (float) $row['volume'] > 0
            && is_numeric($row['minutes_per_unit']) && (float) $row['minutes_per_unit'] > 0));
        $skipped = count($this->activities) - count($complete);

        if ($assumptions['working_days'] <= 0) {
            return [null, 'Isi asumsi waktu kerja untuk melihat hasil hitung.', $skipped];
        }

        try {
            return [$calculator->calculate($assumptions, array_map(fn (array $row) => $row + ['output_unit' => null], $complete)), null, $skipped];
        } catch (BusinessRuleException $e) {
            return [null, $e->getMessage(), $skipped];
        }
    }

    /**
     * @return array{0: ?WorkloadResult, 1: ?string, 2: int}
     */
    private function stored(WorkloadCalculator $calculator, ?SimWorkloadAnalysis $analysis): array
    {
        if ($analysis === null) {
            return [null, null, 0];
        }

        try {
            return [$calculator->forAnalysis($analysis), null, 0];
        } catch (BusinessRuleException $e) {
            return [null, $e->getMessage(), 0];
        }
    }
}
