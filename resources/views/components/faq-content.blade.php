{{-- Plain semantic FAQ markup. Server-rendered so crawlers and AI search engines see every answer without JavaScript. --}}
<section id="faq" aria-labelledby="faq-heading">
    @if ($asPage)
        <h1 id="faq-heading">Frequently Asked Questions</h1>
    @else
        <h2 id="faq-heading">Frequently Asked Questions</h2>
    @endif
    @foreach ($faqs as $faq)
        <article id="{{ $faq['id'] }}">
            @if ($asPage)
                <h2>{{ $faq['question'] }}</h2>
            @else
                <h3>{{ $faq['question'] }}</h3>
            @endif
            <p>{{ $faq['answer'] }}</p>
            @if (! empty($faq['links']))
                <p>Related services:
                    @foreach ($faq['links'] as $link)
                        <a href="{{ $link['href'] }}">{{ $link['label'] }}</a>@if (! $loop->last), @endif
                    @endforeach
                </p>
            @endif
        </article>
    @endforeach
</section>
