# 5. UI / UX

## 5.1 Design tokens
| Token            | Light          | Dark         | Use                     |
|------------------|----------------|--------------|-------------------------|
| `--brand-900`    | #0F172A        | #0F172A      | Primary surface         |
| `--brand-700`    | #1D4ED8        | #3B82F6      | Buttons, links          |
| `--success`      | #10B981        | #34D399      | Paid                    |
| `--warning`      | #F59E0B        | #FBBF24      | Pending / partial       |
| `--danger`       | #DC2626        | #F87171      | Overdue / errors        |
| `--neutral-50`   | #F8FAFC        | #0F172A      | Page bg                 |
| `--neutral-100`  | #F1F5F9        | #1E293B      | Card bg                 |
| `--text-strong`  | #0F172A        | #F8FAFC      | Body text               |

Typography: **Inter** at 14px base; bold for headings, semibold (600) for labels.
Spacing: 4px grid. Radii: `4 / 8 / 12 / 16`.

## 5.2 Layout shell
- Left **fixed sidebar** (256px) with Dashboard, Clients, Products, Quotations, Invoices, Payments, Receipts, Reports, Settings.
- Top bar shows current user, tenant switcher (when super_admin), theme toggle, locale.
- Content area uses **12-column responsive grid** (`grid-cols-12` on lg, single col on mobile).

## 5.3 Components catalogue (all in `src/components/ui/`)
Button, IconButton, Input, Textarea, Select, Combobox, DatePicker, Switch, Checkbox, RadioGroup, Card, Modal/Drawer, Tabs, Table (sortable, paginated, sticky), Badge, Toast, Tooltip, Skeleton, EmptyState, FileUpload, Sidebar, Topbar.

All components are **typed** with `interface ComponentProps extends React.ComponentPropsWithoutRef<...>` to be drop-in.

## 5.4 Accessibility
- Color contrast ≥ 4.5:1.
- Every interactive element has a visible focus ring (`focus:ring-2 focus:ring-brand-500`).
- Forms use `<label for>` and ARIA `aria-describedby` for errors.
- Toasts use `role="status"`, modals trap focus.

## 5.5 Responsive breakpoints
| Name | Width   | Behaviour                                     |
|------|---------|-----------------------------------------------|
| sm   | 640px   | Cards stack, sidebar collapses to hamburger   |
| md   | 768px   | Two-col forms                                 |
| lg   | 1024px  | Sidebar always visible                        |
| xl   | 1280px  | Three-col KPI dashboards                      |
