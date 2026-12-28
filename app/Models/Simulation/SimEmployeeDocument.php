<?php

namespace App\Models\Simulation;

use App\Enums\EmployeeDocumentType;
use App\Enums\VerificationStatus;
use App\Models\Concerns\BelongsToWorkspace;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Dokumen pegawai fiktif (kontrak, ijazah, sertifikat, STR, SIP, izin lain) beserta verifikasinya.
 * Dokumen tanpa tanggal akhir tidak diberi pengingat. Pembaruan = dokumen baru; yang lama tetap tersimpan.
 */
#[Fillable(['sim_workspace_id', 'sim_employee_id', 'type', 'name', 'number', 'issued_on', 'expires_on', 'verification_status', 'notes', 'recorded_by', 'verified_by', 'verified_at', 'verification_note'])]
class SimEmployeeDocument extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => EmployeeDocumentType::class,
            'issued_on' => 'date',
            'expires_on' => 'date',
            'verification_status' => VerificationStatus::class,
            'verified_at' => 'datetime',
        ];
    }

    public function isVerified(): bool
    {
        return $this->verification_status === VerificationStatus::Verified;
    }

    /** Berlaku pada tanggal itu: sudah terbit dan (tanpa tanggal akhir atau belum lewat). */
    public function isValidOn(CarbonInterface $date): bool
    {
        return $this->issued_on->lte($date) && ($this->expires_on === null || $this->expires_on->gte($date->copy()->startOfDay()));
    }

    /**
     * @return BelongsTo<SimEmployee, $this>
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(SimEmployee::class, 'sim_employee_id')->withTrashed();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
