<?php

namespace App\Simulation\Hr;

use App\Enums\EmployeeDocumentType;
use App\Enums\VerificationStatus;
use App\Models\Simulation\SimEmployee;
use App\Models\Simulation\SimEmployeeDocument;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Register dokumen pegawai: keadaan tiap dokumen (berlaku, segera berakhir, kedaluwarsa, diganti),
 * pengingat, dokumen wajib yang belum ada, dan pemeriksaan "punya dokumen terverifikasi yang berlaku"
 * (dipakai jadwal dinas untuk SIP dan kompetensi).
 *
 * Dokumen "terkini" = dokumen terbaru (tanggal terbit, lalu id) yang tidak ditolak per pegawai, jenis,
 * dan nama dokumen. Dokumen yang lebih lama berstatus "diganti dokumen baru" dan tidak diingatkan.
 */
class EmployeeDocuments
{
    /**
     * Keadaan setiap dokumen dalam kumpulan (id dokumen => keadaan).
     *
     * @param  Collection<int, SimEmployeeDocument>  $documents
     * @return array<int, DocumentState>
     */
    public function states(Collection $documents, int $reminderDays, ?CarbonInterface $today = null): array
    {
        $today = CarbonImmutable::instance($today ?? now())->startOfDay();
        $current = $this->currentIds($documents);
        $states = [];

        foreach ($documents as $document) {
            $states[$document->id] = match (true) {
                $document->verification_status === VerificationStatus::Rejected => DocumentState::Rejected,
                ! in_array($document->id, $current, true) => DocumentState::Superseded,
                default => $this->dateState($document, $reminderDays, $today),
            };
        }

        return $states;
    }

    /** Keadaan menurut tanggal akhir saja (tanpa memperhatikan dokumen pengganti). */
    public function dateState(SimEmployeeDocument $document, int $reminderDays, CarbonInterface $today): DocumentState
    {
        $today = CarbonImmutable::instance($today)->startOfDay();

        if ($document->expires_on === null) {
            return DocumentState::NoEndDate;
        }

        if ($document->expires_on->lt($today)) {
            return DocumentState::Expired;
        }

        return $document->expires_on->lte($today->addDays($reminderDays)) ? DocumentState::Expiring : DocumentState::Valid;
    }

    /**
     * Daftar pengingat: dokumen terkini milik pegawai aktif yang kedaluwarsa atau segera berakhir,
     * urut dari tanggal akhir terdekat.
     *
     * @return Collection<int, SimEmployeeDocument>
     */
    public function reminders(int $reminderDays, ?CarbonInterface $today = null): Collection
    {
        $documents = SimEmployeeDocument::query()
            ->whereHas('employee', fn ($q) => $q->where('is_active', true))
            ->with('employee.serviceUnit')
            ->get();
        $states = $this->states($documents, $reminderDays, $today);

        return $documents
            ->filter(fn (SimEmployeeDocument $document) => $states[$document->id]->needsAction())
            ->sortBy(fn (SimEmployeeDocument $document) => $document->expires_on->timestamp ?? PHP_INT_MAX)
            ->values();
    }

    /**
     * Jenis dokumen wajib (sesuai profesi dan hubungan kerja) yang belum tercatat sama sekali
     * (atau hanya ada yang ditolak).
     *
     * @return list<EmployeeDocumentType>
     */
    public function missingRequired(SimEmployee $employee, HrSettings $settings): array
    {
        $present = $employee->documents
            ->where('verification_status', '!=', VerificationStatus::Rejected)
            ->map(fn (SimEmployeeDocument $document) => $document->type)
            ->all();

        return array_values(array_filter(
            $settings->requiredDocuments($employee->profession, $employee->employment_type),
            fn (EmployeeDocumentType $type) => ! in_array($type, $present, true),
        ));
    }

    /**
     * Pegawai punya dokumen jenis itu (opsional: nama mengandung teks, mis. "BTCLS") yang sudah
     * terverifikasi dan berlaku pada tanggal tersebut.
     */
    public function hasValid(SimEmployee $employee, EmployeeDocumentType $type, CarbonInterface $date, ?string $name = null): bool
    {
        return $employee->documents
            ->contains(fn (SimEmployeeDocument $document) => $document->type === $type
                && $document->isVerified()
                && ($name === null || str_contains(mb_strtolower($document->name), mb_strtolower($name)))
                && $document->isValidOn($date));
    }

    /**
     * @param  Collection<int, SimEmployeeDocument>  $documents
     * @return list<int>
     */
    private function currentIds(Collection $documents): array
    {
        return array_values($documents
            ->where('verification_status', '!=', VerificationStatus::Rejected)
            ->groupBy(fn (SimEmployeeDocument $document) => $document->sim_employee_id.'|'.$document->type->value.'|'.mb_strtolower(trim($document->name)))
            ->map(fn (Collection $group) => $group->sortBy([
                fn (SimEmployeeDocument $a, SimEmployeeDocument $b) => $b->issued_on <=> $a->issued_on,
                fn (SimEmployeeDocument $a, SimEmployeeDocument $b) => $b->id <=> $a->id,
            ])->first()->id)
            ->all());
    }
}
