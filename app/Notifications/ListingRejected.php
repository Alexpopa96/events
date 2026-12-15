<?php

namespace App\Notifications;

use App\Models\Listing;
use App\Notifications\Concerns\StoresInApp;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ListingRejected extends Notification implements ShouldQueue
{
    use Queueable, StoresInApp;

    public function __construct(
        private readonly Listing $listing,
        private readonly string $reason,
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $subject = 'Anunțul tău nu a fost aprobat';

        return (new MailMessage)
            ->subject($subject)
            ->view('emails.notification', [
                'subject' => $subject,
                'tone' => 'danger',
                'badge' => 'Anunț respins',
                'greeting' => 'Salut, '.$notifiable->name.'!',
                'lines' => [
                    'Anunțul "'.$this->listing->title.'" nu a fost aprobat și nu este vizibil clienților.',
                    'Motiv: '.$this->reason,
                    'Corectează anunțul și trimite-l din nou spre verificare.',
                ],
                'actionText' => 'Editează anunțul',
                'actionUrl' => route('provider.listings.edit', $this->listing),
            ]);
    }
}
