@php
    $order = $tracking['order'];
@endphp

<article class="overflow-hidden rounded-[1.5rem] border border-[#152029]/10 bg-white shadow-sm">
    <div class="border-b border-[#152029]/10 bg-[linear-gradient(115deg,#152029_0%,#1c2b36_68%,#263846_100%)] px-5 py-5 text-white sm:px-7 sm:py-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div class="min-w-0">
                <p class="text-[11px] font-semibold tracking-[0.16em] text-white/55 uppercase">Order tracker</p>
                <h3 class="mt-1 break-all font-display text-xl font-bold sm:text-2xl">
                    <a href="{{ route('orders.show', $order) }}" class="rounded focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-[#FF4917]">{{ $order->order_number }}</a>
                </h3>
                <p class="mt-1 text-sm text-white/65">Placed {{ $order->created_at->format('M j, Y') }} · {{ $tracking['placement_count'] }} {{ str('placement')->plural($tracking['placement_count']) }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1.5 text-xs font-semibold text-white">
                    <span class="h-2 w-2 rounded-full {{ $tracking['current_step'] === 4 ? 'bg-emerald-400' : 'bg-[#FF4917]' }}"></span>
                    {{ $tracking['label'] }}
                </span>
                <span class="rounded-full border border-white/15 px-3 py-1.5 text-xs font-medium text-white/75">Payment · {{ $tracking['payment_label'] }}</span>
            </div>
        </div>

        <div class="mt-5 flex flex-wrap items-end justify-between gap-4 border-t border-white/10 pt-4">
            <div>
                <p class="text-xs text-white/55">Overall fulfillment</p>
                <p class="mt-1 font-display text-lg font-bold">{{ $tracking['live_count'] }} <span class="font-sans text-sm font-medium text-white/55">of {{ $tracking['placement_count'] }} placements live</span></p>
            </div>
            @if ($tracking['needs_payment'])
                <a href="{{ route('orders.payment', $order) }}" class="inline-flex min-h-11 items-center justify-center rounded-xl bg-[#FF4917] px-4 py-2 text-sm font-semibold text-white transition hover:bg-[#e33f13] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">
                    {{ $order->payment_status === 'failed' ? 'Retry payment' : 'Complete payment' }}
                </a>
            @else
                <p class="text-xs text-white/55">${{ number_format((float) $order->total_amount, 2) }} total</p>
            @endif
        </div>
    </div>

    <div class="p-5 sm:p-7">
        <div class="mb-5 flex flex-wrap items-end justify-between gap-2">
            <div>
                <p class="text-[11px] font-semibold tracking-[0.14em] text-[#D63A10] uppercase">Journey</p>
                <h4 class="mt-1 font-display text-lg font-bold text-[#152029]">Five clear milestones</h4>
            </div>
            <p class="text-xs text-slate-500">{{ $tracking['delivered_count'] }} of {{ $tracking['placement_count'] }} delivered</p>
        </div>

        <ol class="grid grid-cols-1 gap-4 md:grid-cols-5 md:gap-2" aria-label="Overall order progress">
            @foreach ($tracking['milestones'] as $index => $milestone)
                <li class="relative flex gap-3 md:flex-col md:items-center md:gap-2 md:text-center">
                    @if ($index < count($tracking['milestones']) - 1)
                        <span class="absolute top-7 bottom-[-1rem] left-[11px] w-px md:top-[13px] md:right-[calc(-50%+12px)] md:bottom-auto md:left-[calc(50%+12px)] md:h-px md:w-auto {{ $milestone['state'] === 'complete' ? 'bg-[#FF4917]' : 'bg-slate-200' }}" aria-hidden="true"></span>
                    @endif
                    <span @class([
                        'relative z-10 grid h-6 w-6 shrink-0 place-items-center rounded-full border text-[10px] font-bold',
                        'border-[#FF4917] bg-[#FF4917] text-white' => $milestone['state'] === 'complete',
                        'border-[#FF4917] bg-white text-[#D63A10] ring-4 ring-[#FF4917]/10' => $milestone['state'] === 'current',
                        'border-slate-300 bg-white text-slate-400' => $milestone['state'] === 'upcoming',
                    ])>
                        @if ($milestone['state'] === 'complete')
                            <svg class="h-3.5 w-3.5" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="m3.5 8.5 3 3 6-7" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" /></svg>
                        @else
                            {{ $index + 1 }}
                        @endif
                    </span>
                    <span class="min-w-0 pb-1 md:px-1">
                        <span class="block text-sm font-semibold text-[#152029]">{{ $milestone['label'] }}</span>
                        <span class="mt-0.5 block text-xs leading-5 text-slate-500">{{ $milestone['description'] }}</span>
                        <span class="mt-1 block text-[11px] font-medium {{ $milestone['state'] === 'current' ? 'text-[#D63A10]' : 'text-slate-400' }}">{{ $milestone['time_label'] }}</span>
                        <span class="sr-only">{{ ucfirst($milestone['state']) }} milestone.</span>
                    </span>
                </li>
            @endforeach
        </ol>

        <div class="mt-7 flex flex-wrap items-end justify-between gap-2 border-b border-[#152029]/10 pb-3">
            <div>
                <p class="text-[11px] font-semibold tracking-[0.14em] text-[#D63A10] uppercase">Placement details</p>
                <h4 class="mt-1 font-display text-lg font-bold text-[#152029]">Progress by website</h4>
            </div>
            <p class="text-xs text-slate-500">Each placement moves on its own timeline</p>
        </div>

        <div class="mt-4 space-y-4">
            @forelse ($tracking['placements'] as $placementIndex => $placement)
                @php
                    $item = $placement['item'];
                @endphp
                <section class="rounded-2xl border border-[#152029]/10 bg-[#f8f9fa] p-4 sm:p-5" aria-labelledby="placement-{{ $order->id }}-{{ $item->id }}">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="flex min-w-0 items-start gap-3">
                            <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-[#152029] text-sm font-bold text-white" aria-hidden="true">{{ str_pad((string) ($placementIndex + 1), 2, '0', STR_PAD_LEFT) }}</span>
                            <div class="min-w-0">
                                <h5 id="placement-{{ $order->id }}-{{ $item->id }}" class="break-words font-semibold text-[#152029]">{{ $placement['name'] }}</h5>
                                <p class="mt-0.5 break-words text-xs text-slate-500">{{ $item->item_name }} · Qty {{ $item->quantity }}</p>
                            </div>
                        </div>
                        <span class="rounded-full bg-white px-3 py-1.5 text-xs font-semibold text-[#152029] ring-1 ring-[#152029]/10">{{ $placement['status_label'] }}</span>
                    </div>

                    <ol class="mt-5 grid grid-cols-1 gap-3 sm:grid-cols-5 sm:gap-2" aria-label="{{ $placement['name'] }} progress">
                        @foreach ($placement['milestones'] as $milestone)
                            <li class="flex min-w-0 items-start gap-2 sm:flex-col sm:items-center sm:text-center">
                                <span @class([
                                    'mt-0.5 h-2.5 w-2.5 shrink-0 rounded-full ring-2 ring-offset-2 ring-offset-[#f8f9fa] sm:mt-0',
                                    'bg-[#FF4917] ring-[#FF4917]/25' => $milestone['state'] === 'complete',
                                    'bg-white ring-[#FF4917]' => $milestone['state'] === 'current',
                                    'bg-slate-200 ring-slate-200' => $milestone['state'] === 'upcoming',
                                ]) aria-hidden="true"></span>
                                <span class="min-w-0">
                                    <span class="block text-xs font-semibold text-[#152029]">{{ $milestone['label'] }}</span>
                                    <span class="mt-0.5 block text-[10px] text-slate-500">{{ $milestone['time_label'] }}</span>
                                </span>
                            </li>
                        @endforeach
                    </ol>

                    <div class="mt-4 grid gap-3 border-t border-[#152029]/10 pt-4 sm:grid-cols-2">
                        <div class="min-w-0">
                            <p class="text-[10px] font-semibold tracking-wider text-slate-500 uppercase">Target URL</p>
                            <p class="mt-1 break-all text-xs leading-5 text-[#152029]">{{ $item->target_url }}</p>
                        </div>
                        <div class="min-w-0">
                            <p class="text-[10px] font-semibold tracking-wider text-slate-500 uppercase">Anchor text</p>
                            <p class="mt-1 break-words text-xs leading-5 text-[#152029]">{{ $item->anchor_text }}</p>
                        </div>
                        @if ($placement['live_url'])
                            <div class="min-w-0 sm:col-span-2">
                                <p class="text-[10px] font-semibold tracking-wider text-slate-500 uppercase">Live placement</p>
                                <a href="{{ $placement['live_url'] }}" target="_blank" rel="noopener noreferrer" class="mt-1 inline-flex max-w-full items-center gap-1 break-all text-xs font-semibold text-[#D63A10] underline decoration-[#D63A10]/30 underline-offset-2 hover:decoration-[#D63A10] focus-visible:rounded focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#FF4917]">
                                    <span class="break-all">{{ $placement['live_url'] }}</span>
                                    <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M6 3h7v7m0-7L6 10M11 9v4H3V5h4" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round" /></svg>
                                </a>
                            </div>
                        @endif
                    </div>

                    <div class="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-xl bg-white px-3.5 py-3 ring-1 ring-[#152029]/5">
                        <p class="min-w-0 text-xs leading-5 text-slate-600">
                            <span class="font-semibold text-[#152029]">{{ $placement['latest_milestone'] }}:</span>
                            {{ $placement['latest_milestone_time'] ? $placement['latest_milestone_time']->format('M j, Y g:i A') : 'Time not recorded' }}
                            <span class="block text-slate-500">{{ $placement['waiting_message'] }}</span>
                        </p>
                        @if ($placement['needs_review'])
                            <a href="{{ route('customer.backlinks') }}" class="inline-flex min-h-10 shrink-0 items-center justify-center rounded-lg bg-[#FF4917] px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-[#e33f13] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#152029]">Review placement</a>
                        @endif
                    </div>
                </section>
            @empty
                <div class="rounded-xl border border-dashed border-[#152029]/20 px-5 py-8 text-center text-sm text-slate-500">This order has no placement details yet.</div>
            @endforelse
        </div>
    </div>
</article>
