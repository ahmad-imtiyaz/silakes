<?php

namespace App\Actions\Lab\Quality;

use App\Enums\LabSurveyStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\LabSurvey;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * Membuka survei (draf → dibuka), menutupnya (dibuka → ditutup, terhitung indikator 6), atau menghapus draf.
 */
class SetLabSurveyStatus
{
    public function open(LabSurvey $survey, User $by): LabSurvey
    {
        Gate::forUser($by)->authorize('manage-lab-quality');
        if ($survey->status !== LabSurveyStatus::Draft) {
            throw new BusinessRuleException('Hanya survei draf yang bisa dibuka.');
        }
        if ($survey->closes_on !== null && $survey->closes_on->lt(today())) {
            throw new BusinessRuleException('Tanggal tutup survei sudah lewat. Ubah tanggalnya dulu.');
        }
        $survey->update(['status' => LabSurveyStatus::Open]);
        activity('app')->event('lab_survey_opened')->causedBy($by)->performedOn($survey)->log("Survei kepuasan dibuka: {$survey->title}");

        return $survey;
    }

    public function close(LabSurvey $survey, User $by): LabSurvey
    {
        Gate::forUser($by)->authorize('manage-lab-quality');
        if ($survey->status !== LabSurveyStatus::Open) {
            throw new BusinessRuleException('Hanya survei yang sedang dibuka yang bisa ditutup.');
        }
        $survey->update(['status' => LabSurveyStatus::Closed, 'closed_at' => now()]);
        activity('app')->event('lab_survey_closed')->causedBy($by)->performedOn($survey)
            ->withProperties(['responses' => $survey->responses()->count()])->log("Survei kepuasan ditutup: {$survey->title}");

        return $survey;
    }

    public function delete(LabSurvey $survey, User $by): void
    {
        Gate::forUser($by)->authorize('manage-lab-quality');
        if ($survey->status !== LabSurveyStatus::Draft) {
            throw new BusinessRuleException('Hanya survei draf yang bisa dihapus.');
        }
        $survey->delete();
    }
}
