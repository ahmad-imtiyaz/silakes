<?php

namespace App\Simulation\Ledger;

use App\Enums\JournalSourceType;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;

/**
 * Satu dokumen sumber yang bisa dijurnal (tagihan, kuitansi, tagihan pemasok, BKK, PSY, PHA, ...).
 * Kunci "jenis:id" dipakai agar dokumen yang sama tidak dijurnal dua kali.
 */
final readonly class SourceDocument
{
    public function __construct(
        public JournalSourceType $type,
        public int $id,
        public string $number,
        public CarbonImmutable $date,
        public string $description,
        public float $amount,
        public Model $model,
    ) {}

    public function key(): string
    {
        return $this->type->value.':'.$this->id;
    }

    public function period(): string
    {
        return $this->date->format('Y-m');
    }
}
