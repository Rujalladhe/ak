# 7. REST API Reference (v1)

Base URL: `/api/v1`
Auth: `Authorization: Bearer <jwt>` on all routes except `/auth/*`, `/portal/*` and `/webhooks/*`.

## Auth
| Method | Path                          | Body                                                  | Returns        |
|--------|-------------------------------|-------------------------------------------------------|----------------|
| POST   | `/auth/register`              | `{ company_name,name,email,password,mobile,gstin?,pan? }` | tenant+user+tokens |
| POST   | `/auth/login`                 | `{ email,password }`                                  | user+tokens or `2fa_required` |
| POST   | `/auth/otp/send`              | `{ channel,target }`                                  | `{ ok }`       |
| POST   | `/auth/otp/verify`            | `{ channel,target,otp }`                              | user+tokens    |
| POST   | `/auth/refresh`               | `{ refresh_token }`                                   | tokens         |
| POST   | `/auth/forgot-password`       | `{ email }`                                           | `{ ok }`       |
| POST   | `/auth/reset-password`        | `{ email,otp,password }`                              | `{ ok }`       |
| GET    | `/me`                         | -                                                     | user           |
| POST   | `/logout`                     | -                                                     | `{ ok }`       |

## Clients
- `GET    /clients?search=&page=&per_page=`
- `POST   /clients`           — body: `{ name, company?, email?, mobile?, gstin?, pan?, billing_address?, shipping_address? }`
- `GET    /clients/{id}`
- `PUT    /clients/{id}`
- `DELETE /clients/{id}`

## Products
- `GET    /products`
- `POST   /products`           — body: `{ name, sku?, hsn?, unit, price, gst_rate, is_service?, variants? }`
- `GET/PUT/DELETE /products/{id}`

## Quotations
- `GET    /quotations?search=&status=&client_id=&page=`
- `POST   /quotations`         — body: `{ client_id, items:[{name,qty,unit,price,gst_rate,hsn?,discount?}], with_gst, valid_until, terms, notes }`
- `GET/PUT/DELETE /quotations/{id}`
- `POST   /quotations/{id}/duplicate`
- `POST   /quotations/{id}/approve`   — body: `{ method, signature_url? }`  *(triggers auto-invoice if enabled)*
- `POST   /quotations/{id}/reject`    — body: `{ reason }`

## Invoices
- `GET    /invoices?search=&status=&client_id=&from=&to=`
- `POST   /invoices`           — manual invoice creation
- `GET/PUT/DELETE /invoices/{id}`
- `GET    /invoices/{id}/pdf`

## Payments
- `GET    /payments?invoice_id=&status=`
- `POST   /payments`           — body: `{ invoice_id, amount, method, provider_ref?, utr? }`

## Reports
- `GET    /reports/invoices?from=&to=`
- `GET    /reports/payments?from=&to=`
- `GET    /reports/gst?from=&to=`     — returns b2b/b2c HSN summary

## Dashboard
- `GET    /dashboard`          — KPIs, conversion rate, recent invoices/payments

## Portal (public, share_token)
- `GET    /portal/quotations/{token}`              — view (marks viewed)
- `POST   /portal/quotations/{token}/otp`          — sends OTP to client email
- `POST   /portal/quotations/{token}/approve`      — body: `{ method, otp?, signature_url? }`
- `GET    /portal/invoices/{token}`

## Webhooks
- `POST   /webhooks/razorpay`  — signed by Razorpay (`X-Razorpay-Signature`)
- `POST   /webhooks/whatsapp`  — verify token check on GET (Meta), POST event

## Response envelope
Success → resource shape directly, or `{ data: [...], current_page, total, per_page, last_page }` for paginated lists.
Error   → `{ "message": "...", "errors": { "field": ["..."] } }`, HTTP 4xx/5xx.
