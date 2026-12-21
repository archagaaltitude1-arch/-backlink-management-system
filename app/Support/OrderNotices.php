<?php

namespace App\Support;

use App\Models\Order;
use App\Models\User;
use App\Notifications\OrderPlacedNotification;
use App\Notifications\PaidOrderAwaitingApproval;

class OrderNotices
{
    public function paidOrderReceived(Order $order): void
    {
        $payment = $order->payments()->where('status', 'successful')->latest('id')->first();
        if ($payment === null) {
            return;
        }

        $order->loadMissing('customer');

        User::query()
            ->where('status', 'active')
            ->whereHas('role', fn ($query) => $query->where('role_name', 'Admin'))
            ->get()
            ->each(function (User $admin) use ($order, $payment): void {
                rescue(fn () => $admin->notify(new PaidOrderAwaitingApproval($order, $payment)));
            });
    }

    public function orderConfirmed(Order $order): void
    {
        $customer = $order->customer;
        $payment = $order->payments()->where('status', 'successful')->latest('id')->first();
        if ($customer === null || $payment === null) {
            return;
        }

        rescue(fn () => $customer->notify(new OrderPlacedNotification($order->load(['rewardCoupon', 'invoice', 'customer']), $payment)));
    }
}
