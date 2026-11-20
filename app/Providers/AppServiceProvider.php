<?php

namespace App\Providers;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
    }

    public function boot(): void
    {
        // Les permissions (codes contenant un point, ex. "candidatures.decider")
        // sont vérifiées côté serveur via Gate / @can / $this->authorize().
        Gate::before(function ($user, string $ability) {
            if ($user->statut !== 'actif') {
                return false;
            }
            if (str_contains($ability, '.') && $user->hasPermission($ability)) {
                return true;
            }

            return null; // laisse les policies décider
        });
    }
}
