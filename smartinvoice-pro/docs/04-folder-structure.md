# 4. Folder Structure

```
smartinvoice-pro/
├── backend/                                # Laravel 11 (PHP 8.2+)
│   ├── app/
│   │   ├── Console/Commands/
│   │   │   ├── SendDueRemindersCommand.php
│   │   │   └── ReconcilePaymentsCommand.php
│   │   ├── Exceptions/Handler.php
│   │   ├── Http/
│   │   │   ├── Controllers/
│   │   │   │   ├── Auth/{AuthController,OtpController,TwoFactorController}.php
│   │   │   │   ├── Api/v1/
│   │   │   │   │   ├── TenantController.php
│   │   │   │   │   ├── UserController.php
│   │   │   │   │   ├── ClientController.php
│   │   │   │   │   ├── ProductController.php
│   │   │   │   │   ├── QuotationController.php
│   │   │   │   │   ├── InvoiceController.php
│   │   │   │   │   ├── PaymentController.php
│   │   │   │   │   ├── ReceiptController.php
│   │   │   │   │   ├── TemplateController.php
│   │   │   │   │   ├── DashboardController.php
│   │   │   │   │   ├── ReportController.php
│   │   │   │   │   ├── WebhookController.php
│   │   │   │   │   └── PortalController.php     # client-facing
│   │   │   │   └── Admin/{SubscriptionController,TenantAdminController}.php
│   │   │   ├── Middleware/
│   │   │   │   ├── EnsureTenantScope.php
│   │   │   │   ├── EnforceTwoFactor.php
│   │   │   │   ├── LogActivity.php
│   │   │   │   ├── RateLimitTenant.php
│   │   │   │   ├── EnsureSubscriptionActive.php
│   │   │   │   └── PermissionMiddleware.php
│   │   │   ├── Requests/
│   │   │   │   ├── Quotation/{StoreQuotationRequest,UpdateQuotationRequest}.php
│   │   │   │   ├── Invoice/{StoreInvoiceRequest,UpdateInvoiceRequest}.php
│   │   │   │   ├── Auth/{LoginRequest,RegisterRequest,OtpRequest}.php
│   │   │   │   └── ...
│   │   │   └── Resources/{InvoiceResource,QuotationResource,...}.php
│   │   ├── Models/
│   │   │   ├── Tenant.php, Branch.php
│   │   │   ├── User.php, Role.php, Permission.php, Session.php
│   │   │   ├── Client.php, Product.php
│   │   │   ├── Quotation.php, Invoice.php, Payment.php, Receipt.php
│   │   │   ├── Template.php, Reminder.php, File.php
│   │   │   ├── AuditLog.php, ActivityLog.php, WebhookLog.php
│   │   │   ├── Plan.php, Subscription.php
│   │   │   └── Concerns/{BelongsToTenant,HasMongoId}.php
│   │   ├── Services/
│   │   │   ├── Auth/{JwtService,OtpService,TwoFactorService}.php
│   │   │   ├── Tenant/{TenantContext,TenantResolver}.php
│   │   │   ├── Quotation/{QuotationService,QuotationApprovalService}.php
│   │   │   ├── Invoice/{InvoiceService,NumberingService,RecurringInvoiceService}.php
│   │   │   ├── Gst/{GstService,GstrExportService}.php
│   │   │   ├── Payment/{PaymentService,RazorpayGateway,StripeGateway,UpiGateway,ReconciliationService}.php
│   │   │   ├── Pdf/{PdfService,InvoicePdf,QuotationPdf,ReceiptPdf}.php
│   │   │   ├── Whatsapp/{WhatsappService,WhatsappTemplateService}.php
│   │   │   ├── Email/{MailService,TemplateRenderer}.php
│   │   │   ├── Storage/{FileService,S3Adapter,LocalAdapter}.php
│   │   │   └── Subscription/{SubscriptionService,UsageMeter}.php
│   │   ├── Jobs/
│   │   │   ├── GenerateInvoicePdfJob.php
│   │   │   ├── SendInvoiceWhatsappJob.php
│   │   │   ├── SendInvoiceEmailJob.php
│   │   │   ├── SendQuotationJob.php
│   │   │   ├── SendDueReminderJob.php
│   │   │   └── ReconcilePaymentJob.php
│   │   ├── Events/{QuotationApproved,InvoiceGenerated,InvoicePaid,PaymentReceived}.php
│   │   ├── Listeners/{AutoConvertToInvoice,ScheduleDueReminders,...}.php
│   │   ├── Mail/{InvoiceMail,QuotationMail,ReceiptMail,...}.php
│   │   └── Providers/{AppServiceProvider,AuthServiceProvider,EventServiceProvider,RouteServiceProvider,TenantServiceProvider}.php
│   ├── bootstrap/app.php
│   ├── config/
│   │   ├── app.php, database.php, jwt.php, services.php
│   │   ├── tenancy.php, gst.php, payment.php, whatsapp.php
│   │   └── permission.php
│   ├── database/
│   │   ├── migrations/                # Mongo migrations (jenssegers)
│   │   ├── seeders/{PlanSeeder,RoleSeeder,SuperAdminSeeder,TemplateSeeder}.php
│   │   └── factories/
│   ├── routes/{api.php,web.php,console.php}
│   ├── resources/views/{invoices,quotations,receipts,emails,pdf}/*.blade.php
│   ├── tests/{Unit,Feature}/...
│   ├── composer.json
│   ├── phpunit.xml
│   ├── .env.example
│   └── artisan
│
├── frontend/                                # React 18 + Vite + TS + Tailwind
│   ├── public/
│   ├── src/
│   │   ├── main.tsx, App.tsx
│   │   ├── api/{axios.ts, auth.ts, invoices.ts, ...}
│   │   ├── store/{auth.ts, tenant.ts, ui.ts}   # Zustand
│   │   ├── context/{ThemeContext.tsx}
│   │   ├── hooks/{useAuth.ts, useTenant.ts, useDebounce.ts}
│   │   ├── layouts/{AppLayout.tsx, AuthLayout.tsx, PortalLayout.tsx}
│   │   ├── routes/AppRouter.tsx
│   │   ├── components/
│   │   │   ├── ui/{Button,Input,Modal,Table,Badge,Drawer,Toast,...}.tsx
│   │   │   ├── layout/{Sidebar,Topbar,TenantSwitcher}.tsx
│   │   │   ├── forms/{InvoiceForm,QuotationForm,ClientForm,ProductForm}.tsx
│   │   │   ├── tables/{InvoiceTable,QuotationTable,ClientTable}.tsx
│   │   │   ├── modals/{InvoicePreviewModal,SendModal}.tsx
│   │   │   └── charts/{RevenueChart,CollectionChart}.tsx
│   │   ├── pages/
│   │   │   ├── Auth/{Login,Register,Forgot,Reset,Otp,TwoFactor}.tsx
│   │   │   ├── Dashboard/Dashboard.tsx
│   │   │   ├── Clients/{ClientList,ClientDetail,ClientForm}.tsx
│   │   │   ├── Products/{ProductList,ProductForm}.tsx
│   │   │   ├── Quotations/{QuotationList,QuotationEditor,QuotationView}.tsx
│   │   │   ├── Invoices/{InvoiceList,InvoiceEditor,InvoiceView}.tsx
│   │   │   ├── Payments/{PaymentList,RecordPayment}.tsx
│   │   │   ├── Receipts/{ReceiptList,ReceiptView}.tsx
│   │   │   ├── Reports/{InvoiceReport,GstReport,RevenueReport}.tsx
│   │   │   ├── Settings/{Company,Branches,Users,Roles,Templates,Reminders,Billing}.tsx
│   │   │   ├── Admin/{Tenants,Subscriptions,Logs,Plans}.tsx
│   │   │   └── Portal/{ClientPortalQuotation,ClientPortalInvoice,ClientPay}.tsx
│   │   ├── types/{auth.ts, invoice.ts, quotation.ts, client.ts, product.ts, payment.ts}.ts
│   │   ├── utils/{currency.ts, gst.ts, date.ts, formatters.ts, validators.ts}
│   │   ├── locales/{en.json, hi.json}
│   │   └── styles/{globals.css, tailwind.css}
│   ├── tailwind.config.ts
│   ├── postcss.config.js
│   ├── vite.config.ts
│   ├── tsconfig.json
│   ├── package.json
│   ├── vitest.config.ts
│   └── tests/{e2e/, unit/}
│
├── deployment/
│   ├── docker/{backend.Dockerfile, frontend.Dockerfile, worker.Dockerfile, docker-compose.yml}
│   ├── nginx/nginx.conf
│   ├── kubernetes/{api-deploy.yml, worker-deploy.yml, mongo-statefulset.yml, ingress.yml}
│   ├── ci/{github-actions.yml, gitlab-ci.yml}
│   └── scripts/{deploy.sh, backup.sh, restore.sh}
│
└── docs/{01..16 numbered docs}.md
```
