<?php

namespace App\Livewire\Lab;

use App\Enums\AppRole;
use App\Livewire\Lab\Concerns\DamageForm;
use App\Models\DamageReport;
use App\Models\InventoryItem;
use App\Models\Loan;
use App\Support\LabPhoto;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Kartu alat yang terbuka saat label QR dipindai (/alat/{kode}). Bisa dibuka semua pengguna yang sudah masuk.
 */
class ItemCard extends Component
{
    use DamageForm;
    use WithFileUploads;

    #[Locked]
    public int $itemId;

    public function mount(string $code): void
    {
        $item = InventoryItem::query()->where('code', $code)->firstOrFail();
        Gate::authorize('view', $item);
        $this->itemId = $item->id;
    }

    public function render(): View
    {
        $item = InventoryItem::query()->with(['unit', 'room', 'pic:id,name'])->findOrFail($this->itemId);

        return view('livewire.lab.item-card', [
            'item' => $item,
            'photoUrl' => LabPhoto::url($item->photo_path),
            'openDamages' => $item->damageReports()->open()->count(),
            'canReport' => Gate::allows('create', DamageReport::class),
            'loanRoute' => $item->is_loanable && Gate::allows('request', Loan::class)
                ? route(auth()->user()?->hasRole(AppRole::Dosen->value) && ! auth()->user()->hasRole(AppRole::Mahasiswa->value) ? 'lecturer.loans' : 'student.loans', ['alat' => $item->code])
                : null,
            'damageItem' => $this->damageFormItem(),
            'manageRoute' => match (true) {
                Gate::allows('manage', InventoryItem::class) => route('lab.inventory.show', $item),
                Gate::allows('viewAny', InventoryItem::class) => route('admin.inventory.show', $item),
                default => null,
            },
        ])->title("{$item->code} {$item->name}");
    }
}
