<?php

namespace App\Mail;

use App\Models\Alert;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/**
 * Espejo por correo de una `Alert` ya creada (ver `App\Observers\AlertObserver`).
 * No es una fuente de verdad aparte: solo formatea title/body/resourceUrl de
 * la alert para el canal de email, respetando `User::notify_email` (el
 * observer decide a quién enviar, este Mailable solo arma el mensaje).
 */
class AlertNotificationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Alert $alert) {}

    public function build(): self
    {
        return $this
            ->subject($this->alert->title)
            ->view('emails.alert-notification', [
                'alert' => $this->alert,
                'url' => $this->alert->resourceUrl(),
            ]);
    }
}
