<?php

namespace App\Simulation;

use App\Exceptions\BusinessRuleException;
use App\Models\SimWorkspace;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

/**
 * Menyimpan salinan hasil kerja satu ruang simulasi ke berkas JSON sebelum datanya diganti
 * (reset ke data awal atau pemulihan dari cadangan).
 */
class WorkspaceArchiver
{
    public const DISK = 'local';

    public function __construct(private WorkspaceData $data) {}

    /**
     * @return string jalur berkas arsip di disk local
     */
    public function store(SimWorkspace $workspace, User $by, string $reason, int $number, string $kind = 'reset'): string
    {
        $path = sprintf('sim-archives/workspace-%d/%s-%02d-%s.json', $workspace->id, $kind, $number, now()->format('Ymd-His'));

        $saved = Storage::disk(self::DISK)->put($path, (string) json_encode([
            'label' => 'DATA SIMULASI – BUKAN DATA PASIEN NYATA',
            'sim_workspace_id' => $workspace->id,
            'practicum_session_id' => $workspace->practicum_session_id,
            'reset_number' => $number,
            'archived_at' => now()->toIso8601String(),
            'archived_by' => $by->id,
            'reason' => $reason,
            'tables' => $this->data->snapshot($workspace),
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));

        if (! $saved) {
            throw new BusinessRuleException('Arsip hasil kerja gagal disimpan, jadi data ruang tidak diganti.');
        }

        return $path;
    }
}
