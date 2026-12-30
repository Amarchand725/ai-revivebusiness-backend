<!DOCTYPE html>
<html lang="en-US">
<head>
    <title>Payment Successful</title>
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
            border-radius: 50%; background: #ecfdf5; border: 1px solid #a7f3d0;
            display: flex; align-items: center; justify-content: center;
        }
        .icon svg { color: #059669; }
        h1 { font-size: 22px; font-weight: 700; letter-spacing: -0.02em; margin-bottom: 8px; }
        p { font-size: 14px; color: #475569; line-height: 1.6; }
        .meta {
            margin-top: 22px; padding-top: 18px; border-top: 1px solid #e2e8f0;
            font-size: 13px; color: #475569; display: grid; gap: 8px;
        }
        .meta .row { display: flex; justify-content: space-between; gap: 12px; }
        .meta .row .k { color: #94a3b8; }
        .meta .row .v { font-weight: 600; color: #0f172a; word-break: break-all; }
        .brand { margin-top: 24px; font-size: 11px; color: #94a3b8; letter-spacing: 0.06em; text-transform: uppercase; }
    </style>
</head>
<body>
    <div class="card">
        <div class="icon">
            <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                <path d="M20 6L9 17l-5-5"/>
            </svg>
        </div>
        <h1>Payment Successful</h1>
        <p>Thank you! Your payment has been received and your invoice is now paid. A confirmation will follow shortly.</p>

        @if($transactionId || $status)
            <div class="meta">
                @if($transactionId)
                    <div class="row"><span class="k">Transaction ID</span><span class="v">{{ $transactionId }}</span></div>
                @endif
                @if($status)
                    <div class="row"><span class="k">Status</span><span class="v">{{ $status }}</span></div>
                @endif
            </div>
        @endif

        <div class="brand">Secure Payment</div>
    </div>
</body>
</html>
