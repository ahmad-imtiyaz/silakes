<?php

namespace App\Livewire\Concerns;

use App\Models\Simulation\SimPayer;
use App\Models\Simulation\SimServiceUnit;
use App\Simulation\Reports\ReportFilters;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Throwable;

/**
 * Saringan U-03 yang sama di dasbor, rekap, dan data sumber, tersimpan di URL agar
 * bisa dibagikan dan dibuka ulang dengan angka yang sama.
 */
trait HasReportFilters
{
    /** Pilihan cepat periode: 7, 30, 90 (hari terakhir), bulan, atau kustom. */
    #[Url(as: 'periode')]
    public string $preset = '30';

    #[Url(as: 'dari')]
    public string $from = '';

    #[Url(as: 'sampai')]
    public string $to = '';

    #[Url(as: 'unit')]
    public string $unit = '';

    #[Url(as: 'penjamin')]
    public string $payer = '';

    public const PRESETS = [
        '7' => '7 hari terakhir',
        '30' => '30 hari terakhir',
        '90' => '90 hari terakhir',
        'bulan' => 'Bulan ini',
        'kustom' => 'Pilih tanggal',
    ];

    protected function initFilters(): void
    {
        if (! array_key_exists($this->preset, self::PRESETS)) {
            $this->preset = '30';
        }

        // Tautan dari halaman lain membawa dari/sampai: anggap periode kustom.
        if ($this->from !== '' && $this->to !== '' && $this->preset !== 'kustom' && $this->presetRange($this->preset) !== [$this->from, $this->to]) {
            $this->preset = 'kustom';
        }

        $this->syncPresetDates();
    }

    public function updatedPreset(): void
    {
        $this->syncPresetDates();
    }

    private function syncPresetDates(): void
    {
        if ($this->preset !== 'kustom') {
            [$this->from, $this->to] = $this->presetRange($this->preset);
        }
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function presetRange(string $preset): array
    {
        $today = CarbonImmutable::today();

        return match ($preset) {
            '7', '90' => [$today->subDays((int) $preset - 1)->toDateString(), $today->toDateString()],
            'bulan' => [$today->startOfMonth()->toDateString(), $today->toDateString()],
            default => [$today->subDays(29)->toDateString(), $today->toDateString()],
        };
    }

    public function filters(): ReportFilters
    {
        $parse = function (string $value, CarbonImmutable $fallback): CarbonImmutable {
            try {
                return $value !== '' ? CarbonImmutable::createFromFormat('Y-m-d', $value)->startOfDay() : $fallback;
            } catch (Throwable) {
                return $fallback;
            }
        };

        $today = CarbonImmutable::today();

        return new ReportFilters(
            $parse($this->from, $today->subDays(29)),
            $parse($this->to, $today),
            ctype_digit($this->unit) ? (int) $this->unit : null,
            ctype_digit($this->payer) ? (int) $this->payer : null,
        );
    }

    /**
     * Parameter URL untuk tautan ke halaman U-03 lain dengan saringan yang sama.
     *
     * @param  array<string, string|int|null>  $extra
     * @return array<string, string|int>
     */
    public function filterParams(array $extra = []): array
    {
        $f = $this->filters();

        return array_filter([
            'dari' => $f->from->toDateString(),
            'sampai' => $f->to->toDateString(),
            'unit' => $f->unitId,
            'penjamin' => $f->payerId,
            ...$extra,
        ], fn ($v) => $v !== null && $v !== '');
    }

    /**
     * @return Collection<int, SimServiceUnit>
     */
    #[Computed]
    public function filterUnits(): Collection
    {
        return SimServiceUnit::query()->whereIn('type', ['outpatient_clinic', 'emergency'])->orderBy('id')->get(['id', 'name']);
    }

    /**
     * @return Collection<int, SimPayer>
     */
    #[Computed]
    public function filterPayers(): Collection
    {
        return SimPayer::query()->orderBy('id')->get(['id', 'name']);
    }
}
