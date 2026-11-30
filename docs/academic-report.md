# Arctic Hero: A Company-Operated Taxi Booking and Tourist Transportation Management System for Oulu, Finland

**An Academic Project Report**

- **Project:** Arctic Hero taxi booking and tourist transportation management system
- **Company:** Arctic Hero (company number 3481963-9, VAT FI34819639), Oulu, Finland
- **Team members:** Ashraful Sakib, Mahmudul Hasan
- **Planned effort:** 200 hours per member, 400 hours in total
- **Report date:** November 2026

---

## Abstract

This report documents the design, implementation, and evaluation of Arctic Hero, a web-based taxi booking and tourist transportation management system developed for a company-operated taxi service in Oulu, Finland. The project was carried out by a two-member team over a combined effort of 400 hours. The application was built with Laravel 12, Blade, Tailwind CSS, and Alpine.js, supported by a MySQL relational database in its intended deployment configuration.

Unlike on-demand ride-hailing platforms, Arctic Hero models a manual confirmation workflow: customers initiate a booking request — optionally as guests — and the company reviews the pending request, contacts the customer, and confirms or rejects it. The system covers the full booking lifecycle through an auditable status history, a transparent fare estimation model with immutable fare snapshots on each booking, customer-initiated cancellation requests, reviews of completed trips, and a suite of administrative workbenches for managing bookings, vehicles, customers, pricing rules, locations, reviews, reports, and contact submissions.

Quality was addressed continuously rather than as a final phase. The delivered system is covered by PHPUnit unit and feature tests and by Playwright end-to-end suites running across Chromium, Firefox, and WebKit, including responsive, accessibility, and visual-regression checks.

The report describes the requirements that guided the work, the division of labour within the team, the architectural and database design decisions, the implemented functionality, the testing strategy, and an honest evaluation of the results, including current limitations and directions for future development.

---

## 1. Introduction

### 1.1 Background

Taxi services in smaller Finnish cities such as Oulu tend to operate on a traditional model: a customer calls or emails the company, a dispatcher records the request, and a driver is assigned manually. This model is well suited to the local market — where tourism creates seasonal demand for airport transfers and sightseeing journeys — but it leaves the company with little structured record-keeping and gives customers no visibility into the status of their request.

The purpose of this project was to bring this workflow online without changing its essential character. The client company, Arctic Hero, already operates a fleet in Oulu and handles bookings by phone and email. What was required was not an automated ride-hailing platform but a system that formalises the existing manual process: booking requests would be captured in a database, priced consistently, and managed through a defined lifecycle, while administrators retained full human control over confirmation.

### 1.2 Problem statement

For the customer, the existing process offered no fare transparency, no way to review past journeys, and no reliable record of what was requested. For the company, booking details lived in individual phone calls and inboxes, pricing depended on the judgment of whoever answered the phone, and there was no consolidated view of fleet usage, customer history, or service quality.

The problem addressed by this project can therefore be stated as follows: how to design and build a web application that digitises the intake, pricing, and administration of taxi bookings for a company-operated service, while preserving the manual confirmation step that defines the business model, and while keeping the system maintainable and testable enough to be operated by a very small team.

### 1.3 Objectives

The project set out with the following objectives:

1. **Digitise the booking intake.** Provide a multi-step booking form that works both for registered customers and for guests, with session preservation so that a guest who logs in or registers mid-flow does not lose the booking they were making.
2. **Make pricing consistent and transparent.** Replace judgment-based quoting with a configurable pricing model — base fare plus distance and time components plus extensible extra charges — and store an immutable fare snapshot on every booking.
3. **Formalise the booking lifecycle.** Implement an auditable state model (pending, contacted, confirmed, rejected, completed, cancelled, cancellation requested) with a full status history so that every change is traceable to a person and a moment in time.
4. **Give customers self-service visibility.** Provide booking history, status timelines, cancellation requests, and reviews of completed trips.
5. **Provide administrative workbenches.** Build the internal tools the company needs: booking management, fleet management, customer account management, pricing and location configuration, review moderation, reporting, a contact inbox, and company settings.
6. **Establish quality practices.** Support the system with automated tests at the unit, feature, and browser level, and document it for both customers and operators.

### 1.4 Scope and delimitations

The scope of this project was deliberately constrained. The following capabilities are explicitly out of scope: a driver portal, automatic assignment of drivers to bookings, live vehicle tracking, online payment processing, and AI-assisted features. Payment records exist in the schema as placeholders (a payment method and status on each booking) so that online payments can be added later, but the initial release coordinates payment offline. These delimitations were agreed with the practical reality that a two-person team had to deliver a dependable core rather than a broad but fragile surface, and they match the business, where a dispatcher confirms every journey manually anyway.

---

## 2. Requirements

### 2.1 Functional requirements

The functional requirements of the system can be grouped around four user perspectives.

**Public visitors** may browse the homepage, view the company fleet with photographs and specifications, explore Oulu tourist and transport locations on a Leaflet/OpenStreetMap map, and submit contact messages through a rate-limited form.

**Customers** may begin a booking as a guest, providing pickup and destination addresses (reverse-geocoded to coordinates via the map interface), date, time, passenger and luggage counts, and a vehicle type. The system estimates distance and duration, calculates a fare breakdown, and — on login or registration — stores the booking with a generated booking code. Registered customers can then view their booking history and status timelines, request cancellations on eligible bookings, submit one review per completed trip, and manage their own profile.

**Administrators** may process the booking queue: review each pending request, mark it contacted, confirm or reject it, record internal notes, and complete it after the trip, with every transition validated and written to the status history. They manage the vehicle fleet through full CRUD with image uploads, manage vehicle types and pricing rules (which feed directly into fare calculation), manage public location records with validated coordinates, moderate reviews and post official responses, adjust customer account status, configure company settings such as the notification email address, read and resolve contact submissions, and monitor summary reports.

**The system** is required to send notifications on booking submission to both the customer and the administrative email address, to maintain an auditable record of every booking state change, to enforce account status (deactivated customers lose access), and to degrade gracefully when an external route provider is unavailable.

### 2.2 Non-functional requirements

The main non-functional requirements were as follows:

- **Reliability of pricing.** Fare snapshots must be immutable; a later change to pricing rules must not retroactively alter an existing booking.
- **Graceful degradation.** The system must remain usable without third-party services; route estimation falls back to a local haversine-based model if the routing provider is unreachable or returns invalid data.
- **Security.** Authentication uses Laravel Breeze with email verification; role authorisation and account-status enforcement are applied through middleware on every applicable route; form requests validate all input server-side; the contact form is throttled.
- **Accessibility and responsiveness.** All pages must work across desktop and mobile viewports and meet keyboard, screen-reader, and contrast requirements; this was audited explicitly during the quality phase.
- **Testability.** Behaviour must be verifiable through automated tests that can run against isolated databases without touching the application database.
- **Operability.** The system must be documentable and supportable by a small team, with an operations guide covering deployment, backups, and troubleshooting.

---

## 3. Methodology and Project Management

### 3.1 Approach

The team of two worked through a task breakdown agreed at the start of the project, with responsibilities split primarily between backend engineering and frontend engineering, and with both members sharing quality assurance and documentation duties. Work proceeded in vertical slices — schema, then models and seed data, then booking flow, then administrative tooling, then hardening and testing — so that at each stage there was a running application rather than a collection of parts. Version control with Git was used throughout; the commit history shows when each slice of functionality was delivered, and the project planning documents were reconciled against Git evidence at the end of the project so that reported status reflects what was actually committed, not what was merely intended.

### 3.2 Division of labour

Ashraful Sakib was responsible for the Laravel foundation and the backend: the database schema, Eloquent models and seed data, booking routes and request validation, the guest-to-login session flow, fare calculation and booking creation, the routing and notification services, and the administrative backend logic for bookings, vehicles, customers, pricing, locations, and reports. He also carried the primary responsibility for the PHPUnit test suite and the security and validation review.

Mahmudul Hasan was responsible for the frontend and user experience: the base design system, the homepage, authentication and dashboard interfaces, the multi-step booking UI with its map and fare summary, the fleet and routes pages, the administrative shell and workbench screens, and the customer-facing booking history and review interfaces. He additionally led the accessibility audit, cross-browser quality assurance, responsive testing, the end-to-end UI checks, and the customer guide and demo preparation.

### 3.3 Effort accounting

The project was planned at 200 hours per member, 400 hours in total, and each member's aggregate actual effort was confirmed at 200 hours. Because no task-level timesheet was kept, the per-task "actual" figures in the planning documents are budget-weighted allocations rather than measured entries — a limitation we acknowledge openly in the records. The completion ledger was held at 249 credited hours while the final batches were implemented and locally verified; the remaining 151 hours were credited only once that work had been merged and pushed to the main branch. This separation between "done and merged" and "verified but pending merge" was deliberate: it prevented optimistic reporting from inflating the recorded completion state.

---

## 4. System Design

### 4.1 Architectural overview

The application follows the conventional Laravel layered architecture, kept deliberately thin so that a two-person team could reason about it end to end. HTTP controllers remain small and delegate to request validators, Eloquent models, and a small set of service classes; presentation is handled by Blade templates; and cross-cutting concerns (authentication, admin authorisation, account-status enforcement) are handled by middleware rather than scattered checks. The admin area is a separate controller namespace behind a shared middleware group, so the public customer experience and the internal workbenches are clearly separated in the codebase as well as in the interface.

The service layer is intentionally small. `FareCalculator` computes fare components from vehicle-type rates and a supplied extra charge. `RouteEstimator` attempts an OSRM-compatible routing service and falls back to a local estimate. `PricingRuleService` resolves the active configurable extra-charge rules. `BookingNotificationService` dispatches booking notifications to the customer and the company address and is responsible for containing delivery failures so that a mail outage cannot break a booking submission. `CompanySettings` centralises company configuration. Extracting these behaviours into services was a later refactoring step: the booking controller originally contained fare and routing logic directly, and moving it out made both the controller and the test surface substantially cleaner.

### 4.2 Database design

The relational schema comprises eleven primary tables. The following summarises their roles:

| Table | Purpose |
|---|---|
| `users` | Customer and admin identity, phone, role, active status |
| `vehicle_types` | Configurable seating capacity and fare rates (base, per km, per minute) |
| `vehicles` | Company-owned vehicles with images and operational status |
| `bookings` | Journey data, vehicle type, and the immutable estimated-fare breakdown |
| `booking_status_histories` | Auditable status changes with actor and timestamp |
| `reviews` | One review per completed booking, enforced by a unique constraint |
| `locations` | Public Oulu tourist and transport locations with coordinates |
| `pricing_rules` | Extensible extra-charge rules |
| `notifications` | Laravel database notifications |
| `contact_submissions` | Public contact messages with delivery state |
| `company_settings` | Administrative configuration |

Two design decisions here deserve explanation. First, fare values are denormalised onto each booking (`base_fare`, `distance_fare`, `time_fare`, `extra_charge`, `total_fare`) by design rather than computed on demand. This is the snapshot pattern: the estimate a customer saw and accepted is preserved exactly as it was, and later pricing changes have no retroactive effect. Second, bookings reference vehicle *types* rather than individual vehicles. In this business, the dispatcher assigns a concrete vehicle during confirmation, not during intake, so the schema models that reality instead of anticipating an automated assignment the company did not ask for.

### 4.3 The booking lifecycle

The booking lifecycle is the conceptual core of the system. A booking is created as `pending`; when a dispatcher begins handling it, the state becomes `contacted`; from there it is either `confirmed` or `rejected`; a confirmed booking becomes `completed` after the trip. Customers may request cancellation from the pending, contacted, or confirmed states, moving the booking to `cancellation_requested`, which the dispatcher resolves to `cancelled` or leaves in place. Every transition is validated against this state model — in both the customer-facing and administrative controllers — and every change is appended to `booking_status_histories`. Reviews are gated by state: only a customer with a `completed` booking may review it, and only one review per booking is permitted.

This explicit state model, with its history table, replaces the implicit workflow that previously lived in phone calls and memory. It also made testing tractable: transition validation can be exercised exhaustively by feature tests without any browser at all.

### 4.4 Fare and route estimation

Fare estimation combines a linear model with configurable rules. Given a vehicle type's base fare, per-kilometre rate, and per-minute rate, together with a distance and duration estimate, the fare is the sum of the three components plus any extra charge resolved from active pricing rules; each component is recorded separately so that the customer's breakdown and the stored snapshot correspond exactly.

Route estimation is external-first with local fallback. When an OSRM-compatible service is configured, the system queries it with a three-second timeout and accepts the answer only if the returned distance and duration are positive numbers; otherwise it logs a warning and computes a local estimate from the haversine distance between the two coordinates, multiplied by a road factor of 1.25, assuming an average speed of 35 km/h. The fallback values are calibrated to Oulu's geography rather than being generic constants. This design keeps a third-party dependency from becoming a single point of failure for the booking flow — the customer always receives an estimate, and the operator is informed in the logs when estimates are degraded.

---

## 5. Implementation

### 5.1 Technology stack

The system is built on Laravel 12 (PHP 8.2+) with Laravel Breeze providing the authentication and profile management foundation. Server-rendered Blade templates carry the interface, styled with Tailwind CSS 4 and made interactive with Alpine.js where light client-side behaviour is needed; no separate JavaScript application framework is used, which keeps the frontend surface small and approachable. MySQL 8 is the intended database for development and production, while SQLite is used for the automated test environments because it allows each test run to operate on a disposable database. Maps use Leaflet with OpenStreetMap tiles, both for the public routes explorer and for coordinate entry in the booking form. Vite performs the frontend build, and PHPUnit 11 and Playwright drive the test suites.

### 5.2 Customer-facing functionality

The public site presents the company, the fleet with photographs, and a map-based explorer of Oulu locations. The booking flow is the central experience. It is a multi-step journey: the customer specifies pickup and destination using an address or a map pin, then date, passengers, and luggage, then a vehicle type — with the estimated fare breakdown visible before anything is submitted. A guest may walk all steps; on submission they are asked to log in or register, and the booking they built is preserved across that interruption in the same session. This guest-first flow removes the most substantial barrier a small operator faces online: forcing registration before a customer has decided to book anything.

After submission, the customer receives a booking code and email confirmation, and the booking appears in their history with a status timeline. From there they can request a cancellation (subject to state validation) and, once a trip is completed, submit exactly one review. Reviews in turn feed back into the operator's quality loop through the moderation workbench.

### 5.3 Administrative functionality

The admin area is organised as a set of workbenches behind a single middleware gate. The dashboard summarises operational state and links each workbench. The booking queue supports search and filtering, and each booking's detail view shows the fare snapshot, the full status history, both customer and internal notes, and the validated state-transition actions. Vehicle management provides full CRUD with image upload. Customer management provides lookup and detailed history, and account-status control for enforcement (an account can be deactivated, which immediately blocks login and access paths through the `active` middleware). Pricing-rule management edits the same rules that feed fare calculation, so administrative changes take effect immediately in new estimates while leaving existing snapshots untouched. Location management edits the records displayed on the public map. The review workbench allows moderation and official responses; the contact inbox tracks inbound messages and their resolution; the reports view aggregates operational metrics; and the settings workbench stores company configuration, including the notification address used by the mail flows.

### 5.4 Notifications

Booking submission triggers two notifications — one to the customer and one to the company's configured address — through a service that isolates delivery failures deliberately. If a mail transport error occurs, the booking still succeeds; the failure is reported and logged, and the endpoint response reflects the state. This decision separates the customer-critical path (storing the booking) from the best-effort path (email delivery), matching how a small operator actually works: email can be retried; a booking lost to an intermittent SMTP failure is lost outright. Mail is sent synchronously in the current release, which is documented, with a queue worker noted as the appropriate production hardening step.

---

## 6. Testing and Quality Assurance

Testing was treated as part of the development loop rather than a concluding phase, though the final weeks were deliberately reserved for the hardening and quality passes.

**Unit tests** cover the fare calculator in isolation, verifying the arithmetic of the fare components and total across representative rate combinations.

**Feature tests** exercise the framework end of the application: seventeen feature suites covering the complete booking flow (including the guest-to-login session handover), booking actions (cancellation and review validation), the dashboard, the profile, the fleet and routes pages, the contact page, and every administrative controller — bookings, contact submissions, customer management, fleet management, and the remaining operations — together with a cross-workflow integration suite, notification failure handling, and route-estimator edge cases.

**Browser end-to-end tests** using Playwright drive the real application in Chromium, Firefox, and WebKit against a temporary SQLite database and session directory, so no browser test run can perturb the configured application database. The suites cover the cancellation and review workflows, customer account management, and responsive behaviour across viewports. A visual-regression suite, currently baseline-comparing the customer-facing list and detail screens on mobile and desktop in Chromium, guards against unintended layout drift.

**Accessibility and cross-browser QA** were audited as explicit work items rather than left as good intentions: keyboard navigation, screen-reader semantics, and contrast were reviewed across the delivered pages, and fixes were applied where the audit found problems. These checks are documented in the planning material as complete, verified work items.

The deliberate boundary between the PHPUnit layer and the browser layer reflects cost: behavioural invariants such as state-transition validation can be proven cheaply and exhaustively in feature tests, so the browser suites are reserved for what only browsers can show — real layout, real interaction, real reproducibility across engines.

---

## 7. Results and Evaluation

### 7.1 Delivered scope

The delivered system satisfies the six objectives set out in Section 1.3. The full booking workflow, from guest intake to completed trip with review, is operational; fare snapshots and their calculation model are implemented as designed; the status history provides an audit record for every booking; the customer self-service surfaces (history, timelines, cancellation requests, reviews, profile) are present; the administrative workbenches are all functional; and the test suites run at unit, feature, and browser level with meaningful coverage. The seed data produces a realistic Oulu environment — vehicle types, a fleet, public locations, and demo accounts — sufficient for evaluation and demonstration without any manual data entry.

At the time of writing, all planned functionality is implemented, verified, and merged to the main branch, with the repository pushed through commit `1a19da9`. The team's planning ledger records the full 400 planned hours as credited across both members, with no merge or completion gates remaining open. The system presented for evaluation is that merged state.

### 7.2 Verification against requirements

Against the functional requirements of Section 2.1, all listed public, customer, and administrative behaviours are implemented and covered by at least one automated test layer. Against the non-functional requirements, the snapshot pricing model is enforced structurally (the booking table stores its own breakdown), graceful degradation of route estimation is implemented with explicit logging and edge-case tests, notification failures are contained and surfaced, and the accessibility and responsiveness requirements were the subject of dedicated audit passes.

### 7.3 Limitations

An honest evaluation requires stating what the system does not do. There is no online payment collection; payment fields are placeholders for a future integration. There is no driver portal, automatic vehicle assignment, or live tracking — all excluded deliberately and still absent. Mail delivery is synchronous, and the operation is documented as needing a queue worker if load grows. The visual-regression suite baselines a subset of screens rather than the whole interface, notably the customer-facing views and not yet all admin screens. Finally, the task-level hour accounting is allocative rather than measured, which limits the precision of any process conclusions drawn from the planning documents.

---

## 8. Discussion

Several design choices in this project ran against the default direction of modern web applications, and it is worth recording why. The most significant was preserving manual confirmation in a sector that has broadly moved toward automation. A real-time dispatch system would have been more technically ambitious, but it would have modelled a business that does not exist here: Arctic Hero's operators judge each journey themselves, know their customers, and confirm by contact. Building automation around that reality would have produced a mismatch that no amount of engineering could resolve. The design instead invests its complexity where the business feels pain — intake, pricing consistency, record-keeping, and audit — and leaves the dispatch judgment with the humans who exercise it.

The second was choosing a server-rendered Blade application over a single-page frontend. For a two-member team building both an operational booking flow and a substantial admin toolset, the server-rendered approach minimised the duplicated validation and state-management surface, kept both members productive on the same codebase, and made the accessibility audit more tractable. The client-side interactivity that mattered — map entry, multi-step navigation, the fare summary — was achievable with Alpine.js at a fraction of the cost of a larger framework.

The fallback-oriented design of route estimation reflects a broader principle adopted throughout: the system should remain correct and usable when its dependencies misbehave. Third-party routing, outbound mail, and map tiles are the three external touchpoints, and each is either cached, contained, or degradable. In a small operator's deployment environment, institutional resilience of this kind matters more than peak features.

Working in a two-person team concentrated the usual process lessons. Vertical slices and continuous integration through Git kept the pair synchronised with low ceremony, and reconciling the planning ledger against Git evidence at the end exposed the gap between reported and verifiable completion — a gap that the team chose to publish in its own records rather than smooth over. On reflection, keeping a task-level timesheet from the start would have removed the need for budget-weighted hour allocations and is the single process change we would make on a comparable project.

---

## 9. Conclusion and Future Work

This project set out to bring the booking operations of a small, company-operated taxi service in Oulu onto a maintained, testable web platform without distorting the manual confirmation workflow that defines the business. The resulting system — Arctic Hero — delivers a guest-capable multi-step booking flow with transparent, snapshotted fare estimation; an auditable booking lifecycle; customer self-service for history, cancellation, and reviews; a complete set of administrative workbenches; and layered automated tests spanning unit, feature, and browser levels across the three major rendering engines.

The work confirms the central premise that a disciplined, deliberately scoped application is realistic for a small team where a broad and speculative one would not be, and that the practices which make software dependable — explicit state models, immutable records of decisions, dependency fallback, and layered automated testing — are affordable at this scale and repay themselves during development rather than only after it.

Future work follows naturally from the limitations deliberately accepted in this release. The clearest next steps are the adoption of a queued mail transport for production resilience, a genuine online payment integration built on the existing payment fields, broadened visual-regression baselines for all admin screens, direct browser-based task-level time logging on any subsequent project, and — if the operational need emerges — a driver-facing portal and live vehicle tracking, both of which the current schema and state model are positioned to accommodate without rework of the customer flow.

---

## References

1. Laravel Framework documentation, Laravel 12. https://laravel.com/docs
2. Laravel Breeze authentication starter kit. https://laravel.com/docs/starter-kits
3. PHPUnit documentation. https://docs.phpunit.de
4. Playwright end-to-end testing documentation. https://playwright.dev
5. Leaflet mapping library and OpenStreetMap tile and data services. https://leafletjs.com, https://www.openstreetmap.org
6. OSRM (Open Source Routing Machine) HTTP API. http://project-osrm.org
7. Project repository internal documentation: `README.md`, `docs/customer-guide.md`, `docs/operations.md`, `project-planning/task-breakdown.md`
