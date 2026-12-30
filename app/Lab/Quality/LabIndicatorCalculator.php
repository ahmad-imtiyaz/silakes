<?php

namespace App\Lab\Quality;

use App\Enums\ChecklistType;
use App\Enums\ControlledDocumentState;
use App\Enums\ItemCondition;
use App\Enums\LabActionSource;
use App\Enums\LabSurveyStatus;
use App\Enums\MeasurementOutcome;
use App\Enums\SessionStatus;
use App\Models\AcademicTerm;
use App\Models\ChecklistRun;
use App\Models\ControlledDocument;
use App\Models\LabActionPlan;
use App\Models\LabIndicator;
use App\Models\LabSurvey;
use App\Models\MaintenanceLog;
use App\Models\MaintenancePlan;
use App\Models\PracticumSession;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Menghitung tujuh indikator monitoring lab (Panduan Bab 9.1) untuk satu semester dari data harian SILAKES.
 * Aturan tiap indikator: docs/erd/22-mutu-lab.md (tabel *Pencocokan dengan teks acuan*).
 */
final class LabIndicatorCalculator
{
    private CarbonImmutable $start;

    /** Batas akhir hitung: akhir semester, atau hari ini bila semester masih berjalan. */
    private CarbonImmutable $until;

    /** @var Collection<int, PracticumSession>|null */
    private ?Collection $sessions = null;

    public function __construct(private readonly AcademicTerm $term, ?CarbonImmutable $today = null)
    {
        $today ??= CarbonImmutable::now();
        $this->start = CarbonImmutable::parse($term->starts_on->toDateString())->startOfDay();
        $end = CarbonImmutable::parse($term->ends_on->toDateString())->endOfDay();
        $this->until = $end->lt($today) ? $end : $today;
    }

    public function calculate(LabIndicator $indicator): LabIndicatorResult
    {
        $target = (float) $indicator->target_value;

        return match ($indicator->code) {
            'IML-1' => $this->documents($target),
            'IML-2' => $this->equipment($target),
            'IML-3' => $this->readiness($target),
            'IML-4' => $this->schedule($target),
            'IML-5' => $this->maintenance($target),
            'IML-6' => $this->surveys($target),
            'IML-7' => $this->auditActions($target),
            default => new LabIndicatorResult(null, null, null, $target, MeasurementOutcome::NoData, 'Indikator belum punya aturan hitung.'),
        };
    }

    /**
     * @param  Collection<int, LabIndicator>  $indicators
     * @return array<int, LabIndicatorResult> id indikator => hasil
     */
    public function all(Collection $indicators): array
    {
        return $indicators->mapWithKeys(fn (LabIndicator $i) => [$i->id => $this->calculate($i)])->all();
    }

    public function until(): CarbonImmutable
    {
        return $this->until;
    }

    /** IML-1: dokumen pengelolaan wajib yang berlaku ÷ semua dokumen wajib. */
    private function documents(float $target): LabIndicatorResult
    {
        $documents = ControlledDocument::query()->where('is_required', true)->orderBy('code')->get();
        $rows = $documents->map(fn (ControlledDocument $d) => [
            'code' => $d->code,
            'title' => $d->title,
            'revision' => $d->revision,
            'state' => $d->stateOn($this->until)->value,
            'ok' => $d->stateOn($this->until) === ControlledDocumentState::Active,
        ])->values()->all();

        return LabIndicatorResult::ratio(collect($rows)->where('ok', true)->count(), count($rows), $target,
            'Dokumen wajib berstatus berlaku per '.$this->until->translatedFormat('d M Y').' ÷ semua dokumen wajib di daftar kendali.', $rows);
    }

    /** IML-2: pasangan alat × skenario terjadwal yang alatnya layak pakai dan jumlahnya cukup ÷ semua pasangan. */
    private function equipment(float $target): LabIndicatorResult
    {
        $scenarios = $this->sessions()->pluck('scenario')->filter()->unique('id')
            ->each(fn ($s) => $s->loadMissing(['inventoryItems' => fn ($q) => $q->withTrashed(), 'cpmks:id,code']));
        $rows = [];
        foreach ($scenarios as $scenario) {
            foreach ($scenario->inventoryItems as $item) {
                $needed = (int) $item->pivot->quantity_needed;
                $usable = ! $item->trashed() && in_array($item->condition, [ItemCondition::Good, ItemCondition::MinorDamage], true);
                $rows[] = [
                    'item' => $item->code.' '.$item->name,
                    'scenario' => $scenario->title,
                    'cpmk' => $scenario->cpmks->pluck('code')->implode(', '),
                    'needed' => $needed,
                    'quantity' => (int) $item->quantity,
                    'condition' => $item->trashed() ? 'Dihapus' : $item->condition->label(),
                    'ok' => $usable && (int) $item->quantity >= $needed,
                ];
            }
        }
        $warnings = $scenarios->filter(fn ($s) => $s->inventoryItems->isEmpty())
            ->map(fn ($s) => "Skenario \"{$s->title}\" belum mencantumkan alat yang dibutuhkan.")->values()->all();

        return LabIndicatorResult::ratio(collect($rows)->where('ok', true)->count(), count($rows), $target,
            'Pasangan alat × skenario yang dijadwalkan semester ini; sesuai = alat baik/rusak ringan dan jumlahnya ≥ kebutuhan (kondisi alat saat ini).', $rows, $warnings);
    }

    /** IML-3: butir checklist kesiapan terpenuhi ÷ butir diperiksa pada sesi semester ini. */
    private function readiness(float $target): LabIndicatorResult
    {
        $sessions = $this->sessions();
        $runs = ChecklistRun::query()->with('template:id,type')
            ->where('runnable_type', 'practicum_session')->whereIn('runnable_id', $sessions->modelKeys())
            ->whereHas('template', fn ($q) => $q->where('type', ChecklistType::Readiness->value))
            ->orderBy('run_at')->get();
        $ok = 0;
        $total = 0;
        $rows = [];
        foreach ($runs as $run) {
            $items = collect($run->results);
            $done = $items->where('ok', true)->count();
            $ok += $done;
            $total += $items->count();
            $session = $sessions->firstWhere('id', $run->runnable_id);
            $rows[] = [
                'session' => $session?->scenario?->title,
                'date' => $run->run_at->translatedFormat('d M Y H.i'),
                'ok_items' => $done,
                'items' => $items->count(),
                'failed' => $items->where('ok', false)->pluck('item')->values()->all(),
                'ok' => $done === $items->count(),
            ];
        }
        $held = $sessions->filter(fn (PracticumSession $s) => in_array($s->status, [SessionStatus::Running, SessionStatus::Closed, SessionStatus::Evaluated], true));
        $without = $held->reject(fn (PracticumSession $s) => $runs->contains('runnable_id', $s->id))->count();

        return LabIndicatorResult::ratio($ok, $total, $target,
            'Butir checklist kesiapan yang terpenuhi ÷ butir yang diperiksa, dari sesi praktikum semester ini.', $rows,
            $without > 0 ? ["{$without} sesi terlaksana tanpa checklist kesiapan."] : []);
    }

    /** IML-4: sesi yang jadwalnya sudah lewat dan terlaksana (ditutup + logbook di tanggal jadwal) ÷ sesi terjadwal. */
    private function schedule(float $target): LabIndicatorResult
    {
        $due = $this->sessions()->filter(fn (PracticumSession $s) => $s->ends_at->lt($this->until));
        $rows = $due->map(function (PracticumSession $s) {
            $closed = in_array($s->status, [SessionStatus::Closed, SessionStatus::Evaluated], true);
            $log = $s->logbookEntry;
            $onDate = $log !== null && $log->started_at->isSameDay($s->starts_at);

            return [
                'session' => $s->scenario?->title,
                'class' => $s->practicumClass?->name,
                'scheduled' => $s->starts_at->translatedFormat('d M Y H.i'),
                'status' => $s->status->label(),
                'logbook' => $log?->started_at?->translatedFormat('d M Y H.i'),
                'ok' => $closed && $onDate,
            ];
        })->values()->all();

        return LabIndicatorResult::ratio(collect($rows)->where('ok', true)->count(), count($rows), $target,
            'Sesi yang jadwal selesainya sudah lewat; sesuai = sesi ditutup/dinilai dan punya logbook bertanggal sama dengan jadwal.', $rows);
    }

    /** IML-5: jatuh tempo pemeliharaan semester ini yang terlaksana atau punya RTL ÷ semua jatuh tempo. */
    private function maintenance(float $target): LabIndicatorResult
    {
        $from = $this->start->toDateString();
        $to = $this->until->toDateString();
        $logs = MaintenanceLog::query()->with('plan:id,title')->whereNotNull('maintenance_plan_id')
            ->where(fn ($q) => $q->whereBetween('due_on', [$from, $to])->orWhere(fn ($q) => $q->whereNull('due_on')->whereBetween('performed_on', [$from, $to])))
            ->orderBy('performed_on')->get();
        $overdue = MaintenancePlan::query()->where('is_active', true)
            ->where('next_due_on', '>=', $from)->where('next_due_on', '<', min($to, today()->toDateString()))->orderBy('next_due_on')->get();
        $withPlan = $overdue->isEmpty() ? collect() : LabActionPlan::query()->fromSource(LabActionSource::MaintenancePlan, $overdue->modelKeys())->pluck('number', 'source_id');

        $rows = [
            ...$logs->map(fn (MaintenanceLog $l) => [
                'plan' => $l->plan?->title ?? $l->title,
                'due' => ($l->due_on ?? $l->performed_on)->translatedFormat('d M Y'),
                'done' => $l->performed_on->translatedFormat('d M Y'),
                'action' => null,
                'ok' => true,
            ])->all(),
            ...$overdue->map(fn (MaintenancePlan $p) => [
                'plan' => $p->title,
                'due' => $p->next_due_on->translatedFormat('d M Y'),
                'done' => null,
                'action' => $withPlan[$p->id] ?? null,
                'ok' => isset($withPlan[$p->id]),
            ])->all(),
        ];

        return LabIndicatorResult::ratio(collect($rows)->where('ok', true)->count(), count($rows), $target,
            'Jatuh tempo pemeliharaan terencana dalam semester (sampai hari ini); memenuhi = terlaksana, atau belum terlaksana tetapi sudah punya RTL.', $rows);
    }

    /** IML-6: survei kepuasan yang ditutup dengan respons di semester ini (target minimal 1 kali). */
    private function surveys(float $target): LabIndicatorResult
    {
        $surveys = LabSurvey::query()->with('responses')->where('academic_term_id', $this->term->id)->orderBy('id')->get();
        $rows = $surveys->map(function (LabSurvey $s) {
            $results = LabSurveyResults::for($s);

            return [
                'survey' => $s->title,
                'status' => $s->status->label(),
                'responses' => $results['responses'],
                'average' => $results['average'],
                'ok' => $s->status === LabSurveyStatus::Closed && $results['responses'] > 0,
            ];
        })->values()->all();

        return LabIndicatorResult::count(collect($rows)->where('ok', true)->count(), $target,
            'Survei kepuasan pengguna yang sudah ditutup dan punya respons pada semester ini.', $rows,
            $surveys->contains(fn (LabSurvey $s) => $s->status === LabSurveyStatus::Open) ? ['Ada survei yang masih dibuka; tutup survei agar terhitung.'] : []);
    }

    /** IML-7: RTL dari audit kelayakan yang punya PIC dan target waktu ÷ semua RTL dari audit. */
    private function auditActions(float $target): LabIndicatorResult
    {
        $plans = LabActionPlan::query()->with('pic:id,name')->where('academic_term_id', $this->term->id)
            ->where('source_type', LabActionSource::AuditItem->value)->orderBy('number')->get();
        $rows = $plans->map(fn (LabActionPlan $p) => [
            'number' => $p->number,
            'finding' => $p->finding,
            'pic' => $p->pic?->name,
            'due' => $p->due_on?->translatedFormat('d M Y'),
            'status' => $p->status->label(),
            'ok' => $p->hasPicAndTarget(),
        ])->values()->all();

        return LabIndicatorResult::ratio(collect($rows)->where('ok', true)->count(), count($rows), $target,
            'RTL dari temuan audit kelayakan semester ini yang sudah punya PIC dan target waktu ÷ semua RTL dari audit.', $rows, [], MeasurementOutcome::NotApplicable);
    }

    /**
     * @return Collection<int, PracticumSession>
     */
    private function sessions(): Collection
    {
        return $this->sessions ??= PracticumSession::query()
            ->with(['scenario:id,title', 'practicumClass:id,name', 'logbookEntry:id,practicum_session_id,started_at'])
            ->whereBetween('starts_at', [$this->start, CarbonImmutable::parse($this->term->ends_on->toDateString())->endOfDay()])
            ->orderBy('starts_at')->get();
    }
}
