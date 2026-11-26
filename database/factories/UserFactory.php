<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'role' => 'staff',
            'active' => true,
            'approved_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    /** Cuenta administradora. */
    public function admin(): static
    {
        return $this->state(fn () => ['role' => 'admin']);
    }

    /** Solicitud de acceso aún sin aprobar. */
    public function pending(): static
    {
        return $this->state(fn () => ['approved_at' => null, 'active' => false]);
    }
}
