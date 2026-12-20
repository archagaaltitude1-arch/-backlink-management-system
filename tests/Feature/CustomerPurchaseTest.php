<?php

namespace Tests\Feature;

use App\Models\Coupon;
use App\Models\CreditPackage;
use App\Models\CreditReservation;
use App\Models\Order;
use App\Models\Role;
use App\Models\User;
use App\Models\Wallet;
use App\Notifications\OrderPlacedNotification;
use App\Notifications\PaidOrderAwaitingApproval;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\PaysWithStripe;
use Tests\TestCase;

class CustomerPurchaseTest extends TestCase
{
    use PaysWithStripe;
    use RefreshDatabase;

    public function test_customer_can_create_order_and_complete_stripe_payment(): void
    {
        Notification::fake();
        $customer = User::factory()->create();
        $adminRole = Role::query()->firstOrCreate(['role_name' => 'Admin'], ['permissions' => []]);
        $admin = User::factory()->create([
            'role_id' => $adminRole->id,
            'status' => 'active',
            'account_type' => 'admin',
        ]);
        $inactiveAdmin = User::factory()->create([
            'role_id' => $adminRole->id,
            'status' => 'inactive',
            'account_type' => 'admin',
        ]);

        $this->actingAs($customer)->get(route('orders.cart'))->assertOk()->assertSee('aria-label="Customer account"', false);
        $this->post(route('orders.cart.items.store'), [
            'product_key' => 'guest_post',
            'quantity' => 1,
            'unit_price' => 1,
        ])->assertRedirect();

        $this->assertDatabaseHas('cart_items', ['item_name' => 'Guest Post Placement', 'unit_price' => 120]);

        $this->get(route('orders.checkout'))->assertOk()->assertSee('aria-label="Customer account"', false);

        $this->post(route('orders.store'), [
            'items' => [[
                'target_url' => 'https://customer.example.test/landing',
                'anchor_text' => 'growth platform',
                'article_topic' => 'A practical guide to growth',
                'keywords' => 'seo, growth, links',
                'requirements' => 'Include a concise introduction.',
            ]],
        ])->assertRedirect();

        $order = Order::query()->where('customer_id', $customer->id)->firstOrFail();
        $this->assertMatchesRegularExpression('/^BM-\d{8}-[A-Z0-9]{6}$/', $order->order_number);
        foreach (['orders.payment', 'orders.index', 'orders.show'] as $routeName) {
            $url = $routeName === 'orders.index' ? route($routeName) : route($routeName, $order);
            $this->get($url)->assertOk()->assertSee('aria-label="Customer account"', false)->assertSee($order->order_number);
        }

        $this->assertSame('108.00', $order->total_amount);
        $this->assertSame('12.00', $order->discount_amount);
        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id,
            'target_url' => 'https://customer.example.test/landing',
            'anchor_text' => 'growth platform',
            'article_topic' => 'A practical guide to growth',
            'keywords' => 'seo, growth, links',
            'requirements' => 'Include a concise introduction.',
        ]);

        $this->payOrderThroughStripe($order);

        $this->get(route('orders.thanks', $order))
            ->assertOk()
            ->assertSee('Thank you', false)
            ->assertSee('The order confirmation email is sent after that approval.', false)
            ->assertSee('Download invoice', false);

        $this->assertDatabaseHas('payments', ['order_id' => $order->id, 'status' => 'successful', 'gateway' => 'stripe']);
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'payment_status' => 'paid', 'order_status' => 'awaiting_approval']);
        $this->assertDatabaseHas('invoices', ['order_id' => $order->id, 'customer_id' => $customer->id]);
        $this->assertSame('108.00', $order->fresh()->total_amount);
        $this->assertSame('first_order', $order->fresh()->offer_type);
        $this->assertDatabaseHas('first_order_redemptions', ['customer_id' => $customer->id, 'order_id' => $order->id]);
        $invoice = $order->invoice;
        Notification::assertNotSentTo($customer, OrderPlacedNotification::class);
        Notification::assertNotSentTo($inactiveAdmin, PaidOrderAwaitingApproval::class);
        Notification::assertSentTo($admin, PaidOrderAwaitingApproval::class, function (PaidOrderAwaitingApproval $notice) use ($admin, $customer, $order): bool {
            $mail = $notice->toMail($admin);
            $html = view($mail->view['html'], $mail->viewData)->render();
            $text = view($mail->view['text'], $mail->viewData)->render();

            $this->assertStringContainsString($order->order_number, $html);
            $this->assertStringContainsString($customer->email, $html);
            $this->assertStringContainsString('The BacklinkPro team', $html);
            $this->assertStringNotContainsString('Laravel', $html);
            $this->assertStringNotContainsString('Laravel', $text);

            return true;
        });

        $this->actingAs($admin)->post(route('admin.orders.approve', $order))->assertRedirect();
        $this->actingAs($customer);

        Notification::assertSentTo($customer, OrderPlacedNotification::class, function (OrderPlacedNotification $notice) use ($customer, $invoice): bool {
            $mail = $notice->toMail($customer);
            $html = view($mail->view['html'], $mail->viewData)->render();
            $text = view($mail->view['text'], $mail->viewData)->render();
            $receipt = $mail->rawAttachments[0];

            $this->assertStringContainsString('Your order is confirmed', $html);
            $this->assertStringContainsString($invoice->invoice_number, $html);
            $this->assertStringContainsString('The BacklinkPro team', $html);
            $this->assertStringNotContainsString('<a href=', $html);
            $this->assertStringNotContainsString('Go to your dashboard', $html);
            $this->assertStringNotContainsString('View your order', $html);
            $this->assertStringNotContainsString('View your order', $text);
            $this->assertStringNotContainsString('awaiting admin approval', $html);
            $this->assertStringNotContainsString('Laravel', $html);
            $this->assertStringNotContainsString('Laravel', $text);
            $this->assertSame($invoice->invoice_number.'.pdf', $receipt['name']);
            $this->assertSame('application/pdf', $receipt['options']['mime']);
            $this->assertStringStartsWith('%PDF', $receipt['data']);

            return true;
        });
        $download = $this->get(route('customer.invoices.download', $invoice));
        $download->assertOk()->assertDownload($invoice->invoice_number.'.pdf');
        $this->assertStringStartsWith('%PDF', $download->streamedContent());
        $document = view('orders.invoice', ['invoice' => $invoice])->render();
        $this->assertStringContainsString('Linkora Digital Solutions (Pvt) Ltd', $document);
        $this->assertStringContainsString('45, Kandy Road, Colombo 07, Sri Lanka', $document);
        $this->assertStringContainsString('Colombo, Western Province, 00700', $document);

        $this->post(route('orders.payment.process', $order))->assertRedirect(route('orders.thanks', $order));
        $this->assertDatabaseCount('payments', 1);
        Notification::assertSentToTimes($customer, OrderPlacedNotification::class, 1);
        Notification::assertSentToTimes($admin, PaidOrderAwaitingApproval::class, 1);
        $this->assertDatabaseCount('first_order_redemptions', 1);

        $this->post(route('orders.cart.items.store'), ['product_key' => 'guest_post', 'quantity' => 1])->assertRedirect();
        $this->post(route('orders.store'), [
            'items' => [[
                'target_url' => 'https://customer.example.test/second',
                'anchor_text' => 'second campaign',
                'article_topic' => 'Planning a second campaign',
            ]],
        ])->assertRedirect();
        $nextOrder = $customer->orders()->where('id', '!=', $order->id)->firstOrFail();
        $this->assertSame('120.00', $nextOrder->total_amount);
        $this->prepareStripeCheckout();
        $this->postJson(route('api.payments.orders.store', $nextOrder))
            ->assertOk()
            ->assertJsonPath('data.checkout_url', 'https://checkout.stripe.com/c/pay/cs_test_order');
        $this->confirmStripePayment($nextOrder->payments()->firstOrFail())
            ->assertRedirect(route('orders.thanks', $nextOrder));
        $this->assertDatabaseHas('payments', ['order_id' => $nextOrder->id, 'status' => 'successful', 'amount' => '120.00', 'gateway' => 'stripe']);
        Notification::assertSentToTimes($customer, OrderPlacedNotification::class, 1);
        Notification::assertSentToTimes($admin, PaidOrderAwaitingApproval::class, 2);
    }

    public function test_coupon_discount_is_calculated_by_the_server(): void
    {
        $customer = User::factory()->create();
        $customer->orders()->create([
            'order_number' => 'BM-FIRST-'.$customer->id,
            'session_id' => 'first-'.$customer->id,
            'total_amount' => 10,
            'payment_status' => 'paid',
            'order_status' => 'completed',
        ]);
        Coupon::create([
            'code' => 'SAVE10',
            'discount_type' => 'percentage',
            'discount_value' => 10,
            'minimum_order_amount' => 50,
            'usage_limit' => 10,
            'per_customer_limit' => 1,
            'is_active' => true,
        ]);

        $this->actingAs($customer)->get(route('orders.cart'));
        $this->post(route('orders.cart.items.store'), ['product_key' => 'guest_post', 'quantity' => 1]);
        $this->post(route('orders.cart.coupon'), ['coupon_code' => 'save10'])->assertRedirect();
        $this->post(route('orders.store'), [
            'items' => [[
                'target_url' => 'https://customer.example.test/page',
                'anchor_text' => 'growth platform',
                'article_topic' => 'Growth platforms explained',
                'requirements' => '',
            ]],
        ])->assertRedirect();

        $order = Order::query()->where('customer_id', $customer->id)->where('coupon_code', 'SAVE10')->firstOrFail();
        $this->assertSame('108.00', $order->total_amount);
        $this->assertSame('12.00', $order->discount_amount);
        $this->assertDatabaseMissing('coupon_usages', ['order_id' => $order->id]);

        $this->payOrderThroughStripe($order);

        $this->assertDatabaseHas('coupon_usages', ['coupon_id' => Coupon::where('code', 'SAVE10')->value('id'), 'customer_id' => $customer->id, 'order_id' => $order->id]);
    }

    public function test_declined_payment_does_not_issue_an_invoice_or_consume_the_coupon(): void
    {
        $customer = User::factory()->create();
        Coupon::create([
            'code' => 'ONCE10',
            'discount_type' => 'percentage',
            'discount_value' => 10,
            'minimum_order_amount' => 0,
            'per_customer_limit' => 1,
            'is_active' => true,
        ]);

        $this->actingAs($customer)->get(route('orders.cart'));
        $this->post(route('orders.cart.items.store'), ['product_key' => 'link_insertion', 'quantity' => 1]);
        $this->post(route('orders.cart.coupon'), ['coupon_code' => 'ONCE10']);
        $this->post(route('orders.store'), ['items' => [[
            'target_url' => 'https://customer.example.test/page',
            'anchor_text' => 'resource hub page',
            'article_topic' => 'Useful resources',
        ]]]);
        $order = Order::query()->where('customer_id', $customer->id)->firstOrFail();

        $this->abandonStripePayment($order);

        $this->assertDatabaseHas('orders', ['id' => $order->id, 'payment_status' => 'failed']);
        $this->assertDatabaseMissing('invoices', ['order_id' => $order->id]);
        $this->assertDatabaseMissing('coupon_usages', ['order_id' => $order->id]);
    }

    public function test_only_fulfillment_staff_can_settle_reserved_credits(): void
    {
        $customer = User::factory()->create();
        $staff = User::factory()->create(['account_type' => 'seo']);
        $order = Order::create([
            'order_number' => 'BM-20261110-PAID01',
            'customer_id' => $customer->id,
            'session_id' => 'customer-session',
            'total_amount' => 80,
            'payment_status' => 'paid',
            'order_status' => 'processing',
        ]);
        $orderItem = $order->items()->create([
            'item_name' => 'Niche Edit',
            'unit_price' => 80,
            'quantity' => 1,
            'credit_cost' => 25,
            'target_url' => 'https://customer.example.test/page',
            'anchor_text' => 'growth platform',
            'article_topic' => 'Growth platforms explained',
        ]);
        $wallet = Wallet::create(['customer_id' => $customer->id, 'available_balance' => 75, 'reserved_balance' => 25]);
        $reservation = CreditReservation::create([
            'wallet_id' => $wallet->id,
            'order_item_id' => $orderItem->id,
            'reserved_credits' => 25,
            'status' => 'reserved',
        ]);

        $this->actingAs($customer)->postJson(route('api.credits.settle', $orderItem), ['published' => true])->assertForbidden();
        $this->actingAs($staff)->postJson(route('api.credits.settle', $orderItem), ['published' => true])->assertOk();

        $this->assertDatabaseHas('credit_reservations', ['id' => $reservation->id, 'status' => 'captured']);
        $this->assertDatabaseHas('wallets', ['id' => $wallet->id, 'available_balance' => 75, 'reserved_balance' => 0]);
        $this->assertDatabaseHas('credit_transactions', ['wallet_id' => $wallet->id, 'transaction_type' => 'deduction', 'amount' => 25]);
    }

    public function test_successful_credit_package_purchase_updates_wallet_and_payment_history(): void
    {
        $customer = User::factory()->create();
        $package = CreditPackage::create([
            'name' => 'Starter Credits',
            'credits' => 100,
            'price' => 29,
            'is_active' => true,
        ]);

        $this->prepareStripeCheckout();
        $this->actingAs($customer)
            ->postJson(route('api.wallet.purchase', $package))
            ->assertOk()
            ->assertJsonPath('data.checkout_url', 'https://checkout.stripe.com/c/pay/cs_test_order');
        $this->confirmStripePayment($customer->payments()->firstOrFail())
            ->assertRedirect(route('customer.wallet'));

        $this->assertDatabaseHas('payments', [
            'customer_id' => $customer->id,
            'credit_package_id' => $package->id,
            'status' => 'successful',
            'gateway' => 'stripe',
        ]);
        $this->assertDatabaseHas('credit_transactions', [
            'transaction_type' => 'purchase',
            'amount' => 100,
        ]);
    }

    public function test_credit_reservation_deducts_available_balance_once(): void
    {
        $customer = User::factory()->create();
        $order = Order::create([
            'order_number' => 'BM-20261110-RESV01',
            'customer_id' => $customer->id,
            'session_id' => 'reservation-session',
            'total_amount' => 80,
            'payment_status' => 'paid',
        ]);
        $orderItem = $order->items()->create([
            'item_name' => 'Niche Edit',
            'unit_price' => 80,
            'quantity' => 1,
            'credit_cost' => 25,
            'target_url' => 'https://customer.example.test/page',
            'anchor_text' => 'growth platform',
            'article_topic' => 'Growth platforms explained',
        ]);
        Wallet::create(['customer_id' => $customer->id, 'available_balance' => 75, 'reserved_balance' => 0]);

        $this->actingAs($customer)->postJson(route('api.credits.reserve'), ['order_item_id' => $orderItem->id])->assertCreated();
        $this->postJson(route('api.credits.reserve'), ['order_item_id' => $orderItem->id])->assertCreated();

        $this->assertDatabaseHas('wallets', ['customer_id' => $customer->id, 'available_balance' => 50, 'reserved_balance' => 25]);
        $this->assertDatabaseCount('credit_reservations', 1);
    }

    public function test_customer_cannot_pay_another_customers_order(): void
    {
        $customer = User::factory()->create();
        $otherCustomer = User::factory()->create();
        $order = Order::create([
            'order_number' => 'BM-20261110-OTHER1',
            'customer_id' => $otherCustomer->id,
            'session_id' => 'other-customer-session',
            'total_amount' => 60,
        ]);

        $this->actingAs($customer)
            ->post(route('orders.payment.process', $order))
            ->assertNotFound();

        $this->assertDatabaseMissing('payments', ['order_id' => $order->id]);
    }
}
