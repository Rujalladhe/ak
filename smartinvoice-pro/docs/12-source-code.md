# 12. Source Code — where to look for what

Production-grade implementations (not stubs):

## Backend (Laravel)
| Concern                     | File                                                                      |
|-----------------------------|---------------------------------------------------------------------------|
| Multi-tenancy trait         | `backend/app/Models/Concerns/BelongsToTenant.php`                         |
| Tenant context              | `backend/app/Services/Tenant/TenantContext.php`                           |
| Tenant scope middleware     | `backend/app/Http/Middleware/EnsureTenantScope.php`                       |
| RBAC permission check       | `backend/app/Http/Middleware/PermissionMiddleware.php`                    |
| Rate limiter (per tenant)   | `backend/app/Http/Middleware/RateLimitTenant.php`                         |
| JWT issue/refresh/revoke    | `backend/app/Services/Auth/JwtService.php`                                |
| OTP                         | `backend/app/Services/Auth/OtpService.php`                                |
| 2FA (TOTP)                  | `backend/app/Services/Auth/TwoFactorService.php`                          |
| Auth controller             | `backend/app/Http/Controllers/Auth/AuthController.php`                    |
| GST math + validation       | `backend/app/Services/Gst/GstService.php`                                 |
| Numbering (race-safe)       | `backend/app/Services/Invoice/NumberingService.php`                       |
| Invoice service             | `backend/app/Services/Invoice/InvoiceService.php`                         |
| Quotation approval          | `backend/app/Services/Quotation/QuotationApprovalService.php`             |
| Auto-convert listener       | `backend/app/Listeners/AutoConvertQuotationToInvoice.php`                 |
| Schedule reminders listener | `backend/app/Listeners/ScheduleDueReminders.php`                          |
| Payment QR (UPI)            | `backend/app/Services/Payment/PaymentQrService.php`                       |
| Razorpay gateway            | `backend/app/Services/Payment/RazorpayGateway.php`                        |
| Receipt generator           | `backend/app/Services/Payment/ReceiptService.php`                         |
| PDF renderer                | `backend/app/Services/Pdf/PdfService.php`                                 |
| WhatsApp Cloud API client   | `backend/app/Services/Whatsapp/WhatsappService.php`                       |
| Mail templated send         | `backend/app/Services/Email/MailService.php`                              |
| Invoice templates (10)      | `backend/resources/views/invoices/templates/*.blade.php`                  |
| Quotation template          | `backend/resources/views/quotations/templates/minimal_white.blade.php`    |
| Receipt template            | `backend/resources/views/receipts/default.blade.php`                      |
| Email templates             | `backend/resources/views/emails/*.blade.php`                              |
| Webhook handlers            | `backend/app/Http/Controllers/Api/v1/WebhookController.php`               |
| Client portal               | `backend/app/Http/Controllers/Api/v1/PortalController.php`                |
| Audit log (immutable)       | `backend/app/Models/AuditLog.php`                                         |
| Seeders                     | `backend/database/seeders/*.php`                                          |
| Routes                      | `backend/routes/api.php`                                                  |
| Bootstrap & middleware map  | `backend/bootstrap/app.php`                                               |
| Event service provider      | `backend/app/Providers/EventServiceProvider.php`                          |

## Frontend (React + TS + Tailwind)
| Concern                | File                                              |
|------------------------|---------------------------------------------------|
| Axios w/ JWT refresh   | `frontend/src/api/axios.ts`                       |
| Auth store (Zustand)   | `frontend/src/store/auth.ts`                      |
| Route guard            | `frontend/src/App.tsx`                            |
| App shell + sidebar    | `frontend/src/layouts/AppLayout.tsx`              |
| Auth shell             | `frontend/src/layouts/AuthLayout.tsx`             |
| Login / Register / Forgot | `frontend/src/pages/Auth/*.tsx`                |
| Dashboard with KPIs    | `frontend/src/pages/Dashboard/Dashboard.tsx`      |
| Quotation editor       | `frontend/src/pages/Quotations/QuotationEditor.tsx` |
| Quotation list+approve | `frontend/src/pages/Quotations/QuotationList.tsx` |
| Invoice list+detail    | `frontend/src/pages/Invoices/*.tsx`               |
| Public client portal   | `frontend/src/pages/Portal/PortalQuotation.tsx`   |
| GST report             | `frontend/src/pages/Reports/GstReport.tsx`        |
| Tailwind + components  | `frontend/src/styles/tailwind.css`, `tailwind.config.ts` |

## Tests
| Type   | File                                                              |
|--------|-------------------------------------------------------------------|
| Unit   | `backend/tests/Unit/GstServiceTest.php`                           |
| Unit   | `backend/tests/Unit/NumberingServiceTest.php`                     |
| Feat.  | `backend/tests/Feature/AuthTest.php`                              |
| Feat.  | `backend/tests/Feature/TenantIsolationTest.php`                   |
| Feat.  | `backend/tests/Feature/QuotationToInvoiceFlowTest.php`            |
| Feat.  | `backend/tests/Feature/InvoiceLifecycleTest.php`                  |
| Unit   | `frontend/src/tests/auth.store.test.ts`                           |
| Unit   | `frontend/src/tests/gst.utils.test.ts`                            |
| E2E    | `tests/smartinvoice.postman_collection.json`                      |

## Deployment
| Item            | File                                              |
|-----------------|---------------------------------------------------|
| Backend image   | `deployment/docker/backend.Dockerfile`            |
| Worker image    | `deployment/docker/worker.Dockerfile`             |
| Frontend image  | `deployment/docker/frontend.Dockerfile`           |
| Compose stack   | `deployment/docker/docker-compose.yml`            |
| Nginx (reverse) | `deployment/nginx/nginx.conf`                     |
| Nginx (SPA)     | `deployment/nginx/spa.conf`                       |
| K8s API deploy  | `deployment/kubernetes/api-deploy.yml`            |
| CI (GitHub)     | `deployment/ci/github-actions.yml`                |
| Backup script   | `deployment/scripts/backup.sh`                    |
