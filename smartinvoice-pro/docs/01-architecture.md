# 1. Architecture — SmartInvoice Pro

## 1.1 Principles
- **Multi-tenant SaaS** with row-level (`tenant_id`) isolation enforced by global query scopes + middleware.
- **API-first**: every UI action goes through versioned REST endpoints (`/api/v1/...`).
- **Event-driven**: domain events (`QuotationApproved`, `InvoicePaid`) trigger queued listeners (auto-convert, send WA, generate receipt).
- **Queue-based** via Redis (`high`, `default`, `pdf`, `whatsapp`, `email`, `reminders`).
- **Microservice-ready**: services are isolated under `app/Services/*` with explicit interfaces; can be carved out into separate workers without refactor.
- **Stateless API**: JWT auth, no server-side session for the app itself (sessions tracked separately for device management).

## 1.2 High-level diagram
```
                        ┌─────────────────────┐
                        │      Clients        │
                        │  React SPA / Mobile │
                        └──────────┬──────────┘
                                   │ HTTPS / JWT
                        ┌──────────▼──────────┐
                        │   Nginx (TLS, WAF)  │
                        └──────────┬──────────┘
                                   │
                        ┌──────────▼──────────┐
                        │   Laravel API       │   horizontally scaled (PHP-FPM)
                        │   - Auth/JWT/RBAC   │
                        │   - Tenant scope    │
                        │   - REST v1         │
                        └────┬────────┬───────┘
                             │        │
              ┌──────────────┘        └──────────────┐
              │                                      │
   ┌──────────▼─────────┐                ┌───────────▼──────────┐
   │   MongoDB cluster  │                │   Redis (queues +    │
   │  (replica set)     │                │   cache + locks)     │
   └──────────┬─────────┘                └───────────┬──────────┘
              │                                      │
              │              ┌───────────────────────┴────────────────┐
              │              │                                        │
   ┌──────────▼─────┐   ┌────▼─────────┐   ┌──────────────┐   ┌──────▼──────┐
   │  S3 / Local FS │   │ PDF Worker   │   │ WA Worker    │   │ Email Worker│
   │  (PDFs, logos) │   │ (Snappy/dompdf)  │ (Cloud API)  │   │ (SMTP/SES)  │
   └────────────────┘   └──────────────┘   └──────────────┘   └─────────────┘
```

## 1.3 Logical layers
| Layer        | Responsibility                                                            |
|--------------|---------------------------------------------------------------------------|
| Controller   | HTTP shape — validates, calls Service, returns Resource                   |
| Service      | Business logic, transactions, side-effect orchestration                   |
| Repository   | Mongo persistence; tenant scope; query helpers                            |
| Model        | Schema definition, casts, relations, scopes                               |
| Job          | Async unit-of-work (`SendInvoiceWhatsApp`, `GenerateInvoicePdf`)          |
| Event/Listener | Domain event broadcasting & cross-cutting handlers                      |
| Mail/Notification | Channel-specific delivery templates                                  |

## 1.4 Multi-tenancy
- **Tenant identity** = `tenant_id` (Mongo ObjectId of the Company).
- **JWT** carries `sub`, `tenant_id`, `roles`, `permissions`, `jti` (for revocation).
- **`EnsureTenantScope` middleware** binds `app('tenant')` from the token.
- **`BelongsToTenant` trait** adds:
  - global query scope filtering by `tenant_id`,
  - automatic injection on `creating` event.
- **Sub-domain or path-based**: `acme.smartinvoice.app` or `/t/acme/...` both supported (resolver picks one).
- **Branches**: a tenant has many `branches`; a document has optional `branch_id` for further partitioning.

## 1.5 Security architecture
- JWT (HS256 dev / RS256 prod), 15-min access, 30-day refresh w/ rotation + revocation list in Redis.
- bcrypt (12 rounds), pepper from env.
- Argon2id available for new tenants (toggle).
- 2FA: TOTP (`pragmarx/google2fa`) + backup codes.
- RBAC: roles {`super_admin`, `company_admin`, `manager`, `staff`, `accountant`} with permission strings (`invoice.create`, `quotation.approve`, ...).
- Rate limiting per IP + per tenant + per user (`throttle:api`).
- CSRF — only on session routes (web/SPA); API uses JWT.
- XSS — all rendered email/HTML escaped; CSP headers from Nginx.
- SQL injection — parameterised everywhere; Mongo NoSQL injection prevented by typed casts & validators.
- Encryption at rest — Mongo storage engine encrypted; sensitive PII (PAN/GST) encrypted with Laravel `Crypt` before save.
- Audit logs immutable (append-only collection with TTL of 365d, then S3 archive).

## 1.6 Event flow — Quotation approved → Invoice → Payment
```
POST /api/v1/portal/quotations/{id}/approve
   │
   ▼
QuotationApprovalService::approve()
   │  (records source/IP/device/signature/timestamp)
   ▼
Quotation.status = "approved"  → fires event QuotationApproved
   │
   ├─▶ Listener: AutoConvertToInvoiceListener   (queue: high)
   │       └─▶ InvoiceService::createFromQuotation()
   │              ├─▶ GstService::compute()
   │              ├─▶ NumberingService::nextInvoiceNumber()
   │              ├─▶ PdfService::renderInvoice()
   │              ├─▶ PaymentQrService::generate()
   │              └─▶ fires InvoiceGenerated
   │
   ├─▶ Listener: SendQuotationApprovedEmail
   └─▶ Listener: SendQuotationApprovedWhatsApp

InvoiceGenerated
   ├─▶ DispatchInvoiceWhatsAppJob (PDF + QR + Pay link + Due date)
   ├─▶ DispatchInvoiceEmailJob
   └─▶ ScheduleDueReminders (T-3, T-0, T+1, T+3, weekly)

POST /webhook/payment   (Razorpay / Stripe / UPI VPA)
   └─▶ PaymentService::reconcile()
          ├─▶ Updates Invoice.paid_amount / status
          ├─▶ Generates Receipt + PDF
          └─▶ Sends Receipt via WA + Email
```

## 1.7 Performance targets
| Metric                          | Target          |
|---------------------------------|-----------------|
| API p95 latency                 | < 250ms         |
| PDF render p95                  | < 2.5s          |
| WA dispatch lag                 | < 5s            |
| Concurrent tenants supported    | 10,000 +        |
| Documents per tenant            | 5M without partition; sharded after |
