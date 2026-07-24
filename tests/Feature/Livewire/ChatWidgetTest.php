<?php

namespace Tests\Feature\Livewire;

use App\Livewire\Chat\Widget;
use App\Models\Message;
use App\Models\User;
use App\Services\AsistenteIA;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ChatWidgetTest extends TestCase
{
    use RefreshDatabase;

    public function test_toggle_opens_and_closes_the_bubble(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(Widget::class)
            ->assertSet('open', false)
            ->call('toggle')
            ->assertSet('open', true)
            ->call('toggle')
            ->assertSet('open', false);
    }

    public function test_no_leidos_total_reflects_unread_count_even_when_closed(): void
    {
        $user = User::factory()->create();
        $otro = User::factory()->create();
        Message::factory()->count(2)->create(['sender_id' => $otro->id, 'recipient_id' => $user->id]);

        Livewire::actingAs($user)
            ->test(Widget::class)
            ->assertViewHas('noLeidosTotal', 2);
    }

    public function test_conversaciones_recientes_only_lists_users_with_existing_messages(): void
    {
        $user = User::factory()->create();
        $conMensajes = User::factory()->create();
        $sinMensajes = User::factory()->create();
        Message::factory()->create(['sender_id' => $user->id, 'recipient_id' => $conMensajes->id]);

        Livewire::actingAs($user)
            ->test(Widget::class)
            ->call('toggle')
            ->assertViewHas('conversaciones', function ($conversaciones) use ($conMensajes, $sinMensajes) {
                $ids = $conversaciones->pluck('id')->all();

                return in_array($conMensajes->id, $ids, true) && ! in_array($sinMensajes->id, $ids, true);
            });
    }

    public function test_conversaciones_recientes_are_sorted_by_last_message_desc(): void
    {
        $user = User::factory()->create();
        $antiguo = User::factory()->create();
        $reciente = User::factory()->create();

        Message::factory()->create(['sender_id' => $user->id, 'recipient_id' => $antiguo->id, 'created_at' => now()->subDay()]);
        Message::factory()->create(['sender_id' => $user->id, 'recipient_id' => $reciente->id, 'created_at' => now()]);

        Livewire::actingAs($user)
            ->test(Widget::class)
            ->call('toggle')
            // El "Asistente IA" queda siempre pineado en la lista (ver
            // conversacionesRecientes()) aunque no tenga mensajes, así que
            // no necesariamente es antiguo/reciente quienes ocupan
            // first()/last() — solo importa su orden relativo entre sí.
            ->assertViewHas('conversaciones', function ($conversaciones) use ($reciente, $antiguo) {
                $ids = $conversaciones->pluck('id')->values()->all();

                return array_search($reciente->id, $ids, true) < array_search($antiguo->id, $ids, true);
            });
    }

    public function test_mostrar_nuevo_chat_switches_to_the_search_view(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(Widget::class)
            ->call('mostrarNuevoChat')
            ->assertSet('vista', 'nuevo');
    }

    public function test_usuarios_busqueda_filters_by_name_and_excludes_self_and_inactive(): void
    {
        $user = User::factory()->create(['name' => 'Ana Admin']);
        $match = User::factory()->create(['name' => 'Ana Empleada']);
        User::factory()->create(['name' => 'Otro Cualquiera']);
        $suspendido = User::factory()->suspendido()->create(['name' => 'Ana Suspendida']);

        Livewire::actingAs($user)
            ->test(Widget::class)
            ->call('mostrarNuevoChat')
            ->set('busqueda', 'Ana')
            ->assertViewHas('resultadosBusqueda', function ($resultados) use ($match, $user, $suspendido) {
                $ids = $resultados->pluck('id')->all();

                return in_array($match->id, $ids, true)
                    && ! in_array($user->id, $ids, true)
                    && ! in_array($suspendido->id, $ids, true);
            });
    }

    public function test_usuarios_busqueda_is_empty_with_a_blank_search_term(): void
    {
        $user = User::factory()->create();
        User::factory()->create(['name' => 'Alguien']);

        Livewire::actingAs($user)
            ->test(Widget::class)
            ->call('mostrarNuevoChat')
            ->assertViewHas('resultadosBusqueda', fn ($resultados) => $resultados->isEmpty());
    }

    public function test_abrir_hilo_switches_view_and_sets_the_conversation_user(): void
    {
        $user = User::factory()->create();
        $otro = User::factory()->create();

        Livewire::actingAs($user)
            ->test(Widget::class)
            ->call('abrirHilo', $otro->id)
            ->assertSet('vista', 'hilo')
            ->assertSet('conversationUserId', $otro->id);
    }

    public function test_abrir_hilo_marks_unread_messages_from_that_user_as_read(): void
    {
        $user = User::factory()->create();
        $otro = User::factory()->create();
        $noLeido = Message::factory()->create(['sender_id' => $otro->id, 'recipient_id' => $user->id]);

        Livewire::actingAs($user)
            ->test(Widget::class)
            ->call('abrirHilo', $otro->id);

        $this->assertNotNull($noLeido->fresh()->read_at);
    }

    public function test_enviar_creates_a_message_in_the_open_thread(): void
    {
        $user = User::factory()->create();
        $otro = User::factory()->create();

        Livewire::actingAs($user)
            ->test(Widget::class)
            ->call('abrirHilo', $otro->id)
            ->set('body', 'Hola, ¿tienes un minuto?')
            ->call('enviar')
            ->assertSet('body', '');

        $this->assertDatabaseHas('messages', [
            'sender_id' => $user->id,
            'recipient_id' => $otro->id,
            'body' => 'Hola, ¿tienes un minuto?',
        ]);
    }

    public function test_enviar_requires_a_non_empty_body(): void
    {
        $user = User::factory()->create();
        $otro = User::factory()->create();

        Livewire::actingAs($user)
            ->test(Widget::class)
            ->call('abrirHilo', $otro->id)
            ->set('body', '')
            ->call('enviar')
            ->assertHasErrors(['body']);
    }

    public function test_enviar_does_nothing_without_an_open_conversation(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(Widget::class)
            ->set('body', 'Mensaje perdido')
            ->call('enviar');

        $this->assertDatabaseCount('messages', 0);
    }

    public function test_volver_a_lista_resets_the_open_thread(): void
    {
        $user = User::factory()->create();
        $otro = User::factory()->create();

        Livewire::actingAs($user)
            ->test(Widget::class)
            ->call('abrirHilo', $otro->id)
            ->call('volverALista')
            ->assertSet('vista', 'lista')
            ->assertSet('conversationUserId', null);
    }

    public function test_enviar_with_an_attachment_stores_the_file_and_its_metadata(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $otro = User::factory()->create();
        $file = UploadedFile::fake()->create('documento.pdf', 100, 'application/pdf');

        Livewire::actingAs($user)
            ->test(Widget::class)
            ->call('abrirHilo', $otro->id)
            ->set('adjunto', $file)
            ->call('enviar')
            ->assertSet('adjunto', null);

        $mensaje = Message::where('sender_id', $user->id)->where('recipient_id', $otro->id)->firstOrFail();
        $this->assertSame('documento.pdf', $mensaje->attachment_name);
        $this->assertSame('', $mensaje->body);
        Storage::disk('local')->assertExists($mensaje->attachment_path);
    }

    public function test_enviar_with_only_an_attachment_and_no_body_is_allowed(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $otro = User::factory()->create();
        $file = UploadedFile::fake()->image('foto.jpg');

        Livewire::actingAs($user)
            ->test(Widget::class)
            ->call('abrirHilo', $otro->id)
            ->set('body', '')
            ->set('adjunto', $file)
            ->call('enviar')
            ->assertHasNoErrors();

        $this->assertDatabaseCount('messages', 1);
    }

    public function test_enviar_requires_either_a_body_or_an_attachment(): void
    {
        $user = User::factory()->create();
        $otro = User::factory()->create();

        Livewire::actingAs($user)
            ->test(Widget::class)
            ->call('abrirHilo', $otro->id)
            ->set('body', '')
            ->call('enviar')
            ->assertHasErrors(['body']);

        $this->assertDatabaseCount('messages', 0);
    }

    public function test_enviar_rejects_a_file_over_the_size_limit(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $otro = User::factory()->create();
        $file = UploadedFile::fake()->create('grande.pdf', 10241);

        Livewire::actingAs($user)
            ->test(Widget::class)
            ->call('abrirHilo', $otro->id)
            ->set('adjunto', $file)
            ->call('enviar')
            ->assertHasErrors(['adjunto']);
    }

    public function test_quitar_adjunto_clears_the_pending_file(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $file = UploadedFile::fake()->create('documento.pdf', 100);

        Livewire::actingAs($user)
            ->test(Widget::class)
            ->set('adjunto', $file)
            ->call('quitarAdjunto')
            ->assertSet('adjunto', null);
    }

    public function test_it_does_not_dispatch_the_sound_on_initial_load_even_with_pre_existing_unread_messages(): void
    {
        $user = User::factory()->create();
        $otro = User::factory()->create();
        Message::factory()->create(['sender_id' => $otro->id, 'recipient_id' => $user->id]);

        Livewire::actingAs($user)
            ->test(Widget::class)
            ->assertNotDispatched('sonido-notificacion');
    }

    public function test_it_dispatches_the_sound_when_a_new_message_arrives(): void
    {
        $user = User::factory()->create();
        $otro = User::factory()->create();

        $component = Livewire::actingAs($user)->test(Widget::class);

        Message::factory()->create(['sender_id' => $otro->id, 'recipient_id' => $user->id]);

        $component->call('$refresh')->assertDispatched('sonido-notificacion');
    }

    public function test_it_does_not_dispatch_the_sound_when_the_unread_count_is_unchanged(): void
    {
        $user = User::factory()->create();
        $otro = User::factory()->create();
        Message::factory()->create(['sender_id' => $otro->id, 'recipient_id' => $user->id]);

        $component = Livewire::actingAs($user)->test(Widget::class);

        $component->call('$refresh')->assertNotDispatched('sonido-notificacion');
    }

    public function test_a_thread_does_not_leak_messages_from_a_third_user(): void
    {
        $user = User::factory()->create();
        $otro = User::factory()->create();
        $ajeno = User::factory()->create();
        Message::factory()->create(['sender_id' => $ajeno->id, 'recipient_id' => $user->id, 'body' => 'No debería verse aquí']);

        Livewire::actingAs($user)
            ->test(Widget::class)
            ->call('abrirHilo', $otro->id)
            ->assertViewHas('mensajes', fn ($mensajes) => $mensajes->isEmpty());
    }

    public function test_conversaciones_recientes_pins_the_ai_assistant_even_without_messages(): void
    {
        $user = User::factory()->create();
        $asistente = User::where('is_bot', true)->firstOrFail();

        Livewire::actingAs($user)
            ->test(Widget::class)
            ->call('toggle')
            ->assertViewHas('conversaciones', fn ($conversaciones) => $conversaciones->pluck('id')->contains($asistente->id));
    }

    public function test_usuarios_busqueda_excludes_the_ai_assistant(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(Widget::class)
            ->call('mostrarNuevoChat')
            ->set('busqueda', 'Asistente')
            ->assertViewHas('resultadosBusqueda', fn ($resultados) => $resultados->isEmpty());
    }

    public function test_enviar_a_la_asistente_ia_crea_la_respuesta_del_bot(): void
    {
        $user = User::factory()->create();
        $asistente = User::where('is_bot', true)->firstOrFail();

        $this->mock(AsistenteIA::class, function ($mock) {
            $mock->shouldReceive('responder')
                ->once()
                ->andReturn(['body' => 'Encontré una factura que coincide.', 'attachment' => null]);
        });

        Livewire::actingAs($user)
            ->test(Widget::class)
            ->call('abrirHilo', $asistente->id)
            ->set('body', 'Busca la factura de hace 3 meses')
            ->call('enviar');

        $this->assertDatabaseHas('messages', [
            'sender_id' => $asistente->id,
            'recipient_id' => $user->id,
            'body' => 'Encontré una factura que coincide.',
        ]);
    }

    public function test_enviar_a_la_asistente_ia_attaches_the_file_it_resolved(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('chat-attachments/asistente-ia/1-FAC-2026-001.pdf', 'contenido');

        $user = User::factory()->create();
        $asistente = User::where('is_bot', true)->firstOrFail();

        $this->mock(AsistenteIA::class, function ($mock) {
            $mock->shouldReceive('responder')
                ->once()
                ->andReturn([
                    'body' => 'Aquí está la factura.',
                    'attachment' => [
                        'path' => 'chat-attachments/asistente-ia/1-FAC-2026-001.pdf',
                        'name' => 'FAC-2026-001.pdf',
                        'mime' => 'application/pdf',
                        'size' => 9,
                    ],
                ]);
        });

        Livewire::actingAs($user)
            ->test(Widget::class)
            ->call('abrirHilo', $asistente->id)
            ->set('body', 'Adjunta la factura FAC-2026-001')
            ->call('enviar');

        $respuesta = Message::where('sender_id', $asistente->id)->where('recipient_id', $user->id)->firstOrFail();
        $this->assertSame('FAC-2026-001.pdf', $respuesta->attachment_name);
        $this->assertSame('application/pdf', $respuesta->attachment_mime);
    }

    public function test_abrir_chat_asistente_opens_the_panel_directly_in_the_assistant_thread(): void
    {
        $user = User::factory()->create();
        $asistente = User::where('is_bot', true)->firstOrFail();

        Livewire::actingAs($user)
            ->test(Widget::class)
            ->assertSet('open', false)
            ->call('abrirChatAsistente')
            ->assertSet('open', true)
            ->assertSet('vista', 'hilo')
            ->assertSet('conversationUserId', $asistente->id);
    }

    public function test_abrir_chat_asistente_marks_pending_assistant_messages_as_read(): void
    {
        $user = User::factory()->create();
        $asistente = User::where('is_bot', true)->firstOrFail();
        $noLeido = Message::factory()->create(['sender_id' => $asistente->id, 'recipient_id' => $user->id]);

        Livewire::actingAs($user)
            ->test(Widget::class)
            ->call('abrirChatAsistente');

        $this->assertNotNull($noLeido->fresh()->read_at);
    }

    public function test_no_leidos_asistente_reflects_only_unread_messages_from_the_bot(): void
    {
        $user = User::factory()->create();
        $otro = User::factory()->create();
        $asistente = User::where('is_bot', true)->firstOrFail();
        Message::factory()->create(['sender_id' => $asistente->id, 'recipient_id' => $user->id]);
        Message::factory()->create(['sender_id' => $otro->id, 'recipient_id' => $user->id]);

        Livewire::actingAs($user)
            ->test(Widget::class)
            ->assertViewHas('noLeidosAsistente', 1);
    }

    public function test_enviar_a_la_asistente_ia_falls_back_to_an_error_message_when_it_throws(): void
    {
        $user = User::factory()->create();
        $asistente = User::where('is_bot', true)->firstOrFail();

        $this->mock(AsistenteIA::class, function ($mock) {
            $mock->shouldReceive('responder')->once()->andThrow(new \RuntimeException('fallo de red'));
        });

        Livewire::actingAs($user)
            ->test(Widget::class)
            ->call('abrirHilo', $asistente->id)
            ->set('body', 'Busca algo')
            ->call('enviar');

        $this->assertDatabaseHas('messages', [
            'sender_id' => $asistente->id,
            'recipient_id' => $user->id,
            'body' => 'Tuve un problema para procesar tu mensaje. Intenta de nuevo en un momento.',
        ]);
    }
}
