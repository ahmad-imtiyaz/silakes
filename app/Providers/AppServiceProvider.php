<?php

namespace App\Providers;

use App\Models\Booking;
use App\Models\PracticumGroup;
use App\Models\PracticumSession;
use App\Models\User;
use App\Simulation\CurrentWorkspace;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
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
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureMorphMap();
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
        ]);
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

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
