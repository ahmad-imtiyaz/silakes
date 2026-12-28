<?php

namespace App\Actions\Simulation\Hr;

use App\Enums\EmployeeDocumentType;
use App\Enums\SimAbility;
use App\Enums\VerificationStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimEmployee;
use App\Models\Simulation\SimEmployeeDocument;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Bagian SDM mencatat dokumen pegawai (kontrak, ijazah, sertifikat, STR, SIP, izin lain). Dokumen baru
 * berstatus menunggu verifikasi. Perpanjangan dicatat sebagai dokumen baru; yang lama tetap tersimpan.
 * Berkasnya tidak diunggah (rancangan 13: hanya dicatat dan diverifikasi).
 */
class RecordEmployeeDocument
{
    public function __construct(private SimContext $sim) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(SimEmployee $employee, array $data): SimEmployeeDocument
    {
        $this->sim->authorize(SimAbility::ManageEmployees);
        $this->sim->assertInWorkspace($employee);

        $type = EmployeeDocumentType::tryFrom((string) ($data['type'] ?? '')) ?? throw new BusinessRuleException('Pilih jenis dokumen.');
        $name = HrRules::text($data['name'] ?? null, 255) ?? $type->label();
        $number = HrRules::text($data['number'] ?? null, 100) ?? throw new BusinessRuleException('Tulis nomor dokumen.');
        $issued = HrRules::date($data['issued_on'] ?? null, 'tanggal terbit');
        $expires = HrRules::isBlank($data['expires_on'] ?? null) ? null : HrRules::date($data['expires_on'], 'tanggal akhir');

        if ($issued->isAfter(now())) {
            throw new BusinessRuleException('Tanggal terbit tidak boleh di masa depan.');
        }

        if ($expires !== null && $expires->lte($issued)) {
            throw new BusinessRuleException('Tanggal akhir harus setelah tanggal terbit.');
        }

        return DB::transaction(function () use ($employee, $type, $name, $number, $issued, $expires, $data): SimEmployeeDocument {
            $duplicate = SimEmployeeDocument::query()
                ->where('sim_employee_id', $employee->id)
                ->where('type', $type->value)
                ->where('number', $number)
                ->where('verification_status', '!=', VerificationStatus::Rejected->value)
                ->exists();

            if ($duplicate) {
                throw new BusinessRuleException("{$type->label()} nomor {$number} milik {$employee->name} sudah tercatat.");
            }

            $document = SimEmployeeDocument::query()->create([
                'sim_employee_id' => $employee->id,
                'type' => $type,
                'name' => $name,
                'number' => $number,
                'issued_on' => $issued->toDateString(),
                'expires_on' => $expires?->toDateString(),
                'verification_status' => VerificationStatus::Pending,
                'notes' => HrRules::text($data['notes'] ?? null),
                'recorded_by' => auth()->id(),
            ]);

            $this->sim->activity->log('employee_document_recorded', "Mencatat {$name} {$number} milik {$employee->employee_number} {$employee->name}", $document, [
                'type' => $type->value,
                'expires_on' => $expires?->toDateString(),
            ]);

            return $document;
        });
    }
}
