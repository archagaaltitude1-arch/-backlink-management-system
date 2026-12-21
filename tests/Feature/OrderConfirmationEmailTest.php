<?php

namespace Tests\Feature;

use App\Models\BillingAddress;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Notifications\OrderPlacedNotification;
use App\Support\InvoiceDocument;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderConfirmationEmailTest extends TestCase
{
    use RefreshDatabase;

    public function test_order_confirmation_email_attaches_the_order_invoice_without_a_button(): void
    {
        $customer = User::factory()->create([
            'name' => 'Taylor Customer',
            'email' => 'taylor@example.test',
        ]);
        $order = $this->paidOrder($customer, [
            'order_number' => 'BM-CONFIRM-0001',
            'total_amount' => 108,
            'discount_amount' => 12,
        ]);
        $invoice = $order->issueInvoice();
        $payment = $this->successfulPayment($customer, $order, 'PAY-CONFIRM-1', 108);

        $mail = (new OrderPlacedNotification($order->fresh(['invoice']), $payment))->toMail($customer);
        $html = view($mail->view['html'], $mail->viewData)->render();
        $text = view($mail->view['text'], $mail->viewData)->render();
        $receipt = $mail->rawAttachments[0];

        $this->assertSame('Order BM-CONFIRM-0001 confirmation', $mail->subject);
        $this->assertStringContainsString('Your order is confirmed', $html);
        $this->assertStringContainsString($invoice->invoice_number, $html);
        $this->assertStringContainsString($invoice->invoice_number, $text);
        $this->assertStringContainsString('Your invoice is attached to this email.', $html);
        $this->assertStringNotContainsString('<a href=', $html);
        $this->assertStringNotContainsString('Go to your dashboard', $html);
        $this->assertStringNotContainsString('Go to your dashboard', $text);
        $this->assertStringNotContainsString('View your order', $html);
        $this->assertStringNotContainsString('View your order', $text);
        $this->assertSame($invoice->invoice_number.'.pdf', $receipt['name']);
        $this->assertSame('application/pdf', $receipt['options']['mime']);
        $this->assertStringStartsWith('%PDF', $receipt['data']);
        $this->assertSame($order->id, $invoice->order_id);
        $this->assertSame($customer->id, $invoice->customer_id);
    }

    public function test_order_confirmation_email_issues_the_missing_order_invoice(): void
    {
        $customer = User::factory()->create();
        $order = $this->paidOrder($customer, [
            'order_number' => 'BM-CONFIRM-0002',
            'total_amount' => 120,
        ]);
        $payment = $this->successfulPayment($customer, $order, 'PAY-CONFIRM-2', 120);

        $this->assertDatabaseMissing('invoices', ['order_id' => $order->id]);

        $mail = (new OrderPlacedNotification($order, $payment))->toMail($customer);
        $invoice = Invoice::query()->where('order_id', $order->id)->firstOrFail();

        $this->assertSame($customer->id, $invoice->customer_id);
        $this->assertSame('120.00', $invoice->total_amount);
        $this->assertSame($invoice->invoice_number.'.pdf', $mail->rawAttachments[0]['name']);
        $this->assertStringStartsWith('%PDF', $mail->rawAttachments[0]['data']);
    }

    public function test_order_invoice_shows_the_customer_billing_address_and_order_totals(): void
    {
        $customer = User::factory()->create([
            'name' => 'Taylor Customer',
            'email' => 'taylor@example.test',
        ]);
        BillingAddress::query()->create([
            'customer_id' => $customer->id,
            'label' => 'Studio',
            'full_name' => 'Taylor Customer',
            'company' => 'Northwind Ltd',
            'address_line_1' => '18 King Street',
            'address_line_2' => 'Suite 4',
            'city' => 'Colombo',
            'state' => 'Western',
            'postal_code' => '00300',
            'country' => 'LK',
            'is_default' => true,
        ]);
        $order = $this->paidOrder($customer, [
            'order_number' => 'BM-CONFIRM-0003',
            'total_amount' => 90,
            'discount_amount' => 10,
            'package_discount_amount' => 20,
            'offer_type' => 'loyalty',
            'coupon_code' => 'SAVE10',
        ], [
            'item_name' => 'Starter Text Link Package',
            'unit_price' => 120,
            'quantity' => 1,
        ]);
        $invoice = $order->issueInvoice();
        $payment = $this->successfulPayment($customer, $order, 'PAY-CONFIRM-3', 90);

        $document = view('orders.invoice', [
            'invoice' => $invoice->load(['customer.billingAddresses', 'order.items']),
            'payment' => $payment,
        ])->render();
        $pdf = InvoiceDocument::render($invoice, $payment);

        $this->assertStringContainsString('LinksBee', $document);
        $this->assertStringContainsString('Taylor Customer', $document);
        $this->assertStringContainsString('taylor@example.test', $document);
        $this->assertStringContainsString('Northwind Ltd', $document);
        $this->assertStringContainsString('18 King Street', $document);
        $this->assertStringContainsString('Suite 4', $document);
        $this->assertStringContainsString('Colombo, Western, 00300', $document);
        $this->assertStringContainsString('LK', $document);
        $this->assertStringContainsString('BM-CONFIRM-0003', $document);
        $this->assertStringContainsString('Starter Text Link Package', $document);
        $this->assertStringContainsString('$120.00', $document);
        $this->assertStringContainsString('Package discount', $document);
        $this->assertStringContainsString('-$20.00', $document);
        $this->assertStringContainsString('Loyalty coupon · SAVE10', $document);
        $this->assertStringContainsString('-$10.00', $document);
        $this->assertStringContainsString('$90.00', $document);
        $this->assertStringContainsString('PAY-CONFIRM-3', $document);
        $this->assertStringStartsWith('%PDF', $pdf);
    }

    public function test_failed_payment_email_has_no_invoice_or_button(): void
    {
        $customer = User::factory()->create();
        $order = Order::query()->create([
            'order_number' => 'BM-CONFIRM-0004',
            'customer_id' => $customer->id,
            'session_id' => 'failed-confirm',
            'total_amount' => 80,
            'payment_status' => 'failed',
            'order_status' => 'pending',
        ]);
        $payment = Payment::query()->create([
            'customer_id' => $customer->id,
            'order_id' => $order->id,
            'transaction_id' => 'PAY-CONFIRM-4',
            'amount' => 80,
            'payment_method' => 'Stripe',
            'gateway' => 'stripe',
            'status' => 'failed',
        ]);

        $mail = (new OrderPlacedNotification($order, $payment))->toMail($customer);
        $html = view($mail->view['html'], $mail->viewData)->render();
        $text = view($mail->view['text'], $mail->viewData)->render();

        $this->assertSame([], $mail->rawAttachments);
        $this->assertStringContainsString('Your payment was not completed', $html);
        $this->assertStringNotContainsString('<a href=', $html);
        $this->assertStringNotContainsString('Go to your dashboard', $html.$text);
        $this->assertDatabaseMissing('invoices', ['order_id' => $order->id]);
    }

    /**
     * @param  array<string, mixed>  $orderAttributes
     * @param  array<string, mixed>  $itemAttributes
     */
    private function paidOrder(User $customer, array $orderAttributes, array $itemAttributes = []): Order
    {
        $order = Order::query()->create([
            'customer_id' => $customer->id,
            'session_id' => 'confirm-session-'.$customer->id,
            'payment_status' => 'paid',
            'order_status' => 'processing',
            ...$orderAttributes,
        ]);
        $order->items()->create([
            'item_name' => 'Guest Post Placement',
            'unit_price' => 120,
            'quantity' => 1,
            'target_url' => 'https://customer.example.test/landing',
            'anchor_text' => 'growth platform',
            'article_topic' => 'A practical guide to growth',
            ...$itemAttributes,
        ]);

        return $order;
    }

    private function successfulPayment(User $customer, Order $order, string $transactionId, float $amount): Payment
    {
        return Payment::query()->create([
            'customer_id' => $customer->id,
            'order_id' => $order->id,
            'transaction_id' => $transactionId,
            'amount' => $amount,
            'payment_method' => 'Stripe',
            'gateway' => 'stripe',
            'status' => 'successful',
            'paid_at' => now(),
        ]);
    }
}
