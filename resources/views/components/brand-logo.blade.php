@props([
    'href',
    'compact' => false,
    'onDark' => false,
])

<a
    href="{{ $href }}"
    {{ $attributes->class('flex min-w-0 items-center overflow-hidden rounded-lg focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-[#FF4917]') }}
    aria-label="BacklinkPro"
>
    <img
        src="{{ asset($onDark ? 'images/brand/backlinkpro-logo-on-dark.png' : 'images/brand/backlinkpro-logo.png') }}"
        alt="BacklinkPro"
        @if ($compact)
            width="36"
            height="36"
        @else
            width="165"
            height="36"
        @endif
        @class([
            'block min-w-0 object-left',
            'h-9 w-9 object-cover' => $compact,
            'h-8 w-auto max-w-[11.5rem] object-contain sm:h-9' => ! $compact,
        ])
    >
</a>
