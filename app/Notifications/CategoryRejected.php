<?php

namespace App\Notifications;

use App\Models\Category;
use App\Notifications\Concerns\StoresInApp;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class CategoryRejected extends Notification implements ShouldQueue
{
    use Queueable, StoresInApp;

    public function __construct(private readonly Category $category, private readonly string $reason)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $subject = 'Categoria propusă nu a fost aprobată';

        return (new MailMessage)
            ->subject($subject)
            ->view('emails.notification', [
                'subject' => $subject,
                'tone' => 'danger',
                'badge' => 'Categorie respinsă',
                'greeting' => 'Salut, '.$notifiable->name.'!',
                'lines' => [
                    'Categoria "'.$this->category->name.'" nu a fost aprobată. Alege altă categorie pentru anunț.',
                    'Motiv: '.$this->reason,
                ],
                'actionText' => 'Vezi anunțurile',
                'actionUrl' => route('provider.listings.index'),
            ]);
    }
}
