<?php

namespace App\Models;

use App\Support\CustomerDiscounts;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

/**
 * @property-read int|null $customer_order_number
 * @property-read int|null $customer_order_total
 * @property-read int|null $customer_paid_order_count
 * @property-read int|null $customer_paid_order_number
 */
class Order extends Model
{
    protected $fillable = ['order_number', 'customer_id', 'session_id', 'total_amount', 'discount_amount', 'package_discount_amount', 'coupon_code', 'applied_coupon_codes', 'offer_type', 'payment_status', 'order_status'];

    protected function casts(): array
    {
        return [
            'total_amount' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'package_discount_amount' => 'decimal:2',
            'applied_coupon_codes' => 'array',
        ];
    }

    /**
     * @return list<string>
     */
    public function appliedCouponCodes(): array
    {
        $stored = $this->applied_coupon_codes;

        if (is_array($stored) && $stored !== []) {
            return array_values(array_filter($stored, fn (mixed $code): bool => is_string($code) && $code !== ''));
        }

        if (filled($this->coupon_code) && $this->offer_type !== 'first_order') {
            return [Str::upper((string) $this->coupon_code)];
        }

        return [];
    }

    public function merchandiseTotal(): float
    {
        if ($this->relationLoaded('items') && $this->items->isNotEmpty()) {
            return round((float) $this->items->sum(
                fn (OrderItem $item): float => (float) $item->unit_price * max(1, (int) $item->quantity),
            ), 2);
        }

        return round((float) $this->total_amount + (float) $this->discount_amount, 2);
    }

    public function savingsAmount(): float
    {
        return round((float) $this->discount_amount, 2);
    }

    public function packageDiscountIsSeparate(): bool
    {
        $package = (float) $this->package_discount_amount;

        if ($package <= 0) {
            return false;
        }

        return abs($this->merchandiseTotal() - $package - (float) $this->discount_amount - (float) $this->total_amount) < 0.015;
    }

    /**
     * @param  Builder<Order>  $query
     * @return Builder<Order>
     */
    public function scopeWithCustomerOrderStats(Builder $query): Builder
    {
        return $query->select('orders.*')
            ->selectRaw('case when orders.customer_id is null then 1 else (
                select count(*) from orders as sequence_orders
                where sequence_orders.customer_id = orders.customer_id
                  and sequence_orders.id <= orders.id
            ) end as customer_order_number')
            ->selectRaw('case when orders.customer_id is null then 1 else (
                select count(*) from orders as total_orders
                where total_orders.customer_id = orders.customer_id
            ) end as customer_order_total')
            ->selectRaw("case when orders.customer_id is null then 0 else (
                select count(*) from orders as paid_orders
                where paid_orders.customer_id = orders.customer_id
                  and paid_orders.payment_status = 'paid'
                  and paid_orders.order_status not in ('cancelled', 'refunded', 'failed')
            ) end as customer_paid_order_count")
            ->selectRaw("case when orders.customer_id is null then 0 else (
                select count(*) from orders as paid_sequence
                where paid_sequence.customer_id = orders.customer_id
                  and paid_sequence.payment_status = 'paid'
                  and paid_sequence.order_status not in ('cancelled', 'refunded', 'failed')
                  and paid_sequence.id <= orders.id
            ) end as customer_paid_order_number")
            ->withCasts([
                'customer_order_number' => 'integer',
                'customer_order_total' => 'integer',
                'customer_paid_order_count' => 'integer',
                'customer_paid_order_number' => 'integer',
            ]);
    }

    public function customerOrderLabel(): string
    {
        $number = (int) ($this->customer_order_number ?? 0);

        if ($number < 1) {
            return 'Order';
        }

        return $this->ordinal($number).' order';
    }

    public function customerOrderCountSummary(): string
    {
        if ($this->customer_id === null) {
            return 'Guest checkout';
        }

        $total = (int) ($this->customer_order_total ?? 0);

        if ($total < 1) {
            return '1 order from this customer';
        }

        return $total.' '.($total === 1 ? 'order' : 'orders').' from this customer';
    }

    public function couponDiscountHint(?DiscountCampaign $loyalty = null): string
    {
        $paid = (int) ($this->customer_paid_order_count ?? 0);
        $paidNumber = (int) ($this->customer_paid_order_number ?? 0);
        $isPaid = $this->payment_status === 'paid'
            && ! in_array($this->order_status, ['cancelled', 'refunded', 'failed'], true);
        $every = (int) ($loyalty?->qualifying_orders ?? 3);

        if (! $isPaid) {
            if ($paid === 0) {
                return 'Would be their 1st paid order · First-order discount';
            }

            return $this->loyaltyHint($paid, $every);
        }

        if ($paidNumber === 1 || $this->offer_type === 'first_order') {
            return '1st paid order · First-order discount';
        }

        return $this->ordinal($paidNumber).' paid order · '.$this->loyaltyHint($paid, $every);
    }

    private function ordinal(int $number): string
    {
        $modHundred = $number % 100;
        $suffix = match (true) {
            $modHundred >= 11 && $modHundred <= 13 => 'th',
            $number % 10 === 1 => 'st',
            $number % 10 === 2 => 'nd',
            $number % 10 === 3 => 'rd',
            default => 'th',
        };

        return $number.$suffix;
    }

    private function loyaltyHint(int $paid, int $every): string
    {
        $orders = $paid.' paid '.($paid === 1 ? 'order' : 'orders');

        if ($every < 1) {
            return $orders;
        }

        $remainder = $paid % $every;

        if ($remainder === 0) {
            return $orders.'. Loyalty coupon is due';
        }

        $remaining = $every - $remainder;

        return $orders.'. '.$remaining.' more until the next loyalty coupon';
    }

    public function discountLabel(): string
    {
        $codes = $this->appliedCouponCodes();
        $codeText = $codes === [] ? '' : ' · '.implode(', ', $codes);

        return match ($this->offer_type) {
            'first_order' => 'First-order discount'.$codeText,
            'loyalty' => 'Loyalty coupon'.$codeText,
            'comeback' => 'Comeback coupon'.$codeText,
            'order_reward' => 'Order reward'.$codeText,
            'promotional' => $codes === [] ? 'Promotional discount' : 'Coupon'.$codeText,
            default => $codes === []
                ? (filled($this->coupon_code) ? 'Coupon · '.Str::upper((string) $this->coupon_code) : 'Discount')
                : 'Coupon'.$codeText,
        };
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function invoice(): HasOne
    {
        return $this->hasOne(Invoice::class);
    }

    public function rewardCoupon(): HasOne
    {
        return $this->hasOne(Coupon::class, 'reward_order_id');
    }

    public function confirmPayment(): void
    {
        $this->update(['payment_status' => 'paid', 'order_status' => 'awaiting_approval']);

        $this->issueInvoice();

        app(CustomerDiscounts::class)->rewardAfterPayment($this->fresh());
    }

    public function issueInvoice(): Invoice
    {
        return $this->invoice()->firstOrCreate([], [
            'customer_id' => $this->customer_id,
            'invoice_number' => 'INV-'.now()->format('Ymd').'-'.Str::upper(Str::random(6)),
            'total_amount' => $this->total_amount,
            'issued_at' => now(),
        ]);
    }

    public function reservePaymentCoupon(User $customer): void
    {
        app(CustomerDiscounts::class)->redeem($this, $customer);
    }
}
