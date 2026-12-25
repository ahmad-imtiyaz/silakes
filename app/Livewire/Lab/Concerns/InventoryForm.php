<?php

namespace App\Livewire\Lab\Concerns;

use App\Actions\Lab\SaveInventoryItem;
use App\Enums\AppRole;
use App\Enums\ItemCondition;
use App\Models\InventoryItem;
use App\Models\Room;
use App\Models\Unit;
use App\Models\User;
use Flux\Flux;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;

/**
 * Formulir tambah/ubah alat yang dipakai bersama halaman daftar dan detail inventaris.
 */
trait InventoryForm
{
    #[Locked]
    public ?int $formItemId = null;

    public string $itemCode = '';

    public string $itemName = '';

    public string $itemSpecification = '';

    public string $itemBrand = '';

    public string $itemUnitId = '';

    public string $itemRoomId = '';

    public string $itemQuantity = '1';

    public string $itemCondition = 'good';

    public bool $itemLoanable = true;

    public string $itemPicId = '';

    public string $itemAcquiredOn = '';

    public string $itemFundingSource = '';

    public function openItemForm(?int $id = null): void
    {
        Gate::authorize('manage', InventoryItem::class);
        $this->resetValidation();

        $item = $id !== null ? InventoryItem::query()->findOrFail($id) : null;
        $this->formItemId = $item?->id;
        $this->itemCode = (string) $item?->code;
        $this->itemName = (string) $item?->name;
        $this->itemSpecification = (string) $item?->specification;
        $this->itemBrand = (string) $item?->brand;
        $this->itemUnitId = (string) $item?->unit_id;
        $this->itemRoomId = (string) $item?->room_id;
        $this->itemQuantity = (string) ($item->quantity ?? 1);
        $this->itemCondition = $item->condition->value ?? ItemCondition::Good->value;
        $this->itemLoanable = $item->is_loanable ?? true;
        $this->itemPicId = (string) $item?->pic_id;
        $this->itemAcquiredOn = (string) $item?->acquired_on?->toDateString();
        $this->itemFundingSource = (string) $item?->funding_source;

        Flux::modal('item-form')->show();
    }

    public function saveItem(SaveInventoryItem $save): void
    {
        $this->resetErrorBag();

        try {
            $item = $save->handle([
                'code' => $this->itemCode,
                'name' => $this->itemName,
                'specification' => $this->itemSpecification,
                'brand' => $this->itemBrand,
                'unitId' => $this->itemUnitId,
                'roomId' => $this->itemRoomId,
                'quantity' => $this->itemQuantity,
                'condition' => $this->itemCondition,
                'isLoanable' => $this->itemLoanable,
                'picId' => $this->itemPicId,
                'acquiredOn' => $this->itemAcquiredOn,
                'fundingSource' => $this->itemFundingSource,
            ], $this->formItemId ? InventoryItem::query()->findOrFail($this->formItemId) : null, $this->labActor());
        } catch (ValidationException $e) {
            foreach ($e->errors() as $key => $messages) {
                $this->addError('item'.ucfirst($key), $messages[0]);
            }

            return;
        }

        Flux::modal('item-form')->close();
        Flux::toast($this->formItemId ? 'Data alat diperbarui.' : "Alat {$item->code} ditambahkan.", variant: 'success');
        $this->afterItemSaved($item);
    }

    protected function afterItemSaved(InventoryItem $item): void {}

    /**
     * Pilihan untuk formulir alat.
     *
     * @return array{units: Collection<int, Unit>, rooms: Collection<int, Room>, pics: Collection<int, User>, conditions: list<ItemCondition>}
     */
    protected function itemFormOptions(): array
    {
        return [
            'units' => Unit::query()->orderBy('code')->get(),
            'rooms' => Room::query()->orderBy('name')->get(),
            'pics' => User::query()->whereHas('roles', fn ($q) => $q->whereIn('name', [AppRole::Laboran->value, AppRole::KepalaLab->value, AppRole::Dosen->value]))->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'conditions' => ItemCondition::cases(),
        ];
    }

    protected function labActor(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
