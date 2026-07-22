<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\ProjectAttachment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProjectAttachmentDownloadControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        $attachment = ProjectAttachment::factory()->create();

        $this->get(route('proyectos.adjuntos.descargar', $attachment))->assertRedirect(route('login'));
    }

    public function test_an_assigned_employee_can_download(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $project = Project::factory()->create();
        $project->assignedUsers()->attach($user->id);
        $path = 'project-attachments/'.$project->id.'/archivo.pdf';
        Storage::disk('local')->put($path, 'contenido');
        $attachment = ProjectAttachment::factory()->create(['project_id' => $project->id, 'path' => $path]);

        $this->actingAs($user)->get(route('proyectos.adjuntos.descargar', $attachment))->assertOk();
    }

    public function test_admin_can_download_any_attachment(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => 'admin']);
        $project = Project::factory()->create();
        $path = 'project-attachments/'.$project->id.'/archivo.pdf';
        Storage::disk('local')->put($path, 'contenido');
        $attachment = ProjectAttachment::factory()->create(['project_id' => $project->id, 'path' => $path]);

        $this->actingAs($admin)->get(route('proyectos.adjuntos.descargar', $attachment))->assertOk();
    }

    public function test_a_non_assigned_employee_cannot_download(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $project = Project::factory()->create();
        $path = 'project-attachments/'.$project->id.'/archivo.pdf';
        Storage::disk('local')->put($path, 'contenido');
        $attachment = ProjectAttachment::factory()->create(['project_id' => $project->id, 'path' => $path]);

        $this->actingAs($user)->get(route('proyectos.adjuntos.descargar', $attachment))->assertForbidden();
    }
}
