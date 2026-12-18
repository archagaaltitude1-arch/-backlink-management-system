@extends('layouts.customer')

@section('title', 'Notifications')

@section('content')
    <div class="mx-auto max-w-4xl space-y-6">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <p class="text-xs font-semibold tracking-wider text-brand uppercase">My account</p>
                <h1 class="mt-2 text-3xl font-semibold">Notifications</h1>
                <p class="mt-2 text-sm text-navy/60">{{ $unreadNotificationCount > 0 ? $unreadNotificationCount.' unread' : 'You are all caught up.' }}</p>
            </div>
            @if ($unreadNotificationCount > 0)
                <form method="POST" action="{{ route('customer.notifications.read-all') }}">
                    @csrf
                    @method('PATCH')
                    <button class="btn-navy" type="submit">Mark all read</button>
                </form>
            @endif
        </div>

        @if ($notifications->isEmpty())
            <p class="rounded-2xl border border-dashed border-[#E6E8EB] bg-white/70 px-5 py-8 text-center text-sm text-navy/55">No notifications yet. Order and account updates will show up here.</p>
        @else
            <div class="space-y-3">
                @foreach ($notifications as $notification)
                    @php
                        $payload = is_array($notification->data) ? $notification->data : [];
                        $title = $payload['title'] ?? 'Account update';
                        $message = $payload['message'] ?? '';
                        $orderId = $payload['order_id'] ?? null;
                        $href = is_numeric($orderId) ? route('orders.show', $orderId) : (str_contains((string) $notification->type, 'Coupon') ? route('customer.coupons') : null);
                        $fresh = $notification->read_at === null;
                        $haystack = strtolower($title.' '.$message);
                        $tone = str_contains($haystack, 'fail') || str_contains($haystack, 'not completed') || str_contains($haystack, 'declin')
                            ? 'bg-[#B42318]'
                            : (str_contains($haystack, 'verified') || str_contains($haystack, 'successful') || str_contains($haystack, 'confirmed')
                                ? 'bg-[#157347]'
                                : (str_contains($haystack, 'coupon') || str_contains($haystack, 'offer') ? 'bg-[#FF4917]' : 'bg-[#152029]'));
                    @endphp
                    <article @class(['panel relative overflow-hidden', 'bg-[#F8F9FB]' => ! $fresh])>
                        <span @class(['absolute inset-y-0 left-0 w-1', $tone => $fresh, 'bg-transparent' => ! $fresh]) aria-hidden="true"></span>
                        <div class="flex flex-wrap items-start justify-between gap-4 p-5 pl-6">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h2 class="font-semibold">{{ $title }}</h2>
                                    @if ($fresh)
                                        <span class="rounded-full bg-[#FFF1EC] px-2 py-0.5 text-[11px] font-semibold tracking-wide text-[#D63A10] uppercase">Unread</span>
                                    @endif
                                </div>
                                @if ($message !== '')
                                    <p class="mt-1 text-sm leading-6 text-navy/70">{{ $message }}</p>
                                @endif
                                <p class="mt-2 text-xs text-navy/45">{{ $notification->created_at?->diffForHumans() }}</p>
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                @if ($href && $fresh)
                                    <form method="POST" action="{{ route('customer.notifications.read', $notification->id) }}">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="open" value="1">
                                        <button class="btn-primary" type="submit">{{ str_contains($href, '/orders/') ? 'Open order' : 'Open' }}</button>
                                    </form>
                                @elseif ($href)
                                    <a class="text-sm font-semibold text-brand hover:underline" href="{{ $href }}">{{ str_contains($href, '/orders/') ? 'Open order' : 'Open' }}</a>
                                @endif
                                @if ($fresh)
                                    <form method="POST" action="{{ route('customer.notifications.read', $notification->id) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button class="rounded-full px-3 py-1.5 text-sm font-semibold text-navy/70 hover:bg-[#F4F6F8]" type="submit">Mark read</button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif

        <div>{{ $notifications->links() }}</div>
    </div>
@endsection
