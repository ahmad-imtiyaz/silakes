<?php

namespace App\Actions\Simulation\Imports;

use App\Enums\ImportRowStatus;
use App\Enums\ImportStatus;
use App\Enums\ImportTemplate;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimFacility;
use App\Models\Simulation\SimImport;
use App\Simulation\Imports\ImportChecker;
use App\Simulation\Imports\ImportFileReader;
use App\Simulation\SimContext;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Operator Data mengunggah berkas ke area pemeriksaan awal (dokumen Bu Arum: "Impor CSV atau
 * Excel ke area pemeriksaan awal"). Setiap baris langsung diperiksa; berkas aslinya tidak disimpan.
 */
class UploadImport
{
    private const INSERT_CHUNK = 200;

    public function __construct(
        private SimContext $sim,
        private ImportFileReader $reader,
        private ImportChecker $checker,
    ) {}

    public function handle(ImportTemplate $template, CarbonInterface $periodStart, CarbonInterface $periodEnd, string $path, string $extension, string $originalName): SimImport
    {
        $this->sim->authorize(SimAbility::ImportData);

        $start = CarbonImmutable::instance($periodStart)->startOfDay();
        $end = CarbonImmutable::instance($periodEnd)->startOfDay();

        if ($end->lessThan($start)) {
            throw new BusinessRuleException('Akhir periode laporan tidak boleh sebelum awal periode.');
        }

        $rows = $this->reader->read($path, $extension, $template->definition());
        $workspace = $this->sim->workspace();

        return DB::transaction(function () use ($template, $start, $end, $originalName, $rows, $workspace): SimImport {
            $import = SimImport::query()->create([
                'sim_facility_id' => SimFacility::query()->orderBy('id')->value('id'),
                'import_number' => $this->sim->numbers->importNumber($workspace),
                'template' => $template,
                'period_start' => $start->toDateString(),
                'period_end' => $end->toDateString(),
                'original_filename' => mb_substr(basename(str_replace('\\', '/', $originalName)), 0, 255),
                'status' => ImportStatus::Review,
                'uploaded_by' => auth()->id(),
                'uploader_sim_role' => $this->sim->current->role()?->value,
            ]);

            $now = now();
            foreach (array_chunk($rows, self::INSERT_CHUNK) as $chunk) {
                DB::table('sim_import_rows')->insert(array_map(fn (array $row) => [
                    'sim_workspace_id' => $workspace->id,
                    'sim_import_id' => $import->id,
                    'row_number' => $row['row'],
                    'original_data' => json_encode($row['data'], JSON_UNESCAPED_UNICODE),
                    'data' => json_encode($row['data'], JSON_UNESCAPED_UNICODE),
                    'status' => ImportRowStatus::Accepted->value,
                    'created_at' => $now,
                    'updated_at' => $now,
                ], $chunk));
            }

            $this->checker->check($import);
            // Simpan kesalahan awal untuk "Daftar kesalahan per baris" (tetap ada walau baris sudah dikoreksi).
            DB::table('sim_import_rows')->where('sim_import_id', $import->id)->whereNotNull('errors')->update(['initial_errors' => DB::raw('errors')]);
            $counts = $import->statusCounts();

            $this->sim->activity->log(
                event: 'import_uploaded',
                description: "Berkas \"{$import->original_filename}\" diimpor sebagai {$import->import_number}: {$counts['total']} baris, {$counts['accepted']} diterima, {$counts['rejected']} gagal",
                subject: $import,
                properties: ['template' => $template->value, 'period' => $import->periodLabel(), ...$counts],
            );

            return $import;
        });
    }
}
