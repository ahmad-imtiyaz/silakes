<?php

namespace App\Grading;

use App\Enums\SubmissionStatus;
use App\Models\PracticumSession;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;

/**
 * Pasangan (mahasiswa, sesi) yang sudah dinilai, bahan analitik nilai (rancangan 17 bagian C & D).
 *
 * - Nilai = nilai akhir mahasiswa di sesi itu, termasuk penyesuaian per anggota (`Submission::scoreFor`).
 * - Hanya hasil kerja berstatus Dinilai, dan hanya anggota ruang yang masih terdaftar di kelas sesi itu
 *   (sama dengan baris rekap nilai per sesi, `GradeRecap`).
 * - Setiap pasangan membawa CPMK skenario sesinya: nilai sesi masuk ke setiap CPMK itu (Keputusan 3).
 */
final readonly class GradedScores
{
    /**
     * @param  list<array{class_id: int, session_id: int, user_id: int, score: float, cpmk_ids: list<int>}>  $entries
     */
    public function __construct(public array $entries) {}

    /**
     * @param  Collection<int, PracticumSession>  $sessions
     */
    public static function forSessions(Collection $sessions): self
    {
        if ($sessions->isEmpty()) {
            return new self([]);
        }

        $sessions = (new EloquentCollection($sessions->all()))->loadMissing(['scenario.cpmks:id', 'practicumClass.students:id']);
        $byId = $sessions->keyBy('id');

        $submissions = Submission::query()
            ->where('status', SubmissionStatus::Graded)
            ->whereHas('workspace', fn ($q) => $q->whereIn('practicum_session_id', $byId->keys()))
            ->with(['workspace:id,practicum_session_id', 'workspace.memberUsers:id', 'memberAdjustments'])
            ->get();

        $entries = [];
        foreach ($submissions as $submission) {
            /** @var PracticumSession $session */
            $session = $byId[$submission->workspace->practicum_session_id];
            $enrolled = $session->practicumClass->students->modelKeys();
            $cpmkIds = array_map('intval', $session->scenario->cpmks->modelKeys());

            foreach ($submission->workspace->memberUsers as $member) {
                $score = $submission->scoreFor($member);

                if ($score === null || ! in_array($member->id, $enrolled, true)) {
                    continue;
                }

                $entries[] = [
                    'class_id' => (int) $session->practicum_class_id,
                    'session_id' => (int) $session->id,
                    'user_id' => (int) $member->id,
                    'score' => $score,
                    'cpmk_ids' => $cpmkIds,
                ];
            }
        }

        return new self($entries);
    }

    /**
     * @param  callable(array{class_id: int, session_id: int, user_id: int, score: float, cpmk_ids: list<int>}): bool  $keep
     */
    public function where(callable $keep): self
    {
        return new self(array_values(array_filter($this->entries, $keep)));
    }

    public function forClass(int $classId): self
    {
        return $this->where(fn (array $e) => $e['class_id'] === $classId);
    }

    public function forCpmk(int $cpmkId): self
    {
        return $this->where(fn (array $e) => in_array($cpmkId, $e['cpmk_ids'], true));
    }

    public function forStudent(User|int $student): self
    {
        $id = $student instanceof User ? $student->id : $student;

        return $this->where(fn (array $e) => $e['user_id'] === $id);
    }

    public function score(int $sessionId, int $userId): ?float
    {
        foreach ($this->entries as $entry) {
            if ($entry['session_id'] === $sessionId && $entry['user_id'] === $userId) {
                return $entry['score'];
            }
        }

        return null;
    }

    public function count(): int
    {
        return count($this->entries);
    }

    public function isEmpty(): bool
    {
        return $this->entries === [];
    }

    /** Rata-rata nilai semua pasangan, dua desimal. */
    public function average(): ?float
    {
        return self::mean(array_column($this->entries, 'score'));
    }

    public function studentCount(): int
    {
        return count(array_unique(array_column($this->entries, 'user_id')));
    }

    public function sessionCount(): int
    {
        return count(array_unique(array_column($this->entries, 'session_id')));
    }

    /**
     * Nilai praktikum per mahasiswa per kelas = rata-rata sesi yang dinilai, tanpa bobot.
     *
     * @return array<string, float> kunci "kelas:mahasiswa"
     */
    public function practicumScores(): array
    {
        $grouped = [];
        foreach ($this->entries as $entry) {
            $grouped[$entry['class_id'].':'.$entry['user_id']][] = $entry['score'];
        }

        return array_map(fn (array $scores) => (float) self::mean($scores), $grouped);
    }

    /**
     * @param  array<array-key, float>  $values
     */
    public static function mean(array $values): ?float
    {
        return $values === [] ? null : round(array_sum($values) / count($values), 2);
    }
}
