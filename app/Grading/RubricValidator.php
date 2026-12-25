<?php

namespace App\Grading;

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Validator as ValidatorInstance;

/**
 * Aturan isian rubrik (Panduan Bab 6.4): 1–8 kriteria, bobot bulat 1–100 dengan total tepat 100%,
 * dan deskriptor untuk setiap skor 1–4. Dipakai wizard skenario dan halaman templat rubrik.
 */
final class RubricValidator
{
    public const MAX_CRITERIA = 8;

    /**
     * @param  array<int, mixed>  $criteria
     * @param  array<string, mixed>  $extra  data tambahan yang ikut divalidasi (mis. nama templat)
     * @param  array<string, mixed>  $extraRules
     * @param  array<string, string>  $extraAttributes
     * @return array<string, mixed> data tervalidasi; kunci "criteria" berisi list kriteria
     */
    public static function validate(array $criteria, array $extra = [], array $extraRules = [], array $extraAttributes = []): array
    {
        $criteria = array_values($criteria);
        $levelRules = [];
        foreach (range(1, RubricCopier::SCALE) as $score) {
            $levelRules["criteria.*.levels.{$score}"] = ['required', 'string', 'max:300'];
        }

        return Validator::make(['criteria' => $criteria, ...$extra], [
            'criteria' => ['required', 'array', 'min:1', 'max:'.self::MAX_CRITERIA],
            'criteria.*.name' => ['required', 'string', 'max:120'],
            'criteria.*.weight' => ['required', 'integer', 'min:1', 'max:100'],
            ...$levelRules,
            ...$extraRules,
        ], [
            'criteria.required' => 'Tambahkan minimal satu kriteria.',
            'criteria.min' => 'Tambahkan minimal satu kriteria.',
            'criteria.max' => 'Kriteria maksimal '.self::MAX_CRITERIA.'.',
            'criteria.*.levels.*.required' => 'Deskriptor skor ini wajib diisi.',
        ], [
            'criteria.*.name' => 'nama kriteria',
            'criteria.*.weight' => 'bobot',
            ...$extraAttributes,
        ])->after(function (ValidatorInstance $validator) use ($criteria) {
            $total = self::totalWeight($criteria);

            if ($total !== 100) {
                $validator->errors()->add('criteria', "Total bobot harus 100%. Sekarang {$total}%.");
            }
        })->validate();
    }

    /**
     * @param  array<int, mixed>  $criteria
     */
    public static function totalWeight(array $criteria): int
    {
        return array_sum(array_map(
            fn ($criterion) => is_array($criterion) && is_numeric($criterion['weight'] ?? null) ? (int) $criterion['weight'] : 0,
            $criteria,
        ));
    }
}
