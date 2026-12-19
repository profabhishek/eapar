<?php

namespace App\Providers;

use App\Models\Apar;
use App\Policies\AparPolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Outside production, fail loudly if code tries to mass-assign an attribute that is not allowed.
        Model::preventSilentlyDiscardingAttributes(! $this->app->isProduction());

        Password::defaults(fn () => Password::min(12)->max(128)->letters()->mixedCase()->numbers()->symbols());

        Gate::policy(Apar::class, AparPolicy::class);

        Paginator::useBootstrapFive();

        if (config('app.force_https')) {
            URL::forceScheme('https');
        }
    }
}
