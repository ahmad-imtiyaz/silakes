<?php

namespace App\Actions\Simulation\Puskesmas;

use App\Actions\Simulation\Hr\HrRules;
use App\Enums\NetworkUnitType;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimNetworkUnit;
use App\Models\Simulation\SimRegion;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Pengelola Data mencatat Posyandu dan jejaring lain di tiap desa (dokumen Bu Arum U-06: "Posyandu
 * dan jejaring"). Jejaring yang sudah dipakai tidak dihapus; nonaktifkan saja.
 */
class SaveNetworkUnit
{
    public function __construct(private SimContext $sim) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(array $data, ?SimNetworkUnit $unit = null): SimNetworkUnit
    {
        $this->sim->authorize(SimAbility::ManagePuskesmasProfile);
        PuskesmasRules::facility();
        if ($unit !== null) {
            $this->sim->assertInWorkspace($unit);
        }

        $region = SimRegion::query()->find((int) ($data['sim_region_id'] ?? 0)) ?? throw new BusinessRuleException('Pilih desa tempat jejaring berada.');
        $code = PuskesmasRules::code($data['code'] ?? null, 'jejaring', 'PSY-C1');
        $type = NetworkUnitType::tryFrom((string) ($data['type'] ?? '')) ?? throw new BusinessRuleException('Pilih jenis jejaring.');

        $attributes = [
            'sim_region_id' => $region->id,
            'type' => $type,
            'code' => $code,
            'name' => HrRules::text($data['name'] ?? null, 150) ?? throw new BusinessRuleException('Tulis nama jejaring, mis. Posyandu Mawar 1.'),
            'address' => HrRules::text($data['address'] ?? null, 255),
            'cadre_count' => $type === NetworkUnitType::Posyandu ? PuskesmasRules::count($data['cadre_count'] ?? null, 'Jumlah kader', false, 100) : null,
            'is_active' => filter_var($data['is_active'] ?? true, FILTER_VALIDATE_BOOL),
        ];

        return DB::transaction(function () use ($unit, $attributes, $code, $region): SimNetworkUnit {
            if (SimNetworkUnit::query()->where('code', $code)->when($unit, fn ($q) => $q->whereKeyNot($unit?->id))->exists()) {
                throw new BusinessRuleException("Kode jejaring {$code} sudah dipakai.");
            }

            $created = $unit === null;
            $unit ??= new SimNetworkUnit;
            $unit->fill($attributes)->save();

            $this->sim->activity->log($created ? 'network_unit_created' : 'network_unit_updated', ($created ? 'Menambah' : 'Mengubah')." jejaring {$unit->code} {$unit->name} ({$region->name})", $unit, [
                'type' => $unit->type->value,
                'is_active' => $unit->is_active,
            ]);

            return $unit;
        });
    }
}
