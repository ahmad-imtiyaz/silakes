<?php

namespace App\Actions\Simulation\Quality;

use App\Enums\SimAbility;
use App\Models\Simulation\SimQualityImport;
use App\Models\Simulation\SimQualityIndicator;
use App\Models\Simulation\SimQualityUnit;
use App\Simulation\Imports\ImportFileReader;
use App\Simulation\Quality\QualityImportFailed;
use App\Simulation\Quality\QualityMasterTemplate;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Tim Mutu mengimpor Master Indikator Mutu (.csv UTF-8 koma / .xlsx, 14 kolom berkas Bu Arum). Lembar
 * "Cara Pakai": sistem perlu mendukung impor master, unit tambahan, operator batas atas, dan rumus indeks.
 *
 * Semua-atau-tidak: bila ada baris salah, tidak ada yang diubah dan daftar kesalahan per baris dikembalikan.
 * Kode yang sudah ada diperbarui (status aktif, penanggung jawab, dan sumber data aplikasi tetap), kode
 * baru ditambahkan dalam keadaan aktif, unit pengelola baru ditambahkan. Periode/faktor indikator yang
 * sudah punya pengukuran tidak bisa diubah lewat impor.
 */
class ImportQualityMaster
{
    private const FIELDS = ['name', 'category', 'target_operator', 'target_value', 'unit_label', 'factor', 'period_type', 'numerator_definition', 'denominator_definition', 'formula_text', 'data_source', 'definition', 'target_reference'];

    public function __construct(private SimContext $sim, private ImportFileReader $reader) {}

    public function handle(string $path, string $extension, string $fileName): SimQualityImport
    {
        $this->sim->authorize(SimAbility::ManageQualityIndicators);
        QualityRules::facility();

        $rows = $this->reader->read($path, $extension, new QualityMasterTemplate);

        $parsed = [];
        $errors = [];
        $seen = [];
        foreach ($rows as $row) {
            $result = QualityMasterTemplate::parse($row['data']);

            foreach ($result['errors'] as $error) {
                $errors[] = ['row' => $row['row'], ...$error];
            }

            if ($result['row'] === null) {
                continue;
            }

            $code = $result['row']['code'];
            if (isset($seen[$code])) {
                $errors[] = ['row' => $row['row'], 'column' => 'Kode', 'message' => "Kode {$code} ganda (sudah ada di baris {$seen[$code]})."];

                continue;
            }

            $seen[$code] = $row['row'];
            $parsed[] = ['line' => $row['row'], ...$result['row']];
        }

        return DB::transaction(function () use ($parsed, $errors, $rows, $fileName): SimQualityImport {
            $existing = SimQualityIndicator::query()->withCount('measurements')->get()->keyBy('code');

            foreach ($parsed as $row) {
                $indicator = $existing[$row['code']] ?? null;
                if ($indicator !== null && $indicator->measurements_count > 0
                    && ($indicator->period_type !== $row['period_type'] || $indicator->factor !== $row['factor'])) {
                    $errors[] = ['row' => $row['line'], 'column' => 'Periode', 'message' => "Indikator {$row['code']} sudah punya pengukuran; periode dan rumus tidak bisa diubah."];
                }
            }

            if ($errors !== []) {
                usort($errors, fn (array $a, array $b) => $a['row'] <=> $b['row']);

                throw new QualityImportFailed($errors);
            }

            $units = SimQualityUnit::query()->get()->keyBy(fn (SimQualityUnit $unit) => mb_strtolower($unit->name));
            $unitPosition = (int) SimQualityUnit::query()->max('position');
            $indicatorPosition = (int) SimQualityIndicator::query()->max('position');
            $addedUnits = [];
            $added = $updated = $unchanged = 0;

            foreach ($parsed as $row) {
                $unit = $units[mb_strtolower($row['unit'])] ?? null;
                if ($unit === null) {
                    $unit = SimQualityUnit::query()->create(['name' => $row['unit'], 'position' => ++$unitPosition]);
                    $units[mb_strtolower($row['unit'])] = $unit;
                    $addedUnits[] = $unit->name;
                }

                $attributes = ['sim_quality_unit_id' => $unit->id, ...array_intersect_key($row, array_flip(self::FIELDS))];
                $indicator = $existing[$row['code']] ?? null;

                if ($indicator === null) {
                    SimQualityIndicator::query()->create([
                        ...$attributes,
                        'code' => $row['code'],
                        'pic_employee_id' => $unit->pic_employee_id,
                        'is_active' => true,
                        'position' => ++$indicatorPosition,
                    ]);
                    $added++;

                    continue;
                }

                $indicator->fill($attributes);
                if ($indicator->isDirty()) {
                    $indicator->save();
                    $updated++;
                } else {
                    $unchanged++;
                }
            }

            $import = SimQualityImport::query()->create([
                'file_name' => mb_substr($fileName, 0, 255),
                'row_count' => count($rows),
                'added_count' => $added,
                'updated_count' => $updated,
                'unchanged_count' => $unchanged,
                'added_units' => $addedUnits === [] ? null : $addedUnits,
                'imported_by' => auth()->id(),
                'importer_sim_role' => $this->sim->current->role()?->value,
            ]);

            $this->sim->activity->log('quality_master_imported', "Mengimpor master indikator mutu {$import->file_name}: {$added} baru, {$updated} diperbarui, {$unchanged} tetap, ".count($addedUnits).' unit baru', $import, [
                'added' => $added,
                'updated' => $updated,
                'unchanged' => $unchanged,
                'added_units' => $addedUnits,
            ]);

            return $import;
        });
    }
}
