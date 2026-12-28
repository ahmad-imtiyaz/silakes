<?php

namespace App\Actions\Simulation\Hr;

use App\Enums\SimAbility;
use App\Enums\WorkloadActivityKind;
use App\Enums\WorkloadAnalysisStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimServiceUnit;
use App\Models\Simulation\SimWorkloadActivity;
use App\Models\Simulation\SimWorkloadAnalysis;
use App\Simulation\Hr\HrSettings;
use App\Simulation\Hr\WorkloadCalculator;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Bagian SDM menyusun lembar analisis beban kerja satu profesi di satu unit (dokumen Bu Arum U-05A:
 * "Masukkan kegiatan, volume, norma waktu, waktu kerja efektif, dan unsur penunjang sesuai metode
 * latihan"). Isian dihitung dulu dengan WorkloadCalculator agar lembar yang tidak bisa dihitung ditolak.
 */
class SaveWorkloadAnalysis
{
    private const MAX_ACTIVITIES = 40;

    public function __construct(private SimContext $sim, private WorkloadCalculator $calculator) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(array $data, ?SimWorkloadAnalysis $analysis = null): SimWorkloadAnalysis
    {
        $this->sim->authorize(SimAbility::ManageWorkload);
        if ($analysis !== null) {
            $this->sim->assertInWorkspace($analysis);
        }

        $unit = SimServiceUnit::query()->find((int) ($data['sim_service_unit_id'] ?? 0)) ?? throw new BusinessRuleException('Pilih unit yang dianalisis.');
        $profession = HrRules::text($data['profession'] ?? null, 60) ?? throw new BusinessRuleException('Pilih profesi (jenis tenaga) yang dihitung.');

        if (! HrSettings::for($this->sim->workspace())->hasProfession($profession)) {
            throw new BusinessRuleException("Profesi \"{$profession}\" tidak ada di daftar profesi paket data.");
        }

        $assumptions = [
            'working_days' => (int) HrRules::number($data['working_days'] ?? null, 'Hari kerja setahun', 1, 366),
            'annual_leave_days' => (int) HrRules::number($data['annual_leave_days'] ?? null, 'Hari cuti tahunan', 0, 366),
            'holiday_days' => (int) HrRules::number($data['holiday_days'] ?? null, 'Hari libur nasional', 0, 366),
            'training_days' => (int) HrRules::number($data['training_days'] ?? null, 'Hari pendidikan/pelatihan', 0, 366),
            'other_absence_days' => (int) HrRules::number($data['other_absence_days'] ?? null, 'Hari ketidakhadiran lain', 0, 366),
            'effective_hours_per_day' => round(HrRules::number($data['effective_hours_per_day'] ?? null, 'Jam kerja efektif per hari', 0.5, 24), 2),
        ];

        $activities = $this->activities(array_values((array) ($data['activities'] ?? [])));
        $this->calculator->calculate($assumptions, $activities);

        $proposed = HrRules::isBlank($data['proposed_change'] ?? null)
            ? null
            : (int) HrRules::number($data['proposed_change'], 'Usulan tenaga', -99, 99);

        $attributes = $assumptions + [
            'sim_service_unit_id' => $unit->id,
            'profession' => $profession,
            'year' => (int) HrRules::number($data['year'] ?? now()->year, 'Tahun analisis', 2000, 2100),
            'proposed_change' => $proposed,
            'proposal_note' => HrRules::text($data['proposal_note'] ?? null, 2000),
            'notes' => HrRules::text($data['notes'] ?? null, 2000),
        ];

        return DB::transaction(function () use ($analysis, $attributes, $activities, $unit): SimWorkloadAnalysis {
            $isNew = $analysis === null;

            if ($analysis === null) {
                $analysis = SimWorkloadAnalysis::query()->create($attributes + [
                    'analysis_number' => $this->sim->numbers->hrNumber($this->sim->workspace(), 'ABK'),
                    'status' => WorkloadAnalysisStatus::Draft,
                    'prepared_by' => auth()->id(),
                    'preparer_sim_role' => $this->sim->current->role()?->value,
                ]);
            } else {
                $analysis = SimWorkloadAnalysis::query()->lockForUpdate()->findOrFail($analysis->id);

                if (! $analysis->isDraft()) {
                    throw new BusinessRuleException("Lembar ABK {$analysis->analysis_number} sudah final dan tidak bisa diubah.");
                }

                $analysis->update($attributes);
                $analysis->activities()->delete();
            }

            foreach ($activities as $activity) {
                SimWorkloadActivity::query()->create($activity + ['sim_workload_analysis_id' => $analysis->id]);
            }

            $this->sim->activity->log($isNew ? 'workload_created' : 'workload_updated',
                ($isNew ? 'Menyusun' : 'Mengubah')." lembar ABK {$analysis->analysis_number} {$analysis->profession} {$unit->name}", $analysis, [
                    'year' => $analysis->year,
                    'activities' => count($activities),
                ]);

            return $analysis->refresh();
        });
    }

    public function delete(SimWorkloadAnalysis $analysis): void
    {
        $this->sim->authorize(SimAbility::ManageWorkload);
        $this->sim->assertInWorkspace($analysis);

        DB::transaction(function () use ($analysis): void {
            $analysis = SimWorkloadAnalysis::query()->lockForUpdate()->findOrFail($analysis->id);

            if (! $analysis->isDraft()) {
                throw new BusinessRuleException("Lembar ABK {$analysis->analysis_number} sudah final dan tidak bisa dihapus.");
            }

            $this->sim->activity->log('workload_deleted', "Menghapus draf lembar ABK {$analysis->analysis_number}", $analysis);
            $analysis->activities()->delete();
            $analysis->delete();
        });
    }

    /**
     * @param  list<mixed>  $rows
     * @return list<array{kind: WorkloadActivityKind, name: string, volume: float, output_unit: ?string, minutes_per_unit: float}>
     */
    private function activities(array $rows): array
    {
        if (count($rows) > self::MAX_ACTIVITIES) {
            throw new BusinessRuleException('Lembar ABK paling banyak '.self::MAX_ACTIVITIES.' baris kegiatan.');
        }

        $activities = [];
        foreach ($rows as $index => $row) {
            $row = (array) $row;
            $no = $index + 1;
            $kind = WorkloadActivityKind::tryFrom((string) ($row['kind'] ?? '')) ?? throw new BusinessRuleException("Baris {$no}: pilih jenis (kegiatan pokok atau tugas penunjang).");
            $name = HrRules::text($row['name'] ?? null, 255) ?? throw new BusinessRuleException("Baris {$no}: tulis nama kegiatan.");
            $label = $kind === WorkloadActivityKind::Main ? 'volume setahun' : 'frekuensi setahun';

            $activities[] = [
                'kind' => $kind,
                'name' => $name,
                'volume' => round(HrRules::number($row['volume'] ?? null, "Baris {$no}: {$label}", 0.01, 10_000_000), 2),
                'output_unit' => HrRules::text($row['output_unit'] ?? null, 40),
                'minutes_per_unit' => round(HrRules::number($row['minutes_per_unit'] ?? null, "Baris {$no}: norma waktu (menit)", 0.01, 100_000), 2),
            ];
        }

        return $activities;
    }
}
