<?php

namespace App\Grading;

use App\Enums\ReportStatus;
use App\Enums\VisitStatus;
use App\Models\ScenarioStep;
use App\Models\Simulation\SimAdmission;
use App\Models\Simulation\SimBill;
use App\Models\Simulation\SimMedicalRecord;
use App\Models\Simulation\SimPatient;
use App\Models\Simulation\SimPayment;
use App\Models\Simulation\SimRecordAddendum;
use App\Models\Simulation\SimReport;
use App\Models\Simulation\SimVisit;
use App\Models\SimWorkspace;
use App\Models\StepProgress;
use App\Models\User;
use App\Simulation\CurrentWorkspace;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Spatie\Activitylog\Models\Activity;

/**
 * Ringkasan hasil kerja satu ruang simulasi untuk dosen yang menilai: langkah yang dicentang,
 * data yang dihasilkan sejak data awal dimuat, dan kontribusi tiap anggota dari jejak aktivitas.
 */
final class WorkSummary
{
    public function __construct(private SimWorkspace $workspace) {}

    /**
     * @return array{total: int, done: int, items: list<array{step: ScenarioStep, progress: ?StepProgress}>}
     */
    public function steps(): array
    {
        $steps = $this->workspace->session->scenario->steps()->orderBy('position')->get();
        $progress = $this->workspace->stepProgress()->with('doneBy:id,name')->get()->keyBy('scenario_step_id');

        $items = array_values($steps->map(fn (ScenarioStep $step) => ['step' => $step, 'progress' => $progress->get($step->id)])->all());

        return ['total' => $steps->count(), 'done' => $progress->filter(fn ($p, $id) => $steps->contains('id', $id))->count(), 'items' => $items];
    }

    /**
     * Data yang dibuat kelompok sejak data awal dimuat (data paket tidak dihitung).
     *
     * @return list<array{label: string, value: int}>
     */
    public function outputs(): array
    {
        $since = $this->workspace->seeded_at;

        return app(CurrentWorkspace::class)->run($this->workspace, function () use ($since): array {
            $after = fn (Builder $query, string $column = 'created_at') => $since !== null ? $query->where($column, '>', $since) : $query;

            return [
                ['label' => 'Pasien baru didaftarkan', 'value' => $after(SimPatient::query())->count()],
                ['label' => 'Kunjungan baru', 'value' => $after(SimVisit::query())->count()],
                ['label' => 'Kunjungan selesai dilayani', 'value' => $after(SimVisit::query(), 'finished_at')->where('status', VisitStatus::Done->value)->count()],
                ['label' => 'Pasien masuk rawat inap', 'value' => $after(SimAdmission::query(), 'admitted_at')->count()],
                ['label' => 'RME difinalisasi', 'value' => $after(SimMedicalRecord::query(), 'finalized_at')->count()],
                ['label' => 'Adendum RME', 'value' => $after(SimRecordAddendum::query())->count()],
                ['label' => 'Tagihan dibuat', 'value' => $after(SimBill::query())->count()],
                ['label' => 'Pembayaran dicatat', 'value' => $after(SimPayment::query())->count()],
                ['label' => 'Laporan final (U-03)', 'value' => $after(SimReport::query(), 'finalized_at')->where('status', ReportStatus::Final->value)->count()],
            ];
        });
    }

    /**
     * Jejak aktivitas simulasi ruang ini (perubahan penting yang dicatat sistem).
     *
     * @return Builder<Activity>
     */
    public function activityQuery(): Builder
    {
        return Activity::query()
            ->where('log_name', 'sim')
            ->where('properties->sim_workspace_id', $this->workspace->id);
    }

    /**
     * Kontribusi anggota: jumlah tindakan tercatat dan peran yang dipakai.
     *
     * @return list<array{user: User, actions: int, roles: list<string>}>
     */
    public function contributions(): array
    {
        $activities = $this->activityQuery()->get(['causer_id', 'causer_type', 'properties']);

        return array_values($this->workspace->members()->map(function (User $member) use ($activities): array {
            $mine = $activities->filter(fn (Activity $a) => (int) $a->causer_id === $member->id && $a->causer_type === $member->getMorphClass());
            $roles = $mine->map(fn (Activity $a) => $a->getProperty('sim_role'))
                ->filter(fn (mixed $role) => is_string($role) && $role !== '')
                ->unique();

            return [
                'user' => $member,
                'actions' => $mine->count(),
                'roles' => array_values(array_map(strval(...), $roles->all())),
            ];
        })->all());
    }

    /**
     * Waktu tindakan pertama dan terakhir yang tercatat.
     *
     * @return array{first: ?CarbonInterface, last: ?CarbonInterface}
     */
    public function period(): array
    {
        $query = $this->activityQuery()->where('event', '!=', 'workspace_reset');

        return [
            'first' => $query->clone()->oldest()->first()?->created_at,
            'last' => $query->clone()->latest()->first()?->created_at,
        ];
    }
}
