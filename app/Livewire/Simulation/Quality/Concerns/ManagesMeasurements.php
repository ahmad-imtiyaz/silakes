<?php

namespace App\Livewire\Simulation\Quality\Concerns;

use App\Actions\Simulation\Quality\DeleteQualityMeasurement;
use App\Actions\Simulation\Quality\FetchAutoMeasurement;
use App\Actions\Simulation\Quality\RecordQualityMeasurement;
use App\Actions\Simulation\Quality\UnvalidateQualityMeasurement;
use App\Actions\Simulation\Quality\ValidateQualityMeasurement;
use App\Enums\SimAbility;
use App\Models\Simulation\SimQualityIndicator;
use App\Models\Simulation\SimQualityMeasurement;
use App\Models\Simulation\SimQualityUnit;
use App\Simulation\Quality\Achievement;
use App\Simulation\Quality\QualityAccess;
use App\Simulation\Quality\QualityPeriod;
use Flux\Flux;
use Livewire\Attributes\Locked;

/**
 * Tindakan pengukuran indikator yang dipakai di daftar Indikator Mutu dan detail indikator: isi manual
 * (Kepala Unit/Tim Mutu), ambil dari data aplikasi, validasi & buka validasi (Tim Mutu), hapus draf.
 * Modal-modalnya ada di partial livewire.simulation.quality._measurement-modals.
 */
trait ManagesMeasurements
{
    #[Locked]
    public ?int $mIndicatorId = null;

    #[Locked]
    public string $mPeriod = '';

    public string $mUnit = '';

    public string $mNumerator = '';

    public string $mDenominator = '';

    public bool $mComplete = false;

    public string $mNote = '';

    #[Locked]
    public ?int $uMeasurementId = null;

    public string $uReason = '';

    public function openMeasurement(int $indicator, int|string $periodStart, ?int $unit = null): void
    {
        $periodStart = self::periodArg($periodStart);
        if (! QualityAccess::allows(SimAbility::RecordQualityMeasurements)) {
            return;
        }

        $model = SimQualityIndicator::query()->findOrFail($indicator);
        $unitId = $unit ?? self::nextSourceUnit($model, $periodStart);
        $existing = SimQualityMeasurement::query()
            ->where('sim_quality_indicator_id', $model->id)
            ->where('sim_quality_unit_id', $unitId)
            ->whereDate('period_start', $periodStart)
            ->first();

        $this->resetValidation();
        $this->mIndicatorId = $model->id;
        $this->mPeriod = $periodStart;
        $this->mUnit = (string) $unitId;
        $this->mNumerator = $existing?->numerator === null ? '' : self::plain((float) $existing->numerator);
        $this->mDenominator = $existing?->denominator === null ? '' : self::plain((float) $existing->denominator);
        $this->mComplete = (bool) ($existing?->data_complete ?? false);
        $this->mNote = (string) ($existing?->note ?? '');
        Flux::modal('measurement-form')->show();
    }

    public function saveMeasurement(RecordQualityMeasurement $record): void
    {
        $this->validate([
            'mUnit' => ['required', 'integer'],
            'mNumerator' => ['nullable', 'string', 'max:20'],
            'mDenominator' => ['nullable', 'string', 'max:20'],
            'mNote' => ['nullable', 'string', 'max:500'],
        ], attributes: ['mUnit' => 'unit sumber', 'mNumerator' => 'pembilang', 'mDenominator' => 'penyebut', 'mNote' => 'catatan']);

        $indicator = SimQualityIndicator::query()->findOrFail($this->mIndicatorId);
        $saved = $this->attempt(fn () => $record->handle($indicator, [
            'sim_quality_unit_id' => (int) $this->mUnit,
            'period_start' => $this->mPeriod,
            'numerator' => $this->mNumerator,
            'denominator' => $this->mDenominator,
            'data_complete' => $this->mComplete,
            'note' => $this->mNote,
        ]));

        if ($saved instanceof SimQualityMeasurement) {
            Flux::modal('measurement-form')->close();
            Flux::toast("{$indicator->code} {$saved->unit->name}: {$saved->outcome->label()}".($saved->result === null ? '' : ' ('.Achievement::format((float) $saved->result, $indicator->unit_label).')').'. Menunggu validasi Tim Mutu.', heading: 'Pengukuran disimpan', variant: 'success');
        }
    }

    public function fetchAuto(int $indicator, int|string $periodStart, FetchAutoMeasurement $fetch): void
    {
        $periodStart = self::periodArg($periodStart);
        $model = SimQualityIndicator::query()->findOrFail($indicator);
        $saved = $this->attempt(fn () => $fetch->handle($model, $periodStart));

        if ($saved instanceof SimQualityMeasurement) {
            Flux::toast(
                angka((float) $saved->numerator).' dari '.angka((float) $saved->denominator).' → '.$saved->outcome->label().($saved->result === null ? '' : ' ('.Achievement::format((float) $saved->result, $model->unit_label).')').'. Buka detail indikator untuk menelusuri sumbernya.',
                heading: "{$model->code} diambil dari data aplikasi",
                variant: 'success',
            );
        }
    }

    public function validateMeasurement(int $measurement, ValidateQualityMeasurement $validate): void
    {
        $model = SimQualityMeasurement::query()->with(['indicator', 'unit'])->findOrFail($measurement);
        $this->attempt(fn () => $validate->handle($model), "{$model->indicator->code} {$model->unit->name} divalidasi; target dibekukan.");
    }

    public function openUnvalidate(int $measurement): void
    {
        if (! QualityAccess::allows(SimAbility::ManageQualityIndicators)) {
            return;
        }

        $this->resetValidation();
        $this->uMeasurementId = SimQualityMeasurement::query()->findOrFail($measurement)->id;
        $this->uReason = '';
        Flux::modal('measurement-unvalidate')->show();
    }

    public function unvalidateMeasurement(UnvalidateQualityMeasurement $unvalidate): void
    {
        $this->validate(['uReason' => ['required', 'string', 'max:500']], attributes: ['uReason' => 'alasan']);
        $model = SimQualityMeasurement::query()->with(['indicator', 'unit'])->findOrFail($this->uMeasurementId);

        if ($this->attempt(fn () => $unvalidate->handle($model, $this->uReason), "Validasi {$model->indicator->code} {$model->unit->name} dibuka kembali.") !== null) {
            Flux::modal('measurement-unvalidate')->close();
        }
    }

    public function deleteMeasurement(int $measurement, DeleteQualityMeasurement $delete): void
    {
        $model = SimQualityMeasurement::query()->with(['indicator', 'unit'])->findOrFail($measurement);
        $label = "{$model->indicator->code} {$model->unit->name}";
        $this->attempt(function () use ($delete, $model) {
            $delete->handle($model);

            return true;
        }, "Draf pengukuran {$label} dihapus.");
    }

    /**
     * Data modal pengukuran untuk view.
     *
     * @return array<string, mixed>
     */
    protected function measurementFormData(): array
    {
        $indicator = $this->mIndicatorId !== null ? SimQualityIndicator::query()->with('unit')->find($this->mIndicatorId) : null;

        return [
            'formIndicator' => $indicator,
            'formPeriod' => $indicator !== null && $this->mPeriod !== '' ? QualityPeriod::fromStart($indicator->period_type, $this->mPeriod) : null,
            'formUnits' => SimQualityUnit::query()->orderBy('position')->get(['id', 'name']),
            'canRecord' => QualityAccess::allows(SimAbility::RecordQualityMeasurements),
            'canManage' => QualityAccess::allows(SimAbility::ManageQualityIndicators),
        ];
    }

    /**
     * Unit sumber yang dipakai indikator ini (dari riwayat pengukuran). Indikator lintas unit diukur di unit
     * sumber (mis. INM-01 di IGD, Rawat Inap, Rawat Jalan), bukan di unit pengelolanya.
     *
     * @return list<int>
     */
    public static function sourceUnitIds(SimQualityIndicator $indicator): array
    {
        $ids = SimQualityMeasurement::query()->where('sim_quality_indicator_id', $indicator->id)->distinct()->pluck('sim_quality_unit_id')->map(fn ($id) => (int) $id)->all();

        return $ids === [] ? [$indicator->sim_quality_unit_id] : array_values($ids);
    }

    /** Unit sumber pertama yang belum punya pengukuran pada periode itu (bawaan modal isian). */
    private static function nextSourceUnit(SimQualityIndicator $indicator, string $periodStart): int
    {
        $filled = SimQualityMeasurement::query()->where('sim_quality_indicator_id', $indicator->id)->whereDate('period_start', $periodStart)->pluck('sim_quality_unit_id')->map(fn ($id) => (int) $id)->all();
        $sources = self::sourceUnitIds($indicator);
        sort($sources);

        foreach ($sources as $id) {
            if (! in_array($id, $filled, true)) {
                return $id;
            }
        }

        return $indicator->sim_quality_unit_id;
    }

    /** Tanggal awal periode dari tombol: angka Ymd (aman untuk wire:click flux:button) atau Y-m-d. */
    protected static function periodArg(int|string $value): string
    {
        $text = (string) $value;

        return preg_match('/^\d{8}$/', $text) === 1 ? substr($text, 0, 4).'-'.substr($text, 4, 2).'-'.substr($text, 6, 2) : $text;
    }

    private static function plain(float $value): string
    {
        return rtrim(rtrim(number_format($value, 2, ',', ''), '0'), ',');
    }
}
