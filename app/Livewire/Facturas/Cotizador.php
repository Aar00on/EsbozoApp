<?php

namespace App\Livewire\Facturas;

use App\Models\OverheadExpense;
use App\Models\User;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Cotizador de precios (brief: "genera un cotizador de precios de productos
 * teniendo en cuenta el costo del personal... este cotizador debe ser
 * accesible desde un botón en la sección de finanzas") — dado un precio a
 * cobrar al cliente y un tiempo estimado (horas o días), calcula la
 * ganancia/pérdida REAL de asignar esa tarea a CADA empleado (brief: "que
 * sea por empleado... cuánto sería la ganancia si se la asigno a alguno de
 * ellos"), considerando:
 *
 * - Su tarifa de día/hora, derivada de `salary` sobre un mes de 30 días y
 *   una jornada de 8 horas (mismo criterio que la tabla de costos vigente de
 *   la agencia: salario/30 = día, día/8 = hora).
 * - Los gastos fijos de operar la agencia ese día/hora (Internet/Luz/
 *   Oficina, ver `App\Models\OverheadExpense`) — este monto se suma COMPLETO
 *   a la tarifa de cada empleado, no se reparte entre ellos: es lo que le
 *   cuesta a la empresa operar ese período sin importar cuántos empleados
 *   estén trabajando en él (mismo criterio que la columna "Dia/Hora +
 *   Gastos" de esa tabla).
 *
 * Admin-only: son cifras de costo/salario internas, no algo que un empleado
 * deba poder consultar sobre sus compañeros.
 */
#[Layout('layouts.app')]
class Cotizador extends Component
{
    public string $precio = '';

    public string $cantidad = '1';

    /** @var 'horas'|'dias' */
    public string $unidad = 'horas';

    public string $internetInput = '';

    public string $luzInput = '';

    public string $oficinaInput = '';

    public bool $editandoGastos = false;

    public ?string $flashMessage = null;

    public function mount(): void
    {
        abort_if(auth()->user()->role !== 'admin', 403);

        $gastos = $this->gastosActuales();
        $this->internetInput = (string) $gastos->internet;
        $this->luzInput = (string) $gastos->luz;
        $this->oficinaInput = (string) $gastos->oficina;
    }

    private function gastosActuales(): OverheadExpense
    {
        return OverheadExpense::latestSetting() ?? new OverheadExpense([
            'internet' => 0,
            'luz' => 0,
            'oficina' => 0,
        ]);
    }

    public function toggleEditarGastos(): void
    {
        $this->editandoGastos = ! $this->editandoGastos;
    }

    public function guardarGastos(): void
    {
        abort_if(auth()->user()->role !== 'admin', 403);

        $this->validate([
            'internetInput' => ['required', 'numeric', 'min:0'],
            'luzInput' => ['required', 'numeric', 'min:0'],
            'oficinaInput' => ['required', 'numeric', 'min:0'],
        ], [
            'internetInput.required' => 'Ingresa el gasto de Internet.',
            'luzInput.required' => 'Ingresa el gasto de Luz.',
            'oficinaInput.required' => 'Ingresa el gasto de Oficina.',
        ]);

        OverheadExpense::create([
            'internet' => $this->internetInput,
            'luz' => $this->luzInput,
            'oficina' => $this->oficinaInput,
            'created_by' => auth()->id(),
        ]);

        $this->editandoGastos = false;
        $this->flashMessage = 'Gastos fijos actualizados correctamente.';
    }

    /**
     * Tarifas de cada empleado activo (día/hora, con y sin gastos fijos).
     *
     * @return Collection<int, array{user: User, dia: float, hora: float, diaGastos: float, horaGastos: float}>
     */
    public function empleados(): Collection
    {
        $gastos = $this->gastosActuales();
        $gastosDia = $gastos->totalDiario();
        $gastosHora = $gastos->totalHorario();

        return User::where('status', 'activo')
            ->where('is_bot', false)
            ->whereNotNull('salary')
            ->where('salary', '>', 0)
            ->orderBy('name')
            ->get()
            ->map(function (User $user) use ($gastosDia, $gastosHora) {
                $dia = round((float) $user->salary / 30, 2);
                $hora = round($dia / 8, 2);

                return [
                    'user' => $user,
                    'dia' => $dia,
                    'hora' => $hora,
                    'diaGastos' => round($dia + $gastosDia, 2),
                    'horaGastos' => round($hora + $gastosHora, 2),
                ];
            });
    }

    /**
     * Ganancia/pérdida real de asignar la tarea cotizada a cada empleado,
     * de mayor a menor ganancia — así el admin ve de un vistazo a quién le
     * conviene más asignarla.
     *
     * @return Collection<int, array{user: User, tarifa: float, costoReal: float, ganancia: float}>
     */
    public function resultados(): Collection
    {
        $precio = (float) $this->precio;
        $cantidad = (float) $this->cantidad;

        return $this->empleados()
            ->map(function (array $fila) use ($precio, $cantidad) {
                $tarifa = $this->unidad === 'dias' ? $fila['diaGastos'] : $fila['horaGastos'];
                $costoReal = round($tarifa * $cantidad, 2);

                return [
                    'user' => $fila['user'],
                    'tarifa' => $tarifa,
                    'costoReal' => $costoReal,
                    'ganancia' => round($precio - $costoReal, 2),
                ];
            })
            ->sortByDesc('ganancia')
            ->values();
    }

    public function render()
    {
        return view('livewire.facturas.cotizador', [
            'gastos' => $this->gastosActuales(),
            'resultados' => $this->resultados(),
        ]);
    }
}
