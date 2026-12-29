<?php

namespace App\Simulation\Ledger\Sources;

use App\Enums\JournalSourceType;
use App\Simulation\Ledger\JournalAccounts;
use App\Simulation\Ledger\JournalLineDraft;
use App\Simulation\Ledger\SourceDocument;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Satu jenis dokumen sumber jurnal (rancangan 20 bagian B): daftar dokumennya dan aturan debit/kreditnya.
 */
interface JournalSource
{
    public function type(): JournalSourceType;

    /**
     * Dokumen bertanggal dalam [dari, sampai) — keduanya boleh kosong — urut tanggal, bernilai ≠ 0.
     *
     * @return Collection<int, SourceDocument>
     */
    public function documents(?CarbonImmutable $from, ?CarbonImmutable $to): Collection;

    /**
     * Baris jurnal usulan. Melempar BusinessRuleException bila pemasangan akunnya belum lengkap.
     *
     * @return list<JournalLineDraft>
     */
    public function lines(SourceDocument $document, JournalAccounts $accounts): array;
}
