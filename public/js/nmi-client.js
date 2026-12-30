let scriptTag = document.getElementById("client-js-cdn");
let dashboardUrl = scriptTag.dataset.dashboard;
let clientIp = scriptTag.dataset.clientIp;
let formDataUrl = scriptTag.dataset.formDataUrl;
let chargeUrl = scriptTag.dataset.chargeUrl;

// Track validity of each NMI hosted field (start false = empty/untouched)
const fieldValidity = { ccnumber: false, ccexp: false, cvv: false };

function GetParameterValues(param) {
    var url = window.location.href?.slice(window.location.href?.indexOf("?") + 1)?.split("&");
    for (var i = 0; i < url.length; i++) {
        var urlparam = url[i]?.split("=");
        if (urlparam[0] == param) {
            return urlparam[1];
        }
    }
    return null;
}

// support both ?termsUrl= and ?terms_url=
let termsUrl = GetParameterValues("termsUrl") || GetParameterValues("terms_url");
if (termsUrl && !/^https?:\/\//i.test(termsUrl)) termsUrl = "https://" + termsUrl;
termsUrl = termsUrl != null ? termsUrl : "javascript:void(0);";
const termsEl = document.getElementById("terms_url");
if (termsEl) termsEl.setAttribute("href", termsUrl);

// Inline error helpers for NMI fields
function setNmiError(field, message) {
    document.getElementById(field)?.classList.add('has-error');
    const hint = document.getElementById('err-' + field);
    if (hint) {
        // append text after the icon svg already inside the element
        const svg = hint.querySelector('svg');
        hint.textContent = '';
        if (svg) hint.appendChild(svg);
        hint.appendChild(document.createTextNode(' ' + message));
        hint.classList.add('visible');
    }
}

function clearNmiError(field) {
    document.getElementById(field)?.classList.remove('has-error');
    const hint = document.getElementById('err-' + field);
    if (hint) {
        const svg = hint.querySelector('svg');
        hint.textContent = '';
        if (svg) hint.appendChild(svg);
        hint.classList.remove('visible');
    }
}

// Inline error helpers for regular address fields
function setAddressError(id, message) {
    const el = document.getElementById(id);
    if (el) el.classList.add('has-error');
    const hint = document.getElementById('err-' + id);
    if (hint) hint.classList.add('visible');
}

function clearAddressError(id) {
    const el = document.getElementById(id);
    if (el) el.classList.remove('has-error');
    const hint = document.getElementById('err-' + id);
    if (hint) hint.classList.remove('visible');
}

// Validate address fields and return true if all pass
function validateAddressFields() {
    const fields = [
        { id: 'address',  label: 'Street address' },
        { id: 'city',     label: 'City' },
        { id: 'state',    label: 'State' },
        { id: 'zip_code', label: 'ZIP code' },
    ];

    let valid = true;
    fields.forEach(function (f) {
        const val = (document.getElementById(f.id)?.value || '').trim();
        if (!val) {
            setAddressError(f.id, f.label + ' is required');
            valid = false;
        } else {
            clearAddressError(f.id);
        }
    });
    return valid;
}

// Clear address errors on input
['address', 'city', 'state', 'zip_code'].forEach(function (id) {
    document.getElementById(id)?.addEventListener('input', function () {
        if (this.value.trim()) clearAddressError(id);
    });
});

// Fetch the invoice's form data, then inject Collect.js with the returned
// tokenization key and configure the hosted fields (SPA-style).
document.addEventListener("DOMContentLoaded", function () {
    if (!formDataUrl) {
        console.error("Missing form-data URL; cannot initialize payment form.");
        return;
    }

    fetch(formDataUrl, { headers: { Accept: "application/json" } })
        .then(function (res) { return res.json(); })
        .then(function (payload) {
            const data = payload?.data || payload;

            // A paid invoice is reported as expired too, so one message covers both.
            if (data?.expired) {
                Swal.fire({ title: "Link Expired", icon: "warning", text: "This payment link has expired." });
                return;
            }

            const publicKey = data?.public_key;
            if (!publicKey) {
                Swal.fire({ title: "Error", icon: "error", text: "Payment is not available for this invoice." });
                return;
            }

            injectCollectJs(publicKey, configureCollectJS);
        })
        .catch(function () {
            Swal.fire({ title: "Error", icon: "error", text: "Could not load the payment form. Please try again." });
        });
});

// Dynamically load Collect.js with the given tokenization key, then run onReady.
function injectCollectJs(publicKey, onReady) {
    const script = document.createElement("script");
    script.id = "cdn-nmi";
    script.src = "https://secure.nmi.com/token/Collect.js";
    script.setAttribute("data-tokenization-key", publicKey);
    script.setAttribute("data-variant", "inline");
    script.setAttribute("data-field-ccnumber-placeholder", "1234 5678 9012 3456");
    script.setAttribute("data-field-ccexp-placeholder", "MM / YY");
    script.setAttribute("data-field-cvv-placeholder", "CVV");
    // Collect.js does not always expose the global synchronously on load, so
    // poll briefly until CollectJS is ready before configuring.
    script.onload = function () { whenCollectJsReady(onReady); };
    script.onerror = function () {
        Swal.fire({ title: "Error", icon: "error", text: "Could not load the payment provider. Please try again." });
    };
    document.head.appendChild(script);
}

// Wait until the CollectJS global is available (up to ~5s) before running onReady.
function whenCollectJsReady(onReady) {
    const start = Date.now();
    (function poll() {
        if (typeof CollectJS !== "undefined" && CollectJS && typeof CollectJS.configure === "function") {
            onReady();
            return;
        }
        if (Date.now() - start > 5000) {
            Swal.fire({ title: "Error", icon: "error", text: "The payment form failed to initialize. Please refresh and try again." });
            return;
        }
        setTimeout(poll, 50);
    })();
}

function configureCollectJS() {
    CollectJS.configure({
        paymentType: "cc",
        variant: "inline",
        googleFont: "Inter",

        customCss: {
            "color":            "#0f172a",
            "font-size":        "14px",
            "font-family":      "Inter, system-ui, sans-serif",
            "background-color": "transparent",
            "border":           "0px none transparent",
            "padding":          "10px 13px",
            "margin":           "0px",
            "box-sizing":       "border-box",
            "width":            "100%",
            "height":           "42px",
            "outline":          "none",
            "outline-color":    "transparent",
            "box-shadow":       "none",
            "border-radius":    "9px",
        },
        invalidCss: {
            "color":        "#dc2626",
            "border":       "0px none transparent",
            "box-shadow":   "none",
            "outline":      "none",
            "outline-color": "transparent"
        },
        validCss: {
            "color":        "#059669",
            "border":       "0px none transparent",
            "box-shadow":   "none",
            "outline":      "none",
            "outline-color": "transparent"
        },
        focusCss: {
            "outline":          "none",
            "outline-width":    "0px",
            "outline-color":    "transparent",
            "border":           "0px none transparent",
            "box-shadow":       "none",
            "border-radius":    "9px"
        },

        fields: {
            ccnumber: { placeholder: "1234 5678 9012 3456" },
            ccexp:    { placeholder: "MM / YY" },
            cvv:      { placeholder: "CVV" },
        },

        // Real-time per-field validation feedback
        validationCallback: function (field, valid, message) {
            fieldValidity[field] = valid;

            if (valid) {
                clearNmiError(field);
            } else {
                const labels = { ccnumber: 'card number', ccexp: 'expiry date', cvv: 'security code' };
                setNmiError(field, message || ('Invalid ' + (labels[field] || field)));
                document.getElementById("payButton")?.removeAttribute("disabled");
                document.getElementById("loader-screen").style.display = "none";
            }
        },

        callback: function (response) {
            const cardType = response?.card?.type;

            // Card type restriction check
            if (cardType == null || (notAllowedCards && notAllowedCards.includes(cardType))) {
                const msg = cardType != null
                    ? cardType + " cards are not allowed. Please use another card."
                    : "Could not identify card type. Please try another card.";

                Swal.fire({ title: "Card Not Accepted", text: msg, icon: "error" });
                resetButton();
                return;
            }

            const _expDigits = String(response?.card?.exp || "").replace(/\D/g, "");
            const _cardNumber = String(response?.card?.number || "").replace(/\D/g, "");

            $.ajax({
                url: chargeUrl,
                data: {
                    payment_token:   response.token,
                    cardholder_name: $("#fname")?.val() || "Cardholder",
                    cc_type:         response?.card?.type,
                    last4:           _cardNumber.slice(-4),
                    exp_month:       _expDigits.slice(0, 2),
                    exp_year:        _expDigits.length >= 4 ? "20" + _expDigits.slice(2, 4) : "",
                    billing: {
                        address: $("#address")?.val(),
                        city:    $("#city")?.val(),
                        state:   $("#state")?.val(),
                        zip:     $("#zip_code")?.val(),
                    },
                },
                type: "post",
                success: function (data) {
                    resetButton(); // always hide loader first
                    if (data) {
                        Swal.fire({ title: "Thank you!", icon: "success", text: data.message, timer: 2200, timerProgressBar: true })
                            ?.then(() => {
                                const thankYouUrl = document.getElementById('thank-you-page-url')?.value;

                                if (thankYouUrl) {
                                    const url = new URL(thankYouUrl);
                                    
                                    url.searchParams.set('transaction_id', data.data?.transactionid || '');
                                    url.searchParams.set('name', data.data?.name || '');
                                    url.searchParams.set('auth_code', data.data?.authcode || '');
                                    url.searchParams.set('status', data.data?.responsetext || 'SUCCESS');
                                    url.searchParams.set('payment_token', GetParameterValues("payment_token") || '');
                                    
                                    window.location.href = url.toString();
                                    return;
                                }
                            });
                    } else {
                        Swal.fire({
                            title: "Payment Failed",
                            icon: "error",
                            text: (data.message || "Payment error") + (data.errors?.responsetext ? " — " + data.errors.responsetext : ""),
                        });
                    }
                },
                error: function (err) {
                    const res = err?.responseJSON;
                    resetButton(); // always hide loader first
                    Swal.fire({
                        title: "Error",
                        icon: "error",
                        text: (res?.message || "An error occurred.") + (res?.errors?.responsetext ? " — " + res.errors.responsetext : ""),
                    });
                },
            });
        },
    });
}

// Pay button click: validate address fields + NMI fields before letting CollectJS proceed
document.getElementById("payButton")?.addEventListener("click", function (e) {
    const addressOk = validateAddressFields();

    // Mark any still-empty NMI fields as errors
    let nmiOk = true;
    const nmiLabels = { ccnumber: 'card number', ccexp: 'expiry date', cvv: 'security code' };
    Object.keys(fieldValidity).forEach(function (field) {
        if (!fieldValidity[field]) {
            nmiOk = false;
            setNmiError(field, 'Please enter a valid ' + nmiLabels[field]);
        }
    });

    if (!addressOk || !nmiOk) {
        e.preventDefault();
        return;
    }

    // All valid — show loader (CollectJS fires its callback after startPaymentRequest via form submit)
    document.getElementById("payButton")?.setAttribute("disabled", true);
    document.getElementById("loader-screen").style.display = "flex";
});

function resetButton() {
    const btn = document.getElementById("payButton");
    if (btn) {
        btn.removeAttribute("disabled");
        btn.innerHTML = `
            <svg style="width:15px;height:15px;flex-shrink:0;" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round"
                      d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
            </svg>
            Pay Now
        `;
    }
    document.getElementById("loader-screen").style.display = "none";
}
