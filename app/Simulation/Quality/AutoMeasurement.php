<?php

namespace App\Simulation\Quality;

/**
 * Hasil hitung indikator otomatis: pengenal sumber pembilang dan penyebut (jumlahnya = A dan B).
 */
final readonly class AutoMeasurement
{
    /**
     * @param  list<string>  $numeratorRefs
     * @param  list<string>  $denominatorRefs
     */
    public function __construct(
        public array $numeratorRefs,
        public array $denominatorRefs,
        public string $refLabel,
    ) {}

    public function numerator(): int
    {
        return count($this->numeratorRefs);
    }

    public function denominator(): int
    {
        return count($this->denominatorRefs);
    }

    /**
     * @return array{numerator: list<string>, denominator: list<string>, label: string}
     */
    public function refs(): array
    {
        return ['numerator' => $this->numeratorRefs, 'denominator' => $this->denominatorRefs, 'label' => $this->refLabel];
    }

    /**
     * Pengenal penyebut yang tidak masuk pembilang (yang "gagal" memenuhi kriteria), untuk ditelusuri.
     *
     * @return list<string>
     */
    public function failedRefs(): array
    {
        return array_values(array_diff($this->denominatorRefs, $this->numeratorRefs));
    }
}
