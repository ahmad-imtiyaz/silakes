<?php

namespace App\Actions\Lab;

use App\Enums\ChecklistType;
use App\Exceptions\BusinessRuleException;
use App\Lab\SessionLogbook;
use App\Models\Booking;
use App\Models\ChecklistRun;
use App\Models\ChecklistTemplate;
use App\Models\PracticumSession;
use App\Models\Room;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Mengisi checklist: kesiapan (sebelum sesi), penutupan (sesudah sesi), atau K3 (per ruang).
 * Butir yang belum terpenuhi wajib diberi catatan. Kondisi awal/akhir di logbook sesi ikut diperbarui.
 */
class RunChecklist
{
    /**
     * @param  array<int, array{ok?: bool, note?: string|null}>  $answers  urut sesuai butir templat
     */
    public function handle(ChecklistTemplate $template, Model $runnable, array $answers, User $by): ChecklistRun
    {
        Gate::forUser($by)->authorize('run', ChecklistRun::class);

        $this->ensureTarget($template->type, $runnable);

        /** @var list<string> $items */
        $items = $template->items;
        $results = [];
        $errors = [];
        foreach ($items as $index => $item) {
            $ok = (bool) ($answers[$index]['ok'] ?? false);
            $note = trim((string) ($answers[$index]['note'] ?? ''));
            if (! $ok && mb_strlen($note) < 3) {
                $errors["answers.{$index}.note"] = 'Butir yang belum terpenuhi wajib diberi catatan.';
            }
            if (mb_strlen($note) > 255) {
                $errors["answers.{$index}.note"] = 'Catatan maksimal 255 huruf.';
            }
            $results[] = ['item' => $item, 'ok' => $ok, 'note' => $note === '' ? null : $note];
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        $run = ChecklistRun::query()->create([
            'checklist_template_id' => $template->id,
            'runnable_type' => $runnable->getMorphClass(),
            'runnable_id' => $runnable->getKey(),
            'run_by' => $by->id,
            'results' => $results,
            'all_ok' => collect($results)->every(fn (array $row) => $row['ok']),
            'run_at' => now(),
        ]);

        if ($runnable instanceof PracticumSession) {
            SessionLogbook::syncConditions($runnable);
        }

        $done = collect($results)->where('ok', true)->count();
        activity('app')->event('checklist_run')->causedBy($by)->performedOn($runnable)
            ->withProperties(['checklist_run_id' => $run->id, 'type' => $template->type->value, 'all_ok' => $run->all_ok])
            ->log("Checklist {$template->type->label()} diisi: {$done}/".count($results).' terpenuhi');

        return $run;
    }

    private function ensureTarget(ChecklistType $type, Model $runnable): void
    {
        if ($type === ChecklistType::K3) {
            if (! $runnable instanceof Room) {
                throw new BusinessRuleException('Checklist K3 diisi per ruang.');
            }

            return;
        }

        if (! $runnable instanceof PracticumSession && ! $runnable instanceof Booking) {
            throw new BusinessRuleException('Checklist kesiapan dan penutupan diisi untuk sesi praktikum atau pemakaian ruang.');
        }

        if ($type === ChecklistType::Closing && $runnable->starts_at->isFuture()) {
            throw new BusinessRuleException('Checklist penutupan baru bisa diisi setelah kegiatan dimulai.');
        }
    }
}
