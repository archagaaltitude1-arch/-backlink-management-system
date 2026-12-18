@php
    $points = collect($chart ?? []);
    $max = max(1, (float) $points->max('value'));
    $barColours = ['#FF4917', '#FFD23F', '#3DDC97', '#5B8CFF', '#FF8FCF'];
@endphp
@if ($points->isEmpty())
    <p class="text-sm text-navy/60">No chart data yet.</p>
@else
    <div class="nb-chart overflow-x-auto p-3 sm:p-4">
        <div class="relative flex h-48 min-w-[320px] items-end gap-2 border-b-[2.5px] border-l-[2.5px] border-[#111] bg-[repeating-linear-gradient(0deg,transparent_0,transparent_calc(25%-1px),rgba(17,17,17,0.12)_calc(25%-1px),rgba(17,17,17,0.12)_25%)] px-2 pt-7 sm:gap-3">
            @foreach ($points as $point)
                @php $height = max(4, (float) $point['value'] / $max * 100); @endphp
                <div class="flex h-full min-w-0 flex-1 flex-col items-center justify-end" title="{{ $point['label'] }}: {{ $point['display'] }}">
                    <span class="mb-1.5 border-2 border-[#111] bg-white px-1.5 text-[11px] font-extrabold tabular-nums text-[#111]">{{ $point['display'] }}</span>
                    <div class="w-full border-[2.5px] border-b-0 border-[#111] shadow-[3px_0_0_0_#111]" style="height: {{ $height }}%; background-color: {{ $barColours[$loop->index % count($barColours)] }}"></div>
                </div>
            @endforeach
        </div>
        <div class="flex min-w-[320px] gap-2 px-2 pt-2 sm:gap-3">
            @foreach ($points as $point)
                <span class="min-w-0 flex-1 truncate text-center text-[11px] font-bold text-[#111]">{{ $point['label'] }}</span>
            @endforeach
        </div>
    </div>
@endif
