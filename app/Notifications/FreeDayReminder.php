<?php

namespace App\Notifications;

use App\Models\Listing;
use App\Notifications\Concerns\StoresInApp;
use App\Support\PromotionSettings;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\URL;
use Symfony\Component\Mime\Email;

class FreeDayReminder extends Notification implements ShouldQueue
{
    use Queueable, StoresInApp;

    public function __construct(private readonly Listing $listing, private readonly string $day) {}

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $date = Carbon::parse($this->day)->locale('ro')->translatedFormat('j F');
        $subject = 'Sâmbătă, '.$date.', e încă liberă';
        $price = number_format(PromotionSettings::all()['price'], 0, ',', '.');

        $unsubscribe = URL::signedRoute('reminders.unsubscribe', ['providerProfile' => $this->listing->provider_profile_id]);

        return (new MailMessage)
            ->subject($subject)
            // Lets the mail client show its own unsubscribe button (RFC 8058).
            ->withSymfonyMessage(function (Email $message) use ($unsubscribe) {
                $message->getHeaders()->addTextHeader('List-Unsubscribe', "<{$unsubscribe}>");
                $message->getHeaders()->addTextHeader('List-Unsubscribe-Post', 'List-Unsubscribe=One-Click');
            })
            ->view('emails.notification', [
                'subject' => $subject,
                'tone' => 'info',
                'badge' => 'Zi liberă',
                'greeting' => 'Salut, '.$notifiable->name.'!',
                'lines' => [
                    'Sâmbătă, '.$date.', apare liberă în calendarul anunțului "'.$this->listing->title.'".',
                    'O poți promova cu '.$price.' lei: anunțul apare primul la clienții care caută un furnizor liber în acea zi.',
                    'Dacă ziua e deja ocupată, blocheaz-o în calendar ca să nu primești cereri pentru ea.',
                ],
                'actionText' => 'Promovează ziua',
                'actionUrl' => route('provider.availability.index', ['listing' => $this->listing->id, 'promoveaza' => $this->day]),
                'unsubscribeUrl' => $unsubscribe,
            ]);
    }
}
