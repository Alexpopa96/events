<?php

namespace App\Notifications;

use App\Models\PlusOrder;
use App\Notifications\Concerns\StoresInApp;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;

class PlusOrderDecided extends Notification implements ShouldQueue
{
    use Queueable, StoresInApp;

    public function __construct(private readonly PlusOrder $order) {}

    public function via(object $notifiable): array
    {
        return ['mail', 'database', WebPushChannel::class];
    }

    public function toWebPush(object $notifiable): WebPushMessage
    {
        return (new WebPushMessage)->title($this->subject())->data(['url' => route('planning.plus')]);
    }

    public function toMail(object $notifiable): MailMessage
    {
        $confirmed = $this->order->status === PlusOrder::CONFIRMED;

        return (new MailMessage)
            ->subject($this->subject())
            ->view('emails.notification', [
                'subject' => $this->subject(),
                'tone' => $confirmed ? 'success' : 'info',
                'badge' => 'Eveniment Plus',
                'greeting' => 'Salut, '.$notifiable->name.'!',
                'lines' => $confirmed
                    ? ['Am primit plata (referința '.$this->order->reference.'). Mesele, meniurile, exportul și albumul foto sunt deblocate.', 'Factura o găsești în pagina pachetului.']
                    : array_values(array_filter(['Nu am putut confirma plata cu referința '.$this->order->reference.'.', $this->order->note])),
                'actionText' => 'Deschide Eveniment Plus',
                'actionUrl' => route('planning.plus'),
            ]);
    }

    private function subject(): string
    {
        return $this->order->status === PlusOrder::CONFIRMED ? 'Eveniment Plus este activ' : 'Plata nu a fost confirmată';
    }
}
