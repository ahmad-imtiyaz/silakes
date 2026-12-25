<?php

namespace App\Livewire\Lab\Concerns;

use App\Actions\Lab\ReportDamage;
use App\Enums\DamageSeverity;
use App\Models\DamageReport;
use App\Models\InventoryItem;
use App\Models\User;
use Flux\Flux;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * Formulir lapor kerusakan (modal "damage-form"). Komponen pemakainya wajib memakai WithFileUploads.
 */
trait DamageForm
{
    #[Locked]
    public ?int $damageItemId = null;

    public string $damageSeverity = 'minor';

    public string $damageQuantity = '1';

    public string $damageDescription = '';

    /** @var TemporaryUploadedFile|null */
    public $damagePhoto = null;

    public function openDamageForm(int $itemId): void
    {
        Gate::authorize('create', DamageReport::class);

        $this->resetValidation();
        $this->reset('damageSeverity', 'damageQuantity', 'damageDescription', 'damagePhoto');
        $this->damageItemId = InventoryItem::query()->findOrFail($itemId)->id;

        Flux::modal('damage-form')->show();
    }

    public function submitDamage(ReportDamage $report): void
    {
        $this->resetErrorBag();
        $item = InventoryItem::query()->findOrFail($this->damageItemId);
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        try {
            $damage = $report->handle($item, [
                'severity' => $this->damageSeverity,
                'quantity' => $this->damageQuantity,
                'description' => $this->damageDescription,
            ], $this->damagePhoto instanceof TemporaryUploadedFile ? $this->damagePhoto : null, $user);
        } catch (ValidationException $e) {
            foreach ($e->errors() as $key => $messages) {
                $this->addError('damage'.ucfirst($key), $messages[0]);
            }

            return;
        }

        $this->reset('damageDescription', 'damagePhoto');
        Flux::modal('damage-form')->close();
        Flux::toast('Laporan kerusakan terkirim. Laboran akan menindaklanjutinya.', variant: 'success');
        $this->afterDamageReported($damage);
    }

    protected function afterDamageReported(DamageReport $report): void {}

    protected function damageFormItem(): ?InventoryItem
    {
        return $this->damageItemId !== null ? InventoryItem::query()->find($this->damageItemId) : null;
    }

    /**
     * @return list<DamageSeverity>
     */
    protected function damageSeverities(): array
    {
        return DamageSeverity::cases();
    }
}
