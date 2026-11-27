<?php

/**
 * Equipo del estudio: cuentas del panel, solicitudes de acceso y su
 * aprobación (SPEC cap. 38).
 *
 * Cualquiera puede *pedir* una cuenta desde "Solicitar acceso", pero entra
 * solo cuando el titular la aprueba. Un administrador también puede crear la
 * cuenta directamente, con una contraseña temporal que la persona cambia al
 * entrar por primera vez.
 *
 * Reglas que protegen al estudio:
 * - nadie puede cambiar su propia cuenta desde Equipo;
 * - siempre debe quedar al menos un administrador activo;
 * - la cuenta del titular (ADMIN_EMAIL) no la cambia otro administrador.
 *
 * Traslado de `team.service.ts`, `owner-admin.service.ts` y
 * `temporary-password.ts`.
 */

namespace App\Services;

use App\Exceptions\RequestRejected;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class TeamService
{
    /** Letras sin confusiones al dictarlas (sin 0/O, 1/l/I). */
    private const ALPHABET = 'abcdefghjkmnpqrstuvwxyz23456789';

    /** Qué puede hacer cada rol, en palabras para el titular. */
    public const ROLES = [
        'admin' => [
            'label' => 'Administrador',
            'description' => 'Todo lo que haces tú: reportes, equipo (agregar personas y dar roles) y ajustes del contrato.',
        ],
        'staff' => [
            'label' => 'Equipo',
            'description' => 'Cotizaciones, reservas, clientes, pagos, contratos, calendario, catálogo y contenido. Sin reportes, equipo ni ajustes.',
        ],
    ];

    /** Contraseña temporal aleatoria en grupos de 4, p. ej. "k7mq-2hxp-9tdw". */
    public static function temporaryPassword(): string
    {
        $chars = '';
        for ($i = 0; $i < 12; $i++) {
            $chars .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
        }

        return implode('-', str_split($chars, 4));
    }

    /** Mensaje de WhatsApp con los datos de ingreso de una cuenta nueva o restablecida. */
    public static function accessMessage(string $name, string $email, string $password, string $panelUrl): string
    {
        return implode("\n", [
            'Hola '.explode(' ', trim($name))[0].', te creé una cuenta en el panel de AK JhamilMc Studios.',
            '',
            "Ingresa en: {$panelUrl}",
            "Correo: {$email}",
            "Contraseña temporal: {$password}",
            '',
            'Al entrar te pedirá crear tu propia contraseña.',
        ]);
    }

    /** true si es la cuenta del titular (ADMIN_EMAIL del .env). */
    public static function isOwner(User $user): bool
    {
        $owner = config('ak.owner.email');

        return $owner !== '' && $user->email === $owner;
    }

    /**
     * Todas las cuentas: primero las pendientes, luego activas y
     * desactivadas, cada grupo por nombre.
     *
     * @return Collection<int, User>
     */
    public function list(): Collection
    {
        $order = ['pendiente' => 0, 'activa' => 1, 'desactivada' => 2];

        return User::query()->orderBy('name')->get()->sortBy(fn (User $u) => $order[$u->status()])->values();
    }

    /** Solicitudes de cuenta por aprobar (aviso del resumen). */
    public function countPending(): int
    {
        return User::query()->whereNull('approved_at')->count();
    }

    /**
     * Registra una solicitud de cuenta (pendiente, rol "staff"). Si el correo
     * ya existe no hace nada y responde igual, para no revelar qué correos
     * tienen cuenta.
     */
    public function requestAccount(string $name, string $email, string $password): void
    {
        if (User::query()->where('email', $email)->exists()) {
            return;
        }
        User::query()->create(['name' => $name, 'email' => $email, 'password' => $password, 'role' => 'staff', 'active' => false, 'approved_at' => null]);
    }

    /**
     * Crea una cuenta aprobada con el rol elegido y una contraseña temporal.
     *
     * @throws RequestRejected si el correo ya tiene cuenta o pidió acceso
     */
    public function createMember(string $name, string $email, string $role, string $password): User
    {
        $existing = User::query()->where('email', $email)->first();
        if ($existing) {
            $message = $existing->approved_at
                ? 'Ya existe una cuenta con ese correo.'
                : 'Esa persona ya pidió acceso: apruébala en la lista de abajo.';
            throw new RequestRejected('CONFLICT', 409, $message, ['email' => $message]);
        }

        return User::query()->create([
            'name' => $name, 'email' => $email, 'password' => $password, 'role' => $role,
            'active' => true, 'approved_at' => now(), 'must_change_password' => true,
        ]);
    }

    /**
     * Aprueba, reactiva o desactiva una cuenta y define su rol. Al
     * desactivar se cierran sus sesiones abiertas.
     *
     * @throws RequestRejected
     */
    public function updateMember(User $actor, User $member, string $role, bool $active): User
    {
        $this->assertCanChange($actor, $member, 'No puedes cambiar tu propia cuenta desde Equipo.');
        $losesAdmin = $member->role === 'admin' && $member->active && ($role !== 'admin' || ! $active);
        if ($losesAdmin && ! $this->anotherActiveAdmin($member)) {
            throw new RequestRejected('CONFLICT', 409, 'Debe quedar al menos un administrador activo.');
        }

        $member->update([
            'role' => $role,
            'active' => $active,
            // Activar una solicitud pendiente es aprobarla.
            'approved_at' => $member->approved_at ?? ($active ? now() : null),
        ]);
        if (! $active) {
            $this->closeSessions($member);
        }

        return $member;
    }

    /**
     * Da una contraseña temporal a quien olvidó la suya: cierra sus sesiones
     * y le pide crear una nueva al entrar.
     *
     * @throws RequestRejected
     */
    public function resetPassword(User $actor, User $member, string $password): void
    {
        $this->assertCanChange($actor, $member, 'Tu propia contraseña se cambia en Mi cuenta.');
        $member->update(['password' => $password, 'must_change_password' => true]);
        $this->closeSessions($member);
    }

    /**
     * Rechaza (borra) una solicitud pendiente. Las cuentas aprobadas se
     * desactivan, no se borran.
     *
     * @throws RequestRejected
     */
    public function reject(User $member): void
    {
        if ($member->approved_at) {
            throw new RequestRejected('CONFLICT', 409, 'Solo se pueden rechazar solicitudes pendientes. Desactiva la cuenta en su lugar.');
        }
        $member->delete();
    }

    /** Cierra las sesiones abiertas de una persona (menos `$keepSessionId`). */
    public function closeSessions(User $user, ?string $keepSessionId = null): void
    {
        DB::table('sessions')->where('user_id', $user->id)
            ->when($keepSessionId, fn ($q) => $q->where('id', '!=', $keepSessionId))
            ->delete();
    }

    /**
     * Deja lista la cuenta del titular con los datos ADMIN_* del .env y
     * desactiva la cuenta de prueba. La contraseña del .env solo se aplica
     * cuando es nueva: si el titular la cambió desde el panel, volver a
     * ejecutar el comando no la devuelve a la del archivo.
     *
     * @throws \RuntimeException si faltan datos o son los de prueba
     */
    public function ensureOwner(SettingsService $settings): User
    {
        ['email' => $email, 'name' => $name, 'password' => $password] = config('ak.owner');
        $dev = \Database\Seeders\DatabaseSeeder::DEV_ADMIN;
        if ($email === '' || $email === $dev['email'] || $password === $dev['password']) {
            throw new \RuntimeException('ADMIN_EMAIL y ADMIN_PASSWORD deben estar en .env y no pueden ser los de prueba.');
        }
        if (strlen($password) < config('ak.min_password')) {
            throw new \RuntimeException('ADMIN_PASSWORD debe tener al menos '.config('ak.min_password').' caracteres.');
        }

        $applied = $settings->raw('owner-env-password')['passwordHash'] ?? null;
        $envChanged = ! $applied || ! password_verify($password, $applied);
        $owner = User::query()->where('email', $email)->first();
        if ($owner) {
            $owner->update(($envChanged ? ['password' => $password, 'must_change_password' => false] : []) + [
                'name' => $name, 'role' => 'admin', 'active' => true, 'approved_at' => $owner->approved_at ?? now(),
            ]);
        } else {
            $owner = User::query()->create(['email' => $email, 'name' => $name, 'password' => $password, 'role' => 'admin', 'active' => true, 'approved_at' => now()]);
        }
        if ($envChanged) {
            $settings->put('owner-env-password', ['passwordHash' => password_hash($password, PASSWORD_BCRYPT)]);
        }

        $devUser = User::query()->where('email', $dev['email'])->first();
        if ($devUser) {
            $devUser->update(['active' => false]);
            $this->closeSessions($devUser);
        }

        return $owner;
    }

    /** @throws RequestRejected si es la propia cuenta o la del titular */
    private function assertCanChange(User $actor, User $member, string $selfMessage): void
    {
        if ($actor->is($member)) {
            throw new RequestRejected('CONFLICT', 409, $selfMessage);
        }
        if (self::isOwner($member)) {
            throw new RequestRejected('FORBIDDEN', 403, 'La cuenta del titular solo la cambia el titular.');
        }
    }

    /** true si hay otro administrador aprobado y activo. */
    private function anotherActiveAdmin(User $except): bool
    {
        return User::query()->where('role', 'admin')->where('active', true)->whereNotNull('approved_at')
            ->whereKeyNot($except->getKey())->exists();
    }
}
