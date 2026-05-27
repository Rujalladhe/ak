# 8. Invoice Templates

10 desktop+mobile-print-ready Blade templates live under [backend/resources/views/invoices/templates/](../backend/resources/views/invoices/templates/).

| Key                 | Accent  | Visual style                              |
|---------------------|---------|-------------------------------------------|
| minimal_white       | #0F172A | Neutral, large typography                 |
| corporate_blue      | #1D4ED8 | Full-width header band, ALL-CAPS title    |
| professional_grey   | #6B7280 | Subtle banded header, classical           |
| modern_gradient     | #7C3AED | Vibrant violet band, modern               |
| gst_premium         | #0EA5E9 | Showcases HSN/tax summary in bright cyan  |
| retail              | #EA580C | Cash-memo feel, large totals              |
| luxury_black        | #000000 | High-contrast black with gold-like accent |
| clean_business      | #0F766E | Teal, lots of whitespace                  |
| compact             | #475569 | Two-column dense layout                   |
| executive           | #1F2937 | Formal grey, signature emphasis           |

## Customisation surface
A tenant can override any of the following per template:

| Field            | Editable via API                                | Stored in `tenants.branding` / `templates`     |
|------------------|--------------------------------------------------|------------------------------------------------|
| Primary colour   | `PATCH /tenants/me` `branding.primary_color`     | `tenants.branding.primary_color`               |
| Font             | `branding.font`                                  | `tenants.branding.font`                        |
| Logo / signature | `POST /uploads/logo` and `.../signature`         | `tenants.logo_url` / `tenants.signature_url`   |
| Footer text      | `PUT /tenants/me/footer`                         | `tenants.settings.footer`                      |
| Default template | `PUT /tenants/me/default-template`               | `tenants.default_template_id`                  |

## Print support
- Page size: A4 (`@page { size: A4; margin: 24mm 14mm; }`).
- All colours, banners and totals survive print via `print-color-adjust: exact`.
- Mobile previews render via the same Blade — DOM-PDF emits **identical bytes** as the on-screen `<iframe>` preview because PDF and HTML view both use the same view file.

## Variables exposed to Blade
`$invoice`, `$tenant`, `$client`, plus computed:
- `$invoice->items`
- `$invoice->totals`         (subtotal, discount, taxable, cgst, sgst, igst, round_off, grand_total)
- `$invoice->tax_summary`    (per-HSN row)
- `$invoice->qr_url`
- `$tenant->branding`
