@extends('layouts.customer')

@section('title', 'Payment Methods')

@section('content')
    <div class="mx-auto max-w-5xl space-y-6">
        <div>
            <p class="text-xs font-semibold tracking-[0.16em] text-[#D63A10] uppercase">Billing</p>
            <h1 class="mt-2 text-3xl font-semibold">Payment methods</h1>
            <p class="mt-2 max-w-2xl text-sm text-navy/60">{{ $stripeReady ? 'Cards are saved with Stripe and offered the next time you check out.' : 'Stripe checkout is currently unavailable.' }}</p>
        </div>

        @unless ($stripeReady)
            <p class="rounded-2xl border border-orange-300 bg-orange-50 px-5 py-4 text-sm text-orange-950" role="status">Stripe checkout is currently unavailable.</p>
        @endunless

        @if (session('success'))
            <p class="rounded-2xl border border-emerald-200 bg-emerald-50 px-5 py-4 text-sm text-emerald-800" role="status">{{ session('success') }}</p>
        @endif
        @if ($errors->any())
            <p class="rounded-2xl border border-red-200 bg-red-50 px-5 py-4 text-sm text-red-800" role="alert">{{ $errors->first() }}</p>
        @endif

        <section class="space-y-4" aria-labelledby="saved-cards-title">
            <h2 id="saved-cards-title" class="px-1 font-display text-lg font-bold text-[#152029]">Saved cards</h2>
            <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($paymentMethods as $paymentMethod)
                    <article class="flex min-w-0 flex-col gap-3">
                        <div @class([
                            'relative flex aspect-[1.7/1] flex-col overflow-hidden rounded-[1.35rem] p-5 text-white shadow-[0_18px_40px_-24px_rgba(21,32,41,0.85)]',
                            'bg-[linear-gradient(145deg,#152029_0%,#1d3a45_58%,#3a241c_100%)]' => $paymentMethod->is_default,
                            'bg-[linear-gradient(145deg,#2a3b46_0%,#1a2830_100%)]' => ! $paymentMethod->is_default,
                        ])>
                            <div class="pointer-events-none absolute -top-12 -right-8 h-36 w-36 rounded-full border border-white/10" aria-hidden="true"></div>
                            <div @class([
                                'pointer-events-none absolute top-5 -right-3 h-16 w-16 rounded-full border',
                                'border-[#FF4917]/45' => $paymentMethod->is_default,
                                'border-white/10' => ! $paymentMethod->is_default,
                            ]) aria-hidden="true"></div>
                            <div class="relative flex items-start justify-between gap-3">
                                <span class="grid h-8 w-11 place-items-center rounded-md bg-gradient-to-br from-[#f6e2b3] to-[#c9a15b]" aria-hidden="true">
                                    <span class="h-4 w-7 rounded-[3px] border border-[#152029]/20 bg-[#152029]/10"></span>
                                </span>
                                <span class="text-right">
                                    <span class="block text-sm font-semibold tracking-wide">{{ $paymentMethod->label }}</span>
                                    @if ($paymentMethod->is_default)
                                        <span class="mt-1 inline-flex rounded-full bg-white/15 px-2 py-0.5 text-[10px] font-semibold tracking-[0.14em] uppercase">Default</span>
                                    @endif
                                </span>
                            </div>
                            <p class="relative mt-6 flex items-center gap-2 font-display text-base tracking-[0.16em] sm:gap-3 sm:text-lg">
                                <span>••••</span>
                                <span>••••</span>
                                <span>••••</span>
                                <span>{{ $paymentMethod->last_four }}</span>
                            </p>
                            <div class="relative mt-auto flex items-end justify-between gap-3 pt-4 text-xs text-white/70">
                                <span class="min-w-0 truncate">{{ $paymentMethod->label }}</span>
                                <span class="shrink-0">{{ $paymentMethod->expiryLabel() ? 'Exp '.$paymentMethod->expiryLabel() : 'Saved reference' }}</span>
                            </div>
                        </div>
                        <div class="flex flex-wrap items-center gap-2 px-1">
                            @if ($stripeReady && ! $paymentMethod->is_default)
                                <form method="POST" action="{{ route('customer.payment-methods.default', $paymentMethod) }}">
                                    @csrf
                                    <button class="btn-outline" type="submit">Set as default</button>
                                </form>
                            @else
                                <span class="text-xs font-medium text-[#152029]/45">{{ $paymentMethod->is_default ? 'Used at checkout' : 'Saved card' }}</span>
                            @endif
                            <form class="ml-auto" method="POST" action="{{ route('customer.payment-methods.destroy', $paymentMethod) }}">
                                @csrf
                                @method('DELETE')
                                <button class="rounded-full px-3 py-2 text-sm font-semibold text-red-700 hover:bg-red-50" type="submit">Remove</button>
                            </form>
                        </div>
                    </article>
                @endforeach

                @if ($stripeReady)
                    <article @class(['flex min-w-0 flex-col gap-3', 'sm:col-span-2' => $paymentMethods->isEmpty()])>
                        <div @class([
                            'flex justify-between gap-6 rounded-[1.35rem] border border-dashed border-[#152029]/20 bg-white/80',
                            'min-h-56 flex-col p-6 sm:flex-row sm:items-end sm:p-8' => $paymentMethods->isEmpty(),
                            'aspect-[1.7/1] flex-col p-5' => $paymentMethods->isNotEmpty(),
                        ])>
                            <div>
                                <p class="text-[11px] font-semibold tracking-[0.16em] text-[#D63A10] uppercase">Stripe</p>
                                <h2 id="add-card-title" class="mt-2 text-xl font-bold text-[#152029]">Add a card</h2>
                                <p class="mt-2 max-w-md text-sm leading-6 text-[#152029]/65">@if ($paymentMethods->isEmpty()) No saved cards yet. @endif You will enter the card on Stripe. It can be used the next time you pay for an order or credits.</p>
                            </div>
                            <form @class(['sm:w-56 sm:shrink-0' => $paymentMethods->isEmpty()]) method="POST" action="{{ route('customer.payment-methods.store') }}">
                                @csrf
                                <button class="btn-primary w-full" type="submit">Continue to Stripe</button>
                            </form>
                        </div>
                        <p class="px-1 text-xs leading-5 text-[#152029]/50">Stripe collects the card. This account keeps only the brand, last four digits, and expiry.</p>
                    </article>
                @endif
            </div>
        </section>
    </div>
@endsection
