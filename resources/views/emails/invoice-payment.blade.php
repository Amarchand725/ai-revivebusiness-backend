<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>Invoice #{{ $data['id'] }}</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('company-branding/favicon.ico') }}">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
</head>

<body style="margin:0;padding:0;background-color:#f2f3f5;font-family:'Inter',Helvetica,Arial,sans-serif;">

    @php
        $brand = $data['brand'] ?? null;
        $brandName = $brand->name ?? ($brand->url ?? '-');
        $brandUrl = $brand->url ?? '';
        $descriptor = $data['payment_account']->description ?? 'N/A';
        $currency = $data['currency'] ?? '$';
        $amount = number_format((float) ($data['amount'] ?? 0), 2);
        $invoiceDate = \Carbon\Carbon::now()->format('M d, Y');
    @endphp

    <table width="100%" cellpadding="0" cellspacing="0" border="0"
        style="background-color:#f2f3f5;padding:40px 0;">
        <tr>
            <td align="center">

                <!-- ░░░ OUTER CARD ░░░ -->
                <table width="600" cellpadding="0" cellspacing="0" border="0"
                    style="background:#ffffff;border-radius:16px;overflow:hidden;
                          box-shadow:0 2px 16px rgba(0,0,0,0.08);border:1px solid #e5e7eb;">

                    <!-- ══════════ TOP SECTION: Logo + INVOICE heading ══════════ -->
                    <tr>
                        <td style="padding:36px 40px 20px;">
                            <table width="100%" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                    <!-- Logo / Brand -->
                                    <td width="55%" style="vertical-align:middle;">
                                        <img src="{{ asset('company-branding/logo.png') }}"
                                            alt="{{ config('app.name') }}"
                                            width="180"
                                            style="display:block;border:0;max-width:180px;">
                                    </td>
                                    <!-- INVOICE label -->
                                    <td width="45%" style="vertical-align:middle;text-align:right;">
                                        <p
                                            style="margin:0;font-size:34px;font-weight:800;color:#111827;letter-spacing:-1px;line-height:1;">
                                            INVOICE</p>
                                        <p style="margin:6px 0 0 0;font-size:15px;color:#6b7280;font-weight:500;">#
                                            {{ $data['id'] }}</p>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- ══════════ THIN DIVIDER ══════════ -->
                    <tr>
                        <td style="padding:0 40px;">
                            <hr style="border:none;border-top:1px solid #e5e7eb;margin:0;">
                        </td>
                    </tr>

                    <!-- ══════════ ADDRESS BLOCK: From + Bill-to / Dates ══════════ -->
                    <tr>
                        <td style="padding:28px 40px;">
                            <table width="100%" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                    <!-- LEFT: From + Bill To -->
                                    <td width="50%" style="vertical-align:top;">

                                        <!-- BILL TO -->
                                        <p
                                            style="margin:0 0 4px 0;font-size:12px;color:#9ca3af;font-weight:500;text-transform:uppercase;letter-spacing:0.5px;">
                                            Bill to:</p>
                                        <p style="margin:0 0 2px 0;font-size:14px;font-weight:700;color:#111827;">
                                            {{ $data['name'] }}</p>
                                        <p style="margin:0 0 2px 0;font-size:13px;color:#374151;">{{ $data['email'] }}
                                        </p>
                                        <p style="margin:0 0 2px 0;font-size:13px;color:#374151;">
                                            {{ $data['phonenumber'] }}</p>
                                        @if (!empty($data['address']))
                                            <p style="margin:0;font-size:13px;color:#374151;">{{ $data['address'] }}
                                            </p>
                                        @endif
                                    </td>

                                    <!-- RIGHT: Invoice Meta -->
                                    <td width="50%" style="vertical-align:top;">
                                        <table width="100%" cellpadding="0" cellspacing="0" border="0">

                                            <!-- Date -->
                                            <tr>
                                                <td
                                                    style="padding:4px 0;font-size:13px;color:#9ca3af;text-align:right;width:55%;">
                                                    Date:</td>
                                                <td
                                                    style="padding:4px 0 4px 12px;font-size:13px;font-weight:600;color:#111827;text-align:right;">
                                                    {{ $invoiceDate }}</td>
                                            </tr>

                                            <!-- Payment Status -->
                                            <tr>
                                                <td
                                                    style="padding:4px 0;font-size:13px;color:#9ca3af;text-align:right;">
                                                    Payment Status:</td>
                                                <td
                                                    style="padding:4px 0 4px 12px;font-size:13px;font-weight:600;color:#16a34a;text-align:right;">
                                                    Paid</td>
                                            </tr>

                                            <!-- Amount Due -->
                                            <tr>
                                                <td
                                                    style="padding:4px 0;font-size:13px;color:#9ca3af;text-align:right;">
                                                    Amount Paid:</td>
                                                <td
                                                    style="padding:4px 0 4px 12px;font-size:13px;font-weight:600;color:#111827;text-align:right;">
                                                    {{ $currency }}{{ $amount }}</td>
                                            </tr>

                                            <!-- Highlighted balance -->
                                            <tr>
                                                <td colspan="2" style="padding:10px 0 0 0;">
                                                    <table width="100%" cellpadding="0" cellspacing="0" border="0"
                                                        style="background:#f3f4f6;border-radius:8px;">
                                                        <tr>
                                                            <td
                                                                style="padding:12px 14px;font-size:13px;font-weight:700;color:#111827;white-space:nowrap;">
                                                                Amount Paid:</td>
                                                            <td
                                                                style="padding:12px 14px;font-size:15px;font-weight:800;color:#111827;text-align:right;">
                                                                {{ $currency }}{{ $amount }}</td>
                                                        </tr>
                                                    </table>
                                                </td>
                                            </tr>

                                        </table>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- ══════════ ITEMS TABLE ══════════ -->
                    <tr>
                        <td style="padding:0 40px;">

                            <table width="100%" cellpadding="0" cellspacing="0" border="0">

                                <!-- Black rounded header row -->
                                <tr>
                                    <td style="background:#111827;border-radius:8px 0 0 8px;padding:13px 16px;
                                           font-size:13px;font-weight:700;color:#ffffff;"
                                        width="50%">Item</td>
                                    <td style="background:#111827;padding:13px 16px;font-size:13px;font-weight:700;color:#ffffff;text-align:center;"
                                        width="15%">Qty</td>
                                    <td style="background:#111827;padding:13px 16px;font-size:13px;font-weight:700;color:#ffffff;text-align:right;"
                                        width="17%">Rate</td>
                                    <td style="background:#111827;border-radius:0 8px 8px 0;padding:13px 16px;font-size:13px;font-weight:700;color:#ffffff;text-align:right;"
                                        width="18%">Amount</td>
                                </tr>


                                {{-- ── Fallback: description line ── --}}
                                <tr>
                                    <td style="padding:18px 16px;font-size:14px;font-weight:700;color:#111827;">
                                        {{ $data['description'] ?? 'Service Payment' }}
                                    </td>
                                    <td style="padding:18px 16px;font-size:14px;color:#374151;text-align:center;">1
                                    </td>
                                    <td style="padding:18px 16px;font-size:14px;color:#374151;text-align:right;">
                                        {{ $currency }}{{ $amount }}</td>
                                    <td
                                        style="padding:18px 16px;font-size:14px;font-weight:600;color:#111827;text-align:right;">
                                        {{ $currency }}{{ $amount }}</td>
                                </tr>

                                <!-- Spacer -->
                                <tr>
                                    <td colspan="4" style="height:20px;"></td>
                                </tr>

                                <!-- ── Subtotal ── -->
                                <tr>
                                    <td colspan="2"></td>
                                    <td
                                        style="padding:6px 16px 6px 0;font-size:13px;color:#9ca3af;text-align:right;white-space:nowrap;">
                                        Subtotal:</td>
                                    <td
                                        style="padding:6px 16px;font-size:13px;color:#111827;font-weight:500;text-align:right;">
                                        {{ $currency }}{{ $amount }}</td>
                                </tr>

                                <!-- ── Tax ── -->
                                <tr>
                                    <td colspan="2"></td>
                                    <td style="padding:6px 16px 6px 0;font-size:13px;color:#9ca3af;text-align:right;">
                                        Tax (0%):</td>
                                    <td
                                        style="padding:6px 16px;font-size:13px;color:#111827;font-weight:500;text-align:right;">
                                        {{ $currency }}0.00</td>
                                </tr>

                                <!-- ── Total ── -->
                                <tr>
                                    <td colspan="2"></td>
                                    <td
                                        style="padding:10px 16px 6px 0;font-size:14px;color:#9ca3af;text-align:right;font-weight:500;">
                                        Total:</td>
                                    <td
                                        style="padding:10px 16px 6px;font-size:15px;color:#111827;font-weight:800;text-align:right;">
                                        {{ $currency }}{{ number_format($paidAmount, 2) }}</td>
                                </tr>

                            </table>
                        </td>
                    </tr>

                    <!-- ══════════ PAID STAMP BADGE ══════════ -->
                    <tr>
                        <td style="padding:28px 40px 10px;">
                            <table width="100%" cellpadding="0" cellspacing="0" border="0"
                                style="background:#f0fdf4;border:1.5px solid #bbf7d0;border-radius:10px;">
                                <tr>
                                    <td style="padding:14px 20px;">
                                        <table cellpadding="0" cellspacing="0" border="0">
                                            <tr>
                                                <td style="vertical-align:middle;padding-right:12px;">
                                                    <div
                                                        style="width:36px;height:36px;background:#16a34a;border-radius:50%;text-align:center;line-height:36px;font-size:18px;color:#fff;display:inline-block;">
                                                        &#10003;</div>
                                                </td>
                                                <td style="vertical-align:middle;">
                                                    <p
                                                        style="margin:0 0 2px 0;font-size:13px;font-weight:700;color:#15803d;">
                                                        Payment Received</p>
                                                    <p style="margin:0;font-size:12px;color:#4ade80;color:#166534;">
                                                        Invoice #{{ $data['id'] }} &bull;
                                                        {{ $currency }}{{ $amount }} paid on
                                                        {{ $invoiceDate }}
                                                    </p>
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- ══════════ DESCRIPTOR NOTICE ══════════ -->
                    <tr>
                        <td style="padding:10px 40px 28px;">
                            <table width="100%" cellpadding="0" cellspacing="0" border="0"
                                style="background:#fffbeb;border:1px solid #fde68a;border-radius:8px;">
                                <tr>
                                    <td style="padding:12px 16px;font-size:12px;color:#92400e;line-height:1.6;">
                                        <strong>Billing Notice:</strong> This charge will appear as
                                        <strong style="color:#dc2626;">{{ $descriptor }}</strong>
                                        on your bank or credit card statement.
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- ══════════ DIVIDER ══════════ -->
                    <tr>
                        <td style="padding:0 40px;">
                            <hr style="border:none;border-top:1px solid #e5e7eb;margin:0;">
                        </td>
                    </tr>

                    <!-- ══════════ FOOTER ══════════ -->
                    <tr>
                        <td align="center" style="padding:24px 40px 32px;">
                            <p style="margin:0 0 6px 0;font-size:13px;color:#6b7280;">
                                Questions? Contact us at
                                @if ($brandUrl)
                                    <a href="mailto:support&#64;{{ $brandUrl }}"
                                        style="color:#111827;font-weight:600;text-decoration:none;">support&#64;{{ $brandUrl }}</a>
                                @endif
                            </p>
                            <p style="margin:0;font-size:12px;color:#9ca3af;">
                                &copy; {{ date('Y') }} {{ $brandName }}. All rights reserved.
                            </p>
                        </td>
                    </tr>

                </table>
                <!-- ░░ END CARD ░░ -->

            </td>
        </tr>
    </table>

</body>

</html>
