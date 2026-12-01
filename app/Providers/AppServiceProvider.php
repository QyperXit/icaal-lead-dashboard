<?php

namespace App\Providers;

use App\Enums\Portal;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureUserBindings();
        $this->configureRateLimiting();
    }

    /**
     * The intake API allows 30 requests a minute per IP. It runs before the key check,
     * so guessing keys is limited too.
     */
    protected function configureRateLimiting(): void
    {
        RateLimiter::for('intake', fn (Request $request) => Limit::perMinute(30)->by((string) $request->ip()));
    }

    /**
     * {manager} only finds management users, and {member} only finds users of the logged-in
     * installer admin's own business. Anyone else's account is "not found" (404).
     */
    protected function configureUserBindings(): void
    {
        Route::bind('manager', fn (string $id) => User::where('portal', Portal::Management)->findOrFail($id));

        Route::bind('member', fn (string $id) => User::where('portal', Portal::Installer)
            ->where('installer_id', Auth::user()->installer_id ?? 0)
            ->findOrFail($id));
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

        Model::preventLazyLoading(! app()->isProduction());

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
