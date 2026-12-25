<?php

namespace App\Livewire\Lab;

use App\Actions\Lab\DeleteInventoryItem;
use App\Actions\Lab\SetInventoryPhoto;
use App\Enums\LoanStatus;
use App\Livewire\Lab\Concerns\DamageForm;
use App\Livewire\Lab\Concerns\InventoryForm;
use App\Models\InventoryItem;
use App\Support\LabPhoto;
use App\Support\LoanAvailability;
use App\Support\QrCode;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Spatie\Activitylog\Models\Activity;

/**
 * Detail satu alat: data Lampiran 2, foto, label QR, dan riwayat perubahan.
 */
class InventoryShow extends Component
{
    use DamageForm;
    use InventoryForm;
    use WithFileUploads;

    #[Locked]
    public InventoryItem $item;

    #[Locked]
    public string $routePrefix = 'lab.inventory';

    /** @var TemporaryUploadedFile|null */
    public $photo = null;

    public string $reason = '';

    public function mount(InventoryItem $item): void
    {
        Gate::authorize('viewAny', InventoryItem::class);

        $this->item = $item;
        $current = (string) request()->route()?->getName();
        $this->routePrefix = str_starts_with($current, 'admin.') || (! str_starts_with($current, 'lab.') && ! Gate::allows('manage', InventoryItem::class))
            ? 'admin.inventory' : 'lab.inventory';
    }

    public function updatedPhoto(SetInventoryPhoto $set): void
    {
        $this->validate(['photo' => ['required', ...LabPhoto::RULES]], [], ['photo' => 'foto']);

        $set->handle($this->item, $this->photo, $this->labActor());
        $this->reset('photo');
        Flux::toast('Foto alat diperbarui.', variant: 'success');
    }

    public function removePhoto(SetInventoryPhoto $set): void
    {
        $set->handle($this->item, null, $this->labActor());
        Flux::toast('Foto alat dihapus.');
    }

    public function deleteItem(DeleteInventoryItem $delete): void
    {
        $this->resetErrorBag();

        try {
            $delete->handle($this->item, $this->reason, $this->labActor());
        } catch (ValidationException $e) {
            $this->addError('reason', (string) collect($e->errors())->flatten()->first());

            return;
        }

        Flux::toast("Alat {$this->item->code} dihapus dari inventaris.");
        $this->redirectRoute('lab.inventory.index', navigate: true);
    }

    protected function afterItemSaved(InventoryItem $item): void
    {
        $this->item = $item->fresh() ?? $item;
    }

    public function render(): View
    {
        $this->item->load(['unit', 'room', 'pic:id,name']);

        return view('livewire.lab.inventory-show', [
            'canManage' => $this->routePrefix === 'lab.inventory' && Gate::allows('manage', InventoryItem::class),
            'photoUrl' => LabPhoto::url($this->item->photo_path),
            'qr' => QrCode::svg(route('items.show', $this->item->code), 132),
            'history' => Activity::query()->forSubject($this->item)->with('causer')->latest()->limit(12)->get(),
            'damages' => $this->item->damageReports()->with('reporter:id,name')->latest()->limit(8)->get(),
            'openDamages' => $this->item->damageReports()->open()->count(),
            'plans' => $this->item->maintenancePlans()->where('is_active', true)->orderBy('next_due_on')->get(),
            'logs' => $this->item->maintenanceLogs()->latest('performed_on')->latest('id')->limit(6)->get(),
            'damageItem' => $this->damageFormItem(),
            'activeLoans' => $this->item->loans()->with('borrower:id,name')->whereIn('status', LoanStatus::active())->orderBy('starts_at')->get(),
            'availableNow' => LoanAvailability::now($this->item),
            ...$this->itemFormOptions(),
        ])->title("{$this->item->code} {$this->item->name}");
    }
}
