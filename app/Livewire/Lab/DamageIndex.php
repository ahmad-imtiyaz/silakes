<?php

namespace App\Livewire\Lab;

use App\Actions\Lab\HandleDamageReport;
use App\Enums\DamageStatus;
use App\Enums\ItemCondition;
use App\Exceptions\BusinessRuleException;
use App\Models\DamageReport;
use App\Models\User;
use App\Support\LabPhoto;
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
 * Daftar laporan kerusakan. Laboran menangani (/lab/kerusakan), Kepala Lab melihat (/admin/kerusakan).
 */
#[Title('Laporan Kerusakan')]
class DamageIndex extends Component
{
    use WithPagination;

    public const FILTERS = ['terbuka' => 'Perlu ditangani', 'selesai' => 'Selesai', 'semua' => 'Semua'];

    #[Locked]
    public bool $readOnly = false;

    #[Url(as: 'status')]
    public string $filter = 'terbuka';

    #[Url(as: 'cari')]
    public string $search = '';

    #[Locked]
    public ?int $detailId = null;

    public string $note = '';

    public string $condition = 'good';

    public string $performer = '';

    public string $cost = '';

    public string $reason = '';

    public function mount(): void
    {
        Gate::authorize('viewAny', DamageReport::class);

        $this->readOnly = str_starts_with((string) request()->route()?->getName(), 'admin.') || ! Gate::allows('handle', DamageReport::class);
        if (! array_key_exists($this->filter, self::FILTERS)) {
            $this->filter = 'terbuka';
        }
    }

    public function updatedFilter(): void
    {
        $this->filter = array_key_exists($this->filter, self::FILTERS) ? $this->filter : 'terbuka';
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function showDetail(int $id): void
    {
        $report = DamageReport::query()->with('item')->findOrFail($id);
        $this->resetValidation();
        $this->detailId = $report->id;
        $this->reset('note', 'performer', 'cost', 'reason');
        $this->condition = $report->item->condition->value;

        Flux::modal('damage-detail')->show();
    }

    public function start(HandleDamageReport $handle): void
    {
        try {
            $handle->start($this->report(), $this->actor());
        } catch (BusinessRuleException $e) {
            Flux::toast($e->getMessage(), variant: 'danger');

            return;
        }

        Flux::toast('Laporan ditandai sedang ditangani.', variant: 'success');
    }

    public function resolve(HandleDamageReport $handle): void
    {
        $this->resetErrorBag();

        try {
            $handle->resolve($this->report(), [
                'note' => $this->note,
                'condition' => $this->condition,
                'performer' => $this->performer,
                'cost' => $this->cost === '' ? null : preg_replace('/\D/', '', $this->cost),
            ], $this->actor());
        } catch (ValidationException $e) {
            foreach ($e->errors() as $key => $messages) {
                $this->addError($key, $messages[0]);
            }

            return;
        }

        Flux::modal('damage-detail')->close();
        Flux::toast('Laporan selesai. Perbaikan tercatat di log pemeliharaan.', variant: 'success');
    }

    public function dismiss(HandleDamageReport $handle): void
    {
        $this->resetErrorBag();

        try {
            $handle->dismiss($this->report(), $this->reason, $this->actor());
        } catch (ValidationException $e) {
            $this->addError('reason', (string) collect($e->errors())->flatten()->first());

            return;
        }

        Flux::modal('damage-detail')->close();
        Flux::toast('Laporan ditutup tanpa tindak lanjut.');
    }

    public function render(): View
    {
        $term = trim($this->search);

        return view('livewire.lab.damage-index', [
            'reports' => DamageReport::query()->with(['item', 'reporter:id,name'])
                ->when($this->filter === 'terbuka', fn (Builder $q) => $q->whereIn('status', DamageStatus::open()))
                ->when($this->filter === 'selesai', fn (Builder $q) => $q->whereIn('status', [DamageStatus::Resolved, DamageStatus::Dismissed]))
                ->when($term !== '', fn (Builder $q) => $q->whereHas('item', fn (Builder $i) => $i->where(fn (Builder $w) => $w->where('name', 'like', "%{$term}%")->orWhere('code', 'like', "%{$term}%"))))
                ->orderByRaw('case when status = ? then 0 when status = ? then 1 else 2 end', [DamageStatus::Reported->value, DamageStatus::InProgress->value])
                ->latest()->paginate(15),
            'counts' => DamageReport::query()->select('status')->selectRaw('count(*) as total')->groupBy('status')->pluck('total', 'status'),
            'resolvedThisMonth' => DamageReport::query()->where('status', DamageStatus::Resolved)->where('resolved_at', '>=', now()->startOfMonth())->count(),
            'detail' => $this->detailId ? DamageReport::query()->with(['item.room', 'reporter:id,name', 'handler:id,name', 'repairLog'])->find($this->detailId) : null,
            'conditions' => ItemCondition::cases(),
        ]);
    }

    public function photoUrl(?string $path): ?string
    {
        return LabPhoto::url($path);
    }

    private function report(): DamageReport
    {
        abort_if($this->readOnly, 403);

        return DamageReport::query()->with('item')->findOrFail($this->detailId);
    }

    private function actor(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
