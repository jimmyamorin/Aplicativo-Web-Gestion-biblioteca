<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, $role): Response
    {
        // Verificar autenticación
        if (!auth()->check()) {
            return redirect()->route('login');
        }

        // Verificar rol
        if (auth()->user()->rol !== $role) {
            return response()->view('errors.no_autorizado', [], 403);
        }

        return $next($request);
    }
}
