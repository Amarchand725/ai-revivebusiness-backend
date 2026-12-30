<!DOCTYPE html>
<html lang="en-US">
<head>
    <title>{{ $reason === 'paid' ? 'Invoice Already Paid' : 'Payment Link Expired' }}</title>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Inter', system-ui, sans-serif;
            background: #f0f4f8; color: #0f172a;
            min-height: 100vh; display: flex; align-items: center; justify-content: center;
            padding: 24px;
        }
        .card {
            background: #fff; border: 1px solid #e2e8f0; border-radius: 16px;
            box-shadow: 0 8px 32px rgba(15,23,42,0.10), 0 2px 8px rgba(15,23,42,0.06);
            max-width: 440px; width: 100%; padding: 40px 32px; text-align: center;
        }
        .icon {
            width: 72px; height: 72px; margin: 0 auto 20px;
            border-radius: 50%; display: flex; align-items: center; justify-content: center;
        }
        .icon.paid { background: #eff6ff; border: 1px solid #bfdbfe; }
        .icon.paid svg { color: #1d4ed8; }
        .icon.expired { background: #fef2f2; border: 1px solid #fecaca; }
        .icon.expired svg { color: #dc2626; }
        h1 { font-size: 22px; font-weight: 700; letter-spacing: -0.02em; margin-bottom: 8px; }
        p { font-size: 14px; color: #475569; line-height: 1.6; }
        .brand { margin-top: 24px; font-size: 11px; color: #94a3b8; letter-spacing: 0.06em; text-transform: uppercase; }
    </style>
</head>
<body>
    <div class="card">
        @if($reason === 'paid')
            <div class="icon paid">
                <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M20 6L9 17l-5-5"/>
                </svg>
            </div>
            <h1>Invoice Already Paid</h1>
            <p>This invoice has already been paid — no further payment is required. If you believe this is a mistake, please contact support.</p>
        @else
            <div class="icon expired">
                <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>
                </svg>
            </div>
            <h1>Payment Link Expired</h1>
            <p>This payment link is no longer valid. Please request a new payment link from our team to complete your payment.</p>
        @endif

        <div class="brand">Secure Payment</div>
    </div>
</body>
</html>
