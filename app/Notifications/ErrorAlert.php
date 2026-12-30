<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ErrorAlert extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(private string $type, private string $message, private string $place) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Error en '.config('app.name'))
            ->line('La aplicación registró un error:')
            ->line(class_basename($this->type).': '.$this->message)
            ->line($this->place)
            ->action('Ver los errores', route('admin.system'))
            ->line('Si se repite, no recibirá otro correo sobre él hasta mañana.');
    }
}
