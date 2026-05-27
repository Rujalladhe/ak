# 9. Email Templates

Templates live under [backend/resources/views/emails/](../backend/resources/views/emails/) and use a shared `_layout.blade.php` that supports:

- Brand logo (from `tenants.logo_url`)
- Brand accent (`@section('accent')`)
- Responsive — switches to single column ≤ 600px
- Dark mode via `@media (prefers-color-scheme: dark)`
- Social footer + unsubscribe link

## Library (5 starter looks)
| Key                  | Accent  | Use                                    |
|----------------------|---------|----------------------------------------|
| corporate            | #0F172A | Default / fallback                     |
| minimal              | #475569 | Calm, content-first                    |
| premium              | #7C3AED | Quarterly digests, premium tier        |
| luxury               | #000000 | Statements / high-value clients        |
| compact              | #1D4ED8 | One-glance transactional               |

## Event → template mapping
| Event              | Template key            | Subject template                            |
|--------------------|-------------------------|---------------------------------------------|
| invoice_generated  | invoice_generated.blade | Invoice {{invoice_no}} from {{tenant.name}} |
| invoice_due_reminder | invoice_due_reminder  | Payment reminder for {{invoice_no}}         |
| invoice_overdue    | invoice_due_reminder    | OVERDUE: invoice {{invoice_no}}             |
| payment_received   | payment_received.blade  | Receipt for invoice {{invoice_no}}          |
| quotation_generated | quotation_generated.blade | Quotation {{quotation_no}}              |
| quotation_approved | (system)                | Quotation approved confirmation             |
| welcome / register | welcome.blade           | Welcome to {{tenant.name}}                  |

## Variables
Resolved at send time by `MailService::interpolate()`:
`{{client_name}} {{invoice_no}} {{amount}} {{due_date}} {{pdf}} {{payment_link}} {{tenant.name}}`

## Builder
- Plain HTML body editor in `/settings/templates/msg`
- "Test send" button → uses Mail driver
- Side-by-side **Preview** (light, dark, mobile)
