<?php

namespace App\Simulation\Exchange;

/**
 * Hasil pemetaan satu kunjungan: baris-baris pemetaan untuk ditampilkan (per bagian) dan
 * pesan yang akan dikirim ke penerima tiruan (pola FHIR, disederhanakan).
 *
 * @phpstan-type MappingRow array{label: string, source: string, value: ?string, sent: ?string, element: ?string, rule: string, required: bool, missing: bool}
 */
final readonly class VisitMessage
{
    /**
     * @param  array{patient: list<MappingRow>, encounter: list<MappingRow>, conditions: list<MappingRow>}  $sections
     * @param  array<string, mixed>  $message
     */
    public function __construct(public array $sections, public array $message) {}

    /** Jumlah isian wajib yang masih kosong (ditandai di tabel pemetaan). */
    public function missingCount(): int
    {
        $count = 0;
        foreach ($this->sections as $rows) {
            foreach ($rows as $row) {
                $count += $row['missing'] ? 1 : 0;
            }
        }

        return $count;
    }
}
