<?php

namespace App\Simulation\Finance;

/**
 * Satu temuan rekonsiliasi (R-1 sampai R-6) beserta nomor dokumen yang terlibat.
 */
final class ReconciliationFinding
{
    public const TITLES = [
        'R-1' => 'Pembayaran ganda',
        'R-2' => 'Tagihan kosong',
        'R-3' => 'Layanan selesai belum ditagih',
        'R-4' => 'Kelebihan bayar',
        'R-5' => 'Jumlah dibayar tidak cocok',
        'R-6' => 'Kas kasir tidak cocok',
    ];

    /**
     * @param  list<string>  $refs
     */
    public function __construct(
        public readonly string $code,
        public readonly string $message,
        public readonly array $refs = [],
        public readonly float $amount = 0.0,
    ) {}

    public function title(): string
    {
        return self::TITLES[$this->code] ?? $this->code;
    }

    /**
     * @return array{code: string, title: string, message: string, refs: list<string>, amount: float}
     */
    public function toArray(): array
    {
        return ['code' => $this->code, 'title' => $this->title(), 'message' => $this->message, 'refs' => $this->refs, 'amount' => $this->amount];
    }
}
