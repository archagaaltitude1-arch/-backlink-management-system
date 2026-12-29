@unless (request()->headers->has('X-Backlink-Spa'))
@once
    <style>
        .nd-table-wrap { overflow-x: auto; background: #F3F5F8; border: 1px solid #E2E8F0; border-radius: 16px; padding: 10px 12px; }
        .nd-table { width: 100%; min-width: 1220px; border-collapse: separate; border-spacing: 0 6px; table-layout: auto; }
        .nd-table col.c-url { width: 250px; }
        .nd-table col.c-num { width: 52px; }
        .nd-table col.c-niche { width: 150px; }
        .nd-table col.c-lang { width: 96px; }
        .nd-table col.c-chart { width: 116px; }
        .nd-table col.c-keys { width: 92px; }
        .nd-table col.c-countries { width: 104px; }
        .nd-table col.c-price { width: 92px; }
        .nd-table col.c-buy { width: 116px; }
        .nd-table th { padding: 6px 10px 8px; border: 0; background: transparent; color: #64748B; font-size: 10.5px; font-weight: 700; letter-spacing: 0.09em; line-height: 1.25; text-align: left; text-transform: uppercase; vertical-align: middle; white-space: nowrap; }
        .nd-table td { padding: 10px 10px; border-top: 1px solid #E2E8F0; border-bottom: 1px solid #E2E8F0; background: #fff; vertical-align: middle; font-size: 13px; color: #0F172A; transition: background-color 150ms ease, border-color 150ms ease; }
        .nd-table td:first-child { border-left: 1px solid #E2E8F0; border-radius: 12px 0 0 12px; }
        .nd-table td:last-child { border-right: 1px solid #E2E8F0; border-radius: 0 12px 12px 0; }
        .nd-table tbody tr:hover td { background: #FFFCFB; border-color: rgba(255, 73, 23, 0.35); }
        .nd-table th:first-child, .nd-table td:first-child { padding-left: 20px; }
        .nd-table th:last-child, .nd-table td:last-child { padding-right: 20px; text-align: right; }
        .nd-table th.c-num, .nd-table td.c-num, .nd-table th.c-keys, .nd-table td.c-keys { text-align: center; }
        .nd-table th.c-price, .nd-table td.c-price { text-align: right; }
        .nd-table tbody tr:last-child td { border-bottom: 0; }
        .nd-url { display: inline-flex; align-items: center; gap: 8px; flex-wrap: nowrap; }
        .nd-url a { white-space: nowrap; font-size: 13.5px; font-weight: 600; color: #0F172A; text-decoration: none; transition: color 150ms ease; }
        .nd-url a:hover { color: #FF4917; }
        .nd-metric { font-size: 13px; font-weight: 600; font-variant-numeric: tabular-nums; line-height: 1.2; color: #1E293B; white-space: nowrap; }
        .nd-niches { display: flex; flex-wrap: wrap; gap: 4px; margin: 0; padding: 0; list-style: none; }
        .nd-niches li { display: inline-flex; align-items: center; border: 1px solid #E2E8F0; border-radius: 9999px; background: #F1F5F9; padding: 2px 10px; color: #334155; font-size: 11.5px; font-weight: 500; line-height: 1.4; white-space: nowrap; }
        .nd-pill { display: inline-flex; align-items: center; justify-content: center; height: 24px; min-width: 34px; border-radius: 6px; padding: 0 6px; font-size: 12.5px; font-weight: 700; font-variant-numeric: tabular-nums; background: #F1F5F9; color: #334155; box-shadow: inset 0 0 0 1px rgba(203, 213, 225, 0.7); }
        .nd-pill.is-mid { background: #F0F9FF; color: #075985; box-shadow: inset 0 0 0 1px rgba(186, 230, 253, 0.9); }
        .nd-pill.is-high { background: #ECFDF5; color: #047857; box-shadow: inset 0 0 0 1px rgba(167, 243, 208, 0.9); }
        .nd-chart { display: flex; flex-direction: column; align-items: center; gap: 2px; width: 100%; }
        .nd-bar { display: block; width: 100%; height: 6px; overflow: hidden; border-radius: 999px; background: #F1F5F9; }
        .nd-bar > span { display: block; height: 100%; border-radius: 999px; }
        .nd-bar.is-ahrefs > span { background: #DF5A5A; }
        .nd-bar.is-semrush > span { background: #2EA46F; }
        tr.is-chart-target td { background: #FFF5F2; }
        h2.is-chart-target { outline: 2px solid #D63A10; outline-offset: 4px; }
        .nd-spark { display: block; width: 64px; height: 18px; }
        .nd-countries { display: flex; flex-direction: column; gap: 4px; }
        .nd-country { display: inline-flex; align-items: center; gap: 6px; color: #334155; font-size: 12px; font-weight: 500; font-variant-numeric: tabular-nums; line-height: 1.25; white-space: nowrap; }
        .nd-publish { display: inline-flex; align-items: center; justify-content: center; gap: 6px; height: 32px; min-width: 96px; border: 0; border-radius: 9999px; background: #FF4917; padding: 0 14px; color: #fff; font-size: 11px; font-weight: 600; letter-spacing: 0.06em; text-transform: uppercase; text-decoration: none; box-shadow: 0 2px 8px -2px rgba(255, 73, 23, 0.45); transition: background-color 150ms ease, box-shadow 150ms ease; }
        .nd-publish:hover { background: #D63A10; color: #fff; box-shadow: 0 4px 12px -4px rgba(255, 73, 23, 0.45); }
        .nd-publish:disabled,
        .nd-publish:disabled:hover { background: #D63A10; color: #fff; opacity: 0.65; cursor: not-allowed; }
        .nd-publish:focus-visible { outline: 2px solid #FF4917; outline-offset: 2px; }
        .nd-pick { display: inline-flex; align-items: center; justify-content: center; min-width: 36px; min-height: 36px; cursor: pointer; }
        .nd-pick input { width: 16px; height: 16px; accent-color: #FF4917; }
        @media (max-width: 1099px) {
            .nd-table-wrap { overflow-x: auto; }
        }
    </style>
@endonce
@php
    $loginHref = \Illuminate\Support\Facades\Route::has('auth.login') ? route('auth.login') : url('/login');
    $canSave = auth()->check() && \Illuminate\Support\Facades\Route::has('customer.saved-websites.store');
    $canCart = auth()->check() && \Illuminate\Support\Facades\Route::has('orders.cart.items.store');
@endphp
<div class="nd-table-wrap">
    <table class="nd-table">
        <colgroup>
            <col class="c-url">
            <col class="c-num">
            <col class="c-num">
            <col class="c-num">
            <col class="c-niche">
            <col class="c-lang">
            <col class="c-chart">
            <col class="c-keys">
            <col class="c-countries">
            <col class="c-chart">
            @unless (! empty($selectable))
                <col class="c-price">
            @endunless
            <col class="c-buy">
        </colgroup>
        <thead>
            <tr>
                <th scope="col">Website URL</th>
                <th class="c-num" scope="col">AS</th>
                <th class="c-num" scope="col">DA</th>
                <th class="c-num" scope="col">DR</th>
                <th scope="col">Niche</th>
                <th scope="col">Language</th>
                <th scope="col">Ahrefs<br>traffic</th>
                <th class="c-keys" scope="col">Ahrefs<br>keywords</th>
                <th scope="col">Countries</th>
                <th scope="col">Semrush<br>traffic</th>
                @unless (! empty($selectable))
                    <th class="c-price" scope="col">@if (! empty($insertionPrice)) Link insertion<br>price @else Price @endif</th>
                @endunless
                <th scope="col">@if (! empty($selectable)) Select @else Buy now @endif</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($rows as $publisher)
                @php
                    $rowSlug = \Illuminate\Support\Str::slug((string) ($publisher['domain'] ?? 'site'));
                    $ahrefs = is_numeric($publisher['traffic'] ?? null) ? (int) $publisher['traffic'] : 0;
                    $semrush = is_numeric($publisher['semrush_traffic'] ?? null) ? (int) $publisher['semrush_traffic'] : 0;
                    $addedAt = $publisher['added_at'] ?? null;
                    $addedStamp = $addedAt instanceof \DateTimeInterface ? $addedAt->getTimestamp() : 0;
                    $countryCode = strtoupper((string) ($publisher['top_countries'][0][0] ?? ''));
                    $flag = static function (mixed $value): string {
                        if (! is_bool($value)) {
                            return '';
                        }

                        return $value ? 'yes' : 'no';
                    };
                @endphp
                <tr id="site-row-{{ $rowSlug !== '' ? $rowSlug : 'site' }}" @if (! empty($filterable)) data-publisher-row data-as="{{ (int) ($publisher['as'] ?? 0) }}" data-da="{{ (int) ($publisher['da'] ?? 0) }}" data-dr="{{ (int) ($publisher['dr'] ?? 0) }}" data-traffic="{{ (int) ($publisher['traffic'] ?? 0) }}" data-semrush="{{ $semrush }}" data-keywords="{{ (int) ($publisher['keywords'] ?? 0) }}" data-backlinks="{{ (int) ($publisher['backlinks'] ?? 0) }}" data-pa="{{ (int) ($publisher['pa'] ?? 0) }}" data-tf="{{ (int) ($publisher['tf'] ?? 0) }}" data-spam="{{ (int) ($publisher['spam'] ?? 0) }}" data-referring="{{ (int) ($publisher['referring_domains'] ?? 0) }}" data-price="{{ is_numeric($publisher['price'] ?? null) ? (float) $publisher['price'] : 0 }}" data-added="{{ $addedStamp }}" data-language="{{ $publisher['language'] ?? '' }}" data-country="{{ $countryCode }}" data-type="{{ $publisher['link_type'] ?? '' }}" data-validity="{{ $publisher['link_validity'] ?? '' }}" data-sports="{{ $flag($publisher['sports_allowed'] ?? null) }}" data-pharmacy="{{ $flag($publisher['pharmacy_allowed'] ?? null) }}" data-crypto="{{ $flag($publisher['crypto_allowed'] ?? null) }}" data-news="{{ $flag($publisher['google_news'] ?? null) }}" data-sponsored="{{ $flag($publisher['sponsored'] ?? null) }}" data-foreign="{{ $flag($publisher['foreign_language'] ?? null) }}" data-niche="{{ implode('|', $publisher['niches'] ?? []) }}" data-search="{{ mb_strtolower(trim(($publisher['domain'] ?? '').' '.implode(' ', $publisher['niches'] ?? []).' '.($publisher['language'] ?? ''))) }}" @endif>
                    <td>
                        <div class="nd-url">
                            <a href="{{ ! empty($publisher['demo']) || empty($publisher['id']) ? '#' : url('/marketplace/'.$publisher['id']) }}" class="font-bold text-navy underline-offset-2 hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#D63A10]">{{ $publisher['domain'] }}</a>
                            <span class="text-[#FF4917]" aria-hidden="true">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="m12 3.2 2.4 5.4 5.9.6-4.4 3.9 1.3 5.8L12 16.2 6.8 19l1.3-5.8L3.7 9.2l5.9-.6L12 3.2Z"/></svg>
                            </span>
                            @include('customer.niches.actions', ['site' => $publisher, 'part' => 'save', 'demo' => $demo ?? ! empty($publisher['demo']), 'canSave' => $canSave, 'canCart' => $canCart, 'loginHref' => $loginHref])
                        </div>
                    </td>
                    @php
                        $pillClass = static fn (mixed $v): string => ! is_numeric($v) ? 'nd-pill' : ((int) $v >= 50 ? 'nd-pill is-high' : ((int) $v >= 30 ? 'nd-pill is-mid' : 'nd-pill'));
                    @endphp
                    <td class="c-num"><span class="{{ $pillClass($publisher['as'] ?? null) }}">{{ $publisher['as'] ?? '—' }}</span></td>
                    <td class="c-num"><span class="{{ $pillClass($publisher['da'] ?? null) }}">{{ $publisher['da'] ?? '—' }}</span></td>
                    <td class="c-num"><span class="{{ $pillClass($publisher['dr'] ?? null) }}">{{ $publisher['dr'] ?? '—' }}</span></td>
                    <td>
                        <ul class="nd-niches">
                            @foreach ($publisher['niches'] ?? [] as $pill)
                                <li>{{ $pill }}</li>
                            @endforeach
                        </ul>
                    </td>
                    <td>{{ $publisher['language'] ?? '' }}</td>
                    <td>
                        <div class="nd-chart">
                            <x-ui.sparkline :seed="$publisher['domain'].'-ahrefs'" color="#DF5A5A" :value="$ahrefs > 0 ? $ahrefs : null" :label="'Ahrefs traffic trend for '.$publisher['domain']" />
                        </div>
                    </td>
                    <td class="c-keys nd-metric">{{ \App\Support\DemoNicheData::compact(is_numeric($publisher['keywords'] ?? null) ? (int) $publisher['keywords'] : null) }}</td>
                    <td>
                        <div class="nd-countries">
                            @forelse (array_slice($publisher['top_countries'] ?? [], 0, 3) as $country)
                                @php
                                    $flagCode = strtoupper((string) ($country[0] ?? ''));
                                    $flagCode = $flagCode === 'UK' ? 'gb' : strtolower($flagCode);
                                @endphp
                                <span class="nd-country">
                                    <span class="inline-flex shrink-0 overflow-hidden rounded-[2px] ring-1 ring-black/10" style="width:20px;height:14px">
                                        <x-ui.flag :code="$flagCode" width="20" height="14" class="h-full w-full" />
                                    </span>
                                    {{ number_format((float) ($country[1] ?? 0), 1) }}%
                                </span>
                            @empty
                                <span></span>
                            @endforelse
                        </div>
                    </td>
                    <td>
                        <div class="nd-chart">
                            <x-ui.sparkline :seed="$publisher['domain'].'-semrush'" color="#2EA46F" :value="$semrush > 0 ? $semrush : null" :label="'Semrush traffic trend for '.$publisher['domain']" />
                        </div>
                    </td>
                    @unless (! empty($selectable))
                        <td class="c-price">
                            <span class="nd-metric">{{ ($publisher['price'] ?? null) === null ? '' : '$'.number_format((float) $publisher['price'], 2) }}</span>
                        </td>
                    @endunless
                    <td>
                        @if (! empty($selectable))
                            <label class="nd-pick">
                                <input type="checkbox" name="websites[]" value="{{ $publisher['domain'] }}" data-site-choice @if (! empty($selectionForm)) form="{{ $selectionForm }}" @endif>
                                <span class="sr-only">Select {{ $publisher['domain'] }}</span>
                            </label>
                        @else
                            @include('customer.niches.actions', ['site' => $publisher, 'part' => 'buy', 'demo' => $demo ?? ! empty($publisher['demo']), 'canSave' => $canSave, 'canCart' => $canCart, 'loginHref' => $loginHref])
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endunless
