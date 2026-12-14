@php
    $company = app(\App\Support\SiteSettings::class)->companyLines();
@endphp
BacklinkPro
{{ $heading }}

Hello {{ $name }},

{{ $intro }}

@foreach ($rows as $label => $value)
{{ $label }}: {{ $value }}
@endforeach
@if (! empty($code))

{{ $code }}
@endif
@if (! empty($actionUrl))

{{ $actionLabel }}: {{ $actionUrl }}
@endif

The BacklinkPro team
{{ $company['name'] }}
@if ($company['postal'] !== '')
{{ $company['postal'] }}
@endif
