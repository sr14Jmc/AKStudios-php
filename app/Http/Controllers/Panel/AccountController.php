<?php

/**
 * "Mi cuenta": datos propios y cambio de contraseña (también la temporal
 * que dio un administrador). Exige la actual y cierra las demás sesiones de
 * la persona; la sesión desde la que se hizo el cambio sigue activa.
 *
 * Traslado de `changePassword` de `auth.service.ts`.
 */

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Services\TeamService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AccountController extends Controller
{
    /** Pantalla "Mi cuenta". */
    public function show(Request $request): View
    {
        return view('panel.account.show', ['user' => $request->user()]);
    }

    /** Cambia la propia contraseña. */
    public function updatePassword(Request $request, TeamService $team): RedirectResponse
    {
        $min = config('ak.min_password');
        $data = $request->validate([
            'currentPassword' => ['required', 'string', 'max:200'],
            'newPassword' => ['required', 'string', "min:{$min}", 'max:200', 'different:currentPassword'],
            'confirm' => ['required', 'same:newPassword'],
        ], [
            'currentPassword.required' => 'Escribe tu contraseña actual',
            'newPassword.required' => "Usa al menos {$min} caracteres",
            'newPassword.min' => "Usa al menos {$min} caracteres",
            'newPassword.different' => 'Debe ser distinta de la actual',
            'confirm.required' => 'Repite la contraseña nueva',
            'confirm.same' => 'Las contraseñas no coinciden',
        ]);

        $user = $request->user();
        if (! Hash::check($data['currentPassword'], $user->password)) {
            throw ValidationException::withMessages(['currentPassword' => 'La contraseña actual no es correcta']);
        }
        $wasTemporary = $user->must_change_password;
        $user->update(['password' => $data['newPassword'], 'must_change_password' => false]);
        $team->closeSessions($user, $request->session()->getId());

        return $wasTemporary
            ? redirect()->route('panel.home')->with('success', 'Listo, ya tienes tu propia contraseña.')
            : redirect()->route('panel.account')->with('success', 'Contraseña cambiada. Si tenías el panel abierto en otro equipo, allí tendrás que ingresar de nuevo.');
    }
}
