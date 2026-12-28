<?php

namespace App\Actions\Simulation\Hr;

use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimOvertimeRecap;
use App\Models\Simulation\SimOvertimeRequest;
use App\Simulation\Hr\OvertimeRecapBuilder;
use App\Simulation\SimContext;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Bagian SDM meneruskan rekap lembur disetujui satu bulan ke keuangan (RLB-). Rinciannya dibekukan per
 * pusat biaya dan pegawai; lembur yang sudah direkap tidak bisa diubah. Lembur yang disetujui setelah
 * rekap diteruskan masuk rekap berikutnya untuk bulan yang sama (RLB- baru).
 */
class ForwardOvertimeRecap
{
    public function __construct(private SimContext $sim, private OvertimeRecapBuilder $builder) {}

    public function handle(mixed $month): SimOvertimeRecap
    {
        $this->sim->authorize(SimAbility::ManageAttendance);

        $value = trim((string) $month);
        $period = preg_match('/^\d{4}-\d{2}$/', $value) === 1 ? CarbonImmutable::createFromFormat('!Y-m-d', "{$value}-01") : null;

        if (! $period instanceof CarbonImmutable || $period->format('Y-m') !== $value) {
            throw new BusinessRuleException('Pilih bulan rekap lembur.');
        }

        if ($period->gt(CarbonImmutable::today()->startOfMonth())) {
            throw new BusinessRuleException('Rekap lembur bulan yang belum berjalan belum bisa diteruskan.');
        }

        return DB::transaction(function () use ($period): SimOvertimeRecap {
            [$start, $end] = OvertimeRecapBuilder::monthRange($period);

            // Kunci baris lembur bulan itu supaya tidak masuk dua rekap sekaligus.
            SimOvertimeRequest::query()->whereDate('work_date', '>=', $start->toDateString())->whereDate('work_date', '<=', $end->toDateString())->lockForUpdate()->get(['id']);

            $requests = $this->builder->pending($period);
            if ($requests->isEmpty()) {
                throw new BusinessRuleException('Tidak ada lembur disetujui pada '.$period->translatedFormat('F Y').' yang belum direkap.');
            }

            $withoutCenter = $requests->filter(fn (SimOvertimeRequest $request) => $request->employee->sim_cost_center_id === null)
                ->map(fn (SimOvertimeRequest $request) => $request->employee->name)->unique()->values();

            if ($withoutCenter->isNotEmpty()) {
                throw new BusinessRuleException('Pusat biaya pegawai berikut belum diisi (Data Pegawai): '.$withoutCenter->implode(', ').'.');
            }

            $breakdown = $this->builder->breakdown($requests);
            $hours = round(array_sum(array_column($breakdown, 'hours')), 2);
            $amount = round(array_sum(array_column($breakdown, 'amount')), 2);

            $recap = SimOvertimeRecap::query()->create([
                'recap_number' => $this->sim->numbers->hrNumber($this->sim->workspace(), 'RLB'),
                'period' => $start->toDateString(),
                'total_hours' => $hours,
                'total_amount' => $amount,
                'breakdown' => $breakdown,
                'forwarded_by' => auth()->id(),
                'forwarder_sim_role' => $this->sim->current->role()?->value,
                'forwarded_at' => now(),
            ]);

            SimOvertimeRequest::query()->whereKey($requests->pluck('id')->all())->update(['sim_overtime_recap_id' => $recap->id]);

            $this->sim->activity->log('overtime_recap_forwarded',
                "Meneruskan rekap lembur {$recap->recap_number} ".$start->translatedFormat('F Y').' ke keuangan: '.angka($hours).' jam, '.rupiah($amount),
                $recap, ['period' => $start->format('Y-m'), 'requests' => $requests->count(), 'hours' => $hours, 'amount' => $amount]);

            return $recap;
        });
    }
}
