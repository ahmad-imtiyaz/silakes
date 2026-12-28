<?php

namespace App\Models;

use App\Enums\SimRole;
use App\Models\Scopes\WorkspaceScope;
use App\Models\Simulation\SimFacility;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Collection;

/**
 * Sandbox: salinan data simulasi milik satu kelompok/mahasiswa pada satu sesi.
 */
#[Fillable(['practicum_session_id', 'owner_type', 'owner_id', 'seeded_at', 'reset_count'])]
class SimWorkspace extends Model
{
    /**
     * Nilai awal sama dengan default kolom di database.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'reset_count' => 0,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'seeded_at' => 'datetime',
            'reset_count' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<PracticumSession, $this>
     */
    public function session(): BelongsTo
    {
        return $this->belongsTo(PracticumSession::class, 'practicum_session_id');
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function owner(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return HasMany<SimRoleAssignment, $this>
     */
    public function roleAssignments(): HasMany
    {
        return $this->hasMany(SimRoleAssignment::class);
    }

    /**
     * @return HasMany<SimWorkspaceArchive, $this>
     */
    public function archives(): HasMany
    {
        return $this->hasMany(SimWorkspaceArchive::class);
    }

    /**
     * @return HasOne<Submission, $this>
     */
    public function submission(): HasOne
    {
        return $this->hasOne(Submission::class);
    }

    /**
     * @return HasMany<WorkspaceRestore, $this>
     */
    public function restores(): HasMany
    {
        return $this->hasMany(WorkspaceRestore::class);
    }

    /**
     * Rentang waktu yang aktivitasnya sudah tidak berlaku karena data ruang dipulihkan dari cadangan:
     * sesudah cadangan dibuat sampai saat pemulihan (tindakan pada detik pembuatan cadangan dianggap ikut tercadang).
     *
     * @return list<array{0: CarbonInterface, 1: CarbonInterface}>
     */
    public function discardedWindows(): array
    {
        $restores = $this->relationLoaded('restores') ? $this->restores : $this->restores()->get();

        return array_values($restores
            ->filter(fn (WorkspaceRestore $restore): bool => $restore->created_at !== null)
            ->map(fn (WorkspaceRestore $restore): array => [$restore->backup_created_at, $restore->created_at])
            ->all());
    }

    /**
     * @return HasMany<StepProgress, $this>
     */
    public function stepProgress(): HasMany
    {
        return $this->hasMany(StepProgress::class);
    }

    /**
     * Anggota yang dibekukan saat sesi disiapkan (sim_workspace_members). Mengubah kelompok
     * sesudahnya tidak memindahkan akses atau nilai di workspace ini.
     *
     * @return BelongsToMany<User, $this>
     */
    public function memberUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'sim_workspace_members')->orderBy('users.id');
    }

    /**
     * Anggota workspace: mahasiswa pemilik (mode individu) atau anggota kelompok saat sesi disiapkan.
     *
     * @return Collection<int, User>
     */
    public function members(): Collection
    {
        return $this->memberUsers->toBase()->values();
    }

    public function hasMember(User $user): bool
    {
        return $this->members()->contains(fn (User $member) => $member->is($user));
    }

    /**
     * Peran simulasi yang dipegang seorang anggota di workspace ini.
     *
     * @return list<SimRole>
     */
    public function rolesFor(User $user): array
    {
        return array_values($this->roleAssignments
            ->where('user_id', $user->id)
            ->map(fn (SimRoleAssignment $assignment) => $assignment->sim_role)
            ->sortBy(fn (SimRole $role) => array_search($role, SimRole::cases(), true))
            ->all());
    }

    /**
     * Isi paket data skenario (mis. teks hasil penunjang fiktif, catatan kasus).
     *
     * @return array<string, mixed>
     */
    public function datasetPayload(): array
    {
        return $this->session->scenario->dataset->payload ?? [];
    }

    /**
     * Dosen pengampu kelas pada sesi workspace ini.
     */
    public function isSupervisedBy(User $user): bool
    {
        return $this->session->practicumClass->lecturer_id === $user->id;
    }

    /**
     * @return HasMany<SimFacility, $this>
     */
    public function facilities(): HasMany
    {
        return $this->hasMany(SimFacility::class)->withoutGlobalScope(WorkspaceScope::class);
    }
}
