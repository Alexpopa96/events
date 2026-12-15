<?php

namespace App\Notifications;

use App\Models\Category;
use App\Notifications\Concerns\StoresInApp;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class CategoryApproved extends Notification implements ShouldQueue
{
    use Queueable, StoresInApp;

    public function __construct(private readonly Category $category)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $subject = 'Categoria propusă a fost aprobată';

        return (new MailMessage)
            ->subject($subject)
            ->view('emails.notification', [
                'subject' => $subject,
                'tone' => 'success',
                'badge' => 'Categorie aprobată',
                'greeting' => 'Salut, '.$notifiable->name.'!',
                'lines' => [
                    'Categoria "'.$this->category->name.'" a fost aprobată și poate fi folosită în anunțurile tale.',
                ],
                'actionText' => 'Vezi anunțurile',
                'actionUrl' => route('provider.listings.index'),
            ]);
    }
}
