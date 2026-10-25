# System Design and Implementation

**Project:** Online Patient Appointment Scheduling System, a case study of JCRC Lubowa
**Document:** Phases 2 to 5, design as implemented
**Version:** 1.0 · **Date:** 25 October 2026

This document describes the system as it has been built. Every diagram and table here matches the code in this repository. If the code changes, this document must change with it.

---

## 1. Architecture

The system is a single server-rendered Laravel 12 application. Business rules live in service classes, and every protected operation is authorised on the server.

```mermaid
flowchart TB
  B[Browser<br/>Blade + Bootstrap 5 + small JS] -->|session cookie, CSRF token| MW
  subgraph Laravel
    MW[Middleware<br/>auth · verified · role/permission · throttle<br/>EnsureAccountIsActive · SecurityHeaders] --> C[Controllers<br/>Patient · Staff · Admin · Public]
    C --> V[Form Requests<br/>validation]
    C --> P[AppointmentPolicy<br/>ownership, cut-offs, status]
    C --> S[Services]
    subgraph S[Services]
      AV[AvailabilityService]
      BK[BookingService]
      LC[AppointmentLifecycle]
      RP[ReportService]
      AU[AuditLogger]
      BR[BookingRules]
    end
    S --> M[Eloquent models]
    S --> N[Notifications<br/>database + mail]
  end
  M --> DB[(MariaDB 10.4<br/>pas_db)]
  N --> Q[jobs table<br/>queue:work]
  Q --> Mail[Mail driver<br/>log / Mailpit]
  SCH[schedule:work] --> R[appointments:send-reminders]
```

### 1.1 Code map

| Concern | Location |
|---|---|
| Routes (all role and permission gates) | `routes/web.php` |
| Booking, rescheduling, locking | `app/Services/BookingService.php` |
| Slot calculation and rule checks | `app/Services/AvailabilityService.php` |
| Status changes (single entry point) | `app/Services/AppointmentLifecycle.php` |
| Allowed transitions | `app/Enums/AppointmentStatus.php` |
| Per-record authorisation | `app/Policies/AppointmentPolicy.php` |
| Configurable rules | `app/Support/BookingRules.php` (stored in `settings`) |
| Permission names and role defaults | `app/Support/Abilities.php` |
| Audit trail | `app/Services/AuditLogger.php`, `app/Listeners/RecordAuthenticationActivity.php` |
| Reports and dashboard figures | `app/Services/ReportService.php` |
| Notifications | `app/Notifications/*` |
| Reminders | `app/Console/Commands/SendAppointmentReminders.php`, scheduled in `routes/console.php` |
| Security headers | `app/Http/Middleware/SecurityHeaders.php` |

### 1.2 Technology versions (verified on the development machine)

| Component | Version |
|---|---|
| PHP | 8.2.12 (XAMPP) |
| Laravel | 12.70.1 |
| Laravel Fortify | 1.41.0 |
| spatie/laravel-permission | 6.25.0 |
| Database | MariaDB 10.4.32 (XAMPP) |
| Bootstrap / Bootstrap Icons / Chart.js | 5.3.8 / 1.13.1 / 4.5.0 |
| PHPUnit | 11 (Laravel default) |

**Deviation from the brief:** the brief named MySQL 8. MySQL 8.0.44 is installed on the development laptop, but its root password was not available. The XAMPP MariaDB server is the one the student runs day to day, so the project uses MariaDB. The schema uses only features supported by both, so it also runs on MySQL 8 by changing `DB_CONNECTION` and the port.

---

## 2. Roles and permissions

Public registration always creates a **Patient**. Staff accounts are created by an administrator. Each permission is a named permission, so an administrator can grant individual extras, for example letting one scheduler export reports.

| Permission | Patient | Scheduler | Administrator |
|---|:-:|:-:|:-:|
| Book, view, cancel and reschedule **own** appointments (within cut-offs) | ✔ | | |
| `appointments.view-all`: schedules, search, appointment details | | ✔ | ✔ |
| `appointments.manage`: confirm, decline, reschedule, cancel, record attendance | | ✔ | ✔ |
| `reports.view` | | ✔ | ✔ |
| `reports.export` (CSV) | | extra | ✔ |
| `services.manage` | | | ✔ |
| `availability.manage`: opening hours and closures | | | ✔ |
| `settings.manage`: booking rules | | | ✔ |
| `users.manage`: staff and patient accounts | | | ✔ |
| `audit.view` | | | ✔ |

Authorisation is enforced in three layers:
1. **Route middleware:** `role:patient` or `permission:<name>` on every protected route group.
2. **`AppointmentPolicy`:** ownership, cut-off times and status preconditions for each appointment action. Patients receive a **404** for another patient's appointment, so references cannot be probed.
3. **Services:** `AppointmentLifecycle` refuses invalid transitions even if called directly.

Hiding a button is never the only control. Tests call every protected endpoint directly as each role.

---

## 3. Appointment lifecycle

```mermaid
stateDiagram-v2
  [*] --> pending: patient books (approval required)
  [*] --> confirmed: patient books (auto mode) or staff books
  pending --> confirmed: staff confirms
  pending --> declined: staff declines (reason required)
  pending --> cancelled: patient (before cut-off) or staff (reason required)
  confirmed --> cancelled: patient (before cut-off) or staff (reason required)
  confirmed --> completed: staff, after start time
  confirmed --> no_show: staff, after start time
  declined --> [*]
  cancelled --> [*]
  completed --> [*]
  no_show --> [*]
```

- **Rescheduling is not a status change.** The appointment keeps its record and reference, and its time moves. When a patient reschedules and approval is required, it returns to `pending`. When staff reschedule, the status is kept and a reason is required.
- `pending` and `confirmed` are **active**: they hold a seat in the slot. All other statuses are **terminal**: the seat is released (`seat_number = NULL`) and no further change is possible.
- Every creation, transition and reschedule writes a row to `appointment_status_changes`, recording who made the change, when, the old and new values, and the reason. It also writes an `audit_logs` entry.

---

## 4. Scheduling engine

### 4.1 Slot calculation (`AvailabilityService::slotsForRange`)

For a service and a date range:

1. Clamp the range to the booking window: from `now + min_notice_hours` to `today + max_advance_days`.
2. Load the service's weekly windows once, the overlapping closures once, and the active booking counts per start time once. That is three queries in total, whatever the size of the range.
3. For each day, cut each window for that weekday into consecutive slots of `duration_minutes`. A partial slot at the end of a window is dropped. Two windows on one day leave a break between them.
4. Drop slots that start before the minimum notice or overlap a closure.
5. `remaining = capacity − active bookings at that start`.

### 4.2 Booking under concurrency (`BookingService::book`)

```mermaid
sequenceDiagram
  actor P as Patient
  participant C as BookingController
  participant B as BookingService
  participant A as AvailabilityService
  participant DB as Database
  P->>C: POST /book/{service} (starts_at, note, CSRF)
  C->>C: BookAppointmentRequest validates input
  C->>B: book(patient, service, start)
  B->>DB: BEGIN
  B->>DB: SELECT user FOR UPDATE
  B->>DB: SELECT service FOR UPDATE
  B->>A: assertBookable(service, start)
  A->>DB: rules, closures, booked counts (committed data)
  B->>DB: patient overlap and upcoming-limit checks
  B->>DB: INSERT appointment (seat_number = first free seat)
  B->>DB: INSERT status change, INSERT audit log
  B->>DB: COMMIT
  B-->>P: notification (in-app now, email queued)
  C-->>P: redirect to appointment with reference
```

There are two independent protections:

1. **Row locks.** The transaction locks the patient row and then the service row, always in that order, so they cannot deadlock. Concurrent requests for the same service queue up, and each re-checks availability against committed data.
2. **Database constraint.** A unique index on `(service_id, starts_at, seat_number)` means a seat can be held only once. Released seats are `NULL`, and MariaDB and MySQL allow repeated `NULL`s in a unique index. If this index is ever hit, the error is reported as "slot just taken", not as a server error.

**Evidence:** `tests/Feature/ConcurrentBookingTest.php` starts 8 (or 10) separate PHP processes that book the same slot at the same moment against the real database. Exactly 1 (or 3, matching capacity) succeed. As a control, the test was run once with both protections temporarily removed. It then failed, with 8 of 8 and 10 of 10 requests succeeding. This shows the test genuinely detects races.

### 4.3 Configuration changes do not silently break bookings

| Change | Behaviour |
|---|---|
| Add a closure over existing bookings | Warning listing the affected appointments. The closure is saved only after explicit confirmation, and the bookings are **not** cancelled. |
| Remove opening hours that contain bookings | The same warning and confirmation step |
| Change a service's appointment length | Refused while it has upcoming bookings, because new slots could overlap existing ones without being counted |
| Deactivate a service | Allowed. Existing bookings remain, and the admin is told how many there are. |
| Change booking rules | Applies to new actions only. Changes are audited with old and new values. |

---

## 5. Database design

### 5.1 Entity relationship diagram

```mermaid
erDiagram
  USERS ||--o| PATIENT_PROFILES : "has (patients)"
  USERS ||--o{ APPOINTMENTS : books
  USERS }o--o{ ROLES : "model_has_roles"
  USERS }o--o{ PERMISSIONS : "model_has_permissions (extras)"
  ROLES }o--o{ PERMISSIONS : "role_has_permissions"
  SERVICES ||--o{ AVAILABILITY_WINDOWS : "opens during"
  SERVICES |o--o{ CLOSURES : "closed by (NULL = all)"
  SERVICES ||--o{ APPOINTMENTS : for
  APPOINTMENTS ||--o{ APPOINTMENT_STATUS_CHANGES : "history"
  USERS ||--o{ APPOINTMENT_STATUS_CHANGES : "changed by"
  USERS ||--o{ CLOSURES : "created by"
  USERS ||--o{ AUDIT_LOGS : performs
  USERS ||--o{ NOTIFICATIONS : receives
```

Framework tables (`sessions`, `password_reset_tokens`, `cache`, `jobs`, `failed_jobs`) and the permission package tables (`roles`, `permissions`, `model_has_roles`, `model_has_permissions`, `role_has_permissions`) are created by migrations and are not described further.

### 5.2 Integrity rules

| Rule | Enforced by |
|---|---|
| One active booking per seat | Unique `(service_id, starts_at, seat_number)` + row locks |
| Unique appointment reference | Unique index on `reference` |
| Valid status values only | `ENUM` column (strict SQL mode) + PHP backed enum |
| No orphan appointments | Foreign keys. Deleting a user or service with appointments is restricted. |
| One profile per patient | Unique `patient_profiles.user_id` |
| Audit entries are immutable | Model throws on update or delete. No routes exist to change them. |
| Multi-step writes are atomic | `DB::transaction` in all services (rollback is tested) |

### 5.3 Data dictionary

Generated from the migrated database schema on 25 October 2026.

#### `users`

| Column | Type | Null | Default | Key | References | Description |
|---|---|---|---|---|---|---|
| `id` | bigint(20) unsigned | No |  | PK |  | Surrogate key |
| `name` | varchar(255) | No |  |  |  | Full name |
| `email` | varchar(255) | No |  | Unique |  | Sign-in identifier; unique |
| `phone` | varchar(20) | Yes | `NULL` |  |  | Contact number (required for patients) |
| `email_verified_at` | timestamp | Yes | `NULL` |  |  | When the email address was confirmed |
| `password` | varchar(255) | No |  |  |  | Bcrypt hash; never stored in plain text |
| `is_active` | tinyint(1) | No | `1` |  |  | Deactivated accounts cannot sign in |
| `last_login_at` | timestamp | Yes | `NULL` |  |  | Most recent successful sign-in |
| `remember_token` | varchar(100) | Yes | `NULL` |  |  | "Keep me signed in" token |
| `created_at` | timestamp | Yes | `NULL` |  |  | Laravel timestamp |
| `updated_at` | timestamp | Yes | `NULL` |  |  | Laravel timestamp |

#### `patient_profiles`

| Column | Type | Null | Default | Key | References | Description |
|---|---|---|---|---|---|---|
| `id` | bigint(20) unsigned | No |  | PK |  | Surrogate key |
| `user_id` | bigint(20) unsigned | No |  | Unique | `users.id` | Owning patient account (1:1) |
| `date_of_birth` | date | No |  |  |  | Used by staff to confirm identity |
| `clinic_number` | varchar(30) | Yes | `NULL` |  |  | Optional existing facility number |
| `created_at` | timestamp | Yes | `NULL` |  |  | Laravel timestamp |
| `updated_at` | timestamp | Yes | `NULL` |  |  | Laravel timestamp |

#### `services`

| Column | Type | Null | Default | Key | References | Description |
|---|---|---|---|---|---|---|
| `id` | bigint(20) unsigned | No |  | PK |  | Surrogate key |
| `name` | varchar(100) | No |  | Unique |  | Shown to patients and in notifications |
| `description` | text | Yes | `NULL` |  |  | Patient-facing description |
| `duration_minutes` | smallint(5) unsigned | No |  |  |  | Slot length; locked while upcoming bookings exist |
| `capacity` | tinyint(3) unsigned | No | `1` |  |  | Patients per slot |
| `is_active` | tinyint(1) | No | `1` |  |  | Inactive services accept no new bookings |
| `created_at` | timestamp | Yes | `NULL` |  |  | Laravel timestamp |
| `updated_at` | timestamp | Yes | `NULL` |  |  | Laravel timestamp |

#### `availability_windows`

| Column | Type | Null | Default | Key | References | Description |
|---|---|---|---|---|---|---|
| `id` | bigint(20) unsigned | No |  | PK |  | Surrogate key |
| `service_id` | bigint(20) unsigned | No |  | Index | `services.id` | Service the opening period belongs to |
| `day_of_week` | tinyint(3) unsigned | No |  |  |  | 0 = Sunday … 6 = Saturday |
| `start_time` | time | No |  |  |  | Opening time |
| `end_time` | time | No |  |  |  | Closing time (exclusive) |
| `created_at` | timestamp | Yes | `NULL` |  |  | Laravel timestamp |
| `updated_at` | timestamp | Yes | `NULL` |  |  | Laravel timestamp |

#### `closures`

| Column | Type | Null | Default | Key | References | Description |
|---|---|---|---|---|---|---|
| `id` | bigint(20) unsigned | No |  | PK |  | Surrogate key |
| `service_id` | bigint(20) unsigned | Yes | `NULL` | Index | `services.id` | NULL = applies to every service |
| `starts_at` | datetime | No |  | Index |  | Start of closed period |
| `ends_at` | datetime | No |  |  |  | End of closed period (exclusive) |
| `reason` | varchar(255) | No |  |  |  | Shown to staff |
| `created_by` | bigint(20) unsigned | Yes | `NULL` | Index | `users.id` | Administrator who added it |
| `created_at` | timestamp | Yes | `NULL` |  |  | Laravel timestamp |
| `updated_at` | timestamp | Yes | `NULL` |  |  | Laravel timestamp |

#### `appointments`

| Column | Type | Null | Default | Key | References | Description |
|---|---|---|---|---|---|---|
| `id` | bigint(20) unsigned | No |  | PK |  | Surrogate key |
| `reference` | char(10) | No |  | Unique |  | Random public reference, e.g. APT-7K3M9Q |
| `patient_id` | bigint(20) unsigned | No |  | Index | `users.id` | Patient account |
| `service_id` | bigint(20) unsigned | No |  | Index | `services.id` | Booked service |
| `starts_at` | datetime | No |  | Index |  | Slot start (Africa/Kampala) |
| `ends_at` | datetime | No |  |  |  | Slot end |
| `status` | enum('pending','confirmed','declined','cancelled','completed','no_show') | No |  | Index |  | Lifecycle status (see state model) |
| `seat_number` | tinyint(3) unsigned | Yes | `NULL` |  |  | Seat held in the slot while active; NULL once finished |
| `patient_note` | varchar(500) | Yes | `NULL` |  |  | Optional practical note from the patient |
| `status_reason` | varchar(255) | Yes | `NULL` |  |  | Latest reason given by staff or patient |
| `reminder_sent_at` | timestamp | Yes | `NULL` |  |  | Prevents duplicate reminders; reset on reschedule |
| `created_at` | timestamp | Yes | `NULL` |  |  | Laravel timestamp |
| `updated_at` | timestamp | Yes | `NULL` |  |  | Laravel timestamp |

#### `appointment_status_changes`

| Column | Type | Null | Default | Key | References | Description |
|---|---|---|---|---|---|---|
| `id` | bigint(20) unsigned | No |  | PK |  | Surrogate key |
| `appointment_id` | bigint(20) unsigned | No |  | Index | `appointments.id` | Appointment changed |
| `from_status` | varchar(20) | Yes | `NULL` |  |  | NULL for the creation entry |
| `to_status` | varchar(20) | No |  |  |  | New status |
| `from_starts_at` | datetime | Yes | `NULL` |  |  | Previous time (reschedules) |
| `to_starts_at` | datetime | Yes | `NULL` |  |  | New time (creation and reschedules) |
| `changed_by` | bigint(20) unsigned | Yes | `NULL` | Index | `users.id` | User who made the change |
| `reason` | varchar(255) | Yes | `NULL` |  |  | Reason entered, if any |
| `created_at` | timestamp | No | `current_timestamp()` |  |  | Laravel timestamp |

#### `settings`

| Column | Type | Null | Default | Key | References | Description |
|---|---|---|---|---|---|---|
| `key` | varchar(64) | No |  | PK |  | Rule name, e.g. min_notice_hours |
| `value` | varchar(255) | No |  |  |  | Rule value (cast by BookingRules) |
| `updated_at` | timestamp | Yes | `NULL` |  |  | Laravel timestamp |

#### `audit_logs`

| Column | Type | Null | Default | Key | References | Description |
|---|---|---|---|---|---|---|
| `id` | bigint(20) unsigned | No |  | PK |  | Surrogate key |
| `user_id` | bigint(20) unsigned | Yes | `NULL` | Index | `users.id` | Actor; NULL for anonymous events (failed sign-in) |
| `event` | varchar(64) | No |  | Index |  | Event name, e.g. appointment.confirmed |
| `subject_type` | varchar(255) | Yes | `NULL` | Index |  | Model class of the affected record |
| `subject_id` | bigint(20) unsigned | Yes | `NULL` |  |  | Key of the affected record |
| `properties` | longtext | Yes | `NULL` |  |  | Minimal non-sensitive context (JSON) |
| `ip_address` | varchar(45) | Yes | `NULL` |  |  | Request IP |
| `user_agent` | varchar(255) | Yes | `NULL` |  |  | Browser identifier (truncated) |
| `created_at` | timestamp | No | `current_timestamp()` | Index |  | Laravel timestamp |

#### `notifications`

| Column | Type | Null | Default | Key | References | Description |
|---|---|---|---|---|---|---|
| `id` | char(36) | No |  | PK |  | Surrogate key |
| `type` | varchar(255) | No |  |  |  | Notification class |
| `notifiable_type` | varchar(255) | No |  | Index |  | Recipient model |
| `notifiable_id` | bigint(20) unsigned | No |  |  |  | Recipient id |
| `data` | text | No |  |  |  | Title, message, reference, link |
| `read_at` | timestamp | Yes | `NULL` |  |  | When the recipient opened the list |
| `created_at` | timestamp | Yes | `NULL` |  |  | Laravel timestamp |
| `updated_at` | timestamp | Yes | `NULL` |  |  | Laravel timestamp |

### 5.4 Retention

Appointments, status history and audit entries are never deleted through the application. Accounts are **deactivated**, not deleted, so history and reports stay accurate. A formal retention period and an anonymisation process for erasure requests would need to be agreed with the facility before any real use. This is listed as future work.

---

## 6. Security controls

| Threat | Control | Verified by |
|---|---|---|
| Accessing another patient's record (IDOR) | Policy ownership check, 404 response, random references | `AuthorizationTest` |
| Privilege escalation | Registration hard-codes the Patient role; `$fillable` whitelists; role changes only through `users.manage` | `RegistrationTest`, `AuthorizationTest` |
| Brute-force sign-in | 5 attempts per minute per email+IP (Fortify limiter) | `AuthenticationTest` |
| Account enumeration | Identical response for known and unknown emails on password reset | `AuthenticationTest` |
| XSS | Blade escaping everywhere; strict Content-Security-Policy (no inline scripts) | `PagesTest` |
| CSRF | Laravel CSRF middleware on every form | Framework |
| SQL injection | Eloquent / query builder bindings only; LIKE wildcards escaped | `PagesTest` |
| Clickjacking / MIME sniffing | `X-Frame-Options: DENY`, `nosniff`, `frame-ancestors 'none'` | `PagesTest` |
| Session theft | Encrypted database sessions, HTTP-only cookies, regenerated on sign-in; HSTS sent over HTTPS | Configuration |
| CSV formula injection | Cells beginning with `= + - @` are prefixed | `ReportTest` |
| Sensitive data in email | Email shows reference, service and time only; staff reasons appear only in the in-app view | `NotificationTest` |
| Secrets in Git | `.env` ignored; `.env.example` has placeholders only | Repository |
| Over-collection | No clinical fields exist in the schema | Data dictionary |

---

## 7. Page inventory

| Area | Pages |
|---|---|
| Public | Home, Services, How booking works, About, Contact, Privacy notice, Terms of use |
| Authentication | Sign in, Register, Forgot password, Reset password, Verify email |
| Patient | Overview, Book (service → date and time → review), My appointments (upcoming / past), Appointment detail, Reschedule |
| Staff | Today, Schedule (day / week / month, filter by service), Appointments (search and filter), Appointment detail with actions and history, Move appointment, Reports with CSV export |
| Admin | Overview dashboard, Services, Opening hours, Closures, Booking rules, Staff accounts, Patient accounts, Audit log |
| Shared | Account settings, Notifications, error pages (403, 404, 419, 429, 500, 503) |
