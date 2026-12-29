<?php

namespace App\Actions\Simulation\Logistics;

use App\Enums\AssetCondition;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimAsset;
use App\Simulation\SimContext;

/**
 * Petugas Gudang Umum mengubah data aset: nama, nomor seri fiktif, kondisi, catatan. Harga perolehan,
 * tanggal perolehan, umur manfaat, dan nilai sisa tidak diubah karena menentukan penyusutan.
 */
class SaveAsset
{
    public function __construct(private SimContext $sim) {}

    /**
     * @param  array{name: string, serial_number?: ?string, condition: string, notes?: ?string}  $data
     */
    public function handle(SimAsset $asset, array $data): SimAsset
    {
        $this->sim->authorize(SimAbility::ManageAssets);
        $this->sim->assertInWorkspace($asset);

        if ($asset->isDisposed()) {
            throw new BusinessRuleException("Aset {$asset->asset_number} sudah dihapus, jadi datanya tidak bisa diubah.");
        }

        $name = LogisticsRules::text($data['name'] ?? null);
        $serial = LogisticsRules::text($data['serial_number'] ?? null);
        $notes = LogisticsRules::text($data['notes'] ?? null);
        $condition = AssetCondition::tryFrom((string) ($data['condition'] ?? '')) ?? throw new BusinessRuleException('Pilih kondisi aset.');

        if ($name === null || mb_strlen($name) > 150) {
            throw new BusinessRuleException('Nama aset wajib diisi (paling panjang 150 karakter).');
        }

        if ($serial !== null && mb_strlen($serial) > 50) {
            throw new BusinessRuleException('Nomor seri paling panjang 50 karakter.');
        }

        $before = $asset->condition;
        $asset->update(['name' => $name, 'serial_number' => $serial, 'condition' => $condition, 'notes' => $notes]);

        $this->sim->activity->log('asset_updated', "Mengubah data aset {$asset->asset_number} {$asset->name}", $asset, [
            'changes' => array_keys($asset->getChanges()),
            'condition' => $before !== $condition ? ['from' => $before->value, 'to' => $condition->value] : null,
        ]);

        return $asset;
    }
}
