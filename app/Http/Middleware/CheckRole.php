<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    /**
     * Autorise l'accès uniquement aux rôles indiqués.
     * Utilisation dans les routes : ->middleware('role:admin') ou ->middleware('role:admin,agent')
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user || ! in_array($user->role, $roles, true)) {
            return response()->json(['message' => 'Accès refusé : privilèges insuffisants.'], 403);
        }

        return $next($request);
    }
}
