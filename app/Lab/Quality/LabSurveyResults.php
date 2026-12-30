<?php

namespace App\Lab\Quality;

use App\Models\LabSurvey;
use App\Models\LabSurveyResponse;

/**
 * Rekap survei kepuasan (anonim): jumlah respons per peran, rata-rata skala 1–5 per pertanyaan dan keseluruhan,
 * sebaran nilai, serta isian bebas tanpa nama.
 */
final class LabSurveyResults
{
    /** Pertanyaan dengan rata-rata di bawah angka ini ditandai perlu tindak lanjut. */
    public const LOW_SCORE = 3.5;

    /**
     * @return array{responses: int, by_role: array<string, int>, questions: list<array{key: string, text: string, average: float|null, count: int, distribution: array<int, int>, low: bool}>, average: float|null, comments: list<array{question: string, text: string}>}
     */
    public static function for(LabSurvey $survey): array
    {
        $responses = $survey->relationLoaded('responses') ? $survey->responses : $survey->responses()->get();
        $questions = [];
        $all = [];

        foreach ($survey->questions as $question) {
            if (($question['type'] ?? 'scale') !== 'scale') {
                continue;
            }
            $scores = $responses->map(fn (LabSurveyResponse $r) => $r->answers[$question['key']] ?? null)
                ->filter(fn ($v) => is_numeric($v) && (int) $v >= 1 && (int) $v <= 5)->map(fn ($v) => (int) $v)->values();
            $all = [...$all, ...$scores->all()];
            $average = $scores->isEmpty() ? null : round($scores->avg(), 2);
            $questions[] = [
                'key' => (string) $question['key'],
                'text' => (string) $question['text'],
                'average' => $average,
                'count' => $scores->count(),
                'distribution' => array_map(fn (int $n) => $scores->filter(fn (int $v) => $v === $n)->count(), array_combine([1, 2, 3, 4, 5], [1, 2, 3, 4, 5])),
                'low' => $average !== null && $average < self::LOW_SCORE,
            ];
        }

        $comments = [];
        foreach ($survey->questions as $question) {
            if (($question['type'] ?? 'scale') !== 'text') {
                continue;
            }
            foreach ($responses as $response) {
                $text = trim((string) ($response->answers[$question['key']] ?? ''));
                if ($text !== '') {
                    $comments[] = ['question' => (string) $question['text'], 'text' => $text];
                }
            }
        }

        return [
            'responses' => $responses->count(),
            'by_role' => $responses->countBy('respondent_role')->all(),
            'questions' => $questions,
            'average' => $all === [] ? null : round(array_sum($all) / count($all), 2),
            'comments' => $comments,
        ];
    }
}
