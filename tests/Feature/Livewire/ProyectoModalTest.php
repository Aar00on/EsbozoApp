<?php

namespace Tests\Feature\Livewire;

use App\Livewire\Clientes\ClienteModal;
use App\Livewire\Proyectos\ProyectoModal;
use App\Models\Alert;
use App\Models\Client;
use App\Models\Project;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ProyectoModalTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_a_project_with_all_fields_and_dispatches_the_saved_event(): void
    {
        $user = User::factory()->create();
        $client = Client::factory()->create();

        Livewire::actingAs($user)
            ->test(ProyectoModal::class)
            ->set('name', 'Rediseño Web 2.0')
            ->set('clientId', $client->id)
            ->set('estimatedCost', '1500.50')
            ->set('service', 'web')
            ->set('orderDate', '2026-07-01')
            ->set('dueDate', '2026-08-01')
            ->set('description', 'Rediseño completo del sitio.')
            ->call('guardar')
            ->assertDispatched('proyecto-guardado', wasCreated: true);

        $project = Project::where('name', 'Rediseño Web 2.0')->firstOrFail();

        $this->assertSame($client->id, $project->client_id);
        $this->assertEquals(1500.50, (float) $project->estimated_cost);
        $this->assertSame('web', $project->service);
        $this->assertSame('2026-08-01', $project->due_date->format('Y-m-d'));
    }

    public function test_it_requires_the_mandatory_fields(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(ProyectoModal::class)
            ->set('name', '')
            ->set('clientId', null)
            ->set('estimatedCost', '')
            ->set('service', '')
            ->set('orderDate', '')
            ->set('dueDate', '')
            ->set('description', '')
            ->call('guardar')
            ->assertHasErrors(['name', 'clientId', 'estimatedCost', 'service', 'orderDate', 'dueDate', 'description']);
    }

    public function test_due_date_before_order_date_is_rejected(): void
    {
        $user = User::factory()->create();
        $client = Client::factory()->create();

        Livewire::actingAs($user)
            ->test(ProyectoModal::class)
            ->set('name', 'Proyecto X')
            ->set('clientId', $client->id)
            ->set('estimatedCost', '100')
            ->set('service', 'web')
            ->set('orderDate', '2026-08-10')
            ->set('dueDate', '2026-08-01')
            ->set('description', 'Descripción.')
            ->call('guardar')
            ->assertHasErrors(['dueDate' => 'after_or_equal']);
    }

    public function test_due_date_equal_to_order_date_is_accepted(): void
    {
        $user = User::factory()->create();
        $client = Client::factory()->create();

        Livewire::actingAs($user)
            ->test(ProyectoModal::class)
            ->set('name', 'Proyecto Mismo Día')
            ->set('clientId', $client->id)
            ->set('estimatedCost', '100')
            ->set('service', 'web')
            ->set('orderDate', '2026-08-10')
            ->set('dueDate', '2026-08-10')
            ->set('description', 'Descripción.')
            ->call('guardar')
            ->assertHasNoErrors(['dueDate']);
    }

    public function test_estimated_cost_must_be_numeric_and_non_negative(): void
    {
        $user = User::factory()->create();
        $client = Client::factory()->create();

        Livewire::actingAs($user)
            ->test(ProyectoModal::class)
            ->set('name', 'Proyecto Y')
            ->set('clientId', $client->id)
            ->set('estimatedCost', 'no-es-numero')
            ->set('service', 'web')
            ->set('orderDate', '2026-08-01')
            ->set('dueDate', '2026-08-10')
            ->set('description', 'Descripción.')
            ->call('guardar')
            ->assertHasErrors(['estimatedCost' => 'numeric']);

        Livewire::actingAs($user)
            ->test(ProyectoModal::class)
            ->set('name', 'Proyecto Z')
            ->set('clientId', $client->id)
            ->set('estimatedCost', '-5')
            ->set('service', 'web')
            ->set('orderDate', '2026-08-01')
            ->set('dueDate', '2026-08-10')
            ->set('description', 'Descripción.')
            ->call('guardar')
            ->assertHasErrors(['estimatedCost' => 'min']);
    }

    public function test_editing_prefills_the_form_from_the_existing_project(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create(['name' => 'Proyecto Existente']);

        Livewire::actingAs($user)
            ->test(ProyectoModal::class, ['projectId' => $project->id])
            ->assertSet('name', 'Proyecto Existente')
            ->assertSet('clientId', $project->client_id);
    }

    public function test_cerrar_dispatches_the_close_event(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(ProyectoModal::class)
            ->call('cerrar')
            ->assertDispatched('cerrar-modal-proyecto');
    }

    /**
     * Regla explícita de la spec (sección 8) / footgun crítico del brief: el
     * botón "Crear Nuevo Cliente" abre ClienteModal ANIDADO. Al guardar el
     * cliente nuevo, ProyectoModal (no su padre) recibe el evento
     * 'cliente-guardado', preselecciona el cliente recién creado y CONSERVA
     * los demás campos ya llenados (nombre, costo, fechas, descripción).
     */
    public function test_creating_a_client_from_the_nested_modal_preselects_it_without_losing_other_fields(): void
    {
        $user = User::factory()->create();

        $component = Livewire::actingAs($user)
            ->test(ProyectoModal::class)
            ->set('name', 'Proyecto Con Cliente Nuevo')
            ->set('estimatedCost', '2500')
            ->set('service', 'branding')
            ->set('orderDate', '2026-07-01')
            ->set('dueDate', '2026-09-01')
            ->set('description', 'Descripción persistente.')
            ->call('crearNuevoCliente')
            ->assertSet('showClienteModal', true);

        // Simula el guardado del ClienteModal anidado: en el navegador real
        // dispara el evento 'cliente-guardado' que ProyectoModal escucha
        // directamente (no su componente padre) — ver footgun del brief.
        Livewire::actingAs($user)
            ->test(ClienteModal::class)
            ->set('name', 'Cliente Nuevo Desde Proyecto')
            ->set('email', 'nuevo@example.com')
            ->set('phone', '555-1111')
            ->set('country', 'México')
            ->set('type', 'corporativo')
            ->set('estado', 'activo')
            ->call('guardar')
            ->assertDispatched('cliente-guardado', wasCreated: true);

        $newClient = Client::where('email', 'nuevo@example.com')->firstOrFail();

        $component
            ->call('onClienteGuardado', $newClient->id, true)
            ->assertSet('showClienteModal', false)
            ->assertSet('clientId', $newClient->id)
            // Los campos ya llenados antes de abrir el modal de cliente
            // siguen intactos: es la misma instancia de ProyectoModal.
            ->assertSet('name', 'Proyecto Con Cliente Nuevo')
            ->assertSet('estimatedCost', '2500')
            ->assertSet('service', 'branding')
            ->assertSet('description', 'Descripción persistente.');

        $component->call('guardar')->assertDispatched('proyecto-guardado', wasCreated: true);

        $project = Project::where('name', 'Proyecto Con Cliente Nuevo')->firstOrFail();
        $this->assertSame($newClient->id, $project->client_id);
    }

    public function test_asignar_responsables_los_vincula_y_les_notifica(): void
    {
        $admin = User::factory()->create();
        $empleado1 = User::factory()->create();
        $empleado2 = User::factory()->create();
        $client = Client::factory()->create();

        Livewire::actingAs($admin)
            ->test(ProyectoModal::class)
            ->set('name', 'Proyecto Con Responsables')
            ->set('clientId', $client->id)
            ->set('estimatedCost', '1000')
            ->set('service', 'web')
            ->set('orderDate', '2026-07-01')
            ->set('dueDate', '2026-08-01')
            ->set('description', 'Descripción.')
            ->set('assignedUserIds', [$empleado1->id, $empleado2->id])
            ->call('guardar')
            ->assertDispatched('proyecto-guardado', wasCreated: true);

        $project = Project::where('name', 'Proyecto Con Responsables')->firstOrFail();

        $this->assertEqualsCanonicalizing(
            [$empleado1->id, $empleado2->id],
            $project->assignedUsers()->pluck('users.id')->all(),
        );

        $this->assertDatabaseHas('alerts', [
            'user_id' => $empleado1->id,
            'related_type' => Project::class,
            'related_id' => $project->id,
        ]);
        $this->assertDatabaseHas('alerts', [
            'user_id' => $empleado2->id,
            'related_type' => Project::class,
            'related_id' => $project->id,
        ]);
    }

    public function test_editar_y_agregar_un_responsable_solo_notifica_al_nuevo(): void
    {
        $admin = User::factory()->create();
        $client = Client::factory()->create();
        $project = Project::factory()->for($client)->create();
        $yaAsignado = User::factory()->create();
        $nuevo = User::factory()->create();

        $project->assignedUsers()->attach($yaAsignado->id);

        Livewire::actingAs($admin)
            ->test(ProyectoModal::class, ['projectId' => $project->id])
            ->assertSet('assignedUserIds', [$yaAsignado->id])
            ->set('assignedUserIds', [$yaAsignado->id, $nuevo->id])
            ->call('guardar')
            ->assertDispatched('proyecto-guardado', wasCreated: false);

        $this->assertSame(0, Alert::where('user_id', $yaAsignado->id)->count());
        $this->assertSame(1, Alert::where('user_id', $nuevo->id)->count());
    }

    public function test_al_crear_un_proyecto_los_hitos_iniciales_se_guardan_en_orden(): void
    {
        $user = User::factory()->create();
        $client = Client::factory()->create();

        Livewire::actingAs($user)
            ->test(ProyectoModal::class)
            ->set('name', 'Proyecto Con Hitos')
            ->set('clientId', $client->id)
            ->set('estimatedCost', '1000')
            ->set('service', 'branding')
            ->set('orderDate', '2026-07-01')
            ->set('dueDate', '2026-08-01')
            ->set('description', 'Descripción.')
            ->set('milestones', [
                ['title' => 'Boceto inicial'],
                ['title' => ''],
                ['title' => 'Entrega final'],
            ])
            ->call('guardar')
            ->assertDispatched('proyecto-guardado', wasCreated: true);

        $project = Project::where('name', 'Proyecto Con Hitos')->firstOrFail();
        $titles = $project->milestones()->pluck('title')->all();

        // La fila vacía en medio se descarta silenciosamente, sin dejar hueco.
        $this->assertSame(['Boceto inicial', 'Entrega final'], $titles);
    }

    public function test_al_editar_no_se_muestra_la_seccion_de_hitos_iniciales(): void
    {
        $user = User::factory()->create();
        $client = Client::factory()->create();
        $project = Project::factory()->for($client)->create();

        Livewire::actingAs($user)
            ->test(ProyectoModal::class, ['projectId' => $project->id])
            ->assertDontSee('Hitos iniciales');
    }

    public function test_a_new_project_defaults_to_the_general_board(): void
    {
        $user = User::factory()->create();

        $boardId = Livewire::actingAs($user)
            ->test(ProyectoModal::class)
            ->get('boardId');

        $this->assertSame('General', \App\Models\Board::find($boardId)->name);
    }

    public function test_a_project_can_be_assigned_to_a_specific_board(): void
    {
        $user = User::factory()->create();
        $client = Client::factory()->create();
        $board = \App\Models\Board::factory()->create(['name' => 'Campaña Q3']);

        Livewire::actingAs($user)
            ->test(ProyectoModal::class)
            ->set('name', 'Proyecto En Tablero Especial')
            ->set('clientId', $client->id)
            ->set('boardId', $board->id)
            ->set('estimatedCost', '1000')
            ->set('service', 'web')
            ->set('orderDate', '2026-07-01')
            ->set('dueDate', '2026-08-01')
            ->set('description', 'Descripción.')
            ->call('guardar')
            ->assertDispatched('proyecto-guardado', wasCreated: true);

        $project = Project::where('name', 'Proyecto En Tablero Especial')->firstOrFail();
        $this->assertSame($board->id, $project->board_id);
    }

    public function test_crear_servicio_adds_a_new_service_with_a_unique_slug_and_selects_it(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(ProyectoModal::class)
            ->set('nuevoServicioNombre', 'Producción Audiovisual')
            ->call('crearServicio')
            ->assertSet('mostrarFormNuevoServicio', false)
            ->assertSet('nuevoServicioNombre', '');

        $servicio = Service::where('name', 'Producción Audiovisual')->firstOrFail();
        // Str::slug() transliteral a ASCII (quita acentos).
        $this->assertSame('produccion_audiovisual', $servicio->slug);

        // El servicio recién creado queda seleccionado de inmediato en el <select>.
        Livewire::actingAs($user)
            ->test(ProyectoModal::class)
            ->set('nuevoServicioNombre', 'Fotografía de Producto')
            ->call('crearServicio')
            ->assertSet('service', Service::where('name', 'Fotografía de Producto')->value('slug'));
    }

    public function test_crear_servicio_requires_a_name(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(ProyectoModal::class)
            ->set('nuevoServicioNombre', '')
            ->call('crearServicio')
            ->assertHasErrors(['nuevoServicioNombre']);
    }

    public function test_renombrar_servicio_updates_the_name_without_touching_the_slug(): void
    {
        $user = User::factory()->create();
        $servicio = Service::where('slug', 'web')->firstOrFail();

        Livewire::actingAs($user)
            ->test(ProyectoModal::class)
            ->call('renombrarServicio', $servicio->id, 'Sitios y Apps Web');

        $fresh = $servicio->fresh();
        $this->assertSame('Sitios y Apps Web', $fresh->name);
        $this->assertSame('web', $fresh->slug);
    }

    /**
     * Brief: al crear una tarjeta nueva directamente desde "Mi tablero", el
     * dueño de ese tablero debe quedar preasignado — si no, la tarjeta no
     * aparecería en el tablero desde el que se creó.
     */
    public function test_preasignar_usuario_id_preselects_that_user_when_creating(): void
    {
        $admin = User::factory()->create();
        $empleado = User::factory()->create();

        Livewire::actingAs($admin)
            ->test(ProyectoModal::class, ['preasignarUsuarioId' => $empleado->id])
            ->assertSet('assignedUserIds', [$empleado->id]);
    }

    public function test_preasignar_usuario_id_is_ignored_when_editing(): void
    {
        $admin = User::factory()->create();
        $empleado = User::factory()->create();
        $project = Project::factory()->create();

        Livewire::actingAs($admin)
            ->test(ProyectoModal::class, ['projectId' => $project->id, 'preasignarUsuarioId' => $empleado->id])
            ->assertSet('assignedUserIds', []);
    }

    public function test_renaming_a_service_updates_the_label_shown_for_existing_projects(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create(['service' => 'web']);

        $this->assertSame('Desarrollo Web', $project->service_label);

        Livewire::actingAs($user)
            ->test(ProyectoModal::class)
            ->call('renombrarServicio', Service::where('slug', 'web')->value('id'), 'Sitios y Apps Web');

        $this->assertSame('Sitios y Apps Web', $project->fresh()->service_label);
    }
}
