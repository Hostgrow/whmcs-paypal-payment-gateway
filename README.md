# PayPal Payment Gateway for WHMCS

**A WHMCS payment gateway module to accept PayPal payments on WHMCS invoices through PayPal Checkout (Orders v2 API). Built by HOSTGROW.**

![WHMCS](https://img.shields.io/badge/WHMCS-8.x-1f6feb)
![PHP](https://img.shields.io/badge/PHP-7.4%2B-777bb4)
![Version](https://img.shields.io/badge/version-1.0.0-16a34a)
![Currency](https://img.shields.io/badge/currency-USD%20%7C%20EUR%20%7C%20…-f59e0b)

Upload the files, activate **PayPal** in WHMCS, paste your PayPal credentials, and your clients can pay invoices with PayPal. You don't need to edit any code.

> **Download:** get `whmcs-paypal-payment-gateway-v1.0.0.zip` from the **Releases** page of this repository, extract it in your WHMCS root folder, then follow Installation below. The module is free (MIT); you only need your own PayPal merchant account.
>
> **More free WHMCS payment gateways by HOSTGROW:** [Razorpay](https://github.com/Hostgrow/whmcs-razorpay-payment-gateway), [PhonePe](https://github.com/Hostgrow/whmcs-phonepe-payment-gateway), [PayU](https://github.com/Hostgrow/whmcs-payu-payment-gateway), [Cashfree](https://github.com/Hostgrow/whmcs-cashfree-payment-gateway), [Instamojo](https://github.com/Hostgrow/whmcs-instamojo-payment-gateway), [Stripe](https://github.com/Hostgrow/whmcs-stripe-payment-gateway), [Paytm](https://github.com/Hostgrow/whmcs-paytm-payment-gateway), [CCAvenue](https://github.com/Hostgrow/whmcs-ccavenue-payment-gateway). Also see [WABA by Hostgrow for WHMCS](https://github.com/Hostgrow/hostgrowwaba-whmcs) and [HOSTGROW SMS for WHMCS](https://github.com/Hostgrow/hostgrowsms-whmcs).

---

## Contents

1. [Features](#features)
2. [How it works](#how-it-works)
3. [Requirements](#requirements)
4. [Installation](#installation)
5. [Configuration](#configuration)
6. [Getting your PayPal credentials](#getting-your-paypal-credentials)
7. [Currency](#currency)
8. [Test payment](#test-payment)
9. [Going live](#going-live)
10. [What the customer sees](#what-the-customer-sees)
11. [How payments are verified](#how-payments-are-verified)
12. [No duplicate payments](#no-duplicate-payments)
13. [Logs](#logs)
14. [PayPal API used](#paypal-api-used)
15. [File structure](#file-structure)
16. [Security](#security)
17. [Troubleshooting](#troubleshooting)
18. [Upgrading, deactivating and removing](#upgrading-deactivating-and-removing)
19. [FAQ](#faq)
20. [Changelog](#changelog)
21. [Support](#support)
22. [License](#license)

---

## Features

- **Pay Now button on every invoice.** Clients click **Pay Now (PayPal)** on the invoice page. The customer is sent to PayPal to approve the payment, and the module captures it when the customer comes back.
- **Amount always comes from WHMCS.** Only the invoice ID leaves the browser. The module reads the balance from WHMCS on the server, so the amount cannot be changed by the customer.
- **Server-side verification.** The payment is confirmed with PayPal before the invoice is marked paid (see [How payments are verified](#how-payments-are-verified)).
- **Amount and currency check.** If the paid amount does not match the invoice balance, nothing is applied and the log says *Amount Mismatch*.
- **No duplicate payments.** The same transaction is never applied twice, even if the customer refreshes the page.
- **Works with "Convert To For Processing".** Bill clients in any WHMCS currency and charge in the gateway currency.
- **Clear result pages in English.** *Payment Successful*, *Payment Failed* or *Payment Pending*, then an automatic redirect to the client area.
- **Test mode for safe testing**, and separate live credentials.
- **Full logging.** Every result in the Gateway Transaction Log; every API call in the Module Log with secrets masked.
- **Plays well with other gateways.** Each gateway is a separate module and they can all be active together.
- **Shows in Apps & Integrations** with its name, description and developer (from `whmcs.json`).

---

## How it works

```mermaid
sequenceDiagram
    participant C as Customer browser
    participant W as WHMCS
    participant M as Module (pay.php)
    participant G as PayPal
    participant CB as Module (callback)
    W->>M: POST pay.php (invoice ID only)
    M->>G: POST /v1/oauth2/token
    M->>G: POST /v2/checkout/orders (custom_id = invoice ID)
    G-->>M: payer-action link
    M->>C: Redirect to PayPal
    C->>G: Customer approves
    G->>CB: Customer returns: callback?token=ORDER_ID
    CB->>G: GET order, POST /capture
    CB->>W: addInvoicePayment() → invoice Paid
```

1. The client opens an unpaid invoice whose payment method is **PayPal** and clicks **Pay Now (PayPal)**.
2. The browser posts only the **invoice ID** to `pay.php`. The module checks that the invoice is unpaid, uses this payment method and belongs to the signed-in client.
3. The module reads the **balance** from WHMCS, converts it if *Convert To For Processing* is set, and starts the payment with PayPal.
4. The client pays on PayPal.
5. PayPal sends the client back to the module's callback file. The module **verifies the payment with PayPal** and checks the amount.
6. The module calls WHMCS `addInvoicePayment()`. WHMCS marks the invoice paid and runs its usual steps: service activation, emails and receipts.
7. The client sees a result page and is sent to the client area (`clientarea.php`).

---

## Requirements

| Item | Needed |
|---|---|
| WHMCS | 8.x |
| PHP | 7.4 or newer, with the **cURL**, **OpenSSL** and **JSON** extensions |
| WHMCS System URL | Public **HTTPS** address (System Settings → General Settings → *WHMCS System URL*). All return URLs are built from it. |
| Outgoing HTTPS | WHMCS server → PayPal API (port 443) |
| PayPal account | Active merchant account with API credentials |

---

## Installation

1. **Download** the latest release zip from the **Releases** page, or clone this repository.
2. **Upload** the `modules` folder into your WHMCS root folder (where `configuration.php` is). The files go here:

   ```
   <your-whmcs>/modules/gateways/paypalpay.php
   <your-whmcs>/modules/gateways/paypalpay/
   <your-whmcs>/modules/gateways/callback/paypalpay.php
   ```

   If you use the release zip, extract it in the WHMCS root folder. It already contains `modules/gateways/…`. No existing WHMCS file is replaced.

3. In WHMCS admin open **System Settings → Payment Gateways** (WHMCS 7: *Setup → Payments → Payment Gateways*).
4. Open the **All Payment Gateways** tab and click **PayPal**. It moves to *Manage Existing Gateways*.
5. Fill in the settings (next section) and click **Save Changes**.
6. Make a small test invoice, open it in the client area and pay it (see [Test payment](#test-payment)).

---

## Configuration

Go to **System Settings → Payment Gateways → Manage Existing Gateways → PayPal**.

| Setting | Required | What to enter |
|---|---|---|
| **Show on Order Form** | No | WHMCS setting. Tick to offer the gateway at checkout. |
| **Display Name** | Yes | The name clients see, e.g. `PayPal` or `UPI / Cards (PayPal)`. |
| **Client ID** | Yes | developer.paypal.com → **Apps & Credentials** → your app. |
| **Secret** | Yes | Shown with the Client ID. |
| **Sandbox Mode** | — | Tick to use `api-m.sandbox.paypal.com`. Untick for live. |
| **Convert To For Processing** | If needed | WHMCS setting. See [Currency](#currency). |

**Sandbox Mode ticked = sandbox, unticked = live.** Use credentials from the matching tab (Sandbox / Live) on developer.paypal.com.

---

## Getting your PayPal credentials

1. Sign in to developer.paypal.com.
2. Open **Apps & Credentials**, choose the **Sandbox** or **Live** tab, and create an app (type *Merchant*).
3. Copy the **Client ID** and **Secret**.

Keep the secret values private. They are stored in the WHMCS gateway settings and are masked in the Module Log.

---

## Currency

PayPal does **not** support domestic INR payments. Set **Convert To For Processing** to a PayPal currency such as **USD**. The module charges the converted amount and marks the full invoice paid.

How conversion works:

- In the gateway settings, **Convert To For Processing** picks the currency sent to the gateway.
- The module converts the invoice balance with the WHMCS exchange rate (System Settings → Currencies).
- After a verified payment, the **full invoice balance** is applied in the client's own currency.

---

## Test payment

1. Put **Test Mode** on and enter test credentials in the gateway settings.
2. Create a small invoice for a test client (Billing → Create Invoice), with this gateway as the payment method.
3. Log in as the client (or use *Login as Client*), open the invoice and click **Pay Now (PayPal)**.
4. Pay with a **personal (buyer) sandbox account** from developer.paypal.com → Sandbox → Accounts.
5. You should see **Payment Successful**, and the invoice should be **Paid**.
6. Check **Billing → Gateway Transaction Log**: there should be a *Success* row.

---

## Going live

- [ ] Test Mode is **off** and **live** credentials are saved
- [ ] WHMCS System URL is your public **https://** address
- [ ] **Convert To For Processing** is set (e.g. USD) and WHMCS exchange rates are up to date (System Settings → Currencies → Update Exchange Rates).
- [ ] A small real payment works and the invoice is marked paid (refund it afterwards in the gateway dashboard)
- [ ] Module debug logging is switched off again (Utilities → Logs → Module Log)

---

## What the customer sees

| When | What the client sees |
|---|---|
| Invoice page | A **Pay Now (PayPal)** button. |
| Starting the payment | The customer is sent to PayPal to approve the payment, and the module captures it when the customer comes back. |
| Paid and verified | **Payment Successful** page, then redirect to the client area. |
| Failed, cancelled or amount mismatch | **Payment Failed** page, with a note to contact support if money was debited. |
| Not final yet | **Payment Pending** page. The invoice is updated when the payment is confirmed. |
| Problem before payment starts | **Unable to Start Payment** page with a short reason and a **Back to Client Area** button. Details for the admin go to the Activity Log. |

Result pages redirect after 5 seconds to `{WHMCS System URL}clientarea.php`, for example `https://billing.example.com/clientarea.php`.

---

## How payments are verified

The invoice is marked paid only when every check passes:

1. The order is fetched from PayPal; the invoice comes from its `custom_id`.
2. The order is **captured** by the module. The order and capture must both be `COMPLETED`.
3. The capture **amount and currency** must equal the converted invoice balance.
4. Each order has a unique PayPal `invoice_id`, and requests use `PayPal-Request-Id`, so retries do not double-charge.

Order IDs look like `INV147T179727609838`: `INV` + WHMCS invoice ID + `T` + time. You can search for them in the gateway dashboard.

---

## No duplicate payments

Before applying a payment, the module checks whether the PayPal transaction ID is already recorded in WHMCS. If it is, nothing is added. This protects you when the customer refreshes the result page, presses Back, or the gateway calls the callback more than once.

If a payment arrives for an invoice that is already paid (for example the client paid twice in two tabs), it is **not** applied and the log shows *Paid But Invoice Not Unpaid* so you can refund or credit it.

---

## Logs

| Where | What it shows |
|---|---|
| **Billing → Gateway Transaction Log** | Result of every callback (statuses below). |
| **Utilities → Logs → Module Log** | Every PayPal API request and response. Turn on *Enable Debug Logging* first. Secrets are masked. |
| **Utilities → Logs → Activity Log** | Why a payment could not start (missing keys, wrong currency …). |

Gateway Transaction Log statuses:

| Status | Meaning |
|---|---|
| `Success` | Capture completed and applied. |
| `Pending (PayPal review)` | PayPal holds the capture for review. Add the payment by hand once PayPal completes it. |
| `Failure` | The order was not approved or the capture failed. |
| `Error: auth` | The module could not get an access token. |
| `Error: order/invoice not found` | The order could not be fetched or had no invoice. |
| `Error: token missing` | The return URL did not contain the order token. |
| `Amount Mismatch` | Paid amount or currency differs from the invoice balance. Nothing was applied. |
| `Paid But Invoice Not Unpaid` | Payment received for an invoice that is no longer unpaid. Review and refund or credit. |

---

## PayPal API used

| Purpose | Method and URL |
|---|---|
| Access token | `POST https://api-m.paypal.com/v1/oauth2/token` |
| Create order | `POST https://api-m.paypal.com/v2/checkout/orders` |
| Get order | `GET https://api-m.paypal.com/v2/checkout/orders/{id}` |
| Capture | `POST https://api-m.paypal.com/v2/checkout/orders/{id}/capture` |
| Sandbox base | `https://api-m.sandbox.paypal.com` |

URLs that the module gives to the gateway (you don't need to enter them anywhere unless noted):

| URL | Address |
|---|---|
| Return URL (set automatically) | `https://YOUR-WHMCS/modules/gateways/callback/paypalpay.php?token=…` |

---

## File structure

```
modules/gateways/
├── paypalpay.php                # Settings, "Pay Now" button, gateway helpers
├── paypalpay/
│   ├── pay.php             # Starts the payment (amount from the invoice)
│   ├── pg_helper.php       # Shared helper: invoice lookup, currency, apply payment, pages, logging
│   └── whmcs.json          # Module metadata for Apps & Integrations
└── callback/
    └── paypalpay.php            # Receives the result from PayPal, verifies it, marks the invoice paid
```

`pg_helper.php` is the same in every HOSTGROW gateway module, so you can install several of them together.

---

## Security

- **Amount from the server:** the browser sends only the invoice ID. The amount is never read from the browser.
- **Verified with PayPal:** a return URL or posted status is never trusted on its own.
- **Owner check:** a signed-in client cannot start a payment for another client's invoice.
- **Payment method check:** a payment can start only for invoices that use this gateway.
- **Constant-time comparison** for signatures and hashes (`hash_equals`).
- **Secrets masked** in the Module Log.
- **Output escaping** on every page the module shows.
- **HTTPS** for every API call, with connect and request timeouts.

---

## Troubleshooting

Look at **Billing → Gateway Transaction Log** first, then the **Module Log** with debug logging on.

| Message / symptom | Meaning | Fix |
|---|---|---|
| *Module Not Activated* | The gateway is not activated. | Activate it in Payment Gateways. |
| *This payment method is not selected for this invoice* | The invoice uses another payment method. | Choose this method on the invoice page, or change it on the invoice in admin. |
| *This payment method is not configured yet* | Credentials are missing. | See Activity Log for which field, and fill it in. |
| *PayPal authentication failed* | Wrong Client ID / Secret, or sandbox credentials in live mode. | Match the credentials to the Sandbox Mode setting. |
| *Unable to create the PayPal order: … CURRENCY_NOT_SUPPORTED* | Invoice currency is INR or another unsupported currency. | Set **Convert To For Processing = USD**. |
| Amount Mismatch in the log | Exchange rate or invoice changed between start and return. | Check the payment in PayPal and add it by hand. |
| *Amount Mismatch* in the log | The invoice changed between the start and the end of the payment, or the exchange rate changed. | Compare amounts in the log and add the payment by hand. |
| Callback returns 403 / 404 | Firewall, ModSecurity or Cloudflare blocks the callback, or the file was not uploaded. | Check `modules/gateways/callback/paypalpay.php` exists and is not blocked. |
| Testing on localhost | The gateway cannot reach localhost. | Test on a public HTTPS domain (or a tunnel such as cloudflared). |

---

## Upgrading, deactivating and removing

- **Upgrade:** replace the files in `modules/gateways/` with the new release. Settings are kept.
- **Deactivate:** System Settings → Payment Gateways → Manage Existing Gateways → **PayPal** → *Deactivate*. WHMCS asks which gateway should take over its invoices.
- **Remove completely:** deactivate, then delete `modules/gateways/paypalpay.php`, the `modules/gateways/paypalpay/` folder and `modules/gateways/callback/paypalpay.php`.

---

## FAQ

**Does it store card or bank details?**  
No. The client pays on PayPal. WHMCS and this module never see card numbers or bank logins.

**Why is the module called `paypalpay`?**  
WHMCS ships its own `paypal` and `paypalcheckout` modules. A different name avoids overwriting them. Customers still see **PayPal**.

**Does it support PayPal subscriptions?**  
No. Version 1.0 takes one-time payments.

**Will a client be charged twice if they refresh the page?**  
No. See [No duplicate payments](#no-duplicate-payments).

**Does it support refunds from WHMCS?**  
Not in version 1.0. Refund in the PayPal dashboard and record it in WHMCS.

**Does it support automatic recurring charges?**  
No. Clients pay each invoice. WHMCS emails a payment link for each new invoice as usual.

---

## Changelog

### 1.0.0
- First public release: PayPal payments for WHMCS invoices, server-side verification, amount check, duplicate protection, currency conversion, English result pages with redirect to the client area, Gateway / Module / Activity logging, Apps & Integrations metadata.

---

## Support

- Website: [hostgrow.in](https://hostgrow.in/)
- Phone / WhatsApp: +91 79054 45686
- Bugs and feature requests: open an issue in this repository. Include your WHMCS and PHP versions, and the matching row from the Gateway Transaction Log (hide names, emails, phone numbers and keys).

PayPal account questions (activation, KYC, settlements, whitelisting) are handled by PayPal support.

---

## License

Released under the [MIT License](LICENSE). You can use, change and share it freely.

PayPal is a trademark of its owner. This module is not made or endorsed by PayPal.
