<?php

namespace App\Actions\Simulation\Imports;

use App\Enums\SimAbility;
use App\Models\Simulation\SimImport;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Menghapus impor yang masih di area pemeriksaan awal (mis. salah pilih berkas atau periode).
 * Impor final tidak bisa dihapus karena sudah menjadi sumber data rekap.
 */
class DeleteImport
{
    public function __construct(private SimContext $sim) {}

    public function handle(SimImport $import): void
    {
        $this->sim->authorize(SimAbility::ImportData);
        $this->sim->assertInWorkspace($import);
        $import->ensureEditable();

        DB::transaction(function () use ($import): void {
            $counts = $import->statusCounts();

            $this->sim->activity->log(
                event: 'import_deleted',
                description: "Impor {$import->import_number} (\"{$import->original_filename}\") dihapus sebelum final",
                subject: $import,
                properties: ['import_number' => $import->import_number, 'original_filename' => $import->original_filename, ...$counts],
            );

            $import->rows()->delete();
            $import->delete();
        });
    }
}
