<?php

namespace App\Actions\Simulation\Quality;

use App\Enums\AuditStatus;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimAudit;
use App\Simulation\SimContext;

/**
 * Melaporkan audit: semua sel daftar periksa (sampel × kriteria) sudah diisi dan kesimpulan ditulis.
 * Setelah dilaporkan, hasil dibekukan; temuan masih bisa ditambah dan ditindaklanjuti.
 */
class ReportAudit
{
    public function __construct(private SimContext $sim) {}

    public function handle(SimAudit $audit, mixed $conclusion): SimAudit
    {
        $this->sim->authorize(SimAbility::ManageAudits);
        QualityRules::facility();
        $this->sim->assertInWorkspace($audit);

        if ($audit->status !== AuditStatus::InProgress) {
            throw new BusinessRuleException('Audit dilaporkan setelah daftar periksa diisi.');
        }

        $expected = $audit->criteria()->count() * $audit->samples()->count();
        $missing = $expected - $audit->results()->count();
        if ($missing > 0) {
            throw new BusinessRuleException("Masih ada {$missing} isian daftar periksa yang kosong.");
        }

        $audit->update([
            'conclusion' => QualityRules::required($conclusion, 'kesimpulan audit', 10, 3000),
            'status' => AuditStatus::Reported,
            'reported_by' => auth()->id(),
            'reported_at' => now(),
        ]);

        $this->sim->activity->log('audit_reported', "Melaporkan audit {$audit->audit_number}", $audit);

        return $audit;
    }
}
