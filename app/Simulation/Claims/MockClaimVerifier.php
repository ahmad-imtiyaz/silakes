<?php

namespace App\Simulation\Claims;

use App\Enums\ClaimCareType;
use App\Enums\ClaimResult;
use App\Enums\ClaimStatus;
use App\Enums\CodeKind;
use App\Enums\MedicalRecordStatus;
use App\Enums\PayerType;
use App\Models\Simulation\SimClaim;
use App\Models\Simulation\SimClaimItem;
use App\Models\Simulation\SimRecordCode;
use App\Models\Simulation\SimVisit;
use App\Models\SimWorkspace;

/**
 * Verifikator klaim tiruan (rancangan 20 bagian F), deterministik dan tanpa sambungan keluar:
 *
 * - VK-1 kepesertaan aktif (JKN tiruan; daftar kartu tidak aktif di paket) → gagal: tidak layak
 * - VK-2 kunjungan belum diklaim di berkas lain yang layak/tidak layak → gagal: tidak layak (klaim ganda)
 * - VK-3 RME kunjungan sudah final → gagal: pending
 * - VK-4 ada kode diagnosis utama dan (JKN) masuk kelompok kasus latihan → gagal: pending
 * - VK-5 rawat inap: pasien sudah pulang → gagal: pending
 *
 * Jumlah disetujui kunjungan layak: JKN = tarif paket latihan; asuransi = bagian penjamin.
 */
final class MockClaimVerifier implements ClaimVerifier
{
    public function __construct(private ClaimTariffs $tariffs) {}

    public function verify(SimWorkspace $workspace, SimClaim $claim, SimVisit $visit, float $guarantorShare): ClaimVerification
    {
        $visit->loadMissing(['patient', 'payer', 'admission.occupancies.bed', 'medicalRecord.codes.referenceCode']);
        $jkn = $visit->payer?->type === PayerType::JknMock || $claim->payer?->type === PayerType::JknMock;
        $code = $this->primaryDiagnosis($visit);
        $tariff = $jkn ? $this->tariffs->find($visit, $code) : null;
        $reasons = [];

        // VK-1
        $card = (string) $visit->patient?->jkn_number;
        $inactive = $jkn ? (self::inactiveCards($workspace)[$card] ?? null) : null;
        $reasons[] = $inactive === null
            ? ['code' => 'VK-1', 'passed' => true, 'message' => $jkn ? "Kepesertaan JKN tiruan kartu {$card} aktif." : 'Kepesertaan asuransi tiruan aktif.']
            : ['code' => 'VK-1', 'passed' => false, 'message' => "Kartu JKN tiruan {$card} tidak aktif ({$inactive}); klaim tidak layak dan menjadi tanggungan pasien."];

        // VK-2
        $other = SimClaimItem::query()
            ->with('claim')
            ->where('sim_visit_id', $visit->id)
            ->where('sim_claim_id', '!=', $claim->id)
            ->whereIn('result', [ClaimResult::Eligible->value, ClaimResult::Rejected->value])
            ->whereHas('claim', fn ($query) => $query->where('status', '!=', ClaimStatus::Draft->value))
            ->first();
        $reasons[] = $other === null
            ? ['code' => 'VK-2', 'passed' => true, 'message' => 'Kunjungan belum pernah diklaim di berkas lain.']
            : ['code' => 'VK-2', 'passed' => false, 'message' => "Kunjungan sudah diklaim di berkas {$other->claim?->claim_number} (hasil {$other->result?->label()}); klaim ganda tidak layak."];

        // VK-3
        $record = $visit->medicalRecord;
        $reasons[] = $record?->status === MedicalRecordStatus::Final
            ? ['code' => 'VK-3', 'passed' => true, 'message' => 'RME kunjungan sudah final.']
            : ['code' => 'VK-3', 'passed' => false, 'message' => 'RME kunjungan belum final ('.($record?->status?->label() ?? 'belum ada').'); lengkapi dan finalkan di Rekam Medis, lalu ajukan di berkas susulan.'];

        // VK-4
        $reasons[] = match (true) {
            $code === null => ['code' => 'VK-4', 'passed' => false, 'message' => 'Belum ada kode diagnosis utama di RME.'],
            $jkn && $tariff === null => ['code' => 'VK-4', 'passed' => false, 'message' => "Kode diagnosis utama {$code} tidak masuk kelompok kasus latihan untuk ".ClaimTariffs::careType($visit)->label().'.'],
            default => ['code' => 'VK-4', 'passed' => true, 'message' => $tariff !== null ? "Kode {$code} masuk kelompok {$tariff->label()}." : "Kode diagnosis utama {$code} tercatat."],
        };

        // VK-5
        $inpatient = ClaimTariffs::careType($visit) === ClaimCareType::Inpatient;
        $reasons[] = match (true) {
            ! $inpatient => ['code' => 'VK-5', 'passed' => true, 'message' => 'Rawat jalan; tidak perlu tanggal pulang.'],
            $visit->admission?->discharged_at !== null => ['code' => 'VK-5', 'passed' => true, 'message' => 'Pasien rawat inap sudah pulang ('.$visit->admission->discharged_at->translatedFormat('d M Y').').'],
            default => ['code' => 'VK-5', 'passed' => false, 'message' => 'Pasien rawat inap belum pulang; klaim diajukan setelah pasien pulang.'],
        };

        $failed = array_column(array_filter($reasons, fn (array $reason) => ! $reason['passed']), 'code');
        $result = match (true) {
            array_intersect($failed, ['VK-1', 'VK-2']) !== [] => ClaimResult::Rejected,
            $failed !== [] => ClaimResult::Pending,
            default => ClaimResult::Eligible,
        };

        $approved = $result === ClaimResult::Eligible ? round($jkn ? (float) $tariff?->amount : $guarantorShare, 2) : 0.0;
        $difference = $result === ClaimResult::Eligible ? round($approved - $guarantorShare, 2) : 0.0;

        return new ClaimVerification($result, $reasons, $tariff, $code, $approved, $difference);
    }

    /**
     * Kartu JKN tiruan tidak aktif dari paket data (payload.mock_services.jkn_inactive), sama dengan cek kepesertaan
     * di Pendaftaran.
     *
     * @return array<string, string> nomor kartu => keterangan
     */
    public static function inactiveCards(SimWorkspace $workspace): array
    {
        $cards = [];

        foreach ((array) (($workspace->datasetPayload()['mock_services'] ?? [])['jkn_inactive'] ?? []) as $card) {
            if (is_array($card) && isset($card['card_number'])) {
                $cards[(string) $card['card_number']] = (string) ($card['reason'] ?? 'Tidak aktif (tiruan)');
            }
        }

        return $cards;
    }

    private function primaryDiagnosis(SimVisit $visit): ?string
    {
        /** @var SimRecordCode|null $code */
        $code = $visit->medicalRecord?->codes
            ->first(fn (SimRecordCode $code) => $code->is_primary && $code->kind === CodeKind::Diagnosis);

        return $code?->referenceCode?->code;
    }
}
