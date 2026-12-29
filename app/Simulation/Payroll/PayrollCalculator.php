<?php

namespace App\Simulation\Payroll;

use App\Enums\EmploymentEndingStatus;
use App\Enums\HrRequestStatus;
use App\Enums\PayrollGroup;
use App\Enums\PayrollStatus;
use App\Enums\TransferStatus;
use App\Models\Simulation\SimCostCenter;
use App\Models\Simulation\SimEmployee;
use App\Models\Simulation\SimEmployeeTransfer;
use App\Models\Simulation\SimOvertimeRecap;
use App\Models\Simulation\SimOvertimeRequest;
use App\Models\Simulation\SimPayroll;
use App\Simulation\Finance\FinanceCheck;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Menghitung daftar gaji satu bulan (rancangan 20 bagian E). Per pegawai kelompok gaji/honorarium yang bekerja di
 * bulan itu: hari dibayar (sejak mulai kerja sampai akhir masa kerja), gaji & tunjangan × prorata, lembur dari rekap
 * RLB- yang sudah diteruskan Bagian SDM, iuran latihan (kelompok gaji), pajak latihan di atas batas, neto, dan
 * pembagian beban per pusat biaya menurut hari (mutasi di tengah bulan). Pemeriksaan PG-1–PG-4 ikut dihitung.
 */
final class PayrollCalculator
{
    public function compute(CarbonImmutable $period, PayrollSettings $settings, ?int $exceptPayrollId = null): PayrollComputation
    {
        $start = $period->startOfMonth();
        $end = $start->endOfMonth()->startOfDay();
        $daysInMonth = $start->daysInMonth;
        $overtime = $this->forwardedOvertime($start);
        $centers = SimCostCenter::withTrashed()->get()->keyBy('id');

        $lines = [];
        $missingSalary = [];
        $prorated = [];

        foreach ($this->employees($start, $end) as $employee) {
            $from = $employee->started_on !== null && $employee->started_on->greaterThan($start) ? CarbonImmutable::instance($employee->started_on)->startOfDay() : $start;
            $until = $this->lastDay($employee, $end);

            if ($until->lessThan($from)) {
                continue; // tidak bekerja di bulan ini
            }

            $group = $employee->payroll_group ?? PayrollGroup::Salary;
            $base = round((float) $employee->base_salary, 2);
            $allowance = $group === PayrollGroup::Honorarium ? 0.0 : round((float) $employee->allowance, 2);

            if ($base <= 0) {
                $missingSalary[] = "{$employee->employee_number} {$employee->name} ({$group->label()}) belum punya gaji pokok di Data Pegawai.";
            }

            $daysPaid = (int) $from->diffInDays($until) + 1;
            if ($daysPaid < $daysInMonth) {
                $prorated[] = "{$employee->employee_number} {$employee->name}: dibayar {$daysPaid} dari {$daysInMonth} hari ({$from->translatedFormat('j M')} – {$until->translatedFormat('j M Y')}).";
            }

            $salary = round(($base + $allowance) * $daysPaid / $daysInMonth);
            $extra = $overtime[$employee->id] ?? ['amount' => 0.0, 'centers' => [], 'requests' => [], 'recaps' => []];
            $gross = round($salary + $extra['amount'], 2);
            $contribution = $settings->contribution($salary, $group);
            $tax = $settings->tax($gross);
            $split = $this->costSplit($employee, $from, $until, $salary, $extra['centers'], $centers);

            $lines[] = [
                'sim_employee_id' => $employee->id,
                'employee_number' => $employee->employee_number,
                'employee_name' => $employee->name,
                'profession' => $employee->profession,
                'position' => $employee->position,
                'payroll_group' => $group->value,
                'sim_cost_center_id' => $split === [] ? null : $split[array_key_last($split)]['cost_center_id'],
                'cost_split' => $split,
                'days_in_month' => $daysInMonth,
                'days_paid' => $daysPaid,
                'base_salary' => $base,
                'allowance' => $allowance,
                'salary_amount' => $salary,
                'overtime' => round($extra['amount'], 2),
                'overtime_numbers' => $extra['amount'] > 0 ? ['recaps' => $extra['recaps'], 'requests' => $extra['requests']] : null,
                'gross' => $gross,
                'contribution' => $contribution,
                'tax' => $tax,
                'net' => round($gross - $contribution - $tax, 2),
            ];
        }

        return new PayrollComputation($start, $lines, [
            $this->unforwardedOvertime($start, $end),
            new FinanceCheck('PG-2', 'Pegawai yang digaji punya gaji pokok', FinanceCheck::BLOCK, $missingSalary),
            new FinanceCheck('PG-3', 'Pegawai masuk atau keluar di tengah bulan (prorata)', FinanceCheck::INFO, $prorated),
            $this->duplicate($start, $exceptPayrollId),
        ]);
    }

    /**
     * Pegawai yang mungkin bekerja di bulan itu: bukan mitra, sudah mulai kerja sebelum akhir bulan, dan masih aktif
     * atau berhenti dengan tanggal akhir masa kerja tercatat. Pegawai nonaktif tanpa tanggal akhir (mis. cuti di luar
     * tanggungan) tidak digaji.
     *
     * @return Collection<int, SimEmployee>
     */
    private function employees(CarbonImmutable $start, CarbonImmutable $end): Collection
    {
        return SimEmployee::query()
            ->with(['transfers', 'employmentEndings'])
            ->where('payroll_group', '!=', PayrollGroup::None->value)
            ->whereDate('started_on', '<=', $end->toDateString())
            ->where(fn (Builder $query) => $query->where('is_active', true)->orWhereNotNull('ended_on'))
            ->where(fn (Builder $query) => $query->whereNull('ended_on')->orWhereDate('ended_on', '>=', $start->toDateString()))
            ->orderBy('employee_number')
            ->get();
    }

    /** Hari kerja terakhir di bulan itu: akhir masa kerja tercatat atau yang sudah ditetapkan (belum diterapkan). */
    private function lastDay(SimEmployee $employee, CarbonImmutable $end): CarbonImmutable
    {
        $last = $employee->ended_on !== null ? CarbonImmutable::instance($employee->ended_on)->startOfDay() : null;

        $ending = $employee->employmentEndings
            ->filter(fn ($ending) => in_array($ending->status, [EmploymentEndingStatus::Established, EmploymentEndingStatus::Completed], true))
            ->sortBy('last_working_day')
            ->first();

        if ($last === null && $ending?->last_working_day !== null) {
            $last = CarbonImmutable::instance($ending->last_working_day)->startOfDay();
        }

        return $last !== null && $last->lessThan($end) ? $last : $end;
    }

    /**
     * Gaji & tunjangan dibagi menurut hari di setiap pusat biaya (mutasi yang ditetapkan/diterapkan), lalu lembur
     * ditambahkan ke pusat biaya yang tercatat di rekap RLB-.
     *
     * @param  array<int, float>  $overtimeCenters  id pusat biaya (0 = tanpa) => jumlah lembur
     * @param  Collection<int, SimCostCenter>  $centers
     * @return list<array{cost_center_id: ?int, code: ?string, name: ?string, days: int, salary: float, overtime: float}>
     */
    private function costSplit(SimEmployee $employee, CarbonImmutable $from, CarbonImmutable $until, float $salary, array $overtimeCenters, Collection $centers): array
    {
        $transfers = $employee->transfers
            ->filter(fn (SimEmployeeTransfer $transfer) => in_array($transfer->status, [TransferStatus::Established, TransferStatus::Applied], true) && $transfer->effective_on !== null)
            ->sortBy(fn (SimEmployeeTransfer $transfer) => $transfer->effective_on->format('Y-m-d').sprintf('%010d', $transfer->id))
            ->values();

        $days = [];
        for ($day = $from; $day->lessThanOrEqualTo($until); $day = $day->addDay()) {
            $key = (int) ($this->centerOn($employee, $transfers, $day) ?? 0);
            $days[$key] = ($days[$key] ?? 0) + 1;
        }

        $totalDays = array_sum($days);
        $split = [];
        $allocated = 0.0;
        $index = 0;
        foreach ($days as $centerId => $count) {
            $index++;
            $amount = $index === count($days) ? round($salary - $allocated, 2) : round($salary * $count / max(1, $totalDays));
            $allocated += $amount;
            $split[$centerId] = $this->splitRow($centerId, $centers, $count, $amount);
        }

        foreach ($overtimeCenters as $centerId => $amount) {
            $split[$centerId] ??= $this->splitRow($centerId, $centers, 0, 0.0);
            $split[$centerId]['overtime'] = round($split[$centerId]['overtime'] + $amount, 2);
        }

        return array_values($split);
    }

    /**
     * @param  Collection<int, SimCostCenter>  $centers
     * @return array{cost_center_id: ?int, code: ?string, name: ?string, days: int, salary: float, overtime: float}
     */
    private function splitRow(int $centerId, Collection $centers, int $days, float $salary): array
    {
        $center = $centerId > 0 ? $centers->get($centerId) : null;

        return ['cost_center_id' => $center?->id, 'code' => $center?->code, 'name' => $center?->name, 'days' => $days, 'salary' => $salary, 'overtime' => 0.0];
    }

    /**
     * @param  Collection<int, SimEmployeeTransfer>  $transfers  urut tanggal efektif
     */
    private function centerOn(SimEmployee $employee, Collection $transfers, CarbonImmutable $day): ?int
    {
        $last = $transfers->filter(fn (SimEmployeeTransfer $transfer) => $transfer->effective_on->lessThanOrEqualTo($day))->last();
        if ($last !== null) {
            return $last->to_cost_center_id;
        }

        $next = $transfers->first(fn (SimEmployeeTransfer $transfer) => $transfer->effective_on->greaterThan($day));

        return $next !== null ? $next->from_cost_center_id : $employee->sim_cost_center_id;
    }

    /**
     * Lembur per pegawai dari rekap RLB- bulan itu yang sudah diteruskan ke keuangan.
     *
     * @return array<int, array{amount: float, centers: array<int, float>, requests: list<string>, recaps: list<string>}>
     */
    private function forwardedOvertime(CarbonImmutable $start): array
    {
        $result = [];

        foreach (SimOvertimeRecap::query()->whereDate('period', $start->toDateString())->orderBy('id')->get() as $recap) {
            foreach ((array) $recap->breakdown as $center) {
                $centerId = (int) ($center['cost_center_id'] ?? 0);
                foreach ((array) ($center['employees'] ?? []) as $row) {
                    $id = (int) ($row['employee_id'] ?? 0);
                    $amount = (float) ($row['amount'] ?? 0);
                    $entry = $result[$id] ?? ['amount' => 0.0, 'centers' => [], 'requests' => [], 'recaps' => []];
                    $entry['amount'] = round($entry['amount'] + $amount, 2);
                    $entry['centers'][$centerId] = round(($entry['centers'][$centerId] ?? 0) + $amount, 2);
                    $entry['requests'] = array_values(array_unique([...$entry['requests'], ...array_map('strval', (array) ($row['numbers'] ?? []))]));
                    $entry['recaps'] = array_values(array_unique([...$entry['recaps'], (string) $recap->recap_number]));
                    $result[$id] = $entry;
                }
            }
        }

        return $result;
    }

    private function unforwardedOvertime(CarbonImmutable $start, CarbonImmutable $end): FinanceCheck
    {
        $requests = SimOvertimeRequest::query()->with('employee')
            ->where('status', HrRequestStatus::Approved->value)
            ->whereNull('sim_overtime_recap_id')
            ->whereDate('work_date', '>=', $start->toDateString())
            ->whereDate('work_date', '<=', $end->toDateString())
            ->orderBy('work_date')->orderBy('id')
            ->get();

        $details = $requests->map(fn (SimOvertimeRequest $request) => sprintf(
            '%s %s %s: lembur %s jam (%s) belum masuk rekap RLB- yang diteruskan, jadi tidak ikut dibayar.',
            $request->overtime_number,
            $request->employee?->employee_number,
            $request->employee?->name,
            angka((float) $request->hours),
            rupiah((float) $request->amount),
        ))->values()->all();

        return new FinanceCheck('PG-1', 'Lembur disetujui sudah diteruskan ke keuangan', FinanceCheck::WARNING, $details);
    }

    private function duplicate(CarbonImmutable $start, ?int $exceptPayrollId): FinanceCheck
    {
        $existing = SimPayroll::query()
            ->whereDate('period', $start->toDateString())
            ->where('status', '!=', PayrollStatus::Cancelled->value)
            ->when($exceptPayrollId !== null, fn (Builder $query) => $query->whereKeyNot($exceptPayrollId))
            ->pluck('payroll_number');

        return new FinanceCheck('PG-4', 'Belum ada daftar gaji lain untuk bulan ini', FinanceCheck::BLOCK,
            $existing->map(fn ($number) => "Daftar gaji {$number} untuk bulan ini sudah ada (batalkan dulu bila ingin menyusun ulang).")->values()->all());
    }
}
