<?php

namespace App\Notifications;

use App\Models\ProviderSubscription;
use App\Notifications\Concerns\StoresInApp;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SubscriptionRenewalFailed extends Notification implements ShouldQueue
{
    use Queueable, StoresInApp;

    public function __construct(private readonly ProviderSubscription $subscription) {}

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $subject = 'Plata abonamentului nu a reușit';

        return (new MailMessage)
            ->subject($subject)
            ->view('emails.notification', [
                'subject' => $subject,
                'tone' => 'danger',
                'badge' => 'Plată eșuată',
                'greeting' => 'Salut, '.$notifiable->name.'!',
                'lines' => [
                    'Cardul tău a fost refuzat la reînnoirea planului '.$this->subscription->plan->name.'.',
                    'Planul rămâne activ până la '.$this->subscription->ends_at->format('d.m.Y').'. Schimbă cardul ca să nu pierzi beneficiile.',
                ],
                'actionText' => 'Schimbă cardul',
                'actionUrl' => route('provider.subscription.index'),
            ]);
    }
}
