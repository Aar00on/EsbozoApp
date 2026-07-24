<?php

namespace Tests\Feature;

use App\Models\Message;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MessageAttachmentDownloadControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        $message = Message::factory()->create();

        $this->get(route('chat.adjuntos.descargar', $message))->assertRedirect(route('login'));
    }

    public function test_the_sender_can_access_the_attachment(): void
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

        $this->actingAs($sender)->get(route('chat.adjuntos.descargar', $message))->assertOk();
    }

    public function test_the_recipient_can_access_the_attachment(): void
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

        $this->actingAs($recipient)->get(route('chat.adjuntos.descargar', $message))->assertOk();
    }

    public function test_a_third_user_cannot_access_the_attachment(): void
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

        $this->actingAs($ajeno)->get(route('chat.adjuntos.descargar', $message))->assertForbidden();
    }

    public function test_a_message_without_an_attachment_returns_404(): void
    {
        $sender = User::factory()->create();
        $message = Message::factory()->create(['sender_id' => $sender->id]);

        $this->actingAs($sender)->get(route('chat.adjuntos.descargar', $message))->assertNotFound();
    }

    public function test_image_attachments_also_force_a_download_on_this_route(): void
    {
        // La vista previa inline vive en una ruta aparte — ver
        // MessageAttachmentPreviewControllerTest — esta ruta de "descargar"
        // siempre fuerza attachment, imágenes incluidas (brief: "agregar la
        // opción de poder descargar los archivos" como acción explícita).
        Storage::fake('local');
        $sender = User::factory()->create();
        $recipient = User::factory()->create();
        $path = 'chat-attachments/1-2/foto.jpg';
        Storage::disk('local')->put($path, 'contenido-imagen');
        $message = Message::factory()->create([
            'sender_id' => $sender->id,
            'recipient_id' => $recipient->id,
            'attachment_path' => $path,
            'attachment_name' => 'foto.jpg',
            'attachment_mime' => 'image/jpeg',
        ]);

        $response = $this->actingAs($sender)->get(route('chat.adjuntos.descargar', $message));

        $response->assertOk();
        $this->assertStringContainsString('attachment', (string) $response->headers->get('Content-Disposition'));
    }

    public function test_non_image_attachments_force_a_download(): void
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

        $response = $this->actingAs($sender)->get(route('chat.adjuntos.descargar', $message));

        $response->assertOk();
        $this->assertStringContainsString('attachment', (string) $response->headers->get('Content-Disposition'));
    }
}
