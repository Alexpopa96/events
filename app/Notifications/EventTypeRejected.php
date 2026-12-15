<?php

namespace App\Notifications;

use App\Models\EventType;
use App\Notifications\Concerns\StoresInApp;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class EventTypeRejected extends Notification implements ShouldQueue
{
    use Queueable, StoresInApp;

    public function __construct(private readonly EventType $eventType, private readonly string $reason)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $subject = 'Tipul de eveniment propus nu a fost aprobat';

        return (new MailMessage)
            ->subject($subject)
            ->view('emails.notification', [
                'subject' => $subject,
                'tone' => 'danger',
                'badge' => 'Tip de eveniment respins',
                'greeting' => 'Salut, '.$notifiable->name.'!',
                'lines' => [
                    'Tipul de eveniment "'.$this->eventType->label.'" nu a fost aprobat și a fost scos din anunțurile tale.',
                    'Motiv: '.$this->reason,
                ],
                'actionText' => 'Vezi anunțurile',
                'actionUrl' => route('provider.listings.index'),
            ]);
    }
}
