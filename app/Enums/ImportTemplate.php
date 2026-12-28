<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;
use App\Simulation\Imports\ImportTemplateDefinition;
use App\Simulation\Imports\Templates\VisitImportTemplate;

/**
 * Templat impor U-03. Templat lain (mis. kegiatan program Puskesmas, U-06) ditambahkan di sini
 * tanpa mengubah tabel; definisinya sekaligus menjadi kamus data dan aturan pemeriksaan.
 */
enum ImportTemplate: string
{
    use HasOptions;

    case Visits = 'visits';

    public function label(): string
    {
        return $this->definition()->label();
    }

    public function definition(): ImportTemplateDefinition
    {
        return match ($this) {
            self::Visits => new VisitImportTemplate,
        };
    }
}
