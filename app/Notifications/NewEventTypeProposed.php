<?php

namespace App\Notifications;

use App\Models\EventType;
use App\Models\ProviderProfile;
use App\Notifications\Concerns\StoresInApp;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NewEventTypeProposed extends Notification implements ShouldQueue
{
    use Queueable, StoresInApp;

    public function __construct(private readonly EventType $eventType, private readonly ProviderProfile $provider)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $subject = 'Tip de eveniment nou în așteptare de aprobare';

        return (new MailMessage)
            ->subject($subject)
            ->view('emails.notification', [
                'subject' => $subject,
                'tone' => 'info',
                'badge' => 'Tip de eveniment nou',
                'greeting' => 'Salut, '.$notifiable->name.'!',
                'lines' => [
                    'Firma "'.$this->provider->company_name.'" a propus tipul de eveniment "'.$this->eventType->label.'".',
                ],
                'actionText' => 'Verifică propunerea',
                'actionUrl' => route('administration.nomenclatures.index').'#eventTypes',
            ]);
    }
}
