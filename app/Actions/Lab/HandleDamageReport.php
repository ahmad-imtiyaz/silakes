<?php

namespace App\Actions\Lab;

use App\Enums\DamageStatus;
use App\Enums\ItemCondition;
use App\Enums\MaintenanceKind;
use App\Exceptions\BusinessRuleException;
use App\Models\DamageReport;
use App\Models\MaintenanceLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Laboran menangani laporan kerusakan: mulai tangani → selesai (mencatat perbaikan di log pemeliharaan
 * dan memperbarui kondisi alat), atau tidak ditindaklanjuti dengan alasan.
 */
class HandleDamageReport
{
    public function start(DamageReport $report, User $by): DamageReport
    {
        Gate::forUser($by)->authorize('handle', $report);

        if ($report->status !== DamageStatus::Reported) {
            throw new BusinessRuleException("Laporan ini sudah berstatus {$report->status->label()}.");
        }

        $report->update(['status' => DamageStatus::InProgress, 'handled_by' => $by->id, 'handled_at' => now()]);
        $this->log($report, $by, 'damage_in_progress', 'Laporan kerusakan mulai ditangani');

        return $report;
    }

    /**
     * @param  array<string, mixed>  $input  note, condition, performer?, cost?
     */
    public function resolve(DamageReport $report, array $input, User $by): DamageReport
    {
        Gate::forUser($by)->authorize('handle', $report);

        /** @var array{note: string, condition: string, performer?: string|null, cost?: int|string|null} $data */
        $data = Validator::make($input, [
            'note' => ['required', 'string', 'min:5', 'max:1000'],
            'condition' => ['required', Rule::enum(ItemCondition::class)],
            'performer' => ['nullable', 'string', 'max:150'],
            'cost' => ['nullable', 'integer', 'min:0', 'max:1000000000'],
        ], [
            'note.min' => 'Tulis tindakan yang dilakukan (minimal 5 huruf), mis. "Kabel daya diganti, komputer menyala normal".',
        ], [
            'note' => 'tindakan perbaikan',
            'condition' => 'kondisi alat sekarang',
            'performer' => 'pelaksana',
            'cost' => 'biaya',
        ])->validate();

        $item = $report->item;
        $condition = ItemCondition::from($data['condition']);

        DB::transaction(function () use ($report, $data, $by, $item, $condition) {
            $report->update([
                'status' => DamageStatus::Resolved,
                'handled_by' => $report->handled_by ?? $by->id,
                'handled_at' => $report->handled_at ?? now(),
                'resolution_note' => trim($data['note']),
                'resolved_at' => now(),
            ]);

            MaintenanceLog::query()->create([
                'inventory_item_id' => $item->id,
                'damage_report_id' => $report->id,
                'kind' => MaintenanceKind::Repair,
                'performed_on' => today(),
                'title' => "Perbaikan {$item->name}",
                'description' => trim($data['note']),
                'performer' => filled($data['performer'] ?? null) ? trim((string) $data['performer']) : $by->name,
                'condition_after' => $condition,
                'cost' => filled($data['cost'] ?? null) ? (int) $data['cost'] : null,
                'recorded_by' => $by->id,
            ]);

            if (! $item->trashed() && $item->condition !== $condition) {
                $before = $item->condition;
                $item->update(['condition' => $condition]);
                activity('app')->event('inventory_updated')->causedBy($by)->performedOn($item)
                    ->withProperties(['changed' => ['condition'], 'condition_before' => $before->value, 'condition_after' => $condition->value])
                    ->log("Kondisi alat {$item->code} diubah: {$before->label()} → {$condition->label()}");
            }
        });

        $this->log($report, $by, 'damage_resolved', 'Laporan kerusakan selesai ditangani');

        return $report;
    }

    public function dismiss(DamageReport $report, string $reason, User $by): DamageReport
    {
        Gate::forUser($by)->authorize('handle', $report);

        $reason = trim($reason);
        if (mb_strlen($reason) < 5) {
            throw ValidationException::withMessages(['reason' => 'Tulis alasannya (minimal 5 huruf), mis. alat berfungsi normal saat diperiksa.']);
        }

        $report->update([
            'status' => DamageStatus::Dismissed,
            'handled_by' => $by->id,
            'handled_at' => $report->handled_at ?? now(),
            'resolution_note' => $reason,
            'resolved_at' => now(),
        ]);
        $this->log($report, $by, 'damage_dismissed', 'Laporan kerusakan tidak ditindaklanjuti');

        return $report;
    }

    private function log(DamageReport $report, User $by, string $event, string $message): void
    {
        activity('app')->event($event)->causedBy($by)->performedOn($report->item)
            ->withProperties(['damage_report_id' => $report->id])
            ->log("{$message}: {$report->item->code} {$report->item->name}");
    }
}
