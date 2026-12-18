<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Sent to an address, which may not have an account yet. */
class EventInvitation extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(private readonly string $from) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $subject = "{$this->from} te invită să organizați împreună un eveniment";

        return (new MailMessage)
            ->subject($subject)
            ->view('emails.notification', [
                'subject' => $subject,
                'tone' => 'info',
                'badge' => 'Invitație',
                'greeting' => 'Salut!',
                'lines' => [
                    "{$this->from} vrea să organizați împreună: checklist, buget, oferte și lista de invitați.",
                    'Intră în contul de client cu această adresă de email (sau creează unul) și acceptă invitația din pagina „Echipa”.',
                ],
                'actionText' => 'Vezi invitația',
                'actionUrl' => route('planning.team'),
            ]);
    }
}
