# 3. MongoDB Schemas — SmartInvoice Pro

All collections are tenant-scoped via `tenant_id` (except `tenants`, `plans`, `super_admin_*`). All have `created_at`, `updated_at`, `deleted_at` (soft delete), `created_by`, `updated_by` ObjectIds.

## tenants
```json
{
  "_id": ObjectId,
  "name": "Acme Pvt Ltd",
  "slug": "acme",                       // sub-domain
  "gstin": "29ABCDE1234F2Z5",
  "pan":   "ABCDE1234F",
  "logo_url": "https://...",
  "signature_url": "https://...",
  "email": "billing@acme.in",
  "mobile": "+91...",
  "address": { "line1":"", "line2":"", "city":"", "state":"", "state_code":"29", "pincode":"", "country":"IN" },
  "currency": "INR",
  "invoice_prefix": "ACME/2025-26/",
  "quotation_prefix": "QTN/2025-26/",
  "receipt_prefix": "RCPT/",
  "financial_year": "2025-26",
  "default_template_id": ObjectId,
  "branches": [ /* array of ObjectIds */ ],
  "subscription_id": ObjectId,
  "status": "active|trial|suspended|cancelled",
  "trial_ends_at": ISODate,
  "settings": {
    "auto_convert_quotation": true,
    "auto_send_invoice":      true,
    "admin_approval_required": false,
    "default_gst_rate": 18,
    "reminder_schedule": ["-3d","0d","+1d","+3d","weekly"]
  },
  "branding": { "primary_color":"#0F172A", "secondary_color":"#3B82F6", "font":"Inter" }
}
```
Indexes: `slug` (unique), `gstin`, `status`.

## branches
```json
{ "_id":ObjectId, "tenant_id":ObjectId, "name":"Mumbai HQ", "gstin":"...", "address":{...}, "is_default":true }
```

## users
```json
{
  "_id":ObjectId,
  "tenant_id":ObjectId|null,           // null for super_admin
  "branch_id":ObjectId|null,
  "name":"Rujal",
  "email":"r@acme.in",
  "email_verified_at":ISODate,
  "mobile":"+91...",
  "mobile_verified_at":ISODate,
  "password_hash":"bcrypt(...)",
  "two_factor": { "enabled":true, "secret":"enc:...", "recovery_codes":["enc:...",...] },
  "role_ids":[ObjectId, ...],
  "permissions":["invoice.create","quotation.approve",...],   // resolved cache
  "status":"active|suspended|invited",
  "last_login_at":ISODate, "last_login_ip":"...",
  "preferences":{ "theme":"system", "locale":"en" }
}
```
Indexes: `email`+`tenant_id` unique; `mobile`+`tenant_id`; `role_ids`.

## roles, permissions
```json
{ "_id":ObjectId, "tenant_id":ObjectId|null, "slug":"manager",
  "label":"Manager", "permissions":["invoice.*","quotation.*","client.*","report.view"] }
```

## sessions
```json
{ "_id":ObjectId, "user_id":ObjectId, "tenant_id":ObjectId, "jti":"uuid",
  "device":"Chrome / Win11", "ip":"...", "geo":"...", "created_at":..., "expires_at":..., "revoked_at":null }
```

## clients
```json
{
  "_id":ObjectId, "tenant_id":ObjectId, "branch_id":ObjectId|null,
  "name":"...", "company":"...", "contact_person":"...",
  "email":"...", "mobile":"...",
  "gstin":"...", "pan":"...",
  "billing_address":{...}, "shipping_address":{...},
  "notes":"...", "tags":[], "balance_outstanding":0,
  "stats":{ "invoices":0, "paid":0, "pending":0 }
}
```
Indexes: `tenant_id`+`email`, `tenant_id`+`gstin`, text index on `name,company`.

## products
```json
{
  "_id":ObjectId, "tenant_id":ObjectId,
  "name":"...", "sku":"...", "category":"...", "description":"...",
  "unit":"PCS", "hsn":"998314", "sac":null,
  "price":1000.00, "currency":"INR",
  "gst_rate":18,   // %
  "is_service":false,
  "variants":[ { "name":"Color/Size", "sku":"...", "price":1100, "stock":12 } ],
  "track_stock":false, "stock":0
}
```

## quotations
```json
{
  "_id":ObjectId, "tenant_id":ObjectId, "client_id":ObjectId, "branch_id":ObjectId|null,
  "number":"QTN/2025-26/00012", "ref":"...",
  "date":ISODate, "valid_until":ISODate,
  "status":"draft|sent|viewed|approved|rejected|expired",
  "with_gst":true, "place_of_supply":"29-Karnataka",
  "items":[
    { "product_id":ObjectId, "name":"...", "hsn":"998314", "qty":2, "unit":"PCS",
      "price":1000.00, "discount":50, "gst_rate":18,
      "taxable":1950, "cgst":175.5, "sgst":175.5, "igst":0, "total":2301 }
  ],
  "totals":{ "subtotal":2000, "discount":50, "taxable":1950,
             "cgst":175.5, "sgst":175.5, "igst":0, "round_off":0, "grand_total":2301 },
  "terms":"...", "notes":"...",
  "version":3, "history":[ {ts, by, snapshot} ],
  "viewed_at":ISODate, "view_count":0,
  "approval":{
     "method":"portal|whatsapp|email|otp",
     "approved_at":ISODate, "ip":"...", "device":"...", "user_agent":"...",
     "signature_url":"...", "otp_verified":true
  },
  "invoice_id":ObjectId|null,
  "pdf_url":"...", "share_token":"hex64"
}
```
Indexes: `tenant_id`+`number` unique; `tenant_id`+`status`; `share_token` unique sparse.

## invoices
```json
{
  "_id":ObjectId, "tenant_id":ObjectId, "client_id":ObjectId,
  "quotation_id":ObjectId|null, "branch_id":ObjectId|null,
  "number":"ACME/2025-26/00045",
  "type":"b2b|b2c|export|without_gst",
  "with_gst":true,
  "date":ISODate, "due_date":ISODate,
  "place_of_supply":"29-Karnataka",
  "reverse_charge":false,
  "items":[ ... same shape as quotation ... ],
  "totals":{ ... },
  "tax_summary":[
    { "hsn":"998314", "taxable":1950, "rate":18, "cgst":175.5, "sgst":175.5, "igst":0 }
  ],
  "status":"draft|pending|partial|paid|overdue|cancelled",
  "paid_amount":0, "balance":2301,
  "currency":"INR", "exchange_rate":1,
  "pdf_url":"...", "qr_url":"...",
  "payment_link":"https://pay.smartinvoice.app/i/<token>",
  "share_token":"hex64",
  "template_id":ObjectId,
  "credit_notes":[ObjectId,...],
  "recurring":{ "enabled":false, "cron":"0 0 1 * *", "next_run":ISODate, "child_of":null },
  "reminders_paused":false,
  "audit":[ {event, by, ts, ip} ]
}
```

## payments
```json
{
  "_id":ObjectId, "tenant_id":ObjectId, "invoice_id":ObjectId,
  "amount":2301, "currency":"INR",
  "method":"upi|razorpay|stripe|bank|cash",
  "provider_ref":"pay_NXxxxxx", "utr":"...",
  "status":"initiated|success|failed|refunded",
  "paid_at":ISODate, "reconciled_at":ISODate,
  "receipt_id":ObjectId|null,
  "raw":{...}     // raw webhook
}
```

## receipts
```json
{
  "_id":ObjectId, "tenant_id":ObjectId, "invoice_id":ObjectId, "payment_id":ObjectId,
  "number":"RCPT/2025-26/00099",
  "amount":2301, "date":ISODate,
  "pdf_url":"...", "share_token":"hex64"
}
```

## templates
```json
{
  "_id":ObjectId, "tenant_id":ObjectId,
  "kind":"invoice|email|whatsapp",
  "key":"minimal_white|corporate_blue|...",
  "label":"Minimal White",
  "subject":"...", "body":"<html>...</html>",  // for email
  "blade_view":"invoices.templates.minimal_white", // for invoice
  "variables":["company_logo","client_name","invoice_no","amount","pdf","payment_link"],
  "is_default":true
}
```

## reminders
```json
{ "_id":ObjectId, "tenant_id":ObjectId, "invoice_id":ObjectId,
  "rules":[ {offset:"-3d", channels:["whatsapp","email"]}, ... ],
  "fired":[ {offset, ts, ok} ], "paused":false }
```

## audit_logs (immutable)
```json
{ "_id":ObjectId, "tenant_id":ObjectId, "user_id":ObjectId,
  "entity":"invoice", "entity_id":ObjectId, "event":"created|approved|sent|paid|...",
  "diff":{...}, "ip":"...", "ua":"...", "ts":ISODate }
```

## subscriptions, plans
```json
plans: { "_id":ObjectId, "key":"starter|professional|enterprise",
         "price_inr_mo":499, "limits":{ "users":5,"invoices_mo":200,"clients":1000,"branches":1,"whatsapp_mo":500 } }

subscriptions: { "_id":ObjectId, "tenant_id":ObjectId, "plan_key":"professional",
                 "status":"trial|active|past_due|cancelled",
                 "current_period_start":ISODate, "current_period_end":ISODate,
                 "provider":"razorpay|stripe", "provider_ref":"...", "trial_ends_at":ISODate }
```
