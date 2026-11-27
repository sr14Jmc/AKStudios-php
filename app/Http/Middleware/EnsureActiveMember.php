<?php

/**
 * Pantallas privadas del panel: la persona debe tener sesión y una cuenta
 * aprobada y activa. Si la desactivaron mientras tenía el panel abierto, se
 * cierra su sesión en la siguiente pantalla que abra.
 */

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveMember
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user) {
            return redirect()->guest(route('panel.login'));
        }
        if (! $user->active || $user->approved_at === null) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('panel.login')->with('error', 'Tu cuenta está desactivada. Habla con el titular del estudio.');
        }

        return $next($request);
    }
}
