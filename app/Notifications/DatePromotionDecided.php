<?php

namespace App\Notifications;

use App\Models\DatePromotion;
use App\Notifications\Concerns\StoresInApp;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class DatePromotionDecided extends Notification implements ShouldQueue
{
    use Queueable, StoresInApp;

    public function __construct(private readonly DatePromotion $promotion)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $active = $this->promotion->status === DatePromotion::ACTIVE;
        $subject = $active ? 'Promovarea ta este activă' : 'Cererea de promovare nu a fost confirmată';
        $day = $this->promotion->date->format('d.m.Y');

        return (new MailMessage)
            ->subject($subject)
            ->view('emails.notification', [
                'subject' => $subject,
                'tone' => $active ? 'success' : 'warning',
                'badge' => 'Promovare',
                'greeting' => 'Salut, '.$notifiable->name.'!',
                'lines' => array_values(array_filter($active ? [
                    'Anunțul "'.$this->promotion->listing->title.'" apare acum primul la clienții care caută un furnizor liber pe '.$day.'.',
                    'Factura o găsești în secțiunea Abonament & facturi.',
                ] : [
                    'Nu am putut confirma promovarea pentru '.$day.' (referința '.$this->promotion->reference.').',
                    $this->promotion->note ? 'Motiv: '.$this->promotion->note : null,
                ])),
                'actionText' => 'Vezi calendarul',
                'actionUrl' => route('provider.availability.index', ['listing' => $this->promotion->listing_id]),
            ]);
    }
}
