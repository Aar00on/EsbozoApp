<?php

namespace Tests\Feature\Livewire;

use App\Livewire\Facturas\Cotizador;
use App\Models\OverheadExpense;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CotizadorTest extends TestCase
{
    use RefreshDatabase;

    public function test_mount_aborts_with_403_for_a_non_admin(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(Cotizador::class)
            ->assertForbidden();
    }

    public function test_empleados_calcula_tarifas_de_dia_y_hora_desde_el_salario(): void
    {
        // Mismos números que la tabla de costos vigente de la agencia:
        // salario/30 = día, día/8 = hora, +gastos fijos suma completa.
        $admin = User::factory()->admin()->create();
        User::factory()->create(['name' => 'Maria', 'status' => 'activo', 'salary' => 667.00]);
        OverheadExpense::factory()->create(['internet' => 1.70, 'luz' => 2.23, 'oficina' => 12.77]);

        $fila = Livewire::actingAs($admin)
            ->test(Cotizador::class)
            ->instance()
            ->empleados()
            ->firstWhere('user.name', 'Maria');

        $this->assertSame(22.23, $fila['dia']);
        $this->assertSame(2.78, $fila['hora']);
        $this->assertSame(38.93, $fila['diaGastos']);
        $this->assertSame(4.87, $fila['horaGastos']);
    }

    public function test_empleados_excluye_inactivos_bots_y_sin_salario(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->create(['name' => 'Activo', 'status' => 'activo', 'salary' => 500]);
        User::factory()->suspendido()->create(['name' => 'Suspendido', 'salary' => 500]);
        User::factory()->create(['name' => 'SinSalario', 'status' => 'activo', 'salary' => null]);
        User::factory()->create(['name' => 'Bot', 'status' => 'activo', 'salary' => 500, 'is_bot' => true]);

        $nombres = Livewire::actingAs($admin)
            ->test(Cotizador::class)
            ->instance()
            ->empleados()
            ->pluck('user.name');

        $this->assertTrue($nombres->contains('Activo'));
        $this->assertFalse($nombres->contains('Suspendido'));
        $this->assertFalse($nombres->contains('SinSalario'));
        $this->assertFalse($nombres->contains('Bot'));
    }

    public function test_resultados_calcula_ganancia_por_hora_ordenada_de_mayor_a_menor(): void
    {
        $admin = User::factory()->admin()->create();
        // Tarifa/hora con gastos: (667/30)/8 + gastos_hora = 2.78 + 2.09 = 4.87
        User::factory()->create(['name' => 'Barata', 'status' => 'activo', 'salary' => 667.00]);
        // (1000/30)/8 + 2.09 = 4.17 + 2.09 = 6.26
        User::factory()->create(['name' => 'Cara', 'status' => 'activo', 'salary' => 1000.00]);
        OverheadExpense::factory()->create(['internet' => 1.70, 'luz' => 2.23, 'oficina' => 12.77]);

        $component = Livewire::actingAs($admin)
            ->test(Cotizador::class)
            ->set('precio', '60')
            ->set('cantidad', '1')
            ->set('unidad', 'horas');

        $resultados = $component->instance()->resultados();

        // La más barata debe rendir más ganancia y quedar primero.
        $this->assertSame('Barata', $resultados->first()['user']->name);
        $this->assertEqualsWithDelta(60 - 4.87, $resultados->first()['ganancia'], 0.01);
        $this->assertSame('Cara', $resultados->last()['user']->name);
        $this->assertEqualsWithDelta(60 - 6.26, $resultados->last()['ganancia'], 0.01);
    }

    public function test_resultados_puede_dar_perdida_si_el_precio_es_bajo(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->create(['name' => 'Empleado', 'status' => 'activo', 'salary' => 1000.00]);
        OverheadExpense::factory()->create(['internet' => 1.70, 'luz' => 2.23, 'oficina' => 12.77]);

        $resultados = Livewire::actingAs($admin)
            ->test(Cotizador::class)
            ->set('precio', '5')
            ->set('cantidad', '1')
            ->set('unidad', 'horas')
            ->instance()
            ->resultados();

        $this->assertTrue($resultados->first()['ganancia'] < 0);
    }

    public function test_resultados_calcula_por_dias_cuando_la_unidad_es_dias(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->create(['name' => 'Empleado', 'status' => 'activo', 'salary' => 667.00]);
        OverheadExpense::factory()->create(['internet' => 1.70, 'luz' => 2.23, 'oficina' => 12.77]);

        $fila = Livewire::actingAs($admin)
            ->test(Cotizador::class)
            ->set('precio', '100')
            ->set('cantidad', '2')
            ->set('unidad', 'dias')
            ->instance()
            ->resultados()
            ->first();

        // Tarifa/día con gastos = 38.93, por 2 días = 77.86.
        $this->assertEqualsWithDelta(77.86, $fila['costoReal'], 0.01);
        $this->assertEqualsWithDelta(100 - 77.86, $fila['ganancia'], 0.01);
    }

    public function test_guardar_gastos_crea_un_nuevo_registro_de_gastos_fijos(): void
    {
        $admin = User::factory()->admin()->create();
        // La migración ya siembra una fila (1.70/2.23/12.77) — esta prueba
        // agrega dos más y confirma que la última creada gana.
        OverheadExpense::factory()->create(['internet' => 1, 'luz' => 1, 'oficina' => 1]);
        $countAntes = OverheadExpense::count();

        Livewire::actingAs($admin)
            ->test(Cotizador::class)
            ->call('toggleEditarGastos')
            ->set('internetInput', '2.50')
            ->set('luzInput', '3.00')
            ->set('oficinaInput', '15.00')
            ->call('guardarGastos')
            ->assertSet('editandoGastos', false);

        $latest = OverheadExpense::latestSetting();
        $this->assertSame('2.50', $latest->internet);
        $this->assertSame($admin->id, $latest->created_by);
        $this->assertSame($countAntes + 1, OverheadExpense::count());
    }

    public function test_guardar_gastos_requiere_valores_numericos(): void
    {
        $admin = User::factory()->admin()->create();

        Livewire::actingAs($admin)
            ->test(Cotizador::class)
            ->set('internetInput', '')
            ->call('guardarGastos')
            ->assertHasErrors(['internetInput' => 'required']);
    }
}
