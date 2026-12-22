<?php

namespace App\Scenarios;

use App\Models\RubricCriterion;
use App\Models\RubricLevel;
use App\Models\Scenario;

/**
 * Memeriksa kelengkapan tiap langkah wizard skenario. Skenario baru bisa diterbitkan
 * bila kelima langkah wajib lengkap; langkah "Jadwal & Kelompok" boleh menyusul.
 */
final class ScenarioReadiness
{
    /** Kunci langkah wizard => judul (urutan sama dengan mockup deck hal. 8). */
    public const STEPS = [
        'identitas' => 'Identitas',
        'briefing' => 'Briefing',
        'data' => 'Data Kasus',
        'langkah' => 'Langkah Tugas',
        'rubrik' => 'Rubrik',
        'jadwal' => 'Jadwal & Kelompok',
    ];

    /** Langkah yang wajib lengkap sebelum terbit. */
    public const REQUIRED = ['identitas', 'briefing', 'data', 'langkah', 'rubrik'];

    /** @var array<string, list<string>> */
    private array $issues;

    private function __construct(private Scenario $scenario)
    {
        $this->issues = $this->check();
    }

    /**
     * @param  bool  $fresh  muat ulang relasi (false: pakai relasi yang sudah dimuat, untuk daftar)
     */
    public static function for(Scenario $scenario, bool $fresh = true): self
    {
        $relations = ['units', 'cpmks', 'steps', 'roleTemplates', 'rubric.criteria.levels'];

        if ($fresh) {
            $scenario->load($relations)->loadCount('sessions');
        } else {
            $scenario->loadMissing($relations);
            if ($scenario->getAttribute('sessions_count') === null) {
                $scenario->loadCount('sessions');
            }
        }

        return new self($scenario);
    }

    /**
     * @return list<string>
     */
    public function issuesFor(string $step): array
    {
        return $this->issues[$step] ?? [];
    }

    public function isComplete(string $step): bool
    {
        return $this->issuesFor($step) === [];
    }

    public function isPublishable(): bool
    {
        return $this->publishIssues() === [];
    }

    /**
     * Semua kekurangan pada langkah wajib, berurutan sesuai wizard.
     *
     * @return list<string>
     */
    public function publishIssues(): array
    {
        $issues = [];
        foreach (self::REQUIRED as $step) {
            array_push($issues, ...$this->issuesFor($step));
        }

        return $issues;
    }

    public function completedCount(): int
    {
        return count(array_filter(self::REQUIRED, fn (string $step) => $this->isComplete($step)));
    }

    /**
     * @return array<string, list<string>>
     */
    private function check(): array
    {
        $s = $this->scenario;

        return [
            'identitas' => array_values(array_filter([
                blank($s->title) ? 'Judul skenario belum diisi.' : null,
                $s->units->isEmpty() ? 'Pilih minimal satu unit praktik.' : null,
                $s->cpmks->isEmpty() ? 'Tautkan minimal satu CPMK.' : null,
                blank($s->objective) ? 'Tujuan praktik belum diisi.' : null,
            ])),
            'briefing' => blank($s->briefing) ? ['Briefing kasus belum ditulis.'] : [],
            'data' => $s->sim_dataset_id === null ? ['Paket data simulasi belum dipilih.'] : [],
            'langkah' => array_values(array_filter([
                $s->steps->isEmpty() ? 'Tambahkan minimal satu langkah tugas.' : null,
                $s->roleTemplates->isEmpty() ? 'Pilih minimal satu peran simulasi.' : null,
            ])),
            'rubrik' => $this->rubricIssues(),
            'jadwal' => $s->sessions_count === 0 ? ['Belum ada sesi yang dijadwalkan.'] : [],
        ];
    }

    /**
     * @return list<string>
     */
    private function rubricIssues(): array
    {
        $criteria = $this->scenario->rubric?->criteria;

        if ($criteria === null || $criteria->isEmpty()) {
            return ['Rubrik penilaian belum disusun.'];
        }

        $issues = [];
        $total = (int) $criteria->sum('weight');
        if ($total !== 100) {
            $issues[] = "Total bobot rubrik harus 100% (sekarang {$total}%).";
        }

        $incomplete = $criteria->filter(fn (RubricCriterion $criterion) => $criterion->levels->isEmpty()
            || $criterion->levels->contains(fn (RubricLevel $level) => blank($level->descriptor)));
        foreach ($incomplete as $criterion) {
            $issues[] = "Deskriptor skor kriteria \"{$criterion->name}\" belum lengkap.";
        }

        return $issues;
    }
}
