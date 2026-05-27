# 11. Payment QR Flow

## 11.1 What's encoded
The QR encodes a **UPI deep-link** (NPCI URI scheme):

```
upi://pay?pa={merchant_vpa}
        &pn={merchant_display_name}
        &tn=Invoice%20{invoice_number}
        &am={amount}
        &cu=INR
        &tr={invoice_id}            # transaction-reference (≤35 chars)
```

When the customer scans this with any UPI app (GPay, PhonePe, Paytm, BHIM…), the app pre-fills the merchant, amount, and a reference id. The customer authorises the payment — funds settle to the configured VPA.

## 11.2 Where it's generated
`app/Services/Payment/PaymentQrService.php`
- Called synchronously inside `InvoiceService::create()` so each new invoice gets a `qr_url` and `payment_link`.
- Image: 420 × 420 px PNG, stored under `storage/app/pdfs/qr/{tenant}/{invoice}.png`.
- Library: `endroid/qr-code` (M-quality error correction by default).

## 11.3 End-to-end
```
Quotation approved → InvoiceService::create()
   ├─ GstService::compute()
   ├─ NumberingService::next()
   ├─ PdfService::renderInvoice()
   └─ PaymentQrService::generateForInvoice()   ──┐
                                                 ▼
                       Embedded inside the PDF (`{{ $invoice->qr_url }}`)
                       Sent via WhatsApp (image message + caption)
                       Shown on /pay/{token} portal page

Customer scans → UPI app → bank → settles to merchant VPA
   ▼
Razorpay/PSP webhook hits POST /webhooks/razorpay
   ├─ verify HMAC (X-Razorpay-Signature)
   ├─ create Payment record
   ├─ InvoiceService::markPaid()
   ├─ ReceiptService::generate()   → Receipt PDF
   └─ event(InvoicePaid)
        ├─ Send receipt WhatsApp + Email
        └─ Auto-reconciliation (utr / provider_ref ↔ invoice)
```

## 11.4 Partial payments
- `payments[*]` are stored individually with `paid_at` and `provider_ref`.
- `Invoice.balance` is decremented atomically; status moves `pending → partial → paid`.
- Each payment yields one Receipt — pricing on the receipt = that single payment's amount, not the full invoice.

## 11.5 Reconciliation
- Bank-statement CSV import (planned) matches by UTR.
- Razorpay/Stripe webhooks already auto-reconcile.
- Manual override via `POST /payments` (method = `bank|cash`).
