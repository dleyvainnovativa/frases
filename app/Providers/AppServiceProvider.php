<?php

namespace App\Providers;

use App\Models\User;
use App\Services\System\HealthService;
use App\Services\System\SettingsService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Queue\Events\Looping;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        app(SettingsService::class)->apply();
        Event::listen(Looping::class, fn () => HealthService::workerRan());

        if ($this->app->isProduction()) {
            URL::forceHttps();
        }

        // Lazy loading and unknown attributes fail loudly while developing.
        Model::shouldBeStrict(! $this->app->isProduction());

        RateLimiter::for('ai', fn (Request $request) => Limit::perMinute(config('ai.limits.requests_per_minute'))->by($request->user()->id));

        Gate::define('administer', fn (User $user) => $user->isAdministrator());
        Gate::define('reviewDocuments', fn (User $user) => $user->isReviewer() || $user->isAdministrator());

        Paginator::useBootstrapFive();
        Route::resourceVerbs(['create' => 'crear', 'edit' => 'editar']);

        Password::defaults(fn () => Password::min(10)->letters()->numbers());
    }
}
