@php
    $detailed = $detailed ?? false;
@endphp

<div class="overflow-x-auto">
    <table class="min-w-[720px] w-full text-left text-sm">
        <thead class="bg-canvas text-xs tracking-wide text-navy/55 uppercase">
            <tr>
                <th scope="col" class="px-5 py-3 font-semibold sm:px-6">Item</th>
                <th scope="col" class="px-4 py-3 font-semibold">Placement details</th>
                <th scope="col" class="px-4 py-3 text-right font-semibold">Qty</th>
                <th scope="col" class="px-5 py-3 text-right font-semibold sm:px-6">Amount</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-navy/10">
            @forelse ($order->items as $item)
                <tr>
                    <td class="px-5 py-3.5 align-top sm:px-6">
                        <p class="font-medium">{{ $item->item_name }}</p>
                        @if (filled($item->article_topic))
                            <p class="mt-1 text-xs text-navy/55">Topic: {{ $item->article_topic }}</p>
                        @endif
                        @if ($item->website)
                            <p class="mt-1 text-xs text-navy/55">Site: {{ $item->website->website_name }} · {{ $item->website->domain }}</p>
                        @endif
                    </td>
                    <td class="px-4 py-3.5 align-top">
                        @if (filled($item->target_url))
                            <p class="break-all"><span class="text-navy/50">Target</span> {{ $item->target_url }}</p>
                        @endif
                        @if (filled($item->anchor_text))
                            <p class="mt-1"><span class="text-navy/50">Anchor</span> {{ $item->anchor_text }}</p>
                        @endif
                        @if ($detailed && filled($item->keywords))
                            <p class="mt-1 text-xs text-navy/55">Keywords: {{ $item->keywords }}</p>
                        @endif
                        @if ($detailed && filled($item->requirements))
                            <p class="mt-1 text-xs text-navy/55">Notes: {{ $item->requirements }}</p>
                        @endif
                    </td>
                    <td class="px-4 py-3.5 text-right align-top tabular-nums">{{ $item->quantity }}</td>
                    <td class="px-5 py-3.5 text-right align-top font-medium tabular-nums sm:px-6">${{ number_format((float) $item->unit_price * max(1, (int) $item->quantity), 2) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" class="px-5 py-8 text-sm text-navy/60 sm:px-6">This customer order has no placement yet.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
