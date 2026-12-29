<?php

namespace App\Actions\Simulation\Hr;

use App\Enums\OrientationStatus;
use App\Enums\SimRole;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimOrientation;
use App\Simulation\SimContext;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Evaluasi akhir orientasi oleh Kepala Unit (rancangan 19 B, tafsiran bawaan 1: tanpa lama minimum):
 * "layak bekerja mandiri" hanya bila semua kegiatan sudah dicentang; atau "perpanjang orientasi" dengan
 * tanggal rencana baru dan catatan wajib.
 */
class CompleteOrientation
{
    public function __construct(private SimContext $sim) {}

    public function complete(SimOrientation $orientation, ?string $note = null): SimOrientation
    {
        OrientationRules::requireRole($this->sim, SimRole::UnitHead, 'evaluasi akhir orientasi');
        $this->sim->assertInWorkspace($orientation);

        return DB::transaction(function () use ($orientation, $note): SimOrientation {
            $orientation = SimOrientation::query()->with(['items', 'employee'])->lockForUpdate()->findOrFail($orientation->id);
            OrientationRules::requireInProgress($orientation);

            $open = $orientation->items->reject->isDone();
            if ($open->isNotEmpty()) {
                throw new BusinessRuleException('Masih ada '.$open->count().' kegiatan orientasi yang belum dicentang: '.$open->pluck('title')->implode('; ').'.');
            }

            $orientation->update([
                'status' => OrientationStatus::Completed,
                'evaluation_note' => HrRules::text($note),
                'completed_by' => auth()->id(),
                'completer_sim_role' => $this->sim->current->role()?->value,
                'completed_at' => now(),
            ]);

            $this->sim->activity->log('orientation_completed', "Menyatakan {$orientation->employee->employee_number} {$orientation->employee->name} layak bekerja mandiri (orientasi {$orientation->orientation_number} selesai)",
                $orientation, ['items' => $orientation->items->count()], $orientation->evaluation_note);

            return $orientation;
        });
    }

    public function extend(SimOrientation $orientation, mixed $plannedEndOn, ?string $note): SimOrientation
    {
        OrientationRules::requireRole($this->sim, SimRole::UnitHead, 'perpanjangan orientasi');
        $this->sim->assertInWorkspace($orientation);
        $date = HrRules::date($plannedEndOn, 'tanggal rencana selesai yang baru');
        $note = HrRules::reason($note, 'perpanjangan orientasi');

        if ($date->lte(CarbonImmutable::today())) {
            throw new BusinessRuleException('Tanggal rencana selesai yang baru harus sesudah hari ini.');
        }

        return DB::transaction(function () use ($orientation, $date, $note): SimOrientation {
            $orientation = SimOrientation::query()->with('employee')->lockForUpdate()->findOrFail($orientation->id);
            OrientationRules::requireInProgress($orientation);

            $previous = $orientation->planned_end_on->toDateString();
            $orientation->update(['planned_end_on' => $date->toDateString(), 'extension_count' => $orientation->extension_count + 1, 'evaluation_note' => $note]);

            $this->sim->activity->log('orientation_extended', "Memperpanjang orientasi {$orientation->orientation_number} ({$orientation->employee->name}) sampai ".$date->translatedFormat('d M Y'),
                $orientation, ['from' => $previous, 'to' => $date->toDateString()], $note);

            return $orientation;
        });
    }
}
