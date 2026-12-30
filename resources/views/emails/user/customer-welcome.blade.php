<!DOCTYPE html>
<html lang="en" xmlns="http://www.w3.org/1999/xhtml">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="x-apple-disable-message-reformatting">
    <title>Welcome to {{ $company->name ?? config('app.company', config('app.name')) }}</title>
    <!--[if mso]><style>table{border-collapse:collapse;}td{font-family:Arial,Helvetica,sans-serif;}</style><![endif]-->
    <style>
        @media only screen and (max-width: 620px) {
            .email-shell { width: 100% !important; }
            .email-body { padding: 30px 22px !important; }
            .email-header { padding: 30px 22px !important; }
            .detail-label { display: block !important; width: 100% !important; padding-bottom: 4px !important; }
            .detail-value { display: block !important; width: 100% !important; padding-top: 4px !important; }
        }
    </style>
</head>
@php($brandName = $company->name ?? config('app.company', config('app.name')))
<body style="margin:0;padding:0;background-color:#f4f7fb;font-family:Arial,Helvetica,sans-serif;color:#1f2937;">
    <div style="display:none;font-size:1px;line-height:1px;max-height:0;max-width:0;opacity:0;overflow:hidden;">
        Thank you for choosing {{ $brandName }}. Your dedicated account team is ready to help.
    </div>
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#f4f7fb">
        <tr>
            <td align="center" style="padding:32px 12px;">
                <table role="presentation" class="email-shell" width="600" cellpadding="0" cellspacing="0" border="0" style="width:600px;max-width:600px;background-color:#ffffff;border:1px solid #e5e7eb;border-radius:10px;overflow:hidden;">
                    <tr>
                        <td class="email-header" align="center" bgcolor="#0F4C81" style="padding:34px 32px;background-color:#0F4C81;">
                            <img src="{{ asset('company-branding/logo-white.webp') }}" width="180" alt="{{ $brandName }}" style="display:block;width:180px;max-width:100%;height:auto;border:0;margin:0 auto 20px;">
                            <h1 style="margin:0;color:#ffffff;font-size:26px;line-height:34px;font-weight:700;">Welcome to {{ $brandName }}</h1>
                            <p style="margin:10px 0 0;color:#dbeafe;font-size:16px;line-height:24px;">We’re pleased to support your business.</p>
                        </td>
                    </tr>
                    <tr>
                        <td class="email-body" style="padding:38px 40px;">
                            <p style="margin:0 0 20px;font-size:18px;line-height:28px;color:#111827;">Hello {{ $user->name }},</p>
                            <p style="margin:0 0 24px;font-size:16px;line-height:27px;color:#4b5563;">
                                Thank you for choosing <strong style="color:#1f2937;">{{ $brandName }}</strong> as your payment processing partner. We appreciate your trust and look forward to providing reliable, secure, and responsive service for your business.
                            </p>

                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border:1px solid #e5e7eb;background-color:#f8fafc;margin:0 0 28px;">
                                <tr>
                                    <td style="padding:18px 20px 8px;font-size:15px;font-weight:700;color:#0F4C81;">Your customer information</td>
                                </tr>
                                <tr>
                                    <td style="padding:0 20px 18px;">
                                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                                            <tr>
                                                <td class="detail-label" width="90" style="padding:6px 0;font-size:14px;line-height:22px;color:#6b7280;">Name</td>
                                                <td class="detail-value" style="padding:6px 0;font-size:14px;line-height:22px;color:#111827;font-weight:600;">{{ $user->name }}</td>
                                            </tr>
                                            @if(!empty($user->email))
                                            <tr>
                                                <td class="detail-label" width="90" style="padding:6px 0;font-size:14px;line-height:22px;color:#6b7280;">Email</td>
                                                <td class="detail-value" style="padding:6px 0;font-size:14px;line-height:22px;color:#111827;word-break:break-word;">{{ $user->email }}</td>
                                            </tr>
                                            @endif
                                            @if(!empty($user->phone))
                                            <tr>
                                                <td class="detail-label" width="90" style="padding:6px 0;font-size:14px;line-height:22px;color:#6b7280;">Phone</td>
                                                <td class="detail-value" style="padding:6px 0;font-size:14px;line-height:22px;color:#111827;">{{ $user->phone }}</td>
                                            </tr>
                                            @endif
                                        </table>
                                    </td>
                                </tr>
                            </table>

                            <h2 style="margin:0 0 12px;font-size:18px;line-height:26px;color:#111827;">What happens next</h2>
                            <p style="margin:0 0 12px;font-size:16px;line-height:27px;color:#4b5563;">
                                Your dedicated Key Account Manager will be your primary point of contact. They can assist with your payment processing setup, account questions, funding and settlement inquiries, and ongoing service needs.
                            </p>
                            <p style="margin:0 0 28px;font-size:16px;line-height:27px;color:#4b5563;">
                                Your customer portal access details are provided separately. If you have any questions, contact your Key Account Manager or reply to this email.
                            </p>

                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border-left:4px solid #2563EB;background-color:#eef6ff;margin:0 0 30px;">
                                <tr>
                                    <td style="padding:16px 18px;font-size:14px;line-height:23px;color:#374151;">
                                        <strong style="color:#0F4C81;">We’re here to help.</strong><br>
                                        @if(!empty($company?->email))
                                            Email: <a href="mailto:{{ $company->email }}" style="color:#2563EB;text-decoration:none;">{{ $company->email }}</a><br>
                                        @endif
                                        @if(!empty($company?->phone))
                                            Phone: <span style="color:#111827;">{{ $company->phone }}</span><br>
                                        @endif
                                        You can also reply directly to this message for assistance.
                                    </td>
                                </tr>
                            </table>

                            <p style="margin:0;font-size:16px;line-height:27px;color:#111827;">
                                Warm regards,<br>
                                <strong>The {{ $brandName }} Team</strong>
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td align="center" bgcolor="#f8fafc" style="padding:22px 28px;border-top:1px solid #e5e7eb;">
                            <p style="margin:0;color:#6b7280;font-size:12px;line-height:20px;">
                                © {{ date('Y') }} {{ $brandName }}. All rights reserved.<br>
                                You’re receiving this email because a customer account was created for you.
                            </p>
                            @if($user->is_subscribed == 1 && !empty($user->unsubscribe_token))
                                <p style="margin:10px 0 0;font-size:12px;line-height:20px;">
                                    <a href="{{ route('unsubscribe', ['unsubscribe_token' => $user->unsubscribe_token]) }}" style="color:#2563EB;text-decoration:none;">Unsubscribe</a>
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
