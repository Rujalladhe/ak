# SmartInvoice Pro

Multi-tenant SaaS Quotation, Invoice, Payment, Client CRM & Billing platform for Indian businesses.
GST-compliant. WhatsApp/Email/QR-driven. Production-ready architecture.

> Stack: **Laravel 11 + MongoDB (jenssegers/mongodb)** backend, **React + TypeScript + Tailwind** frontend, **Redis** queues, **JWT + RBAC + 2FA** security, **WhatsApp Cloud API + SMTP** messaging, **Razorpay/Stripe/UPI** payments.

## Layout
```
smartinvoice-pro/
├── backend/        Laravel 11 API (PHP 8.2+)
├── frontend/       React 18 + TS + Vite + Tailwind
├── deployment/     Docker, Nginx, K8s, CI/CD
├── docs/           Architecture, ER, API, Production Checklist
└── tests/          End-to-end / Postman collections
```

## Quick start (dev)
```bash
# Backend
cd backend
cp .env.example .env
composer install
php artisan key:generate
php artisan jwt:secret
php artisan db:seed
php artisan serve

# Frontend
cd ../frontend
cp .env.example .env
npm install
npm run dev
```

## Docs
1.  [Architecture](docs/01-architecture.md)
2.  [ER Diagram](docs/02-er-diagram.md)
3.  [Database](docs/03-database.md)
4.  [Folder Structure](docs/04-folder-structure.md)
5.  [UI/UX](docs/05-ui-ux.md)
6.  [Screens](docs/06-screens.md)
7.  [APIs](docs/07-apis.md)
8.  [Invoice Templates](docs/08-invoice-templates.md)
9.  [Email Templates](docs/09-email-templates.md)
10. [WhatsApp Templates](docs/10-whatsapp-templates.md)
11. [QR Flow](docs/11-qr-flow.md)
12. [Source Code Index](docs/12-source-code.md)
13. [Deployment](docs/13-deployment.md)
14. [Testing](docs/14-testing.md)
15. [Runbooks](docs/15-runbooks.md)
16. [Production Checklist](docs/16-production-checklist.md)

## Key Features

| Module | Highlights |
|--------|------------|
| **Multi-tenancy** | Row-level isolation via `tenant_id` + global scopes; per-tenant settings, branding, subscription |
| **Auth** | JWT (15min access + 30day refresh), OTP login, TOTP 2FA, 5 RBAC roles, password lockout |
| **GST** | CGST/SGST intra-state, IGST inter-state, 9 rate tiers, HSN summary, discount-before-tax |
| **Quotations** | Versioning, approval via portal/OTP/signature, auto-convert to invoice |
| **Invoices** | 10 templates, race-safe numbering, PDF generation, UPI QR embedded, status lifecycle |
| **Payments** | Razorpay, Stripe, UPI, bank, cash; webhook auto-reconciliation; partial payments; receipts |
| **Notifications** | WhatsApp Cloud API (5 templates), SMTP email (6 templates), queued delivery, retries |
| **Reports** | GST B2B/B2C, revenue, outstanding, conversion rate, dashboards |
| **Client Portal** | Public OTP-verified approval, payment, document download |
| **Compliance** | DPDP-ready, immutable audit log (365d TTL), encrypted secrets, signed webhooks |
