<?php

namespace App\Actions\Simulation\Finance;

use App\Enums\CostCenterType;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimCostCenter;
use App\Models\Simulation\SimServiceUnit;
use App\Simulation\SimContext;

/**
 * Bagian Keuangan menambah atau mengubah pusat biaya (dokumen Bu Arum: "unit atau pusat biaya").
 */
class SaveCostCenter
{
    public function __construct(private SimContext $sim) {}

    /**
     * @param  array{code: string, name: string, type: string, sim_service_unit_id?: int|string|null, is_active?: bool}  $data
     */
    public function handle(array $data, ?SimCostCenter $center = null): SimCostCenter
    {
        $this->sim->authorize(SimAbility::ManageFinanceSetup);

        if ($center !== null) {
            $this->sim->assertInWorkspace($center);
        }

        $code = strtoupper(trim($data['code']));
        $name = trim($data['name']);
        $type = CostCenterType::tryFrom($data['type']) ?? throw new BusinessRuleException('Pilih jenis pusat biaya.');

        if ($code === '' || $name === '') {
            throw new BusinessRuleException('Kode dan nama pusat biaya wajib diisi.');
        }

        $taken = SimCostCenter::withTrashed()->where('code', $code)
            ->when($center, fn ($q) => $q->whereKeyNot($center?->id))
            ->exists();

        if ($taken) {
            throw new BusinessRuleException("Kode pusat biaya {$code} sudah dipakai.");
        }

        $unitId = null;
        if (! empty($data['sim_service_unit_id'])) {
            $unit = SimServiceUnit::query()->findOrFail((int) $data['sim_service_unit_id']);
            $unitId = $unit->id;
        }

        $values = [
            'code' => $code,
            'name' => $name,
            'type' => $type,
            'sim_service_unit_id' => $unitId,
            'is_active' => (bool) ($data['is_active'] ?? true),
        ];

        if ($center === null) {
            $center = SimCostCenter::query()->create($values);
            $this->sim->activity->log('cost_center_created', "Menambah pusat biaya {$code} {$name}", $center);
        } else {
            $center->update($values);
            $this->sim->activity->log('cost_center_updated', "Mengubah pusat biaya {$code} {$name}", $center);
        }

        return $center;
    }
}
