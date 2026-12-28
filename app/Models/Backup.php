<?php

namespace App\Models;

use App\Backup\BackupFormat;
use App\Enums\BackupKind;
use App\Enums\BackupStatus;
use App\Enums\RestoreTestStatus;
use App\Support\Bytes;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Storage;

/**
 * Satu berkas cadangan basis data + dokumen (docs/erd/16-cadangan-pemulihan.md).
 *
 * Kolom manifest menyimpan ringkasan isi berkas: jumlah baris per tabel, migrasi terakhir,
 * ringkasan data praktik, dan daftar ruang simulasi yang bisa dipulihkan.
 */
#[Fillable(['file_name', 'path', 'size_bytes', 'kind', 'status', 'tables_count', 'rows_count', 'files_count', 'manifest', 'error', 'created_by'])]
class Backup extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kind' => BackupKind::class,
            'status' => BackupStatus::class,
            'manifest' => 'array',
            'size_bytes' => 'integer',
            'tables_count' => 'integer',
            'rows_count' => 'integer',
            'files_count' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return HasMany<RestoreTest, $this>
     */
    public function restoreTests(): HasMany
    {
        return $this->hasMany(RestoreTest::class);
    }

    /**
     * @return HasOne<RestoreTest, $this>
     */
    public function latestTest(): HasOne
    {
        return $this->hasOne(RestoreTest::class)->latestOfMany();
    }

    /**
     * @return HasMany<WorkspaceRestore, $this>
     */
    public function workspaceRestores(): HasMany
    {
        return $this->hasMany(WorkspaceRestore::class);
    }

    public function fileExists(): bool
    {
        return Storage::disk(BackupFormat::DISK)->exists($this->path);
    }

    public function absolutePath(): string
    {
        return Storage::disk(BackupFormat::DISK)->path($this->path);
    }

    /**
     * Boleh dipakai memulihkan sesi praktik: berkas utuh dan uji pemulihan terakhir lulus.
     */
    public function passedLatestTest(): bool
    {
        return $this->status === BackupStatus::Completed
            && $this->latestTest?->status === RestoreTestStatus::Passed;
    }

    /**
     * Ringkasan data praktik saat dicadangkan (sesi, ruang simulasi, pasien, kunjungan, pengguna).
     *
     * @return array<string, int>
     */
    public function summary(): array
    {
        return array_map('intval', (array) ($this->manifest['summary'] ?? []));
    }

    /**
     * Ruang simulasi yang tercatat di cadangan.
     *
     * @return list<array{id: int, practicum_session_id: int, owner_type: string, owner_id: int, name: string, session: string, starts_at: ?string, seeded_at: ?string, rows: int}>
     */
    public function workspaces(): array
    {
        /** @var list<array{id: int, practicum_session_id: int, owner_type: string, owner_id: int, name: string, session: string, starts_at: ?string, seeded_at: ?string, rows: int}> $list */
        $list = array_values((array) ($this->manifest['workspaces'] ?? []));

        return $list;
    }

    public function creatorLabel(): string
    {
        return $this->creator->name ?? ($this->kind === BackupKind::Scheduled ? 'Jadwal otomatis' : 'Lewat terminal');
    }

    public function sizeLabel(): string
    {
        return Bytes::label($this->size_bytes);
    }

    public function lastMigration(): ?string
    {
        $value = $this->manifest['last_migration'] ?? null;

        return is_string($value) ? $value : null;
    }
}
