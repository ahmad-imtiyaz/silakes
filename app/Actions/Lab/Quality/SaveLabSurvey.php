<?php

namespace App\Actions\Lab\Quality;

use App\Enums\LabSurveyAudience;
use App\Enums\LabSurveyStatus;
use App\Exceptions\BusinessRuleException;
use App\Lab\Quality\LabQualityDefaults;
use App\Models\LabSurvey;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Menyusun survei kepuasan (draf). Pertanyaan skala 1–5 ditulis satu per baris (bawaan dari templat layanan lab);
 * satu pertanyaan saran isian bebas selalu ditambahkan di akhir.
 */
class SaveLabSurvey
{
    /**
     * @param  array<string, mixed>  $input  title, academic_term_id, audience, opens_on, closes_on, questions (teks, satu per baris)
     */
    public function handle(?LabSurvey $survey, array $input, User $by): LabSurvey
    {
        Gate::forUser($by)->authorize('manage-lab-quality');
        if ($survey !== null && $survey->status !== LabSurveyStatus::Draft) {
            throw new BusinessRuleException('Survei yang sudah dibuka tidak bisa diubah.');
        }

        $data = Validator::make($input, [
            'title' => ['required', 'string', 'min:5', 'max:200'],
            'academic_term_id' => ['required', 'integer', Rule::exists('academic_terms', 'id')],
            'audience' => ['required', Rule::enum(LabSurveyAudience::class)],
            'opens_on' => ['nullable', 'date_format:Y-m-d'],
            'closes_on' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:opens_on'],
            'questions' => ['required', 'string', 'max:3000'],
        ], ['closes_on.after_or_equal' => 'Tanggal tutup harus sama atau sesudah tanggal buka.'], [
            'title' => 'judul', 'academic_term_id' => 'semester', 'audience' => 'sasaran', 'opens_on' => 'tanggal buka', 'closes_on' => 'tanggal tutup', 'questions' => 'pertanyaan',
        ])->validate();

        $lines = array_values(array_filter(array_map(fn (string $l) => mb_substr(trim($l), 0, 200), preg_split('/\R/', (string) $data['questions']) ?: [])));
        if (count($lines) < 3 || count($lines) > 15) {
            throw new BusinessRuleException('Tulis 3–15 pertanyaan skala, satu per baris.');
        }
        $questions = array_map(fn (string $text, int $i) => ['key' => 'q'.($i + 1), 'text' => $text, 'type' => 'scale'], $lines, array_keys($lines));
        $questions[] = collect(LabQualityDefaults::SURVEY_QUESTIONS)->firstWhere('type', 'text');

        $fields = [
            'title' => trim((string) $data['title']),
            'academic_term_id' => (int) $data['academic_term_id'],
            'audience' => $data['audience'],
            'opens_on' => $data['opens_on'] ?? null ?: null,
            'closes_on' => $data['closes_on'] ?? null ?: null,
            'questions' => $questions,
        ];

        if ($survey !== null) {
            $survey->update($fields);

            return $survey;
        }

        $survey = LabSurvey::query()->create([...$fields, 'status' => LabSurveyStatus::Draft, 'created_by' => $by->id]);
        activity('app')->event('lab_survey_created')->causedBy($by)->performedOn($survey)->log("Survei kepuasan disusun: {$survey->title}");

        return $survey;
    }

    /** Teks pertanyaan skala bawaan (satu per baris) untuk formulir. */
    public static function defaultQuestionText(): string
    {
        return collect(LabQualityDefaults::SURVEY_QUESTIONS)->where('type', 'scale')->pluck('text')->implode("\n");
    }
}
