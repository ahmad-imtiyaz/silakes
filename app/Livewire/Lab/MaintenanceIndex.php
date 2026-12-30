<?php

namespace App\Livewire\Lab;

use App\Actions\Lab\RecordMaintenance;
use App\Actions\Lab\SaveMaintenancePlan;
use App\Enums\AppRole;
use App\Enums\ItemCondition;
use App\Enums\LabActionSource;
use App\Enums\MaintenanceFrequency;
use App\Enums\MaintenanceKind;
use App\Livewire\Lab\Quality\Concerns\CreatesLabActionPlans;
use App\Livewire\Lab\Quality\Concerns\RunsLabQualityActions;
use App\Models\InventoryItem;
use App\Models\LabActionPlan;
use App\Models\MaintenanceLog;
use App\Models\MaintenancePlan;
use App\Models\User;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Pemeliharaan berkala (Panduan Bab 7.2): rencana dengan jadwal jatuh tempo dan log pelaksanaan.
 * Laboran mengelola (/lab/pemeliharaan), Kepala Lab melihat (/admin/pemeliharaan).
 */
#[Title('Pemeliharaan')]
class MaintenanceIndex extends Component
{
    use CreatesLabActionPlans;
    use RunsLabQualityActions;
    use WithPagination;

    #[Locked]
    public bool $readOnly = false;

    #[Url(as: 'tab')]
    public string $tab = 'rencana';

    #[Url(as: 'jenis')]
    public string $kindFilter = '';

    // Formulir rencana
    #[Locked]
    public ?int $planId = null;

    public string $planTitle = '';

    public string $planDescription = '';

    public string $planItemId = '';

    public string $planFrequency = 'semiannual';

    public string $planNextDueOn = '';

    public string $planPicId = '';

    public bool $planActive = true;

    // Formulir catat pelaksanaan
    #[Locked]
    public ?int $recordPlanId = null;

    public string $recordPerformedOn = '';

    public string $recordTitle = '';

    public string $recordItemId = '';

    public string $recordKind = 'routine';

    public string $recordDescription = '';

    public string $recordPerformer = '';

    public string $recordConditionAfter = '';

    public string $recordCost = '';

    public function mount(): void
    {
        Gate::authorize('viewAny', MaintenancePlan::class);

        $this->readOnly = str_starts_with((string) request()->route()?->getName(), 'admin.') || ! Gate::allows('manage', MaintenancePlan::class);
        $this->tab = in_array($this->tab, ['rencana', 'riwayat'], true) ? $this->tab : 'rencana';
    }

    public function setTab(string $tab): void
    {
        $this->tab = in_array($tab, ['rencana', 'riwayat'], true) ? $tab : 'rencana';
        $this->resetPage();
    }

    public function updatedKindFilter(): void
    {
        $this->resetPage();
    }

    public function openPlanForm(?int $id = null): void
    {
        $this->guard();
        $this->resetValidation();

        $plan = $id !== null ? MaintenancePlan::query()->findOrFail($id) : null;
        $this->planId = $plan?->id;
        $this->planTitle = (string) $plan?->title;
        $this->planDescription = (string) $plan?->description;
        $this->planItemId = (string) $plan?->inventory_item_id;
        $this->planFrequency = $plan->frequency->value ?? MaintenanceFrequency::Semiannual->value;
        $this->planNextDueOn = $plan?->next_due_on->toDateString() ?? today()->addMonth()->startOfMonth()->toDateString();
        $this->planPicId = (string) ($plan->pic_id ?? auth()->id());
        $this->planActive = $plan->is_active ?? true;

        Flux::modal('plan-form')->show();
    }

    public function savePlan(SaveMaintenancePlan $save): void
    {
        $this->resetErrorBag();

        try {
            $save->handle([
                'title' => $this->planTitle,
                'description' => $this->planDescription,
                'itemId' => $this->planItemId,
                'frequency' => $this->planFrequency,
                'nextDueOn' => $this->planNextDueOn,
                'picId' => $this->planPicId,
                'isActive' => $this->planActive,
            ], $this->planId ? MaintenancePlan::query()->findOrFail($this->planId) : null, $this->actor());
        } catch (ValidationException $e) {
            foreach ($e->errors() as $key => $messages) {
                $this->addError('plan'.ucfirst($key), $messages[0]);
            }

            return;
        }

        Flux::modal('plan-form')->close();
        Flux::toast($this->planId ? 'Rencana pemeliharaan diperbarui.' : 'Rencana pemeliharaan ditambahkan.', variant: 'success');
    }

    public function deletePlan(SaveMaintenancePlan $save): void
    {
        $this->guard();
        $save->delete(MaintenancePlan::query()->findOrFail($this->planId), $this->actor());

        Flux::modal('plan-form')->close();
        Flux::toast('Rencana pemeliharaan dihapus. Log pelaksanaannya tetap tersimpan.');
    }

    public function openRecordForm(?int $planId = null): void
    {
        $this->guard();
        $this->resetValidation();

        $plan = $planId !== null ? MaintenancePlan::query()->with('item')->findOrFail($planId) : null;
        $this->recordPlanId = $plan?->id;
        $this->recordPerformedOn = today()->toDateString();
        $this->recordTitle = (string) $plan?->title;
        $this->recordItemId = (string) $plan?->inventory_item_id;
        $this->recordKind = MaintenanceKind::Routine->value;
        $this->recordDescription = '';
        $this->recordPerformer = '';
        $this->recordConditionAfter = '';
        $this->recordCost = '';

        Flux::modal('record-form')->show();
    }

    public function saveRecord(RecordMaintenance $record): void
    {
        $this->resetErrorBag();

        try {
            $record->handle([
                'performedOn' => $this->recordPerformedOn,
                'title' => $this->recordTitle,
                'itemId' => $this->recordItemId,
                'kind' => $this->recordKind,
                'description' => $this->recordDescription,
                'performer' => $this->recordPerformer,
                'conditionAfter' => $this->recordConditionAfter,
                'cost' => $this->recordCost === '' ? null : preg_replace('/\D/', '', $this->recordCost),
            ], $this->recordPlanId ? MaintenancePlan::query()->findOrFail($this->recordPlanId) : null, $this->actor());
        } catch (ValidationException $e) {
            foreach ($e->errors() as $key => $messages) {
                $this->addError('record'.ucfirst($key), $messages[0]);
            }

            return;
        }

        Flux::modal('record-form')->close();
        Flux::toast($this->recordPlanId ? 'Pelaksanaan dicatat. Jadwal berikutnya sudah dimajukan.' : 'Pemeliharaan dicatat.', variant: 'success');
    }

    /** Kepala Lab membuat RTL untuk rencana pemeliharaan yang terlambat (indikator 5: terlaksana atau ada alasan/RTL). */
    public function actionForMaintenance(int $id): void
    {
        abort_unless(Gate::allows('manage-lab-quality'), 403);
        $plan = MaintenancePlan::query()->with('item')->findOrFail($id);
        $this->startActionPlan(LabActionSource::MaintenancePlan->value, $plan->id,
            "Pemeliharaan \"{$plan->title}\"".($plan->item ? " ({$plan->item->code})" : '')." belum terlaksana; jatuh tempo {$plan->next_due_on->translatedFormat('d M Y')}.");
    }

    public function render(): View
    {
        $today = today();
        $plans = MaintenancePlan::query()->with(['item', 'pic:id,name'])
            ->withMax('logs', 'performed_on')
            ->orderByDesc('is_active')->orderBy('next_due_on')->get();

        return view('livewire.lab.maintenance-index', [
            'plans' => $plans,
            'stats' => [
                'overdue' => $plans->where('is_active', true)->filter(fn (MaintenancePlan $p) => $p->dueState() === 'overdue')->count(),
                'soon' => $plans->where('is_active', true)->filter(fn (MaintenancePlan $p) => $p->dueState() === 'soon')->count(),
                'month' => MaintenanceLog::query()->where('performed_on', '>=', $today->startOfMonth())->count(),
                'repairs' => MaintenanceLog::query()->where('kind', MaintenanceKind::Repair)->where('performed_on', '>=', $today->startOfMonth())->count(),
            ],
            'logs' => $this->tab === 'riwayat'
                ? MaintenanceLog::query()->with(['item', 'recorder:id,name', 'plan'])
                    ->when($this->kindFilter !== '', fn (Builder $q) => $q->where('kind', $this->kindFilter))
                    ->orderByDesc('performed_on')->orderByDesc('id')->paginate(15)
                : null,
            'items' => InventoryItem::query()->with('unit')->orderBy('code')->get(['id', 'code', 'name', 'unit_id', 'condition']),
            'pics' => User::query()->whereHas('roles', fn ($q) => $q->whereIn('name', [AppRole::Laboran->value, AppRole::KepalaLab->value]))->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'recordPlan' => $this->recordPlanId ? MaintenancePlan::query()->with('item')->find($this->recordPlanId) : null,
            'frequencies' => MaintenanceFrequency::cases(),
            'conditions' => ItemCondition::cases(),
            'canPlanActions' => $canPlanActions = Gate::allows('manage-lab-quality'),
            'planActions' => $canPlanActions ? LabActionPlan::query()->fromSource(LabActionSource::MaintenancePlan, $plans->modelKeys())->latest('id')->get()->unique('source_id')->keyBy('source_id') : collect(),
            ...($canPlanActions ? $this->actionFormData() : []),
        ]);
    }

    private function guard(): void
    {
        abort_if($this->readOnly, 403);
        Gate::authorize('manage', MaintenancePlan::class);
    }

    private function actor(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
