<?php

namespace App\Notifications;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PaidOrderAwaitingApproval extends Notification
{
    use Queueable;

    public function __construct(public Order $order, public Payment $payment) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $customer = $this->order->customer;

        return (new MailMessage)
            ->subject('Paid order '.$this->order->order_number.' is waiting for approval')
            ->view([
                'html' => 'mail.order-notice',
                'text' => 'mail.order-notice-text',
            ], [
                'eyebrow' => 'Approval needed',
                'heading' => 'A paid order is waiting',
                'name' => $notifiable->name,
                'intro' => 'A customer has paid. Approve the order before the customer receives the confirmation email.',
                'rows' => [
                    'Order number' => $this->order->order_number,
                    'Customer' => $customer?->name ?? 'Customer',
                    'Email' => $customer?->email ?? 'No email',
                    'Amount paid' => '$'.number_format((float) $this->payment->amount, 2),
                ],
                'actionLabel' => 'Review order',
                'actionUrl' => route('admin.orders.show', $this->order),
            ]);
    }
}
