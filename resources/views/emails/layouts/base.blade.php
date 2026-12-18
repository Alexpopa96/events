{{--
    Shared EventsHub email layout. Every email extends this view and fills the
    "content" section; the optional view data below drives the chrome:

      $subject    <title> and default preheader
      $preheader  hidden inbox-preview text
      $badge      small pill above the content
      $tone       success (default) | info | danger — colours the badge and accent bar
--}}
@php
    $tone = $tone ?? 'success';
    $palette = [
        'success' => ['bg' => '#EEE8FF', 'fg' => '#5A18D6'],
        'info' => ['bg' => '#EAF1FD', 'fg' => '#1563D6'],
        'danger' => ['bg' => '#FFF1F2', 'fg' => '#BE123C'],
    ][$tone] ?? ['bg' => '#EEE8FF', 'fg' => '#5A18D6'];

    $logoSrc = isset($message)
        ? $message->embed(public_path('assets/eventhub-logo.png'))
        : asset('assets/eventhub-logo.png');
    $sans = "-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif";
    $appUrl = rtrim(config('app.url'), '/');
@endphp
<!DOCTYPE html>
<html lang="ro" xmlns="http://www.w3.org/1999/xhtml">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="light">
    <meta name="supported-color-schemes" content="light">
    <title>{{ $subject ?? 'EventsHub' }}</title>
    <style>
        @media only screen and (max-width: 600px) {
            .shell { padding: 0 !important; }
            .card { border-radius: 0 !important; }
            .pad { padding-left: 24px !important; padding-right: 24px !important; }
            .btn, .btn a { width: 100% !important; box-sizing: border-box; }
        }
    </style>
</head>
<body style="margin:0; padding:0; background-color:#F4F4F8; font-family:{!! $sans !!}; -webkit-text-size-adjust:100%; -ms-text-size-adjust:100%;">
<!-- Preheader -->
<div style="display:none; max-height:0; overflow:hidden; opacity:0; color:#F4F4F8; font-size:1px; line-height:1px;">
    {{ $preheader ?? $subject ?? '' }}
    &#8199;&zwnj;&#8199;&zwnj;&#8199;&zwnj;&#8199;&zwnj;&#8199;&zwnj;&#8199;&zwnj;&#8199;&zwnj;&#8199;&zwnj;
</div>

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#F4F4F8;">
    <tr>
        <td class="shell" align="center" style="padding:32px 16px;">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:580px;">
                <tr>
                    <td class="card" style="background-color:#FFFFFF; border-radius:20px;">
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                            <tr>
                                <td class="pad" style="padding:28px 40px 22px 40px; border-bottom:2px solid #5A18D6;">
                                    <a href="{{ $appUrl }}" target="_blank" style="text-decoration:none;">
                                        <img src="{{ $logoSrc }}" alt="EventsHub" width="160" style="display:block; width:160px; height:auto; border:0; outline:none;">
                                    </a>
                                </td>
                            </tr>
                            <tr>
                                <td class="pad" style="padding:32px 40px 36px 40px;">
                                    @isset($badge)
                                        <table role="presentation" cellpadding="0" cellspacing="0" style="margin:0 0 16px 0;">
                                            <tr>
                                                <td style="background-color:{{ $palette['bg'] }}; color:{{ $palette['fg'] }}; font-size:13px; font-weight:600; padding:6px 14px; border-radius:999px;">
                                                    {{ $badge }}
                                                </td>
                                            </tr>
                                        </table>
                                    @endisset

                                    @yield('content')
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>

                <!-- Footer -->
                <tr>
                    <td align="center" style="padding:24px 24px 0 24px;">
                        <p style="margin:0 0 4px 0; font-size:12px; line-height:1.6; color:#8A8FA8;">
                            &copy; {{ date('Y') }} <a href="{{ $appUrl }}" target="_blank" style="color:#8A8FA8; text-decoration:none;">EventsHub</a> &mdash; platforma pentru servicii de evenimente
                        </p>
                        <p style="margin:0; font-size:12px; line-height:1.6; color:#8A8FA8;">
                            Ai primit acest email deoarece este asociat unui cont EventsHub.
                        </p>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
