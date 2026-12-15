<?php

namespace App\Notifications;

use App\Support\RichText;
use App\Models\QuoteRequest;
use App\Notifications\Concerns\StoresInApp;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;

/**
 * Tells a provider that a client filled in the request form on one of their pages.
 */
class DirectQuoteRequestReceived extends Notification implements ShouldQueue
{
    use Queueable, StoresInApp;

    public function __construct(private readonly QuoteRequest $quoteRequest) {}

    public function via(object $notifiable): array
    {
        return ['mail', 'database', WebPushChannel::class];
    }

    public function toWebPush(object $notifiable): WebPushMessage
    {
        return (new WebPushMessage)
            ->title('Ai o cerere nouă')
            ->body($this->quoteRequest->name.': '.$this->quoteRequest->title)
            ->data(['url' => route('provider.leads.index', ['cerere' => $this->quoteRequest->id])]);
    }

    public function toMail(object $notifiable): MailMessage
    {
        $subject = 'Ai o cerere nouă de la un client';

        return (new MailMessage)
            ->subject($subject)
            ->view('emails.notification', [
                'subject' => $subject,
                'tone' => 'info',
                'badge' => 'Cerere nouă',
                'greeting' => 'Salut, '.$notifiable->name.'!',
                'lines' => [
                    $this->quoteRequest->name.' ți-a trimis o cerere: "'.$this->quoteRequest->title.'".',
                    RichText::plain($this->quoteRequest->message),
                ],
                'actionText' => 'Vezi cererea',
                'actionUrl' => route('provider.leads.index', ['cerere' => $this->quoteRequest->id]),
            ]);
    }
}
