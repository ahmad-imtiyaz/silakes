<?php

namespace App\Console\Commands;

use App\Actions\Backup\RunRestoreTest;
use App\Exceptions\BusinessRuleException;
use App\Models\Backup;
use Illuminate\Console\Command;

/**
 * Uji pemulihan dari terminal (untuk cadangan besar atau hosting dengan batas waktu permintaan web).
 */
class TestBackupCommand extends Command
{
    protected $signature = 'silakes:backup:test
        {backup? : Nomor cadangan (bawaan: cadangan terbaru)}';

    protected $description = 'Uji pemulihan cadangan pada ruang uji (basis data SQLite terpisah)';

    public function handle(RunRestoreTest $action): int
    {
        $id = $this->argument('backup');
        $backup = $id === null
            ? Backup::query()->latest('id')->first()
            : Backup::query()->find((int) $id);

        if ($backup === null) {
            $this->components->error('Cadangan tidak ditemukan. Buat dulu dengan php artisan silakes:backup.');

            return self::FAILURE;
        }

        $this->components->info("Menguji {$backup->file_name} pada ruang uji…");

        try {
            $test = $action->handle($backup, null, 'Diuji lewat terminal.');
        } catch (BusinessRuleException $e) {
            $this->components->error($e->getMessage());

            return self::FAILURE;
        }

        foreach ($test->checks as $code => $check) {
            $this->components->twoColumnDetail("{$code} {$check['label']}", $check['passed'] ? '<fg=green>lulus</>' : '<fg=red>gagal</>');
            $this->line('    '.$check['detail']);
        }

        $test->passed()
            ? $this->components->info('Lulus uji pemulihan ('.$test->duration_ms.' ms). Cadangan boleh dipakai memulihkan sesi praktik.')
            : $this->components->error('Gagal uji pemulihan. Jangan pakai cadangan ini untuk memulihkan data.');

        return $test->passed() ? self::SUCCESS : self::FAILURE;
    }
}
