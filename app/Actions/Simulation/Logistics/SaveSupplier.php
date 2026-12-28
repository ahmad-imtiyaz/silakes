<?php

namespace App\Actions\Simulation\Logistics;

use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimSupplier;
use App\Simulation\SimContext;

/**
 * Petugas Pengadaan menambah atau mengubah data pemasok fiktif.
 */
class SaveSupplier
{
    public function __construct(private SimContext $sim) {}

    /**
     * @param  array{code: string, name: string, contact?: ?string, address?: ?string}  $data
     */
    public function handle(array $data, ?SimSupplier $supplier = null): SimSupplier
    {
        $this->sim->authorize(SimAbility::ManageProcurement);

        if ($supplier !== null) {
            $this->sim->assertInWorkspace($supplier);
        }

        $code = strtoupper(trim($data['code']));
        $name = trim($data['name']);

        if ($code === '' || $name === '') {
            throw new BusinessRuleException('Kode dan nama pemasok wajib diisi.');
        }

        $taken = SimSupplier::withTrashed()->where('code', $code)
            ->when($supplier, fn ($q) => $q->whereKeyNot($supplier?->id))
            ->exists();

        if ($taken) {
            throw new BusinessRuleException("Kode pemasok {$code} sudah dipakai.");
        }

        $values = [
            'code' => $code,
            'name' => $name,
            'contact' => LogisticsRules::text($data['contact'] ?? null),
            'address' => LogisticsRules::text($data['address'] ?? null),
        ];

        if ($supplier === null) {
            $supplier = SimSupplier::query()->create($values);
            $this->sim->activity->log('supplier_created', "Menambah pemasok {$code} {$name}", $supplier);
        } else {
            $supplier->update($values);
            $this->sim->activity->log('supplier_updated', "Mengubah data pemasok {$code} {$name}", $supplier);
        }

        return $supplier;
    }
}
