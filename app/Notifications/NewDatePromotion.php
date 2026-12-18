<?php

namespace App\Notifications;

use App\Models\DatePromotion;
use App\Notifications\Concerns\StoresInApp;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NewDatePromotion extends Notification implements ShouldQueue
{
    use Queueable, StoresInApp;

    public function __construct(private readonly DatePromotion $promotion)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $subject = 'Cerere nouă de promovare';

        return (new MailMessage)
            ->subject($subject)
            ->view('emails.notification', [
                'subject' => $subject,
                'tone' => 'info',
                'badge' => 'Promovare',
                'greeting' => 'Salut, '.$notifiable->name.'!',
                'lines' => [
                    'Firma "'.$this->promotion->providerProfile->company_name.'" vrea să promoveze ziua de '.$this->promotion->date->format('d.m.Y')
                        .' și plătește '.number_format((float) $this->promotion->amount, 2, ',', '.').' '.$this->promotion->currency
                        .' prin transfer, cu referința '.$this->promotion->reference.'.',
                    'Confirmă plata după ce o vezi în cont.',
                ],
                'actionText' => 'Vezi cererile',
                'actionUrl' => route('administration.subscriptions.index'),
            ]);
    }
}
