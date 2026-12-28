# MELOS Gym Manager — Backend (Application B)

Laravel 12 / PHP 8.3 REST API — the **sole authority** for business logic and persistence of the MELOS gym management platform. Consumed by the standalone Next.js frontend (Application A, see the repository root / sibling `frontend` docs).

## Stack

| Concern | Technology |
| --- | --- |
| Language | PHP 8.3, `declare(strict_types=1)` everywhere |
| Framework | Laravel 12, API-only (no Blade pages) |
| Database | MySQL 8 in production, SQLite in dev/tests (`DB_CONNECTION`) |
| Cache / Queue | Redis in production (`CACHE_STORE=redis`, `QUEUE_CONNECTION=redis`); database/file drivers in dev |
| Auth | Laravel Sanctum — **personal access tokens (bearer)** |
| Tests | PHPUnit (unit + feature + authorization), in-memory SQLite |

## Architecture

Modular, layered. Dependency direction: **Presentation → Application → Domain**, with Infrastructure implementing contracts defined by inner layers. The Domain layer never touches Laravel HTTP, Eloquent or controllers.

```
app/
├── Core/                          # Shared kernel
│   ├── Domain/                    # Value Objects (Money, VatBreakdown), DomainRuleViolationException
│   ├── Application/DTOs/          # Base DTO (typed, snake_case→camelCase mapping, enum casting)
│   ├── Infrastructure/Http/       # ForceJsonResponse, EnsurePermission middleware
│   └── Shared/Http/               # QueryParameters (pagination/search/sort/filter contract), base Controller
│
└── Modules/                       # Business modules (only dirs that are actually used)
    ├── Identity/                  # Auth (login/logout/me/password), users, roles, permissions
    ├── Members/                   # Member registry, QR/card codes, events (MemberRegistered)
    ├── Memberships/               # Plans + subscription lifecycle
    │   ├── Domain/MembershipRules # Pure business rules (expiry, freeze allowance, renewal start)
    │   ├── Services/              # MembershipService (orchestrates), MembershipPlanService
    │   ├── Events/                # Purchased / Frozen / Unfrozen / Cancelled / Expired
    │   └── Commands/              # memberships:expire (scheduled)
    ├── Payments/                  # Charges & refunds, settlement, PaymentRecorded/Refunded events
    ├── Finance/                   # Invoices (VAT 24% split), debts view, expenses, mark-overdue command
    ├── Attendance/                # Check-in/out with membership+capacity rules, MemberCheckedIn event
    ├── Classes/                   # Class types, sessions, bookings (capacity, cancel cutoff)
    ├── Staff/                     # Staff members (trainers, reception, …)
    ├── Portal/                    # Member self-service portal (phone-only login, member tokens)
    ├── Notifications/             # In-app notifications, announcements, email/SMS channels, listeners
    ├── Reports/Queries/           # Revenue / Attendance / Membership report queries
    ├── Dashboard/Queries/         # DashboardStatsQuery — every number computed from the DB
    └── Settings/                  # Typed settings registry + service (cached)
```

### Request flow (write path)

```
HTTP Request → Controller (thin) → Form Request (validation)
→ DTO → Application Service (transaction orchestration)
→ Domain rules (MembershipRules, Money value object)
→ Repository contract → Eloquent repository → Database
→ API Resource (response)
```

### Cross-module effects

Domain events + queued listeners keep modules decoupled:

- `MembershipPurchased` → invoice auto-issue (Finance), in-app notification to managers
- `PaymentRecorded` / `PaymentRefunded` → receipt email, invoice settlement/reversal
- `MemberBookedSession` / `SessionCancelled` → member emails
- `MembershipExpired` / expiring-soon → staff in-app notifications, member email/SMS
- Scheduled daily: `memberships:expire`, `finance:mark-overdue` (see `routes/console.php`)

## Getting started

```bash
# 1. Dependencies
composer install

# 2. Environment
cp .env.example .env
php artisan key:generate
# Dev without a database server: keep DB_CONNECTION=sqlite
# Production: fill the MySQL 8 + Redis blocks in .env.example

# 3. Database (SQLite file is created automatically in dev)
php artisan migrate --seed
#   → seeds permissions, roles, the admin account and a full demo gym

# 4. Run
php artisan serve            # http://127.0.0.1:8000  — API at /api/v1
php artisan queue:work       # production only (QUEUE_CONNECTION=redis)

# 5. Tests
php artisan test             # 64 tests, 200+ assertions
```

### Demo accounts (development seed only — change before any real deployment)

| Role | Email | Password |
| --- | --- | --- |
| Administrator | `admin@melos.local` | `password` |
| Manager | `manager@melos.local` | `password` |
| Receptionist | `reception@melos.local` | `password` |
| Trainer | `trainer@melos.local` | `password` |

## Authentication & authorization

- **Sanctum bearer tokens** (`POST /api/v1/auth/login` → `{ token, expires_at }`). Token lifetime: `SANCTUM_TOKEN_EXPIRATION` (default 10 years). Logout revokes only the current token; password change revokes all others.
- **RBAC**: roles (`admin`, `manager`, `receptionist`, `trainer` — editable via `PUT /roles/{id}/permissions`) carry permission slugs (`members.create`, `payments.refund`, …). The `admin` role bypasses the catalog.
- Route middleware `permission:<slug>` authorizes endpoints; `FormRequest::authorize()` re-checks on writes.
- Rate limiting: `throttle:auth` (10/min per IP+email) on auth endpoints, 240/min for authenticated traffic.

## API surface (v1)

All endpoints are versioned under `/api/v1`. Full contract: see `../docs/API-CONTRACT.md`.

Standardized list query parameters: `page`, `per_page` (≤100), `search`, `sort`, `direction`, plus module filters. Responses: Laravel paginator shape (`data`, `links`, `meta`); errors: `{ message, code, errors? }` with consistent status codes (401 unauthenticated / 403 forbidden / 404 not found / 422 validation or domain rule violation).

```
auth:        login, logout, me, password, forgot-password, reset-password
dashboard:   GET /dashboard
members:     CRUD + search/filter/sort (QR uuid, member code, card number)
photos:      POST/GET/DELETE /members/{id}/photo (private disk, authenticated streaming only)
measurements: GET/POST /members/{id}/measurements, DELETE /measurements/{id} (body measurements)
plans:       GET/POST/PUT /membership-plans
memberships: GET /memberships, purchase, renew, freeze, unfreeze, cancel, adjust
payments:    GET/POST /payments, POST /payments/{id}/refund
finance:     invoices CRUD-lite, void, /finance/debts, expenses + categories
attendance:  GET /attendance, /attendance/open, check-in, check-out (rotating QR tokens)
classes:     class-types CRUD, sessions (schedule/cancel), bookings (book/cancel/status)
staff:       CRUD
notifications: own notifications (list/read/read-all/unread-count), announcements CRUD
reports:     /reports/revenue, /reports/attendance, /reports/memberships
settings:    GET/PUT /settings (typed registry, cached)
users/roles: CRUD + role permissions (users.manage)
portal:      phone login, me, visits, announcements, qr-token (rotating), photo (self), measurements (self), schedule, bookings
```

## Business rules (highlights)

- **Rotating entry QR (portal)**: portal tokens are `MEL1.<payload>.<HMAC>` strings with a `QR_TOKEN_TTL`s lifetime (default 120); check-in verifies signature + expiry server-side, so photos/screenshots of a member's QR stop working within minutes. Printed cards keep the permanent member code / uuid.
- **Money**: integer cents everywhere (`Money` value object, bcmath). VAT-inclusive prices; `€45.00 @24% → €36.29 net + €8.71 VAT` (invoice balances always reconcile).
- **Membership lifecycle**: `pending → active → (frozen ⇄ active) → expired/cancelled`. Renewals start the day after the current term ends; overlapping purchases are blocked unless `memberships.allow_overlap` is enabled.
- **Freeze**: allowance from the plan; the end date is extended by the days actually frozen, capped by the remaining allowance.
- **Check-in**: QR uuid / member code / card number; requires an active membership (configurable grace days after expiry), blocks frozen/blacklisted members, duplicates and gym capacity overflow (`attendance.max_concurrent_visits`).
- **Debts**: open invoices (unpaid/partial). Payments settle invoices inside one DB transaction; refunds reverse the settlement.
- **Class bookings**: capacity enforced, duplicate bookings blocked, cancellation cutoff `classes.cancel_min_hours`, session cancellation cancels + notifies all booked members.

## Testing

```bash
php artisan test
```

- **Unit**: `Money` (VAT splits, rounding, clamped subtraction), `MembershipRules` (expiry, freeze extension, admission windows).
- **Feature/API**: authentication lifecycle, members CRUD + validation, membership purchase/renew/freeze/cancel + overlap rules, payments (settle/partial/overpay/refund), debts view, attendance rules (grace, duplicates, frozen), classes (booking, capacity, cutoff), settings.
- **Authorization**: role boundaries (receptionist vs trainer vs admin), private notifications, unauthenticated access.
- **SMS drivers**: driver selection (`log`/`http`), templated payload delivery over JSON and form APIs, missing-endpoint and gateway-failure paths.

### Integration smoke test

```bash
php artisan migrate:fresh --seed --force
php artisan serve --port=8000 &
python3 ../scripts/api_smoke_test.py   # 12 steps: login → invoice → payment → attendance → freeze → booking → refund → reports → permission boundaries
```

The same flow runs in CI (`.github/workflows/ci.yml`, `api-smoke` job) on every push/PR, alongside the PHPUnit suite (`backend-tests` job) and the frontend lint/build checks (`frontend-checks` job).

## Production checklist

1. `composer install --no-dev --optimize-autoloader`
2. `.env`: MySQL 8 credentials, `CACHE_STORE=redis`, `QUEUE_CONNECTION=redis`, real SMTP (`MAIL_MAILER=smtp`), production SMS (`SMS_DRIVER=http` + `SMS_HTTP_*`, see below), `SANCTUM_TOKEN_EXPIRATION`, `FRONTEND_URL` (password-reset links)
3. `php artisan migrate --force` and seed only `PermissionSeeder` + your admin user (skip `DemoGymSeeder`)
4. Change the seeded passwords immediately; `php artisan config:cache route:cache`
5. Run the scheduler (`php artisan schedule:work`) and one or more queue workers
6. TLS in front of everything; CORS for the frontend origin if not proxied same-origin

### SMS delivery drivers

`SMS_DRIVER` selects the channel (`config/sms.php`):

| Driver | Use | Configuration |
| --- | --- | --- |
| `log` *(default)* | Development — messages are written to the application log | — |
| `http` | Production — generic HTTP gateway covering JSON APIs (Routee, SMSFactor, webhooks) and form APIs (Twilio) | `SMS_HTTP_ENDPOINT`, `SMS_HTTP_FORMAT=json\|form`, `SMS_HTTP_HEADERS` (JSON string, e.g. `{"Authorization":"Bearer ..."}`), `SMS_HTTP_FROM`, `SMS_HTTP_TIMEOUT` |

The payload is template-driven: the literal `{to}` / `{message}` placeholders in the configured payload are replaced per message, so any provider request shape works without code changes. Unknown `SMS_DRIVER` values fail fast at boot; gateway errors raise `SmsDeliveryException` from the sender (see `tests/Feature/SmsDriverTest.php`).
