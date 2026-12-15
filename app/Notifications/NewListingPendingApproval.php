<?php

namespace App\Notifications;

use App\Models\Listing;
use App\Notifications\Concerns\StoresInApp;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NewListingPendingApproval extends Notification implements ShouldQueue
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
        $subject = 'Anunț nou în așteptare de aprobare';

        return (new MailMessage)
            ->subject($subject)
            ->view('emails.notification', [
                'subject' => $subject,
                'tone' => 'info',
                'badge' => 'Anunț nou',
                'greeting' => 'Salut, '.$notifiable->name.'!',
                'lines' => [
                    'Firma "'.$this->listing->providerProfile->company_name.'" a trimis anunțul "'.$this->listing->title.'" spre verificare.',
                ],
                'actionText' => 'Verifică anunțul',
                'actionUrl' => route('administration.listings.show', $this->listing),
            ]);
    }
}
