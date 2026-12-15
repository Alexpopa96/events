<?php

namespace App\Notifications;

use App\Notifications\Concerns\StoresInApp;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;

/** The event is getting closer and some services are still not looked at. */
class EventReminder extends Notification implements ShouldQueue
{
    use Queueable, StoresInApp;

    /** @param list<string> $missing Names of the services still to be found. */
    public function __construct(private readonly int $months, private readonly array $missing) {}

    public function via(object $notifiable): array
    {
        return ['mail', 'database', WebPushChannel::class];
    }

    public function toWebPush(object $notifiable): WebPushMessage
    {
        return (new WebPushMessage)
            ->title($this->subject())
            ->body('Mai ai de găsit: '.implode(', ', $this->missing))
            ->data(['url' => route('home')]);
    }

    public function toMail(object $notifiable): MailMessage
    {
        $subject = $this->subject();

        return (new MailMessage)
            ->subject($subject)
            ->view('emails.notification', [
                'subject' => $subject,
                'tone' => 'info',
                'badge' => 'Planul tău',
                'greeting' => 'Salut, '.$notifiable->name.'!',
                'lines' => [
                    'Mai ai de găsit: '.implode(', ', $this->missing).'.',
                    'Furnizorii buni se ocupă din timp. Vezi recomandările noastre sau cere oferte.',
                ],
                'actionText' => 'Vezi planul',
                'actionUrl' => route('home'),
            ]);
    }

    private function subject(): string
    {
        return $this->months === 1
            ? 'Mai e cel mult o lună până la eveniment'
            : "Mai sunt cel mult {$this->months} luni până la eveniment";
    }
}
