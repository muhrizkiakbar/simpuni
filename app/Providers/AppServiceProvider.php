<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\ServiceProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Console\Scheduling\ScheduleRunCommand;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(
            \App\Repositories\Repository::class,
            \App\Repositories\Denunciations::class,
            \App\Repositories\Duties::class,
            \App\Repositories\FunctionBuildings::class,
            \App\Repositories\Buildings::class,
        );

        $this->app->singleton(\App\Services\ApplicationService::class, function ($app) {
            return new \App\Services\ApplicationService();
        });

        $this->app->singleton(\App\Services\BuildingService::class, function ($app) {
            return new \App\Services\BuildingService();
        });

        $this->app->singleton(\App\Services\DenunciationService::class, function ($app) {
            return new \App\Services\DenunciationService();
        });

        $this->app->singleton(\App\Services\DutyService::class, function ($app) {
            return new \App\Services\DutyService();
        });

        $this->app->singleton(\App\Services\FunctionBuildingService::class, function ($app) {
            return new \App\Services\FunctionBuildingService();
        });

        // OUTPUT
        $this->app->singleton(\App\Outputs\Admin\FunctionBuildingOutput::class, function ($app) {
            return new \App\Outputs\Admin\FunctionBuildingOutput();
        });

        $this->app->singleton(\App\Outputs\Admin\TypeDenunciationOutput::class, function ($app) {
            return new \App\Outputs\Admin\TypeDenunciationOutput();
        });

        $this->app->singleton(\App\Outputs\Admin\UserOutput::class, function ($app) {
            return new \App\Outputs\Admin\UserOutput();
        });

        $this->app->singleton(\App\Outputs\Admin\AttachmentOutput::class, function ($app) {
            return new \App\Outputs\Admin\AttachmentOutput();
        });

        $this->app->singleton(\App\Outputs\Admin\DenunciationOutput::class, function ($app) {
            return new \App\Outputs\Admin\DenunciationOutput();
        });

        $this->app->singleton(\App\Outputs\Admin\LogDenunciationOutput::class, function ($app) {
            return new \App\Outputs\Admin\LogDenunciationOutput();
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Behind a reverse proxy, rate limiting and logs must see the real client
        // IP. TrustProxies reads its config while the request is handled, so it
        // has to be registered from a provider: `bootstrap/app.php`'s
        // withMiddleware() closure runs when the kernel is resolved, which on a
        // real HTTP request happens before LoadConfiguration — calling config()
        // there throws "Class \"config\" does not exist".
        if ($trustedProxies = config('app.trusted_proxies')) {
            TrustProxies::at($trustedProxies);
        }

        //
        // Key by authenticated user so one busy client cannot exhaust the bucket
        // for everyone else; guests fall back to their (proxy-aware) IP.
        RateLimiter::for('api', function (Request $request) {
            $user = $request->user();

            return Limit::perMinute(60)->by(
                $user ? 'user:'.$user->getAuthIdentifier() : 'ip:'.$request->ip()
            );
        });

        RateLimiter::for('login', function (Request $request) {
            // Normalize so case/whitespace variants cannot open extra buckets,
            // and fall back to IP when the identifier is missing so anonymous
            // requests never share one global bucket.
            $input = $request->input('username');
            $username = is_string($input) ? Str::lower(trim($input)) : '';

            return Limit::perMinute(5)->by(
                $username !== '' ? 'username:'.$username : 'ip:'.$request->ip()
            );
        });

        RateLimiter::for('sanggah', fn (Request $request) => Limit::perMinute(5)->by($request->ip()));

        // Read-only history has its own quota so lookups never consume the submit budget.
        RateLimiter::for('sanggah-history', fn (Request $request) => Limit::perMinute(15)->by($request->ip()));
    }
}
