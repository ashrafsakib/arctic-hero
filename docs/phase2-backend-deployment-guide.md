# Arctic Hero Phase 2 — Backend Architecture, API Reference & Deployment Guide

**Owner:** Ashraful Sakib (Backend / Full-Stack development)
**Scope:** Phase 2 Backend & Integration Deliverables (Tasks 1–11, 200 h)
**Stack:** Laravel 12, PHP 8.2+, SQLite (testing) / MySQL 8 (production), OSRM-compatible Routing Engine, External ML Risk-Prediction HTTP API

---

## 1. Backend Architecture Overview

Phase 2 extends Arctic Hero with cleanly separated contracts, domain services, and JSON APIs:

| Layer | Location | Responsibility |
|---|---|---|
| Configuration | `config/phase2.php` | Routing engine, ML risk service, dispatch conflict buffer, document expiry window, notification channels |
| Service Contracts | `app/Contracts/` | `RoutingEngineInterface`, `RiskPredictionServiceInterface` |
| Integrations | `app/Services/Integrations/` | `ExternalApiClient` (timeout/retry/Bearer/latency logging), `IntegrationHealthService` |
| Driver & Compliance | `app/Services/Drivers/DriverManagementService.php` | Driver CRUD, document uploads, verifier audit trail, expired-permit blocking |
| Fleet Operations | `app/Services/Fleet/FleetOperationsService.php` | Transactional driver-vehicle assignments, maintenance holds & auto-restore |
| Dispatch & Scheduling | `app/Services/Dispatch/DispatchSchedulingService.php` | ±45-min overlap detection, passenger capacity checks, status sync & audit history |
| Routing & ML Risk | `app/Services/Routing/`, `app/Services/Risk/` | `OsrmRoutingEngine`, `RouteRecommendationService`, `MlRiskPredictionService` + DB prediction logging |
| Analytics & Reporting | `app/Services/Analytics/AnalyticsAggregationService.php` | Multi-window (`7d`/`30d`/`90d`/custom) KPIs, series, corridors, driver rankings, CSV export |
| Notifications & Reminders | `app/Services/Notifications/BookingReminderService.php`, `app/Notifications/CustomerRideAlert.php` | Dispatch alerts, idempotent 24h/1h trip reminders, preference-aware delivery |
| Security & Rate Limiting | `app/Http/Middleware/ApplySecurityHeaders.php`, `app/Providers/Phase2ServiceProvider.php` | Security headers (`nosniff`, `SAMEORIGIN`, `Referrer-Policy`, `Permissions-Policy`), `phase2-routing` (30/min) & `phase2-api` (90/min) throttles |

---

## 2. Phase 2 Database Schema

Six incremental migrations (`2026_12_12_000001` – `2026_12_12_000006`) extend the Phase 1 database without breaking existing data:

- `drivers` — driver roster, unique code/email/license, expiry date, shift status, rating, on-time rate.
- `driver_documents` — permits & winter certificates linked to `drivers`, stored file paths, expiry index, verifier audit fields.
- `vehicle_assignments` — active/historical driver-to-vehicle shift pairings (`is_active` indexed).
- `vehicle_maintenance_logs` — scheduled/in-progress/completed/overdue workshop records and costs.
- `bookings` *(altered)* — adds nullable `driver_id`, `vehicle_id`, `dispatch_status`, `dispatched_at`, `dispatch_notes`, `selected_route_id`, `estimated_risk_score`, `multi_stop_itinerary`.
- `vehicles` *(altered)* — adds `odometer_km`, `next_service_km`, `next_service_date`, `winter_tires`.
- `route_risk_predictions` — persistent audit log of all ML safe-routing evaluations (`source`, `model_version`, `latency_ms`, `weather_context`, `routes_payload`).
- `notification_preferences` — per-user opt-in toggles (`email_confirmations`, `driver_assigned_alert`, `reminder_24h`, `reminder_1h`, `winter_route_advisories`, `preferred_channel`).

---

## 3. Phase 2 API Reference

### Public / Customer APIs
| Method & Path | Middleware | Purpose |
|---|---|---|
| `POST /api/safe-routing/evaluate` | `throttle:phase2-routing` | Evaluate alternative Oulu corridors with ML risk scoring & prediction logging |
| `GET /api/safe-routing/corridors` | `throttle:phase2-routing` | Active Oulu stops and configured bounding box |
| `GET /api/notifications` | `auth`, `active`, `throttle:phase2-api` | List authenticated customer's persisted alerts |
| `PATCH /api/notifications/{id}/read` | `auth`, `active`, `throttle:phase2-api` | Mark a notification read/unread (user-scoped) |
| `POST /api/notifications/read-all` | `auth`, `active`, `throttle:phase2-api` | Mark all unread notifications read |
| `DELETE /api/notifications/{id}` | `auth`, `active`, `throttle:phase2-api` | Dismiss a notification (user-scoped) |
| `PATCH /api/notifications/preferences` | `auth`, `active`, `throttle:phase2-api` | Save reminder & safety alert preferences |

### Admin APIs (`auth`, `admin`, `throttle:phase2-api`)
| Method & Path | Purpose |
|---|---|
| `GET /admin/api/integrations/health` | Subsystem diagnostics (DB, storage, routing mode, ML risk mode, dispatch config) |
| `GET /admin/api/drivers` | Driver roster & compliance JSON feed |
| `PATCH /admin/api/drivers/{driver}/status` | Update shift status (blocks activation if compliance expired) |
| `POST /admin/api/drivers/{driver}/documents` | Upload/create driver compliance document |
| `PATCH /admin/api/drivers/{driver}/documents/{document}` | Verify or flag document status |
| `DELETE /admin/api/drivers/{driver}/documents/{document}` | Delete document & remove stored file |
| `POST /admin/api/vehicles/{vehicle}/assignments` | Transactionally assign compliant driver to active vehicle |
| `DELETE /admin/api/vehicles/{vehicle}/assignments` | Unassign current driver |
| `POST /admin/api/vehicles/{vehicle}/maintenance` | Log maintenance (with optional immediate maintenance hold) |
| `PATCH /admin/api/maintenance/{maintenanceLog}` | Update maintenance status & auto-restore vehicle on completion |
| `GET /admin/api/dispatch` | Filterable dispatch schedule JSON feed |
| `PATCH /admin/api/dispatch/{booking}` | Dispatch booking with compliance, capacity, and overlap validation |
| `POST /admin/api/dispatch/{booking}/check-conflicts` | Pre-flight conflict check without mutating state |
| `GET /admin/api/ml-predictions` | Logged ML route risk evaluations & summary telemetry |
| `GET /admin/api/analytics` | Live aggregated KPIs, series, status mix, risk distribution & leaderboards |
| `GET /admin/api/analytics/export` | Streaming `text/csv` analytics report download |

---

## 4. Connecting External OSRM & ML Prediction Services

Configure the research workstream's ML prediction API and routing engine via `.env`:

```dotenv
PHASE2_ROUTING_DRIVER=osrm
PHASE2_ROUTING_URL=https://your-osrm-host.example.com
PHASE2_ROUTING_API_KEY=
PHASE2_ROUTING_TIMEOUT=6

PHASE2_ML_RISK_DRIVER=http
PHASE2_ML_RISK_URL=https://your-ml-service.example.com
PHASE2_ML_RISK_TOKEN=your-bearer-token
PHASE2_ML_RISK_TIMEOUT=5
PHASE2_ML_RISK_CACHE_TTL=300
PHASE2_ML_MODEL_VERSION=oulu-winter-ml-v1.0
```

- When either upstream service is blank or unreachable, Arctic Hero logs a structured warning and falls back gracefully to deterministic Oulu corridor and winter risk estimates (`source: "fallback"`), keeping booking and map views 100% operational.
- Verify live integration status anytime via `GET /admin/api/integrations/health`.

---

## 5. Production Deployment Checklist

1. **Install dependencies & build assets:**
   ```bash
   composer install --no-dev --optimize-autoloader
   npm ci && npm run build
   ```
2. **Run Phase 2 database migrations & storage symlink:**
   ```bash
   php artisan migrate --force
   php artisan storage:link
   ```
   *(Optional for staging/demo environments: `php artisan db:seed --class=Phase2Seeder`)*
3. **Cache Laravel configuration, routes, and Blade views:**
   ```bash
   php artisan optimize
   ```
4. **Configure cron scheduler for upcoming booking reminders:**
   ```cron
   * * * * * cd /path/to/arctic-hero && php artisan schedule:run >> /dev/null 2>&1
   ```
   The scheduler runs `bookings:send-reminders --hours=24` hourly and `--hours=1` every 15 minutes (`routes/console.php`).
5. **Post-deploy verification:**
   - Check `/up` and `GET /admin/api/integrations/health` (as admin).
   - Run `php vendor/phpunit/phpunit/phpunit` in staging before cutover.
   - Confirm security headers (`X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`) on public responses.

---

## 6. Webapp-Only Extension Modules (No External ML Server Required)

Three additional full-stack modules run entirely inside the Laravel application and SQLite/MySQL database:

### A. Driver Portal (`/driver`)
- **Access:** Authenticated users with `role = driver` (`EnsureUserIsDriver` middleware, alias `driver`). Demo account seeded by `Phase2Seeder`: `mikko.virtanen@arctichero.fi` / `password`.
- **Capabilities:**
  - `GET /driver` — Driver's own active and completed trips, vehicle assignment, license expiry banner, and daily KPIs.
  - `PATCH /driver/shift` — Toggle shift status (`available` / `on_trip` / `off_duty`), blocked automatically when compliance/license is expired.
  - `PATCH /driver/trips/{booking}/status` — Advance assigned trip stages (`assigned` → `en_route` → `arrived` → `in_progress` → `completed`), syncing `Booking::status` and `BookingStatusHistory` audit trail.

### B. Live Trip Tracking & Shareable ETA Link (`/track/{token}`)
- **Schema:** Migration `2026_12_13_000001_add_tracking_token_to_bookings_table.php` adds unique `bookings.tracking_token` (auto-generated on create).
- **Routes:**
  - `GET /track/{token}` — Public, privacy-safe tracking page with Leaflet Oulu route map, 5-step trip timeline, live ETA, and 15-second auto-polling (`tripTrackerPage` Alpine component).
  - `GET /api/track/{token}` — Privacy-safe JSON feed (rate-limited via `throttle:phase2-api`; omits customer email, phone, and internal admin notes).

### C. Promo Codes, Receipts & Invoicing
- **Schema:** Migration `2026_12_13_000002_create_promo_codes_table_and_booking_discount_columns.php` adds `promo_codes` table and `promo_code_id`, `promo_code`, `discount_amount`, `invoice_number`, `paid_at` on `bookings`.
- **Routes & Capabilities:**
  - `POST /api/promo-codes/validate` — Validates percentage/fixed discounts, date windows, minimum fare, and usage limits live during booking Step 2 (`OULU15`, `AIRPORT10` seeded by `Phase2Seeder`).
  - `GET /admin/promo-codes` — Full admin CRUD for promo codes, usage counters, and active toggles.
  - `GET /bookings/{booking}/receipt` & `GET /admin/bookings/{booking}/receipt` — Printable HTML invoice/receipt with auto-generated `AH-YYYY-NNNNNN` invoice number and Finnish 10% passenger transport VAT breakdown.
