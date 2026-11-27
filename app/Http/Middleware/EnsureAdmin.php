<?php

/**
 * Pantallas solo para administradores (Equipo, Reportes, ajustes del
 * contrato). El resto del equipo recibe "Sin permiso" (403).
 */

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user()?->isAdmin(), 403, 'Esta sección es solo para administradores.');

        return $next($request);
    }
}
