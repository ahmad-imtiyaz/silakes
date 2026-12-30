<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Jenis dokumen terkendali lab (Panduan Lampiran 1 aspek B & E: SK, uraian tugas, pedoman, SOP).
 */
enum ControlledDocumentType: string
{
    use HasOptions;

    case Policy = 'policy';
    case Decree = 'sk';
    case JobDescription = 'job_description';
    case Sop = 'sop';
    case Form = 'form';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Policy => 'Pedoman / kebijakan',
            self::Decree => 'Surat keputusan (SK)',
            self::JobDescription => 'Uraian tugas',
            self::Sop => 'SOP',
            self::Form => 'Formulir',
            self::Other => 'Lainnya',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Policy => 'info',
            self::Decree => 'sky',
            self::JobDescription => 'teal',
            self::Sop => 'success',
            self::Form => 'gray',
            self::Other => 'gray',
        };
    }
}
