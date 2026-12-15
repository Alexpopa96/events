<?php

namespace App\Notifications;

use App\Models\PlanRequest;
use App\Notifications\Concerns\StoresInApp;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NewPlanRequest extends Notification implements ShouldQueue
{
    use Queueable, StoresInApp;

    public function __construct(private readonly PlanRequest $planRequest)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $subject = 'Cerere nouă de abonament';

        return (new MailMessage)
            ->subject($subject)
            ->view('emails.notification', [
                'subject' => $subject,
                'tone' => 'info',
                'badge' => 'Abonament',
                'greeting' => 'Salut, '.$notifiable->name.'!',
                'lines' => [
                    'Firma "'.$this->planRequest->providerProfile->company_name.'" a cerut planul '.$this->planRequest->plan->name
                        .' și plătește '.number_format((float) $this->planRequest->amount, 2, ',', '.').' '.$this->planRequest->currency
                        .' prin transfer, cu referința '.$this->planRequest->reference.'.',
                    'Confirmă plata după ce o vezi în cont, iar planul pornește imediat.',
                ],
                'actionText' => 'Vezi cererile de abonament',
                'actionUrl' => route('administration.subscriptions.index'),
            ]);
    }
}
