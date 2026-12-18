<?php

namespace App\Notifications;

use App\Models\InvitationOrder;
use App\Notifications\Concerns\StoresInApp;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NewInvitationOrder extends Notification implements ShouldQueue
{
    use Queueable, StoresInApp;

    public function __construct(private readonly InvitationOrder $order) {}

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $subject = 'Comandă nouă: invitație digitală';

        return (new MailMessage)
            ->subject($subject)
            ->view('emails.notification', [
                'subject' => $subject,
                'tone' => 'info',
                'badge' => 'Magazin invitații',
                'greeting' => 'Salut, '.$notifiable->name.'!',
                'lines' => [
                    $this->order->user->name.' a comandat modelul „'.$this->order->design->name.'” și plătește '
                        .number_format((float) $this->order->amount, 2, ',', '.').' '.$this->order->currency
                        .' prin transfer, cu referința '.$this->order->reference.'.',
                    'Confirmă plata după ce o vezi în cont.',
                ],
                'actionText' => 'Vezi comenzile',
                'actionUrl' => route('administration.invitation-shop.index'),
            ]);
    }
}
