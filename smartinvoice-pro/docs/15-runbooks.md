# 15. Operational Runbooks

Incident response playbooks for common production scenarios. Keep these short, prescriptive, and rehearsed.

---

## 15.1 API Returning 5xx

**Symptoms:** Sentry alerts, status page degraded, customer reports of "something went wrong".

**Diagnosis (5 min)**
```bash
# 1. Check pod health
kubectl get pods -n smartinvoice -l app=api
kubectl describe pod <pod-name> -n smartinvoice

# 2. Tail logs
kubectl logs -f deployment/smartinvoice-api -n smartinvoice --tail=200

# 3. Check upstream dependencies
curl -sf https://api.razorpay.com/v1/ || echo "Razorpay DOWN"
curl -sf https://graph.facebook.com/v18.0/ || echo "WhatsApp DOWN"
```

**Resolution paths**
| Cause | Action |
|-------|--------|
| Pod OOMKilled | Increase memory limit in `api-deploy.yml`, rolling restart |
| MongoDB connection refused | Check replica set status, primary election in progress? Wait or force step-down |
| Redis timeout | Check Redis memory usage, eviction policy, network |
| Recent deploy broke things | `kubectl rollout undo deployment/smartinvoice-api` |
| Unknown bug | Enable debug logs (temp), reproduce, file post-mortem |

---

## 15.2 Queue Backlog Growing

**Symptoms:** Horizon dashboard shows pending jobs > 1000, WhatsApp/email delivery lagging.

**Diagnosis**
```bash
# Check queue depths
redis-cli -h $REDIS_HOST llen queues:high
redis-cli -h $REDIS_HOST llen queues:default
redis-cli -h $REDIS_HOST llen queues:whatsapp
redis-cli -h $REDIS_HOST llen queues:email

# Check worker status
kubectl exec -it deployment/smartinvoice-worker -n smartinvoice -- \
  php artisan horizon:status
```

**Resolution**
```bash
# Scale workers
kubectl scale deployment/smartinvoice-worker --replicas=5 -n smartinvoice

# If jobs are stuck/failing
kubectl exec -it deployment/smartinvoice-worker -n smartinvoice -- \
  php artisan queue:retry all

# If specific job class is broken (e.g., SendInvoiceWhatsappJob)
kubectl exec -it deployment/smartinvoice-worker -n smartinvoice -- \
  php artisan queue:flush --queue=whatsapp  # ONLY if user has confirmed
```

**Common causes**
- WhatsApp/SMTP rate limit hit → wait, then resume
- External API down → backoff retries kick in, monitor
- Buggy job dispatching infinite retries → investigate failed_jobs collection

---

## 15.3 Payment Webhook Failures

**Symptoms:** Razorpay/Stripe dashboard shows webhook delivery failures, invoices not auto-reconciling.

**Diagnosis**
```bash
# 1. Check webhook_logs collection
mongosh "$MONGODB_URI" --eval '
  db.webhook_logs.find({status: {$ne: "processed"}}).sort({created_at: -1}).limit(20)
'

# 2. Test webhook endpoint directly
curl -X POST https://api.smartinvoice.example.com/api/v1/webhooks/razorpay \
  -H "X-Razorpay-Signature: test" \
  -d '{"event": "payment.captured", "payload": {}}'
# Should return 401 (signature invalid) — confirms endpoint is reachable
```

**Resolution**
| Cause | Action |
|-------|--------|
| Webhook secret mismatch | Verify `RAZORPAY_WEBHOOK_SECRET` matches dashboard |
| Endpoint timing out (>5s) | Move heavy work to queue, return 200 immediately |
| TLS cert issue | Renew cert (cert-manager handles automatically) |
| IP allowlist on infra | Add Razorpay/Stripe IP ranges to allowlist |
| Genuine missed events | Use Razorpay's "Replay events" UI for last 30 days |

---

## 15.4 PDF Generation Failing

**Symptoms:** Invoices created but `pdf_url` is null, customer cannot download.

**Diagnosis**
```bash
# Tail PDF queue worker logs
kubectl logs -f deployment/smartinvoice-worker -n smartinvoice | grep -i pdf

# Check storage permissions
kubectl exec -it deployment/smartinvoice-api -n smartinvoice -- \
  ls -la storage/app/pdfs/
```

**Common causes**
| Cause | Action |
|-------|--------|
| Storage volume full | Expand PVC, prune old PDFs (>1 year, archived to S3) |
| Permission denied | Fix ownership: `chown -R www-data:www-data storage` |
| DomPDF memory limit | Increase `memory_limit` in php.ini to 512M |
| Template syntax error | Check recent template changes in `resources/views/invoices/templates/` |
| Font missing | Reinstall `mpdf/qrcode` and DomPDF font cache |

**Manual regeneration**
```bash
kubectl exec -it deployment/smartinvoice-api -n smartinvoice -- \
  php artisan tinker
> app(\App\Services\Pdf\PdfService::class)->renderInvoice(\App\Models\Invoice::find('invoice_id'));
```

---

## 15.5 Tenant Locked Out (Unable to Login)

**Symptoms:** Customer support reports a tenant cannot log in.

**Diagnosis**
```bash
# 1. Check tenant status
mongosh "$MONGODB_URI" --eval '
  db.tenants.findOne({slug: "acme"})
'
# Look at: active, suspended_at, subscription.status

# 2. Check user account
mongosh "$MONGODB_URI" --eval '
  db.users.findOne({email: "user@example.com"})
'
# Look at: locked_until, failed_login_attempts, deleted_at
```

**Resolution**
| Cause | Action |
|-------|--------|
| Account lockout (too many failed attempts) | Set `failed_login_attempts: 0, locked_until: null` |
| Password forgotten | Send password reset via OTP from admin panel |
| Tenant suspended | Verify with billing team, then unset `suspended_at` |
| 2FA device lost | Verify identity (out-of-band), reset `totp_secret`, regenerate recovery codes |
| JWT revoked (logout-all-devices) | User re-logs in normally, new token issued |

---

## 15.6 GST Calculation Reported Incorrect

**Symptoms:** Customer or auditor flags incorrect tax on an invoice.

**Diagnosis**
1. Pull invoice via `mongosh` or admin panel
2. Verify:
   - `client.address.state_code` (recipient state)
   - `tenant.settings.gst.state_code` (supplier state)
   - Each `items[].gst_rate` value
   - `items[].discount` applied before tax
3. Reproduce manually:
   ```
   taxable = (qty × price) - discount
   if recipient_state == supplier_state:
       cgst = taxable × (rate/2)
       sgst = taxable × (rate/2)
       igst = 0
   else:
       cgst = 0; sgst = 0
       igst = taxable × rate
   ```

**Resolution**
- If tenant data was wrong (e.g., supplier state mis-entered): correct in settings, **do not retroactively change existing invoices** — issue credit note + fresh invoice (per GST law).
- If calculation bug in code: write a failing test in `GstServiceTest.php`, fix `GstService::compute()`, deploy hotfix.
- For impacted invoices: bulk credit-note + reissue script, with full audit trail.

---

## 15.7 Database Replication Lag

**Symptoms:** Read queries returning stale data, customer reports "I just updated this but it's not showing".

**Diagnosis**
```bash
mongosh "$MONGODB_URI" --eval 'rs.printSecondaryReplicationInfo()'
# Look at "syncedTo" — lag > 30s is concerning
```

**Resolution**
| Cause | Action |
|-------|--------|
| Heavy write spike | Wait, monitor lag — usually self-corrects |
| Slow secondary (CPU/disk) | Scale up the instance class |
| Network partition | Check VPC peering, security groups, route tables |
| Index build in progress | Wait for completion (use `currentOp()` to monitor) |
| Persistent issue | Force re-sync of secondary: `rs.syncFrom("primary:27017")` |

**Mitigation**
- In application code, route critical-read-after-write queries to primary: `Model::on('mongo-primary')->find(...)`

---

## 15.8 Disk Full on Storage Volume

**Symptoms:** PDF generation failing with "disk full", upload errors.

**Diagnosis**
```bash
kubectl exec -it deployment/smartinvoice-api -n smartinvoice -- df -h
kubectl exec -it deployment/smartinvoice-api -n smartinvoice -- du -sh storage/app/* | sort -h
```

**Resolution**
```bash
# Short-term: expand PVC
kubectl edit pvc smartinvoice-storage -n smartinvoice
# Increase storage: 100Gi → 200Gi

# Long-term: move old PDFs to S3 Glacier
kubectl exec -it deployment/smartinvoice-api -n smartinvoice -- \
  php artisan pdfs:archive --older-than=365d --target=s3://smartinvoice-archive
```

---

## 15.9 SSL Certificate Expiring

**Symptoms:** cert-manager alert, browsers warning "certificate expires in N days".

**Resolution (cert-manager auto-renewal)**
```bash
# Force renewal
kubectl cert-manager renew smartinvoice-tls -n smartinvoice

# Verify new cert
kubectl describe certificate smartinvoice-tls -n smartinvoice
# Look at: Not After
```

If cert-manager broken:
```bash
# Manual renewal via certbot
certbot certonly --webroot -w /var/www/html \
  -d smartinvoice.example.com \
  --email ops@smartinvoice.com --agree-tos

# Reload nginx
kubectl exec -it deployment/smartinvoice-nginx -n smartinvoice -- \
  nginx -s reload
```

---

## 15.10 Suspected Security Breach

**Severity: SEV1 — escalate immediately**

**Immediate actions (within 15 min)**
1. **Contain**: Revoke compromised credentials
   ```bash
   # Rotate JWT secret (invalidates all tokens)
   kubectl create secret generic smartinvoice \
     --from-literal=jwt-secret=$(openssl rand -base64 64) \
     --dry-run=client -o yaml | kubectl apply -f -
   kubectl rollout restart deployment/smartinvoice-api
   ```
2. **Preserve**: Snapshot DB and storage volumes (do NOT wipe yet)
3. **Notify**: Engineering lead, legal, CEO (per incident response policy)
4. **Investigate**: Audit logs, access patterns
   ```bash
   mongosh "$MONGODB_URI" --eval '
     db.audit_logs.find({
       action: {$in: ["login", "permission_check", "data_export"]},
       created_at: {$gte: new Date(Date.now() - 24*60*60*1000)}
     }).sort({created_at: -1})
   '
   ```

**Follow-up (within 72 hours)**
- Notify affected tenants (DPDP Act requirement)
- File breach report with CERT-In within 6 hours of detection (if applicable)
- Engage external forensics if scope unclear
- Public post-mortem on status page

---

## 15.11 Razorpay/Stripe Outage

**Symptoms:** Webhook deliveries stop, payment status pages show degradation.

**Resolution**
1. Confirm via vendor status page (status.razorpay.com / status.stripe.com)
2. Notify customers via banner: "Online payments temporarily unavailable, use UPI QR / bank transfer"
3. Toggle feature flag: `payment.gateway.enabled = false`
4. UPI QR + manual bank entry remain functional
5. When vendor restores, replay queued webhook events from their dashboard

---

## 15.12 WhatsApp Account Restricted

**Symptoms:** All template messages failing with "Account quality rating: low", or banned message.

**Resolution**
1. Check Meta Business Manager → Account Quality
2. Reduce send volume by 50% via feature flag
3. Review recent template content for policy violations
4. Engage Meta support if banned (response time: 1–3 days)
5. **Fallback**: Toggle `WHATSAPP_ENABLED=false`, system falls back to email-only for notifications

---

## 15.13 Mass Email Bounce

**Symptoms:** SMTP provider (SendGrid/SES) alerts on high bounce rate, deliverability suspended.

**Resolution**
1. Identify the cause: bad recipient list? Compromised account sending spam?
2. Clean list: drop emails with `client.email_status = 'bounced'`
3. Re-verify SPF/DKIM/DMARC records
4. If account suspended, contact provider with remediation plan
5. **Fallback**: Switch SMTP provider via `MAIL_MAILER` env, restart

---

## 15.14 Customer Reports Wrong Invoice Number

**Symptoms:** Customer says they received invoice #FY26/00045 but expected #00044 (claims sequence broken).

**Diagnosis**
```bash
# Check Redis counter
redis-cli get "numbering:invoice:tenant_id:FY2025-26"

# Check actual invoices created
mongosh --eval '
  db.invoices.find({tenant_id: "..."}, {number: 1, created_at: 1})
    .sort({created_at: 1})
'
```

**Resolution**
- Invoice numbering uses Redis INCR — gaps occur only if:
  - Invoice was created then deleted (audit log should show)
  - Redis was reset/lost data (incident — investigate)
- **Do NOT manually re-number** — it breaks audit trail. Document the gap in audit log.

---

## 15.15 Performance Regression

**Symptoms:** APM shows p95 latency 2x baseline after recent deploy.

**Diagnosis**
```bash
# 1. Compare recent commits
git log --oneline -10

# 2. Profile slow endpoint
kubectl exec -it deployment/smartinvoice-api -n smartinvoice -- \
  php artisan tinker
> \DB::enableQueryLog();
> // run the slow operation
> dd(\DB::getQueryLog());
```

**Resolution paths**
- N+1 query introduced → add `with()` eager-load
- New endpoint missing index → add to Mongo, monitor
- External API call added synchronously → move to queue
- Bundle size regression → analyze with `npm run build -- --analyze`

If unable to fix quickly: `kubectl rollout undo` and investigate offline.
