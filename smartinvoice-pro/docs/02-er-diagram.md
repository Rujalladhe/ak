# 2. ER Diagram (MongoDB collections)

Mongo is document-oriented, but relationships are still modelled by ObjectId references. Embedded sub-documents are used where lifecycle is shared (invoice line items, GST breakup, address blocks).

```
┌───────────────┐ 1     N ┌───────────────┐ 1     N ┌───────────────┐
│   tenants     │────────▶│    users      │────────▶│   sessions    │
└──────┬────────┘         └──────┬────────┘         └───────────────┘
       │1                        │N
       │                         ▼
       │N                ┌───────────────┐
       ├────────────────▶│  audit_logs   │
       │                 └───────────────┘
       │N
       ├────────▶ branches
       │N
       ├────────▶ roles ─┐  N:N  ┌── permissions
       │N                └──users_roles──┘
       │N
       ├────────▶ clients   1 ── N quotations / invoices
       │N
       ├────────▶ products
       │N
       ├────────▶ quotations ──── version_history (embedded)
       │N                  │ approval (embedded: source/ip/device/signature)
       │                   ▼
       │N           ┌───────────────┐
       ├────────────│   invoices    │── items[] (embedded)
       │            └──────┬────────┘── tax_summary{} (embedded)
       │                   │1
       │                   ├── N payments
       │                   └── N receipts
       │N
       ├────────▶ subscription, plan
       │N
       ├────────▶ templates (invoice / email / whatsapp)
       │N
       └────────▶ reminders, webhook_logs, files
```

## Collections summary

| Collection            | Purpose                                                           |
|-----------------------|-------------------------------------------------------------------|
| `tenants`             | One per company (multi-branch capable)                            |
| `branches`            | Branch under tenant                                               |
| `users`               | App users (tenant-scoped except Super Admin)                      |
| `roles`               | Roles per tenant, with permission slugs                           |
| `sessions`            | Active devices, JWT JTIs, IP, UA                                  |
| `clients`             | CRM contacts                                                      |
| `products`            | Catalog (HSN/SAC, unit, GST rate, variants[])                     |
| `quotations`          | Quotation header + line items + approval block                    |
| `invoices`            | Invoice header + line items + tax summary                         |
| `payments`            | Payment txns (UPI/Razorpay/Stripe/Bank)                           |
| `receipts`            | Generated receipt docs                                            |
| `files`               | Stored PDFs / logos (URL + checksum)                              |
| `templates`           | Invoice / Email / WhatsApp templates                              |
| `reminders`           | Scheduled reminder rules per invoice                              |
| `webhook_logs`        | Inbound payment & WA webhooks                                     |
| `audit_logs`          | Immutable activity ledger                                         |
| `activity_logs`       | App actions (login, edit, delete, export)                         |
| `subscriptions`       | Per-tenant plan + status + Razorpay/Stripe ref                    |
| `plans`               | Available SaaS plans                                              |
| `gst_returns`         | GSTR-1 / GSTR-3B export snapshots                                 |
