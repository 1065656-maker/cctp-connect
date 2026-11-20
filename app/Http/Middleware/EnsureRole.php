<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    /** Usage : ->middleware('role:admin,gestionnaire') */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        abort_unless($user && $user->statut === 'actif' && $user->hasRole(...$roles), 403);

        return $next($request);
    }
}
