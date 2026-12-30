<?php

namespace App\Livewire\Lab\Quality;

use App\Actions\Lab\Quality\RecordLabActionEvidence;
use App\Actions\Lab\Quality\VerifyLabActionPlan;
use App\Enums\LabActionSource;
use App\Enums\LabActionStatus;
use App\Livewire\Lab\Quality\Concerns\CreatesLabActionPlans;
use App\Livewire\Lab\Quality\Concerns\RunsLabQualityActions;
use App\Models\AcademicTerm;
use App\Models\LabActionPlan;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

/**
 * RTL Temuan (Panduan Lampiran 4, Bab 9.2 butir 4). Kepala Lab: semua RTL, buat, tetapkan PIC & target, verifikasi
 * (/admin/mutu/rtl). Laboran: RTL yang ditugaskan kepadanya + isi bukti (/lab/rtl).
 */
#[Title('RTL Temuan')]
class ActionIndex extends Component
{
    use CreatesLabActionPlans;
    use RunsLabQualityActions;
    use WithFileUploads;
    use WithPagination;

    public const STATUS_FILTERS = ['aktif', 'terbuka', 'menunggu', 'selesai', 'tanpa-pic', 'terlambat', 'semua'];

    #[Locked]
    public bool $manage = false;

    #[Url(as: 'status')]
    public string $status = 'aktif';

    #[Url(as: 'sumber')]
    public string $source = '';

    #[Url(as: 'cari')]
    public string $search = '';

    #[Locked]
    public ?int $evidenceId = null;

    public string $evidenceText = '';

    /** @var UploadedFile|null */
    public $evidenceFile = null;

    #[Locked]
    public ?int $verifyId = null;

    public string $verifyNote = '';

    public function mount(): void
    {
        Gate::authorize('view-lab-actions');
        $this->manage = Gate::allows('manage-lab-quality') && ! str_starts_with((string) request()->route()?->getName(), 'lab.');
        if ($this->search !== '') {
            $this->status = 'semua';
        }
        $this->status = in_array($this->status, self::STATUS_FILTERS, true) ? $this->status : 'aktif';
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['status', 'source', 'search'], true)) {
            $this->resetPage();
        }
    }

    public function newManual(): void
    {
        abort_unless($this->manage, 403);
        $this->startActionPlan();
    }

    public function openEvidence(int $id): void
    {
        $plan = $this->scoped()->findOrFail($id);
        $this->resetErrorBag();
        $this->evidenceId = $plan->id;
        $this->evidenceText = '';
        $this->evidenceFile = null;
        Flux::modal('lab-action-evidence')->show();
    }

    public function saveEvidence(RecordLabActionEvidence $record): void
    {
        $plan = $this->scoped()->findOrFail($this->evidenceId);
        $file = $this->evidenceFile instanceof UploadedFile ? $this->evidenceFile : null;
        if ($this->attempt(fn () => $record->handle($plan, $this->evidenceText, $file, $this->actor()), "Bukti {$plan->number} dicatat; menunggu verifikasi Kepala Lab.", 'evidence') !== null) {
            Flux::modal('lab-action-evidence')->close();
            $this->evidenceFile = null;
        }
    }

    public function openVerify(int $id): void
    {
        abort_unless($this->manage, 403);
        $this->verifyId = LabActionPlan::query()->findOrFail($id)->id;
        $this->verifyNote = '';
        Flux::modal('lab-action-verify')->show();
    }

    public function verify(bool $accepted, VerifyLabActionPlan $verify): void
    {
        abort_unless($this->manage, 403);
        $plan = LabActionPlan::query()->findOrFail($this->verifyId);
        if ($this->attempt(fn () => $verify->handle($plan, $accepted, $this->verifyNote, $this->actor()), $accepted ? "RTL {$plan->number} selesai." : "RTL {$plan->number} dikembalikan ke PIC.") !== null) {
            Flux::modal('lab-action-verify')->close();
        }
    }

    /**
     * @return Builder<LabActionPlan>
     */
    private function scoped()
    {
        return LabActionPlan::query()->when(! $this->manage, fn ($q) => $q->where('pic_id', auth()->id()));
    }

    public function render(): View
    {
        $base = $this->scoped();
        $plans = (clone $base)->with(['pic:id,name', 'term:id,name', 'verifier:id,name'])
            ->when($this->status === 'aktif', fn ($q) => $q->where('status', '!=', LabActionStatus::Done->value))
            ->when($this->status === 'terbuka', fn ($q) => $q->where('status', LabActionStatus::Open->value))
            ->when($this->status === 'menunggu', fn ($q) => $q->where('status', LabActionStatus::AwaitingVerification->value))
            ->when($this->status === 'selesai', fn ($q) => $q->where('status', LabActionStatus::Done->value))
            ->when($this->status === 'tanpa-pic', fn ($q) => $q->where('status', '!=', LabActionStatus::Done->value)->where(fn ($q) => $q->whereNull('pic_id')->orWhereNull('due_on')))
            ->when($this->status === 'terlambat', fn ($q) => $q->where('status', '!=', LabActionStatus::Done->value)->whereDate('due_on', '<', today()))
            ->when(LabActionSource::tryFrom($this->source), fn ($q, $s) => $q->where('source_type', $s->value))
            ->when(trim($this->search) !== '', fn ($q) => $q->where(fn ($q) => $q->where('number', 'like', '%'.trim($this->search).'%')->orWhere('finding', 'like', '%'.trim($this->search).'%')))
            ->orderByRaw("case status when 'open' then 0 when 'awaiting_verification' then 1 else 2 end")->orderByRaw('due_on is null desc')->orderBy('due_on')->orderBy('number')
            ->paginate(15);

        $all = (clone $base)->get(['id', 'status', 'pic_id', 'due_on']);

        return view('livewire.lab.quality.action-index', [
            'plans' => $plans,
            'stats' => [
                'open' => $all->where('status', LabActionStatus::Open)->count(),
                'awaiting' => $all->where('status', LabActionStatus::AwaitingVerification)->count(),
                'no_pic' => $all->filter(fn (LabActionPlan $p) => $p->status !== LabActionStatus::Done && ! $p->hasPicAndTarget())->count(),
                'overdue' => $all->filter(fn (LabActionPlan $p) => $p->isOverdue())->count(),
                'done' => $all->where('status', LabActionStatus::Done)->count(),
            ],
            'evidencePlan' => $this->evidenceId ? LabActionPlan::query()->find($this->evidenceId) : null,
            'verifyPlan' => $this->verifyId ? LabActionPlan::query()->with('pic:id,name')->find($this->verifyId) : null,
            'activeTerm' => AcademicTerm::query()->active()->first(),
            ...($this->manage ? $this->actionFormData() : []),
        ]);
    }
}
