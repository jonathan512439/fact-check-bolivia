<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    // Uso: ->middleware('role:admin') o 'role:moderator,admin'
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        $user = $request->user();
        if (!$user) {
            if ($request->expectsJson()) {
                return response()->json(['message'=>'No autenticado'], 401);
            }
            abort(401);
        }
        if (!in_array($user->rol, $roles, true)) {
            if ($request->expectsJson()) {
                return response()->json(['message'=>'No autorizado'], 403);
            }
            abort(403);
        }
        return $next($request);
    }
}
