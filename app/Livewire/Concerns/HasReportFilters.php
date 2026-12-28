<?php

namespace App\Livewire\Concerns;

use App\Enums\ImportStatus;
use App\Models\Simulation\SimImport;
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
 *
 * Sumber data (?sumber=): kosong = transaksi aplikasi, berisi id impor U-03 yang sudah final.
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

    #[Url(as: 'sumber')]
    public string $dataSource = '';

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

        // Hanya impor final yang boleh menjadi sumber data.
        if ($this->dataSource !== '' && $this->selectedImport() === null) {
            $this->dataSource = '';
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

    /** Memilih impor sebagai sumber: periode otomatis diisi periode laporan impor itu. */
    public function updatedDataSource(): void
    {
        $import = $this->selectedImport();

        if ($import === null) {
            $this->dataSource = '';
        } else {
            $this->preset = 'kustom';
            $this->from = $import->period_start->toDateString();
            $this->to = $import->period_end->toDateString();
        }

        if (method_exists($this, 'dataSourceChanged')) {
            $this->dataSourceChanged();
        }
    }

    /** Impor final yang sedang dipilih sebagai sumber data. */
    public function selectedImport(): ?SimImport
    {
        return ctype_digit($this->dataSource)
            ? SimImport::query()->where('status', ImportStatus::Final->value)->find((int) $this->dataSource)
            : null;
    }

    /**
     * Impor final yang bisa dipilih sebagai sumber data (terbaru dulu).
     *
     * @return Collection<int, SimImport>
     */
    #[Computed]
    public function sourceImports(): Collection
    {
        return SimImport::query()->where('status', ImportStatus::Final->value)->latest('id')->get(['id', 'import_number', 'original_filename', 'period_start', 'period_end']);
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
            ctype_digit($this->dataSource) ? (int) $this->dataSource : null,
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
            'sumber' => $f->importId,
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
