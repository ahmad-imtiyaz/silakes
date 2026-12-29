<?php

namespace App\Grading;

use App\Enums\SessionStatus;
use App\Enums\SubmissionStatus;
use App\Models\Submission;
use Illuminate\Support\Carbon;
use Throwable;

/**
 * Umpan balik otomatis ke mahasiswa (rancangan 17 bagian B, keputusan user 29 Des 2026).
 *
 * - Saat hasil kerja dikumpulkan (oleh kelompok atau otomatis saat sesi ditutup), kunci jawaban yang sudah
 *   disaring per unit + peran skenario dibekukan ke `submissions.auto_feedback` ("salinan keluaran untuk penilaian").
 * - Cuplikan dihapus saat hasil dikembalikan dosen atau ruang di-reset, lalu dibuat lagi saat dikumpulkan ulang.
 * - Mahasiswa melihatnya setelah sesi ditutup, bila dosen tidak mematikannya di skenario. Isinya lengkap:
 *   status + hasil kelompok + yang diharapkan.
 */
final class AutoFeedback
{
    /** Label status untuk mahasiswa ("Periksa manual" dosen menjadi "Diperiksa dosen"). */
    public const STUDENT_STATUSES = [
        'match' => ['label' => 'Sesuai', 'tone' => 'success'],
        'mismatch' => ['label' => 'Belum sesuai', 'tone' => 'danger'],
        'pending' => ['label' => 'Belum dikerjakan', 'tone' => 'gray'],
        'info' => ['label' => 'Catatan', 'tone' => 'info'],
        'manual' => ['label' => 'Diperiksa dosen', 'tone' => 'warning'],
    ];

    /**
     * Membekukan kunci jawaban yang relevan dengan skenario. Kegagalan menghitung tidak boleh
     * menggagalkan pengumpulan, jadi dicatat ke log lalu dilewati.
     */
    public function capture(Submission $submission): void
    {
        $workspace = $submission->workspace;

        try {
            $key = new AnswerKey($workspace);
            $rows = $key->available() ? $key->scoped() : [];
        } catch (Throwable $e) {
            report($e);

            return;
        }

        $submission->forceFill(['auto_feedback' => [
            'taken_at' => now()->toIso8601String(),
            'rows' => array_map(fn (array $row) => [
                'key' => $row['key'],
                'unit' => $row['unit'],
                'title' => $row['title'],
                'expected' => $row['expected'],
                'actual' => $row['actual'],
                'status' => $row['status'],
            ], $rows),
        ]])->save();
    }

    public function clear(Submission $submission): void
    {
        if ($submission->auto_feedback !== null) {
            $submission->forceFill(['auto_feedback' => null])->save();
        }
    }

    /**
     * Apakah umpan balik sudah boleh dilihat anggota: skenario tidak mematikannya, sesi sudah ditutup,
     * dan hasil kerja sudah dikumpulkan atau dinilai.
     */
    public function released(Submission $submission): bool
    {
        $session = $submission->workspace->session;

        return (bool) $session->scenario->show_auto_feedback
            && in_array($session->status, [SessionStatus::Closed, SessionStatus::Evaluated], true)
            && in_array($submission->status, [SubmissionStatus::Submitted, SubmissionStatus::Graded], true);
    }

    /**
     * Umpan balik untuk ditampilkan ke mahasiswa, atau null bila belum boleh dilihat / paket tanpa kunci jawaban.
     * Hasil kerja yang dikumpulkan sebelum fitur ini ada dibekukan saat pertama kali dibuka.
     *
     * @return ?array{taken_at: Carbon, rows: list<array{key: string, unit: string, title: string, expected: string, actual: string, status: string}>, tally: array<string, int>}
     */
    public function for(Submission $submission): ?array
    {
        if (! $this->released($submission)) {
            return null;
        }

        if ($submission->auto_feedback === null && $submission->workspace->seeded_at !== null) {
            $this->capture($submission);
        }

        $rows = $submission->auto_feedback['rows'] ?? [];
        if ($rows === []) {
            return null;
        }

        return [
            'taken_at' => Carbon::parse($submission->auto_feedback['taken_at']),
            'rows' => $rows,
            'tally' => AnswerKey::count($rows),
        ];
    }
}
