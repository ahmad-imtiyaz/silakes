<?php

namespace App\Livewire\Simulation\Finance;

use App\Actions\Simulation\Finance\FinalizeCostSheet;
use App\Actions\Simulation\Finance\SaveCostSheet;
use App\Enums\AccountType;
use App\Enums\CostLineKind;
use App\Enums\CostLineSource;
use App\Enums\CostVolumeSource;
use App\Enums\SimAbility;
use App\Enums\SimRole;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Models\Simulation\SimAccount;
use App\Models\Simulation\SimCostCenter;
use App\Models\Simulation\SimCostSheet;
use App\Models\Simulation\SimCostSheetLine;
use App\Models\Simulation\SimServiceType;
use App\Models\SimWorkspace;
use App\Simulation\Finance\CostCase;
use App\Simulation\Finance\CostSheetCalculator;
use App\Simulation\Finance\CostSheetResult;
use App\Simulation\Finance\CostSheetSources;
use App\Simulation\Finance\DepreciationCost;
use App\Simulation\Finance\FinanceAccess;
use App\Simulation\Finance\OvertimeCost;
use App\Simulation\Finance\PayrollCost;
use App\Simulation\Finance\StockUsageCost;
use Carbon\CarbonImmutable;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Satu lembar biaya: biaya langsung, biaya bersama + dasar alokasi, volume layanan (dari U-01 atau
 * manual), pemakaian barang dari kartu stok U-05C, lalu biaya per layanan dibandingkan tarif.
 * Halaman yang sama dipakai untuk menyusun lembar baru (tanpa nomor).
 */
class CostSheetShow extends Component
{
    use InteractsWithSimulation;

    #[Locked]
    public ?int $sheetId = null;

    #[Url(as: 'kasus')]
    public string $fromCase = '';

    public string $costCenter = '';

    public string $serviceType = '';

    public string $period = '';

    public string $volumeSource = 'manual';

    public string $volume = '';

    public string $volumeNote = '';

    public string $notes = '';

    /** @var list<array{kind: string, source: string, sim_account_id: string, description: string, amount: string, allocation_base: string, base_value: string, base_total: string}> */
    public array $lines = [];

    public function mount(SimWorkspace $workspace, ?int $sheet = null): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
        abort_unless(FinanceAccess::canOpen(), 403, 'Halaman ini untuk peran keuangan (U-05B).');

        if ($sheet !== null) {
            $this->sheetId = SimCostSheet::query()->findOrFail($sheet)->id;
            $this->fillForm();

            return;
        }

        abort_unless(FinanceAccess::allows(SimAbility::ManageCostSheets), 403, 'Lembar biaya disusun oleh Bagian Keuangan.');
        $this->period = CarbonImmutable::instance($workspace->seeded_at ?? now())->subMonthNoOverflow()->format('Y-m');
        $this->lines = [$this->blankLine(CostLineKind::Direct)];

        $case = $this->fromCase !== '' ? CostCase::for($workspace) : null;
        if ($case !== null) {
            $this->costCenter = (string) ($case->center->id ?? '');
            $this->serviceType = (string) ($case->service->id ?? '');
            $this->period = $case->period->format('Y-m');
            $this->volume = (string) $case->volume;
            $this->volumeNote = $case->volumeNote;
            $this->lines = $case->formLines();
        }
    }

    private function fillForm(): void
    {
        $sheet = $this->sheet();
        $this->costCenter = (string) $sheet->sim_cost_center_id;
        $this->serviceType = (string) $sheet->sim_service_type_id;
        $this->period = $sheet->period_start->format('Y-m');
        $this->volumeSource = $sheet->volume_source === CostVolumeSource::Services ? 'services' : 'manual';
        $this->volume = $sheet->volume !== null ? (string) $sheet->volume : '';
        $this->volumeNote = $sheet->volume_source === CostVolumeSource::Manual ? (string) $sheet->volume_note : '';
        $this->notes = (string) $sheet->notes;
        $this->lines = array_values($sheet->lines->map(fn (SimCostSheetLine $line) => [
            'kind' => $line->kind->value,
            'source' => $line->source->value,
            'sim_account_id' => (string) ($line->sim_account_id ?? ''),
            'description' => $line->description,
            'amount' => (string) (float) $line->amount,
            'allocation_base' => (string) $line->allocation_base,
            'base_value' => $line->base_value !== null ? (string) (float) $line->base_value : '',
            'base_total' => $line->base_total !== null ? (string) (float) $line->base_total : '',
        ])->all());
    }

    /**
     * @return array{kind: string, source: string, sim_account_id: string, description: string, amount: string, allocation_base: string, base_value: string, base_total: string}
     */
    private function blankLine(CostLineKind $kind, CostLineSource $source = CostLineSource::Manual): array
    {
        return [
            'kind' => $kind->value, 'source' => $source->value, 'sim_account_id' => '',
            'description' => match ($source) {
                CostLineSource::StockUsage => 'Pemakaian barang (kartu stok)',
                CostLineSource::Overtime => 'Lembur pegawai (U-05A)',
                CostLineSource::Depreciation => 'Penyusutan aset (U-05C)',
                CostLineSource::Payroll => 'Gaji & tunjangan pegawai (penggajian)',
                default => '',
            },
            'amount' => '', 'allocation_base' => '', 'base_value' => '', 'base_total' => '',
        ];
    }

    public function addDirect(): void
    {
        $this->lines[] = $this->blankLine(CostLineKind::Direct);
    }

    public function addShared(): void
    {
        $this->lines[] = $this->blankLine(CostLineKind::Shared);
    }

    /**
     * Baris pemakaian barang hanya ditambahkan bila kartu stok U-05C memang mencatat pemakaian di lokasi
     * milik pusat biaya ini pada bulan tersebut (aturan yang sama dipakai saat menyimpan).
     */
    public function addUsage(CostSheetSources $sources): void
    {
        if (collect($this->lines)->contains('source', CostLineSource::StockUsage->value)) {
            Flux::toast('Pemakaian barang sudah ada di lembar ini (satu baris).', variant: 'warning');

            return;
        }

        $center = ctype_digit($this->costCenter) ? SimCostCenter::query()->find((int) $this->costCenter) : null;
        $period = self::parsePeriod($this->period);

        if ($center === null || $period === null) {
            Flux::toast('Pilih pusat biaya dan periode dulu, lalu tarik pemakaian barang.', variant: 'warning');

            return;
        }

        if ($sources->stockUsage($center, $period[0], $period[1])->count() === 0) {
            Flux::toast("Kartu stok tidak mencatat pemakaian barang di lokasi milik {$center->name} pada {$period[0]->translatedFormat('F Y')}.", variant: 'warning');

            return;
        }

        $this->lines[] = $this->blankLine(CostLineKind::Direct, CostLineSource::StockUsage);
    }

    /**
     * Baris lembur hanya ditambahkan bila Bagian SDM sudah meneruskan rekap lembur (RLB-) untuk pusat biaya
     * dan bulan lembar ini (aliran U-05A → U-05B; aturan yang sama dipakai saat menyimpan).
     */
    public function addOvertime(CostSheetSources $sources): void
    {
        if (collect($this->lines)->contains('source', CostLineSource::Overtime->value)) {
            Flux::toast('Lembur pegawai sudah ada di lembar ini (satu baris).', variant: 'warning');

            return;
        }

        $center = ctype_digit($this->costCenter) ? SimCostCenter::query()->find((int) $this->costCenter) : null;
        $period = self::parsePeriod($this->period);

        if ($center === null || $period === null) {
            Flux::toast('Pilih pusat biaya dan periode dulu, lalu tarik lembur disetujui.', variant: 'warning');

            return;
        }

        if ($sources->overtime($center, $period[0])->isEmpty()) {
            Flux::toast("Tidak ada lembur yang diteruskan Bagian SDM untuk {$center->name} pada {$period[0]->translatedFormat('F Y')}.", variant: 'warning');

            return;
        }

        $this->lines[] = $this->blankLine(CostLineKind::Direct, CostLineSource::Overtime);
    }

    /**
     * Baris penyusutan hanya ditambahkan bila Bagian Keuangan sudah menetapkan penyusutan aset (PSY-) untuk bulan
     * lembar ini dan ada aset di lokasi milik pusat biaya ini (aliran U-05C → U-05B, Tahap 3).
     */
    public function addDepreciation(CostSheetSources $sources): void
    {
        if (collect($this->lines)->contains('source', CostLineSource::Depreciation->value)) {
            Flux::toast('Penyusutan aset sudah ada di lembar ini (satu baris).', variant: 'warning');

            return;
        }

        $center = ctype_digit($this->costCenter) ? SimCostCenter::query()->find((int) $this->costCenter) : null;
        $period = self::parsePeriod($this->period);

        if ($center === null || $period === null) {
            Flux::toast('Pilih pusat biaya dan periode dulu, lalu tarik penyusutan aset.', variant: 'warning');

            return;
        }

        if ($sources->depreciation($center, $period[0])->isEmpty()) {
            Flux::toast("Belum ada penyusutan aset yang ditetapkan untuk {$center->name} pada {$period[0]->translatedFormat('F Y')}. Bagian Keuangan menetapkannya di menu Aset & Penyusutan.", variant: 'warning');

            return;
        }

        $this->lines[] = $this->blankLine(CostLineKind::Direct, CostLineSource::Depreciation);
    }

    /**
     * Baris gaji & tunjangan hanya ditambahkan bila daftar gaji bulan lembar ini sudah disetujui dan ada bagian gaji
     * untuk pusat biaya ini (Tahap 3, rancangan 20 bagian E). Lembur tidak ikut: ditarik dari rekap RLB-.
     */
    public function addPayroll(CostSheetSources $sources): void
    {
        if (collect($this->lines)->contains('source', CostLineSource::Payroll->value)) {
            Flux::toast('Gaji & tunjangan sudah ada di lembar ini (satu baris).', variant: 'warning');

            return;
        }

        $center = ctype_digit($this->costCenter) ? SimCostCenter::query()->find((int) $this->costCenter) : null;
        $period = self::parsePeriod($this->period);

        if ($center === null || $period === null) {
            Flux::toast('Pilih pusat biaya dan periode dulu, lalu tarik gaji & tunjangan.', variant: 'warning');

            return;
        }

        if ($sources->payroll($center, $period[0])->isEmpty()) {
            Flux::toast("Belum ada daftar gaji disetujui yang membebani {$center->name} pada {$period[0]->translatedFormat('F Y')}. Bagian Keuangan menyusunnya di menu Penggajian.", variant: 'warning');

            return;
        }

        $this->lines[] = $this->blankLine(CostLineKind::Direct, CostLineSource::Payroll);
    }

    public function removeLine(int $index): void
    {
        $this->lines = array_values(array_filter($this->lines, fn (int $key): bool => $key !== $index, ARRAY_FILTER_USE_KEY));
    }

    public function save(SaveCostSheet $save): void
    {
        $sheet = $this->persist($save);

        if ($sheet instanceof SimCostSheet) {
            Flux::toast("Lembar biaya {$sheet->sheet_number} disimpan sebagai draf.", variant: 'success');

            if ($this->sheetId === null) {
                $this->redirectRoute('sim.finance.cost', [$this->workspace, $sheet->id], navigate: true);
            }
        }
    }

    public function finalize(SaveCostSheet $save, FinalizeCostSheet $finalize): void
    {
        $sheet = $this->persist($save);

        if (! $sheet instanceof SimCostSheet) {
            return;
        }

        if ($this->attempt(fn () => $finalize->handle($sheet)) instanceof SimCostSheet) {
            Flux::toast("Lembar biaya {$sheet->sheet_number} final. Tarif pembanding dibekukan.", variant: 'success');
            $this->redirectRoute('sim.finance.cost', [$this->workspace, $sheet->id], navigate: true);
        } elseif ($this->sheetId === null) {
            $this->redirectRoute('sim.finance.cost', [$this->workspace, $sheet->id], navigate: true);
        }
    }

    private function persist(SaveCostSheet $save): ?SimCostSheet
    {
        $this->validate([
            'costCenter' => ['required', 'integer'],
            'serviceType' => ['required', 'integer'],
            'period' => ['required', 'date_format:Y-m'],
            'volumeSource' => ['required', 'in:services,manual'],
            'volume' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'volumeNote' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:500'],
            'lines' => ['required', 'array', 'min:1', 'max:30'],
            'lines.*.description' => ['nullable', 'string', 'max:255'],
            'lines.*.amount' => ['nullable', 'numeric', 'min:0', 'max:100000000000'],
            'lines.*.base_value' => ['nullable', 'numeric', 'min:0'],
            'lines.*.base_total' => ['nullable', 'numeric', 'min:0'],
        ], [
            'lines.required' => 'Isi paling sedikit satu baris biaya.',
            'lines.min' => 'Isi paling sedikit satu baris biaya.',
        ], [
            'costCenter' => 'pusat biaya', 'serviceType' => 'jenis layanan', 'period' => 'periode', 'volume' => 'volume',
            'volumeNote' => 'keterangan volume', 'lines.*.description' => 'uraian', 'lines.*.amount' => 'nilai biaya',
            'lines.*.base_value' => 'nilai dasar', 'lines.*.base_total' => 'total dasar',
        ]);

        return $this->attempt(fn () => $save->handle([
            'sim_cost_center_id' => (int) $this->costCenter,
            'sim_service_type_id' => (int) $this->serviceType,
            'period' => $this->period,
            'volume_source' => $this->volumeSource,
            'volume' => $this->volumeSource === 'manual' ? $this->volume : null,
            'volume_note' => $this->volumeNote,
            'notes' => $this->notes,
            'lines' => $this->lines,
        ], $this->sheetId !== null ? $this->sheet() : null));
    }

    public function delete(SaveCostSheet $save): void
    {
        if ($this->sheetId === null) {
            return;
        }

        $number = $this->sheet()->sheet_number;
        $deleted = $this->attempt(function () use ($save): bool {
            $save->delete($this->sheet());

            return true;
        });

        if ($deleted === true) {
            Flux::toast("Draf {$number} dihapus.", variant: 'success');
            $this->redirectRoute('sim.finance.costs', $this->workspace, navigate: true);
        }
    }

    private function sheet(): SimCostSheet
    {
        return SimCostSheet::query()->with(['lines.account', 'costCenter', 'serviceType', 'preparer:id,name', 'finalizer:id,name'])->findOrFail($this->sheetId);
    }

    /**
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}|null
     */
    public static function parsePeriod(string $value): ?array
    {
        if (preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $value) !== 1) {
            return null;
        }

        $start = CarbonImmutable::createFromFormat('Y-m-d', $value.'-01')?->startOfDay();

        return $start === null ? null : [$start, $start->endOfMonth()->startOfDay()];
    }

    public function render(CostSheetCalculator $calculator, CostSheetSources $sources): View
    {
        $sheet = $this->sheetId !== null ? $this->sheet() : null;
        $canEdit = FinanceAccess::allows(SimAbility::ManageCostSheets) && ($sheet === null || $sheet->isDraft());
        $usage = null;
        $overtime = null;
        $depreciation = null;
        $payroll = null;
        $serviceVolume = null;

        if ($canEdit) {
            [$result, $usage, $serviceVolume, $allocations, $overtime, $depreciation, $payroll] = $this->preview($calculator, $sources);
        } else {
            $result = $calculator->calculate($sheet ?? throw new \LogicException('Lembar biaya tidak ditemukan.'));
            $allocations = [];
        }

        return $this->simView('livewire.simulation.finance.cost-sheet-show', $sheet ? 'Lembar Biaya '.$sheet->sheet_number : 'Susun lembar biaya', [
            'sheet' => $sheet,
            'canEdit' => $canEdit,
            'result' => $result,
            'usage' => $usage,
            'overtime' => $overtime,
            'depreciation' => $depreciation,
            'payroll' => $payroll,
            'serviceVolume' => $serviceVolume,
            'allocations' => $allocations,
            'centers' => SimCostCenter::query()->where('is_active', true)->orderBy('code')->get(),
            'serviceTypes' => SimServiceType::query()->orderBy('code')->get(),
            'accounts' => SimAccount::query()->where('type', AccountType::Expense->value)->where('is_active', true)->orderBy('code')->get(),
            'preparerRole' => $sheet !== null ? SimRole::tryFrom((string) $sheet->preparer_sim_role)?->label() : null,
            'nextStep' => match (true) {
                $sheet === null => 'Pilih pusat biaya, jenis layanan, dan bulan. Isi biaya langsung dan biaya bersama (dengan dasar alokasi), lalu volume layanan. Hasil hitung tampil di kanan.',
                $sheet->isDraft() => 'Draf. Periksa baris biaya dan volume, lalu finalisasi agar tarif pembanding dibekukan.',
                default => 'Final: baris, volume, dan tarif pembanding dikunci. Hasilnya masuk laporan Biaya per layanan di menu Rekonsiliasi & Laporan.',
            },
        ]);
    }

    /**
     * Hasil hitung dari isian formulir (belum disimpan), memakai aturan yang sama dengan backend.
     *
     * @return array{0: CostSheetResult, 1: ?StockUsageCost, 2: ?int, 3: array<int, float>, 4: ?OvertimeCost, 5: ?DepreciationCost, 6: ?PayrollCost}
     */
    private function preview(CostSheetCalculator $calculator, CostSheetSources $sources): array
    {
        $center = ctype_digit($this->costCenter) ? SimCostCenter::query()->find((int) $this->costCenter) : null;
        $type = ctype_digit($this->serviceType) ? SimServiceType::query()->find((int) $this->serviceType) : null;
        $period = self::parsePeriod($this->period);

        $hasUsage = collect($this->lines)->contains('source', CostLineSource::StockUsage->value);
        $usage = $hasUsage && $center !== null && $period !== null ? $sources->stockUsage($center, $period[0], $period[1]) : null;
        $hasOvertime = collect($this->lines)->contains('source', CostLineSource::Overtime->value);
        $overtime = $hasOvertime && $center !== null && $period !== null ? $sources->overtime($center, $period[0]) : null;
        $hasDepreciation = collect($this->lines)->contains('source', CostLineSource::Depreciation->value);
        $depreciation = $hasDepreciation && $center !== null && $period !== null ? $sources->depreciation($center, $period[0]) : null;
        $hasPayroll = collect($this->lines)->contains('source', CostLineSource::Payroll->value);
        $payroll = $hasPayroll && $center !== null && $period !== null ? $sources->payroll($center, $period[0]) : null;
        $serviceVolume = $type !== null && $period !== null ? $sources->serviceVolume($type, $period[0], $period[1]) : null;

        $direct = 0.0;
        $pool = 0.0;
        $allocated = 0.0;
        $allocations = [];

        foreach ($this->lines as $index => $line) {
            $amount = match ($line['source']) {
                CostLineSource::StockUsage->value => $usage->amount ?? 0.0,
                CostLineSource::Overtime->value => $overtime->amount ?? 0.0,
                CostLineSource::Depreciation->value => $depreciation->amount ?? 0.0,
                CostLineSource::Payroll->value => $payroll->amount ?? 0.0,
                default => (float) (is_numeric($line['amount']) ? $line['amount'] : 0),
            };

            if ($line['kind'] === CostLineKind::Shared->value) {
                $share = CostSheetCalculator::allocate($amount, (float) (is_numeric($line['base_value']) ? $line['base_value'] : 0), (float) (is_numeric($line['base_total']) ? $line['base_total'] : 0));
                $pool += $amount;
                $allocated += $share;
                $allocations[$index] = $share;
            } else {
                $direct += $amount;
                $allocations[$index] = $amount;
            }
        }

        $volume = $this->volumeSource === 'services' ? $serviceVolume : (ctype_digit($this->volume) ? (int) $this->volume : null);
        $tariff = $type !== null && $period !== null ? $calculator->generalTariff($type, $period[1]) : null;

        return [new CostSheetResult(round($direct, 2), round($pool, 2), round($allocated, 2), $volume, $tariff), $usage, $serviceVolume, $allocations, $overtime, $depreciation, $payroll];
    }
}
