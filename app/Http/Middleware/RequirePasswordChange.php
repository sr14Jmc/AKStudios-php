<?php

/**
 * Si la persona entró con una contraseña temporal (cuenta creada o
 * restablecida por un administrador), en lugar de la pantalla pedida ve
 * "Crea tu contraseña". Solo puede guardar la nueva contraseña o salir.
 */

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequirePasswordChange
{
    /** Rutas permitidas mientras la contraseña sea temporal. */
    private const ALLOWED = ['panel.account.password', 'panel.logout'];

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->must_change_password && ! $request->routeIs(...self::ALLOWED)) {
            return response()->view('panel.account.temporary', ['user' => $request->user()]);
        }

        return $next($request);
    }
}
