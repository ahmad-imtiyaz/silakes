<?php

namespace App\Actions\Backup;

use App\Backup\RestoreTester;
use App\Enums\BackupStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Backup;
use App\Models\RestoreTest;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * Uji pemulihan pada ruang uji (dokumen Bu Arum: "Uji pemulihan pada ruang uji sebelum data cadangan
 * dipakai untuk memulihkan sesi praktik"). Hasilnya = catatan uji pemulihan.
 */
class RunRestoreTest
{
    public const NOTES_MAX = 1000;

    public function __construct(private RestoreTester $tester) {}

    public function handle(Backup $backup, ?User $by, ?string $notes = null): RestoreTest
    {
        if ($by !== null) {
            Gate::forUser($by)->authorize('manage-backups');
        }

        if ($backup->status !== BackupStatus::Completed) {
            throw new BusinessRuleException('Cadangan ini gagal dibuat sehingga tidak bisa diuji.');
        }

        if (! $backup->fileExists()) {
            throw new BusinessRuleException('Berkas cadangan tidak ditemukan di penyimpanan.');
        }

        $notes = trim((string) $notes);
        if (mb_strlen($notes) > self::NOTES_MAX) {
            throw new BusinessRuleException('Catatan uji paling banyak '.self::NOTES_MAX.' karakter.');
        }

        // Uji memulihkan seluruh basis data ke ruang uji; beri waktu lebih untuk cadangan besar. Hanya menaikkan
        // batas: proses tanpa batas (0, mis. CLI/test) tidak diberi batas baru.
        $limit = (int) ini_get('max_execution_time');
        if ($limit > 0 && $limit < 300 && function_exists('set_time_limit')) {
            @set_time_limit(300);
        }

        $result = $this->tester->run($backup->absolutePath());

        $test = $backup->restoreTests()->create([
            'status' => $result['status'],
            'checks' => $result['checks'],
            'tables' => $result['tables'],
            'duration_ms' => $result['duration_ms'],
            'notes' => $notes === '' ? null : $notes,
            'tested_by' => $by?->id,
        ]);

        activity('app')->event('backup_tested')->causedBy($by)->performedOn($test)
            ->withProperties(['file' => $backup->file_name, 'status' => $result['status']->value])
            ->log("Uji pemulihan {$backup->file_name}: {$result['status']->label()}");

        return $test;
    }
}
