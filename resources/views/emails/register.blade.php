@php
    $appName = config('app.name');
    $brandName = ($appName && $appName !== 'Laravel') ? $appName : 'AI Powered E-commerce';
    $homeUrl = url('/');
    $loginUrl = \Illuminate\Support\Facades\Route::has('login') ? route('login') : $homeUrl;
    $joinedDate = ($user->created_at ?? now())->format('F j, Y');
@endphp
<!DOCTYPE html>
<html lang="en" xmlns="http://www.w3.org/1999/xhtml" xmlns:v="urn:schemas-microsoft-com:vml" xmlns:o="urn:schemas-microsoft-com:office:office">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="x-apple-disable-message-reformatting" />
    <title>Welcome to {{ $brandName }}</title>
    <!--[if mso]>
    <noscript>
        <xml>
            <o:OfficeDocumentSettings>
                <o:PixelsPerInch>96</o:PixelsPerInch>
            </o:OfficeDocumentSettings>
        </xml>
    </noscript>
    <![endif]-->
    <style>
        html, body {
            margin: 0 !important;
            padding: 0 !important;
            width: 100% !important;
            height: 100% !important;
            background-color: #f1f5f9;
        }
        * {
            -ms-text-size-adjust: 100%;
            -webkit-text-size-adjust: 100%;
        }
        table, td {
            mso-table-lspace: 0pt !important;
            mso-table-rspace: 0pt !important;
        }
        table {
            border-spacing: 0 !important;
            border-collapse: collapse !important;
            table-layout: fixed !important;
            margin: 0 auto !important;
        }
        a {
            text-decoration: none;
        }
        @media only screen and (max-width: 620px) {
            .email-container {
                width: 100% !important;
                max-width: 100% !important;
            }
            .mobile-pad {
                padding-left: 24px !important;
                padding-right: 24px !important;
            }
            .mobile-outer-pad {
                padding: 16px 12px !important;
            }
            .hero-title {
                font-size: 24px !important;
                line-height: 32px !important;
            }
            .summary-label,
            .summary-value {
                display: block !important;
                width: 100% !important;
                text-align: left !important;
            }
            .summary-value {
                padding-top: 2px !important;
                padding-bottom: 10px !important;
            }
        }
    </style>
</head>
<body style="margin: 0; padding: 0; background-color: #f1f5f9; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color: #334155;">
    <!-- Preheader text (hidden in email body, visible in inbox preview) -->
    <div style="display: none; font-size: 1px; line-height: 1px; max-height: 0px; max-width: 0px; opacity: 0; overflow: hidden; mso-hide: all;">
        Welcome {{ $user->name }}! Your {{ $brandName }} account has been created successfully.
    </div>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: #f1f5f9;">
        <tr>
            <td align="center" class="mobile-outer-pad" style="padding: 40px 16px;">
                <!-- Main Container -->
                <table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" class="email-container" style="width: 600px; max-width: 600px; background-color: #ffffff; border: 1px solid #e2e8f0; border-radius: 14px; overflow: hidden; box-shadow: 0 4px 20px rgba(15, 23, 42, 0.06);">

                    <!-- Branded Header -->
                    <tr>
                        <td align="center" style="background-color: #0369a1; background-image: linear-gradient(135deg, #075985 0%, #0369a1 55%, #0284c7 100%); padding: 36px 40px 32px 40px;" class="mobile-pad">
                            <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin: 0 auto 16px auto;">
                                <tr>
                                    <td align="center" style="background-color: rgba(255, 255, 255, 0.14); border: 1px solid rgba(255, 255, 255, 0.28); border-radius: 999px; padding: 6px 16px;">
                                        <span style="font-size: 11px; font-weight: 700; letter-spacing: 1.4px; text-transform: uppercase; color: #e0f2fe;">
                                            {{ $brandName }}
                                        </span>
                                    </td>
                                </tr>
                            </table>
                            <h1 class="hero-title" style="margin: 0 0 8px 0; font-size: 28px; line-height: 36px; font-weight: 700; color: #ffffff; letter-spacing: -0.3px;">
                                Welcome aboard, {{ $user->name }}!
                            </h1>
                            <p style="margin: 0; font-size: 15px; line-height: 22px; color: #bae6fd;">
                                Your smart shopping journey starts here.
                            </p>
                        </td>
                    </tr>

                    <!-- Body Content -->
                    <tr>
                        <td class="mobile-pad" style="padding: 36px 40px 28px 40px;">
                            <!-- Status Badge -->
                            <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin: 0 0 22px 0;">
                                <tr>
                                    <td style="background-color: #ecfdf5; border: 1px solid #a7f3d0; border-radius: 999px; padding: 6px 14px;">
                                        <span style="font-size: 12px; font-weight: 600; color: #047857;">
                                            &#10003;&nbsp; Account Created Successfully
                                        </span>
                                    </td>
                                </tr>
                            </table>

                            <p style="margin: 0 0 16px 0; font-size: 15px; line-height: 24px; color: #334155;">
                                Hi <strong style="color: #0f172a;">{{ $user->name }}</strong>,
                            </p>
                            <p style="margin: 0 0 24px 0; font-size: 15px; line-height: 24px; color: #475569;">
                                Thank you for registering with <strong style="color: #0f172a;">{{ $brandName }}</strong>. Your account is now active and ready to use—discover curated products, intelligent recommendations, and seamless checkout tailored to you.
                            </p>

                            <!-- Account Summary Card -->
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; margin-bottom: 26px;">
                                <tr>
                                    <td style="padding: 18px 22px 12px 22px; border-bottom: 1px solid #e2e8f0;">
                                        <span style="font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.9px; color: #64748b;">
                                            Account Summary
                                        </span>
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding: 14px 22px 18px 22px;">
                                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                                            <tr>
                                                <td class="summary-label" width="38%" style="padding: 6px 0; font-size: 13px; color: #64748b;">Full Name</td>
                                                <td class="summary-value" width="62%" align="right" style="padding: 6px 0; font-size: 13px; font-weight: 600; color: #0f172a;">{{ $user->name }}</td>
                                            </tr>
                                            <tr>
                                                <td class="summary-label" width="38%" style="padding: 6px 0; font-size: 13px; color: #64748b;">Email Address</td>
                                                <td class="summary-value" width="62%" align="right" style="padding: 6px 0; font-size: 13px; font-weight: 600; color: #0369a1;">{{ $user->email }}</td>
                                            </tr>
                                            @if(!empty($user->phone))
                                            <tr>
                                                <td class="summary-label" width="38%" style="padding: 6px 0; font-size: 13px; color: #64748b;">Mobile Number</td>
                                                <td class="summary-value" width="62%" align="right" style="padding: 6px 0; font-size: 13px; font-weight: 600; color: #0f172a;">{{ $user->phone }}</td>
                                            </tr>
                                            @endif
                                            <tr>
                                                <td class="summary-label" width="38%" style="padding: 6px 0; font-size: 13px; color: #64748b;">Member Since</td>
                                                <td class="summary-value" width="62%" align="right" style="padding: 6px 0; font-size: 13px; font-weight: 600; color: #0f172a;">{{ $joinedDate }}</td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>

                            <!-- Feature Highlights -->
                            <p style="margin: 0 0 14px 0; font-size: 13px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.8px; color: #64748b;">
                                What's waiting for you
                            </p>
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-bottom: 28px;">
                                <tr>
                                    <td width="34" valign="top" style="padding: 6px 0;">
                                        <div style="width: 24px; height: 24px; border-radius: 6px; background-color: #e0f2fe; color: #0369a1; font-size: 13px; font-weight: 700; text-align: center; line-height: 24px;">1</div>
                                    </td>
                                    <td valign="top" style="padding: 6px 0 10px 8px;">
                                        <div style="font-size: 14px; font-weight: 600; color: #0f172a; margin-bottom: 2px;">Smart AI Recommendations</div>
                                        <div style="font-size: 13px; line-height: 20px; color: #64748b;">Find products matched to your style and preferences faster.</div>
                                    </td>
                                </tr>
                                <tr>
                                    <td width="34" valign="top" style="padding: 6px 0;">
                                        <div style="width: 24px; height: 24px; border-radius: 6px; background-color: #e0f2fe; color: #0369a1; font-size: 13px; font-weight: 700; text-align: center; line-height: 24px;">2</div>
                                    </td>
                                    <td valign="top" style="padding: 6px 0 10px 8px;">
                                        <div style="font-size: 14px; font-weight: 600; color: #0f172a; margin-bottom: 2px;">Wishlist &amp; Saved Cart</div>
                                        <div style="font-size: 13px; line-height: 20px; color: #64748b;">Keep track of your favorite items across sessions.</div>
                                    </td>
                                </tr>
                                <tr>
                                    <td width="34" valign="top" style="padding: 6px 0;">
                                        <div style="width: 24px; height: 24px; border-radius: 6px; background-color: #e0f2fe; color: #0369a1; font-size: 13px; font-weight: 700; text-align: center; line-height: 24px;">3</div>
                                    </td>
                                    <td valign="top" style="padding: 6px 0 0 8px;">
                                        <div style="font-size: 14px; font-weight: 600; color: #0f172a; margin-bottom: 2px;">Fast, Secure Checkout</div>
                                        <div style="font-size: 13px; line-height: 20px; color: #64748b;">Enjoy streamlined ordering and real-time order updates.</div>
                                    </td>
                                </tr>
                            </table>

                            <!-- Primary CTA -->
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-bottom: 24px;">
                                <tr>
                                    <td align="center">
                                        <table role="presentation" cellpadding="0" cellspacing="0" border="0">
                                            <tr>
                                                <td align="center" style="border-radius: 8px; background-color: #0369a1;">
                                                    <a href="{{ $homeUrl }}" target="_blank" style="display: inline-block; padding: 14px 32px; font-size: 15px; font-weight: 600; color: #ffffff; background-color: #0369a1; border-radius: 8px;">
                                                        Explore Store &rarr;
                                                    </a>
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>

                            @if($loginUrl !== $homeUrl)
                            <p style="margin: 0 0 20px 0; text-align: center; font-size: 13px; color: #64748b;">
                                Ready to sign in? <a href="{{ $loginUrl }}" style="color: #0369a1; font-weight: 600;">Go to Sign In</a>
                            </p>
                            @endif

                            <!-- Divider -->
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin: 8px 0 18px 0;">
                                <tr>
                                    <td style="border-top: 1px solid #e2e8f0; font-size: 1px; line-height: 1px;">&nbsp;</td>
                                </tr>
                            </table>

                            <!-- Security Notice -->
                            <p style="margin: 0; font-size: 12px; line-height: 19px; color: #94a3b8;">
                                If you didn't create an account on {{ $brandName }}, you can safely ignore this email. Need help? Just reply to this message and our support team will assist you.
                            </p>
                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td align="center" class="mobile-pad" style="background-color: #f8fafc; border-top: 1px solid #e2e8f0; padding: 22px 40px;">
                            <p style="margin: 0 0 6px 0; font-size: 12px; font-weight: 600; color: #475569;">
                                {{ $brandName }}
                            </p>
                            <p style="margin: 0; font-size: 11px; line-height: 18px; color: #94a3b8;">
                                &copy; {{ date('Y') }} {{ $brandName }}. All rights reserved.
                            </p>
                        </td>
                    </tr>

                </table>
                <!-- End Main Container -->
            </td>
        </tr>
    </table>
</body>
</html>
