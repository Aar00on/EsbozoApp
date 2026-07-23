<?php

namespace App\Observers;

use App\Mail\AlertNotificationMail;
use App\Models\Alert;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Espejo por correo de cada `Alert` nueva (brief: "las notificaciones de los
 * usuarios y administradores tienen que ser también notificadas en sus
 * respectivos correos"). Mismo criterio de destinatarios que la visibilidad
 * in-app (`NotificationsDropdown`/`Notificaciones\Index`): una alert con
 * `user_id` va solo a ese usuario; una alert global (`user_id` null) va a
 * todos los usuarios activos — en ambos casos, solo si `notify_email` está
 * activado (toggle real de `Configuracion\Index`, antes decorativo).
 *
 * El envío es SÍNCRONO (no encolado): este hosting compartido no puede
 * correr un queue worker persistente, solo cron (`schedule:run`). Un fallo
 * de envío se registra en logs pero NUNCA debe impedir que la alert se cree.
 */
class AlertObserver
{
    public function created(Alert $alert): void
    {
        $recipients = $alert->user_id !== null
            ? User::where('id', $alert->user_id)->where('notify_email', true)->get()
            : User::where('status', 'activo')->where('notify_email', true)->where('is_bot', false)->get();

        foreach ($recipients as $user) {
            if (blank($user->email)) {
                continue;
            }

            try {
                Mail::to($user->email)->send(new AlertNotificationMail($alert));
            } catch (\Throwable $e) {
                Log::warning('No se pudo enviar el correo de notificación de la alert.', [
                    'alert_id' => $alert->id,
                    'user_id' => $user->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }
}
