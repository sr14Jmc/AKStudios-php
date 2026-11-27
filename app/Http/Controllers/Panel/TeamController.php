<?php

/**
 * Equipo (solo administradores): lista de cuentas, agregar persona,
 * aprobar o rechazar solicitudes, dar o quitar administrador, desactivar y
 * dar una contraseña temporal. Las reglas están en TeamService.
 *
 * Los datos de ingreso (correo y contraseña temporal) se muestran una sola
 * vez después de crear o restablecer la cuenta.
 */

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\TeamService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TeamController extends Controller
{
    public function __construct(private TeamService $team) {}

    /** Lista de cuentas (primero las pendientes). */
    public function index(Request $request): View
    {
        return view('panel.team.index', [
            'members' => $this->team->list(),
            'self' => $request->user(),
            'roles' => TeamService::ROLES,
            'suggested' => TeamService::temporaryPassword(),
        ]);
    }

    /** Crea una cuenta aprobada con contraseña temporal. */
    public function store(Request $request): RedirectResponse
    {
        $min = config('ak.min_password');
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:80'],
            'email' => ['required', 'email', 'max:191'],
            'role' => ['required', Rule::in(['admin', 'staff'])],
            'password' => ['required', 'string', "min:{$min}", 'max:200'],
        ], [
            'name.required' => 'Escribe su nombre',
            'name.min' => 'Escribe su nombre',
            'email.required' => 'Correo no válido',
            'email.email' => 'Correo no válido',
            'password.required' => "Usa al menos {$min} caracteres",
            'password.min' => "Usa al menos {$min} caracteres",
        ]);
        $email = strtolower(trim($data['email']));
        $member = $this->team->createMember(trim($data['name']), $email, $data['role'], $data['password']);

        return redirect()->route('panel.team')->with('access', [
            'id' => $member->id, 'name' => $member->name, 'email' => $email, 'password' => $data['password'], 'created' => true,
        ]);
    }

    /** Aprueba, reactiva, desactiva o cambia el rol de una cuenta. */
    public function update(Request $request, User $member): RedirectResponse
    {
        $data = $request->validate(['role' => ['required', Rule::in(['admin', 'staff'])], 'active' => ['required', 'boolean']]);
        $this->team->updateMember($request->user(), $member, $data['role'], (bool) $data['active']);

        return redirect()->route('panel.team')->with('success', "Cuenta de {$member->name} actualizada.");
    }

    /** Da una contraseña temporal nueva (cierra sus sesiones). */
    public function resetPassword(Request $request, User $member): RedirectResponse
    {
        $password = TeamService::temporaryPassword();
        $this->team->resetPassword($request->user(), $member, $password);

        return redirect()->route('panel.team')->with('access', [
            'id' => $member->id, 'name' => $member->name, 'email' => $member->email, 'password' => $password, 'created' => false,
        ]);
    }

    /** Rechaza una solicitud pendiente. */
    public function destroy(User $member): RedirectResponse
    {
        $this->team->reject($member);

        return redirect()->route('panel.team')->with('success', 'Solicitud rechazada.');
    }
}
