<?php

namespace App\Console\Commands;

use App\Actions\Backup\CreateBackup;
use App\Enums\BackupKind;
use App\Exceptions\BusinessRuleException;
use Illuminate\Console\Command;

/**
 * Membuat cadangan basis data + dokumen. Dijadwalkan harian pukul 01.00 dengan --scheduled (routes/console.php).
 */
class CreateBackupCommand extends Command
{
    protected $signature = 'silakes:backup
        {--scheduled : Tandai sebagai cadangan terjadwal (hanya 14 terbaru yang disimpan)}';

    protected $description = 'Buat cadangan basis data dan dokumen SILAKES';

    public function handle(CreateBackup $action): int
    {
        $kind = $this->option('scheduled') ? BackupKind::Scheduled : BackupKind::Manual;

        try {
            $backup = $action->handle(null, $kind);
        } catch (BusinessRuleException $e) {
            $this->components->error($e->getMessage());

            return self::FAILURE;
        }

        $this->components->info("Cadangan dibuat: {$backup->file_name}");
        $this->components->twoColumnDetail('Tabel', (string) $backup->tables_count);
        $this->components->twoColumnDetail('Baris data', number_format($backup->rows_count, 0, ',', '.'));
        $this->components->twoColumnDetail('Dokumen', (string) $backup->files_count);
        $this->components->twoColumnDetail('Ukuran', number_format($backup->size_bytes / 1024, 0, ',', '.').' KB');
        $this->line('  Jalankan <comment>php artisan silakes:backup:test</comment> untuk menguji pemulihannya di ruang uji.');

        return self::SUCCESS;
    }
}
