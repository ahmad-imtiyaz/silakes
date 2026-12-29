<?php

namespace App\Simulation\Hr;

use App\Enums\TrainingNeedSource;
use App\Models\Simulation\SimEmployee;
use App\Models\Simulation\SimTraining;
use Carbon\CarbonInterface;

/**
 * Satu kebutuhan pelatihan seorang pegawai (dihitung, tidak disimpan): asal P-1/P-2, kompetensi atau judul
 * pelatihan yang dibutuhkan, alasan, batas waktu (tanggal akhir sertifikat), dan kegiatan pelatihan yang
 * sudah direncanakan untuknya bila ada.
 */
final readonly class TrainingNeed
{
    public function __construct(
        public SimEmployee $employee,
        public TrainingNeedSource $source,
        public string $topic,
        public string $reason,
        public ?CarbonInterface $dueOn = null,
        public ?SimTraining $plannedTraining = null,
    ) {}

    /** Kegiatan pelatihan memenuhi kebutuhan ini bila judul atau nama sertifikatnya memuat topiknya. */
    public function matches(?string $title, ?string $certificateName): bool
    {
        $topic = mb_strtolower($this->topic);

        return str_contains(mb_strtolower((string) $title), $topic) || str_contains(mb_strtolower((string) $certificateName), $topic);
    }
}
