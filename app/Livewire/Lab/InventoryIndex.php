<?php

namespace App\Livewire\Lab;

use App\Enums\ItemCondition;
use App\Livewire\Lab\Concerns\InventoryForm;
use App\Models\InventoryItem;
use App\Models\Room;
use App\Models\Unit;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Daftar inventaris alat (Lampiran 2). Laboran mengelola (/lab/inventaris), Kepala Lab melihat (/admin/inventaris).
 */
#[Title('Inventaris Alat')]
class InventoryIndex extends Component
{
    use InventoryForm;
    use WithPagination;

    #[Locked]
    public string $routePrefix = 'lab.inventory';

    #[Url(as: 'cari')]
    public string $search = '';

    #[Url(as: 'unit')]
    public string $unitFilter = '';

    #[Url(as: 'ruang')]
    public string $roomFilter = '';

    #[Url(as: 'kondisi')]
    public string $conditionFilter = '';

    public function mount(): void
    {
        Gate::authorize('viewAny', InventoryItem::class);

        $current = (string) request()->route()?->getName();
        $this->routePrefix = str_starts_with($current, 'admin.') || (! str_starts_with($current, 'lab.') && ! Gate::allows('manage', InventoryItem::class))
            ? 'admin.inventory' : 'lab.inventory';
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'unitFilter', 'roomFilter', 'conditionFilter'], true)) {
            $this->resetPage();
        }
    }

    public function filterCondition(string $condition): void
    {
        $this->conditionFilter = $this->conditionFilter === $condition ? '' : (ItemCondition::tryFrom($condition)->value ?? '');
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset('search', 'unitFilter', 'roomFilter', 'conditionFilter');
        $this->resetPage();
    }

    protected function afterItemSaved(InventoryItem $item): void
    {
        $this->redirectRoute('lab.inventory.show', ['item' => $item->id], navigate: true);
    }

    public function render(): View
    {
        $filtered = $this->filtered();

        return view('livewire.lab.inventory-index', [
            'items' => (clone $filtered)->with(['unit', 'room', 'pic:id,name'])->orderBy('code')->paginate(20),
            'totalQuantity' => (int) (clone $filtered)->sum('quantity'),
            'conditionCounts' => InventoryItem::query()->select('condition')->selectRaw('count(*) as total')->groupBy('condition')->pluck('total', 'condition'),
            'units' => Unit::query()->orderBy('code')->get(),
            'rooms' => Room::query()->orderBy('name')->get(),
            'canManage' => $this->routePrefix === 'lab.inventory' && Gate::allows('manage', InventoryItem::class),
            'labelQuery' => array_filter(['cari' => $this->search, 'unit' => $this->unitFilter, 'ruang' => $this->roomFilter, 'kondisi' => $this->conditionFilter]),
            ...$this->itemFormOptions(),
        ]);
    }

    /**
     * @return Builder<InventoryItem>
     */
    private function filtered(): Builder
    {
        return InventoryItem::query()
            ->when(trim($this->search) !== '', function (Builder $q) {
                $term = '%'.trim($this->search).'%';
                $q->where(fn (Builder $w) => $w->where('name', 'like', $term)->orWhere('code', 'like', $term)->orWhere('brand', 'like', $term));
            })
            ->when($this->unitFilter !== '', fn (Builder $q) => $q->where('unit_id', (int) $this->unitFilter))
            ->when($this->roomFilter !== '', fn (Builder $q) => $q->where('room_id', (int) $this->roomFilter))
            ->when($this->conditionFilter !== '', fn (Builder $q) => $q->where('condition', $this->conditionFilter));
    }
}
