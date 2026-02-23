# Tupate M-Pesa Gateway

WooCommerce payment gateway for **Safaricom M-Pesa Buy Goods (Till)** — built for Tupate Learnings (Kenya).

## How it works

1. Customer selects **M-Pesa** at checkout and enters their phone number.
2. Plugin initiates an **STK Push** (Lipa na M-Pesa) via the Daraja API.
3. Customer receives a payment prompt on their phone and enters their PIN.
4. Safaricom calls back your site's webhook URL with the result.
5. Order is marked **Processing** on success or **Failed** on cancellation/error.

## Setup

### 1 — Daraja API credentials

1. Create an account at <https://developer.safaricom.co.ke>.
2. Create an app and note the **Consumer Key** and **Consumer Secret**.
3. Under "Lipa na M-Pesa Online", copy the **Online Passkey**.
4. For production, submit for Go-Live on the portal and use your real Till Number.

### 2 — Plugin settings

Go to **WooCommerce → Settings → Payments → M-Pesa** and fill in:

| Setting          | Value                                                      |
|------------------|------------------------------------------------------------|
| Environment      | Sandbox (testing) or Production (live)                     |
| Till Number      | `323253` (or your production till)                         |
| Consumer Key     | From Daraja portal                                         |
| Consumer Secret  | From Daraja portal                                         |
| Passkey          | From Daraja portal (Lipa na M-Pesa Online passkey)         |

### 3 — Callback / Webhook URL

Safaricom needs to reach your site. The callback URL is automatically set to:

```
https://your-domain.co.ke/?wc-api=tupate_mpesa_callback
```

> **Local development:** Safaricom cannot reach `localhost`. Use [ngrok](https://ngrok.com) or a tunnel to expose your local site during testing:
> ```
> ngrok http 80
> ```
> Then temporarily update your site URL in WordPress (Settings → General) to the ngrok URL.

## File structure

```
tupate-mpesa-gateway/
├── tupate-mpesa-gateway.php       Main plugin file & bootstrap
├── includes/
│   ├── class-wc-gateway-mpesa.php WooCommerce gateway (settings, checkout fields, process_payment)
│   ├── class-mpesa-api.php        Daraja REST API client (OAuth token, STK Push, query)
│   └── class-mpesa-webhook.php    Safaricom callback handler
└── assets/
    └── images/
        └── mpesa-logo.png         (add manually — see README.txt)
```

## Order statuses

| Event                   | WooCommerce status |
|-------------------------|--------------------|
| STK Push sent           | On Hold            |
| Payment confirmed       | Processing         |
| Payment failed/cancelled| Failed             |

## Debugging

Enable **Debug Log** in the gateway settings. Logs appear at:
**WooCommerce → Status → Logs** — filter by `tupate-mpesa`.

## Notes

- M-Pesa requires **whole shillings** — order totals are rounded up with `ceil()`.
- Only **KES** currency orders are accepted.
- The OAuth token is cached in a WordPress transient for 55 minutes to minimise API calls.
- Stock is reduced immediately on STK Push; if payment fails WooCommerce's native order cancellation hook will restore it.
