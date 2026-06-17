<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            throw new AuthenticationException();
        }

        if (! empty($roles) && ! in_array($user->role, $roles, true)) {
            throw new AuthorizationException(
                'Anda tidak memiliki akses ke resource ini. Role yang dibutuhkan: '.implode(', ', $roles).'.'
            );
        }

        return $next($request);
    }
}
