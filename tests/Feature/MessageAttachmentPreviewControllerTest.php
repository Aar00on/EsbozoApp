<?php

namespace Tests\Feature;

use App\Models\Message;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Ruta "ver" (brief: "agregar una vista previa a los archivos... en los
 * chats") — mismo control de acceso que
 * `MessageAttachmentDownloadControllerTest`, pero siempre inline.
 */
class MessageAttachmentPreviewControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        $message = Message::factory()->create();

        $this->get(route('chat.adjuntos.ver', $message))->assertRedirect(route('login'));
    }

    public function test_the_sender_can_preview_the_attachment(): void
    {
        Storage::fake('local');
        $sender = User::factory()->create();
        $recipient = User::factory()->create();
        $path = 'chat-attachments/1-2/archivo.pdf';
        Storage::disk('local')->put($path, 'contenido');
        $message = Message::factory()->create([
            'sender_id' => $sender->id,
            'recipient_id' => $recipient->id,
            'attachment_path' => $path,
            'attachment_name' => 'archivo.pdf',
            'attachment_mime' => 'application/pdf',
        ]);

        $this->actingAs($sender)->get(route('chat.adjuntos.ver', $message))->assertOk();
    }

    public function test_a_third_user_cannot_preview_the_attachment(): void
    {
        Storage::fake('local');
        $sender = User::factory()->create();
        $recipient = User::factory()->create();
        $ajeno = User::factory()->create();
        $path = 'chat-attachments/1-2/archivo.pdf';
        Storage::disk('local')->put($path, 'contenido');
        $message = Message::factory()->create([
            'sender_id' => $sender->id,
            'recipient_id' => $recipient->id,
            'attachment_path' => $path,
            'attachment_name' => 'archivo.pdf',
            'attachment_mime' => 'application/pdf',
        ]);

        $this->actingAs($ajeno)->get(route('chat.adjuntos.ver', $message))->assertForbidden();
    }

    public function test_a_message_without_an_attachment_returns_404(): void
    {
        $sender = User::factory()->create();
        $message = Message::factory()->create(['sender_id' => $sender->id]);

        $this->actingAs($sender)->get(route('chat.adjuntos.ver', $message))->assertNotFound();
    }

    public function test_it_never_forces_a_download_regardless_of_file_type(): void
    {
        Storage::fake('local');
        $sender = User::factory()->create();
        $recipient = User::factory()->create();
        $path = 'chat-attachments/1-2/archivo.pdf';
        Storage::disk('local')->put($path, 'contenido');
        $message = Message::factory()->create([
            'sender_id' => $sender->id,
            'recipient_id' => $recipient->id,
            'attachment_path' => $path,
            'attachment_name' => 'archivo.pdf',
            'attachment_mime' => 'application/pdf',
        ]);

        $response = $this->actingAs($sender)->get(route('chat.adjuntos.ver', $message));

        $response->assertOk();
        $this->assertStringNotContainsString('attachment', (string) $response->headers->get('Content-Disposition'));
    }
}
