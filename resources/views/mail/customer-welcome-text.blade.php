@php
    $company = app(\App\Support\SiteSettings::class)->companyLines();
@endphp
LinksBee
{{ $heading }}

Hello {{ $name }},

{{ $intro }}

@foreach ($rows as $label => $value)
{{ $label }}: {{ $value }}
@endforeach

{{ $actionLabel }}: {{ $dashboardUrl }}

The LinksBee team
{{ $company['name'] }}
@if ($company['postal'] !== '')
{{ $company['postal'] }}
@endif
