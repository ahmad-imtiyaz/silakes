<?php

namespace App\Lab\Quality;

use App\Enums\AppRole;
use App\Enums\LabSurveyStatus;
use App\Models\LabSurvey;
use App\Models\LabSurveyResponse;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Survei kepuasan lab yang sedang dibuka untuk satu peran, dengan tanda sudah/belum diisi pengguna (beranda & halaman survei).
 */
final class OpenLabSurveys
{
    /**
     * @return Collection<int, LabSurvey> tiap survei membawa atribut `answered` (bool)
     */
    public static function for(User $user, AppRole $role): Collection
    {
        $answered = $user->id ? LabSurveyResponse::query()->where('user_id', $user->id)->pluck('lab_survey_id')->all() : [];

        return LabSurvey::query()->where('status', LabSurveyStatus::Open->value)->latest('id')->get()
            ->filter(fn (LabSurvey $s) => $s->targets($role) && $s->isAcceptingResponses())
            ->each(fn (LabSurvey $s) => $s->setAttribute('answered', in_array($s->id, $answered, true)))
            ->values();
    }

    /** Jumlah survei dibuka yang belum diisi (kartu beranda). */
    public static function pending(User $user, AppRole $role): int
    {
        return self::for($user, $role)->where('answered', false)->count();
    }
}
