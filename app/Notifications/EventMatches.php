<?php

namespace App\Notifications;

use App\Models\Listing;
use App\Notifications\Concerns\StoresInApp;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Collection;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;

/** New listings that fit the event the client is organising. */
class EventMatches extends Notification implements ShouldQueue
{
    use Queueable, StoresInApp;

    /** @param Collection<int, Listing> $listings */
    public function __construct(private readonly Collection $listings) {}

    public function via(object $notifiable): array
    {
        return ['mail', 'database', WebPushChannel::class];
    }

    public function toWebPush(object $notifiable): WebPushMessage
    {
        return (new WebPushMessage)
            ->title($this->subject())
            ->body($this->listings->first()->title)
            ->data(['url' => $this->url()]);
    }

    public function toMail(object $notifiable): MailMessage
    {
        $subject = $this->subject();
        $lines = ['Au apărut anunțuri care se potrivesc evenimentului tău.'];

        foreach ($this->listings->take(5) as $listing) {
            $lines[] = '• '.$listing->title.' — '.$listing->providerProfile->company_name;
        }

        if ($this->listings->count() > 5) {
            $lines[] = '...și altele.';
        }

        $lines[] = 'Poți schimba cât de des primești aceste mesaje din „Evenimentul meu”.';

        return (new MailMessage)
            ->subject($subject)
            ->view('emails.notification', [
                'subject' => $subject,
                'tone' => 'success',
                'badge' => 'Pentru evenimentul tău',
                'greeting' => 'Salut, '.$notifiable->name.'!',
                'lines' => $lines,
                'actionText' => 'Vezi recomandările',
                'actionUrl' => $this->url(),
            ]);
    }

    private function subject(): string
    {
        $count = $this->listings->count();

        return $count === 1 ? 'Un anunț nou pentru evenimentul tău' : "{$count} anunțuri noi pentru evenimentul tău";
    }

    private function url(): string
    {
        return $this->listings->count() === 1
            ? route('listings.show', $this->listings->first()->slug)
            : route('home');
    }
}
