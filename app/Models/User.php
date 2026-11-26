<?php

/**
 * Persona del equipo que entra al panel (SPEC cap. 38).
 * - role: "admin" (todo, incluido Equipo y Reportes) o "staff" (trabajo diario).
 * - approved_at null: pidió acceso y aún no la aprueban.
 * - must_change_password: entra con una contraseña temporal y debe crear la suya.
 */

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasUuids, Notifiable;

    /** @var list<string> */
    protected $fillable = ['name', 'email', 'password', 'role', 'active', 'approved_at', 'must_change_password'];

    /** @var list<string> */
    protected $hidden = ['password', 'remember_token'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'active' => 'boolean',
            'approved_at' => 'datetime',
            'must_change_password' => 'boolean',
        ];
    }

    /** true si administra (ve Equipo, Reportes y Ajustes). */
    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    /** Estado legible: "pendiente", "activa" o "desactivada". */
    public function status(): string
    {
        if ($this->approved_at === null) {
            return 'pendiente';
        }

        return $this->active ? 'activa' : 'desactivada';
    }
}
