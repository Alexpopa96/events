<?php

namespace App\Notifications;

use App\Models\InvitationOrder;
use App\Notifications\Concerns\StoresInApp;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;

class InvitationOrderDecided extends Notification implements ShouldQueue
{
    use Queueable, StoresInApp;

    public function __construct(private readonly InvitationOrder $order) {}

    public function via(object $notifiable): array
    {
        return ['mail', 'database', WebPushChannel::class];
    }

    public function toWebPush(object $notifiable): WebPushMessage
    {
        return (new WebPushMessage)->title($this->subject())->data(['url' => route('my-invitation.show')]);
    }

    public function toMail(object $notifiable): MailMessage
    {
        $confirmed = $this->order->status === InvitationOrder::CONFIRMED;

        return (new MailMessage)
            ->subject($this->subject())
            ->view('emails.notification', [
                'subject' => $this->subject(),
                'tone' => $confirmed ? 'success' : 'info',
                'badge' => 'Invitația ta',
                'greeting' => 'Salut, '.$notifiable->name.'!',
                'lines' => $confirmed
                    ? ['Am primit plata (referința '.$this->order->reference.'). Invitația ta este activă și o poți trimite.', 'Factura o găsești în pagina invitației.']
                    : array_values(array_filter(['Nu am putut confirma plata cu referința '.$this->order->reference.'.', $this->order->note])),
                'actionText' => 'Deschide invitația',
                'actionUrl' => route('my-invitation.show'),
            ]);
    }

    private function subject(): string
    {
        return $this->order->status === InvitationOrder::CONFIRMED ? 'Invitația ta este activă' : 'Plata nu a fost confirmată';
    }
}
