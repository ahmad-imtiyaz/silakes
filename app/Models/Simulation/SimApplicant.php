<?php

namespace App\Models\Simulation;

use App\Enums\ApplicantAdminStatus;
use App\Enums\ApplicantDecision;
use App\Enums\EducationLevel;
use App\Models\Concerns\BelongsToWorkspace;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Lamaran fiktif (PLM-) dari paket data yang masuk saat lowongan dibuka: data pendidikan, STR, pengalaman,
 * nilai tes tertulis tiruan, lalu hasil seleksi administrasi, nilai wawancara, nilai akhir, dan peringkat.
 */
#[Fillable(['sim_workspace_id', 'sim_staff_request_id', 'applicant_code', 'name', 'sex', 'education_level', 'education_field', 'str_profession', 'str_number', 'experience_years', 'profile_note', 'test_score', 'interview_brief', 'applied_on', 'admin_status', 'admin_checks', 'admin_note', 'screened_by', 'screened_at', 'interview_score', 'interview_note', 'interviewed_by', 'interviewed_at', 'final_score', 'rank', 'decision', 'sim_employee_id'])]
class SimApplicant extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'education_level' => EducationLevel::class,
            'experience_years' => 'integer',
            'test_score' => 'float',
            'applied_on' => 'date',
            'admin_status' => ApplicantAdminStatus::class,
            'admin_checks' => 'array',
            'screened_at' => 'datetime',
            'interview_score' => 'float',
            'interviewed_at' => 'datetime',
            'final_score' => 'float',
            'rank' => 'integer',
            'decision' => ApplicantDecision::class,
        ];
    }

    public function passedAdministration(): bool
    {
        return $this->admin_status === ApplicantAdminStatus::Passed;
    }

    /** Pendidikan ringkas, mis. "D3 Rekam Medis dan Informasi Kesehatan". */
    public function educationLabel(): string
    {
        return $this->education_level->label().' '.$this->education_field;
    }

    /**
     * @return BelongsTo<SimStaffRequest, $this>
     */
    public function staffRequest(): BelongsTo
    {
        return $this->belongsTo(SimStaffRequest::class, 'sim_staff_request_id');
    }

    /**
     * Pegawai baru yang terbentuk saat hasil seleksi disetujui.
     *
     * @return BelongsTo<SimEmployee, $this>
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(SimEmployee::class, 'sim_employee_id')->withTrashed();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function screener(): BelongsTo
    {
        return $this->belongsTo(User::class, 'screened_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function interviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'interviewed_by');
    }
}
