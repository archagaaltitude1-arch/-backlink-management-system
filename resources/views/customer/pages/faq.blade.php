<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ \App\Support\FaqContent::TITLE }}</title>
    <meta name="description" content="{{ \App\Support\FaqContent::DESCRIPTION }}">
    <meta name="robots" content="index, follow">
    <link rel="canonical" href="{{ url('/faq') }}">
    <script type="application/ld+json">{!! json_encode(\App\Support\FaqContent::schema(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
</head>
<body>
<main>
    @include('components.faq-content', ['faqs' => $faqs, 'asPage' => true])
</main>
</body>
</html>
