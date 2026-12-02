@php
    $company = app(\App\Support\SiteSettings::class)->companyLines();
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $heading }}</title>
</head>
<body style="margin:0;padding:0;background:#f4f6f8;font-family:Arial,Helvetica,sans-serif;color:#152029;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f4f6f8;">
        <tr>
            <td align="center" style="padding:32px 16px;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;">
                    <tr>
                        <td style="background:#152029;border-radius:16px 16px 0 0;padding:22px 32px;">
                            <p style="margin:0;font-size:22px;font-weight:800;letter-spacing:-0.03em;color:#ffffff;">Backlink<span style="color:#ff4917;">Pro</span></p>
                        </td>
                    </tr>
                    <tr>
                        <td style="background:#ffffff;padding:32px;">
                            <p style="margin:0;font-size:12px;font-weight:700;letter-spacing:0.08em;text-transform:uppercase;color:#ff4917;">{{ $eyebrow }}</p>
                            <h1 style="margin:10px 0 0;font-size:24px;line-height:1.3;font-weight:700;">{{ $heading }}</h1>
                            <p style="margin:18px 0 0;font-size:16px;line-height:1.6;color:#24303a;">Hello {{ $name }},</p>
                            <p style="margin:10px 0 0;font-size:16px;line-height:1.6;color:#4a5560;">{{ $intro }}</p>
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-top:24px;border-collapse:collapse;">
                                @foreach ($rows as $label => $value)
                                    <tr>
                                        <td style="padding:12px 0;border-top:1px solid #e6e8eb;font-size:13px;color:#6b7280;">{{ $label }}</td>
                                        <td style="padding:12px 0;border-top:1px solid #e6e8eb;font-size:15px;font-weight:700;text-align:right;">{{ $value }}</td>
                                    </tr>
                                @endforeach
                            </table>
                            @if (! empty($code))
                                <p style="margin:28px 0 0;font-size:36px;font-weight:700;letter-spacing:8px;text-align:center;">{{ $code }}</p>
                            @endif
                            @if (! empty($actionUrl))
                                <table role="presentation" cellpadding="0" cellspacing="0" style="margin-top:28px;">
                                    <tr>
                                        <td style="border-radius:8px;background:#ff4917;">
                                            <a href="{{ $actionUrl }}" style="display:inline-block;padding:14px 22px;font-size:15px;font-weight:700;color:#ffffff;text-decoration:none;">{{ $actionLabel }}</a>
                                        </td>
                                    </tr>
                                </table>
                            @endif
                            <p style="margin:28px 0 0;font-size:14px;line-height:1.6;color:#4a5560;">The BacklinkPro team</p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:18px 8px 0;text-align:center;">
                            <p style="margin:0;font-size:12px;line-height:1.6;color:#6b7280;">{{ $company['name'] }}@if ($company['postal'] !== '') · {{ $company['postal'] }}@endif</p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
