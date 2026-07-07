<?php

namespace Tests\Feature\Livewire;

use App\Livewire\Configuracion\Index;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Configuración (Fase 6b): reemplaza el flujo de Breeze `/profile` (inglés).
 * Cubre las 4 tarjetas: avatar, nombre, correo, contraseña + toggles.
 */
class ConfiguracionIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_muestra_los_datos_actuales_del_usuario_autenticado(): void
    {
        $user = User::factory()->create(['name' => 'Ana Pérez', 'email' => 'ana@esbozo.app']);

        Livewire::actingAs($user)
            ->test(Index::class)
            ->assertSee('Ana Pérez')
            ->assertSee('ana@esbozo.app');
    }

    public function test_actualiza_el_nombre_de_usuario(): void
    {
        $user = User::factory()->create(['name' => 'Nombre Viejo']);

        Livewire::actingAs($user)
            ->test(Index::class)
            ->set('nuevoNombre', 'Nombre Nuevo')
            ->call('actualizarNombre')
            ->assertHasNoErrors();

        $this->assertSame('Nombre Nuevo', $user->fresh()->name);
    }

    public function test_el_nombre_de_usuario_es_obligatorio(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(Index::class)
            ->set('nuevoNombre', '')
            ->call('actualizarNombre')
            ->assertHasErrors(['nuevoNombre' => 'required']);
    }

    public function test_actualiza_el_correo_electronico(): void
    {
        $user = User::factory()->create(['email' => 'viejo@esbozo.app']);

        Livewire::actingAs($user)
            ->test(Index::class)
            ->set('nuevoCorreo', 'nuevo@esbozo.app')
            ->call('actualizarCorreo')
            ->assertHasNoErrors();

        $this->assertSame('nuevo@esbozo.app', $user->fresh()->email);
    }

    public function test_rechaza_un_correo_duplicado(): void
    {
        $user = User::factory()->create();
        User::factory()->create(['email' => 'ocupado@esbozo.app']);

        Livewire::actingAs($user)
            ->test(Index::class)
            ->set('nuevoCorreo', 'ocupado@esbozo.app')
            ->call('actualizarCorreo')
            ->assertHasErrors(['nuevoCorreo' => 'unique']);
    }

    public function test_no_reporta_conflicto_si_el_nuevo_correo_es_el_mismo_del_usuario(): void
    {
        $user = User::factory()->create(['email' => 'propio@esbozo.app']);

        Livewire::actingAs($user)
            ->test(Index::class)
            ->set('nuevoCorreo', 'propio@esbozo.app')
            ->call('actualizarCorreo')
            ->assertHasNoErrors();
    }

    public function test_actualiza_la_contrasena_exigiendo_la_actual_y_minimo_8_caracteres(): void
    {
        $user = User::factory()->create(); // password factory por defecto: "password"

        Livewire::actingAs($user)
            ->test(Index::class)
            ->set('passwordActual', 'password')
            ->set('passwordNueva', 'NuevaClave123')
            ->set('passwordConfirmacion', 'NuevaClave123')
            ->call('actualizarContrasena')
            ->assertHasNoErrors();

        $this->assertTrue(Hash::check('NuevaClave123', $user->fresh()->password));
    }

    public function test_rechaza_la_contrasena_actual_incorrecta(): void
    {
        $user = User::factory()->create();
        $hashOriginal = $user->password;

        Livewire::actingAs($user)
            ->test(Index::class)
            ->set('passwordActual', 'clave-incorrecta')
            ->set('passwordNueva', 'NuevaClave123')
            ->set('passwordConfirmacion', 'NuevaClave123')
            ->call('actualizarContrasena')
            ->assertHasErrors(['passwordActual' => 'current_password']);

        $this->assertSame($hashOriginal, $user->fresh()->password);
    }

    public function test_rechaza_una_contrasena_nueva_menor_a_8_caracteres(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(Index::class)
            ->set('passwordActual', 'password')
            ->set('passwordNueva', 'corta')
            ->set('passwordConfirmacion', 'corta')
            ->call('actualizarContrasena')
            ->assertHasErrors(['passwordNueva' => 'min']);
    }

    public function test_rechaza_si_la_confirmacion_no_coincide(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(Index::class)
            ->set('passwordActual', 'password')
            ->set('passwordNueva', 'NuevaClave123')
            ->set('passwordConfirmacion', 'OtraClave456')
            ->call('actualizarContrasena')
            ->assertHasErrors(['passwordConfirmacion' => 'same']);
    }

    public function test_sube_un_avatar_real_a_storage_publico_y_actualiza_avatar_path(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $archivo = UploadedFile::fake()->image('avatar.jpg', 300, 300);

        Livewire::actingAs($user)
            ->test(Index::class)
            ->set('avatar', $archivo)
            ->assertHasNoErrors();

        $user->refresh();

        $this->assertNotNull($user->avatar_path);
        Storage::disk('public')->assertExists($user->avatar_path);
    }

    public function test_subir_un_avatar_nuevo_borra_el_anterior(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        // Primer avatar.
        Livewire::actingAs($user)
            ->test(Index::class)
            ->set('avatar', UploadedFile::fake()->image('primero.jpg'));

        $rutaAnterior = $user->fresh()->avatar_path;
        Storage::disk('public')->assertExists($rutaAnterior);

        // Segundo avatar reemplaza al primero.
        Livewire::actingAs($user)
            ->test(Index::class)
            ->set('avatar', UploadedFile::fake()->image('segundo.jpg'));

        $rutaNueva = $user->fresh()->avatar_path;

        $this->assertNotSame($rutaAnterior, $rutaNueva);
        Storage::disk('public')->assertExists($rutaNueva);
        Storage::disk('public')->assertMissing($rutaAnterior);
    }

    public function test_rechaza_un_archivo_que_no_es_imagen_como_avatar(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(Index::class)
            ->set('avatar', UploadedFile::fake()->create('documento.pdf', 100))
            ->assertHasErrors(['avatar' => 'image']);

        $this->assertNull($user->fresh()->avatar_path);
    }

    public function test_los_toggles_de_notificacion_persisten_de_inmediato(): void
    {
        $user = User::factory()->create(['notify_email' => true, 'notify_app' => true]);

        Livewire::actingAs($user)
            ->test(Index::class)
            ->call('toggleNotifyEmail')
            ->assertSet('notifyEmail', false);

        $this->assertFalse($user->fresh()->notify_email);
        $this->assertTrue($user->fresh()->notify_app);

        Livewire::actingAs($user)
            ->test(Index::class)
            ->call('toggleNotifyApp')
            ->assertSet('notifyApp', false);

        $this->assertFalse($user->fresh()->notify_app);
    }
}
