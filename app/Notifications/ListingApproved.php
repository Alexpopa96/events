<?php

namespace App\Notifications;

use App\Models\Listing;
use App\Notifications\Concerns\StoresInApp;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ListingApproved extends Notification implements ShouldQueue
{
    use Queueable, StoresInApp;

    public function __construct(private readonly Listing $listing)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $subject = 'Anunțul tău a fost publicat';

        return (new MailMessage)
            ->subject($subject)
            ->view('emails.notification', [
                'subject' => $subject,
                'tone' => 'success',
                'badge' => 'Anunț publicat',
                'greeting' => 'Vești bune, '.$notifiable->name.'!',
                'lines' => [
                    'Anunțul "'.$this->listing->title.'" a fost aprobat și este acum vizibil clienților.',
                ],
                'actionText' => 'Vezi anunțul',
                'actionUrl' => route('listings.show', $this->listing->slug),
            ]);
    }
}
