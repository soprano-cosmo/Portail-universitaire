<?php

namespace App\Http\Middleware;

use Illuminate\Http\JsonResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return new JsonResponse(['message' => 'Non authentifie.'], 401);
        }

        if (! in_array($user->role->value, $roles, true)) {
            return new JsonResponse(['message' => 'Acces refuse pour ce role.'], 403);
        }

        return $next($request);
    }
}
