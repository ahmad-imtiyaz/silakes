<?php

namespace App\Http\Controllers;

use App\Backup\BackupFormat;
use App\Models\Backup;
use App\Models\RestoreTest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Unduh berkas cadangan dan cetak catatan uji pemulihan (Kepala Lab).
 */
class BackupController extends Controller
{
    public function download(Request $request, Backup $backup): StreamedResponse
    {
        Gate::authorize('manage-backups');
        abort_unless($backup->fileExists(), 404);

        activity('app')->event('backup_downloaded')->causedBy($request->user())->performedOn($backup)
            ->log("Cadangan diunduh: {$backup->file_name}");

        return Storage::disk(BackupFormat::DISK)->download($backup->path, $backup->file_name);
    }

    public function printTest(RestoreTest $restoreTest): View
    {
        Gate::authorize('manage-backups');
        $restoreTest->load(['backup.creator:id,name', 'tester:id,name']);

        return view('admin.backup-test-print', [
            'test' => $restoreTest,
            'backup' => $restoreTest->backup,
        ]);
    }
}
