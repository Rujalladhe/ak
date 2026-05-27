# 16. Production Checklist

A pre-launch and ongoing verification checklist. Run through this before going live and revisit quarterly.

---

## 16.1 Infrastructure

### Compute
- [ ] API: minimum 3 replicas behind load balancer
- [ ] Workers: minimum 2 Horizon instances (queue redundancy)
- [ ] Frontend: minimum 2 nginx instances
- [ ] Auto-scaling rules verified (HPA on CPU > 70%)
- [ ] Resource limits set on all pods/containers (avoid noisy-neighbor)
- [ ] Health checks (liveness + readiness) configured
- [ ] Pod disruption budgets defined (allow 1 unavailable max)

### Database
- [ ] MongoDB replica set (3 nodes minimum)
- [ ] Sharding enabled for high-volume collections (`invoices`, `quotations`, `audit_logs`)
- [ ] Indexes verified per `docs/03-database.md`
- [ ] TTL index on `audit_logs` (365 days)
- [ ] Backup retention: daily for 30 days, monthly for 1 year
- [ ] Tested restore from backup (within last quarter)
- [ ] Connection pool sized for peak (default 100 per replica)

### Cache & Queue
- [ ] Redis Cluster or Sentinel (high availability)
- [ ] Redis persistence: AOF or RDB enabled
- [ ] Separate Redis DBs for cache (db=1), queue (db=2), sessions (db=3), rate-limit (db=4)
- [ ] Memory limit set, eviction policy: `allkeys-lru` for cache, `noeviction` for queue

### Storage
- [ ] S3 bucket (or equivalent) with versioning enabled
- [ ] Lifecycle: transition to Glacier after 90 days for receipts/invoices
- [ ] Server-side encryption (SSE-S3 or KMS)
- [ ] IAM policy restricts API role to PutObject/GetObject only
- [ ] CDN (CloudFront/Cloudflare) in front of static assets

---

## 16.2 Security

### Authentication
- [ ] JWT secret: minimum 256-bit random, rotated quarterly
- [ ] Access token TTL: 15 min (verify in `config/jwt.php`)
- [ ] Refresh token TTL: 30 days, opaque, revocable via Redis
- [ ] Password hash: bcrypt with cost ≥ 12
- [ ] 2FA enforced for Company Admin and Super Admin roles
- [ ] OTP rate-limited (5 attempts per 10 min)
- [ ] Failed login lockout (10 attempts → 15 min lockout)
- [ ] No password reset via security questions (OTP-only)

### Network
- [ ] TLS 1.2+ only (TLS 1.3 preferred)
- [ ] HSTS header with `max-age=31536000; includeSubDomains; preload`
- [ ] CSP header: `default-src 'self'`
- [ ] CORS: explicit allow-list, no `*`
- [ ] X-Frame-Options: DENY
- [ ] X-Content-Type-Options: nosniff
- [ ] Referrer-Policy: strict-origin-when-cross-origin
- [ ] Internal services not exposed to public internet (private subnets, security groups)

### Application
- [ ] `APP_DEBUG=false` in production
- [ ] Error pages do not leak stack traces
- [ ] Webhook signatures verified (HMAC SHA256 for Razorpay, Stripe-Signature for Stripe)
- [ ] File uploads scanned (size limit, MIME whitelist, optional ClamAV)
- [ ] PDF generation sandboxed (no remote URL fetches)
- [ ] SQL/NoSQL injection: all queries parameterised, no string concatenation
- [ ] XSS: all user input escaped on render (Blade `{{ }}`, React JSX default)
- [ ] CSRF: not applicable (stateless JWT, no cookies)
- [ ] Tenant isolation: middleware verified to block cross-tenant data access
- [ ] Secrets in environment variables or vault (never in code/git)
- [ ] `.env` not deployed; secrets injected at runtime

### Compliance
- [ ] India GST: GSTIN regex validated, CGST/SGST/IGST math audited
- [ ] HSN/SAC codes validated against CBIC master list
- [ ] Invoice numbering monotonic and gapless per FY (per CGST Rule 46)
- [ ] Audit log immutable (no UPDATE/DELETE operations, append-only)
- [ ] Data retention policy documented (365 days for audit logs, 7 years for invoices per IT Act)
- [ ] Privacy policy + Terms of Service linked from app footer
- [ ] DPDP Act 2023: user consent recorded, data export/delete endpoints implemented
- [ ] PCI: no card data stored locally (gateway tokenization only)

---

## 16.3 Observability

### Logging
- [ ] Structured JSON logs (timestamp, level, tenant_id, user_id, request_id)
- [ ] Log aggregation: ELK / CloudWatch / Datadog
- [ ] PII redaction in logs (no passwords, OTPs, tokens, payment refs in plain text)
- [ ] Log retention: 30 days hot, 1 year cold
- [ ] Alert rules:
  - [ ] Error rate > 1% over 5 min
  - [ ] p95 latency > 2× baseline over 10 min
  - [ ] Failed payment webhooks > 5 in 1 hour
  - [ ] Worker queue depth > 1000 for 10 min

### Metrics
- [ ] Application metrics exported (Prometheus format)
- [ ] Business KPIs tracked: invoices/day, payments/day, conversion rate, revenue
- [ ] Infrastructure metrics: CPU, memory, disk, network on all pods
- [ ] Database: connection pool usage, slow queries, replication lag

### Tracing
- [ ] Distributed tracing (OpenTelemetry / Jaeger)
- [ ] Trace IDs propagated from frontend → API → workers
- [ ] Sample rate: 10% in production, 100% in staging

### Error Tracking
- [ ] Sentry / Bugsnag configured for backend and frontend
- [ ] Source maps uploaded for frontend
- [ ] Release tagging in error reports
- [ ] Alerts to PagerDuty/Opsgenie for critical errors

---

## 16.4 Payments

### Razorpay
- [ ] Production API keys configured
- [ ] Webhook URL configured: `https://api.smartinvoice.example.com/api/v1/webhooks/razorpay`
- [ ] Webhook secret stored in `RAZORPAY_WEBHOOK_SECRET`
- [ ] Webhook signature verified on every event
- [ ] Test payment in production with ₹1, verified end-to-end
- [ ] Refund flow tested
- [ ] Settlement schedule confirmed (T+2 default)

### Stripe (if enabled)
- [ ] Live keys configured
- [ ] Webhook endpoint added in Stripe dashboard
- [ ] Stripe-Signature header verified
- [ ] Test payment with test card 4242 4242 4242 4242

### UPI
- [ ] Merchant VPA verified with bank
- [ ] QR code generation tested with real UPI app scan
- [ ] Manual reconciliation flow tested

---

## 16.5 Messaging

### WhatsApp Business API
- [ ] Meta Business Account verified (green tick / blue tick)
- [ ] Phone number registered and approved
- [ ] All 5 message templates approved:
  - [ ] `quotation_generated`
  - [ ] `invoice_generated`
  - [ ] `invoice_due_reminder`
  - [ ] `payment_received`
  - [ ] `otp_login`
- [ ] Access token: long-lived (60 days), rotation reminder set
- [ ] Webhook configured for incoming messages
- [ ] Rate limit awareness: tier 1 = 1000 conversations/24h, scale plan documented
- [ ] Opt-in mechanism in place (DPDP compliance)

### Email
- [ ] SPF record configured for sending domain
- [ ] DKIM signing enabled
- [ ] DMARC policy: `p=quarantine` or `p=reject`
- [ ] Bounce handling: webhook to update client.email_status
- [ ] Unsubscribe link in transactional emails (where applicable)
- [ ] Test deliverability with mail-tester.com (target score ≥ 9/10)

### SMS (if enabled)
- [ ] DLT registration completed (India regulatory)
- [ ] Template IDs registered with operator
- [ ] Sender ID approved

---

## 16.6 Performance

- [ ] Load test passed: 200 concurrent users, p95 < 500ms (see `docs/14-testing.md` § 14.6)
- [ ] Database query plans reviewed: no full collection scans on hot paths
- [ ] N+1 queries audited (eager-load relationships in controllers)
- [ ] Frontend bundle size: main < 250KB gzipped
- [ ] Lighthouse score: Performance ≥ 90, Accessibility ≥ 95
- [ ] Time-to-first-byte < 600ms (from origin)
- [ ] PDF generation < 3s (synchronous), or queued if slower
- [ ] CDN cache hit ratio > 80% for static assets

---

## 16.7 Operations

### Deployment
- [ ] Zero-downtime deploys verified (rolling updates with health checks)
- [ ] Rollback procedure documented and rehearsed
- [ ] Blue-green or canary strategy for major releases
- [ ] Database migrations idempotent and reversible
- [ ] Feature flags for risky changes (LaunchDarkly / Unleash)

### Monitoring
- [ ] Uptime monitoring: Pingdom / UptimeRobot every 1 min
- [ ] Status page (status.smartinvoice.example.com) auto-updated
- [ ] SLA defined: 99.9% uptime (43 min/month allowed downtime)
- [ ] On-call rotation set up
- [ ] Runbook for common incidents (DB connection lost, queue backlog, payment gateway down)

### Backups
- [ ] Daily backup verified (file exists, size sane)
- [ ] Quarterly restore drill performed
- [ ] Backup encryption keys stored separately
- [ ] Off-region replica for disaster recovery
- [ ] RPO: 1 hour (point-in-time restore via MongoDB oplog)
- [ ] RTO: 4 hours (full restore + verification)

### Incident Response
- [ ] On-call schedule published
- [ ] Escalation policy: L1 → L2 (after 15 min) → engineering lead (after 30 min)
- [ ] Post-mortem template ready (blameless)
- [ ] Customer communication template ready
- [ ] Severity levels defined (SEV1: full outage, SEV2: partial, SEV3: degraded)

---

## 16.8 Business Continuity

- [ ] Vendor SLAs documented (Razorpay, WhatsApp, MongoDB Atlas, SMTP)
- [ ] Fallback for payment gateway outage (manual entry mode)
- [ ] Fallback for WhatsApp outage (email-only mode)
- [ ] Data export endpoints available (CSV/JSON for compliance/migration)
- [ ] Data deletion endpoint (DPDP right-to-erasure)
- [ ] Tenant offboarding procedure documented
- [ ] Insurance policy reviewed (cyber liability, professional indemnity)

---

## 16.9 Documentation

- [ ] API reference up-to-date (`docs/07-apis.md`)
- [ ] OpenAPI/Swagger spec auto-generated and hosted
- [ ] Onboarding guide for new developers
- [ ] Architecture decision records (ADRs) committed
- [ ] Customer-facing user guide / FAQ
- [ ] Support contact: support@smartinvoice.example.com responds within 24h
- [ ] Change log maintained and visible to customers

---

## 16.10 Final Pre-Launch (T-1 day)

- [ ] All checklist items above completed
- [ ] Full smoke test passed (see `docs/14-testing.md` § 14.5)
- [ ] DNS TTL lowered to 300s (rollback ready)
- [ ] Marketing site copy reviewed
- [ ] Pricing page math verified
- [ ] Stripe/Razorpay subscription plans created and matched to Plan IDs
- [ ] Welcome email tested with real inbox (Gmail, Outlook, Yahoo, iCloud)
- [ ] Mobile responsive verified on iOS Safari, Chrome Android, Samsung Internet
- [ ] Browser compatibility: Chrome, Firefox, Safari, Edge (last 2 versions)
- [ ] All `console.log` removed from frontend production build
- [ ] All `dd()` / `var_dump()` removed from backend
- [ ] Source maps NOT served from public bundle (only uploaded to Sentry)
- [ ] Robots.txt configured (block staging, allow production)
- [ ] sitemap.xml generated
- [ ] Analytics (PostHog / Mixpanel / GA4) configured
- [ ] First customer onboarded as soft launch
- [ ] Go/no-go meeting with leadership

---

## 16.11 Post-Launch (T+7 days)

- [ ] Daily review of error rates and alerts
- [ ] User feedback channel monitored (in-app + support email)
- [ ] First weekly metrics report compiled
- [ ] DNS TTL restored to 3600s
- [ ] Capacity planning review (any unexpected bottlenecks?)
- [ ] First bug triage and priority queue established
- [ ] First retrospective: what went well, what to improve

---

## 16.12 Quarterly Recurring Reviews

- [ ] Rotate API tokens (JWT secret, WhatsApp, payment gateways)
- [ ] Dependency CVE scan + upgrade (composer audit, npm audit)
- [ ] DB index review (drop unused, add for new query patterns)
- [ ] Slow query log analysis
- [ ] Performance regression test
- [ ] Backup restore drill
- [ ] Security pen-test (annual: external; quarterly: internal)
- [ ] Cost review (right-size instances, S3 storage classes)
