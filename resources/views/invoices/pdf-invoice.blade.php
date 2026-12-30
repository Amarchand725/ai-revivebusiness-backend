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

<style>
    @page {
        size: A4 portrait;
        margin: 12mm;
    }

    body {
        margin: 0;
        padding: 0;
        font-family: DejaVu Sans, sans-serif;
        font-size: 12px;
    }

    table {
        border-collapse: collapse;
    }

    .invoice-container {
        width: 100%;
        table-layout: fixed;
    }
</style>

<body style="margin:0;padding:0;background-color:#f2f3f5;font-family:'Inter',Helvetica,Arial,sans-serif;">

    @php
        $brand = $data['brand'] ?? null;
        $paymentAccount = $data['payment_account'] ?? null;
        $invoice = $data['invoice'] ?? null;

        $brandName = $brand?->name ?? $brand?->url ?? 'Revive Business';
        $brandUrl = $brand?->url ?? '';
        $descriptor = $paymentAccount?->descriptor ?? 'N/A';

        $servicePlanName = $data['order']?->servicePlan?->name ?? null;

        $currency = $data['currency'] ?? '$';
        $amountValue = (float) ($data['amount'] ?? 0);
        $amount = number_format($amountValue, 2);

        $invoiceDate = date('d F Y', strtotime($invoice->created_at));

        // Normalize status for reliable comparisons.
        $paymentStatus = strtolower(trim((string) ($invoice?->status ?? 'pending')));
        $isPaid = $paymentStatus === 'paid';

        $statusLabel = ucfirst($paymentStatus);

        // Use an absolute local path for DomPDF.
        $logoPath = public_path('company-branding/logo.png');
        $logoBase64 = null;
        $logoMime = 'image/png';

        if (is_file($logoPath) && is_readable($logoPath)) {
            $logoBase64 = base64_encode(file_get_contents($logoPath));
        }

        // Prefer the invoice's actual creation date when available.
        $invoiceDate = $invoice?->created_at
            ? $invoice->created_at->format('M d, Y')
            : $invoiceDate;
    @endphp

    <table width="100%" cellpadding="0" cellspacing="0" border="0"
        style="background-color:#f2f3f5;padding:40px 0;">
        <tr>
            <td align="center">

                <!-- ░░░ OUTER CARD ░░░ -->
                <table width="100%" cellpadding="0" cellspacing="0" border="0"
                    style="width:100%; background:#ffffff;
                        border:1px solid #e5e7eb;">

                    <!-- ══════════ TOP SECTION: Logo + INVOICE heading ══════════ -->
                    <tr>
                        <td style="padding:24px 20px 16px;">
                            <table width="100%" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                    <!-- Logo / Brand -->
                                    <td width="55%" style="vertical-align:middle;">
                                        @if ($logoBase64)
                                            <img
                                                src="data:{{ $logoMime }};base64,{{ $logoBase64 }}"
                                                alt="{{ config('app.name', 'Revive Business') }}"
                                                width="180"
                                                style="display:block; width:180px; height:auto; border:0;"
                                            >
                                        @else
                                            <span style="font-size:20px; font-weight:700; color:#111827;">
                                                Revive Business
                                            </span>
                                        @endif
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
                                                <td style="padding:4px 0; font-size:13px; color:#9ca3af; text-align:right;">
                                                    Payment Status:
                                                </td>

                                                <td style="
                                                    padding:4px 0 4px 12px;
                                                    font-size:13px;
                                                    font-weight:700;
                                                    text-align:right;
                                                    color:{{ $isPaid ? '#15803d' : '#b45309' }};
                                                ">
                                                    {{ $statusLabel }}
                                                </td>
                                            </tr>

                                            <tr>
                                                <td style="padding:4px 0; font-size:13px; color:#9ca3af; text-align:right;">
                                                    Order No#:
                                                </td>

                                                <td style="
                                                    padding:4px 0 4px 12px;
                                                    font-size:13px;
                                                    font-weight:700;
                                                    text-align:right;
                                                    color:{{ $isPaid ? '#15803d' : '#b45309' }};
                                                ">
                                                    #{{ $data['id'] }}
                                                </td>
                                            </tr>

                                            @if($servicePlanName)
                                            <tr>
                                                <td style="padding:4px 0; font-size:13px; color:#9ca3af; text-align:right;">
                                                    Service Plan:
                                                </td>

                                                <td style="
                                                    padding:4px 0 4px 12px;
                                                    font-size:13px;
                                                    font-weight:700;
                                                    text-align:right;
                                                    color:{{ $isPaid ? '#15803d' : '#b45309' }};
                                                ">
                                                    {{$servicePlanName}}
                                                </td>
                                            </tr>
                                            @endif

                                        </table>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- ══════════ ITEMS TABLE ══════════ -->
                    @php
                        $order = $data['order'] ?? null;
                        $orderServices = $order?->orderServices ?? collect();

                        $subtotal = 0;
                    @endphp

                    <!-- ITEMS TABLE -->
                    <tr>
                        <td style="padding:0 20px;">
                            <table width="100%" cellpadding="0" cellspacing="0" border="0"
                                style="width:100%; table-layout:fixed;">

                                <tr>
                                    <td width="46%" style="background:#111827;padding:12px 10px;font-size:12px;font-weight:700;color:#fff;">
                                        Item
                                    </td>
                                    <td width="14%" style="background:#111827;padding:12px 5px;font-size:12px;font-weight:700;color:#fff;text-align:center;">
                                        Qty
                                    </td>
                                    <td width="20%" style="background:#111827;padding:12px 5px;font-size:12px;font-weight:700;color:#fff;text-align:right;">
                                        Rate
                                    </td>
                                    <td width="20%" style="background:#111827;padding:12px 5px;font-size:12px;font-weight:700;color:#fff;text-align:right;">
                                        Amount
                                    </td>
                                </tr>

                                @forelse ($orderServices as $orderService)
                                    @php
                                        $quantity = (float) ($orderService->quantity ?? 1);
                                        $rate = (float) ($orderService->price ?? 0);
                                        $lineTotal = $quantity * $rate;
                                        $subtotal += $lineTotal;

                                        $serviceName = $orderService->service?->name
                                            ?? $orderService->name
                                            ?? 'Service Payment';
                                    @endphp

                                    <tr>
                                        <td style="padding:14px 10px;font-size:12px;font-weight:700;color:#111827;word-wrap:break-word;">
                                            {{ $serviceName }}
                                        </td>

                                        <td style="padding:14px 5px;font-size:12px;color:#374151;text-align:center;">
                                            {{ $quantity }}
                                        </td>

                                        <td style="padding:14px 5px;font-size:12px;color:#374151;text-align:right;">
                                            {{ $currency }}{{ number_format($rate, 2) }}
                                        </td>

                                        <td style="padding:14px 5px;font-size:12px;font-weight:600;color:#111827;text-align:right;">
                                            {{ $currency }}{{ number_format($lineTotal, 2) }}
                                        </td>
                                    </tr>
                                @empty
                                    @php
                                        $subtotal = (float) ($data['amount'] ?? 0);
                                    @endphp

                                    <tr>
                                        <td colspan="4" style="padding:16px 10px;font-size:12px;color:#374151;">
                                            {{ $data['description'] ?? 'Service Payment' }}
                                        </td>
                                    </tr>
                                @endforelse

                                <tr>
                                    <td colspan="2"></td>
                                    <td style="padding:8px 5px;font-size:12px;color:#6b7280;text-align:right;">
                                        State Fee:
                                    </td>
                                    <td style="padding:8px 5px;font-size:12px;color:#111827;text-align:right;">
                                        {{ $currency }}{{ number_format($order->state_fee, 2) }}
                                    </td>
                                </tr>

                                {{-- <tr>
                                    <td colspan="2"></td>
                                    <td style="padding:8px 5px;font-size:12px;color:#6b7280;text-align:right;">
                                        Tax:
                                    </td>
                                    <td style="padding:8px 5px;font-size:12px;color:#111827;text-align:right;">
                                        {{ $currency }}0.00
                                    </td>
                                </tr> --}}

                                <tr>
                                    <td colspan="2"></td>
                                    <td style="padding:10px 5px;font-size:14px;font-weight:700;color:#111827;text-align:right;">
                                        Total:
                                    </td>
                                    <td style="padding:10px 5px;font-size:14px;font-weight:800;color:#111827;text-align:right;">
                                        {{ $currency }}{{ number_format($amount, 2) }}
                                    </td>
                                </tr>

                            </table>
                        </td>
                    </tr>

                    <!-- ══════════ PAID STAMP BADGE ══════════ -->
                    @if($isPaid)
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
                    @else
                    <tr>
                        <td style="padding:28px 40px 10px;">
                            <table
                                width="100%"
                                cellpadding="0"
                                cellspacing="0"
                                border="0"
                                style="background:#fffbeb; border:1px solid #fde68a;"
                            >
                                <tr>
                                    <td style="padding:14px 20px;">
                                        <p style="margin:0 0 4px; font-size:14px; font-weight:700; color:#b45309;">
                                            Payment Pending
                                        </p>

                                        <p style="margin:0; font-size:12px; color:#92400e;">
                                            Order #{{ $data['id'] }} has not been confirmed as paid.
                                        </p>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    @endif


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
