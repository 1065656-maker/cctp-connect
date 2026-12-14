<?php

namespace App\Providers;

use App\Http\Middleware\EnsureAccountActive;
use App\Models\Parametre;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Event;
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

        // Compte désactivé : déconnecté à la requête suivante
        $this->app['router']->pushMiddlewareToGroup('web', EnsureAccountActive::class);

        // Dernière connexion (affichée dans la gestion des utilisateurs)
        Event::listen(Login::class, function (Login $event) {
            try {
                $event->user->forceFill(['derniere_connexion_le' => now()])->saveQuietly();
            } catch (\Throwable) {
                // ne jamais bloquer une connexion pour une simple statistique
            }
        });

        // Contenus institutionnels saisis dans l'administration (coordonnées, présentation, À propos)
        Parametre::appliquer();
    }
}
