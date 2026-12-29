<?php

namespace App\Simulation\Ledger;

use App\Enums\AccountingPeriodStatus;
use App\Enums\JournalKind;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimAccountingPeriod;
use App\Models\Simulation\SimJournal;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Bulan-bulan buku sejak saldo awal (rancangan 20, tafsiran bawaan 4 & 8): bulan pertama = bulan saldo awal,
 * bulan tertutup menolak jurnal baru, dan dokumen sumber bertanggal di bulan tertutup dijurnal pada hari
 * pertama bulan terbuka berikutnya dengan tanda terlambat.
 */
final class AccountingPeriods
{
    private bool $openingLoaded = false;

    private ?CarbonImmutable $openingDate = null;

    /** @var list<string>|null */
    private ?array $closed = null;

    /** Tanggal jurnal saldo awal (null = paket tanpa jurnal berpasangan). */
    public function openingDate(): ?CarbonImmutable
    {
        if (! $this->openingLoaded) {
            $date = SimJournal::query()->where('kind', JournalKind::Opening->value)->orderBy('id')->value('journal_date');
            $this->openingDate = $date !== null ? CarbonImmutable::parse($date)->startOfDay() : null;
            $this->openingLoaded = true;
        }

        return $this->openingDate;
    }

    public function isClosed(string $period): bool
    {
        $this->closed ??= SimAccountingPeriod::query()->where('status', AccountingPeriodStatus::Closed->value)->pluck('period')->all();

        return in_array($period, $this->closed, true);
    }

    /**
     * Tanggal jurnal untuk dokumen bertanggal itu: tanggal dokumen, atau hari pertama bulan terbuka berikutnya
     * bila bulannya sudah ditutup.
     *
     * @return array{0: CarbonImmutable, 1: bool} [tanggal jurnal, terlambat]
     */
    public function postingDate(CarbonInterface $documentDate): array
    {
        $date = CarbonImmutable::instance($documentDate)->startOfDay();
        $late = false;

        while ($this->isClosed($date->format('Y-m'))) {
            $date = $date->startOfMonth()->addMonthNoOverflow();
            $late = true;
        }

        return [$date, $late];
    }

    /** Tanggal jurnal umum / jurnal balik harus sejak saldo awal, tidak melewati hari ini, dan di bulan terbuka. */
    public function assertOpenDate(CarbonInterface $date): void
    {
        $date = CarbonImmutable::instance($date)->startOfDay();
        $opening = $this->openingDate();

        if ($opening === null) {
            throw new BusinessRuleException('Paket data ruang ini belum memuat saldo awal jurnal.');
        }

        if ($date->lt($opening)) {
            throw new BusinessRuleException("Tanggal jurnal tidak boleh sebelum tanggal saldo awal ({$opening->translatedFormat('d M Y')}).");
        }

        if ($date->gt(CarbonImmutable::today())) {
            throw new BusinessRuleException('Tanggal jurnal tidak boleh melewati hari ini.');
        }

        if ($this->isClosed($date->format('Y-m'))) {
            throw new BusinessRuleException("Buku {$date->translatedFormat('F Y')} sudah ditutup. Pakai tanggal di bulan yang masih terbuka.");
        }
    }

    /**
     * Bulan sejak saldo awal sampai bulan berjalan, terbaru di depan.
     *
     * @return list<string>
     */
    public function months(): array
    {
        $opening = $this->openingDate();

        if ($opening === null) {
            return [];
        }

        $months = [];
        $current = CarbonImmutable::now()->startOfMonth();

        for ($month = $opening->startOfMonth(); $month->lte($current); $month = $month->addMonthNoOverflow()) {
            array_unshift($months, $month->format('Y-m'));
        }

        return $months;
    }
}
