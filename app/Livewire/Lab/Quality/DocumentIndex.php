<?php

namespace App\Livewire\Lab\Quality;

use App\Actions\Lab\Quality\SaveControlledDocument;
use App\Actions\Lab\Quality\SetControlledDocumentStatus;
use App\Enums\AppRole;
use App\Enums\ControlledDocumentState;
use App\Enums\ControlledDocumentType;
use App\Livewire\Lab\Quality\Concerns\RunsLabQualityActions;
use App\Models\ControlledDocument;
use App\Models\User;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Daftar kendali dokumen lab (Panduan Bab 9.1 indikator 1). Kepala Lab mengelola (/admin/mutu/dokumen),
 * laboran membaca & mengunduh dokumen (/lab/dokumen).
 */
#[Title('Dokumen Terkendali')]
class DocumentIndex extends Component
{
    use RunsLabQualityActions;
    use WithFileUploads;

    #[Locked]
    public bool $readOnly = false;

    #[Url(as: 'tampil')]
    public string $filter = 'semua';

    #[Url(as: 'cari')]
    public string $search = '';

    #[Locked]
    public ?int $docId = null;

    public string $dCode = '';

    public string $dTitle = '';

    public string $dType = 'sop';

    public string $dOwnerId = '';

    public bool $dRequired = false;

    public string $dNotes = '';

    public string $dEffectiveOn = '';

    public string $dReviewOn = '';

    public string $dChangeNote = '';

    /** @var UploadedFile|null */
    public $dFile = null;

    #[Locked]
    public ?int $historyId = null;

    #[Locked]
    public ?int $withdrawId = null;

    public string $withdrawReason = '';

    public function mount(): void
    {
        Gate::authorize('view-lab-documents');
        $this->readOnly = ! Gate::allows('manage-lab-quality') || str_starts_with((string) request()->route()?->getName(), 'lab.');
    }

    public function openForm(?int $id = null): void
    {
        abort_if($this->readOnly, 403);
        $doc = $id !== null ? ControlledDocument::query()->findOrFail($id) : null;
        $this->resetErrorBag();
        $this->docId = $doc?->id;
        $this->dCode = $doc->code ?? $this->nextCode();
        $this->dTitle = (string) $doc?->title;
        $this->dType = $doc?->type->value ?? ControlledDocumentType::Sop->value;
        $this->dOwnerId = (string) ($doc?->owner_id ?? auth()->id());
        $this->dRequired = (bool) $doc?->is_required;
        $this->dNotes = (string) $doc?->notes;
        $this->dEffectiveOn = $doc?->effective_on?->toDateString() ?? today()->toDateString();
        $this->dReviewOn = (string) $doc?->review_on?->toDateString();
        $this->dChangeNote = '';
        $this->dFile = null;
        Flux::modal('lab-document-form')->show();
    }

    public function saveDocument(SaveControlledDocument $save): void
    {
        abort_if($this->readOnly, 403);
        $doc = $this->docId !== null ? ControlledDocument::query()->findOrFail($this->docId) : null;
        $file = $this->dFile instanceof UploadedFile ? $this->dFile : null;
        $saved = $this->attempt(fn () => $save->handle($doc, [
            'code' => $this->dCode, 'title' => $this->dTitle, 'type' => $this->dType,
            'owner_id' => $this->dOwnerId === '' ? null : (int) $this->dOwnerId, 'is_required' => $this->dRequired,
            'notes' => $this->dNotes, 'effective_on' => $this->dEffectiveOn ?: null, 'review_on' => $this->dReviewOn ?: null,
            'change_note' => $this->dChangeNote,
        ], $file, $this->actor()), null, 'd');

        if ($saved !== null) {
            Flux::modal('lab-document-form')->close();
            Flux::toast($file ? "Dokumen {$saved->code} Rev. {$saved->revision} disimpan." : "Dokumen {$saved->code} disimpan.", variant: 'success');
            $this->dFile = null;
        }
    }

    public function openHistory(int $id): void
    {
        $this->historyId = ControlledDocument::query()->findOrFail($id)->id;
        Flux::modal('lab-document-history')->show();
    }

    public function openWithdraw(int $id): void
    {
        abort_if($this->readOnly, 403);
        $this->withdrawId = ControlledDocument::query()->findOrFail($id)->id;
        $this->withdrawReason = '';
        Flux::modal('lab-document-withdraw')->show();
    }

    public function withdraw(SetControlledDocumentStatus $set): void
    {
        abort_if($this->readOnly, 403);
        $doc = ControlledDocument::query()->findOrFail($this->withdrawId);
        if ($this->attempt(fn () => $set->handle($doc, true, $this->withdrawReason, $this->actor()), "Dokumen {$doc->code} dicabut.") !== null) {
            Flux::modal('lab-document-withdraw')->close();
        }
    }

    public function restore(int $id, SetControlledDocumentStatus $set): void
    {
        abort_if($this->readOnly, 403);
        $doc = ControlledDocument::query()->findOrFail($id);
        $this->attempt(fn () => $set->handle($doc, false, null, $this->actor()), "Dokumen {$doc->code} diberlakukan kembali.");
    }

    private function nextCode(): string
    {
        $last = ControlledDocument::withTrashed()->where('code', 'like', 'DOK-LAB-%')->orderByDesc('code')->value('code');

        return 'DOK-LAB-'.str_pad((string) ((int) substr((string) $last, 8) + 1), 3, '0', STR_PAD_LEFT);
    }

    public function render(): View
    {
        $all = ControlledDocument::query()->with('owner:id,name')->orderByDesc('is_required')->orderBy('code')->get();
        $documents = $all
            ->when($this->readOnly, fn ($c) => $c->filter(fn (ControlledDocument $d) => $d->file_path !== null && ! $d->isWithdrawn()))
            ->when($this->filter === 'wajib', fn ($c) => $c->where('is_required', true))
            ->when(in_array($this->filter, ControlledDocumentState::values(), true), fn ($c) => $c->filter(fn (ControlledDocument $d) => $d->stateOn()->value === $this->filter))
            ->when(trim($this->search) !== '', fn ($c) => $c->filter(fn (ControlledDocument $d) => str_contains(mb_strtolower($d->code.' '.$d->title), mb_strtolower(trim($this->search)))))
            ->values();
        $required = $all->where('is_required', true);

        return view('livewire.lab.quality.document-index', [
            'documents' => $documents,
            'stats' => [
                'required_active' => $required->filter(fn (ControlledDocument $d) => $d->stateOn() === ControlledDocumentState::Active)->count(),
                'required' => $required->count(),
                'review_due' => $all->filter(fn (ControlledDocument $d) => $d->stateOn() === ControlledDocumentState::ReviewDue)->count(),
                'missing' => $all->filter(fn (ControlledDocument $d) => $d->stateOn() === ControlledDocumentState::Missing)->count(),
                'soon' => $all->filter(fn (ControlledDocument $d) => $d->reviewSoon())->count(),
            ],
            'history' => $this->historyId ? ControlledDocument::query()->with('revisions.uploader:id,name')->find($this->historyId) : null,
            'withdrawing' => $this->withdrawId ? ControlledDocument::query()->find($this->withdrawId) : null,
            'owners' => $this->readOnly ? collect() : User::query()->where('is_active', true)
                ->whereHas('roles', fn ($q) => $q->whereIn('name', [AppRole::KepalaLab->value, AppRole::Laboran->value, AppRole::Dosen->value]))
                ->orderBy('name')->get(['id', 'name']),
            'editing' => $this->docId ? ControlledDocument::query()->find($this->docId) : null,
        ]);
    }
}
