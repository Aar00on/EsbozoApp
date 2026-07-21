<?php

namespace Tests\Feature;

use App\Mail\AlertNotificationMail;
use App\Models\Alert;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Brief: "las notificaciones de los usuarios y administradores tienen que
 * ser también notificadas en sus respectivos correos" — ver
 * `App\Observers\AlertObserver::created()`.
 */
class AlertObserverTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_personal_alert_emails_only_that_user_when_opted_in(): void
    {
        $user = User::factory()->create(['notify_email' => true]);
        $otherUser = User::factory()->create(['notify_email' => true]);
        // Project::factory() encadena la creación de un Client, que a su vez
        // dispara su propia alert global ('cliente_nuevo') vía ClientObserver
        // — Mail::fake() se llama DESPUÉS para no contar esos correos
        // incidentales en la aserción de abajo.
        $project = Project::factory()->create();

        Mail::fake();

        $alert = Alert::factory()->for($user)->create([
            'related_type' => Project::class,
            'related_id' => $project->id,
        ]);

        Mail::assertSent(AlertNotificationMail::class, function ($mail) use ($alert, $user) {
            return $mail->hasTo($user->email) && $mail->alert->is($alert);
        });
        Mail::assertSent(AlertNotificationMail::class, 1);
    }

    public function test_a_personal_alert_does_not_email_a_user_who_opted_out(): void
    {
        Mail::fake();

        $user = User::factory()->create(['notify_email' => false]);
        Alert::factory()->for($user)->create();

        Mail::assertNotSent(AlertNotificationMail::class);
    }

    public function test_a_global_alert_emails_every_opted_in_active_user(): void
    {
        Mail::fake();

        $optedIn = User::factory()->create(['notify_email' => true, 'status' => 'activo']);
        $optedOut = User::factory()->create(['notify_email' => false, 'status' => 'activo']);
        $inactive = User::factory()->create(['notify_email' => true, 'status' => 'inactivo']);

        Alert::factory()->global()->create();

        Mail::assertSent(AlertNotificationMail::class, function ($mail) use ($optedIn) {
            return $mail->hasTo($optedIn->email);
        });
        Mail::assertSent(AlertNotificationMail::class, 1);
        $this->assertFalse($optedOut->notify_email);
        $this->assertNotSame('activo', $inactive->status);
    }
}
