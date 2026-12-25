<?php

namespace App\Policies;

use App\Enums\AppRole;
use App\Models\Rubric;
use App\Models\User;

/**
 * Templat rubrik: semua dosen bisa melihat dan menyalin; hanya pemiliknya yang bisa mengubah/menghapus.
 * Skenario selalu memakai salinan, jadi mengubah templat tidak mengubah skenario atau nilai lama.
 */
class RubricPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(AppRole::Dosen->value);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(AppRole::Dosen->value);
    }

    public function duplicate(User $user, Rubric $rubric): bool
    {
        return $user->hasRole(AppRole::Dosen->value) && $rubric->is_template;
    }

    public function update(User $user, Rubric $rubric): bool
    {
        return $rubric->is_template && $rubric->owner_id === $user->id;
    }

    public function delete(User $user, Rubric $rubric): bool
    {
        return $this->update($user, $rubric);
    }
}
