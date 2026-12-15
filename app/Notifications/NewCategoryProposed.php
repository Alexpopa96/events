<?php

namespace App\Notifications;

use App\Models\Category;
use App\Models\ProviderProfile;
use App\Notifications\Concerns\StoresInApp;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NewCategoryProposed extends Notification implements ShouldQueue
{
    use Queueable, StoresInApp;

    public function __construct(private readonly Category $category, private readonly ProviderProfile $provider)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $subject = 'Categorie nouă în așteptare de aprobare';

        return (new MailMessage)
            ->subject($subject)
            ->view('emails.notification', [
                'subject' => $subject,
                'tone' => 'info',
                'badge' => 'Categorie nouă',
                'greeting' => 'Salut, '.$notifiable->name.'!',
                'lines' => [
                    'Firma "'.$this->provider->company_name.'" a propus categoria "'.$this->category->name.'".',
                ],
                'actionText' => 'Verifică categoria',
                'actionUrl' => route('administration.nomenclatures.index'),
            ]);
    }
}
