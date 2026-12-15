<!DOCTYPE html>
<html lang="{{ $language }}" dir="{{ $language === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
</head>
<body style="margin:0;background:#f4f4f5;font-family:Tahoma,Arial,sans-serif;color:#18181b">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
        <tr>
            <td align="center" style="padding:24px 12px">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;border-radius:12px" dir="{{ $language === 'ar' ? 'rtl' : 'ltr' }}">
                    <tr>
                        <td style="padding:20px 24px;background:#09090b;color:#ffffff;border-radius:12px 12px 0 0;font-size:18px;font-weight:bold">
                            {{ config('app.name') }}
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:24px;font-size:15px;line-height:1.9;text-align:{{ $language === 'ar' ? 'right' : 'left' }}">
                            <p style="margin:0;white-space:pre-line">{{ $body }}</p>
                            @if ($signIn)
                            <p style="margin:24px 0 0">
                                <a href="{{ route('login') }}" style="display:inline-block;background:#09090b;color:#ffffff;text-decoration:none;padding:10px 24px;border-radius:8px">
                                    {{ __('emails.sign_in', [], $language) }}
                                </a>
                            </p>
                            @endif
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
