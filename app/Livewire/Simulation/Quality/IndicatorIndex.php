<?php

namespace App\Livewire\Simulation\Quality;

use App\Actions\Simulation\Quality\ImportQualityMaster;
use App\Actions\Simulation\Quality\SaveQualityIndicator;
use App\Actions\Simulation\Quality\SetQualityIndicatorActive;
use App\Enums\MeasurementOutcome;
use App\Enums\QualityCategory;
use App\Enums\QualityPeriodType;
use App\Enums\SimAbility;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Livewire\Simulation\Quality\Concerns\ManagesMeasurements;
use App\Models\Simulation\SimEmployee;
use App\Models\Simulation\SimQualityImport;
use App\Models\Simulation\SimQualityIndicator;
use App\Models\Simulation\SimQualityMeasurement;
use App\Models\Simulation\SimQualityUnit;
use App\Models\SimWorkspace;
use App\Simulation\Imports\ImportFileReader;
use App\Simulation\Quality\AutoIndicatorSources;
use App\Simulation\Quality\IndicatorRekap;
use App\Simulation\Quality\QualityAccess;
use App\Simulation\Quality\QualityDashboard;
use App\Simulation\Quality\QualityImportFailed;
use App\Simulation\Quality\QualityPeriod;
use App\Simulation\Quality\QualityReports;
use Carbon\CarbonImmutable;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

/**
 * U-04 "Indikator Mutu" (kiriman Bu Arum 30 Des 2026: "Mendefinisikan indikator, target, pengukuran, dan
 * analisis tren capaian mutu"). Tab Pengukuran (isi/ambil/validasi per periode), Kamus indikator (master
 * 75 indikator, aktif/nonaktif, ubah oleh Tim Mutu), dan Impor master (format berkas Bu Arum).
 */
class IndicatorIndex extends Component
{
    use InteractsWithSimulation;
    use ManagesMeasurements;
    use WithFileUploads;
    use WithPagination;

    public const MEASURE_FILTERS = ['' => 'Semua indikator aktif', 'perlu-diisi' => 'Belum diisi / diambil', 'menunggu' => 'Menunggu validasi', 'tervalidasi' => 'Sudah divalidasi'];

    #[Url(as: 'tab')]
    public string $tab = 'pengukuran';

    #[Url(as: 'bulan')]
    public string $month = '';

    #[Url(as: 'semester')]
    public string $semester = '';

    #[Url(as: 'unit')]
    public string $unit = '';

    #[Url(as: 'status')]
    public string $status = '';

    #[Url(as: 'cari')]
    public string $search = '';

    #[Url(as: 'aktif')]
    public string $active = 'aktif';

    #[Url(as: 'kategori')]
    public string $category = '';

    /** @var TemporaryUploadedFile|null */
    public $file = null;

    /** @var list<array{row: int, column: string, message: string}> */
    public array $importErrors = [];

    #[Locked]
    public ?int $editId = null;

    /** @var array<string, string> */
    public array $form = [];

    public string $formUnit = '';

    public string $formPic = '';

    public bool $formActive = true;

    public function mount(SimWorkspace $workspace): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
        QualityAccess::ensure();
        $this->month = $this->monthPeriod()->start->format('Y-m');
        $this->semester = $this->semesterPeriod()->key();
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['unit', 'status', 'search', 'active', 'category'], true)) {
            $this->resetPage();
        }
    }

    public function monthPeriod(): QualityPeriod
    {
        $parsed = preg_match('/^\d{4}-\d{2}$/', $this->month) === 1 ? CarbonImmutable::createFromFormat('Y-m-d', $this->month.'-01') : null;

        return $parsed !== null && ! QualityPeriod::containing(QualityPeriodType::Monthly, $parsed)->isFuture()
            ? QualityPeriod::containing(QualityPeriodType::Monthly, $parsed)
            : QualityDashboard::lastFinished(QualityPeriodType::Monthly);
    }

    public function semesterPeriod(): QualityPeriod
    {
        $parsed = preg_match('/^\d{4}-\d{2}-01$/', $this->semester) === 1 ? CarbonImmutable::parse($this->semester) : null;

        return $parsed !== null && ! QualityPeriod::containing(QualityPeriodType::Semester, $parsed)->isFuture()
            ? QualityPeriod::containing(QualityPeriodType::Semester, $parsed)
            : QualityDashboard::lastFinished(QualityPeriodType::Semester);
    }

    // ---- Kamus indikator (Tim Mutu) ----

    public function openIndicator(?int $indicator = null): void
    {
        if (! QualityAccess::allows(SimAbility::ManageQualityIndicators)) {
            return;
        }

        $model = $indicator !== null ? SimQualityIndicator::query()->findOrFail($indicator) : null;
        $this->resetValidation();
        $this->editId = $model?->id;
        $this->form = [
            'code' => (string) $model?->code,
            'name' => (string) $model?->name,
            'category' => $model?->category->masterText() ?? 'Internal simulasi',
            'operator' => $model?->target_operator->symbol() ?? '≥',
            'target' => $model !== null ? rtrim(rtrim(number_format((float) $model->target_value, 2, '.', ''), '0'), '.') : '',
            'unit_label' => $model?->unit_label ?? '%',
            'period' => ($model?->period_type ?? QualityPeriodType::Monthly) === QualityPeriodType::Semester ? 'Semesteran' : 'Bulanan',
            'numerator' => (string) $model?->numerator_definition,
            'denominator' => (string) $model?->denominator_definition,
            'formula' => $model?->formula_text ?? '(A ÷ B) × 100',
            'data_source' => (string) $model?->data_source,
            'definition' => (string) $model?->definition,
            'reference' => (string) $model?->target_reference,
        ];
        $this->formUnit = (string) ($model?->sim_quality_unit_id ?? '');
        $this->formPic = (string) ($model?->pic_employee_id ?? '');
        $this->formActive = $model?->is_active ?? true;
        Flux::modal('indicator-form')->show();
    }

    public function saveIndicator(SaveQualityIndicator $save): void
    {
        $this->validate([
            'formUnit' => ['required', 'integer'],
            'form.name' => ['required', 'string', 'max:255'],
            'form.target' => ['required', 'string', 'max:10'],
            'form.numerator' => ['required', 'string', 'max:1000'],
            'form.denominator' => ['required', 'string', 'max:1000'],
        ], attributes: ['formUnit' => 'unit pengelola', 'form.name' => 'nama indikator', 'form.target' => 'nilai target', 'form.numerator' => 'data A', 'form.denominator' => 'data B']);

        $existing = $this->editId !== null ? SimQualityIndicator::query()->findOrFail($this->editId) : null;
        $saved = $this->attempt(fn () => $save->handle([
            ...$this->form,
            'sim_quality_unit_id' => (int) $this->formUnit,
            'pic_employee_id' => $this->formPic === '' ? null : (int) $this->formPic,
            'is_active' => $this->formActive,
        ], $existing));

        if ($saved instanceof SimQualityIndicator) {
            Flux::modal('indicator-form')->close();
            Flux::toast("{$saved->code} {$saved->name} · target {$saved->targetText()}", heading: $existing === null ? 'Indikator ditambahkan' : 'Kamus indikator diperbarui', variant: 'success');
        }
    }

    public function toggleActive(int $indicator, SetQualityIndicatorActive $set): void
    {
        $model = SimQualityIndicator::query()->findOrFail($indicator);
        $this->attempt(fn () => $set->handle($model, ! $model->is_active), $model->is_active ? "{$model->code} dinonaktifkan." : "{$model->code} diaktifkan; kini ikut diukur dan tampil di Dashboard Mutu.");
    }

    // ---- Impor master (Tim Mutu) ----

    public function openImport(): void
    {
        $this->resetValidation();
        $this->reset('file', 'importErrors');
        Flux::modal('master-import')->show();
    }

    public function submitImport(ImportQualityMaster $import): void
    {
        $this->validate([
            'file' => ['required', 'file', 'extensions:xlsx,csv', 'max:'.ImportFileReader::MAX_KILOBYTES],
        ], [
            'file.required' => 'Pilih berkas master indikator.',
            'file.extensions' => 'Berkas harus berformat .xlsx atau .csv.',
            'file.max' => 'Ukuran berkas maksimal 2 MB.',
        ], ['file' => 'berkas']);

        if (! $this->file instanceof TemporaryUploadedFile) {
            return;
        }

        $this->importErrors = [];

        $path = (string) $this->file->getRealPath();
        $extension = mb_strtolower($this->file->getClientOriginalExtension());
        $name = $this->file->getClientOriginalName();
        $result = $this->attempt(function () use ($import, $path, $extension, $name) {
            try {
                return $import->handle($path, $extension, $name);
            } catch (QualityImportFailed $e) {
                $this->importErrors = array_slice($e->errors, 0, 100);
                Flux::toast($e->getMessage(), heading: 'Impor dibatalkan, tidak ada yang berubah', variant: 'danger');

                return null;
            }
        });

        if ($result instanceof SimQualityImport) {
            Flux::modal('master-import')->close();
            $this->tab = 'impor';
            Flux::toast("{$result->row_count} baris: {$result->added_count} baru, {$result->updated_count} diperbarui, {$result->unchanged_count} tetap.", heading: 'Master indikator diimpor', variant: 'success');
        }
    }

    /**
     * Baris tab Pengukuran: indikator aktif + pengukuran periode yang sedang dilihat.
     *
     * @return Collection<int, array{indicator: SimQualityIndicator, period: QualityPeriod, measurements: Collection<int, SimQualityMeasurement>, rekap: IndicatorRekap, missingUnits: list<string>}>
     */
    private function measurementRows(QualityPeriod $month, QualityPeriod $semester): Collection
    {
        $indicators = SimQualityIndicator::query()
            ->with(['unit', 'pic', 'measurements' => fn ($q) => $q->where(fn ($w) => $w->whereDate('period_start', $month->key())->orWhereDate('period_start', $semester->key()))->with('unit')])
            ->where('is_active', true)
            ->when($this->unit !== '', fn ($q) => $q->where(fn ($w) => $w->where('sim_quality_unit_id', (int) $this->unit)
                ->orWhereHas('measurements', fn ($m) => $m->where('sim_quality_unit_id', (int) $this->unit))))
            ->when(trim($this->search) !== '', fn ($q) => $q->where(fn ($w) => $w->where('code', 'like', '%'.trim($this->search).'%')->orWhere('name', 'like', '%'.trim($this->search).'%')))
            ->orderBy('position')->orderBy('code')
            ->get();

        // Unit sumber per indikator (dari riwayat): indikator lintas unit tidak diukur di unit pengelolanya.
        $sources = SimQualityMeasurement::query()->whereIn('sim_quality_indicator_id', $indicators->pluck('id'))
            ->select('sim_quality_indicator_id', 'sim_quality_unit_id')->distinct()->toBase()->get()
            ->groupBy('sim_quality_indicator_id')->map(fn ($rows) => $rows->pluck('sim_quality_unit_id')->map(fn ($id) => (int) $id)->all());

        return $indicators->map(function (SimQualityIndicator $indicator) use ($month, $semester, $sources) {
            $period = $indicator->period_type === QualityPeriodType::Semester ? $semester : $month;
            $measurements = $indicator->measurements->filter(fn (SimQualityMeasurement $m) => $m->period_start->toDateString() === $period->key())
                ->sortBy(fn (SimQualityMeasurement $m) => ($m->sim_quality_unit_id === $indicator->sim_quality_unit_id ? '0' : '1').$m->unit->name)->values();

            return [
                'indicator' => $indicator,
                'period' => $period,
                'measurements' => $measurements,
                'rekap' => IndicatorRekap::from($indicator, $measurements),
                'missingUnits' => SimQualityUnit::query()->whereKey(array_diff($sources->get($indicator->id, [$indicator->sim_quality_unit_id]), $measurements->pluck('sim_quality_unit_id')->all()))->orderBy('position')->pluck('name')->all(),
            ];
        })->filter(fn (array $row) => match ($this->status) {
            'perlu-diisi' => $row['measurements']->isEmpty() || $row['measurements']->contains(fn (SimQualityMeasurement $m) => $m->outcome === MeasurementOutcome::NoData),
            'menunggu' => $row['measurements']->contains(fn (SimQualityMeasurement $m) => ! $m->isValidated()),
            'tervalidasi' => $row['measurements']->isNotEmpty() && $row['measurements']->every(fn (SimQualityMeasurement $m) => $m->isValidated()),
            default => true,
        })->values();
    }

    public function render(): View
    {
        $month = $this->monthPeriod();
        $semester = $this->semesterPeriod();
        $currentMonth = QualityPeriod::containing(QualityPeriodType::Monthly, CarbonImmutable::now());
        $currentSemester = QualityPeriod::containing(QualityPeriodType::Semester, CarbonImmutable::now());
        $category = QualityCategory::tryFrom($this->category);

        $dictionary = $this->tab === 'kamus'
            ? SimQualityIndicator::query()->with(['unit', 'pic'])->withCount('measurements')
                ->when($this->active === 'aktif', fn ($q) => $q->where('is_active', true))
                ->when($this->active === 'nonaktif', fn ($q) => $q->where('is_active', false))
                ->when($this->unit !== '', fn ($q) => $q->where('sim_quality_unit_id', (int) $this->unit))
                ->when($category, fn ($q, QualityCategory $c) => $q->where('category', $c->value))
                ->when(trim($this->search) !== '', fn ($q) => $q->where(fn ($w) => $w->where('code', 'like', '%'.trim($this->search).'%')->orWhere('name', 'like', '%'.trim($this->search).'%')))
                ->orderBy('position')->orderBy('code')
                ->paginate(25)
            : null;

        return $this->simView('livewire.simulation.quality.indicator-index', 'Indikator Mutu', [
            'monthPeriod' => $month,
            'semesterPeriod' => $semester,
            'monthOptions' => array_reverse($currentMonth->trail(8)),
            'semesterOptions' => array_reverse($currentSemester->trail(4)),
            'rows' => $this->tab === 'pengukuran' ? $this->measurementRows($month, $semester) : collect(),
            'dictionary' => $dictionary,
            'imports' => $this->tab === 'impor' ? SimQualityImport::query()->with('importer:id,name')->latest('id')->get() : collect(),
            'units' => SimQualityUnit::query()->withCount('indicators')->orderBy('position')->get(),
            'employees' => SimEmployee::query()->where('is_active', true)->orderBy('name')->get(),
            'counts' => [
                'all' => SimQualityIndicator::query()->count(),
                'active' => SimQualityIndicator::query()->where('is_active', true)->count(),
                'auto' => SimQualityIndicator::query()->where('is_active', true)->whereNotNull('auto_source')->count(),
                'pending' => SimQualityMeasurement::query()->where('status', 'draft')->count(),
            ],
            'collectionSheet' => QualityReports::collectionSheet($this->workspace),
            'autoSources' => AutoIndicatorSources::SOURCES,
            'categories' => QualityCategory::cases(),
            ...$this->measurementFormData(),
        ]);
    }
}
