<?php

namespace App\Notifications;

use App\Models\Offer;
use App\Models\OfferRevision;
use App\Notifications\Concerns\StoresInApp;
use App\Support\Offers\OfferPdf;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;

class OfferReceived extends Notification implements ShouldQueue
{
    use Queueable, StoresInApp;

    public function __construct(private readonly Offer $offer, private readonly bool $updated = false, private readonly ?OfferRevision $revision = null) {}

    /** The bell entry needs only the text, so it never renders the PDF. */
    public function toDatabase(object $notifiable): array
    {
        $data = $this->message($notifiable)->viewData;

        return [
            'title' => $data['badge'],
            'subject' => $data['subject'],
            'body' => $data['lines'][0],
            'tone' => $data['tone'],
            'url' => $data['actionUrl'],
        ];
    }

    public function via(object $notifiable): array
    {
        return ['mail', 'database', WebPushChannel::class];
    }

    public function toWebPush(object $notifiable): WebPushMessage
    {
        $company = $this->offer->providerProfile->company_name;

        return (new WebPushMessage)
            ->title($this->updated ? "$company și-a actualizat oferta" : 'Ai primit o ofertă nouă')
            ->body("$company: ".$this->price().' lei pentru "'.$this->offer->quoteRequest->title.'"')
            ->data(['url' => route('quote-requests.show', $this->offer->quote_request_id).'#oferte']);
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = $this->message($notifiable);
        $terms = $this->revision ?? $this->offer;

        $mail->viewData['summary'] = [
            'total' => $this->price().' lei',
            'caption' => 'valabil până la '.$terms->valid_until->format('d.m.Y'),
            'rows' => array_filter([
                'Furnizor' => $this->offer->providerProfile->company_name,
                'Data evenimentului' => ($terms->event_date ?? $this->offer->quoteRequest->event_date)?->format('d.m.Y'),
                'Locație' => $terms->location ?? $this->offer->quoteRequest->city,
                'Invitați' => $terms->guest_count ?? $this->offer->quoteRequest->guest_count,
            ]),
        ];

        return $mail
            ->attachData(OfferPdf::render($this->offer, $this->revision), OfferPdf::filename($this->offer), ['mime' => 'application/pdf']);
    }

    private function price(): string
    {
        return number_format($this->revision?->price ?? $this->offer->price, 0, ',', '.');
    }

    private function message(object $notifiable): MailMessage
    {
        $company = $this->offer->providerProfile->company_name;
        $subject = $this->updated ? "$company și-a actualizat oferta" : 'Ai primit o ofertă nouă';

        return (new MailMessage)
            ->subject($subject)
            ->view('emails.notification', [
                'subject' => $subject,
                'tone' => 'success',
                'badge' => $this->updated ? 'Ofertă actualizată' : 'Ofertă nouă',
                'greeting' => 'Salut, '.$notifiable->name.'!',
                'lines' => [
                    "$company ți-a trimis o ofertă de ".$this->price().' lei pentru "'.$this->offer->quoteRequest->title.'".',
                    'Propunerea completă este atașată în format PDF. Oferta este valabilă până la '.$this->offer->valid_until->format('d.m.Y').'. O poți compara cu celelalte și o poți accepta direct din cont.',
                ],
                'actionText' => 'Vezi oferta',
                'actionUrl' => route('quote-requests.show', $this->offer->quote_request_id).'#oferte',
            ]);
    }
}
