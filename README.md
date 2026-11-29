# CargoTrace — Global Shipment Visibility & Tracking Platform

> **A resilient logistics tracking, status state machine, delay intelligence, and geospatial visibility platform.**

[![Live Demo](https://img.shields.io/badge/Live_Demo-Railway.app-00C7B7?style=for-the-badge&logo=railway&logoColor=white)](https://cargo-trace-production.up.railway.app)
[![Laravel 12](https://img.shields.io/badge/Laravel-12.x-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)](https://laravel.com)
[![PHP 8.2+](https://img.shields.io/badge/PHP-8.2%2B-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://php.net)
[![MySQL 8+](https://img.shields.io/badge/MySQL-8.x-4479A1?style=for-the-badge&logo=mysql&logoColor=white)](https://mysql.com)
[![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-3.x-38B2AC?style=for-the-badge&logo=tailwind-css&logoColor=white)](https://tailwindcss.com)
[![Leaflet.js](https://img.shields.io/badge/Leaflet-1.9-199900?style=for-the-badge&logo=leaflet&logoColor=white)](https://leafletjs.com)
[![Open-Meteo API](https://img.shields.io/badge/Open--Meteo-Marine_Weather-007ACC?style=for-the-badge&logo=open-meteo&logoColor=white)](https://open-meteo.com)
[![Chart.js](https://img.shields.io/badge/Chart.js-4.x-FF6384?style=for-the-badge&logo=chartdotjs&logoColor=white)](https://www.chartjs.org)
[![Automated Tests](https://img.shields.io/badge/Automated_Tests-100%25_Passing-brightgreen?style=for-the-badge&logo=githubactions&logoColor=white)](#7-automated-test-suite-execution)
[![License: MIT](https://img.shields.io/badge/License-MIT-yellow?style=for-the-badge)](#9-attributions--license)

---

### 🌐 Live Production Deployment
* **Live Public URL:** [https://cargo-trace-production.up.railway.app](https://cargo-trace-production.up.railway.app)
* **Cloud Platform:** Railway.app (PaaS + Managed MySQL 8)

#### Demo Access Credentials:
| Role | Email | Password | Access Scope |
| :--- | :--- | :--- | :--- |
| **System Administrator** | `admin@cargotrace.com` | `password` | Full system audit logs, user management, and exception resolution |
| **Logistics Operator** | `operator@cargotrace.com` | `password` | Shipment operations, checkpoint logging, and Global Fleet Map |
| **Importer Customer** | `customer@cargotrace.com` | `password` | Consignee portal, quick shipment search, and tracking timeline |

---

### Quick Navigation
- [1. Executive Summary & Problem Statement](#1-executive-summary--problem-statement)
- [2. System Architecture & Data Modeling](#2-system-architecture--data-modeling)
- [3. Key Platform Features](#3-key-platform-features)
- [4. Local Setup & Installation Guide](#4-local-setup--installation-guide)
- [5. Demo Accounts & RBAC Roles](#5-demo-accounts--rbac-roles)
- [6. REST API & Postman Integration](#6-rest-api--postman-integration)
- [7. Automated Test Suite Execution](#7-automated-test-suite-execution)
- [8. Known Limitations & Future Work](#8-known-limitations--future-work)
- [9. Attributions & License](#9-attributions--license)

---

## 1. Executive Summary & Problem Statement

### 1.1 The Industry Problem
In modern international trade and maritime freight logistics, visibility over high-value cargo remains heavily fragmented:
* **Information Silos:** Importers, freight forwarders, and logistics operators must manually cross-reference dozens of disparate carrier web portals, fragmented EDI messages, and email PDF updates.
* **Customer Blindness:** Consignees and customers are frequently kept in the dark regarding actual container positions, transit checkpoints, and customs hold incidents until delivery schedules are already breached.
* **Undetected Transit Delays:** Disruptions such as maritime weather anomalies, port congestions, or customs inquiries occur mid-voyage but are only recognized reactively, causing costly downstream supply-chain penalties and broken customer SLAs.
* **Absence of Governance & Auditability:** Traditional logistics systems lack strict state verification and tamper-resistant audit trails, leaving disputes over who authorized a status transition or resolved a cargo exception unresolved.

### 1.2 The Engineering Solution: CargoTrace
**CargoTrace** addresses these operational vulnerabilities through an enterprise-grade visibility and event processing engine:
1. **Deterministic Lifecycle State Machine:** Enforces a linear, monotonic progression (`CREATED` &rarr; `BOOKED` &rarr; `PICKED_UP` &rarr; `IN_TRANSIT` &rarr; `DELIVERED`) with immutable event logs and strict terminal status protection.
2. **Configurable Delay Intelligence Engine:** Dynamically measures SLA deviations between estimated arrival (`eta`) and agreed expected arrival (`expected_arrival`), categorizing operational risks into `LOW`, `MEDIUM`, and `HIGH` delay severity levels with real-time badges.
3. **Geospatial Route Visualization & Marine Weather:** Integrates Leaflet.js and OpenStreetMap with live maritime meteorological forecasts from the Open-Meteo Marine API, caching weather conditions around vessel coordinates for 30 minutes.
4. **Global Fleet Command Center:** Equips operations managers with a bird’s-eye interactive map tracking active worldwide maritime routes and vessel locations simultaneously.
5. **Defense-in-Depth Governance:** Enforces OWASP-aligned security hardening, brute-force rate limiters, strict mass-assignment guards, comprehensive audit logging (`audit_logs`), and customer in-app notifications (`notifications`).

---

## 2. System Architecture & Data Modeling

### 2.1 Multi-Tier Layered Architecture
CargoTrace is constructed on a decoupled, maintainable service-layer architecture in Laravel 12:

```
[ Browser / Client ] ─── HTTPS / JSON ─── [ Reverse Proxy / Web Server ]
                                                     │
                                                     ▼
                                      [ Laravel 12 Routing & Middleware ]
                                      ├── Throttling (RateLimiter: 60/min API, 5/min Login)
                                      ├── Authentication (Session / Laravel Sanctum)
                                      └── RBAC Authorization (EnsureUserHasRole: Admin, Operator, Customer)
                                                     │
                                                     ▼
                                      [ Web & API Controllers Layer ]
                                      ├── ShipmentWebController / ShipmentApiController
                                      ├── ShipmentTrackingWebController / TrackingApiController
                                      ├── ShipmentExceptionWebController / ExceptionApiController
                                      └── FleetMapWebController / DashboardAnalyticsWebController
                                                     │
                                                     ▼
                                      [ Service & Domain Logic Layer ]
                                      ├── ShipmentService (CRUD, Filtering, SLA Sorting)
                                      ├── TrackingService (Linear State Machine & Checkpoints)
                                      ├── EtaService (Dynamic Delay Calculation & SLA Severity)
                                      ├── ExceptionService (Disruption Lifecycle & ETA Triggers)
                                      ├── WeatherService (Open-Meteo HTTP Client & 30-min Cache)
                                      └── DashboardAnalyticsService (Aggregations & Chart.js Data)
                                                     │
                                                     ▼
                                      [ Eloquent ORM & Query Scopes ]
                                                     │
                                                     ▼
                                        [ MySQL 8+ Relational Store ]
```

### 2.2 Domain Diagrams
The architectural diagrams are available in the repository:
* **UML Use Case Diagram:** [`docs/diagrams/use_case_diagram.jpg`](docs/diagrams/use_case_diagram.jpg) — Details actor interactions across Administrator, Logistics Operator, and Customer personas.
* **Physical Entity-Relationship Diagram (ERD):** [`docs/diagrams/erd_diagram.jpg`](docs/diagrams/erd_diagram.jpg) — Illustrates table relationships, foreign key constraints, cascading policies, and indexes.

### 2.3 The 9 Minimum Core Database Entities

| No | Entity / Model | Database Table | Primary Purpose & Key Relationships |
| :---: | :--- | :--- | :--- |
| **1** | `User` | `users` | Multi-role platform actors (`admin`, `operator`, `customer`), password hashes, and Sanctum API tokens. |
| **2** | `Carrier` | `carriers` | International shipping lines (e.g., Maersk, MSC, CMA CGM) with carrier codes, contact details, and status. |
| **3** | `Location` | `locations` | Global transshipment seaports, airports, and logistics hubs with geographic decimal GPS coordinates (`latitude`, `longitude`). |
| **4** | `Shipment` | `shipments` | Core cargo consignment entity tracking unique tracking numbers, status, weight, volume, SLA timelines, and `is_delayed` flags. |
| **5** | `ShipmentItem` | `shipment_items` | Manifest cargo items with HS codes, package descriptions, weights, and dimensions (cascades on shipment deletion). |
| **6** | `TrackingEvent` | `tracking_events` | Immutable chronological waypoint and milestone events recording status transitions, locations, and GPS coordinates. |
| **7** | `ShipmentException` | `shipment_exceptions` | Operational bottlenecks (e.g., weather, customs hold, port congestion), impact hours, severity, and resolution details. |
| **8** | `Notification` | `notifications` | Targeted in-app alerts dispatched to customers and operators upon status transitions or disruption events. |
| **9** | `AuditLog` | `audit_logs` | Immutable system-wide governance audit trail tracking actor IDs, actions, target entities, IP addresses, and JSON state diffs. |

---

## 3. Key Platform Features

### 3.1 Strict Lifecycle State Machine & Immutability
* **Monotonic Lifecycle Flow:**
  ```
  [ CREATED ] ──> [ BOOKED ] ──> [ PICKED_UP ] ──> [ IN_TRANSIT ] ──> [ DELIVERED ] (Terminal)
                                                           │   ▲
                                                           └───┘ (Multiple Waypoint Checkpoints)
  ```
* **Terminal Status Protection:** Once a cargo reaches `DELIVERED`, further mutations, deletions, or new event additions are permanently rejected (returning HTTP 422 / domain exceptions).
* **Intermediate Checkpoints:** While in `IN_TRANSIT`, operators may register unlimited waypoints and coordinate updates without altering the primary lifecycle stage.

### 3.2 Deterministic ETA & Configurable Delay Engine
* **Dynamic SLA Computation:** The platform constantly evaluates `eta` against `expected_arrival`. If `eta > expected_arrival`, the cargo is flagged with `is_delayed = true`.
* **Configurable Severity Thresholds:**
  * **Low Severity:** `1 - 6 hours` deviation (Yellow badge).
  * **Medium Severity:** `7 - 24 hours` deviation (Orange badge).
  * **High Severity:** `> 24 hours` deviation (Red badge).
* **Automatic ETA Recalculation:** When an operational exception is reported with estimated impact hours, `EtaService` automatically recalculates and advances the shipment's ETA and sets appropriate delay warnings.

### 3.3 Exception Management Center
* **Disruption Categories:** Supports 6 maritime disruption types: `WEATHER_DISRUPTION`, `PORT_CONGESTION`, `CUSTOMS_HOLD`, `DOCUMENTATION_ISSUE`, `TECHNICAL_MALFUNCTION`, and `ROUTE_DEVIATION`.
* **Investigation Workflow:** Managed through a tri-state lifecycle (`OPEN` &rarr; `INVESTIGATING` &rarr; `RESOLVED`).
* **Resolution Integrity:** Resolving an exception requires documented operator notes and automatically logs a non-repudiation entry in `audit_logs`.

### 3.4 Geospatial Mapping & Live Marine Weather
* **Interactive Waypoint Maps:** Individual shipment tracking pages display Leaflet.js interactive maps centered on real-time vessel positions, complete with polyline routes linking Origin &rarr; Waypoints &rarr; Destination.
* **Maritime Weather Integration:** Queries the **Open-Meteo Marine Forecast API** at the vessel's latest latitude and longitude. Weather conditions (temperature, wind speed, condition description) are retrieved with fallback resilience and cached for 30 minutes in the database store.
* **Global Fleet Command Center (`/fleet-map`):** An administrative map plotting all active international shipments worldwide with color-coded status markers, delay pulse indicators, and interactive popup cards.

### 3.5 Real-Time Operational Analytics & Chart.js
* **Zero Static Dummy Data:** The analytics engine (`DashboardAnalyticsService`) computes real-time operational aggregates directly from MySQL:
  * Total Shipments, Active In-Transit Cargo, Delivered Shipments, Delayed Warnings, Open Exceptions, and On-Time SLA Delivery Rate (%).
* **Visual Data Charts:**
  * **Lifecycle Status Distribution (Doughnut Chart):** Interactive breakdown of cargo across state-machine phases.
  * **Carrier Volume Allocation (Bar Chart):** Real-time distribution of containers handled across shipping lines.

### 3.6 Advanced Multi-Criteria Search & Filtering
* **Keyword Search:** Deep multi-column query scanning shipment numbers, cargo types, and customer names.
* **Facet Filters:** Single-click filtering by Status, Carrier, Origin/Destination Port, Delay Flag, and Date Ranges.
* **SLA Urgency Sorting:** Sort options including SLA Urgency (`expected_arrival asc`), Cargo Weight, Newest, and Oldest, preserving query string parameters across pagination links.

### 3.7 Enterprise Security & Governance Hardening
* **OWASP Defense-in-Depth:**
  * Rate limiting on login routes (maximum 5 attempts per minute per IP/email; 6th attempt blocked with HTTP 429).
  * API group rate limiting (60 requests per minute).
  * Strict mass-assignment protection (`$fillable` enforced across all 9 models; public registration strictly enforces `role: customer`).
  * 100% XSS sanitization across all Blade views with zero raw `{!!` unescaped user-input tags.
  * Strict CSRF verification on all POST actions.
  * Parameterized Eloquent queries impervious to SQL injection probes.

---

## 4. Local Setup & Installation Guide

### 4.1 System Prerequisites
* **PHP:** Version 8.2 or higher (with `pdo_mysql`, `mbstring`, `openssl`, `curl`, `fileinfo` extensions enabled)
* **Composer:** Version 2.x
* **Database Server:** MySQL 8.0+ / MariaDB 10.4+ (e.g., via XAMPP)
* **Node.js & npm:** Node.js v18+ and npm v9+
* **Git:** Version 2.x

### 4.2 Step-by-Step Installation

1. **Clone the Repository:**
   ```bash
   git clone https://github.com/Antoniusmnk/Cargo-Trace.git "Cargo Trace"
   cd "Cargo Trace"
   ```

2. **Install PHP Dependencies:**
   ```bash
   composer install
   ```

3. **Configure Environment File:**
   ```bash
   copy .env.example .env
   ```
   Generate the application encryption key:
   ```bash
   php artisan key:generate
   ```

4. **Configure Database Credentials in `.env`:**
   Open `.env` and verify your MySQL database configuration:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=cargotrace
   DB_USERNAME=root
   DB_PASSWORD=
   ```
   *(Ensure the database `cargotrace` exists in MySQL or create it via `mysql -u root -e "CREATE DATABASE cargotrace;"`)*.

5. **Run Migrations & Seeders:**
   Executes all database migrations and seeds realistic global shipping lines, world ports, shipments, tracking waypoints, exceptions, audit logs, and demo users:
   ```bash
   php artisan migrate:fresh --seed
   ```

6. **Install Frontend Assets:**
   ```bash
   npm install
   npm run build
   ```

7. **Launch the Local Development Server:**
   ```bash
   php artisan serve
   ```
   Open your browser and navigate to: **`http://127.0.0.1:8000`**

---

## 5. Demo Accounts & RBAC Roles

The database seeder automatically initializes three pre-configured accounts representing the platform's role-based access control matrix:

| Persona | Role Identifier | Email Address | Password | Permissions & Access Scope |
| :--- | :---: | :--- | :--- | :--- |
| **System Administrator** | `admin` | `admin@cargotrace.com` | `password` | Global operational control, Master Data (Carriers & Locations), Audit Logs, Fleet Map, Analytics Dashboard. |
| **Logistics Operator** | `operator` | `operator@cargotrace.com` | `password` | Shipment management, waypoint checkpoint entry, disruption/exception reporting and resolution, Fleet Map. |
| **Consignee / Customer** | `customer` | `customer@cargotrace.com` | `password` | Self-service tracking portal restricted exclusively to shipments owned by their customer ID. |

---

## 6. REST API & Postman Integration

CargoTrace provides a complete RESTful API authenticated via Laravel Sanctum Bearer tokens.

### 6.1 Artifacts Provided
* **Full Platform Postman Collection:** [`docs/api/Cagra_API_Postman_Collection.json`](docs/api/Cagra_API_Postman_Collection.json) (also mirrored as `docs/api/CargoTrace_API.postman_collection.json`)  
  *Covers 7 modular folders: Authentication, Master Data, Shipments CRUD, Tracking & State Machine, Maps & Weather, Notifications & Audit, and Security & Rate Limiting.*
* **Environment Configuration:** [`docs/api/CargoTrace_Local.postman_environment.json`](docs/api/CargoTrace_Local.postman_environment.json)
* **API Documentation Guide:** [`docs/api/README.md`](docs/api/README.md)

### 6.2 Quick Start with Postman
1. Open **Postman** and click **Import**.
2. Select both `docs/api/CargoTrace_API.postman_collection.json` and `docs/api/CargoTrace_Local.postman_environment.json`.
3. Set the active environment to **"CargoTrace Local Environment"**.
4. Execute `01. Authentication / 2. Login (Admin, Operator, or Customer)` to automatically capture and store the `auth_token` for subsequent requests.

---

## 7. Automated Test Suite Execution

CargoTrace includes a comprehensive suite of **176 automated tests** comprising **887 assertions** organized across 5 core testing pillars:

```
Automated Test Suite Matrix (100% Passing)
├── 1. Authentication & RBAC Suite (AuthTest, RbacTest, ApiAuthTest, UserTest)
├── 2. Master Data & Shipment Core Suite (MasterDataTest, ShipmentModelTest, ShipmentServicePolicyTest, ShipmentApiCrudTest)
├── 3. Lifecycle & Tracking State Machine Suite (TrackingStateTransitionTest, TrackingApiTest, ShipmentTrackingWebTest, ShipmentLifecycleEndToEndTest)
├── 4. ETA, Delay Rules & Exception Suite (EtaDelayCalculationTest, ShipmentExceptionServiceTest, ExceptionApiTest, ShipmentExceptionWebTest)
└── 5. Map, Analytics & Security Suite (WeatherServiceTest, ShipmentMapWebTest, FleetMapWebTest, DashboardAnalyticsTest, ShipmentSearchFilterTest, AuditLogAndNotificationTest, SecurityHardeningTest)
```

### 7.1 Running the Tests
Execute the entire regression test suite using the Laravel test runner:
```bash
php artisan test
```

For verbose, documentation-style output:
```bash
php artisan test --testdox
```

### 7.2 Running Specific Test Suites
Filter execution by test suite or functional component:
```bash
# Security & OWASP Hardening Suite
php artisan test --filter=SecurityHardeningTest

# Lifecycle State Machine Transition Rules
php artisan test --filter=TrackingStateTransitionTest

# ETA Calculation & Delay Severity Rules
php artisan test --filter=EtaDelayCalculationTest

# Live Marine Weather API & Cache Test
php artisan test --filter=WeatherServiceTest

# Real-Time Dashboard Analytics Engine
php artisan test --filter=DashboardAnalyticsTest
```

---

## 8. Known Limitations & Future Work

### 8.1 Known Limitations (v1.0.0)
* **Simulated Telemetry:** Vessel coordinates and checkpoint progress are generated from realistic global port geographic data rather than direct hardware connections to physical satellite Automatic Identification System (AIS) transponders.
* **Single-Currency Metrics:** Freight valuation and weight computations use metric standards (kg / CBM) and USD base conventions.

### 8.2 Future Roadmap
* **Live Maritime AIS Ingestion:** Direct integration with live marine vessel tracking data streams (e.g., MarineTraffic / AISHub Webhooks) for automatic GPS waypoint ingestion.
* **Electronic Data Interchange (EDI):** Support for ANSI X12 (EDI 214, 310) and UN/EDIFACT (IFTSTA) logistics data interchange protocols.
* **Automated Webhook Dispatchers:** Outbound webhook notifications allowing enterprise customer ERP systems (SAP, Oracle SCM) to subscribe to real-time cargo events.
* **Multi-Tenant SaaS Billing:** Organization-level team accounts with Stripe/LemonSqueezy usage-based billing tiers.

---

## 9. Attributions & License

### 9.1 Open-Source Attributions
CargoTrace is constructed using the following open-source technologies:
* **[Laravel 12](https://laravel.com)** — The PHP Framework for Web Artisans.
* **[Leaflet.js](https://leafletjs.com)** & **[OpenStreetMap](https://www.openstreetmap.org)** — Open-source mobile-friendly interactive maps.
* **[Open-Meteo](https://open-meteo.com)** — Free and open-source weather and marine API.
* **[Chart.js](https://www.chartjs.org)** — Simple yet flexible JavaScript charting library.
* **[Tailwind CSS](https://tailwindcss.com)** — Utility-first CSS framework.
* **[Lucide Icons](https://lucide.dev)** — Beautiful and consistent icon set.

### 9.2 License
This project is open-source software licensed under the MIT License.
