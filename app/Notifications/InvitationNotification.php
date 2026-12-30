<?php

namespace App\Notifications;

use App\Models\Invitation;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Encrypted on the queue because the payload carries the invitation token. */
class InvitationNotification extends Notification implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public function __construct(private string $token) {}

    public function via(Invitation $invitation): array
    {
        return ['mail'];
    }

    public function toMail(Invitation $invitation): MailMessage
    {
        return (new MailMessage)
            ->subject('Invitación a '.config('app.name'))
            ->line('Recibió una invitación para participar en '.config('app.name').' como '.mb_strtolower($invitation->role->label()).'.')
            ->action('Crear mi cuenta', route('invitations.accept', $this->token))
            ->line('La invitación vence el '.$invitation->expires_at->format('d/m/Y').' a las '.$invitation->expires_at->format('H:i').'.')
            ->line('Si no esperaba este correo, puede ignorarlo.');
    }
}
