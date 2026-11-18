<?php

namespace App\Http\Middleware;

use App\Enums\Role;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Gebruik in routes: ->middleware('role:regie,eindredactie')
 * De eindredactie mag overal bij.
 */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();
        $allowed = array_map(fn (string $r) => Role::from($r), $roles);

        abort_unless($user && ($user->role === Role::Eindredactie || $user->hasRole(...$allowed)), 403);

        return $next($request);
    }
}
