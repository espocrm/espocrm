# Week 5 Day 4 – Activity Dashboard (SQL Queries + Reporting Engine Extension)

## 1. Assignment Overview
Built and registered a custom EspoCRM **Account Activities (Last 30 Days)** dashboard dashlet backed by a PostgreSQL-compatible reporting engine extension and REST API endpoint, displaying a bar chart grouped by activity type (`Call`, `Meeting`, `Email`).

---

## 2. SQL Query Documentation (`week5/day4/activity-dashboard.sql`)
Two PostgreSQL queries are documented and verified against NeonDB (`neondb`):

1. **Query 1 — Breakdown by Account and Activity Type (Last 30 Days)**
   - Joins `account` (`a.deleted = false`) with `call`, `meeting`, and `email` (`deleted = false`, `account_id IS NOT NULL`).
   - Filters `call` and `meeting` on `date_start >= NOW() - INTERVAL '30 days'`.
   - Filters `email` on `COALESCE(date_sent, created_at) >= NOW() - INTERVAL '30 days'`.
   - Groups by `a.name, activity.activity_type`.

2. **Query 2 — Summary Grouped by Activity Type (Last 30 Days)**
   - Aggregates total Account-linked activities over the last 30 days grouped by `activity_type`, matching the bar chart dataset.

---

## 3. Architecture & Implemented Files

### Backend (PHP / EspoCRM Reporting Engine)
- [ReportService.php](file:///C:/Users/VERSH/OneDrive/Desktop/Cynaris%20Solutions/espocrm/custom/Espo/Custom/Tools/ActivityDashboard/ReportService.php)
  - Follows EspoCRM's `SalesByMonth` architecture (`SelectBuilderFactory`, `EntityManager`, `QueryBuilder`, `withStrictAccessControl()`, `getQueryExecutor()->execute()`).
  - Enforces `Account` read ACL and per-activity-type (`Call`, `Meeting`, `Email`) read ACL.
  - Uses `DISTINCT` subqueries wrapped with `fromQuery()` so team-based ACL joins never double-count records.
  - Validates lookback `days` (`1..365`, default `30`) and returns `{ keyList, dataMap, total, days }`.
- [GetActivityDashboard.php](file:///C:/Users/VERSH/OneDrive/Desktop/Cynaris%20Solutions/espocrm/custom/Espo/Custom/Api/GetActivityDashboard.php)
  - Implements `Espo\Core\Api\Action` for `GET /api/v1/ActivityDashboard/summary`.
- [routes.json](file:///C:/Users/VERSH/OneDrive/Desktop/Cynaris%20Solutions/espocrm/custom/Espo/Custom/Resources/routes.json)
  - Registers `/ActivityDashboard/summary`.

### Dashlet Metadata, Translations & Frontend Bar Chart
- [ActivityDashboard.json](file:///C:/Users/VERSH/OneDrive/Desktop/Cynaris%20Solutions/espocrm/custom/Espo/Custom/Resources/metadata/dashlets/ActivityDashboard.json)
  - Registers dashlet view `custom:views/dashlets/activity-dashboard`, `aclScope: Account`, and configurable `title` & `days` options.
- [Global.json](file:///C:/Users/VERSH/OneDrive/Desktop/Cynaris%20Solutions/espocrm/custom/Espo/Custom/Resources/i18n/en_US/Global.json) & [DashletOptions.json](file:///C:/Users/VERSH/OneDrive/Desktop/Cynaris%20Solutions/espocrm/custom/Espo/Custom/Resources/i18n/en_US/DashletOptions.json)
  - Registers English UI labels (`Account Activities (Last 30 Days)`, `Days`).
- [activity-dashboard.js](file:///C:/Users/VERSH/OneDrive/Desktop/Cynaris%20Solutions/espocrm/client/custom/src/views/dashlets/activity-dashboard.js)
  - Extends `crm:views/dashlets/abstract/chart` using Flotr2 vertical bars, integer count Y-axis ticks, category X-axis labels, hover tooltips, legend, and empty-state handling.

### Unit Tests
- [ReportServiceTest.php](file:///C:/Users/VERSH/OneDrive/Desktop/Cynaris%20Solutions/espocrm/tests/unit/Espo/Custom/Tools/ActivityDashboard/ReportServiceTest.php)
- [GetActivityDashboardTest.php](file:///C:/Users/VERSH/OneDrive/Desktop/Cynaris%20Solutions/espocrm/tests/unit/Espo/Custom/Api/GetActivityDashboardTest.php)

---

## 4. Verification & Test Evidence

### Database vs Backend Match (NeonDB)
Seeded sample Account-linked activities for `Tech Solutions` and `TechSolutions India` (plus a 45-day-old Call to verify 30-day window exclusion):
- **NeonDB SQL Query 1 (by Account & Type)**:
  - `Tech Solutions`: `Call = 2`, `Email = 2`, `Meeting = 1`
  - `TechSolutions India`: `Call = 1`, `Email = 2`, `Meeting = 1`
- **NeonDB SQL Query 2 (summary by Type)**:
  - `Call = 3`, `Meeting = 2`, `Email = 4` (Total = `9`)
- **`ReportService::run(30)` & `GetActivityDashboard`**:
  ```json
  {
    "keyList": ["Call", "Meeting", "Email"],
    "dataMap": { "Call": 3, "Meeting": 2, "Email": 4 },
    "total": 9,
    "days": 30
  }
  ```

### Automated & HTTP Checks
- `php command.php clear-cache` & `php command.php rebuild`: Passed.
- `php vendor/bin/phpunit tests/unit/Espo/Custom`: `OK (6 tests, 18 assertions)`.
- Apache (`http://localhost/`):
  - `GET /` -> `200 OK`
  - `GET /client/custom/src/views/dashlets/activity-dashboard.js` -> `200 OK`
  - `GET /api/v1/ActivityDashboard/summary` (unauthenticated) -> `401 Unauthorized` (route active & ACL-protected)
- Dashboard registration: `ActivityDashboard` added to `admin` user `Preferences.dashboardLayout`.
- **Note on Browser Screenshot**: Automated Chrome DevTools capture could not attach because Chrome remote debugging (`DevToolsActivePort`) was not active on this machine. Open `http://localhost/` in Chrome, log in as `admin`, and save the dashboard screenshot into `week5/day4/screenshots/`.
