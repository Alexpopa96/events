<?php

namespace App\Notifications;

use App\Models\PlanRequest;
use App\Notifications\Concerns\StoresInApp;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PlanRequestRejected extends Notification implements ShouldQueue
{
    use Queueable, StoresInApp;

    public function __construct(private readonly PlanRequest $planRequest)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $subject = 'Cererea de abonament nu a fost confirmată';

        return (new MailMessage)
            ->subject($subject)
            ->view('emails.notification', [
                'subject' => $subject,
                'tone' => 'warning',
                'badge' => 'Abonament',
                'greeting' => 'Salut, '.$notifiable->name.'!',
                'lines' => array_values(array_filter([
                    'Nu am putut confirma plata pentru planul '.$this->planRequest->plan->name.' (referința '.$this->planRequest->reference.').',
                    $this->planRequest->note ? 'Motiv: '.$this->planRequest->note : null,
                    'Poți face o nouă cerere oricând din pagina de abonament.',
                ])),
                'actionText' => 'Vezi abonamentul',
                'actionUrl' => route('provider.subscription.index'),
            ]);
    }
}
