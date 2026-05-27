# 6. Screens

| #   | Screen                  | Route                       | Component                          |
|-----|-------------------------|-----------------------------|------------------------------------|
| 01  | Login                   | `/login`                    | `pages/Auth/Login`                 |
| 02  | OTP login               | `/login` (toggle)           | `pages/Auth/Login`                 |
| 03  | Register tenant         | `/register`                 | `pages/Auth/Register`              |
| 04  | Forgot / Reset password | `/forgot`                   | `pages/Auth/Forgot`                |
| 05  | 2FA challenge           | `/2fa`                      | `pages/Auth/TwoFactor`             |
| 06  | Dashboard               | `/`                         | `pages/Dashboard/Dashboard`        |
| 07  | Client list             | `/clients`                  | `pages/Clients/ClientList`         |
| 08  | Client detail           | `/clients/:id`              | `pages/Clients/ClientDetail`       |
| 09  | Product list            | `/products`                 | `pages/Products/ProductList`       |
| 10  | Quotation list          | `/quotations`               | `pages/Quotations/QuotationList`   |
| 11  | Quotation editor        | `/quotations/new|:id`       | `pages/Quotations/QuotationEditor` |
| 12  | Quotation preview/send  | `/quotations/:id/preview`   | (modal)                            |
| 13  | Invoice list            | `/invoices`                 | `pages/Invoices/InvoiceList`       |
| 14  | Invoice editor          | `/invoices/:id`             | `pages/Invoices/InvoiceEditor`     |
| 15  | Record payment          | `/invoices/:id/pay`         | (modal)                            |
| 16  | Payment list            | `/payments`                 | `pages/Payments/PaymentList`       |
| 17  | Receipt list            | `/receipts`                 | `pages/Receipts/ReceiptList`       |
| 18  | GST report              | `/reports/gst`              | `pages/Reports/GstReport`          |
| 19  | Revenue report          | `/reports/revenue`          | `pages/Reports/RevenueReport`      |
| 20  | Company settings        | `/settings/company`         | `pages/Settings/Company`           |
| 21  | Branches                | `/settings/branches`        | `pages/Settings/Branches`          |
| 22  | Users & roles           | `/settings/users`           | `pages/Settings/Users`             |
| 23  | Templates (invoice)     | `/settings/templates/inv`   | `pages/Settings/Templates`         |
| 24  | Templates (email/wa)    | `/settings/templates/msg`   | `pages/Settings/Templates`         |
| 25  | Reminders config        | `/settings/reminders`       | `pages/Settings/Reminders`         |
| 26  | Subscription / billing  | `/settings/billing`         | `pages/Settings/Billing`           |
| 27  | Super-admin tenants     | `/admin/tenants`            | `pages/Admin/Tenants`              |
| 28  | Super-admin plans       | `/admin/plans`              | `pages/Admin/Plans`                |
| 29  | Super-admin logs        | `/admin/logs`               | `pages/Admin/Logs`                 |
| 30  | Client portal quotation | `/portal/q/:token`          | `pages/Portal/PortalQuotation`     |
| 31  | Client portal invoice   | `/portal/i/:token`          | `pages/Portal/PortalInvoice`       |
| 32  | Client pay              | `/pay/:token`               | `pages/Portal/Pay`                 |
