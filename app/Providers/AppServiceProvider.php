<?php

namespace App\Providers;

use App\Enums\AppRole;
use App\Models\Booking;
use App\Models\PracticumGroup;
use App\Models\PracticumSession;
use App\Models\Room;
use App\Models\User;
use App\Simulation\Claims\ClaimVerifier;
use App\Simulation\Claims\MockClaimVerifier;
use App\Simulation\CurrentWorkspace;
use App\Simulation\Exchange\ExchangeReceiver;
use App\Simulation\Exchange\MockExchangeReceiver;
use App\Simulation\Logistics\MockTemperatureSensor;
use App\Simulation\Logistics\TemperatureSensor;
use App\Support\GalleryFiles;
use App\Support\HostingSetup;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Satu instance per request (aman juga untuk Octane/queue).
        $this->app->scoped(CurrentWorkspace::class);

        // U-03 demo pertukaran data: hanya penerima tiruan (AGENT.md §2 butir 4).
        $this->app->bind(ExchangeReceiver::class, MockExchangeReceiver::class);
        // Verifikator klaim penjamin tiruan (Tahap 3, rancangan 20 bagian F); tidak ada sambungan BPJS/asuransi asli.
        $this->app->bind(ClaimVerifier::class, MockClaimVerifier::class);
        $this->app->bind(TemperatureSensor::class, MockTemperatureSensor::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        HostingSetup::apply();
        $this->configureMorphMap();
        $this->configureGates();
    }

    /**
     * Data induk akademik (unit, mata kuliah, CPMK, semester, ruang): Kepala Lab mengelola,
     * dosen dan laboran melihat (AGENT.md §4.1).
     */
    protected function configureGates(): void
    {
        Gate::define('manage-academic-data', fn (User $user): bool => $user->hasRole(AppRole::KepalaLab->value));
        Gate::define('view-academic-data', fn (User $user): bool => $user->hasAnyRole([
            AppRole::KepalaLab->value, AppRole::Dosen->value, AppRole::Laboran->value,
        ]));
        Gate::define('manage-site-images', fn (User $user): bool => $user->hasRole(AppRole::KepalaLab->value));
        Gate::define('view-lab-report', fn (User $user): bool => $user->hasAnyRole([AppRole::KepalaLab->value, AppRole::Laboran->value]));
        // Cadangan & pemulihan hanya untuk Kepala Lab sebagai admin sistem (docs/erd/16-cadangan-pemulihan.md).
        Gate::define('manage-backups', fn (User $user): bool => $user->hasRole(AppRole::KepalaLab->value));
        // Laporan semester berisi nilai: Kepala Lab saja, laboran tidak (docs/erd/17-pembelajaran-lanjutan.md bagian D).
        Gate::define('view-semester-report', fn (User $user): bool => $user->hasRole(AppRole::KepalaLab->value));
        // Mutu lab (docs/erd/22-mutu-lab.md): Kepala Lab mengelola; laboran membaca dokumen dan mengisi bukti RTL miliknya.
        Gate::define('manage-lab-quality', fn (User $user): bool => $user->hasRole(AppRole::KepalaLab->value));
        Gate::define('view-lab-documents', fn (User $user): bool => $user->hasAnyRole([AppRole::KepalaLab->value, AppRole::Laboran->value]));
        Gate::define('view-lab-actions', fn (User $user): bool => $user->hasAnyRole([AppRole::KepalaLab->value, AppRole::Laboran->value]));
        Gate::define('fill-lab-survey', fn (User $user): bool => $user->hasAnyRole([AppRole::Mahasiswa->value, AppRole::Dosen->value]));
    }

    /**
     * Nama pendek untuk kolom *_type polimorfik (mis. sim_workspaces.owner_type = 'group').
     */
    protected function configureMorphMap(): void
    {
        Relation::morphMap([
            'user' => User::class,
            'group' => PracticumGroup::class,
            'practicum_session' => PracticumSession::class,
            'booking' => Booking::class,
            'room' => Room::class,
        ]);
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        // Unggahan sementara Livewire bawaannya maks. 12 MB; video galeri boleh sampai 20 MB (GalleryFiles).
        config(['livewire.temporary_file_upload.rules' => ['required', 'file', 'max:'.GalleryFiles::MAX_UPLOAD_KB]]);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
