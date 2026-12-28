<?php

namespace App\Actions\Simulation\Imports;

use App\Enums\ImportStatus;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimImport;
use App\Simulation\Imports\ImportChecker;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Analis memverifikasi impor (dokumen Bu Arum: "Verifikasi 18 baris diterima"). Semua baris
 * diperiksa ulang lebih dulu; impor hanya bisa final bila tidak ada baris gagal. Setelah final,
 * impor terkunci dan bisa dipilih sebagai sumber data di Rekap & Indikator.
 */
class FinalizeImport
{
    public function __construct(private SimContext $sim, private ImportChecker $checker) {}

    public function handle(SimImport $import): SimImport
    {
        $this->sim->authorize(SimAbility::VerifyImport);
        $this->sim->assertInWorkspace($import);
        $import->ensureEditable();

        return DB::transaction(function () use ($import): SimImport {
            $this->checker->check($import);
            $counts = $import->statusCounts();

            if ($counts['rejected'] > 0) {
                throw new BusinessRuleException("Masih ada {$counts['rejected']} baris gagal. Koreksi atau buang baris itu dulu sebelum impor difinalisasi.");
            }

            if ($counts['usable'] === 0) {
                throw new BusinessRuleException('Tidak ada baris yang diterima, jadi impor ini tidak bisa difinalisasi.');
            }

            $import->update([
                'status' => ImportStatus::Final,
                'finalized_by' => auth()->id(),
                'finalized_at' => now(),
            ]);

            $this->sim->activity->log(
                event: 'import_finalized',
                description: "Impor {$import->import_number} difinalisasi: {$counts['usable']} baris dipakai ({$counts['accepted']} diterima, {$counts['corrected']} dikoreksi), {$counts['excluded']} dibuang",
                subject: $import,
                properties: $counts,
            );

            return $import;
        });
    }
}
