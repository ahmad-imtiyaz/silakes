<?php

namespace App\Simulation\Hr;

use App\Enums\HrRequestStatus;
use App\Models\Simulation\SimOvertimeRecap;
use App\Models\Simulation\SimOvertimeRequest;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Rekap lembur per bulan (rancangan 13, *Lembur*): semua lembur disetujui pada bulan itu yang belum
 * direkap, dirinci per pusat biaya (dari pegawai) dan pegawai. Dipakai untuk pratinjau dan untuk
 * membekukan rekap saat diteruskan ke keuangan; juga dibaca lembar biaya U-05B.
 */
class OvertimeRecapBuilder
{
    /**
     * Lembur disetujui pada bulan itu yang belum masuk rekap.
     *
     * @return Collection<int, SimOvertimeRequest>
     */
    public function pending(CarbonInterface $month): Collection
    {
        [$start, $end] = self::monthRange($month);

        return SimOvertimeRequest::query()
            ->with(['employee.costCenter', 'employee.serviceUnit'])
            ->where('status', HrRequestStatus::Approved->value)
            ->whereNull('sim_overtime_recap_id')
            ->whereDate('work_date', '>=', $start->toDateString())->whereDate('work_date', '<=', $end->toDateString())
            ->orderBy('work_date')->orderBy('id')
            ->get();
    }

    /**
     * Rincian per pusat biaya → pegawai.
     *
     * @param  Collection<int, SimOvertimeRequest>  $requests
     * @return list<array{cost_center_id: ?int, cost_center_code: ?string, cost_center_name: ?string, hours: float, amount: float, employees: list<array{employee_id: int, employee_number: string, name: string, unit_code: ?string, hours: float, amount: float, numbers: list<string>}>}>
     */
    public function breakdown(Collection $requests): array
    {
        $centers = [];
        $people = [];

        foreach ($requests as $request) {
            $employee = $request->employee;
            $center = $employee->costCenter;
            $key = $center !== null ? sprintf('%010d', $center->id) : 'none';
            $hours = (float) $request->hours;
            $amount = (float) $request->amount;

            $row = $centers[$key] ?? ['cost_center_id' => $center?->id, 'cost_center_code' => $center?->code, 'cost_center_name' => $center?->name, 'hours' => 0.0, 'amount' => 0.0];
            $row['hours'] += $hours;
            $row['amount'] += $amount;
            $centers[$key] = $row;

            $person = $people[$key][$employee->employee_number] ?? [
                'employee_id' => $employee->id,
                'employee_number' => $employee->employee_number,
                'name' => $employee->name,
                'unit_code' => $employee->serviceUnit?->code,
                'hours' => 0.0,
                'amount' => 0.0,
                'numbers' => [],
            ];
            $person['hours'] += $hours;
            $person['amount'] += $amount;
            $person['numbers'][] = $request->overtime_number;
            $people[$key][$employee->employee_number] = $person;
        }

        ksort($centers);
        $result = [];

        foreach ($centers as $key => $center) {
            $employees = $people[$key] ?? [];
            ksort($employees);

            $result[] = [
                ...$center,
                'hours' => round($center['hours'], 2),
                'amount' => round($center['amount'], 2),
                'employees' => array_values(array_map(fn (array $person) => [...$person, 'hours' => round($person['hours'], 2), 'amount' => round($person['amount'], 2)], $employees)),
            ];
        }

        return $result;
    }

    /**
     * Total lembur yang sudah diteruskan untuk satu pusat biaya pada bulan tertentu (aliran U-05A → U-05B).
     *
     * @return array{hours: float, amount: float, numbers: list<string>, count: int}
     */
    public function forwardedFor(int $costCenterId, CarbonInterface $month): array
    {
        [$start] = self::monthRange($month);
        $hours = 0.0;
        $amount = 0.0;
        $numbers = [];
        $count = 0;

        $recaps = SimOvertimeRecap::query()->whereDate('period', $start->toDateString())->orderBy('id')->get();

        foreach ($recaps as $recap) {
            foreach ((array) $recap->breakdown as $center) {
                if ((int) ($center['cost_center_id'] ?? 0) !== $costCenterId) {
                    continue;
                }

                $hours += (float) $center['hours'];
                $amount += (float) $center['amount'];
                $numbers[] = $recap->recap_number;
                foreach ((array) $center['employees'] as $employee) {
                    $count += count((array) ($employee['numbers'] ?? []));
                }
            }
        }

        return ['hours' => round($hours, 2), 'amount' => round($amount, 2), 'numbers' => array_values(array_unique($numbers)), 'count' => $count];
    }

    /**
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    public static function monthRange(CarbonInterface $month): array
    {
        $start = CarbonImmutable::parse($month->format('Y-m-01'));

        return [$start, $start->endOfMonth()->startOfDay()];
    }
}
