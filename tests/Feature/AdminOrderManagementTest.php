<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AdminOrderManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_sent_to_the_admin_login_from_order_management(): void
    {
        $this->get(route('admin.orders'))->assertRedirect(route('login'));
    }

    public function test_customers_cannot_open_order_management(): void
    {
        $customer = User::factory()->create();

        $this->actingAs($customer)
            ->get(route('admin.orders'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_admin_sees_an_empty_order_list_when_no_orders_exist(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.orders'))
            ->assertSee('No orders have been placed yet.');
    }

    public function test_admin_sees_stored_orders_on_the_dashboard_and_order_page(): void
    {
        $customer = $this->customer();
        $order = $this->order($customer, 'BM-ADMIN-0001', 'paid', 'completed');
        $order->items()->create([
            'item_name' => 'Guest Post Placement',
            'unit_price' => 120,
            'quantity' => 1,
            'target_url' => 'https://morgandigital.example/seo-services',
            'anchor_text' => 'SEO services',
            'article_topic' => 'Search growth',
        ]);

        $this->actingAs($this->admin());

        $this->get(route('admin.dashboard'))
            ->assertSee('BM-ADMIN-0001')
            ->assertSee('Morgan Digital')
            ->assertSee('Needs SEO staff');

        $this->get(route('admin.orders'))
            ->assertSee('BM-ADMIN-0001')
            ->assertSee('Morgan Digital')
            ->assertSee('morgan@example.test')
            ->assertSee('Guest Post Placement')
            ->assertSee('Needs SEO staff')
            ->assertSee('Assign to SEO staff')
            ->assertSee('Completed');
    }

    public function test_unpaid_orders_wait_for_payment_before_approval_and_assignment(): void
    {
        Notification::fake();
        $customer = $this->customer();
        $order = $this->order($customer, 'BM-ADMIN-UNPAID', 'pending', 'pending', ['total_amount' => 35.10]);
        $order->items()->create([
            'item_name' => 'Starter Text Link Package',
            'unit_price' => 35.10,
            'quantity' => 1,
            'target_url' => 'https://example.com/starter',
            'anchor_text' => 'starter links',
            'article_topic' => 'Starter campaign',
        ]);

        $this->actingAs($this->admin())
            ->get(route('admin.orders'))
            ->assertSee('BM-ADMIN-UNPAID')
            ->assertSee('Starter Text Link Package')
            ->assertSee('Waiting for customer payment')
            ->assertDontSee('Approve order')
            ->assertDontSee('Assign to SEO staff');

        $this->post(route('admin.orders.approve', $order))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame('pending', $order->fresh()->order_status);
        Notification::assertNothingSent();
    }

    public function test_paid_orders_are_approved_before_seo_staff_can_be_assigned(): void
    {
        $customer = $this->customer();
        $order = $this->order($customer, 'BM-ADMIN-PAID', 'paid', 'awaiting_approval');
        $order->items()->create([
            'item_name' => 'Guest Post Placement',
            'unit_price' => 120,
            'quantity' => 1,
            'target_url' => 'https://example.com/guest',
            'anchor_text' => 'guest post',
            'article_topic' => 'Guest campaign',
        ]);

        $this->actingAs($this->admin())
            ->get(route('admin.orders'))
            ->assertSee('Approve order')
            ->assertDontSee('Assign to SEO staff');

        $this->post(route('admin.orders.approve', $order))
            ->assertRedirect(route('admin.orders.show', $order).'#assign-staff');
        $this->assertSame('processing', $order->fresh()->order_status);

        $this->get(route('admin.orders.show', $order))
            ->assertOk()
            ->assertSee('Assign to SEO staff')
            ->assertDontSee('Approve order');
    }

    public function test_admin_order_search_hides_orders_that_do_not_match(): void
    {
        $customer = $this->customer();
        $this->order($customer, 'BM-ADMIN-0001', 'paid', 'completed');
        $this->order($customer, 'BM-ADMIN-0002', 'pending', 'pending');

        $this->actingAs($this->admin())
            ->get(route('admin.orders', ['q' => 'BM-ADMIN-0001']))
            ->assertSee('BM-ADMIN-0001')
            ->assertDontSee('BM-ADMIN-0002');
    }

    public function test_admin_sees_the_line_items_stored_for_an_order(): void
    {
        $customer = $this->customer();
        $order = $this->order($customer, 'BM-ADMIN-0001', 'pending', 'pending', ['total_amount' => 160]);
        $order->items()->create([
            'item_name' => 'Niche Edit',
            'unit_price' => 80,
            'quantity' => 2,
            'target_url' => 'https://morgandigital.example/marketing',
            'anchor_text' => 'digital marketing team',
            'article_topic' => 'Marketing workflows',
        ]);

        $this->actingAs($this->admin())
            ->get(route('admin.orders.show', $order))
            ->assertSee('Niche Edit')
            ->assertSee('https://morgandigital.example/marketing')
            ->assertSee('digital marketing team')
            ->assertSee('$160.00')
            ->assertSee('Pricing')
            ->assertSee('Amount due')
            ->assertSee('No coupon applied')
            ->assertSee('No payment has been recorded for this order.');
    }

    public function test_admin_sees_how_many_orders_a_customer_has_placed(): void
    {
        $customer = $this->customer();
        $first = $this->order($customer, 'BM-ADMIN-FIRST', 'paid', 'completed', [
            'total_amount' => 108,
            'discount_amount' => 12,
            'offer_type' => 'first_order',
        ]);
        $second = $this->order($customer, 'BM-ADMIN-SECOND', 'pending', 'pending', ['total_amount' => 80]);

        $this->actingAs($this->admin());

        $this->get(route('admin.orders'))
            ->assertOk()
            ->assertSee('BM-ADMIN-FIRST')
            ->assertSee('1st order')
            ->assertSee('BM-ADMIN-SECOND')
            ->assertSee('2nd order')
            ->assertSee('2 orders from this customer')
            ->assertSee('1st paid order · First-order discount')
            ->assertSee('1 paid order. 2 more until the next loyalty coupon');

        $this->get(route('admin.orders.show', $first))
            ->assertOk()
            ->assertSee('1st order')
            ->assertSee('2 orders from this customer')
            ->assertSee('1st paid order · First-order discount');

        $this->get(route('admin.orders.show', $second))
            ->assertOk()
            ->assertSee('2nd order')
            ->assertSee('2 orders from this customer')
            ->assertSee('1 paid order. 2 more until the next loyalty coupon');
    }

    public function test_admin_sees_customer_discounts_and_order_details(): void
    {
        $customer = $this->customer();
        $order = $this->order($customer, 'BM-ADMIN-SAVE', 'paid', 'completed', [
            'total_amount' => 108,
            'discount_amount' => 12,
            'offer_type' => 'first_order',
        ]);
        $order->items()->create([
            'item_name' => 'Guest Post Placement',
            'unit_price' => 120,
            'quantity' => 1,
            'target_url' => 'https://morgandigital.example/seo-services',
            'anchor_text' => 'SEO services',
            'article_topic' => 'Search growth',
        ]);

        $this->actingAs($this->admin());

        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('BM-ADMIN-SAVE')
            ->assertSee('Morgan Digital')
            ->assertSee('morgan@example.test')
            ->assertSee('$108.00')
            ->assertSee('$12.00 off First-order discount');

        $this->get(route('admin.orders'))
            ->assertOk()
            ->assertSee('BM-ADMIN-SAVE')
            ->assertSee('Morgan Digital')
            ->assertSee('morgan@example.test')
            ->assertSee('Guest Post Placement')
            ->assertSee('https://morgandigital.example/seo-services')
            ->assertSee('SEO services')
            ->assertSee('First-order discount')
            ->assertSee('Amount paid')
            ->assertSee('$108.00')
            ->assertSee('$120.00');

        $this->get(route('admin.orders.show', $order))
            ->assertOk()
            ->assertSee('Pricing')
            ->assertSee('Order details')
            ->assertSee('First-order discount')
            ->assertSee('Target')
            ->assertSee('Anchor')
            ->assertSee('Search growth');
    }

    private function admin(): User
    {
        $role = Role::query()->firstOrCreate(['role_name' => 'Admin'], ['permissions' => []]);

        return User::factory()->create([
            'role_id' => $role->id,
            'status' => 'active',
            'account_type' => 'admin',
        ]);
    }

    private function customer(): User
    {
        $role = Role::query()->firstOrCreate(['role_name' => 'Customer'], ['permissions' => []]);

        return User::factory()->create([
            'name' => 'Morgan Digital',
            'email' => 'morgan@example.test',
            'role_id' => $role->id,
            'account_type' => 'customer',
        ]);
    }

    /**
     * @param  array{total_amount?: float, discount_amount?: float, package_discount_amount?: float, coupon_code?: ?string, applied_coupon_codes?: ?list<string>, offer_type?: ?string}  $pricing
     */
    private function order(User $customer, string $orderNumber, string $paymentStatus, string $orderStatus, array $pricing = []): Order
    {
        return Order::query()->create([
            'order_number' => $orderNumber,
            'customer_id' => $customer->id,
            'session_id' => 'admin-order-test',
            'total_amount' => $pricing['total_amount'] ?? 120,
            'discount_amount' => $pricing['discount_amount'] ?? 0,
            'package_discount_amount' => $pricing['package_discount_amount'] ?? 0,
            'coupon_code' => $pricing['coupon_code'] ?? null,
            'applied_coupon_codes' => $pricing['applied_coupon_codes'] ?? null,
            'offer_type' => $pricing['offer_type'] ?? null,
            'payment_status' => $paymentStatus,
            'order_status' => $orderStatus,
        ]);
    }
}
