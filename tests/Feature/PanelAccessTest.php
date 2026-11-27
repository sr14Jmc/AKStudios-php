<?php

/**
 * Pruebas del acceso al panel: ingreso, solicitudes de cuenta, contraseña
 * temporal, roles y las reglas de Equipo (no cambiarse a sí mismo, siempre
 * un administrador activo, la cuenta del titular protegida).
 */

namespace Tests\Feature;

use App\Models\User;
use App\Services\SettingsService;
use App\Services\TeamService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PanelAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function admin(array $attributes = []): User
    {
        return User::factory()->admin()->create($attributes);
    }

    public function test_sin_sesion_lleva_al_ingreso(): void
    {
        $this->get('/panel')->assertRedirect('/panel/login');
        $this->get('/panel/login')->assertOk()->assertSee('Acceso exclusivo del equipo.');
    }

    public function test_ingreso_y_mensajes(): void
    {
        User::factory()->create(['email' => 'equipo@example.com', 'password' => 'una-clave-larga-1']);
        User::factory()->pending()->create(['email' => 'nuevo@example.com', 'password' => 'una-clave-larga-1']);
        User::factory()->create(['email' => 'baja@example.com', 'password' => 'una-clave-larga-1', 'active' => false]);

        $this->from('/panel/login')->post('/panel/login', ['email' => 'equipo@example.com', 'password' => 'mala-clave'])
            ->assertRedirect('/panel/login')->assertSessionHas('error', 'Correo o contraseña incorrectos.');
        $this->post('/panel/login', ['email' => 'nadie@example.com', 'password' => 'mala-clave'])->assertSessionHas('error', 'Correo o contraseña incorrectos.');
        $this->post('/panel/login', ['email' => 'nuevo@example.com', 'password' => 'una-clave-larga-1'])->assertSessionHas('error', fn ($m) => str_contains($m, 'pendiente'));
        $this->post('/panel/login', ['email' => 'baja@example.com', 'password' => 'una-clave-larga-1'])->assertSessionHas('error', fn ($m) => str_contains($m, 'desactivada'));
        $this->assertGuest();

        $this->post('/panel/login', ['email' => 'EQUIPO@example.com', 'password' => 'una-clave-larga-1'])->assertRedirect('/panel');
        $this->assertAuthenticated();
        $this->get('/panel')->assertOk()->assertSee('Esto es lo que requiere tu atención.')->assertDontSee('Equipo</a>', false);
        $this->get('/panel/equipo')->assertForbidden();
        $this->post('/panel/salir')->assertRedirect('/panel/login');
        $this->assertGuest();
    }

    public function test_cuenta_desactivada_pierde_el_acceso_al_instante(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get('/panel')->assertOk();
        $user->update(['active' => false]);
        $this->get('/panel')->assertRedirect('/panel/login');
        $this->assertGuest();
    }

    public function test_solicitar_acceso_no_revela_correos(): void
    {
        $this->post('/panel/registro', ['name' => 'Ana', 'email' => 'ana@example.com', 'password' => 'una-clave-larga', 'confirm' => 'una-clave-larga'])
            ->assertRedirect('/panel/registro')->assertSessionHas('registered');
        $ana = User::query()->where('email', 'ana@example.com')->sole();
        $this->assertSame('pendiente', $ana->status());
        $this->assertSame('staff', $ana->role);

        // Mismo correo: responde igual y no cambia nada.
        $this->post('/panel/registro', ['name' => 'Otra', 'email' => 'ana@example.com', 'password' => 'otra-clave-larga', 'confirm' => 'otra-clave-larga'])
            ->assertSessionHas('registered');
        $this->assertSame('Ana', $ana->fresh()->name);

        $this->post('/panel/registro', ['name' => 'Bot', 'email' => 'bot@example.com', 'password' => 'una-clave-larga', 'confirm' => 'una-clave-larga', 'website' => 'x'])
            ->assertSessionHasErrors('website');
        $this->post('/panel/registro', ['name' => 'Corta', 'email' => 'c@example.com', 'password' => 'corta', 'confirm' => 'otra'])
            ->assertSessionHasErrors(['password', 'confirm']);
    }

    public function test_contrasena_temporal_obliga_a_crear_una_propia(): void
    {
        $user = User::factory()->create(['password' => 'temporal-1234', 'must_change_password' => true]);
        $this->actingAs($user)->get('/panel')->assertOk()->assertSee('Crea tu contraseña');
        $this->get('/panel/cuenta')->assertSee('Contraseña temporal que te dieron');

        $this->put('/panel/cuenta/contrasena', ['currentPassword' => 'equivocada', 'newPassword' => 'mi-clave-nueva-1', 'confirm' => 'mi-clave-nueva-1'])
            ->assertSessionHasErrors(['currentPassword' => 'La contraseña actual no es correcta']);
        $this->put('/panel/cuenta/contrasena', ['currentPassword' => 'temporal-1234', 'newPassword' => 'temporal-1234', 'confirm' => 'temporal-1234'])
            ->assertSessionHasErrors('newPassword');
        $this->put('/panel/cuenta/contrasena', ['currentPassword' => 'temporal-1234', 'newPassword' => 'mi-clave-nueva-1', 'confirm' => 'mi-clave-nueva-1'])
            ->assertRedirect('/panel');

        $user->refresh();
        $this->assertFalse($user->must_change_password);
        $this->assertTrue(Hash::check('mi-clave-nueva-1', $user->password));
        $this->get('/panel')->assertSee('Esto es lo que requiere tu atención.');
    }

    public function test_equipo_crear_aprobar_y_restablecer(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->get('/panel/equipo')->assertOk()->assertSee('Agregar persona');

        $this->post('/panel/equipo', ['name' => 'Luis Pérez', 'email' => 'Luis@Example.com', 'role' => 'staff', 'password' => 'abcd-efgh-jkmn'])
            ->assertRedirect('/panel/equipo')->assertSessionHas('access.password', 'abcd-efgh-jkmn');
        $luis = User::query()->where('email', 'luis@example.com')->sole();
        $this->assertTrue($luis->must_change_password);
        $this->assertSame('activa', $luis->status());

        // Correo repetido.
        $this->from('/panel/equipo')->post('/panel/equipo', ['name' => 'Otro', 'email' => 'luis@example.com', 'role' => 'staff', 'password' => 'abcd-efgh-jkmn'])
            ->assertSessionHasErrors(['email' => 'Ya existe una cuenta con ese correo.']);

        $pending = User::factory()->pending()->create();
        $this->put("/panel/equipo/{$pending->id}", ['role' => 'admin', 'active' => 1])->assertRedirect('/panel/equipo');
        $this->assertSame('activa', $pending->fresh()->status());
        $this->assertSame('admin', $pending->fresh()->role);

        $this->post("/panel/equipo/{$luis->id}/contrasena")->assertSessionHas('access.email', 'luis@example.com');

        $other = User::factory()->pending()->create();
        $this->delete("/panel/equipo/{$other->id}")->assertRedirect('/panel/equipo');
        $this->assertModelMissing($other);
        $this->delete("/panel/equipo/{$luis->id}")->assertSessionHas('error');
    }

    public function test_reglas_que_protegen_al_estudio(): void
    {
        $admin = $this->admin();
        // No puede cambiarse a sí mismo.
        $this->actingAs($admin)->put("/panel/equipo/{$admin->id}", ['role' => 'staff', 'active' => 1])
            ->assertSessionHas('error', 'No puedes cambiar tu propia cuenta desde Equipo.');

        // Siempre queda un administrador activo.
        $second = $this->admin();
        $team = app(TeamService::class);
        $team->updateMember($second, $admin, 'staff', true);
        $this->assertSame('staff', $admin->fresh()->role);
        $this->expectExceptionMessage('Debe quedar al menos un administrador activo.');
        $team->updateMember($admin->fresh(), $second, 'admin', false);
    }

    public function test_cuenta_del_titular_protegida_y_comando_ak_owner(): void
    {
        config(['ak.owner' => ['email' => 'titular@example.com', 'name' => 'Titular', 'password' => 'clave-del-titular-2026']]);
        $this->seed();
        $this->artisan('ak:owner')->assertSuccessful();
        $owner = User::query()->where('email', 'titular@example.com')->sole();
        $this->assertTrue($owner->isAdmin());
        $this->assertFalse(User::query()->where('email', 'admin@akstudios.local')->sole()->active);

        // Si el titular cambió su contraseña en el panel, volver a ejecutar no la pisa.
        $owner->update(['password' => 'otra-clave-propia-1']);
        $this->artisan('ak:owner')->assertSuccessful();
        $this->assertTrue(Hash::check('otra-clave-propia-1', $owner->fresh()->password));

        $this->actingAs($this->admin())->put("/panel/equipo/{$owner->id}", ['role' => 'staff', 'active' => 0])
            ->assertSessionHas('error', 'La cuenta del titular solo la cambia el titular.');
        $this->assertNotNull(app(SettingsService::class)->raw('owner-env-password'));
    }
}
