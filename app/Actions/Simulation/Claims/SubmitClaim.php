<?php

namespace App\Actions\Simulation\Claims;

use App\Enums\ClaimFollowUp;
use App\Enums\ClaimResult;
use App\Enums\ClaimStatus;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimClaim;
use App\Models\Simulation\SimClaimItem;
use App\Simulation\Claims\ClaimReadiness;
use App\Simulation\Claims\ClaimVerifier;
use App\Simulation\Claims\ReadyClaimVisit;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Bagian Keuangan mengajukan berkas klaim. Verifikator tiruan langsung memberi hasil per kunjungan (layak, pending,
 * tidak layak) beserta alasan VK-1–VK-5, tarif paket, jumlah disetujui, dan selisih. Untuk berkas susulan, baris
 * pending di berkas asal ditandai sudah diajukan ulang.
 */
class SubmitClaim
{
    public function __construct(private SimContext $sim, private ClaimReadiness $readiness, private ClaimVerifier $verifier) {}

    public function handle(SimClaim $claim): SimClaim
    {
        $this->sim->authorize(SimAbility::ManageClaims);
        $this->sim->assertInWorkspace($claim);

        return DB::transaction(function () use ($claim): SimClaim {
            $claim = SimClaim::query()->with(['payer', 'items'])->lockForUpdate()->findOrFail($claim->id);

            if (! $claim->isDraft()) {
                throw new BusinessRuleException("Berkas klaim {$claim->claim_number} sudah diajukan.");
            }

            if ($claim->items->isEmpty()) {
                throw new BusinessRuleException('Berkas klaim tanpa kunjungan tidak bisa diajukan.');
            }

            $ready = $this->readiness->ready($claim->payer, $claim->service_month->toImmutable(), $claim->kind, $claim)
                ->keyBy(fn (ReadyClaimVisit $row) => $row->visit->id);
            $workspace = $this->sim->workspace();
            $counts = ['eligible' => 0, 'pending' => 0, 'rejected' => 0];

            foreach ($claim->items as $item) {
                /** @var ReadyClaimVisit|null $row */
                $row = $ready->get($item->sim_visit_id);
                if ($row === null) {
                    throw new BusinessRuleException("Kunjungan {$item->visit?->visit_number} tidak lagi siap diklaim (bagian penjamin berubah atau sudah diklaim). Perbarui daftar kunjungan berkas ini.");
                }

                $check = $this->verifier->verify($workspace, $claim, $row->visit, $row->guarantorShare);
                $item->update([
                    'guarantor_amount' => $row->guarantorShare,
                    'sim_claim_tariff_id' => $check->tariff?->id,
                    'diagnosis_code' => $check->diagnosisCode,
                    'approved_amount' => $check->approvedAmount,
                    'difference' => $check->difference,
                    'result' => $check->result,
                    'reasons' => $check->reasons,
                ]);
                $counts[$check->result->value]++;

                if ($row->previous !== null) {
                    SimClaimItem::query()->whereKey($row->previous->id)->update([
                        'follow_up' => ClaimFollowUp::Resubmitted->value,
                        'follow_up_claim_id' => $claim->id,
                        'followed_up_at' => now(),
                    ]);
                    ClaimStatusRefresher::refresh(SimClaim::query()->findOrFail($row->previous->sim_claim_id));
                }
            }

            $claim->refresh()->load('items');
            $claim->update([
                'status' => ClaimStatus::Verified,
                'submitted_at' => now(),
                'submitted_by' => auth()->id(),
                'verification_reference' => 'TIRUAN-VRF-'.strtoupper(substr(hash('sha256', $workspace->id.'|'.$claim->claim_number), 0, 8)),
                'guarantor_amount' => round((float) $claim->items->sum(fn (SimClaimItem $item) => (float) $item->guarantor_amount), 2),
                'approved_amount' => round((float) $claim->items->where('result', ClaimResult::Eligible)->sum(fn (SimClaimItem $item) => (float) $item->approved_amount), 2),
            ]);

            $this->sim->activity->log('claim_submitted', "Mengajukan berkas klaim {$claim->claim_number}: {$counts['eligible']} layak, {$counts['pending']} pending, {$counts['rejected']} tidak layak", $claim, [
                ...$counts,
                'approved_amount' => (float) $claim->approved_amount,
                'verification_reference' => $claim->verification_reference,
            ]);

            ClaimStatusRefresher::refresh($claim);

            return $claim->refresh();
        });
    }
}
