<?php

namespace App\Notifications;

use App\Models\Order;
use App\Models\Payment;
use App\Support\InvoiceDocument;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OrderPlacedNotification extends Notification
{
    use Queueable;

    public function __construct(public Order $order, public Payment $payment) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $successful = $this->payment->status === 'successful';
        $invoice = $successful ? $this->order->invoice : null;
        $message = (new MailMessage)
            ->subject('Order '.$this->order->order_number.($successful ? ' confirmation' : ' payment update'))
            ->view([
                'html' => 'mail.order-notice',
                'text' => 'mail.order-notice-text',
            ], $successful ? [
                'eyebrow' => 'Order confirmed',
                'heading' => 'Your order is confirmed',
                'name' => $notifiable->name,
                'intro' => $invoice
                    ? 'Thank you for your order. Payment is complete, and the placement work can begin. Your invoice is attached to this email.'
                    : 'Thank you for your order. Payment is complete, and the placement work can begin.',
                'rows' => [
                    'Order number' => $this->order->order_number,
                    'Amount paid' => '$'.number_format((float) $this->payment->amount, 2),
                    'Payment method' => $this->payment->payment_method,
                    'Payment reference' => $this->payment->transaction_id,
                ],
                'actionLabel' => 'View your order',
                'actionUrl' => route('orders.show', $this->order),
            ] : [
                'eyebrow' => 'Payment update',
                'heading' => 'Your payment was not completed',
                'name' => $notifiable->name,
                'intro' => 'We could not confirm payment for this order. You can try again from your order page.',
                'rows' => [
                    'Order number' => $this->order->order_number,
                    'Amount' => '$'.number_format((float) $this->payment->amount, 2),
                    'Payment status' => ucfirst($this->payment->status),
                ],
                'actionLabel' => 'View your order',
                'actionUrl' => route('orders.show', $this->order),
            ]);

        if ($invoice) {
            $message->attachData(
                InvoiceDocument::render($invoice, $this->payment),
                InvoiceDocument::filename($invoice),
                ['mime' => 'application/pdf'],
            );
        }

        return $message;
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => 'Payment '.ucfirst($this->payment->status),
            'message' => 'Order '.$this->order->order_number.' payment is '.$this->payment->status.'.',
            'order_id' => $this->order->id,
            'order_number' => $this->order->order_number,
            'payment_id' => $this->payment->id,
        ];
    }
}
