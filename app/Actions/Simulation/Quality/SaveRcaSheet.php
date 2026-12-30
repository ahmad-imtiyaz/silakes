<?php

namespace App\Actions\Simulation\Quality;

use App\Actions\Simulation\Hr\HrRules;
use App\Enums\RcaStatus;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimRcaSheet;
use App\Simulation\Quality\RcaCauses;
use App\Simulation\SimContext;

/**
 * Menyimpan lembar RCA draf: tim, kronologi (waktu + kejadian), faktor penyebab per kategori + bukti,
 * analisis "mengapa" bertingkat, akar masalah, rekomendasi. Draf boleh belum lengkap; kelengkapan
 * diperiksa saat difinalkan.
 */
class SaveRcaSheet
{
    private const MAX_ROWS = 20;

    public function __construct(private SimContext $sim) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(SimRcaSheet $rca, array $data): SimRcaSheet
    {
        $this->sim->authorize(SimAbility::ReviewIncidents);
        QualityRules::facility();
        $this->sim->assertInWorkspace($rca);

        if ($rca->status !== RcaStatus::Draft) {
            throw new BusinessRuleException("Lembar {$rca->rca_number} sudah final.");
        }

        $timeline = [];
        foreach (array_values((array) ($data['timeline'] ?? [])) as $index => $row) {
            if (HrRules::isBlank($row['time'] ?? null) && HrRules::isBlank($row['event'] ?? null)) {
                continue;
            }
            $time = HrRules::dateTime($row['time'] ?? null, 'waktu kronologi baris '.($index + 1));
            $timeline[] = ['time' => $time->format('Y-m-d H:i'), 'event' => QualityRules::required($row['event'] ?? null, 'kejadian kronologi baris '.($index + 1), 3, 500)];
        }
        usort($timeline, fn (array $a, array $b) => strcmp($a['time'], $b['time']));

        $causes = [];
        foreach (array_values((array) ($data['causes'] ?? [])) as $index => $row) {
            if (HrRules::isBlank($row['description'] ?? null) && HrRules::isBlank($row['evidence'] ?? null)) {
                continue;
            }
            $line = $index + 1;
            $category = (string) ($row['category'] ?? '');
            if (! array_key_exists($category, RcaCauses::CATEGORIES)) {
                throw new BusinessRuleException("Pilih kategori faktor penyebab baris {$line}.");
            }
            $causes[] = [
                'category' => $category,
                'description' => QualityRules::required($row['description'] ?? null, "uraian faktor penyebab baris {$line}", 5, 1000),
                'evidence' => QualityRules::required($row['evidence'] ?? null, "bukti faktor penyebab baris {$line}", 5, 1000),
            ];
        }

        $whys = [];
        foreach ((array) ($data['whys'] ?? []) as $why) {
            $why = HrRules::text($why, 500);
            if ($why !== null) {
                $whys[] = $why;
            }
        }

        if (count($timeline) > self::MAX_ROWS || count($causes) > self::MAX_ROWS || count($whys) > 10) {
            throw new BusinessRuleException('Baris lembar RCA terlalu banyak (kronologi & faktor paling banyak 20, "mengapa" paling banyak 10).');
        }

        $rca->update([
            'team' => HrRules::text($data['team'] ?? null, 1000),
            'timeline' => $timeline,
            'causes' => $causes,
            'whys' => $whys,
            'root_cause' => HrRules::text($data['root_cause'] ?? null, 2000),
            'recommendation' => HrRules::text($data['recommendation'] ?? null, 3000),
        ]);

        $this->sim->activity->log('rca_saved', "Menyimpan lembar {$rca->rca_number}", $rca);

        return $rca;
    }
}
