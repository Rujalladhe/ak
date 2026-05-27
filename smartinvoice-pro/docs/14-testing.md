# 14. Testing Guide

## 14.1 Test Pyramid

```
                     ┌─────────────┐
                     │     E2E     │   Postman / Cypress
                     │  ~5 flows   │   (manual + CI)
                     └─────────────┘
                  ┌────────────────────┐
                  │     Feature        │   PHPUnit Feature tests
                  │   ~20 scenarios    │   (API → DB integration)
                  └────────────────────┘
            ┌──────────────────────────────┐
            │           Unit               │   PHPUnit Unit + Vitest
            │  ~100 isolated tests         │   (services, utils, components)
            └──────────────────────────────┘
```

---

## 14.2 Backend Tests (PHPUnit)

### Configuration
- File: `backend/phpunit.xml`
- Test DB: `smartinvoice_test` (separate MongoDB database, auto-dropped after each test)
- Base class: `tests/TestCase.php` — wires up tenant context, drops test DB on tearDown

### Run all tests
```bash
cd backend
php artisan test
```

### Run only unit tests
```bash
php artisan test --testsuite=Unit
```

### Run only feature tests
```bash
php artisan test --testsuite=Feature
```

### Run a specific test
```bash
php artisan test --filter=GstServiceTest
php artisan test tests/Feature/QuotationToInvoiceFlowTest.php
```

### With coverage
```bash
XDEBUG_MODE=coverage php artisan test --coverage --min=80
```

### Inside Docker
```bash
docker exec smartinvoice-pro-api-1 php artisan test
```

### Test categories

**Unit Tests** (`tests/Unit/`)
| File | Coverage |
|------|----------|
| `GstServiceTest.php` | GSTIN/PAN regex, CGST+SGST vs IGST switching, discount-before-tax math, HSN summary aggregation, zero-rate handling, edge cases (0.1%, 0.25%, 28%) |
| `NumberingServiceTest.php` | Redis INCR sequence, FY (Apr-Mar) rollover, prefix templating, concurrent safety |

**Feature Tests** (`tests/Feature/`)
| File | Scenarios |
|------|-----------|
| `AuthTest.php` | Register tenant + admin, login (password), login (OTP), refresh rotation, protected routes 401, JWT revocation |
| `TenantIsolationTest.php` | Tenant A cannot see tenant B's quotations/invoices/clients; `allTenants()` bypasses scope for admin queries |
| `QuotationToInvoiceFlowTest.php` | Create quotation → approve → auto-invoice generated with same items/totals; event fired; WhatsApp/email jobs queued |
| `InvoiceLifecycleTest.php` | Partial payment → status `partial`; full payment → status `paid`; receipt generated; balance decremented; audit log written |

### Writing new tests

```php
<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Auth\JwtService;

class ExampleTest extends TestCase
{
    public function test_authenticated_endpoint_works(): void
    {
        $tenant = Tenant::factory()->create();
        $user = User::factory()->for($tenant)->create();
        $token = app(JwtService::class)->issue($user);

        $response = $this->withHeaders(['Authorization' => "Bearer {$token['access_token']}"])
            ->getJson('/api/v1/dashboard');

        $response->assertOk()
            ->assertJsonStructure(['kpis', 'recent_invoices']);
    }
}
```

### Mocking external services
Use Laravel's HTTP fake:
```php
Http::fake([
    'graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.xxx']]], 200),
    'api.razorpay.com/*' => Http::response(['id' => 'order_xxx', 'status' => 'created'], 200),
]);
```

---

## 14.3 Frontend Tests (Vitest)

### Configuration
- File: `frontend/vite.config.ts` (vitest section)
- Setup: `frontend/src/tests/setup.ts` — imports `@testing-library/jest-dom/vitest`
- Environment: jsdom

### Run all tests
```bash
cd frontend
npm test
```

### Watch mode
```bash
npm test -- --watch
```

### With coverage
```bash
npm test -- --coverage
```

### Run a specific file
```bash
npm test src/tests/auth.store.test.ts
```

### Test categories

| File | Coverage |
|------|----------|
| `src/tests/auth.store.test.ts` | Zustand login/logout, hasPermission wildcard resolution, token persistence to localStorage |
| `src/tests/gst.utils.test.ts` | Line total math, discount → GST sequence, intra/inter-state switching, zero-rate items |

### Writing new tests
```tsx
import { render, screen } from '@testing-library/react';
import { describe, it, expect } from 'vitest';
import Dashboard from '@/pages/Dashboard/Dashboard';

describe('Dashboard', () => {
  it('renders KPI cards', () => {
    render(<Dashboard />);
    expect(screen.getByText(/Pending Approvals/i)).toBeInTheDocument();
    expect(screen.getByText(/Invoices This Month/i)).toBeInTheDocument();
  });
});
```

### Mocking API calls
```ts
import { vi } from 'vitest';
import axios from '@/api/axios';

vi.spyOn(axios, 'get').mockResolvedValue({
  data: { kpis: { pending_approvals: 5, revenue_this_month: 125000 } },
});
```

---

## 14.4 E2E Tests (Postman)

### Collection
File: `tests/smartinvoice.postman_collection.json`

### Run via Newman (CLI)
```bash
npm install -g newman
newman run tests/smartinvoice.postman_collection.json \
  --env-var "base=http://localhost:8000/api/v1" \
  --reporters cli,json \
  --reporter-json-export tests/results.json
```

### Run in Postman GUI
1. Open Postman
2. Import → `tests/smartinvoice.postman_collection.json`
3. Set collection variable `base = http://localhost:8000/api/v1`
4. Run the collection (top-right Runner button)

### Scenarios covered
1. **Register tenant** — creates company + admin, stores access/refresh tokens
2. **Create client** — adds a B2B client with GSTIN
3. **Create quotation** — items with HSN, GST rates
4. **Approve quotation** — triggers auto-invoice flow
5. **Dashboard** — verifies KPI counters incremented

### CI integration
GitHub Actions workflow (`.github/workflows/e2e.yml`):
```yaml
- name: E2E tests
  run: |
    docker compose up -d
    sleep 30
    newman run tests/smartinvoice.postman_collection.json \
      --env-var "base=http://localhost:8000/api/v1"
```

---

## 14.5 Manual Test Plan

### Pre-release smoke test (15 min)
- [ ] Register a new tenant via `/register`
- [ ] Verify welcome email received
- [ ] Login with newly-created credentials
- [ ] Add a client with GSTIN
- [ ] Add a product with HSN code 9988, GST 18%
- [ ] Create a quotation, save as draft
- [ ] Edit quotation, send to client (verify WhatsApp + email logs)
- [ ] Open client portal link (incognito), approve via OTP
- [ ] Verify invoice auto-generated
- [ ] Open generated PDF — confirm QR code, totals, GST breakdown
- [ ] Record a payment (UPI manual)
- [ ] Verify receipt PDF generated
- [ ] Check dashboard KPIs reflect new data
- [ ] Logout and re-login

### GST compliance check
- [ ] Intra-state invoice: CGST = SGST = (rate/2) of taxable
- [ ] Inter-state invoice: IGST = full rate of taxable
- [ ] Discount applied before tax (not after)
- [ ] HSN summary table sums to total taxable
- [ ] GST Report B2B/B2C totals match invoice list filter

### Multi-tenancy check
- [ ] Create two tenants, log in as each
- [ ] Tenant A creates 3 invoices
- [ ] Tenant B sees zero invoices (isolation confirmed)
- [ ] Tenant A's quotation share token is NOT accessible by tenant B's user

### Permission check
- [ ] Login as Staff role → cannot access `/api/v1/payments` (record permission denied)
- [ ] Login as Accountant → can record payments but cannot delete invoices
- [ ] Login as Company Admin → has all module access

---

## 14.6 Load Testing

### Tool: k6
```js
// loadtest/login.js
import http from 'k6/http';
import { check } from 'k6';

export const options = {
  stages: [
    { duration: '30s', target: 50 },
    { duration: '1m', target: 200 },
    { duration: '30s', target: 0 },
  ],
};

export default function () {
  const res = http.post('http://localhost:8000/api/v1/auth/login', JSON.stringify({
    email: 'demo@smartinvoice.app',
    password: 'Demo@1234',
  }), { headers: { 'Content-Type': 'application/json' } });
  check(res, { 'status 200': (r) => r.status === 200 });
}
```

Run:
```bash
k6 run loadtest/login.js
```

### Target SLAs
| Endpoint | p95 latency | Throughput |
|----------|-------------|------------|
| POST /auth/login | < 250ms | 200 req/s |
| GET /dashboard | < 400ms | 100 req/s |
| POST /quotations | < 600ms | 50 req/s |
| POST /invoices | < 800ms | 30 req/s (includes PDF + QR) |
| GET /invoices?limit=20 | < 200ms | 300 req/s |

---

## 14.7 Security Testing

### Tools
- **OWASP ZAP** — automated scan against staging
- **Trivy** — container image vulnerability scan
- **GitGuardian** — secrets leak scan in CI
- **Snyk** — composer + npm dependency CVE scan

### Manual security checks
- [ ] SQL/NoSQL injection: `' OR 1=1 --` in client name field — sanitized
- [ ] XSS: `<script>alert(1)</script>` in invoice notes — escaped on render
- [ ] CSRF: stateless JWT prevents CSRF, but verify no `withCredentials` cookies
- [ ] Path traversal: PDF download with `../../etc/passwd` — rejected
- [ ] JWT replay: revoked token cannot be reused after logout
- [ ] OTP brute-force: 6 wrong attempts → throttled for 10 min
- [ ] Rate limit: 100 req/min per IP per tenant — verify 429 response

---

## 14.8 Continuous Integration

GitHub Actions (`deployment/ci/github-actions.yml`):

```yaml
name: CI

on:
  push: { branches: [main] }
  pull_request: { branches: [main] }

jobs:
  backend:
    runs-on: ubuntu-latest
    services:
      mongodb:
        image: mongo:7
        ports: ['27017:27017']
      redis:
        image: redis:7
        ports: ['6379:6379']
    steps:
      - uses: actions/checkout@v4
      - uses: shivammathur/setup-php@v2
        with: { php-version: '8.3', extensions: 'mongodb, redis' }
      - run: composer install --no-progress
      - run: cp .env.example .env && php artisan key:generate
      - run: php artisan test --coverage --min=80
        working-directory: backend

  frontend:
    runs-on: ubuntu-latest
    steps:
      - uses: actions/checkout@v4
      - uses: actions/setup-node@v4
        with: { node-version: '20' }
      - run: npm ci && npm test && npm run build
        working-directory: frontend

  docker:
    needs: [backend, frontend]
    if: github.ref == 'refs/heads/main'
    runs-on: ubuntu-latest
    steps:
      - uses: actions/checkout@v4
      - uses: docker/login-action@v3
        with:
          username: ${{ secrets.DOCKER_USER }}
          password: ${{ secrets.DOCKER_PASS }}
      - run: |
          docker build -t smartinvoice/backend:${{ github.sha }} -f deployment/docker/backend.Dockerfile .
          docker build -t smartinvoice/frontend:${{ github.sha }} -f deployment/docker/frontend.Dockerfile .
          docker push smartinvoice/backend:${{ github.sha }}
          docker push smartinvoice/frontend:${{ github.sha }}
```

---

## 14.9 Coverage Targets

| Layer | Minimum coverage |
|-------|------------------|
| GstService | 95% (financial logic) |
| InvoiceService | 90% (core domain) |
| Auth services | 90% (security-critical) |
| Controllers | 75% |
| Frontend stores | 80% |
| Frontend components | 60% |
| **Overall** | **80%** |

CI fails if coverage drops below 80%.
