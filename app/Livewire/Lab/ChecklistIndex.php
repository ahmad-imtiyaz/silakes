<?php

namespace App\Livewire\Lab;

use App\Actions\Lab\RunChecklist;
use App\Enums\BookingStatus;
use App\Enums\ChecklistType;
use App\Exceptions\BusinessRuleException;
use App\Models\Booking;
use App\Models\ChecklistRun;
use App\Models\ChecklistTemplate;
use App\Models\PracticumSession;
use App\Models\Room;
use App\Models\User;
use Carbon\CarbonImmutable;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Checklist kesiapan & penutupan per kegiatan dan K3 per ruang (Panduan Bab 6.2, 7.2, 8.2).
 * Laboran mengisi (/lab/checklist), Kepala Lab melihat (/admin/checklist).
 */
#[Title('Checklist Lab')]
class ChecklistIndex extends Component
{
    use WithPagination;

    public const TARGETS = ['practicum_session', 'booking', 'room'];

    #[Locked]
    public bool $readOnly = false;

    #[Url(as: 'mulai')]
    public string $from = '';

    #[Locked]
    public ?int $templateId = null;

    #[Locked]
    public string $targetType = '';

    #[Locked]
    public ?int $targetId = null;

    /** @var array<int, array{ok: bool, note: string}> */
    public array $answers = [];

    #[Locked]
    public ?int $viewRunId = null;

    public function mount(): void
    {
        Gate::authorize('viewAny', ChecklistRun::class);

        $this->readOnly = str_starts_with((string) request()->route()?->getName(), 'admin.') || ! Gate::allows('run', ChecklistRun::class);
        $this->from = $this->validDate($this->from)?->toDateString() ?? today()->toDateString();
    }

    public function updatedFrom(): void
    {
        $this->from = $this->validDate($this->from)?->toDateString() ?? today()->toDateString();
    }

    public function shiftWeek(int $weeks): void
    {
        $this->from = ($this->validDate($this->from) ?? today())->addWeeks($weeks)->toDateString();
    }

    public function thisWeek(): void
    {
        $this->from = today()->toDateString();
    }

    public function openRun(string $type, string $targetType, int $targetId): void
    {
        abort_if($this->readOnly, 403);
        Gate::authorize('run', ChecklistRun::class);

        $template = ChecklistTemplate::query()->where('type', ChecklistType::from($type))->orderBy('id')->firstOrFail();
        $this->target($targetType, $targetId);

        $this->resetValidation();
        $this->templateId = $template->id;
        $this->targetType = $targetType;
        $this->targetId = $targetId;
        /** @var list<string> $items */
        $items = $template->items;
        $this->answers = array_map(fn () => ['ok' => false, 'note' => ''], $items);

        Flux::modal('checklist-form')->show();
    }

    public function checkAll(): void
    {
        foreach ($this->answers as $index => $answer) {
            $this->answers[$index]['ok'] = true;
        }
    }

    public function save(RunChecklist $run): void
    {
        abort_if($this->readOnly, 403);
        $this->resetErrorBag();

        try {
            $run->handle(ChecklistTemplate::query()->findOrFail($this->templateId), $this->target($this->targetType, (int) $this->targetId), $this->answers, $this->actor());
        } catch (ValidationException $e) {
            foreach ($e->errors() as $key => $messages) {
                $this->addError($key, $messages[0]);
            }

            return;
        } catch (BusinessRuleException $e) {
            Flux::toast($e->getMessage(), variant: 'danger');

            return;
        }

        Flux::modal('checklist-form')->close();
        Flux::toast('Checklist tersimpan.', variant: 'success');
    }

    public function viewRun(int $id): void
    {
        $this->viewRunId = ChecklistRun::query()->findOrFail($id)->id;
        Flux::modal('checklist-view')->show();
    }

    public function render(): View
    {
        $start = ($this->validDate($this->from) ?? today())->startOfDay();
        $end = $start->addDays(6)->endOfDay();
        $latest = fn ($query) => $query->with('template:id,type')->latest('run_at')->latest('id');

        $sessions = PracticumSession::query()
            ->with(['scenario:id,title', 'practicumClass.course:id,name', 'room:id,name', 'checklistRuns' => $latest])
            ->whereBetween('starts_at', [$start, $end])->orderBy('starts_at')->get();
        $bookings = Booking::query()
            ->with(['room:id,name', 'requester:id,name', 'checklistRuns' => $latest])
            ->where('status', BookingStatus::Approved)->whereNull('practicum_session_id')
            ->whereBetween('starts_at', [$start, $end])->orderBy('starts_at')->get();

        $activities = $sessions->map(fn (PracticumSession $s) => [
            'type' => 'practicum_session', 'model' => $s, 'starts_at' => $s->starts_at, 'ends_at' => $s->ends_at,
            'title' => $s->scenario->title, 'subtitle' => $s->practicumClass->course->name.' · Kelas '.$s->practicumClass->name, 'room' => $s->room?->name,
        ])->concat($bookings->map(fn (Booking $b) => [
            'type' => 'booking', 'model' => $b, 'starts_at' => $b->starts_at, 'ends_at' => $b->ends_at,
            'title' => $b->title ?? $b->purpose->label(), 'subtitle' => $b->purpose->label().' · '.$b->requester->name, 'room' => $b->room->name,
        ]))->sortBy('starts_at')->values();

        return view('livewire.lab.checklist-index', [
            'activities' => $activities,
            'weekLabel' => $start->translatedFormat('d M').' – '.$end->translatedFormat('d M Y'),
            'rooms' => Room::query()->with(['checklistRuns' => $latest])->orderBy('name')->get(),
            'history' => ChecklistRun::query()->with(['template:id,type,name', 'runnable', 'runBy:id,name'])->latest('run_at')->latest('id')->paginate(10),
            'formTemplate' => $this->templateId ? ChecklistTemplate::query()->find($this->templateId) : null,
            'formTarget' => $this->templateId && $this->targetType !== '' ? $this->targetLabel($this->target($this->targetType, (int) $this->targetId)) : null,
            'formEquipment' => $this->targetType === 'practicum_session' && $this->targetId
                ? PracticumSession::query()->with('scenario.inventoryItems')->find($this->targetId)?->scenario->inventoryItems
                : null,
            'viewed' => $this->viewRunId ? ChecklistRun::query()->with(['template', 'runnable', 'runBy:id,name'])->find($this->viewRunId) : null,
        ]);
    }

    public function targetLabel(?Model $target): string
    {
        return match (true) {
            $target instanceof PracticumSession => $target->loadMissing('scenario:id,title')->scenario->title.' · '.$target->starts_at->translatedFormat('d M Y H:i'),
            $target instanceof Booking => ($target->title ?? $target->purpose->label()).' · '.$target->starts_at->translatedFormat('d M Y H:i'),
            $target instanceof Room => $target->name,
            default => 'Data sudah dihapus',
        };
    }

    private function target(string $type, int $id): Model
    {
        abort_unless(in_array($type, self::TARGETS, true), 404);
        $class = Relation::getMorphedModel($type);
        abort_if($class === null, 404);

        /** @var class-string<Model> $class */
        return $class::query()->findOrFail($id);
    }

    private function validDate(string $value): ?CarbonImmutable
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1 ? (CarbonImmutable::createFromFormat('Y-m-d', $value) ?: null) : null;
    }

    private function actor(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
