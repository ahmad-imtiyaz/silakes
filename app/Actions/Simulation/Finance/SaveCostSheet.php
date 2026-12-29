<?php

namespace App\Actions\Simulation\Finance;

use App\Enums\AccountType;
use App\Enums\CostLineKind;
use App\Enums\CostLineSource;
use App\Enums\CostSheetStatus;
use App\Enums\CostVolumeSource;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimAccount;
use App\Models\Simulation\SimCostCenter;
use App\Models\Simulation\SimCostSheet;
use App\Models\Simulation\SimCostSheetLine;
use App\Models\Simulation\SimServiceType;
use App\Simulation\Finance\CostSheetCalculator;
use App\Simulation\Finance\CostSheetSources;
use App\Simulation\SimContext;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Bagian Keuangan menyusun lembar biaya satu jenis layanan pada satu pusat biaya dan bulan
 * (dokumen Bu Arum: "Catat biaya langsung, biaya bersama, dasar alokasi, periode, serta volume
 * layanan"). Volume bisa diambil dari layanan selesai U-01 atau diisi manual dengan keterangan;
 * baris pemakaian barang selalu dihitung ulang dari kartu stok U-05C, dan baris lembur dari rekap lembur
 * U-05A yang diteruskan, agar asal angkanya terlacak.
 */
class SaveCostSheet
{
    private const MAX_LINES = 30;

    public function __construct(private SimContext $sim, private CostSheetSources $sources) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(array $data, ?SimCostSheet $sheet = null): SimCostSheet
    {
        $this->sim->authorize(SimAbility::ManageCostSheets);
        if ($sheet !== null) {
            $this->sim->assertInWorkspace($sheet);
        }

        $center = SimCostCenter::query()->find((int) ($data['sim_cost_center_id'] ?? 0));
        $type = SimServiceType::query()->find((int) ($data['sim_service_type_id'] ?? 0));

        if ($center === null || ! $center->is_active) {
            throw new BusinessRuleException('Pilih pusat biaya yang aktif.');
        }

        if ($type === null) {
            throw new BusinessRuleException('Pilih jenis layanan yang dihitung biayanya.');
        }

        [$start, $end] = $this->period((string) ($data['period'] ?? ''));
        [$volume, $volumeSource, $volumeNote] = $this->volume($data, $type, $start, $end);
        $lines = $this->lines(array_values((array) ($data['lines'] ?? [])), $center, $start, $end);

        return DB::transaction(function () use ($sheet, $center, $type, $start, $end, $volume, $volumeSource, $volumeNote, $lines, $data): SimCostSheet {
            if ($sheet !== null) {
                $sheet = SimCostSheet::query()->lockForUpdate()->findOrFail($sheet->id);

                if (! $sheet->isDraft()) {
                    throw new BusinessRuleException("Lembar biaya {$sheet->sheet_number} sudah final dan tidak bisa diubah.");
                }
            }

            $duplicate = SimCostSheet::query()
                ->where('sim_cost_center_id', $center->id)
                ->where('sim_service_type_id', $type->id)
                ->whereDate('period_start', $start->toDateString())
                ->when($sheet, fn ($q) => $q->whereKeyNot($sheet?->id))
                ->value('sheet_number');

            if ($duplicate !== null) {
                throw new BusinessRuleException("Lembar biaya {$type->name} di {$center->name} untuk periode ini sudah ada ({$duplicate}).");
            }

            $attributes = [
                'sim_cost_center_id' => $center->id,
                'sim_service_type_id' => $type->id,
                'period_start' => $start->toDateString(),
                'period_end' => $end->toDateString(),
                'volume' => $volume,
                'volume_source' => $volumeSource,
                'volume_note' => $volumeNote,
                'notes' => FinanceRules::text(isset($data['notes']) ? (string) $data['notes'] : null),
            ];

            $isNew = $sheet === null;
            if ($sheet === null) {
                $sheet = SimCostSheet::query()->create($attributes + [
                    'sheet_number' => $this->sim->numbers->financeNumber($this->sim->workspace(), 'LBY'),
                    'status' => CostSheetStatus::Draft,
                    'prepared_by' => auth()->id(),
                    'preparer_sim_role' => $this->sim->current->role()?->value,
                ]);
            } else {
                $sheet->update($attributes);
                $sheet->lines()->delete();
            }

            foreach ($lines as $line) {
                SimCostSheetLine::query()->create($line + ['sim_cost_sheet_id' => $sheet->id]);
            }

            $this->sim->activity->log($isNew ? 'cost_sheet_created' : 'cost_sheet_updated',
                ($isNew ? 'Menyusun' : 'Mengubah')." lembar biaya {$sheet->sheet_number} {$type->name}", $sheet, [
                    'cost_center' => $center->code,
                    'period' => $start->format('Y-m'),
                    'volume' => $volume,
                    'lines' => count($lines),
                ]);

            return $sheet->refresh();
        });
    }

    public function delete(SimCostSheet $sheet): void
    {
        $this->sim->authorize(SimAbility::ManageCostSheets);
        $this->sim->assertInWorkspace($sheet);

        DB::transaction(function () use ($sheet): void {
            $sheet = SimCostSheet::query()->lockForUpdate()->findOrFail($sheet->id);

            if (! $sheet->isDraft()) {
                throw new BusinessRuleException("Lembar biaya {$sheet->sheet_number} sudah final dan tidak bisa dihapus.");
            }

            $this->sim->activity->log('cost_sheet_deleted', "Menghapus draf lembar biaya {$sheet->sheet_number}", $sheet);
            $sheet->lines()->delete();
            $sheet->delete();
        });
    }

    /**
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    private function period(string $value): array
    {
        if (preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $value) !== 1) {
            throw new BusinessRuleException('Pilih periode (bulan) lembar biaya.');
        }

        $start = CarbonImmutable::createFromFormat('Y-m-d', $value.'-01')?->startOfDay()
            ?? throw new BusinessRuleException('Periode tidak dikenali.');

        if ($start->greaterThan(now()->startOfMonth())) {
            throw new BusinessRuleException('Periode lembar biaya tidak boleh bulan yang akan datang.');
        }

        return [$start, $start->endOfMonth()->startOfDay()];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{0: ?int, 1: ?CostVolumeSource, 2: ?string}
     */
    private function volume(array $data, SimServiceType $type, CarbonImmutable $start, CarbonImmutable $end): array
    {
        $source = CostVolumeSource::tryFrom((string) ($data['volume_source'] ?? ''));
        $note = FinanceRules::text(isset($data['volume_note']) ? (string) $data['volume_note'] : null);

        if ($source === CostVolumeSource::Services) {
            $volume = $this->sources->serviceVolume($type, $start, $end);

            return [$volume, $source, "{$volume} layanan {$type->code} selesai pada {$start->translatedFormat('F Y')} (U-01)"];
        }

        $raw = $data['volume'] ?? null;
        if ($raw === null || $raw === '') {
            return [null, $source, $note];
        }

        if (! is_numeric($raw) || (int) $raw < 1 || (int) $raw != (float) $raw || (int) $raw > 1_000_000) {
            throw new BusinessRuleException('Volume layanan berupa bilangan bulat, paling sedikit 1.');
        }

        if ($note === null) {
            throw new BusinessRuleException('Volume diisi manual: tulis keterangan sumbernya, mis. "Kasus latihan dosen".');
        }

        return [(int) $raw, CostVolumeSource::Manual, $note];
    }

    /**
     * @param  list<mixed>  $rows
     * @return list<array<string, mixed>>
     */
    private function lines(array $rows, SimCostCenter $center, CarbonImmutable $start, CarbonImmutable $end): array
    {
        if (count($rows) > self::MAX_LINES) {
            throw new BusinessRuleException('Lembar biaya paling banyak '.self::MAX_LINES.' baris.');
        }

        $lines = [];
        $hasUsage = false;
        $hasOvertime = false;
        $hasDepreciation = false;
        $hasPayroll = false;

        foreach ($rows as $index => $row) {
            $row = (array) $row;
            $no = $index + 1;
            $kind = CostLineKind::tryFrom((string) ($row['kind'] ?? '')) ?? throw new BusinessRuleException("Baris {$no}: pilih jenis biaya (langsung atau bersama).");
            $source = CostLineSource::tryFrom((string) ($row['source'] ?? 'manual')) ?? CostLineSource::Manual;
            $description = FinanceRules::text(isset($row['description']) ? (string) $row['description'] : null);
            $amount = FinanceRules::money($row['amount'] ?? 0);
            $meta = null;

            if ($source === CostLineSource::Overtime) {
                if ($kind !== CostLineKind::Direct || $hasOvertime) {
                    throw new BusinessRuleException('Lembur disetujui ditarik sebagai satu baris biaya langsung.');
                }

                $overtime = $this->sources->overtime($center, $start);
                if ($overtime->isEmpty()) {
                    throw new BusinessRuleException("Tidak ada lembur yang diteruskan Bagian SDM untuk {$center->name} pada {$start->translatedFormat('F Y')}.");
                }

                $hasOvertime = true;
                $amount = $overtime->amount;
                $description ??= 'Lembur pegawai (U-05A)';
                $meta = ['numbers' => $overtime->numbers, 'hours' => $overtime->hours, 'count' => $overtime->requests, 'period' => $start->format('Y-m')];
            }

            if ($source === CostLineSource::Depreciation) {
                if ($kind !== CostLineKind::Direct || $hasDepreciation) {
                    throw new BusinessRuleException('Penyusutan aset ditarik sebagai satu baris biaya langsung.');
                }

                $depreciation = $this->sources->depreciation($center, $start);
                if ($depreciation->isEmpty()) {
                    throw new BusinessRuleException("Belum ada penyusutan aset yang ditetapkan untuk {$center->name} pada {$start->translatedFormat('F Y')}.");
                }

                $hasDepreciation = true;
                $amount = $depreciation->amount;
                $description ??= 'Penyusutan aset (U-05C)';
                $meta = ['numbers' => [$depreciation->runNumber], 'assets' => $depreciation->assets, 'count' => count($depreciation->assets), 'period' => $start->format('Y-m')];
            }

            if ($source === CostLineSource::Payroll) {
                if ($kind !== CostLineKind::Direct || $hasPayroll) {
                    throw new BusinessRuleException('Gaji & tunjangan ditarik sebagai satu baris biaya langsung.');
                }

                $payroll = $this->sources->payroll($center, $start);
                if ($payroll->isEmpty()) {
                    throw new BusinessRuleException("Belum ada daftar gaji yang disetujui untuk {$center->name} pada {$start->translatedFormat('F Y')}.");
                }

                $hasPayroll = true;
                $amount = $payroll->amount;
                $description ??= 'Gaji & tunjangan pegawai (penggajian)';
                $meta = ['numbers' => $payroll->numbers, 'count' => $payroll->employees, 'period' => $start->format('Y-m')];
            }

            if ($source === CostLineSource::StockUsage) {
                if ($kind !== CostLineKind::Direct || $hasUsage) {
                    throw new BusinessRuleException('Pemakaian barang ditarik sebagai satu baris biaya langsung.');
                }

                $usage = $this->sources->stockUsage($center, $start, $end);
                if ($usage->amount <= 0) {
                    throw new BusinessRuleException("Tidak ada pemakaian barang di lokasi stok milik {$center->name} pada periode ini.");
                }

                $hasUsage = true;
                $amount = $usage->amount;
                $description ??= 'Pemakaian barang (kartu stok)';
                $meta = ['numbers' => $usage->numbers, 'count' => $usage->count(), 'locations' => $usage->locations, 'period' => $start->format('Y-m')];
            }

            if ($description === null) {
                throw new BusinessRuleException("Baris {$no}: tulis uraian biaya.");
            }

            if ($amount <= 0 || $amount > 100_000_000_000) {
                throw new BusinessRuleException("Baris {$no}: nilai biaya harus lebih dari nol.");
            }

            $accountId = (int) ($row['sim_account_id'] ?? 0);
            if ($accountId > 0) {
                $account = SimAccount::query()->find($accountId);

                if ($account === null || $account->type !== AccountType::Expense) {
                    throw new BusinessRuleException("Baris {$no}: akun biaya harus akun belanja/beban.");
                }
            }

            $line = [
                'kind' => $kind,
                'sim_account_id' => $accountId > 0 ? $accountId : null,
                'description' => mb_substr($description, 0, 255),
                'amount' => $amount,
                'allocation_base' => null,
                'base_value' => null,
                'base_total' => null,
                'allocated_amount' => $amount,
                'source' => $source,
                'source_meta' => $meta,
            ];

            if ($kind === CostLineKind::Shared) {
                $base = FinanceRules::text(isset($row['allocation_base']) ? (string) $row['allocation_base'] : null);
                $value = FinanceRules::money($row['base_value'] ?? 0);
                $total = FinanceRules::money($row['base_total'] ?? 0);

                if ($base === null || $value <= 0 || $total <= 0) {
                    throw new BusinessRuleException("Baris {$no}: biaya bersama perlu dasar alokasi, nilai dasar unit ini, dan total dasar (mis. luas ruangan 20 dari 100 m²).");
                }

                if ($value > $total) {
                    throw new BusinessRuleException("Baris {$no}: nilai dasar unit ini tidak boleh melebihi total dasar.");
                }

                $line['allocation_base'] = mb_substr($base, 0, 255);
                $line['base_value'] = $value;
                $line['base_total'] = $total;
                $line['allocated_amount'] = CostSheetCalculator::allocate($amount, $value, $total);
            }

            $lines[] = $line;
        }

        return $lines;
    }
}
