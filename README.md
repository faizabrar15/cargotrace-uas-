# CargoTrace — Global Shipment Visibility & Tracking Platform

[![Laravel 10](https://img.shields.io/badge/Laravel-10.x-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)](https://laravel.com)
[![PHP](https://img.shields.io/badge/PHP-8.1%2B-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://php.net)
[![MySQL](https://img.shields.io/badge/MySQL-8.0-4479A1?style=for-the-badge&logo=mysql&logoColor=white)](https://mysql.com)
[![Leaflet](https://img.shields.io/badge/Leaflet-1.9.4-199900?style=for-the-badge&logo=leaflet&logoColor=white)](https://leafletjs.com)
[![Tailwind CSS](https://img.shields.io/badge/Tailwind-CSS-38B2AC?style=for-the-badge&logo=tailwind-css&logoColor=white)](https://tailwindcss.com)

**CargoTrace** is an enterprise-grade global shipment visibility, logistics tracking, exception management, and delay detection platform built for the **Web Programming 2 Final Examination (UAS)**.

---

## 1. Problem & Architectural Solution

* **The Problem:** Modern global freight visibility is fragmented across siloed systems. Shippers and consignees lack real-time transparent milestone tracking, delays remain unnoticed until cargo is missed, and operational exceptions (customs holds, weather disruption, port congestion) lack systematic resolution workflows.
* **The CargoTrace Solution:** 
  * Strict finite-state **Shipment Lifecycle Engine** validating transitions (`CREATED -> BOOKED -> PICKED_UP -> IN_TRANSIT -> OUT_FOR_DELIVERY -> DELIVERED`).
  * Immutable **Tracking Timeline** and interactive geospatial mapping powered by **Leaflet.js + OpenStreetMap**.
  * Deterministic **ETA & Delay Evaluation Service** with configurable severity thresholds (Low, Medium, High).
  * Real-time **Operational Exception Management** with investigation and resolution states.
  * Multi-role authorization (**RBAC**) ensuring data privacy across Administrators, Logistics Operators, and Customers.
  * Complete authenticated **REST API** powered by **Laravel Sanctum**.
  * **External Weather API integration** with fallback resilience.

---

## 2. System Architecture & Design Decisions

CargoTrace strictly decouples HTTP transport handling from core business logic using dedicated Service classes:

```
[ HTTP Requests / Blade Views / REST API ]
                   │
                   ▼
       [ Routes & Middleware (RBAC: EnsureUserRole) ]
                   │
                   ▼
           [ Controllers ]
                   │
                   ▼
           [ Service Layer ]
     ├── ShipmentService (Lifecycle & Transitions)
     ├── TrackingService (Chronological Waypoints)
     ├── EtaService      (Deterministic Delay Rules)
     ├── ExceptionService(Bottleneck Lifecycle)
     ├── WeatherService  (HTTP Client & Fallback)
     └── AuditService    (Immutable Security Logging)
                   │
                   ▼
          [ Eloquent ORM & MySQL Database ]
```

---

## 3. Database Schema & Data Dictionary

CargoTrace includes 9 structured relational tables with foreign keys and optimized indexes:

1. `users`: Stores user credentials, contact details, company, and RBAC roles (`admin`, `operator`, `customer`).
2. `carriers`: Logistics shipping lines (`Maersk`, `DHL`, `ONE`, `Hapag-Lloyd`).
3. `locations`: Global transshipment hubs, seaports, and air terminals with precise WGS84 geographic coordinates (`latitude`, `longitude`).
4. `shipments`: Core shipment master with origin, destination, carrier, schedule, cargo specs, current coordinates, delay flags, and severity.
5. `shipment_items`: Line-item manifests (`item_name`, `weight_kg`, `declared_value`, `hs_code`).
6. `tracking_events`: Chronological audit trail of milestone events (`event_type`, `event_time`, `latitude`, `longitude`, `description`).
7. `shipment_exceptions`: Operational issues (`CUSTOMS_HOLD`, `WEATHER_DELAY`, `PORT_CONGESTION`, `DAMAGED`, `MISROUTED`, `DOCUMENTATION_ISSUE`) with status (`OPEN`, `INVESTIGATING`, `RESOLVED`).
8. `notifications`: In-app alert system for stakeholders.
9. `audit_logs`: Immutable change capture logging actor IDs, actions, and previous/new state payloads.

---

## 4. Role-Based Access Control (RBAC)

| Feature | Administrator | Logistics Operator | Customer |
| :--- | :---: | :---: | :---: |
| View System Dashboard & Aggregates | Full (Global) | Full (Operational) | Scoped (Own Shipments Only) |
| Create Shipments & Assign Carriers | Yes | Yes | No |
| Advance Shipment Status Lifecycle | Yes | Yes | No |
| Add Tracking Waypoints & Update ETA | Yes | Yes | No |
| Log & Resolve Operational Exceptions | Yes | Yes | Read-Only (Own Shipments) |
| Inspect Audit Logs | Yes | No | No |
| Access REST API (Sanctum) | Yes | Yes | Yes (Scoped) |

---

## 5. Quick Start & Local Setup

### Prerequisites
* PHP >= 8.1
* Composer 2.x
* MySQL Server (e.g., XAMPP, Laragon, or standalone MySQL)

### Installation Steps

1. **Clone the repository:**
   ```bash
   git clone <your-repository-url>
   cd "Projek UAS WEB"
   ```

2. **Configure Environment:**
   Ensure `.env` matches your database configuration:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=cargotrace
   DB_USERNAME=root
   DB_PASSWORD=
   ```

3. **Run Migrations & Seed Sample Data:**
   ```bash
   php artisan migrate:fresh --seed
   ```

4. **Serve the Application:**
   ```bash
   php artisan serve
   ```
   Open your browser at `http://localhost:8000`.

---

## 6. Demo Accounts (1-Click Ready)

All demo accounts share the password: `password`

| Role | Email | Capabilities |
| :--- | :--- | :--- |
| **Administrator** | `admin@cargotrace.com` | Full management, system audit trail, configuration |
| **Logistics Operator** | `operator@cargotrace.com` | Create shipments, manage tracking milestones, resolve exceptions |
| **Customer** | `customer@globaltrade.com` | Visibility restricted to customer's consigned cargo, interactive map |

---

## 7. Automated Testing Suite

The application includes an automated test suite verifying Authentication, Authorization, Lifecycle Rules, ETA Calculations, and Sanctum REST API endpoints.

Execute tests via:
```bash
php artisan test
```

Test coverage includes:
* `test_user_authentication`: Verifies session authentication and validation error reporting.
* `test_customer_cannot_access_shipment_creation`: Confirms backend 403 authorization guard.
* `test_valid_and_invalid_status_transition`: Tests state machine validity (`CREATED -> BOOKED` allowed; `BOOKED -> DELIVERED` prevented).
* `test_eta_delay_rule_calculation`: Verifies automatic delay minutes and severity thresholds.
* `test_rest_api_sanctum_flow`: Tests API token generation and authenticated JSON endpoints.

---

## 8. REST API Specification & Postman Collection

A complete Postman collection is included in the project root:
* File: `cargotrace_postman_collection.json`

### Key Endpoints:
* `POST /api/register` - Create customer account
* `POST /api/login` - Obtain Sanctum Bearer Token
* `GET /api/user` - View current user profile
* `GET /api/shipments` - Filtered & paginated shipments list
* `POST /api/shipments` - Create shipment (Operator/Admin)
* `GET /api/shipments/{id}` - Complete shipment detail with tracking & exceptions
* `PATCH /api/shipments/{id}` - Update status
* `GET /api/shipments/{id}/tracking` - Get waypoint history
* `POST /api/shipments/{id}/tracking` - Log waypoint & update dynamic ETA
* `GET /api/carriers` & `GET /api/locations` - Reference resources
* `POST /api/shipments/{id}/exceptions` - Log supply chain exception
* `PATCH /api/exceptions/{id}` - Resolve exception

---

## 9. Attribution & External Libraries
* **Framework:** Laravel 10 (PHP Framework for Web Artisans)
* **CSS Framework:** Tailwind CSS (via official script CDN)
* **Geospatial Mapping:** Leaflet.js v1.9.4 & OpenStreetMap Tiles
* **Data Visualization:** Chart.js
* **Iconography:** Feather Icons
* **Weather Service:** Open-Meteo & OpenWeatherMap APIs

---

## 10. UAS Oral Defense & Code Ownership Guide
During the code ownership evaluation with the lecturer, refer to the following key implementation files:
* **Status Machine Rules:** `app/Services/ShipmentService.php` (Line 18: `$validTransitions`)
* **Delay Threshold Rules:** `app/Services/EtaService.php` (Lines 22-45)
* **RBAC Enforcement Middleware:** `app/Http/Middleware/EnsureUserRole.php`
* **Authorization Policy:** `app/Policies/ShipmentPolicy.php`
* **External Weather API Client:** `app/Services/WeatherService.php`
