<?php

namespace Tests\Feature;

use App\Models\Coupon;
use App\Models\DiscountCampaign;
use App\Models\Order;
use App\Models\User;
use App\Notifications\CouponNotice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class DiscountCampaignTest extends TestCase
{
    use RefreshDatabase;

    public function test_first_order_discount_is_automatic_and_only_recorded_after_payment(): void
    {
        $customer = User::factory()->create();

        $this->actingAs($customer)->get(route('customer.dashboard'))
            ->assertOk()
            ->assertSee('10% off on your first order', false);

        $this->post(route('orders.cart.items.store'), ['product_key' => 'guest_post', 'quantity' => 1]);
        $this->post(route('orders.store'), ['items' => [[
            'target_url' => 'https://customer.example.test/page',
            'anchor_text' => 'starter campaign',
            'article_topic' => 'First campaign',
        ]]])->assertRedirect();

        $order = Order::query()->where('customer_id', $customer->id)->firstOrFail();
        $this->assertSame('108.00', $order->total_amount);
        $this->assertSame('12.00', $order->discount_amount);
        $this->assertSame('first_order', $order->offer_type);
        $this->assertDatabaseCount('first_order_redemptions', 0);

        $this->post(route('orders.payment.process', $order), [
            'payment_method' => 'demo_card',
            'demo_result' => 'declined',
        ])->assertRedirect();
        $this->assertDatabaseCount('first_order_redemptions', 0);

        $this->post(route('orders.payment.process', $order), [
            'payment_method' => 'demo_card',
            'demo_result' => 'success',
        ])->assertRedirect();
        $this->assertDatabaseHas('first_order_redemptions', ['customer_id' => $customer->id, 'order_id' => $order->id]);

        $this->get(route('customer.coupons'))
            ->assertOk()
            ->assertSee('First-order discount used', false)
            ->assertSee('Available coupons', false)
            ->assertSee('Used coupons', false)
            ->assertSee('Expired coupons', false);
    }

    public function test_the_new_customer_offer_stays_on_the_first_order(): void
    {
        $customer = User::factory()->create();
        $this->actingAs($customer);
        session(['shopping_cart' => [
            'line-1' => [
                'line' => 'line-1',
                'domain' => 'brightcircuit-finance.example',
                'display_name' => 'Bright Circuit',
                'price' => 100,
                'quantity' => 1,
            ],
        ]]);

        $this->post(route('shopping.checkout.store'), [
            'items' => [[
                'line' => 'line-1',
                'target_url' => 'https://customer.example.test/first',
                'anchor_text' => 'starter campaign',
                'article_topic' => 'First campaign',
            ]],
        ])->assertRedirect();

        $first = Order::query()->where('customer_id', $customer->id)->firstOrFail();
        $this->assertSame('first_order', $first->offer_type);
        $this->assertSame('90.00', $first->total_amount);
        $this->assertSame('10.00', $first->discount_amount);

        session(['shopping_cart' => [
            'line-2' => [
                'line' => 'line-2',
                'domain' => 'harborstack-software-and-it.example',
                'display_name' => 'Harbor Stack',
                'price' => 80,
                'quantity' => 1,
            ],
        ]]);

        $this->post(route('shopping.checkout.store'), [
            'items' => [[
                'line' => 'line-2',
                'target_url' => 'https://customer.example.test/niche',
                'anchor_text' => 'second campaign',
                'article_topic' => 'Niche campaign',
            ]],
        ])->assertRedirect();

        $second = Order::query()->where('customer_id', $customer->id)->whereKeyNot($first->id)->firstOrFail();
        $this->assertNull($second->offer_type);
        $this->assertSame('0.00', $second->discount_amount);
        $this->assertSame('80.00', $second->total_amount);

        Coupon::query()->create([
            'code' => 'CHECKOUT10',
            'discount_type' => 'percentage',
            'discount_value' => 10,
            'purchase_type' => 'both',
            'usage_limit' => 200,
            'expires_at' => now()->addMonth(),
        ]);

        $this->post(route('orders.payment.process', $first), [
            'payment_method' => 'demo_card',
            'demo_result' => 'success',
        ])->assertRedirect();

        session(['shopping_cart' => [
            'line-3' => [
                'line' => 'line-3',
                'domain' => 'farmpulse.example',
                'display_name' => 'Farm Pulse',
                'price' => 50,
                'quantity' => 1,
            ],
        ]]);

        $this->withHeader('X-Backlink-Spa', '1')
            ->getJson(route('shopping.checkout'))
            ->assertOk()
            ->assertJsonPath('data.firstOrderOnly', false)
            ->assertJsonPath('data.couponOffer', null)
            ->assertJsonPath('data.discount', 0);

        $this->from(route('shopping.checkout'))
            ->post(route('shopping.coupon'), ['coupon_code' => 'CHECKOUT10'])
            ->assertSessionHasErrors('coupon_code');
    }

    public function test_loyalty_and_comeback_coupons_are_issued_once_and_shown_on_the_dashboard(): void
    {
        Notification::fake();
        $customer = User::factory()->create(['account_type' => 'customer']);

        foreach ([1, 2, 3] as $number) {
            $customer->orders()->create([
                'order_number' => 'BM-LOYAL-'.$number,
                'session_id' => 'loyal-'.$number,
                'total_amount' => 40,
                'payment_status' => 'paid',
                'order_status' => 'completed',
            ]);
        }

        Artisan::call('discounts:issue');
        Artisan::call('discounts:issue');

        $loyalty = Coupon::query()->where('customer_id', $customer->id)->where('type', 'loyalty')->get();
        $this->assertCount(1, $loyalty);
        $this->assertSame(3, $loyalty->first()->milestone);
        Notification::assertSentToTimes($customer, CouponNotice::class, 1);

        $customer->orders()->update(['updated_at' => now()->subDays(40)]);

        Artisan::call('discounts:issue');
        Artisan::call('discounts:issue');

        $this->assertSame(1, Coupon::query()->where('customer_id', $customer->id)->where('type', 'comeback')->count());

        $this->actingAs($customer)->get(route('customer.coupons'))
            ->assertOk()
            ->assertSee($loyalty->first()->code, false)
            ->assertSee('Copy code', false)
            ->assertSee('Apply', false);
    }

    public function test_account_coupon_lists_show_earned_used_and_expired_coupons(): void
    {
        $customer = User::factory()->create();
        $order = $customer->orders()->create([
            'order_number' => 'BM-COUPON-LIST',
            'session_id' => 'coupon-list',
            'total_amount' => 40,
            'payment_status' => 'paid',
            'order_status' => 'completed',
        ]);
        $used = Coupon::query()->create([
            'code' => 'USED-FLOW',
            'type' => 'promotional',
            'discount_type' => 'percentage',
            'discount_value' => 5,
            'purchase_type' => 'both',
            'is_active' => true,
            'customer_id' => $customer->id,
            'expires_at' => now()->addDays(10),
        ]);
        $customer->couponUsages()->create([
            'coupon_id' => $used->id,
            'order_id' => $order->id,
            'discount_amount' => 2,
        ]);
        $loyalty = Coupon::query()->create([
            'code' => 'LOYAL-FLOW',
            'type' => 'loyalty',
            'discount_type' => 'percentage',
            'discount_value' => 20,
            'purchase_type' => 'both',
            'is_active' => true,
            'customer_id' => $customer->id,
            'milestone' => 3,
            'expires_at' => now()->addDays(10),
        ]);
        Coupon::query()->create([
            'code' => 'OLD-FLOW',
            'type' => 'order_reward',
            'discount_type' => 'percentage',
            'discount_value' => 2,
            'purchase_type' => 'both',
            'is_active' => true,
            'customer_id' => $customer->id,
            'expires_at' => now()->subDay(),
        ]);

        $response = $this->actingAs($customer)
            ->withHeader('X-Backlink-Spa', '1')
            ->getJson(route('customer.coupons'));

        $response->assertOk();
        $available = $response->json('data.available');
        $this->assertIsArray($available);
        $this->assertTrue(array_is_list($available));
        $this->assertSame(['LOYAL-FLOW'], array_column($available, 'code'));
        $this->assertSame(['USED-FLOW'], array_column($response->json('data.used'), 'code'));
        $this->assertSame(['OLD-FLOW'], array_column($response->json('data.expired'), 'code'));

        $this->postJson(route('customer.coupons.apply', $loyalty))
            ->assertOk()
            ->assertJsonPath('redirect', '/publishers')
            ->assertJsonPath('flash.success', 'Coupon LOYAL-FLOW is ready for a package or an individual backlink. It applies at checkout.');
        $this->assertSame('LOYAL-FLOW', session('shopping_coupon'));

        $this->actingAs(User::factory()->create())
            ->post(route('customer.coupons.apply', $loyalty))
            ->assertNotFound();
    }

    public function test_admin_can_disable_the_first_order_campaign(): void
    {
        $admin = User::factory()->create(['account_type' => 'admin']);
        $campaign = DiscountCampaign::findType('first_order');

        $this->actingAs($admin)->get(route('admin.coupons'))
            ->assertOk()
            ->assertSee('First-order discount', false)
            ->assertSee('Loyalty reward', false)
            ->assertSee('Comeback coupon', false)
            ->assertDontSee('Order reward', false)
            ->assertDontSee('Save-for-later deadline (days)', false);

        $this->put(route('admin.coupons.campaigns.update', $campaign), [
            'is_enabled' => '0',
            'discount_type' => 'percentage',
            'discount_value' => 10,
            'minimum_order_amount' => 0,
            'combines_with_package_discount' => '0',
        ])->assertRedirect();

        $this->assertFalse($campaign->fresh()->is_enabled);

        $customer = User::factory()->create();
        $this->actingAs($customer)->post(route('orders.cart.items.store'), ['product_key' => 'guest_post', 'quantity' => 1]);
        $this->post(route('orders.store'), ['items' => [[
            'target_url' => 'https://customer.example.test/page',
            'anchor_text' => 'starter campaign',
            'article_topic' => 'Full price campaign',
        ]]]);

        $this->assertSame('120.00', Order::query()->where('customer_id', $customer->id)->firstOrFail()->total_amount);
    }

    public function test_paid_orders_do_not_issue_an_automatic_two_percent_coupon(): void
    {
        Notification::fake();
        $customer = User::factory()->create();
        $order = $customer->orders()->create([
            'order_number' => 'BM-REWARD-0001',
            'session_id' => 'order-reward',
            'total_amount' => 80,
            'payment_status' => 'pending',
            'order_status' => 'pending',
        ]);
        $order->items()->create([
            'item_name' => 'Publish Guest Post on farmpulse.example',
            'unit_price' => 80,
            'quantity' => 1,
            'target_url' => 'https://customer.example.test/page',
            'anchor_text' => 'starter campaign',
            'article_topic' => 'Individual backlink',
        ]);

        $this->actingAs($customer)->get(route('orders.payment', $order))
            ->assertOk()
            ->assertSee('72.00', false);
        $this->assertSame('first_order', $order->fresh()->offer_type);
        $this->assertSame('8.00', $order->fresh()->discount_amount);
        $this->assertSame(0, Coupon::query()->count());

        $this->post(route('orders.payment.process', $order), [
            'payment_method' => 'demo_card',
            'demo_result' => 'declined',
        ])->assertRedirect();
        $this->assertSame(0, Coupon::query()->count());

        $this->post(route('orders.payment.process', $order), [
            'payment_method' => 'demo_card',
            'demo_result' => 'success',
        ])->assertRedirect();

        $this->assertSame(0, Coupon::query()->where('type', 'order_reward')->count());
        $this->assertFalse(DiscountCampaign::findType('order_reward')?->is_enabled);
        Notification::assertNotSentTo($customer, CouponNotice::class);
    }

    public function test_each_applied_coupon_lowers_the_amount_due_and_moves_onto_the_order(): void
    {
        Notification::fake();
        $customer = User::factory()->create();
        $order = $customer->orders()->create([
            'order_number' => 'BM-REWARD-0002',
            'session_id' => 'order-reward-stack',
            'total_amount' => 80,
            'payment_status' => 'pending',
            'order_status' => 'pending',
        ]);
        $order->items()->create([
            'item_name' => 'Publish Guest Post on farmpulse.example',
            'unit_price' => 80,
            'quantity' => 1,
            'target_url' => 'https://customer.example.test/page',
            'anchor_text' => 'starter campaign',
            'article_topic' => 'Individual backlink',
        ]);

        $customer->orders()->create([
            'order_number' => 'BM-PAID-PRIOR',
            'session_id' => 'paid-prior',
            'total_amount' => 20,
            'payment_status' => 'paid',
            'order_status' => 'completed',
        ]);
        $first = Coupon::query()->create([
            'code' => 'ORDER-FIRST1',
            'type' => 'order_reward',
            'discount_type' => 'percentage',
            'discount_value' => 2,
            'purchase_type' => 'both',
            'usage_limit' => 1,
            'per_customer_limit' => 1,
            'is_active' => true,
            'customer_id' => $customer->id,
            'expires_at' => now()->addDays(14),
        ]);
        $this->actingAs($customer)->get(route('orders.payment', $order))->assertOk();
        $second = $first->replicate(['reward_order_id']);
        $second->code = 'ORDER-SECOND1';
        $second->save();

        $this->post(route('orders.payment.coupon', $order), ['coupon_code' => $first->code])->assertRedirect();
        $order->refresh();
        $this->assertSame('1.60', $order->discount_amount);
        $this->assertSame('78.40', $order->total_amount);

        $this->post(route('orders.payment.coupon', $order), ['coupon_code' => $second->code])->assertRedirect();
        $order->refresh();
        $this->assertSame('3.20', $order->discount_amount);
        $this->assertSame('76.80', $order->total_amount);
        $this->assertSame([$first->code, $second->code], $order->applied_coupon_codes);

        $this->get(route('orders.payment', $order))
            ->assertOk()
            ->assertSee('On this order', false)
            ->assertSee('Coupon '.$first->code.' is applied', false)
            ->assertSee('Coupon '.$second->code.' is applied', false)
            ->assertSee('76.80', false)
            ->assertDontSee('Use coupon', false);

        $this->delete(route('orders.payment.coupon.destroy', $order), ['coupon_code' => $second->code])->assertRedirect();
        $order->refresh();
        $this->assertSame('1.60', $order->discount_amount);
        $this->assertSame('78.40', $order->total_amount);
        $this->assertSame([$first->code], $order->applied_coupon_codes);
    }
}
