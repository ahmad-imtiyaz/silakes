<?php

namespace App\Simulation\Finance;

use App\Models\Simulation\SimSupplierInvoice;

/**
 * Hasil pencocokan tiga arah satu tagihan pemasok: pesanan × penerimaan × tagihan (C-1 sampai C-3).
 */
final readonly class InvoiceMatch
{
    /**
     * @param  list<InvoiceMatchLine>  $lines
     */
    public function __construct(
        public SimSupplierInvoice $invoice,
        public bool $supplierOk,
        public array $lines,
    ) {}

    public function isMatched(): bool
    {
        if (! $this->supplierOk || $this->lines === []) {
            return false;
        }

        foreach ($this->lines as $line) {
            if (! $line->isMatched()) {
                return false;
            }
        }

        return true;
    }

    /**
     * Semua masalah dalam kalimat, untuk pesan dan tampilan.
     *
     * @return list<string>
     */
    public function problems(): array
    {
        $problems = $this->supplierOk ? [] : ['C-3 Pemasok: pemasok tagihan berbeda dengan pemasok pesanan.'];

        foreach ($this->lines as $line) {
            array_push($problems, ...$line->problems);
        }

        return $problems;
    }
}
