<!DOCTYPE html>
<html lang="en-US">
<head>
    <title>Secure Payment | Payment Page</title>
    <meta charset="UTF-8">
    <meta name="our_ip" content="{{ request()->server('SERVER_ADDR') }}">
    <meta name="robots" content="noindex, nofollow">
    <link rel="icon" href="img/favicon.png" type="image/png">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@10.13.0/dist/sweetalert2.all.min.js"></script>

    {{-- Collect.js is injected by nmi-client.js after fetching get-form-data (SPA-style). --}}

    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --page-bg:      #f0f4f8;
            --white:        #ffffff;
            --surface-2:    #f8fafc;
            --border:       #e2e8f0;
            --border-focus: #3b82f6;
            --focus-ring:   rgba(59,130,246,0.18);
            --blue:         #1d4ed8;
            --blue-hover:   #1e40af;
            --blue-light:   #eff6ff;
            --blue-mid:     #bfdbfe;
            --blue-text:    #1e40af;
            --green:        #059669;
            --green-light:  #ecfdf5;
            --green-border: #a7f3d0;
            --red:          #dc2626;
            --red-light:    #fef2f2;
            --red-border:   #fecaca;
            --text-1:       #0f172a;
            --text-2:       #475569;
            --text-3:       #94a3b8;
            --shadow-sm:    0 1px 3px rgba(15,23,42,0.07), 0 1px 2px rgba(15,23,42,0.05);
            --shadow-md:    0 4px 16px rgba(15,23,42,0.08), 0 1px 4px rgba(15,23,42,0.05);
            --shadow-lg:    0 8px 32px rgba(15,23,42,0.10), 0 2px 8px rgba(15,23,42,0.06);
        }

        html { scroll-behavior: smooth; }

        body {
            font-family: 'Inter', system-ui, sans-serif;
            background-color: var(--page-bg);
            color: var(--text-1);
            min-height: 100vh;
            -webkit-font-smoothing: antialiased;
        }

        /* ─── Loader ─── */
        .loader-screen {
            position: fixed; inset: 0;
            background: rgba(240,244,248,0.25);
            backdrop-filter: blur(6px);
            z-index: 9999;
            display: none;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 14px;
        }
        @keyframes spin { to { transform: rotate(360deg); } }
        .spinner {
            width: 40px; height: 40px;
            border: 3px solid var(--blue-mid);
            border-top-color: var(--blue);
            border-radius: 50%;
            animation: spin 0.75s linear infinite;
        }
        .loader-text { font-size: 13px; font-weight: 500; color: var(--text-2); }

        /* ─── Navbar ─── */
        .navbar {
            background: var(--white);
            border-bottom: 1px solid var(--border);
            position: sticky; top: 0; z-index: 50;
            box-shadow: var(--shadow-sm);
        }
        .navbar-inner {
            max-width: 1040px; margin: 0 auto;
            padding: 0 24px; height: 64px;
            display: flex; align-items: center; justify-content: space-between;
        }
        .ssl-badge {
            display: inline-flex; align-items: center; gap: 6px;
            font-size: 11px; font-weight: 600; letter-spacing: 0.04em;
            color: var(--green);
            background: var(--green-light);
            border: 1px solid var(--green-border);
            padding: 5px 12px; border-radius: 999px;
        }

        /* ─── Layout ─── */
        .page-wrap {
            max-width: 1040px; margin: 0 auto;
            padding: 36px 20px 64px;
        }
        .page-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 20px;
        }
        @media (min-width: 900px) {
            .page-grid { grid-template-columns: 1fr 340px; align-items: start; }
        }

        /* ─── Page header ─── */
        .page-header { text-align: center; margin-bottom: 28px; }
        .page-header h1 {
            font-size: 22px; font-weight: 700;
            letter-spacing: -0.02em; color: var(--text-1);
            margin-bottom: 6px;
        }
        .page-header p { font-size: 13px; color: var(--text-2); }

        /* ─── Cards ─── */
        .card {
            background: var(--white);
            border: 1px solid var(--border);
            border-radius: 14px;
            overflow: hidden;
            box-shadow: var(--shadow-md);
        }
        .card-header {
            padding: 16px 22px 0;
            border-bottom: 1px solid var(--border);
            margin-bottom: 20px;
            display: flex; align-items: center; justify-content: space-between;
            padding-bottom: 14px;
        }
        .card-title {
            font-size: 12px; font-weight: 600;
            letter-spacing: 0.06em; text-transform: uppercase;
            color: var(--text-2);
            display: flex; align-items: center; gap: 7px;
        }
        .card-title svg { color: var(--blue); }
        .card-body { padding: 0 22px 22px; }

        /* ─── Section accent stripe ─── */
        .card-accent {
            height: 3px;
            background: linear-gradient(90deg, var(--blue) 0%, #60a5fa 100%);
        }

        /* ─── Fields ─── */
        .field-label {
            display: block;
            font-size: 12px; font-weight: 500;
            color: var(--text-2);
            margin-bottom: 6px;
        }
        .field-input {
            width: 100%;
            background: var(--white);
            border: 1.5px solid var(--border);
            border-radius: 9px;
            padding: 10px 13px;
            color: var(--text-1);
            font-size: 14px;
            font-family: 'Inter', system-ui, sans-serif;
            transition: border-color 0.16s, box-shadow 0.16s;
            outline: none;
            -webkit-appearance: none;
        }
        .field-input::placeholder { color: var(--text-3); }
        .field-input:focus {
            border-color: var(--border-focus);
            box-shadow: 0 0 0 3px var(--focus-ring);
        }
        .field-input.has-error {
            border-color: var(--red);
            box-shadow: 0 0 0 3px rgba(220,38,38,0.12);
            background: var(--red-light);
        }
        .field-input[readonly] {
            background: var(--surface-2);
            color: var(--text-2);
            cursor: default;
        }

        /* NMI iframe wrappers */
        .nmi-wrap {
            background: var(--white);
            border: 1.5px solid var(--border);
            border-radius: 9px;
            padding: 10px 13px;
            min-height: 42px;
            transition: border-color 0.16s, box-shadow 0.16s;
        }
        .nmi-wrap:focus-within {
            border-color: var(--border-focus);
            box-shadow: 0 0 0 3px var(--focus-ring);
        }
        .nmi-wrap.has-error {
            border-color: var(--red);
            box-shadow: 0 0 0 3px rgba(220,38,38,0.12);
            background: var(--red-light);
        }
        .CollectJS iframe { width: 100% !important; }

        .field-error {
            font-size: 11px; font-weight: 500;
            color: var(--red);
            margin-top: 5px;
            display: none; align-items: center; gap: 4px;
        }
        .field-error.visible { display: flex; }

        .field-group { margin-bottom: 15px; }
        .field-row {
            display: grid; gap: 14px;
            grid-template-columns: 1fr 1fr;
        }
        @media (max-width: 520px) { .field-row { grid-template-columns: 1fr; } }
        .col-full { grid-column: 1 / -1; }

        /* ─── Descriptor badge ─── */
        .descriptor-badge {
            display: flex; align-items: center; gap: 9px;
            background: var(--blue-light);
            border: 1px solid var(--blue-mid);
            border-radius: 9px; padding: 10px 14px;
            margin-bottom: 18px; font-size: 12px;
        }
        .descriptor-badge .label { color: var(--blue-text); }
        @keyframes pulse-blue { 0%,100% { color: #1d4ed8; } 50% { color: #2563eb; } }
        .descriptor-badge .value {
            font-weight: 700;
            animation: pulse-blue 2s ease-in-out infinite;
        }

        /* ─── Pay button ─── */
        .pay-btn {
            width: 100%;
            background: linear-gradient(160deg, #1e40af 0%, #2563eb 100%);
            border: none; border-radius: 10px;
            padding: 13px 20px;
            color: #fff; font-size: 15px; font-weight: 600;
            font-family: 'Inter', system-ui, sans-serif;
            cursor: pointer;
            display: flex; align-items: center; justify-content: center; gap: 8px;
            transition: transform 0.14s, box-shadow 0.14s, opacity 0.14s;
            box-shadow: 0 4px 18px rgba(29,78,216,0.30), 0 1px 4px rgba(29,78,216,0.2);
            letter-spacing: 0.01em;
        }
        .pay-btn:hover:not(:disabled) {
            transform: translateY(-1px);
            box-shadow: 0 6px 24px rgba(29,78,216,0.38), 0 2px 6px rgba(29,78,216,0.22);
        }
        .pay-btn:active:not(:disabled) { transform: translateY(0) scale(0.99); }
        .pay-btn:disabled { opacity: 0.55; cursor: not-allowed; }

        /* ─── SweetAlert Overrides ─── */
        div:where(.swal2-container) button:where(.swal2-styled).swal2-confirm,
        .swal2-styled.swal2-confirm {
            background: linear-gradient(160deg, #1e40af 0%, #2563eb 100%) !important;
            border: none !important;
            border-radius: 10px !important;
            padding: 11px 24px !important;
            color: #fff !important;
            font-size: 15px !important;
            font-weight: 600 !important;
            font-family: 'Inter', system-ui, sans-serif !important;
            box-shadow: 0 4px 18px rgba(29,78,216,0.30), 0 1px 4px rgba(29,78,216,0.2) !important;
            transition: transform 0.14s, box-shadow 0.14s !important;
        }
        div:where(.swal2-container) button:where(.swal2-styled).swal2-confirm:hover,
        .swal2-styled.swal2-confirm:hover {
            transform: translateY(-1px) !important;
            box-shadow: 0 6px 24px rgba(29,78,216,0.38), 0 2px 6px rgba(29,78,216,0.22) !important;
            background: linear-gradient(160deg, #1e40af 0%, #2563eb 100%) !important;
        }
        div:where(.swal2-container) button:where(.swal2-styled).swal2-confirm:active,
        .swal2-styled.swal2-confirm:active {
            transform: translateY(0) scale(0.99) !important;
        }

        /* ─── Terms ─── */
        .terms-row {
            display: flex; align-items: flex-start; gap: 9px;
            margin-bottom: 18px;
            padding: 12px 14px;
            background: var(--surface-2);
            border: 1px solid var(--border);
            border-radius: 9px;
        }
        .terms-row input[type=checkbox] {
            width: 15px; height: 15px; margin-top: 1px;
            accent-color: var(--blue); cursor: default; flex-shrink: 0;
        }
        .terms-row label { font-size: 12px; color: var(--text-2); line-height: 1.55; }
        .terms-row a { color: var(--blue); font-weight: 500; }
        .terms-row a:hover { color: var(--blue-hover); text-decoration: underline; }

        /* ─── Secure row ─── */
        .secure-row {
            display: flex; align-items: center; justify-content: center; gap: 6px;
            font-size: 11px; color: var(--text-3);
            margin-top: 14px;
        }
        .secure-row svg { color: var(--green); flex-shrink: 0; }

        /* ─── Summary ─── */
        .summary-sticky { position: sticky; top: 80px; }

        .amount-block {
            background: linear-gradient(135deg, #1e3a8a 0%, #1d4ed8 60%, #3b82f6 100%);
            border-radius: 12px;
            padding: 22px 18px;
            text-align: center;
            margin-bottom: 18px;
        }
        .amount-label {
            font-size: 10px; font-weight: 600;
            letter-spacing: 0.1em; text-transform: uppercase;
            color: rgba(255,255,255,0.65); margin-bottom: 6px;
        }
        .amount-value {
            font-size: 38px; font-weight: 800;
            letter-spacing: -0.03em; color: #fff; line-height: 1;
        }
        .amount-sub { font-size: 11px; color: rgba(255,255,255,0.5); margin-top: 5px; }

        .summary-line {
            display: flex; justify-content: space-between; align-items: flex-start;
            font-size: 13px; padding: 9px 0;
            border-bottom: 1px solid var(--border);
        }
        .summary-line:last-child { border-bottom: none; }
        .summary-line .key { color: var(--text-2); }
        .summary-line .val { color: var(--text-1); font-weight: 500; text-align: right; max-width: 180px; }

        .trust-list { list-style: none; padding: 0; margin: 0; }
        .trust-list li {
            display: flex; align-items: flex-start; gap: 9px;
            font-size: 12px; color: var(--text-2); padding: 7px 0;
            border-bottom: 1px solid var(--border);
        }
        .trust-list li:last-child { border-bottom: none; }
        .trust-list li svg { flex-shrink: 0; color: var(--green); margin-top: 1px; }

        /* ─── Card network icons ─── */
        .card-networks {
            display: flex; align-items: center; gap: 5px; flex-wrap: wrap;
        }
        .card-networks svg {
            display: block;
            border-radius: 4px;
            box-shadow: 0 1px 3px rgba(15,23,42,0.12);
        }

        .note-content {
            text-align: left !important;
            direction: ltr !important;
            width: 100%;
            white-space: pre-line;
        }

        /* ─── Mobile: summary on top ─── */
        .col-forms   { order: 2; }
        .col-summary { order: 1; }

        @media (min-width: 900px) {
            .col-forms   { order: 1; }
            .col-summary { order: 2; }
            .summary-sticky { position: sticky; top: 80px; }
        }

        @media (max-width: 600px) {
            .page-wrap { padding: 16px 12px 48px; }
            .card-body { padding: 0 14px 16px; }
            .card-header { padding: 12px 14px; margin-bottom: 14px; }
            .amount-value { font-size: 28px; }
            .card-networks svg { width: 38px !important; height: 24px !important; }
            .card-networks { gap: 4px; }
        }
    </style>
</head>

<body>

    <!-- Loader -->
    <div class="loader-screen" id="loader-screen">
        <div class="spinner"></div>
        <p class="loader-text">Processing your payment…</p>
    </div>

    <!-- Navbar -->
    <nav class="navbar">
        <div class="navbar-inner">
            <div style="display:flex;align-items:center;gap:12px;">
                <div id="logoUrl"></div>
                <span id="brand_name" style="font-weight:700;font-size:15px;color:#0f172a;display:none;"></span>
            </div>
            <div class="ssl-badge">
                <svg width="11" height="11" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M5 9V7a5 5 0 0110 0v2a2 2 0 012 2v5a2 2 0 01-2 2H5a2 2 0 01-2-2v-5a2 2 0 012-2zm8-2v2H7V7a3 3 0 016 0z" clip-rule="evenodd"/>
                </svg>
                256-bit SSL Secured
            </div>
        </div>
    </nav>

    <!-- Main -->
    <main>
        <div class="page-wrap">

            <div class="page-header">
                <h1>Complete Your Payment</h1>
                <p>Your connection is encrypted and secure</p>
            </div>

            <div class="page-grid">

                <!-- ══ LEFT: Forms ══ -->
                <div class="col-forms" style="display:flex;flex-direction:column;gap:18px;">

                    <!-- Customer Details -->
                    <div class="card">
                        <div class="card-accent"></div>
                        <div class="card-header">
                            <div class="card-title">
                                <svg width="13" height="13" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M10 9a3 3 0 100-6 3 3 0 000 6zm-7 9a7 7 0 1114 0H3z" clip-rule="evenodd"/>
                                </svg>
                                Customer Details
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="field-row">
                                <div class="field-group">
                                    <label class="field-label">Full Name</label>
                                    <input readonly type="text" id="fname" name="fname"
                                        value="{{ $customer?->name }}"
                                        class="field-input">
                                </div>
                                <div class="field-group">
                                    <label class="field-label">Email Address</label>
                                    <input readonly type="text" id="email" name="email"
                                        value="{{ $customer?->email }}"
                                        class="field-input">
                                </div>
                                <div class="field-group">
                                    <label class="field-label">Phone Number</label>
                                    <input readonly type="text" id="phonenumber" name="phonenumber"
                                        value="{{ $customer?->phone }}"
                                        class="field-input">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Billing Address -->
                    <div class="card">
                        <div class="card-accent"></div>
                        <div class="card-header">
                            <div class="card-title">
                                <svg width="13" height="13" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M5.05 4.05a7 7 0 119.9 9.9L10 18.9l-4.95-4.95a7 7 0 010-9.9zM10 11a2 2 0 100-4 2 2 0 000 4z" clip-rule="evenodd"/>
                                </svg>
                                Billing Address
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="field-row">
                                <div class="field-group col-full">
                                    <label class="field-label">Street Address</label>
                                    <input type="text" id="address" name="address"
                                        value="{{ $invoice->order?->address }}"
                                        placeholder="123 Main Street"
                                        class="field-input">
                                    <p id="err-address" class="field-error">
                                        <svg width="10" height="10" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                                        Street address is required
                                    </p>
                                </div>
                                <div class="field-group">
                                    <label class="field-label">City</label>
                                    <input type="text" id="city" name="city"
                                        value="{{ $invoice->order?->city }}"
                                        placeholder="New York"
                                        class="field-input">
                                    <p id="err-city" class="field-error">
                                        <svg width="10" height="10" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                                        City is required
                                    </p>
                                </div>
                                <div class="field-group">
                                    <label class="field-label">State</label>
                                    <input type="text" id="state" name="state"
                                        value="{{ $invoice->order?->state }}"
                                        placeholder="NY"
                                        class="field-input">
                                    <p id="err-state" class="field-error">
                                        <svg width="10" height="10" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                                        State is required
                                    </p>
                                </div>
                                <div class="field-group">
                                    <label class="field-label">ZIP / Postal Code</label>
                                    <input type="text" id="zip_code" name="zip_code"
                                        value="{{ $invoice->order?->zip }}"
                                        placeholder="10001"
                                        class="field-input">
                                    <p id="err-zip_code" class="field-error">
                                        <svg width="10" height="10" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                                        ZIP code is required
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Card Details -->
                    <div class="card">
                        <div class="card-accent"></div>
                        <div class="card-header">
                            <div class="card-title">
                                <svg width="13" height="13" fill="currentColor" viewBox="0 0 20 20">
                                    <path d="M4 4a2 2 0 00-2 2v1h16V6a2 2 0 00-2-2H4z"/>
                                    <path fill-rule="evenodd" d="M18 9H2v5a2 2 0 002 2h12a2 2 0 002-2V9zM4 13a1 1 0 011-1h1a1 1 0 110 2H5a1 1 0 01-1-1zm5-1a1 1 0 100 2h1a1 1 0 100-2H9z" clip-rule="evenodd"/>
                                </svg>
                                Card Details
                            </div>
                            <!-- Card network icons -->
                            <div class="card-networks">

                                <!-- Visa -->
                                <svg width="52" height="34" viewBox="0 0 52 34" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <rect width="52" height="34" rx="5" fill="#FAFBFF" stroke="#DDE3EF" stroke-width="1"/>
                                    <text x="26" y="22" font-family="Arial,Helvetica,sans-serif" font-size="15" font-weight="900" font-style="italic" fill="#1A1F71" text-anchor="middle" letter-spacing="1">VISA</text>
                                </svg>

                                <!-- Mastercard -->
                                <svg width="52" height="34" viewBox="0 0 52 34" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <rect width="52" height="34" rx="5" fill="#FAFAFA" stroke="#DDE3EF" stroke-width="1"/>
                                    <circle cx="20" cy="17" r="8.5" fill="#EB001B"/>
                                    <circle cx="32" cy="17" r="8.5" fill="#F79E1B"/>
                                    <path d="M26 10.2a8.5 8.5 0 0 1 0 13.6 8.5 8.5 0 0 1 0-13.6z" fill="#FF5F00"/>
                                </svg>

                                <!-- American Express -->
                                <svg width="52" height="34" viewBox="0 0 52 34" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <rect width="52" height="34" rx="5" fill="#2557D6"/>
                                    <text x="26" y="13" font-family="Arial,Helvetica,sans-serif" font-size="7" font-weight="700" fill="#fff" text-anchor="middle" letter-spacing="0.8">AMERICAN</text>
                                    <text x="26" y="24" font-family="Arial,Helvetica,sans-serif" font-size="7" font-weight="700" fill="#fff" text-anchor="middle" letter-spacing="0.8">EXPRESS</text>
                                </svg>

                                <!-- Discover -->
                                <svg width="52" height="34" viewBox="0 0 52 34" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <rect width="52" height="34" rx="5" fill="#fff" stroke="#DDE3EF" stroke-width="1"/>
                                    <!-- orange sunburst orb -->
                                    <defs>
                                        <radialGradient id="disc-orb" cx="50%" cy="50%" r="50%">
                                            <stop offset="0%" stop-color="#FFD140"/>
                                            <stop offset="100%" stop-color="#F76F20"/>
                                        </radialGradient>
                                    </defs>
                                    <circle cx="38" cy="17" r="11" fill="url(#disc-orb)"/>
                                    <!-- mask right overflow -->
                                    <rect x="44" y="0" width="8" height="34" rx="5" fill="#fff"/>
                                    <text x="8" y="14" font-family="Arial,Helvetica,sans-serif" font-size="7.5" font-weight="800" fill="#231F20" letter-spacing="0.3">DISC</text>
                                    <text x="8" y="24" font-family="Arial,Helvetica,sans-serif" font-size="7.5" font-weight="800" fill="#231F20" letter-spacing="0.3">OVER</text>
                                </svg>

                                <!-- JCB -->
                                {{-- <svg width="52" height="34" viewBox="0 0 52 34" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <rect width="52" height="34" rx="5" fill="#fff" stroke="#DDE3EF" stroke-width="1"/>
                                    <rect x="10" y="5" width="10" height="24" rx="4" fill="#003087"/>
                                    <rect x="21" y="5" width="10" height="24" rx="4" fill="#CC0000"/>
                                    <rect x="32" y="5" width="10" height="24" rx="4" fill="#007B40"/>
                                    <text x="15" y="21" font-family="Arial,Helvetica,sans-serif" font-size="9" font-weight="800" fill="#fff" text-anchor="middle">J</text>
                                    <text x="26" y="21" font-family="Arial,Helvetica,sans-serif" font-size="9" font-weight="800" fill="#fff" text-anchor="middle">C</text>
                                    <text x="37" y="21" font-family="Arial,Helvetica,sans-serif" font-size="9" font-weight="800" fill="#fff" text-anchor="middle">B</text>
                                </svg> --}}

                            </div>
                        </div>
                        <div class="card-body">

                            @if ($invoice->account?->descriptor)
                                <div class="descriptor-badge">
                                    <svg width="13" height="13" fill="currentColor" viewBox="0 0 20 20" style="color:#1d4ed8;flex-shrink:0;">
                                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/>
                                    </svg>
                                    <span class="label">Statement descriptor:</span>
                                    <span class="value">{{ $invoice->account?->descriptor }}</span>
                                </div>
                            @endif

                            {{-- Blade embeds invoice token + id so nmi-client.js doesn't rely solely on URL params --}}
                            <form class="theForm" action=""
                                  data-invoice-token="{{ $invoice->uuid }}"
                                  data-invoice-id="{{ $invoice->id }}">

                                <!-- Card Number -->
                                <div class="field-group">
                                    <label class="field-label">Card Number</label>
                                    <div class="nmi-wrap" id="ccnumber"></div>
                                    <p id="err-ccnumber" class="field-error">
                                        <svg width="10" height="10" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                                    </p>
                                </div>

                                <!-- Expiry + CVV -->
                                <div class="field-row" style="margin-bottom:16px;">
                                    <div class="field-group">
                                        <label class="field-label">Expiry Date</label>
                                        <div class="nmi-wrap" id="ccexp"></div>
                                        <p id="err-ccexp" class="field-error">
                                            <svg width="10" height="10" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                                        </p>
                                    </div>
                                    <div class="field-group">
                                        <label class="field-label">
                                            Security Code
                                            <span style="color:var(--text-3);font-size:11px;margin-left:3px;">(CVV)</span>
                                        </label>
                                        <div class="nmi-wrap" id="cvv"></div>
                                        <p id="err-cvv" class="field-error">
                                            <svg width="10" height="10" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                                        </p>
                                    </div>
                                </div>

                                <!-- Terms -->
                                <div class="terms-row" id="terms-row">
                                    <input id="checkbox" checked disabled type="checkbox">
                                    <label for="checkbox">
                                        I agree to the
                                        <a id="terms_url" href="javascript:void(0);" target="_blank">Terms and Conditions</a>.
                                    </label>
                                </div>

                                <!-- Pay button -->
                                <button id="payButton" class="pay-btn" type="submit">
                                    <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                              d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                                    </svg>
                                    Pay {{ $invoice->currency->symbol . number_format($invoice->amount, 2) }} Securely
                                </button>

                            </form>

                            <!-- Secure footer -->
                            <div class="secure-row">
                                <svg width="12" height="12" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M2.166 4.999A11.954 11.954 0 0010 1.944 11.954 11.954 0 0017.834 5c.11.65.166 1.32.166 2.001 0 5.225-3.34 9.67-8 11.317C5.34 16.67 2 12.225 2 7c0-.682.057-1.35.166-2.001zm11.541 3.708a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                                </svg>
                                Powered by NMI &nbsp;·&nbsp; PCI DSS Level 1 &nbsp;·&nbsp; Card data never stored
                            </div>
                        </div>
                    </div>

                </div>
                <!-- ══ END LEFT ══ -->

                <!-- ══ RIGHT: Summary ══ -->
                <div class="col-summary">
                    <div class="summary-sticky">
                        <div class="card">
                            <div class="card-accent"></div>
                            <div class="card-header">
                                <div class="card-title">
                                    <svg width="13" height="13" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M4 4a2 2 0 00-2 2v4a2 2 0 002 2V6h10a2 2 0 00-2-2H4zm2 6a2 2 0 012-2h8a2 2 0 012 2v4a2 2 0 01-2 2H8a2 2 0 01-2-2v-4zm6 4a2 2 0 100-4 2 2 0 000 4z" clip-rule="evenodd"/>
                                    </svg>
                                    Order Summary
                                </div>
                            </div>
                            <div class="card-body">
                                <!-- Amount -->
                                <div class="amount-block">
                                    <div class="amount-label">Order Amount</div>
                                    <div class="amount-value">{{ $invoice?->currency?->symbol . number_format($invoice->amount, 2) }}</div>
                                    <div class="amount-sub">A secure, transparent payment experience</div>
                                </div>

                                <!-- Line items -->
                                <div style="margin-bottom:16px;">
                                    <div class="summary-line">
                                        <span class="key">Billed to</span>
                                        <span class="val">{{ $customer?->name }}</span>
                                    </div>
                                    <div class="summary-line">
                                        <span class="key">Amount</span>
                                        <span class="val">{{ $invoice?->currency?->symbol . number_format($invoice->amount, 2) }}</span>
                                    </div>
                                    @if($invoice->note)
                                    <div class="summary-line">
                                        <span class="key">Note</span>
                                        <span class="val note-content">{!! $invoice->note !!}</span>
                                    </div>
                                    @endif
                                </div>

                                <!-- Trust items -->
                                <ul class="trust-list">
                                    <li>
                                        <svg width="13" height="13" fill="currentColor" viewBox="0 0 20 20">
                                            <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                                        </svg>
                                        256-bit TLS encryption in transit
                                    </li>
                                    <li>
                                        <svg width="13" height="13" fill="currentColor" viewBox="0 0 20 20">
                                            <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                                        </svg>
                                        PCI DSS Level 1 certified processing
                                    </li>
                                </ul>

                            </div>
                        </div>
                    </div>
                </div>
                <!-- ══ END RIGHT ══ -->

            </div>
        </div>
    </main>

    <input type="hidden" id="thank-you-page-url" value="{{ url('/api/nmi/thank-you') }}">

    {{-- nmi-client.js must load first — it defines GetParameterValues --}}
    <script id="client-js-cdn"
        data-client-ip="{{ $clientIp }}"
        data-dashboard="{{ url('/api/back-offices') }}"
        data-form-data-url="{{ url('/api/nmi/' . $invoice->uuid . '/get-form-data') }}"
        data-charge-url="{{ $chargeUrl }}"
        src="{{ asset('js/nmi-client.js') }}?v={{config('setting.style_version')}}">
    </script>

    <script>
        const notAllowedCards = <?php echo html_entity_decode(json_encode($notAllowedCards)); ?>;

        // Logo — GetParameterValues available from nmi-client.js
        let logoUrl = GetParameterValues("logo_url");
        if (logoUrl) {
            if (!/^https?:\/\//i.test(logoUrl)) logoUrl = "https://" + logoUrl;
            const img = document.createElement("img");
            img.src = logoUrl;
            img.style.cssText = "max-height:36px;max-width:130px;object-fit:contain;";
            document.getElementById('logoUrl').appendChild(img);
            const brandName = "{{ $invoice->order?->brand?->name ?? "" }}";
            if (brandName) {
                const el = document.getElementById('brand_name');
                el.textContent = brandName;
                el.style.display = 'inline';
            }
        }

        // Terms row visibility
        const _hasTerms = GetParameterValues("termsUrl") || GetParameterValues("terms_url");
        if (!_hasTerms) {
            const tr = document.getElementById('terms-row');
            if (tr) tr.style.display = 'none';
        }
    </script>

</body>
</html>
