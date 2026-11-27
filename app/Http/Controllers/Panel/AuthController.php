<?php

/**
 * Acceso al panel: ingresar, salir y "Solicitar acceso".
 *
 * Si el correo o la contraseña no coinciden se responde siempre con el
 * mismo mensaje, para no revelar qué correos existen. Solo a quien conoce la
 * contraseña se le dice si su cuenta está pendiente o desactivada.
 *
 * Traslado de `auth.service.ts` (login) y `team.service.ts` (requestAccount).
 */

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\TeamService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AuthController extends Controller
{
    /** Pantalla "Ingresar". */
    public function showLogin(): View
    {
        return view('panel.auth.login');
    }

    /** Comprueba correo y contraseña y abre la sesión. */
    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:191'],
            'password' => ['required', 'string', 'max:200'],
        ], [
            'email.required' => 'Escribe tu correo',
            'email.email' => 'Correo no válido',
            'password.required' => 'Escribe tu contraseña',
        ]);

        $user = User::query()->where('email', strtolower(trim($data['email'])))->first();
        $fail = fn (string $message) => back()->withInput($request->only('email'))->with('error', $message);
        if (! $user || ! Hash::check($data['password'], $user->password)) {
            return $fail('Correo o contraseña incorrectos.');
        }
        if (! $user->approved_at) {
            return $fail('Tu solicitud de acceso está pendiente. El titular del estudio debe aprobarla.');
        }
        if (! $user->active) {
            return $fail('Tu cuenta está desactivada. Habla con el titular del estudio.');
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('panel.home'));
    }

    /** Cierra la sesión. */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('panel.login');
    }

    /** Pantalla "Solicitar acceso". */
    public function showRegister(): View
    {
        return view('panel.auth.register');
    }

    /** Registra la solicitud de cuenta (queda pendiente hasta que el titular la apruebe). */
    public function register(Request $request, TeamService $team): RedirectResponse
    {
        $min = config('ak.min_password');
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:80'],
            'email' => ['required', 'email', 'max:191'],
            'password' => ['required', 'string', "min:{$min}", 'max:200'],
            'confirm' => ['required', 'same:password'],
            'website' => ['nullable', 'max:0'],
        ], [
            'name.required' => 'Escribe tu nombre',
            'name.min' => 'Escribe tu nombre',
            'email.required' => 'Correo no válido',
            'email.email' => 'Correo no válido',
            'password.required' => "Usa al menos {$min} caracteres",
            'password.min' => "Usa al menos {$min} caracteres",
            'confirm.required' => 'Repite la contraseña',
            'confirm.same' => 'Las contraseñas no coinciden',
            'website.max' => 'Revisa los datos',
        ]);

        $team->requestAccount(trim($data['name']), strtolower(trim($data['email'])), $data['password']);

        return redirect()->route('panel.register')->with('registered', true);
    }
}
