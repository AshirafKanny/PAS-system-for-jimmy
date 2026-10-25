# Project Discovery and System Requirements Specification

**Project:** Online Patient Appointment Scheduling System — A Case Study of Joint Clinical Research Centre (JCRC), Lubowa, Uganda
**Document:** Phase 1 — Discovery and System Requirements Specification (SRS)
**Version:** 0.1 (draft for confirmation) · **Date:** 25 October 2026
**Status:** Awaiting confirmation of the decisions in Section 17

> **Status labels used throughout this document**
> - **[V] Verified**: confirmed by evidence (environment checks, the project brief, or documents that were supplied).
> - **[A] Assumption**: a reasonable working assumption. It must be confirmed through fieldwork or with the supervisor.
> - **[E] Enhancement**: an optional feature beyond the core scope.
>
> Nothing in this document describes JCRC's actual operations unless it is marked [V]. JCRC has not approved, commissioned or endorsed this system. It is an academic prototype.

---

## 1. Understanding of the Project

The project is a web-based **appointment scheduling prototype**. It does not include clinical records. It has three main jobs:

1. **Patients** register, see real availability, request appointments, and track, reschedule or cancel their own bookings.
2. **Scheduling staff** review requests, confirm or decline them, manage the daily, weekly and monthly schedule, and record attendance.
3. **Administrators** configure services, opening hours, closures, booking rules, staff accounts and roles. They also review reports and audit logs.

The hardest technical problem is the **scheduling engine**. It has to work out which slots are available from configurable rules, and it must make sure that two concurrent requests can never overfill a slot. Most of the risk and most of the academic defence will centre on that engine.

The system deliberately **excludes** electronic medical records, diagnoses, HIV status, prescriptions and lab results (Section 12). JCRC is a known HIV care and research centre, so even the fact that someone has an appointment may be sensitive. The design therefore treats all patient data as high-sensitivity.

### 1.1 Verified environment facts [V]

| Item | Finding (checked 25 Oct 2026) | Implication |
|---|---|---|
| Project folder | Empty | Greenfield project |
| XAMPP | Installed at `C:\xampp` | Use it as the local runtime |
| PHP | 8.2.12 (XAMPP), **not on the system PATH** | Add `C:\xampp\php` to PATH in Phase 3. PHP 8.2 limits us to **Laravel 12** (Laravel 13 needs PHP 8.3+) |
| Database | **MySQL 8.0.44** as Windows service `MySQL80` on port 3307 (also MariaDB 10.4.32 in XAMPP, not running) | Use MySQL 8, as the brief specifies |
| Composer | **Not installed** | Install in Phase 3 |
| Git | 2.47.0 | Ready |
| Node.js | 22.18.0 | Available. Used only to bundle front-end assets with Vite |

---

## 2. Proposed Problem Statement

> **[A] — every claim below needs field verification before it goes into Chapter One.**

Healthcare facilities that rely on walk-ins, phone calls or paper registers to schedule appointments often struggle to give patients timely, predictable access to services. The project assumes, *subject to verification at JCRC Lubowa*, that some of these conditions apply:

- Patients cannot see or request available appointment times remotely. This may mean travel and waiting for booking alone.
- Requests and confirmations depend on phone or in-person contact, which takes time for both patients and staff.
- Without a central, rule-enforced schedule, double bookings and overloaded sessions can happen.
- Patients have little visibility of whether a request has been received, confirmed or changed.
- Producing summaries (attendance, no-shows, demand per service) takes manual effort.
- Retrieving past appointment records for authorised follow-up is slow.

**Proposed statement (template to finalise after fieldwork):**
"At JCRC Lubowa, appointment scheduling is currently performed through *[method found in fieldwork]*. This results in *[evidence-based problems, e.g., X% of surveyed patients reporting …]*. There is no centralised system that allows patients to request appointments remotely while allowing staff to manage availability and prevent conflicts. This study therefore proposes to design and develop an online patient appointment scheduling system to address these challenges."

Every bracketed placeholder must be filled with **real data**: interviews, questionnaires or observation. If access to JCRC is not granted, the study must say so and present the problem as a general one supported by literature, with JCRC as the intended context.

---

## 3. Objectives

### 3.1 General objective
To design, develop and evaluate a secure web-based patient appointment scheduling system that enables patients to request and manage appointments online and enables authorised staff to manage availability and bookings, using JCRC Lubowa as a case study.

### 3.2 Specific objectives
| # | Specific objective |
|---|---|
| SO1 | To investigate the existing appointment scheduling process and its challenges at JCRC Lubowa. |
| SO2 | To determine the functional and non-functional requirements of an online appointment scheduling system for the case study. |
| SO3 | To design the system architecture, database and user interfaces, including a conflict-free booking mechanism. |
| SO4 | To implement the system with role-based access control, availability management and appointment lifecycle management. |
| SO5 | To test and evaluate the system for functional correctness, security of access, and usability. |

## 4. Research Questions
| # | Research question | Maps to |
|---|---|---|
| RQ1 | How are patient appointments currently scheduled at JCRC Lubowa, and what challenges do patients and staff experience? | SO1 |
| RQ2 | What functional and non-functional requirements must an online appointment scheduling system meet to address these challenges? | SO2 |
| RQ3 | How can the system be designed so that scheduling conflicts are prevented and patient data is protected? | SO3 |
| RQ4 | How can role-based scheduling, availability and appointment lifecycle functions be implemented effectively? | SO4 |
| RQ5 | To what extent does the developed system meet its requirements in terms of correctness, security and usability? | SO5 |

---

## 5. Scope and Limitations

### 5.1 In scope
- Patient self-registration, login, email verification, password recovery, profile.
- Service (appointment category) catalogue configured by administrators.
- Weekly availability windows, slot duration, slot capacity, closures and holidays.
- Booking wizard: service → date → time → review → submit, with checks repeated on the server.
- Appointment lifecycle: request, confirm, decline, reschedule, cancel, complete, no-show.
- Staff schedule views (day, week, month) plus search and filtering.
- Administrator configuration, staff account management, roles and permissions.
- In-app notifications and email notifications (captured locally during development).
- Dashboards and reports with filters, plus CSV export.
- Audit trail for important actions.
- Automated test suite and manual test evidence.

### 5.2 Out of scope (delimitations)
- Clinical records, diagnoses, test results, prescriptions, HIV status or any EMR function.
- Payment and billing.
- Integration with JCRC's existing systems.
- Live SMS or WhatsApp delivery (designed as an optional extension only, **[E]**).
- Telemedicine and video consultations.
- Native mobile apps. The web UI is responsive instead.
- Production deployment and hosting.

### 5.3 Limitations
- Access to JCRC staff and patients for fieldwork may be limited. Findings will reflect whatever access is actually obtained.
- The system will be evaluated using **synthetic data** in a local environment, not in live operation.
- Email will be demonstrated through a local capture tool (Mailpit or the log driver), not a production mail service.
- MariaDB 10.4 is past its upstream end of life. That is acceptable for a local prototype but would have to be upgraded for any deployment.

---

## 6. Stakeholders and User Roles

### 6.1 Stakeholder analysis
| Stakeholder | Interest | Influence | Engagement |
|---|---|---|---|
| Patients / clients | Easy access, privacy, fewer wasted trips | High (primary users) | Questionnaire, usability test |
| Scheduling / front-desk staff | Manageable workload, fewer conflicts | High | Interview, observation, usability test |
| Facility administrators / management | Oversight, reports, policy compliance | High | Interview, requirements sign-off |
| Clinicians / providers | Predictable patient flow | Medium | Interview (to decide on a provider role) |
| IT / data protection officer | Security and privacy compliance | Medium | Review of security design |
| University supervisor / panel | Academic rigour, working system | High | Progress reviews, defence |
| Student developer | Delivering a defensible project | — | — |

### 6.2 User roles
| Role | Description | Created by | Status |
|---|---|---|---|
| **Patient** | Books and manages own appointments | Self-registration | [A] |
| **Scheduler (staff)** | Manages appointment requests and schedules | Administrator | [A] |
| **Administrator** | Configures the system, manages staff, views reports and audit logs | Seeder (first admin) or another admin | [A] |
| **Provider** | Views own assigned schedule | — | **Excluded from MVP** (see Decision D3) |

Public registration **always** creates a Patient. Roles can only be assigned through the admin interface, and that interface is protected on the server.

### 6.3 Permission matrix (preliminary)
| Permission | Patient | Scheduler | Admin |
|---|:-:|:-:|:-:|
| Book / view / cancel / reschedule **own** appointments | ✔ | — | — |
| View all appointments | — | ✔ | ✔ |
| Confirm / decline appointments | — | ✔ | ✔ |
| Reschedule / cancel any appointment (with reason) | — | ✔ | ✔ |
| Mark completed / no-show | — | ✔ | ✔ |
| View patient contact details (on an appointment) | own | ✔ | ✔ |
| View reports / export CSV | — | ✔ (configurable) | ✔ |
| Manage services, hours, closures, booking rules | — | — | ✔ |
| Manage staff accounts and roles | — | — | ✔ |
| View audit log | — | — | ✔ |
| Manage system settings | — | — | ✔ |

Permissions are implemented as named permissions grouped into roles, so an administrator can, for example, withhold "export reports" from a particular scheduler.

---

## 7. Functional Requirements

Priority uses MoSCoW: **M** = Must, **S** = Should, **C** = Could.

### 7.1 Authentication and accounts (FR-AUTH)
| ID | Requirement | P |
|---|---|:-:|
| FR-AUTH-01 | Patients can register with full name, email, phone, date of birth and password. | M |
| FR-AUTH-02 | Passwords are at least 8 characters, hashed with bcrypt, and never stored or logged in plain text. | M |
| FR-AUTH-03 | Users log in with email and password, and can log out. | M |
| FR-AUTH-04 | Login and password-reset endpoints are rate-limited (e.g., 5 attempts per minute per email+IP). | M |
| FR-AUTH-05 | Users can reset a forgotten password via an emailed, time-limited link. | M |
| FR-AUTH-06 | Patients must verify their email before booking. | S |
| FR-AUTH-07 | Deactivated accounts cannot log in. Their active sessions end on their next request. | M |
| FR-AUTH-08 | Users can change their password and update their permitted profile fields. | M |
| FR-AUTH-09 | Error messages do not reveal whether an email is registered (password reset). | M |

### 7.2 Booking (FR-BOOK)
| ID | Requirement | P |
|---|---|:-:|
| FR-BOOK-01 | Patients see a list of active services with description and duration. | M |
| FR-BOOK-02 | For a chosen service, the system shows bookable dates within the allowed booking window. | M |
| FR-BOOK-03 | For a chosen date, the system shows available time slots and remaining capacity. | M |
| FR-BOOK-04 | Before submitting, the patient reviews a summary and may add a short **non-clinical** note (max 500 characters). | M |
| FR-BOOK-05 | On submission, the server re-validates all rules and re-checks availability inside a database transaction. | M |
| FR-BOOK-06 | Each appointment gets a unique, non-guessable reference (e.g., `APT-7K3M9Q`). | M |
| FR-BOOK-07 | The initial status is `pending` (manual approval) or `confirmed` (auto mode), depending on configuration. | M |
| FR-BOOK-08 | A patient cannot hold two active appointments that overlap in time. | M |
| FR-BOOK-09 | A patient cannot exceed the configured maximum number of active upcoming appointments. | S |
| FR-BOOK-10 | Bookings outside operating hours, on closure dates, in the past, inside the minimum notice period or beyond the maximum advance period are rejected. | M |

### 7.3 Availability (FR-AVAIL)
| ID | Requirement | P |
|---|---|:-:|
| FR-AVAIL-01 | Admins define weekly availability windows per service (day of week, start, end). Multiple windows per day model breaks (e.g., 08:00–12:30 and 14:00–17:00). | M |
| FR-AVAIL-02 | Each service has a slot duration and a capacity (patients per slot). | M |
| FR-AVAIL-03 | Admins record closures (full or partial day, all services or one service) with a reason. | M |
| FR-AVAIL-04 | Global booking rules: minimum notice (hours), maximum advance (days), cancellation cut-off (hours), reschedule cut-off (hours), maximum active appointments per patient. | M |
| FR-AVAIL-05 | All times use the Africa/Kampala time zone (EAT, UTC+3, no daylight saving). | M |
| FR-AVAIL-06 | When a configuration change (e.g., a new closure) affects existing active appointments, the admin is warned and shown the affected appointments. Those appointments are **not** silently cancelled. | M |

### 7.4 Appointment lifecycle (FR-LIFE)
| ID | Requirement | P |
|---|---|:-:|
| FR-LIFE-01 | Staff can confirm or decline a pending appointment. A reason is required to decline. | M |
| FR-LIFE-02 | A patient can cancel their own pending or confirmed appointment before the cancellation cut-off. | M |
| FR-LIFE-03 | A patient can reschedule their own appointment before the reschedule cut-off, to an available slot. | M |
| FR-LIFE-04 | Staff can reschedule or cancel any active appointment, with a mandatory reason. | M |
| FR-LIFE-05 | Staff can mark a confirmed appointment `completed` or `no_show` once its start time has passed. | M |
| FR-LIFE-06 | Only the transitions in Section 9.3 are allowed. Others are rejected by the server. | M |
| FR-LIFE-07 | Every status change records the previous status, new status, actor, time and reason. | M |

### 7.5 Notifications (FR-NOTIF)
| ID | Requirement | P |
|---|---|:-:|
| FR-NOTIF-01 | In-app notifications for: request received, confirmed, declined, rescheduled, cancelled, reminder. | M |
| FR-NOTIF-02 | The same events are emailed when mail is configured. Failures are logged and never reported as sent. | M |
| FR-NOTIF-03 | Reminders are sent a configurable number of hours before the appointment (default 24). | S |
| FR-NOTIF-04 | Notifications contain the reference, service name, date and time, and **no clinical information**. | M |
| FR-NOTIF-05 | Staff see a count of new pending requests. | S |
| FR-NOTIF-06 | SMS/WhatsApp channel behind an interface, disabled by default. | C [E] |

### 7.6 Staff and administration (FR-STAFF / FR-ADMIN)
| ID | Requirement | P |
|---|---|:-:|
| FR-STAFF-01 | Staff dashboard: today's appointments, pending queue, recent cancellations and reschedules. | M |
| FR-STAFF-02 | Day, week and month schedule views, filterable by service. | M |
| FR-STAFF-03 | Search by reference, patient name/email/phone, date range, status and service, with pagination. | M |
| FR-STAFF-04 | Appointment detail page with status history. | M |
| FR-ADMIN-01 | CRUD for services (deactivation instead of deletion when a service has appointments). | M |
| FR-ADMIN-02 | CRUD for availability windows and closures. | M |
| FR-ADMIN-03 | Create, activate and deactivate staff accounts, and assign or revoke roles. Admins cannot remove their own admin role or deactivate themselves. | M |
| FR-ADMIN-04 | Edit global booking rules and approval mode. | M |
| FR-ADMIN-05 | Read-only audit log viewer with filters. | M |

### 7.7 Dashboards and reports (FR-REP)
| ID | Requirement | P |
|---|---|:-:|
| FR-REP-01 | Patient dashboard: upcoming, pending, history, available actions. | M |
| FR-REP-02 | Admin dashboard: total patients, appointments by status for a selected period, trend chart, service utilisation. All figures come from live queries. | M |
| FR-REP-03 | Appointment report filterable by date range, status and service. | M |
| FR-REP-04 | CSV export of the filtered report (permission-controlled). Contact details are excluded unless needed. | S |
| FR-REP-05 | PDF export. | C [E] |

### 7.8 Audit (FR-AUDIT)
| ID | Requirement | P |
|---|---|:-:|
| FR-AUDIT-01 | Log: logins (success and failure), appointment create and status changes, availability and closure changes, service changes, role and account changes, settings changes, report exports. | M |
| FR-AUDIT-02 | Each entry: actor, event, target record, timestamp, IP, minimal context. No passwords, tokens or notes. | M |
| FR-AUDIT-03 | The application has no update or delete route for audit entries. | M |

### 7.9 Public pages (FR-PUB)
Home, About the system, Services, How booking works, Contact (placeholder details clearly marked), Privacy notice, Terms of use, Login, Register. **M**

---

## 8. Non-Functional Requirements

| ID | Category | Requirement |
|---|---|---|
| NFR-01 | Security | OWASP Top 10 mitigations: CSRF tokens, output escaping, parameterised queries (Eloquent), server-side authorisation on every protected route via policies or middleware, mass-assignment protection. |
| NFR-02 | Privacy | Data minimisation, synthetic data only, privacy notice, no clinical data, minimal content in notifications. |
| NFR-03 | Integrity | Capacity is enforced at the **database** level as well as in application code (see 9.4). All multi-step writes run in transactions. |
| NFR-04 | Performance | Typical pages respond in under 1 second locally with 10,000 synthetic appointments. Indexed search columns. |
| NFR-05 | Usability | A first-time patient can complete a booking in ≤ 5 steps and under 3 minutes (measured in the usability test). |
| NFR-06 | Accessibility | WCAG 2.1 AA as the target: labelled fields, keyboard operation, visible focus, contrast ≥ 4.5:1, messages that do not rely on colour alone. |
| NFR-07 | Responsiveness | Works from 360 px phone width to desktop. Bootstrap 5 grid. |
| NFR-08 | Compatibility | Current Chrome, Edge and Firefox. Mobile Chrome. |
| NFR-09 | Maintainability | Laravel conventions. Business logic in service classes. Policies for authorisation. Form Requests for validation. |
| NFR-10 | Testability | Automated feature and unit tests for all **M** requirements in 7.1–7.8. |
| NFR-11 | Portability | Installs on Windows/XAMPP from the README in under 30 minutes. |
| NFR-12 | Availability (prototype) | Not applicable beyond local demo. Documented for future deployment. |
| NFR-13 | Auditability | Important actions are traceable to an actor and time. |
| NFR-14 | Configurability | Booking rules are editable without code changes. |

---

## 9. Use Cases and Core Workflows

### 9.1 Use case summary
| UC | Use case | Actor(s) |
|---|---|---|
| UC01 | Register account | Patient |
| UC02 | Log in / log out / reset password | All |
| UC03 | Manage profile | All |
| UC04 | Book appointment | Patient |
| UC05 | View my appointments | Patient |
| UC06 | Reschedule appointment | Patient, Scheduler |
| UC07 | Cancel appointment | Patient, Scheduler |
| UC08 | Review pending requests (confirm / decline) | Scheduler |
| UC09 | View schedule (day / week / month) | Scheduler, Admin |
| UC10 | Search appointments | Scheduler, Admin |
| UC11 | Record attendance (completed / no-show) | Scheduler |
| UC12 | Manage services | Admin |
| UC13 | Manage availability and closures | Admin |
| UC14 | Configure booking rules | Admin |
| UC15 | Manage staff accounts and roles | Admin |
| UC16 | View dashboard and reports / export | Scheduler, Admin |
| UC17 | View audit log | Admin |
| UC18 | Receive notifications | All (system-triggered) |

```mermaid
flowchart LR
  P([Patient]) --- UC01[Register] & UC04[Book appointment] & UC05[View my appointments] & UC06[Reschedule] & UC07[Cancel]
  S([Scheduler]) --- UC08[Review requests] & UC09[View schedule] & UC10[Search] & UC11[Record attendance] & UC06 & UC07 & UC16[Reports]
  A([Administrator]) --- UC12[Manage services] & UC13[Availability & closures] & UC14[Booking rules] & UC15[Staff & roles] & UC17[Audit log] & UC16
```

### 9.2 Core workflow — booking (UC04)
```mermaid
sequenceDiagram
  actor P as Patient
  participant UI as Booking wizard
  participant C as BookingController
  participant AV as AvailabilityService
  participant BK as BookingService
  participant DB as Database
  P->>UI: Choose service and date
  UI->>C: GET slots(service, date)
  C->>AV: slotsFor(service, date)
  AV->>DB: rules, closures, active bookings
  AV-->>UI: slots with remaining capacity
  P->>UI: Choose slot, review, submit
  UI->>C: POST appointment (CSRF)
  C->>BK: book(patient, service, start)
  BK->>DB: BEGIN; lock service row FOR UPDATE
  BK->>AV: re-validate rules + capacity
  alt slot still valid
    BK->>DB: INSERT appointment (seat_number) + history + audit
    BK->>DB: COMMIT
    BK-->>P: Reference + "Pending" or "Confirmed"
    BK-)P: Notification (in-app / email, after commit)
  else full / invalid
    BK->>DB: ROLLBACK
    BK-->>P: Error message + refreshed slots
  end
```

### 9.3 Appointment status model
```mermaid
stateDiagram-v2
  [*] --> pending: patient books (manual mode)
  [*] --> confirmed: patient books (auto mode) / staff books
  pending --> confirmed: staff confirms
  pending --> declined: staff declines (reason)
  pending --> cancelled: patient (before cut-off) / staff (reason)
  pending --> pending: rescheduled
  confirmed --> confirmed: staff reschedules / patient reschedules (auto mode)
  confirmed --> pending: patient reschedules (manual mode)
  confirmed --> cancelled: patient (before cut-off) / staff (reason)
  confirmed --> completed: staff, after start time
  confirmed --> no_show: staff, after start time
  declined --> [*]
  cancelled --> [*]
  completed --> [*]
  no_show --> [*]
```

- **Active** statuses: `pending` and `confirmed`. These hold a seat in the slot.
- **Terminal** statuses: `declined`, `cancelled`, `completed`, `no_show`. These release the seat and cannot change again.
- A rescheduled appointment keeps the **same record and reference**, and the move is recorded in the status history. A separate "reschedule requested" status is not needed because the patient picks the new slot directly.
- Every transition goes through one `AppointmentStatusService`, which checks a single transition table. No other code changes the status.

### 9.4 Availability and conflict-prevention algorithm (summary)
**Slot calculation** for service *S* on date *D*:
1. Reject *D* if it is outside `[now + min_notice, today + max_advance_days]`.
2. Take the active weekly windows for *S* on *D*'s weekday.
3. Split each window into consecutive slots of `S.duration_minutes`. Discard a partial slot at the end.
4. Remove slots that overlap a closure (global or for *S*), or that start before `now + min_notice`.
5. For each slot, `remaining = S.capacity − count(active appointments of S at that start)`. Hide slots with `remaining = 0`.

**Booking safely under concurrency** uses two layers:
1. **Serialisation:** `BookingService` opens a transaction and runs `SELECT … FOR UPDATE` on the service row. Concurrent bookings for the same service then queue, and the availability re-check sees committed data.
2. **Database backstop:** each active appointment holds a `seat_number` between 1 and the capacity, and there is a **unique index on `(service_id, starts_at, seat_number)`**. When an appointment becomes terminal or moves, its `seat_number` is set to `NULL`. MariaDB unique indexes allow multiple NULLs, so freed seats don't conflict. Even if the application logic were bypassed, the database would refuse a second booking of the same seat.

The concurrency test sends parallel booking requests for a 1-capacity slot and checks that exactly one succeeds.

---

## 10. Preliminary Database Design

### 10.1 Entities
| Entity (table) | Responsibility | Key relationships |
|---|---|---|
| `users` | Login identity for all roles: name, email, phone, password hash, `is_active`, `email_verified_at` | 1–1 `patient_profiles`; 1–N `appointments` (as patient) |
| `patient_profiles` | Minimal patient data: date of birth, optional existing clinic number | N–1 `users` (unique `user_id`) |
| `roles`, `permissions`, pivot tables | RBAC (provided by the spatie/laravel-permission package) | users N–M roles; roles N–M permissions |
| `services` | Appointment categories: name, description, `duration_minutes`, `capacity`, `is_active` | 1–N availability windows, closures, appointments |
| `availability_windows` | Weekly opening windows: `service_id`, `day_of_week` (0–6), `start_time`, `end_time` | N–1 `services` |
| `closures` | Holidays and closures: `service_id` (nullable = all), `starts_at`, `ends_at`, `reason`, `created_by` | N–1 `services`, N–1 `users` |
| `appointments` | `reference` (unique), `patient_id`, `service_id`, `starts_at`, `ends_at`, `status`, `seat_number` (nullable), `patient_note`, `status_reason`, timestamps | N–1 `users`, N–1 `services`; 1–N history |
| `appointment_status_histories` | `from_status`, `to_status`, `from_starts_at`, `to_starts_at`, `changed_by`, `reason`, `created_at` | N–1 `appointments`, N–1 `users` |
| `settings` | Key–value booking rules and approval mode | — |
| `audit_logs` | `actor_id`, `event`, `auditable_type`/`id`, `properties` (JSON), `ip_address`, `created_at` (insert-only) | N–1 `users` (nullable) |
| `notifications` | Laravel's database notifications | polymorphic to `users` |
| Framework tables | `sessions`, `password_reset_tokens`, `jobs`, `failed_jobs`, `cache` | — |

**Key constraints and indexes**
- `users.email` unique. `appointments.reference` unique.
- `appointments (service_id, starts_at, seat_number)` unique: the capacity backstop.
- Indexes: `appointments (starts_at)`, `(status, starts_at)`, `(patient_id, starts_at)`; `audit_logs (created_at)`, `(auditable_type, auditable_id)`.
- Foreign keys use `restrict` on delete for appointments. Services and users are deactivated, not deleted, to preserve history.

### 10.2 Preliminary ERD
```mermaid
erDiagram
  USERS ||--o| PATIENT_PROFILES : has
  USERS ||--o{ APPOINTMENTS : books
  USERS }o--o{ ROLES : assigned
  ROLES }o--o{ PERMISSIONS : grants
  SERVICES ||--o{ AVAILABILITY_WINDOWS : opens
  SERVICES ||--o{ CLOSURES : "closed by"
  SERVICES ||--o{ APPOINTMENTS : for
  APPOINTMENTS ||--o{ APPOINTMENT_STATUS_HISTORIES : tracks
  USERS ||--o{ APPOINTMENT_STATUS_HISTORIES : "changed by"
  USERS ||--o{ AUDIT_LOGS : performs
  USERS ||--o{ NOTIFICATIONS : receives
```
The full data dictionary (types, nullability, defaults) will be produced in Phase 2.

### 10.3 Retention and deletion [A]
- Appointments and audit logs are never hard-deleted through the UI. Accounts are deactivated.
- A patient-requested account deletion would anonymise personal fields and keep appointment statistics. That process is documented as future work, with the timeframe to be confirmed with the institution's policy.

---

## 11. Architecture and Technology Stack

### 11.1 Architecture
A **monolithic, server-rendered Laravel MVC application** with a service layer. There is no separate API, single-page app or Docker setup. The project doesn't need them, and they would add risk to installation and to the defence.

```mermaid
flowchart TB
  B[Browser: Blade + Bootstrap 5 + small vanilla JS] -->|HTTPS, session cookie, CSRF| R[Routes + middleware: auth, verified, role/permission, throttle]
  R --> CT[Controllers - thin]
  CT --> FR[Form Requests - validation]
  CT --> PO[Policies - authorisation]
  CT --> SV[Services: AvailabilityService, BookingService, AppointmentStatusService, ReportService, AuditLogger]
  SV --> M[Eloquent models]
  SV --> N[Notifications: database + mail]
  M --> DB[(MariaDB 10.4)]
  N --> Q[Database queue + scheduler for reminders]
  N --> MP[Mailpit / log mailer in development]
```

### 11.2 Stack
| Layer | Choice | Justification |
|---|---|---|
| Language | PHP 8.2.12 (XAMPP) [V] | Already installed |
| Framework | **Laravel 12.x** | The latest Laravel release that supports PHP 8.2 (Laravel 13 requires 8.3). Exact minor version pinned by Composer in Phase 3 |
| Database | MariaDB 10.4.32 (XAMPP) [V] | Installed. Supported by Laravel. Design avoids MySQL-8-only features (see D5) |
| Auth backend | **Laravel Fortify** | Official, headless auth: registration, login, password reset, email verification, rate limiting. We write our own Bootstrap views. (Breeze and the newer starter kits are Tailwind/React/Vue-based and conflict with the Bootstrap requirement.) |
| RBAC | **spatie/laravel-permission** v6 | Widely used and well tested. Gives roles and permissions out of the box. Defensible as "reuse a vetted component rather than build security-critical code yourself" |
| Front end | Blade, Bootstrap 5.3, vanilla JS, Vite | Matches the brief. No SPA framework |
| Charts | Chart.js 4 | Lightweight, enough for trend and status charts |
| Notifications | Laravel Notifications (database + mail channels), database queue | Built in. Works without external services |
| Mail (dev) | Mailpit (preferred) or `log` driver | Safe local email capture. No real emails sent |
| Scheduling | Laravel scheduler (`schedule:work`) | Sends reminders without the Windows Task Scheduler during demos |
| Testing | **PHPUnit 11** (Laravel default) | Default for Laravel and well documented for academic write-up. Tests run against a separate `pas_testing` MariaDB database, so locking behaves like the real one (SQLite would not) |
| VCS | Git + GitHub (private repo) | Already installed |

---

## 12. Initial Security and Privacy Considerations

| Risk | Mitigation |
|---|---|
| Patient sees or changes another patient's appointment (IDOR) | `AppointmentPolicy` on every route. Route model binding plus policy checks. Tests for every action. References are random, not sequential |
| Privilege escalation via registration or mass assignment | Registration hard-codes the Patient role. `$fillable` whitelists. Roles assigned only in the admin controller behind a permission |
| Brute-force login | Fortify throttling plus failed-login audit events |
| XSS | Blade `{{ }}` escaping. No unescaped output of user input |
| CSRF | Laravel CSRF middleware on all state-changing forms |
| SQL injection | Eloquent and the query builder with bindings only. Sort and filter whitelists |
| Double booking | Transaction + row lock + unique seat index (Section 9.4) |
| Sensitive data in notifications or logs | Templates contain only reference, service, date and time. Audit context excludes notes and passwords |
| Sensitivity of the service name itself | Service names are configured by the admin. Recommend neutral names (e.g., "General consultation") in notifications. **Flagged for discussion with JCRC** |
| Secrets in Git | `.env` ignored. `.env.example` with placeholders only |
| Session hijacking | Regenerate the session on login. HTTP-only cookies. Secure cookies and HSTS documented for deployment |
| Security headers | Middleware adding `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`, and a basic CSP |

**Legal context [A — to verify against primary sources in Chapter Two/Three]:** Uganda's **Data Protection and Privacy Act, 2019** and the **Data Protection and Privacy Regulations, 2021**. Health information is treated as special personal data. The regulator is the Personal Data Protection Office (PDPO) under NITA-U. The report will cite the actual texts and will not draw legal conclusions. The prototype uses synthetic data only. Any fieldwork with real participants needs **ethical clearance and informed consent**, as required by the university, and possibly JCRC's own research ethics procedures.

---

## 13. Testing and Acceptance Strategy

| Level | What | Tool |
|---|---|---|
| Unit | Slot generation, transition table, reference generator, rule checks | PHPUnit |
| Feature | Every route: authentication, authorisation (positive and negative), validation, booking, lifecycle, reports | PHPUnit + Laravel HTTP testing |
| Concurrency | Parallel bookings for one seat. Exactly one succeeds | PHPUnit plus a scripted parallel-request test against the local server |
| Data integrity | Foreign keys, unique reference, unique seat, rollback on failure | PHPUnit against MariaDB |
| Manual / UI | Responsiveness, keyboard navigation, empty and error states, browser compatibility | Test case table + screenshots |
| Usability | Task-based test with 5–8 participants (synthetic accounts), SUS questionnaire | Only if actually conducted |
| Installation | Clean install from the README | Manual, recorded |

**Test case table format:** Test ID · Requirement ID · Scenario · Preconditions · Steps · Expected · Actual · Pass/Fail · Date/Evidence. "Actual" and "Pass/Fail" are filled only after execution.

**Acceptance criteria:** the system is accepted when every criterion in brief §16 has evidence. Every **M** requirement must have at least one passing automated or manual test, traceable through a requirements–test matrix.

---

## 14. Academic Deliverables
1. Proposal (if required by the university) and this SRS.
2. Report: Ch. 1 Introduction · Ch. 2 Literature Review · Ch. 3 Methodology and System Analysis · Ch. 4 Design and Implementation · Ch. 5 Testing, Results, Conclusions and Recommendations · References · Appendices. *This structure is a proposal until the university template is supplied.*
3. Data collection instruments: interview guide for staff, patient questionnaire, observation checklist, consent form.
4. Diagrams: use case, activity, sequence, state, ERD, architecture (all matching the implementation).
5. Data dictionary, permission matrix, requirements–test traceability matrix.
6. User manual (patient, scheduler, admin), installation guide, `.env.example`.
7. Test evidence: automated test output plus the manual test table and screenshots.
8. Defence pack: demo script, slides outline, likely viva questions and answers, known limitations.

**Development methodology (proposed):** iterative incremental development, with each phase delivering a tested increment. It is easier to defend than "Agile/Scrum" for a solo developer.

---

## 15. Assumptions and Unresolved Questions (prioritised)

| # | Question | Why it matters | Working assumption until answered |
|---|---|---|---|
| Q1 | Will you have access to JCRC staff and patients for interviews or questionnaires? Do you have an introduction letter or ethics approval? | Decides whether Chapter 1/3 evidence is first-hand | Plan instruments. Write the problem statement as provisional |
| Q2 | Does your university provide a report template and citation style (APA 7th / IEEE / Harvard)? | Shapes all documentation | APA 7th |
| Q3 | Should staff approve requests, or should bookings auto-confirm? | Core workflow | **Manual approval** (configurable) |
| Q4 | Is a Provider/clinician role needed? | Adds a provider dimension to scheduling | **Not in MVP**. Service-based slots |
| Q5 | Which real JCRC services (if any) may be named? | Public pages, seed data | Neutral placeholder services marked "sample" |
| Q6 | Is MariaDB 10.4 (XAMPP) acceptable to your supervisor instead of MySQL 8? | Brief says MySQL 8 | **Use MariaDB 10.4** and document it. Code stays MySQL-8 compatible |
| Q7 | Submission deadline and defence date? | Drives the schedule | Unknown |
| Q8 | Real opening hours, slot length and capacity? | Seed configuration | Mon–Fri 08:00–12:30 and 14:00–17:00, 30 min, capacity 1. Marked as sample |
| Q9 | Do patients need a JCRC patient/clinic number? | Registration fields | Optional field |
| Q10 | Is email verification required for the demo? | Demo friction | Required; seeded demo accounts are pre-verified |

---

## 16. Phase-by-Phase Development Plan

| Phase | Deliverable | Exit check (what we verify before moving on) |
|---|---|---|
| 1 Discovery | This SRS | Decisions in §17 confirmed |
| 2 Design | Data dictionary, final ERD, permission matrix, UI page inventory, wireframes, security plan, test plan | Requirements ↔ design consistency review |
| 3 Environment | PATH fix, Composer, Laravel 12 project, `.env`, DB `pas_db` + `pas_testing`, Git repo | `php artisan about` and the welcome page run, and the default tests pass |
| 4 Database and auth | Migrations, models, seeders, Fortify views, roles and permissions, layouts | Auth and authorisation tests pass |
| 5 Scheduling engine | AvailabilityService, BookingService, StatusService, booking wizard, patient pages | Booking, lifecycle and concurrency tests pass |
| 6 Staff and admin | Staff dashboard and schedule views, admin configuration, staff management | Permission tests pass. Manual walkthrough |
| 7 Notifications and reports | Notifications, reminders, dashboards, reports, CSV, audit viewer | Report-count and access tests pass |
| 8 UI refinement | Responsiveness, accessibility, empty and error states | Manual UI checklist |
| 9 Hardening | Full test run, security review, clean install test | All tests green. Results recorded |
| 10 Documentation | Report chapters and manuals based on the actual system | Supervisor review |
| 11 Delivery | Final repo, demo script, viva preparation | Rehearsed demo |

---

## 17. Decisions Requiring Confirmation
See the summary in the accompanying chat message. Recorded decisions:

On 25 Oct 2026 the student delegated these decisions to the recommended option ("do what you would recommend").

| ID | Decision | Outcome | Status |
|---|---|---|---|
| D1 | Default booking workflow | Manual staff approval, auto-confirm available as a setting | Accepted |
| D2 | Scheduling model | Service-based slots with capacity | Accepted |
| D3 | Provider role | Excluded from MVP; documented as future work | Accepted |
| D4 | Auth / RBAC packages | Fortify + spatie/laravel-permission, Bootstrap views | Accepted |
| D5 | Database | **MySQL 8.0.44** (Windows service `MySQL80`, port 3307) was found installed and matches the brief, so it replaces the XAMPP MariaDB 10.4 | Accepted |
| D6 | Fieldwork access and university template | Still open (Q1, Q2). APA 7th assumed | Open |
