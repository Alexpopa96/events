<?php

namespace App\Notifications;

use App\Models\PlanRequest;
use App\Notifications\Concerns\StoresInApp;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PlanActivated extends Notification implements ShouldQueue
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
        $subject = 'Planul tău este activ';

        return (new MailMessage)
            ->subject($subject)
            ->view('emails.notification', [
                'subject' => $subject,
                'tone' => 'success',
                'badge' => 'Plată confirmată',
                'greeting' => 'Mulțumim, '.$notifiable->name.'!',
                'lines' => [
                    'Am primit plata (referința '.$this->planRequest->reference.') și planul '.$this->planRequest->plan->name.' este acum activ.',
                    'Factura o găsești în secțiunea Abonament & facturi.',
                ],
                'actionText' => 'Vezi abonamentul',
                'actionUrl' => route('provider.subscription.index'),
            ]);
    }
}
