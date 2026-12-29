<?php

namespace App\Actions\Simulation\Claims;

use App\Actions\Simulation\Finance\FinanceRules;
use App\Enums\ClaimKind;
use App\Enums\ClaimStatus;
use App\Enums\FacilityType;
use App\Enums\PayerType;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimClaim;
use App\Models\Simulation\SimFacility;
use App\Models\Simulation\SimPayer;
use App\Simulation\Claims\ClaimReadiness;
use App\Simulation\Claims\ReadyClaimVisit;
use App\Simulation\SimContext;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Bagian Keuangan menyusun berkas klaim KLM- (draf) untuk satu penjamin + bulan pelayanan: memilih kunjungan siap
 * diklaim (reguler) atau kunjungan pending yang sudah dibereskan (susulan). Penjamin, bulan, dan jenis tetap setelah
 * draf dibuat; daftar kunjungan dan catatan bisa diubah sampai diajukan.
 *
 * @phpstan-type ClaimData array{sim_payer_id?: int|string, service_month?: string, kind?: string, visit_ids?: list<int|string>, notes?: ?string}
 */
class SaveClaimDraft
{
    public function __construct(private SimContext $sim, private ClaimReadiness $readiness) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(array $data, ?SimClaim $claim = null): SimClaim
    {
        $this->sim->authorize(SimAbility::ManageClaims);
        if ($claim !== null) {
            $this->sim->assertInWorkspace($claim);
        }

        $facilityId = SimFacility::query()->where('type', FacilityType::Hospital->value)->value('id')
            ?? throw new BusinessRuleException('Klaim penjamin hanya tersedia di ruang praktik rumah sakit.');

        return DB::transaction(function () use ($data, $claim, $facilityId): SimClaim {
            if ($claim !== null) {
                $claim = SimClaim::query()->with('payer')->lockForUpdate()->findOrFail($claim->id);
                if (! $claim->isDraft()) {
                    throw new BusinessRuleException("Berkas klaim {$claim->claim_number} sudah diajukan dan tidak bisa diubah.");
                }
                $payer = $claim->payer;
                $month = CarbonImmutable::instance($claim->service_month)->startOfMonth();
                $kind = $claim->kind;
            } else {
                $payer = SimPayer::query()->find((int) ($data['sim_payer_id'] ?? 0)) ?? throw new BusinessRuleException('Pilih penjamin.');
                if ($payer->type === PayerType::SelfPay) {
                    throw new BusinessRuleException('Pasien Umum (bayar sendiri) tidak diklaim ke penjamin.');
                }
                $month = $this->month((string) ($data['service_month'] ?? ''));
                $kind = ClaimKind::tryFrom((string) ($data['kind'] ?? ClaimKind::Regular->value)) ?? throw new BusinessRuleException('Pilih jenis berkas klaim.');
            }

            $ids = array_values(array_unique(array_map('intval', (array) ($data['visit_ids'] ?? []))));
            if ($ids === []) {
                throw new BusinessRuleException('Pilih minimal satu kunjungan untuk berkas klaim.');
            }

            $ready = $this->readiness->ready($payer, $month, $kind, $claim)->keyBy(fn (ReadyClaimVisit $row) => $row->visit->id);
            $missing = array_diff($ids, $ready->keys()->all());
            if ($missing !== []) {
                throw new BusinessRuleException('Ada kunjungan yang tidak siap diklaim untuk berkas ini (sudah di berkas lain, belum dialihkan ke penjamin, atau bukan bulan pelayanan ini).');
            }

            if ($claim === null) {
                $claim = SimClaim::query()->create([
                    'sim_facility_id' => $facilityId,
                    'claim_number' => $this->sim->numbers->financeNumber($this->sim->workspace(), 'KLM'),
                    'sim_payer_id' => $payer->id,
                    'service_month' => $month->toDateString(),
                    'kind' => $kind,
                    'status' => ClaimStatus::Draft,
                    'prepared_by' => auth()->id(),
                    'preparer_sim_role' => $this->sim->current->role()?->value,
                ]);
                $event = 'claim_prepared';
            } else {
                $event = 'claim_updated';
            }

            $claim->items()->delete();
            foreach ($ids as $id) {
                /** @var ReadyClaimVisit $row */
                $row = $ready->get($id);
                $claim->items()->create([
                    'sim_visit_id' => $row->visit->id,
                    'sim_bill_id' => $row->bill->id,
                    'bill_amount' => (float) $row->bill->total_amount,
                    'guarantor_amount' => $row->guarantorShare,
                ]);
            }

            $claim->update([
                'guarantor_amount' => round($ready->only($ids)->sum(fn (ReadyClaimVisit $row) => $row->guarantorShare), 2),
                'notes' => FinanceRules::text(isset($data['notes']) ? (string) $data['notes'] : $claim->notes),
            ]);

            $this->sim->activity->log($event, ($event === 'claim_prepared' ? 'Menyusun' : 'Mengubah')." berkas klaim {$claim->claim_number} {$payer->name} ({$kind->label()}, ".count($ids).' kunjungan)', $claim, [
                'payer' => $payer->code,
                'service_month' => $month->format('Y-m'),
                'visits' => count($ids),
                'guarantor_amount' => (float) $claim->guarantor_amount,
            ]);

            return $claim;
        });
    }

    private function month(string $value): CarbonImmutable
    {
        if (preg_match('/^\d{4}-\d{2}$/', $value) !== 1) {
            throw new BusinessRuleException('Pilih bulan pelayanan.');
        }

        $month = CarbonImmutable::createFromFormat('!Y-m', $value)->startOfMonth();
        if ($month->gt(CarbonImmutable::now()->startOfMonth())) {
            throw new BusinessRuleException('Bulan pelayanan tidak boleh melewati bulan berjalan.');
        }

        return $month;
    }
}
