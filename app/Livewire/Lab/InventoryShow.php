<?php

namespace App\Livewire\Lab;

use App\Actions\Lab\AddInventoryDocument;
use App\Actions\Lab\DeleteInventoryItem;
use App\Actions\Lab\RemoveInventoryDocument;
use App\Actions\Lab\SetInventoryPhoto;
use App\Enums\InventoryDocumentType;
use App\Enums\LoanStatus;
use App\Livewire\Lab\Concerns\DamageForm;
use App\Livewire\Lab\Concerns\InventoryForm;
use App\Models\InventoryDocument;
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
 * Detail satu alat: data Lampiran 2, foto, label QR, dokumen pengadaan (Panduan 7.1), dan riwayat perubahan.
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

    /** Formulir dokumen pengadaan. */
    public string $docType = 'receipt';

    public string $docTitle = '';

    public string $docNumber = '';

    public string $docDate = '';

    /** @var TemporaryUploadedFile|null */
    public $docFile = null;

    #[Locked]
    public ?int $removingDocumentId = null;

    public string $documentReason = '';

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

    public function openDocumentForm(string $type = 'receipt'): void
    {
        $this->resetErrorBag();
        $this->reset('docTitle', 'docNumber', 'docDate', 'docFile');
        $this->docType = (InventoryDocumentType::tryFrom($type) ?? InventoryDocumentType::Receipt)->value;
        Flux::modal('document-form')->show();
    }

    public function addDocument(AddInventoryDocument $add): void
    {
        $this->resetErrorBag();
        $this->validate(['docFile' => ['required', 'file']], ['docFile.required' => 'Pilih berkas dokumen.']);

        try {
            $document = $add->handle($this->item, [
                'type' => $this->docType,
                'title' => $this->docTitle,
                'document_number' => $this->docNumber,
                'document_date' => $this->docDate,
            ], $this->docFile, $this->labActor());
        } catch (ValidationException $e) {
            $map = ['type' => 'docType', 'title' => 'docTitle', 'document_number' => 'docNumber', 'document_date' => 'docDate', 'file' => 'docFile'];
            foreach ($e->errors() as $field => $messages) {
                $this->addError($map[$field] ?? $field, (string) $messages[0]);
            }

            return;
        }

        $this->reset('docTitle', 'docNumber', 'docDate', 'docFile');
        Flux::modal('document-form')->close();
        Flux::toast("{$document->type->shortLabel()} \"{$document->title}\" tersimpan.", variant: 'success');
    }

    public function confirmRemoveDocument(int $id): void
    {
        $this->removingDocumentId = $this->item->documents()->whereKey($id)->value('id');
        $this->reset('documentReason');
        $this->resetErrorBag();
        Flux::modal('document-remove')->show();
    }

    public function removeDocument(RemoveInventoryDocument $remove): void
    {
        $document = InventoryDocument::query()->where('inventory_item_id', $this->item->id)->findOrFail($this->removingDocumentId);

        try {
            $remove->handle($document, $this->documentReason, $this->labActor());
        } catch (ValidationException $e) {
            $this->addError('documentReason', (string) collect($e->errors())->flatten()->first());

            return;
        }

        $this->reset('removingDocumentId', 'documentReason');
        Flux::modal('document-remove')->close();
        Flux::toast('Dokumen dihapus. Penghapusan tercatat di riwayat alat.');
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
            'documents' => $documents = $this->item->documents()->with('uploader:id,name')->orderBy('type')->latest('document_date')->latest('id')->get(),
            'missingDocuments' => array_values(array_filter(InventoryDocumentType::required(), fn (InventoryDocumentType $type) => ! $documents->contains('type', $type))),
            ...$this->itemFormOptions(),
        ])->title("{$this->item->code} {$this->item->name}");
    }
}
