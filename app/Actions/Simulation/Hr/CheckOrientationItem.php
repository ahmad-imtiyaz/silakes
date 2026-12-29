<?php

namespace App\Actions\Simulation\Hr;

use App\Enums\OrientationItemCategory;
use App\Enums\SimRole;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimOrientation;
use App\Models\Simulation\SimOrientationItem;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Mencentang (atau membatalkan centang) satu kegiatan orientasi. Kegiatan umum oleh Bagian SDM; kegiatan unit
 * oleh Kepala Unit setelah pendamping ditunjuk (rancangan 19 B). Hanya selama orientasi berjalan.
 */
class CheckOrientationItem
{
    public function __construct(private SimContext $sim) {}

    public function handle(SimOrientationItem $item, bool $done, ?string $note = null): SimOrientationItem
    {
        $this->sim->assertInWorkspace($item);
        $role = $item->category === OrientationItemCategory::General ? SimRole::HrOfficer : SimRole::UnitHead;
        OrientationRules::requireRole($this->sim, $role, 'kegiatan '.mb_strtolower($item->category->label()));

        return DB::transaction(function () use ($item, $done, $note): SimOrientationItem {
            $orientation = SimOrientation::query()->lockForUpdate()->findOrFail($item->sim_orientation_id);
            $item = SimOrientationItem::query()->lockForUpdate()->findOrFail($item->id);
            OrientationRules::requireInProgress($orientation);

            if ($done && $item->category === OrientationItemCategory::Unit && $orientation->mentor_employee_id === null) {
                throw new BusinessRuleException('Tunjuk pendamping orientasi dulu sebelum mencentang kegiatan orientasi unit.');
            }

            if ($done === $item->isDone()) {
                return $item;
            }

            $item->update($done
                ? ['done_at' => now(), 'done_by' => auth()->id(), 'doer_sim_role' => $this->sim->current->role()?->value, 'note' => HrRules::text($note)]
                : ['done_at' => null, 'done_by' => null, 'doer_sim_role' => null, 'note' => null]);

            $this->sim->activity->log($done ? 'orientation_item_done' : 'orientation_item_undone',
                ($done ? 'Mencentang' : 'Membatalkan centang')." kegiatan orientasi {$orientation->orientation_number}: {$item->title}", $orientation, ['item' => $item->position]);

            return $item;
        });
    }
}
