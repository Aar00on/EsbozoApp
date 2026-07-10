<?php

namespace Tests\Feature\Livewire;

use App\Livewire\ThemeToggle;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Toggle de tema claro/oscuro (dark mode). La clase `dark` de <html> la pinta
 * el servidor: layouts/app desde users.theme y layouts/guest desde la cookie
 * `theme` (sin cifrar, ver bootstrap/app.php) — ambos caminos se cubren aquí.
 */
class ThemeToggleTest extends TestCase
{
    use RefreshDatabase;

    public function test_set_theme_persiste_la_preferencia_en_el_usuario(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(ThemeToggle::class)
            ->call('setTheme', 'dark');

        $this->assertSame('dark', $user->fresh()->theme);
    }

    public function test_set_theme_permite_volver_a_claro(): void
    {
        $user = User::factory()->create(['theme' => 'dark']);

        Livewire::actingAs($user)
            ->test(ThemeToggle::class)
            ->call('setTheme', 'light');

        $this->assertSame('light', $user->fresh()->theme);
    }

    public function test_set_theme_rechaza_valores_invalidos_sin_tocar_la_preferencia(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(ThemeToggle::class)
            ->call('setTheme', 'hotdog');

        $this->assertSame('light', $user->fresh()->theme);
    }

    public function test_el_tema_por_defecto_es_claro(): void
    {
        $user = User::factory()->create();

        $this->assertSame('light', $user->fresh()->theme);
    }

    public function test_usuario_con_tema_oscuro_recibe_el_html_con_clase_dark(): void
    {
        $user = User::factory()->create(['theme' => 'dark']);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertSee('<html lang="es" class="dark">', false);
    }

    public function test_usuario_con_tema_claro_recibe_el_html_sin_clase_dark(): void
    {
        $user = User::factory()->create(['theme' => 'light']);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertSee('<html lang="es" class="">', false);
    }

    public function test_guest_con_cookie_dark_recibe_el_login_en_oscuro(): void
    {
        // La cookie `theme` viaja sin cifrar (excepción en bootstrap/app.php)
        // para que el JS del toggle pueda leerla/escribirla en texto plano.
        $this->withUnencryptedCookie('theme', 'dark')
            ->get(route('login'))
            ->assertSee('<html lang="es" class="dark">', false);
    }

    public function test_guest_sin_cookie_recibe_el_login_en_claro(): void
    {
        $this->get(route('login'))
            ->assertSee('<html lang="es" class="">', false);
    }
}
