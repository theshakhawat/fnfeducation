{{-- Email clients ignore stylesheets and flexbox, so this uses tables and inline styles. --}}
@php
    $font = "font-family:'Instrument Sans','Segoe UI',Helvetica,Arial,sans-serif;";
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <meta name="supported-color-schemes" content="light">
    <title>{{ $subject }}</title>
    <style>
        @media only screen and (max-width: 600px) {
            .outer { padding: 0 !important; }
            .card { border-radius: 0 !important; }
            .pad { padding-left: 20px !important; padding-right: 20px !important; }
            .label { width: 36% !important; }
        }
    </style>
</head>
<body style="margin:0;padding:0;background-color:#f5f6f9;-webkit-text-size-adjust:100%;">
    {{-- Preview text in the inbox list --}}
    <div style="display:none;max-height:0;overflow:hidden;opacity:0;">{{ $introLines[0] ?? '' }}</div>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#f5f6f9" style="background-color:#f5f6f9;">
        <tr>
            <td class="outer" align="center" style="padding:32px 12px;">
                <table role="presentation" class="card" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#ffffff" style="max-width:600px;background-color:#ffffff;border-radius:14px;overflow:hidden;">
                    <tr>
                        <td class="pad" bgcolor="#09111f" style="background-color:#09111f;border-bottom:4px solid #e01b2c;padding:22px 32px;">
                            <table role="presentation" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                    @if ($logoPath)
                                        <td bgcolor="#ffffff" style="background-color:#ffffff;border-radius:10px;padding:5px;">
                                            {{-- Embedded, so it shows even where remote images are blocked --}}
                                            <img src="{{ isset($message) ? $message->embed($logoPath) : $logoUrl }}" height="40" alt="{{ $siteName }}" style="display:block;height:40px;width:auto;max-width:190px;border:0;">
                                        </td>
                                    @endif
                                    @if ($showName || ! $logoPath)
                                        <td style="{{ $font }}{{ $logoPath ? 'padding-left:12px;' : '' }}">
                                            <div style="font-size:18px;line-height:24px;font-weight:700;color:#ffffff;">{{ $siteName }}</div>
                                            @if ($siteTagline)
                                                <div style="font-size:12px;line-height:18px;color:#ff9fa6;">{{ $siteTagline }}</div>
                                            @endif
                                        </td>
                                    @endif
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <tr>
                        <td class="pad" style="{{ $font }}padding:32px 32px 8px;color:#2a3e62;font-size:15px;line-height:24px;">
                            @if ($badge)
                                <div style="margin:0 0 12px;">
                                    <span style="display:inline-block;background-color:#fff1f2;color:#bc1323;border-radius:20px;padding:4px 12px;font-size:12px;line-height:18px;font-weight:700;">{{ $badge }}</span>
                                </div>
                            @endif
                            @if ($greeting)
                                <h1 style="margin:0 0 12px;font-size:22px;line-height:30px;font-weight:700;color:#111d33;">{{ $greeting }}</h1>
                            @endif
                            @foreach ($introLines as $line)
                                <p style="margin:0 0 14px;">{{ $line }}</p>
                            @endforeach
                        </td>
                    </tr>

                    @foreach ($tables as $table)
                        <tr>
                            <td class="pad" style="{{ $font }}padding:8px 32px 16px;">
                                <h2 style="margin:0 0 8px;font-size:14px;line-height:20px;font-weight:700;color:#111d33;">{{ $table['title'] }}</h2>
                                <table width="100%" cellpadding="0" cellspacing="0" border="0" style="border:1px solid #e3e9f3;border-radius:10px;border-collapse:separate;overflow:hidden;">
                                    @foreach ($table['rows'] as $label => $value)
                                        @php($line = $loop->last ? '' : 'border-bottom:1px solid #e3e9f3;')
                                        <tr>
                                            <th class="label" scope="row" align="left" valign="top" width="32%" bgcolor="#f2f5fa" style="{{ $font }}{{ $line }}width:32%;background-color:#f2f5fa;padding:11px 14px;font-size:13px;line-height:20px;font-weight:600;color:#456293;text-align:left;">{{ $label }}</th>
                                            <td valign="top" style="{{ $font }}{{ $line }}padding:11px 14px;font-size:14px;line-height:20px;font-weight:600;color:#111d33;word-break:break-word;">
                                                @if ($value['url'])
                                                    <a href="{{ $value['url'] }}" style="color:#bc1323;text-decoration:underline;">{{ $value['text'] }}</a>
                                                @else
                                                    {{ $value['text'] }}
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </table>
                            </td>
                        </tr>
                    @endforeach

                    @if ($quote)
                        <tr>
                            <td class="pad" style="{{ $font }}padding:8px 32px 16px;">
                                <h2 style="margin:0 0 8px;font-size:14px;line-height:20px;font-weight:700;color:#111d33;">{{ $quote['title'] }}</h2>
                                <div style="background-color:#f2f5fa;border-radius:10px;padding:16px 18px;font-size:15px;line-height:24px;color:#1c2b47;word-break:break-word;">{!! nl2br(e($quote['text'])) !!}</div>
                            </td>
                        </tr>
                    @endif

                    @isset($actionText)
                        <tr>
                            <td class="pad" style="{{ $font }}padding:12px 32px 20px;">
                                <table role="presentation" cellpadding="0" cellspacing="0" border="0">
                                    <tr>
                                        <td bgcolor="#e01b2c" style="background-color:#e01b2c;border-radius:24px;">
                                            <a href="{{ $actionUrl }}" style="{{ $font }}display:inline-block;padding:12px 28px;font-size:15px;line-height:22px;font-weight:700;color:#ffffff;text-decoration:none;">{{ $actionText }}</a>
                                        </td>
                                    </tr>
                                </table>
                                <p style="margin:14px 0 0;font-size:12px;line-height:18px;color:#456293;word-break:break-all;">Button not working? Open this link: <a href="{{ $actionUrl }}" style="color:#456293;">{{ $displayableActionUrl }}</a></p>
                            </td>
                        </tr>
                    @endisset

                    @if ($outroLines || $salutation)
                        <tr>
                            <td class="pad" style="{{ $font }}padding:4px 32px 12px;color:#2a3e62;font-size:15px;line-height:24px;">
                                @foreach ($outroLines as $line)
                                    <p style="margin:0 0 14px;">{{ $line }}</p>
                                @endforeach
                                @if ($salutation)
                                    <p style="margin:0 0 14px;">{!! nl2br(e($salutation)) !!}</p>
                                @endif
                            </td>
                        </tr>
                    @endif

                    <tr>
                        <td class="pad" style="{{ $font }}border-top:1px solid #e3e9f3;padding:20px 32px 24px;font-size:12px;line-height:20px;color:#456293;">
                            <strong style="color:#111d33;">{{ $siteName }}</strong><br>
                            {{ $contact['address'] }}<br>
                            {{ $contact['phone'] }} &nbsp;·&nbsp; <a href="mailto:{{ $contact['email'] }}" style="color:#456293;">{{ $contact['email'] }}</a>
                            @if ($contact['office_hours'])
                                <br>{{ $contact['office_hours'] }}
                            @endif
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
