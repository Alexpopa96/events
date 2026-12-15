<?php

namespace App\Notifications;

use App\Models\EventType;
use App\Notifications\Concerns\StoresInApp;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class EventTypeApproved extends Notification implements ShouldQueue
{
    use Queueable, StoresInApp;

    public function __construct(private readonly EventType $eventType)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $subject = 'Tipul de eveniment propus a fost aprobat';

        return (new MailMessage)
            ->subject($subject)
            ->view('emails.notification', [
                'subject' => $subject,
                'tone' => 'success',
                'badge' => 'Tip de eveniment aprobat',
                'greeting' => 'Salut, '.$notifiable->name.'!',
                'lines' => [
                    'Tipul de eveniment "'.$this->eventType->label.'" a fost aprobat și poate fi folosit în anunțurile tale.',
                ],
                'actionText' => 'Vezi anunțurile',
                'actionUrl' => route('provider.listings.index'),
            ]);
    }
}
