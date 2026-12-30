<?php

namespace App\Actions\Lab\Quality;

use App\Enums\LabActionSource;
use App\Enums\LabActionStatus;
use App\Enums\LabAuditItemStatus;
use App\Enums\LabAuditStatus;
use App\Exceptions\BusinessRuleException;
use App\Lab\Quality\LabQualityNumbers;
use App\Models\LabActionPlan;
use App\Models\LabAudit;
use App\Models\LabAuditItem;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Memfinalkan audit kelayakan: semua butir dinilai + kesimpulan. Setiap butir *Belum* otomatis menjadi baris RTL
 * (deck hal. 15, Bab 9.2 butir 4) tanpa PIC dan target, agar Kepala Lab menetapkannya (indikator 7).
 */
class FinalizeLabAudit
{
    public function handle(LabAudit $audit, ?string $conclusion, User $by): LabAudit
    {
        Gate::forUser($by)->authorize('manage-lab-quality');
        if ($audit->isFinal()) {
            throw new BusinessRuleException('Audit sudah final.');
        }

        $audit->load('items');
        $unrated = $audit->items->whereNull('status')->count();
        if ($unrated > 0) {
            throw new BusinessRuleException("Masih ada {$unrated} butir yang belum dinilai.");
        }
        $conclusion = trim((string) $conclusion);
        if (mb_strlen($conclusion) < 10) {
            throw new BusinessRuleException('Tulis kesimpulan audit (minimal 10 karakter).');
        }

        return DB::transaction(function () use ($audit, $conclusion, $by) {
            $audit->update(['status' => LabAuditStatus::Final, 'conclusion' => $conclusion, 'finalized_at' => now(), 'finalized_by' => $by->id]);

            $created = 0;
            foreach ($audit->items->where('status', LabAuditItemStatus::Nonconforming) as $item) {
                /** @var LabAuditItem $item */
                LabActionPlan::query()->create([
                    'number' => LabQualityNumbers::next(LabActionPlan::class, 'RTL-'),
                    'academic_term_id' => $audit->academic_term_id,
                    'source_type' => LabActionSource::AuditItem,
                    'source_id' => $item->id,
                    'source_label' => "{$audit->number} · {$item->aspect}{$item->position} {$item->item_text}",
                    'finding' => $item->item_text.': '.$item->evidence,
                    'risk' => $item->risk,
                    'corrective_action' => $item->recommendation,
                    'status' => LabActionStatus::Open,
                    'created_by' => $by->id,
                ]);
                $created++;
            }

            activity('app')->event('lab_audit_finalized')->causedBy($by)->performedOn($audit)
                ->withProperties(['tally' => $audit->tally(), 'action_plans' => $created])
                ->log("Audit kelayakan {$audit->number} difinalkan; {$created} temuan menjadi RTL");

            return $audit;
        });
    }
}
