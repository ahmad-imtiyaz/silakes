<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Jenis dokumen pegawai (dokumen Bu Arum U-05A: "kontrak, ijazah, sertifikat, STR, SIP, dan izin lainnya").
 */
enum EmployeeDocumentType: string
{
    use HasOptions;

    case Contract = 'contract';
    case Diploma = 'diploma';
    case Certificate = 'certificate';
    case Str = 'str';
    case Sip = 'sip';
    case OtherPermit = 'other_permit';

    public function label(): string
    {
        return match ($this) {
            self::Contract => 'Kontrak kerja',
            self::Diploma => 'Ijazah',
            self::Certificate => 'Sertifikat',
            self::Str => 'STR',
            self::Sip => 'SIP',
            self::OtherPermit => 'Izin lain',
        };
    }
}
