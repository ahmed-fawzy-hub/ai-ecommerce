@php
    $appName = config('app.name');
    $brandName = ($appName && $appName !== 'Laravel') ? $appName : 'AI Powered E-commerce';
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset your password</title>
</head>
<body style="margin:0;padding:0;background:#f3f4f6;font-family:Arial,Helvetica,sans-serif;color:#374151;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f4f6;padding:24px 0;">
        <tr>
            <td align="center">
                <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#ffffff;border-radius:8px;overflow:hidden;">
                    <tr>
                        <td style="background:#075985;color:#ffffff;padding:24px;text-align:center;">
                            <h1 style="margin:0;font-size:22px;">{{ $brandName }}</h1>
                            <p style="margin:8px 0 0;font-size:14px;">Password reset request</p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:28px 24px;">
                            <p style="margin:0 0 12px;">Hi {{ $user->name }},</p>
                            <p style="margin:0 0 24px;line-height:1.6;">We received a request to reset the password of your account. Click the button below to choose a new password.</p>
                            <p style="text-align:center;margin:0 0 24px;">
                                <a href="{{ $resetUrl }}" style="display:inline-block;background:#075985;color:#ffffff;text-decoration:none;padding:12px 28px;border-radius:6px;font-weight:bold;">Reset Password</a>
                            </p>
                            <p style="margin:0 0 12px;font-size:14px;color:#6b7280;">This link expires in {{ $expireMinutes }} minutes.</p>
                            <p style="margin:0 0 20px;font-size:14px;color:#6b7280;">If you did not ask for this, you can ignore this email. Your password will not change.</p>
                            <p style="margin:0;font-size:12px;color:#9ca3af;word-break:break-all;">If the button does not work, copy this link into your browser:<br>{{ $resetUrl }}</p>
                        </td>
                    </tr>
                    <tr>
                        <td style="background:#f9fafb;padding:16px;text-align:center;font-size:12px;color:#6b7280;">
                            &copy; {{ date('Y') }} {{ $brandName }}
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
