<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    /**
     * Contoh pemakaian di route: ->middleware('role:administrator')
     * atau untuk beberapa role: ->middleware('role:administrator,viewer')
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        abort_unless($user && in_array($user->role, $roles, true), 403,
            'Anda tidak memiliki akses ke halaman ini.');

        return $next($request);
    }
}
