<?php

namespace App\Notifications;

use App\Models\ProviderSubscription;
use App\Notifications\Concerns\StoresInApp;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SubscriptionExpired extends Notification implements ShouldQueue
{
    use Queueable, StoresInApp;

    public function __construct(private readonly ProviderSubscription $subscription) {}

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $subject = 'Abonamentul tău a expirat';

        return (new MailMessage)
            ->subject($subject)
            ->view('emails.notification', [
                'subject' => $subject,
                'tone' => 'danger',
                'badge' => 'Abonament expirat',
                'greeting' => 'Salut, '.$notifiable->name.'!',
                'lines' => [
                    'Planul "'.$this->subscription->plan->name.'" a expirat pe '.$this->subscription->ends_at->format('d.m.Y').' și contul tău a trecut pe planul gratuit.',
                    'Rămân vizibile doar anunțurile incluse în planul gratuit. Celelalte sunt ascunse, nu șterse: poți alege din cont care rămâne activ, iar toate reapar când reactivezi planul.',
                ],
                'actionText' => 'Vezi abonamentele',
                'actionUrl' => route('provider.subscription.index'),
            ]);
    }
}
