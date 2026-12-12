# Arctic Hero Phase 2 — Frontend & UI Architecture Guide

**Owner:** Mahmudul Hasan (Frontend / UI development)
**Scope:** Phase 2 Frontend & Interface Deliverables (Tasks 1–12, 200 h)
**Stack:** Laravel 12 Blade, Tailwind CSS, Scoped CSS Tokens (`phase2-ui.css`), Alpine.js 3, Leaflet 1.9, Vite 7

---

## 1. UI Architecture & Design System

All Phase 2 interfaces extend Arctic Hero's obsidian (`#11110f`), taxi yellow (`#f5df00`), and arctic teal (`#18313a`) visual language via scoped `.ah-*` classes and CSS custom properties in `resources/css/phase2-ui.css` so zero Phase 1 styles are disrupted.

### Risk Visualization Scale (WCAG AA)
| Tier | Score Range | Token | Hex |
|---|---:|---|---|
| Low | `0–24` | `--ah-risk-low-bar` | `#16a34a` |
| Moderate | `25–49` | `--ah-risk-moderate-bar` | `#d97706` |
| Elevated | `50–74` | `--ah-risk-elevated-bar` | `#ea580c` |
| High | `75–100` | `--ah-risk-high-bar` | `#dc2626` |

> **Section 6.3 Safety Disclaimer:** Every ML safe-routing surface displays the mandatory indicative-only notice stating that model-derived risk estimates do not guarantee passenger safety.

---

## 2. Reusable Blade Component Library (`resources/views/components/ui/`)

| Component | Purpose |
|---|---|
| `<x-ui.page-header>` | Standardized eyebrow, H1 title, subtitle, breadcrumbs, and action slots |
| `<x-ui.kpi-card>` | Metric card with semantic tone, delta pill, metadata, and link |
| `<x-ui.status-badge>` | Unified status & risk badge (driver, document, maintenance, dispatch, risk tiers) |
| `<x-ui.risk-meter>` | Accessible `role="progressbar"` (0–100) risk bar with optional safety disclaimer |
| `<x-ui.card>` | Content panel with header, actions, and padded or flush body |
| `<x-ui.data-table>` | Horizontally scrollable keyboard-focusable table with `sr-only` caption |
| `<x-ui.filter-bar>` | Standardized search/filter toolbar with Clear link |
| `<x-ui.alert>` | Dismissible `role="status"` / `role="alert"` notification banner |
| `<x-ui.empty-state>` | Zero-data fallback block with CTA slot |
| `<x-ui.drawer>` | Slide-over drawer with `Tab`/`Shift+Tab` focus trap, `Escape` close, and return-focus restoration |
| `<x-ui.tabs>` | WAI-ARIA tablist with roving `tabindex` and `ArrowLeft`/`ArrowRight`/`Home`/`End` keyboard support |
| `<x-ui.map-shell>` | Leaflet map viewport with toolbar controls, risk legend, and safety disclaimer footer |
| `<x-ui.toast-stack>` | Global `aria-live="polite"` transient status toast queue |

---

## 3. Delivered Phase 2 Routes & Interfaces

| Module | Route | Named Route | Primary Views & JS Controller |
|---|---|---|---|
| Driver Management | `/admin/drivers`, `/create`, `/{id}`, `/{id}/edit` | `admin.drivers.*` | `resources/views/admin/drivers/*`, `driver-management.js` |
| Vehicle Assignments & Maintenance | `/admin/fleet/assignments` | `admin.fleet.assignments` | `resources/views/admin/vehicles/assignments.blade.php`, `vehicle-assignment.js` |
| Booking Calendar & Dispatch | `/admin/dispatch` | `admin.dispatch.index` | `resources/views/admin/dispatch/index.blade.php`, `dispatch-dashboard.js` |
| Safe-Routing Map & Comparison | `/safe-routing` | `safe-routing.index` | `resources/views/routes/safe-routing.blade.php`, `partials/route-comparison.blade.php`, `safe-routing-map.js` |
| Multi-Stop Tourist Planner | `/journey-planner` | `journey-planner.index` | `resources/views/journey/planner.blade.php`, `journey-planner.js` |
| Business Analytics & Charts | `/admin/analytics` | `admin.analytics.index` | `resources/views/admin/analytics/index.blade.php`, `analytics-dashboard.js` |
| Customer Notifications & Booking UX | `/my/notifications`, `/dashboard`, `/booking` | `notifications.index`, `booking.create` | `resources/views/notifications/index.blade.php`, `customer-notifications.js` |

---

## 4. Backend Integration Handoff Contract (Ashraful Sakib)

All interactive Phase 2 JS modules route requests through `fetchPhase2Endpoint(url, options, sampleFallback)` in `resources/js/phase2/api-client.js`. As soon as the matching Laravel JSON routes are implemented, the UI automatically transitions from sample mode (`source: 'sample'`) to live API persistence (`source: 'api'`) with no frontend rewrites:

| Module | Endpoint | Method | Expected Payload / Response |
|---|---|---|---|
| Driver shift status | `/admin/api/drivers/{id}/status` | `PATCH` | `{ status: "on_duty\|available\|off_duty\|inactive" }` |
| Driver document verify/upload | `/admin/api/drivers/{id}/documents[/{docId}]` | `POST` / `PATCH` / `DELETE` | `{ type, number, issued_at, expires_at, status, file_name }` |
| Vehicle driver pairing | `/admin/api/vehicles/{id}/assignments` | `POST` / `DELETE` | `{ vehicle_id, driver_id, shift_window, notes }` |
| Vehicle maintenance log | `/admin/api/vehicles/{id}/maintenance`, `/admin/api/maintenance/{logId}` | `POST` / `PATCH` | `{ service_type, priority, scheduled_date, workshop, estimated_cost, status }` |
| Booking dispatch update | `/admin/api/dispatch/{bookingId}` | `PATCH` | `{ driver_id, dispatch_status, notes }` |
| ML safe-routing evaluation | `/api/safe-routing/evaluate` | `POST` | Request: `{ origin, destination, time_window, preference }` → Response: `{ routes: [...], evaluated_at }` |
| Business analytics aggregation | `/admin/api/analytics?range=7d\|30d\|90d` | `GET` | `{ label, kpis, daily_series, status_mix, vehicle_classes, risk_distribution, top_corridors, drivers }` |
| Customer notifications | `/api/notifications/{id}/read`, `/api/notifications/read-all`, `/api/notifications/preferences` | `PATCH` / `POST` / `DELETE` | `{ read: boolean }` / preference flags |

---

## 5. Accessibility, Responsive Design & Verification

- **Keyboard & Screen Readers:** Focus-trapped drawers, WAI-ARIA arrow-key tabs, `aria-live="polite"` dynamic summaries, `:focus-visible` outlines, and `@media (forced-colors: active)` high-contrast rules.
- **Viewports & Print:** Verified zero horizontal overflow from `320px` small mobile through `768px` tablet and `1440px` desktop, `44px` minimum touch targets on coarse pointers, scrollable desktop admin sidebar, and clean `@media print` stylesheets.
- **Verification Commands:**
  - Production build: `npm run build`
  - Laravel Feature & Unit suite: `php vendor/phpunit/phpunit/phpunit`
  - Playwright Phase 2 E2E & responsive suite: `npx playwright test tests/e2e/phase2-ui.spec.js --config=tests/e2e/playwright.config.js --project=chromium`
