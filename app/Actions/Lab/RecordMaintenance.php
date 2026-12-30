<?php

namespace App\Actions\Lab;

use App\Enums\ItemCondition;
use App\Enums\MaintenanceKind;
use App\Models\InventoryItem;
use App\Models\MaintenanceLog;
use App\Models\MaintenancePlan;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Mencatat pelaksanaan pemeliharaan (log pemeliharaan, bukti Bab 7.2). Bila dari rencana berkala,
 * jadwal berikutnya dimajukan: tanggal pelaksanaan + frekuensi. Kondisi alat ikut diperbarui bila diisi.
 */
class RecordMaintenance
{
    /**
     * @param  array<string, mixed>  $input  performedOn, title?, itemId?, kind?, description?, performer?, conditionAfter?, cost?
     */
    public function handle(array $input, ?MaintenancePlan $plan, User $by): MaintenanceLog
    {
        Gate::forUser($by)->authorize('manage', MaintenancePlan::class);

        /** @var array{performedOn: string, title?: string|null, itemId?: int|string|null, kind?: string|null, description?: string|null, performer?: string|null, conditionAfter?: string|null, cost?: int|string|null} $data */
        $data = Validator::make($input, [
            'performedOn' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'title' => [$plan === null ? 'required' : 'nullable', 'string', 'max:150'],
            'itemId' => ['nullable', 'integer', Rule::exists('inventory_items', 'id')->whereNull('deleted_at')],
            'kind' => ['nullable', Rule::enum(MaintenanceKind::class)],
            'description' => ['nullable', 'string', 'max:1000'],
            'performer' => ['nullable', 'string', 'max:150'],
            'conditionAfter' => ['nullable', Rule::enum(ItemCondition::class)],
            'cost' => ['nullable', 'integer', 'min:0', 'max:1000000000'],
        ], [
            'performedOn.before_or_equal' => 'Tanggal pelaksanaan tidak boleh di masa depan.',
        ], [
            'performedOn' => 'tanggal pelaksanaan',
            'title' => 'kegiatan',
            'itemId' => 'alat',
            'description' => 'hasil/catatan',
            'performer' => 'pelaksana',
            'conditionAfter' => 'kondisi sesudah',
            'cost' => 'biaya',
        ])->validate();

        $itemId = $plan !== null ? $plan->inventory_item_id : (filled($data['itemId'] ?? null) ? (int) $data['itemId'] : null);
        $item = $itemId !== null ? InventoryItem::query()->find($itemId) : null;
        $condition = filled($data['conditionAfter'] ?? null) && $item !== null ? ItemCondition::from((string) $data['conditionAfter']) : null;
        $performedOn = CarbonImmutable::createFromFormat('Y-m-d', $data['performedOn'])?->startOfDay() ?? today();

        return DB::transaction(function () use ($data, $plan, $by, $item, $condition, $performedOn) {
            $log = MaintenanceLog::query()->create([
                'maintenance_plan_id' => $plan?->id,
                'inventory_item_id' => $item?->id,
                'kind' => $plan !== null ? MaintenanceKind::Routine : ($data['kind'] ?? MaintenanceKind::Routine->value),
                'performed_on' => $performedOn,
                // Jatuh tempo yang dipenuhi log ini: dasar indikator mutu lab 5 (pemeliharaan terencana).
                'due_on' => $plan?->next_due_on,
                'title' => filled($data['title'] ?? null) ? trim((string) $data['title']) : (string) $plan?->title,
                'description' => filled($data['description'] ?? null) ? trim((string) $data['description']) : null,
                'performer' => filled($data['performer'] ?? null) ? trim((string) $data['performer']) : $by->name,
                'condition_after' => $condition,
                'cost' => filled($data['cost'] ?? null) ? (int) $data['cost'] : null,
                'recorded_by' => $by->id,
            ]);

            if ($plan !== null) {
                $plan->update(['next_due_on' => $performedOn->addMonthsNoOverflow($plan->frequency->months())]);
            }

            if ($item !== null && $condition !== null && $item->condition !== $condition) {
                $before = $item->condition;
                $item->update(['condition' => $condition]);
                activity('app')->event('inventory_updated')->causedBy($by)->performedOn($item)
                    ->withProperties(['changed' => ['condition'], 'condition_before' => $before->value, 'condition_after' => $condition->value])
                    ->log("Kondisi alat {$item->code} diubah: {$before->label()} → {$condition->label()}");
            }

            activity('app')->event('maintenance_recorded')->causedBy($by)->performedOn($item ?? $log)
                ->withProperties(['maintenance_log_id' => $log->id])
                ->log("Pemeliharaan dicatat: {$log->title}");

            return $log;
        });
    }
}
