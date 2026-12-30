<?php

namespace App\Actions\Lab\Quality;

use App\Enums\AppRole;
use App\Exceptions\BusinessRuleException;
use App\Models\LabSurvey;
use App\Models\LabSurveyResponse;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Mahasiswa/dosen mengisi survei kepuasan sekali. Semua pertanyaan skala wajib (1–5); saran boleh kosong.
 */
class SubmitLabSurveyResponse
{
    /**
     * @param  array<string, mixed>  $answers  key pertanyaan => nilai
     */
    public function handle(LabSurvey $survey, array $answers, User $by, AppRole $role): LabSurveyResponse
    {
        Gate::forUser($by)->authorize('fill-lab-survey');
        abort_unless($by->hasRole($role->value) && $survey->targets($role), 403, 'Survei ini bukan untuk peran Anda.');
        if (! $survey->isAcceptingResponses()) {
            throw new BusinessRuleException('Survei ini sedang tidak menerima jawaban.');
        }
        if ($survey->responses()->where('user_id', $by->id)->exists()) {
            throw new BusinessRuleException('Anda sudah mengisi survei ini. Terima kasih!');
        }

        $clean = [];
        $errors = [];
        foreach ($survey->questions as $question) {
            $key = (string) $question['key'];
            $value = $answers[$key] ?? null;
            if (($question['type'] ?? 'scale') === 'scale') {
                if (! is_numeric($value) || (int) $value < 1 || (int) $value > 5) {
                    $errors["answers.{$key}"] = 'Pilih nilai 1–5.';

                    continue;
                }
                $clean[$key] = (int) $value;
            } else {
                $text = mb_substr(trim((string) $value), 0, 1000);
                if ($text !== '') {
                    $clean[$key] = $text;
                }
            }
        }
        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        try {
            return $survey->responses()->create(['user_id' => $by->id, 'respondent_role' => $role->value, 'answers' => $clean, 'submitted_at' => now()]);
        } catch (UniqueConstraintViolationException) {
            throw new BusinessRuleException('Anda sudah mengisi survei ini. Terima kasih!');
        }
    }
}
