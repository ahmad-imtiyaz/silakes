<?php

namespace App\Actions\Simulation\Claims;

use App\Enums\ClaimStatus;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimClaim;
use App\Simulation\SimContext;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Bagian Keuangan mencatat pembayaran klaim dari penjamin (tiruan) sebesar jumlah disetujui, bukti kas masuk BKM-.
 * Piutang penjamin kunjungan layak lunas; selisih tarif paket dijurnal ke akun selisih klaim.
 */
class RecordClaimPayment
{
    public function __construct(private SimContext $sim) {}

    public function handle(SimClaim $claim, ?string $paidOn = null): SimClaim
    {
        $this->sim->authorize(SimAbility::ManageClaims);
        $this->sim->assertInWorkspace($claim);

        return DB::transaction(function () use ($claim, $paidOn): SimClaim {
            $claim = SimClaim::query()->lockForUpdate()->findOrFail($claim->id);

            if ($claim->status !== ClaimStatus::Verified || $claim->receipt_number !== null) {
                throw new BusinessRuleException("Berkas klaim {$claim->claim_number} berstatus {$claim->status->label()}; pembayaran dicatat untuk berkas yang sudah diverifikasi dan belum dibayar.");
            }

            if ((float) $claim->approved_amount <= 0) {
                throw new BusinessRuleException("Tidak ada kunjungan layak di berkas klaim {$claim->claim_number}, jadi tidak ada pembayaran yang dicatat.");
            }

            $date = $this->date($paidOn, $claim);
            $claim->update([
                'status' => ClaimStatus::Paid,
                'receipt_number' => $this->sim->numbers->financeNumber($this->sim->workspace(), 'BKM'),
                'paid_on' => $date->toDateString(),
                'payment_recorded_at' => now(),
                'payment_recorded_by' => auth()->id(),
            ]);

            $this->sim->activity->log('claim_paid', "Mencatat pembayaran klaim {$claim->claim_number} dengan {$claim->receipt_number}: ".rupiah((float) $claim->approved_amount), $claim, [
                'receipt_number' => $claim->receipt_number,
                'amount' => (float) $claim->approved_amount,
                'paid_on' => $date->toDateString(),
            ]);

            ClaimStatusRefresher::refresh($claim);

            return $claim->refresh();
        });
    }

    private function date(?string $value, SimClaim $claim): CarbonImmutable
    {
        $today = CarbonImmutable::today();
        $date = trim((string) $value) === '' ? $today : CarbonImmutable::parse((string) $value)->startOfDay();
        $submitted = CarbonImmutable::instance($claim->submitted_at ?? $today)->startOfDay();

        if ($date->gt($today)) {
            throw new BusinessRuleException('Tanggal terima pembayaran klaim tidak boleh melewati hari ini.');
        }

        if ($date->lt($submitted)) {
            throw new BusinessRuleException("Tanggal terima tidak boleh sebelum berkas diajukan ({$submitted->translatedFormat('d M Y')}).");
        }

        return $date;
    }
}
