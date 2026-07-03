<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $subject ?? config('rimborsi.brand.nome') }}</title>
</head>
<body style="margin:0; padding:0; background-color:#f2f4f3; font-family:Helvetica,Arial,sans-serif; color:#1f2937;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f2f4f3; padding:24px 0;">
        <tr>
            <td align="center">
                <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="background-color:#ffffff; border-radius:8px; overflow:hidden;">
                    <tr>
                        <td style="background-color:#1b4332; padding:20px 32px;" align="left">
                            @if (config('rimborsi.brand.logo_url'))
                                <img src="{{ config('rimborsi.brand.logo_url') }}" alt="{{ config('rimborsi.brand.nome') }}" style="height:40px;">
                            @else
                                <span style="font-size:20px; font-weight:bold; color:#ffffff;">{{ config('rimborsi.brand.nome') }}</span>
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:32px;">
                            {{ $slot }}
                        </td>
                    </tr>
                    <tr>
                        <td style="background-color:#f2f4f3; padding:20px 32px; font-size:12px; color:#6b7280;" align="left">
                            <p style="margin:0 0 4px;">{{ config('rimborsi.brand.nome') }}</p>
                            @if (config('rimborsi.brand.indirizzo'))
                                <p style="margin:0 0 4px;">{{ config('rimborsi.brand.indirizzo') }}</p>
                            @endif
                            <p style="margin:0;">
                                @if (config('rimborsi.brand.email'))
                                    {{ config('rimborsi.brand.email') }}
                                @endif
                                @if (config('rimborsi.brand.telefono'))
                                    &middot; {{ config('rimborsi.brand.telefono') }}
                                @endif
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
