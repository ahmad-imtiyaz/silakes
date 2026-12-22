<?php

namespace App\Policies;

use App\Enums\AppRole;
use App\Enums\SessionStatus;
use App\Enums\SubmissionStatus;
use App\Models\Submission;
use App\Models\User;

/**
 * Pengumpulan hasil kerja: anggota mengerjakan & mengumpulkan, dosen pengampu menilai.
 */
class SubmissionPolicy
{
    public function view(User $user, Submission $submission): bool
    {
        $workspace = $submission->workspace;

        return $workspace->hasMember($user)
            || $workspace->isSupervisedBy($user)
            || $user->hasRole(AppRole::KepalaLab->value);
    }

    /**
     * Mencentang langkah, menulis refleksi, dan mengumpulkan: anggota, selama sesi berjalan
     * dan hasil belum dikumpulkan.
     */
    public function work(User $user, Submission $submission): bool
    {
        $workspace = $submission->workspace;

        return $workspace->session->status === SessionStatus::Running
            && $submission->status === SubmissionStatus::InProgress
            && $workspace->hasMember($user);
    }

    /**
     * Menilai dan mengembalikan untuk perbaikan: dosen pengampu kelas.
     */
    public function grade(User $user, Submission $submission): bool
    {
        return $submission->workspace->isSupervisedBy($user);
    }
}
