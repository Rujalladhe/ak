# 10. WhatsApp Cloud API Templates

These templates must be submitted to and approved by Meta before use. Once approved, the platform invokes them via `WhatsappService::sendTemplate()`.

## quotation_generated
- Category: UTILITY  · Language: en
- Body:
  ```
  Hi {{1}}, quotation {{2}} for ₹ {{3}} is ready. Please review and approve.
  Valid until {{4}}.
  ```
- Buttons:
  - URL — `View & Approve` → `https://portal.smartinvoice.app/q/{token}`

## invoice_generated
- Category: UTILITY
- Header: DOCUMENT (PDF)
- Body:
  ```
  Hi {{1}}, your invoice {{2}} for ₹ {{3}} is generated. Due on {{4}}.
  Scan the QR or tap below to pay.
  ```
- Buttons:
  - URL — `Pay Now` → `https://pay.smartinvoice.app/{token}`
  - URL — `View Invoice` → `https://portal.smartinvoice.app/i/{token}`

## invoice_due_reminder
- Category: UTILITY
- Body:
  ```
  Reminder: invoice {{2}} of ₹ {{3}} is due {{4}}. Tap to pay.
  ```
- Buttons:
  - URL — `Pay Now`

## payment_received
- Category: UTILITY
- Header: DOCUMENT (PDF) — receipt
- Body:
  ```
  Thank you {{1}}! Payment of ₹ {{2}} received against invoice {{3}}.
  Receipt {{4}} attached.
  ```

## otp_login
- Category: AUTHENTICATION · Language: en
- Body: `{{1}} is your SmartInvoice OTP. Do not share.`
- Footer: `Valid for 5 minutes.`
