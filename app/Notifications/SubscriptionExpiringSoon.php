<?php

namespace App\Notifications;

use App\Models\ProviderSubscription;
use App\Notifications\Concerns\StoresInApp;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SubscriptionExpiringSoon extends Notification implements ShouldQueue
{
    use Queueable, StoresInApp;

    public function __construct(private readonly ProviderSubscription $subscription) {}

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $daysLeft = max(0, (int) today()->diffInDays($this->subscription->ends_at->copy()->startOfDay(), false));
        $subject = 'Abonamentul tău expiră curând';

        return (new MailMessage)
            ->subject($subject)
            ->view('emails.notification', [
                'subject' => $subject,
                'tone' => 'info',
                'badge' => 'Abonament pe final',
                'greeting' => 'Salut, '.$notifiable->name.'!',
                'lines' => [
                    'Planul "'.$this->subscription->plan->name.'" expiră pe '.$this->subscription->ends_at->format('d.m.Y')
                        .' ('.$daysLeft.' '.($daysLeft === 1 ? 'zi' : 'zile').' rămase).',
                    'După această dată contul trece pe planul gratuit. Planul nu se reînnoiește automat.',
                ],
                'actionText' => 'Vezi abonamentul',
                'actionUrl' => route('provider.subscription.index'),
            ]);
    }
}
