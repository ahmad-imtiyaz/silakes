<?php

namespace App\Actions\Simulation\Imports;

use App\Enums\SimAbility;
use App\Models\Simulation\SimImport;
use App\Simulation\Imports\ImportChecker;
use App\Simulation\SimContext;

/**
 * Periksa ulang semua baris tanpa mengubah isinya, mis. setelah pasien yang belum ada
 * didaftarkan di U-01 sehingga baris "relasi putus" bisa lolos.
 */
class RecheckImport
{
    public function __construct(private SimContext $sim, private ImportChecker $checker) {}

    public function handle(SimImport $import): SimImport
    {
        $this->sim->authorize(SimAbility::ImportData);
        $this->sim->assertInWorkspace($import);
        $import->ensureEditable();

        $before = $import->statusCounts();
        $this->checker->check($import);
        $after = $import->statusCounts();

        $this->sim->activity->log(
            event: 'import_rechecked',
            description: "Impor {$import->import_number} diperiksa ulang: {$after['rejected']} baris gagal (sebelumnya {$before['rejected']})",
            subject: $import,
            properties: ['before' => $before, 'after' => $after],
        );

        return $import;
    }
}
