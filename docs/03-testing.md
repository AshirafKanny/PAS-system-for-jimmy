# Testing and Results

**Document:** Phase 9, test plan and evidence
**Date of test run:** 25 October 2026
**Environment:** Windows 10, PHP 8.2.12, MariaDB 10.4.32, Laravel 12.70.1, PHPUnit 11

Results are recorded only for tests that were actually executed. Anything not yet carried out is marked **Not yet executed**.

---

## 1. Approach

| Level | Purpose | How |
|---|---|---|
| Unit | Status transition rules | PHPUnit, no database |
| Feature | Every route as each role: validation, authorisation, booking rules, lifecycle, reports, notifications, rendering | PHPUnit + Laravel HTTP tests against a separate `pas_testing` MariaDB database |
| Concurrency | Simultaneous bookings for the same slot | Separate PHP processes started together against the real database (`tests/Concurrency/book_worker.php`) |
| Data integrity | Constraints, foreign keys, rollback | Direct inserts and a forced failure inside a booking transaction |
| Manual / visual | Layout, responsiveness, readability | Screenshots in headless Chrome at 1366 px and 390 px widths (`docs/screenshots/`) |

The tests use a real MariaDB database rather than SQLite, because row locking and constraint behaviour must match production.

Every test starts on a fixed date, Monday 2 November 2026 at 07:00 (Africa/Kampala), so date-based rules give the same results on every run.

### How to run

```bash
php artisan test                        # whole suite
php artisan test --group=concurrency    # only the parallel booking test
php artisan test --filter=BookingTest   # one class
```

---

## 2. Summary of the automated run

| Result | Count |
|---|---|
| Tests | 125 |
| Assertions | 497 |
| Passed | 125 |
| Failed | 0 |
| Duration | 31.2 s |

The raw output is in [test-evidence/test-run-output.txt](test-evidence/test-run-output.txt), and the machine-readable JUnit report is in [test-evidence/junit.xml](test-evidence/junit.xml).

### 2.1 Control check on the concurrency test

To confirm that the concurrency test would detect double booking, it was run once with both protections removed: the row lock and the unique seat index. In that run, **8 of 8** simultaneous requests booked a single-place slot, and **10 of 10** booked a 3-place slot, so the test failed as expected. With the protections restored, exactly 1 and 3 requests succeed. The code was restored immediately after the control run.

---

## 3. Requirements traceability

| Requirement | Description | Test IDs |
|---|---|---|
| FR-AUTH-01/02 | Patient registration, password hashing | REG-02, REG-04, REG-05 |
| FR-AUTH-03 | Sign in / out, role-based landing page | AUTH-02, AUTH-08 |
| FR-AUTH-04 | Sign-in rate limiting | AUTH-07 |
| FR-AUTH-05/09 | Password reset without account enumeration | AUTH-10, AUTH-11, AUTH-12 |
| FR-AUTH-06 | Email verification before booking | REG-06 |
| FR-AUTH-07 | Deactivated accounts | AUTH-05, AUTH-06, AD-12 |
| FR-AUTH-08 | Change password / profile | AUTH-13, AZ-08 |
| FR-BOOK-01…07 | Booking flow, reference, status by approval mode | BK-01, BK-02, BK-03 |
| FR-BOOK-05 | Server re-checks availability | BK-04, BK-13, CC-01, CC-02 |
| FR-BOOK-08 | No overlapping appointments per patient | BK-10 |
| FR-BOOK-09 | Upcoming appointment limit | BK-11 |
| FR-BOOK-10 | Hours, closures, notice, advance window | BK-07, BK-08, BK-09, AV-01…AV-07 |
| FR-AVAIL-01/02 | Windows, breaks, duration, capacity | AV-01, AV-06, BK-05, AD-01, AD-02 |
| FR-AVAIL-03 | Closures | AV-04, AV-05, AD-04, AD-05 |
| FR-AVAIL-04 | Configurable rules | AD-06, AD-07, BK-03, BK-09, BK-11 |
| FR-AVAIL-06 | Configuration changes do not silently cancel bookings | AD-03, AD-04 |
| FR-LIFE-01 | Confirm / decline (reason required) | LC-01, LC-02 |
| FR-LIFE-02/03 | Patient cancel / reschedule within cut-offs | LC-03, LC-04, LC-06, LC-08 |
| FR-LIFE-04 | Staff reschedule / cancel with reason | LC-05, LC-07 |
| FR-LIFE-05 | Attendance after start time only | LC-09, LC-10 |
| FR-LIFE-06 | Invalid transitions rejected | UT-*, LC-11, LC-12, LC-13 |
| FR-LIFE-07 | Status history recorded | BK-02, LC-01, LC-06, LC-14 |
| FR-NOTIF-01…04 | In-app and email notifications, reminders, no sensitive content | NT-01…NT-05 |
| FR-STAFF-01…04 | Staff dashboard, schedules, search | PG-05, PG-04, LC-14 |
| FR-ADMIN-01…05 | Services, hours, closures, settings, staff, audit log | AD-01…AD-14 |
| FR-REP-01…04 | Dashboards and reports match records; filters; CSV export | RP-01…RP-09 |
| FR-AUDIT-01…03 | Audit entries recorded; immutable | AUTH-03, AUTH-04, BK-02, LC-01, AD-06, AD-09, AD-13, AD-14 |
| NFR-01 | Server-side authorisation, XSS, SQL injection, headers | AZ-01…AZ-09, PG-02, PG-03, PG-04 |
| NFR-03 | Database-level integrity | DI-01…DI-08, CC-01, CC-02 |

---

## 4. Automated test cases

Each test's preconditions, steps and expected result are in its source file under `tests/`. The scenario name states the expected behaviour.

| ID | Test class | Scenario | Result | Time |
|---|---|---|---|---|
| UT-01 | AppointmentStatusTest | Allowed transitions (pending → confirmed) | Pass | 0.01 s |
| UT-02 | AppointmentStatusTest | Allowed transitions (pending → declined) | Pass | 0.00 s |
| UT-03 | AppointmentStatusTest | Allowed transitions (pending → cancelled) | Pass | 0.00 s |
| UT-04 | AppointmentStatusTest | Allowed transitions (confirmed → cancelled) | Pass | 0.00 s |
| UT-05 | AppointmentStatusTest | Allowed transitions (confirmed → completed) | Pass | 0.00 s |
| UT-06 | AppointmentStatusTest | Allowed transitions (confirmed → no show) | Pass | 0.00 s |
| UT-07 | AppointmentStatusTest | Forbidden transitions (pending → completed) | Pass | 0.00 s |
| UT-08 | AppointmentStatusTest | Forbidden transitions (pending → no show) | Pass | 0.00 s |
| UT-09 | AppointmentStatusTest | Forbidden transitions (confirmed → pending) | Pass | 0.00 s |
| UT-10 | AppointmentStatusTest | Forbidden transitions (confirmed → declined) | Pass | 0.00 s |
| UT-11 | AppointmentStatusTest | Forbidden transitions (cancelled → confirmed) | Pass | 0.00 s |
| UT-12 | AppointmentStatusTest | Forbidden transitions (declined → confirmed) | Pass | 0.00 s |
| UT-13 | AppointmentStatusTest | Forbidden transitions (completed → no show) | Pass | 0.00 s |
| UT-14 | AppointmentStatusTest | Forbidden transitions (no show → completed) | Pass | 0.00 s |
| UT-15 | AppointmentStatusTest | Forbidden transitions (completed → cancelled) | Pass | 0.00 s |
| UT-16 | AppointmentStatusTest | Only pending and confirmed are active | Pass | 0.00 s |
| UT-17 | AppointmentStatusTest | Terminal statuses have no outgoing transitions | Pass | 0.00 s |
| AD-01 | AdministrationTest | Admin can create a service and add opening hours | Pass | 1.86 s |
| AD-02 | AdministrationTest | Overlapping or inverted hours are rejected | Pass | 0.08 s |
| AD-03 | AdministrationTest | Service length is locked while upcoming appointments exist | Pass | 0.29 s |
| AD-04 | AdministrationTest | Closure over existing bookings requires confirmation and keeps them | Pass | 0.15 s |
| AD-05 | AdministrationTest | Partial day closure | Pass | 0.07 s |
| AD-06 | AdministrationTest | Booking rules can be updated and are audited | Pass | 0.07 s |
| AD-07 | AdministrationTest | Invalid booking rules are rejected | Pass | 0.06 s |
| AD-08 | AdministrationTest | Admin can create a scheduler with an extra permission | Pass | 0.08 s |
| AD-09 | AdministrationTest | Role change is audited | Pass | 0.09 s |
| AD-10 | AdministrationTest | Admin cannot demote or deactivate themselves | Pass | 0.07 s |
| AD-11 | AdministrationTest | Staff edit page does not open patient accounts | Pass | 0.08 s |
| AD-12 | AdministrationTest | Patient account can be deactivated | Pass | 0.17 s |
| AD-13 | AdministrationTest | Audit log is read only | Pass | 0.05 s |
| AD-14 | AdministrationTest | Audit log has no write routes | Pass | 1.90 s |
| LC-01 | AppointmentLifecycleTest | Staff can confirm a pending request | Pass | 0.13 s |
| LC-02 | AppointmentLifecycleTest | Declining requires a reason and frees the slot | Pass | 0.10 s |
| LC-03 | AppointmentLifecycleTest | Patient can cancel before the cut off | Pass | 0.10 s |
| LC-04 | AppointmentLifecycleTest | Patient cannot cancel inside the cut off | Pass | 0.10 s |
| LC-05 | AppointmentLifecycleTest | Staff can cancel inside the cut off with a reason | Pass | 0.11 s |
| LC-06 | AppointmentLifecycleTest | Patient reschedule moves the appointment and requires reconfirmation | Pass | 0.24 s |
| LC-07 | AppointmentLifecycleTest | Staff reschedule keeps confirmation and needs a reason | Pass | 0.12 s |
| LC-08 | AppointmentLifecycleTest | Cannot reschedule into a full slot | Pass | 0.14 s |
| LC-09 | AppointmentLifecycleTest | Attendance can only be recorded after the start time | Pass | 0.12 s |
| LC-10 | AppointmentLifecycleTest | No show can be recorded | Pass | 0.11 s |
| LC-11 | AppointmentLifecycleTest | Finished appointments cannot be changed through the ui | Pass | 0.14 s |
| LC-12 | AppointmentLifecycleTest | Lifecycle service rejects invalid transitions directly | Pass | 0.08 s |
| LC-13 | AppointmentLifecycleTest | Confirming a confirmed appointment is rejected | Pass | 0.09 s |
| LC-14 | AppointmentLifecycleTest | Appointment pages render with history | Pass | 0.27 s |
| AUTH-01 | AuthenticationTest | Login page renders | Pass | 0.06 s |
| AUTH-02 | AuthenticationTest | Users are sent to the dashboard for their role | Pass | 0.21 s |
| AUTH-03 | AuthenticationTest | Login records audit entry and last login | Pass | 0.06 s |
| AUTH-04 | AuthenticationTest | Wrong password is rejected and logged without the password | Pass | 0.05 s |
| AUTH-05 | AuthenticationTest | Deactivated account cannot log in | Pass | 0.05 s |
| AUTH-06 | AuthenticationTest | Deactivated user is signed out on next request | Pass | 0.09 s |
| AUTH-07 | AuthenticationTest | Login is rate limited | Pass | 0.09 s |
| AUTH-08 | AuthenticationTest | User can log out | Pass | 0.05 s |
| AUTH-09 | AuthenticationTest | Guests are redirected to login from protected pages | Pass | 0.06 s |
| AUTH-10 | AuthenticationTest | Password reset link response does not reveal whether an account exists | Pass | 0.45 s |
| AUTH-11 | AuthenticationTest | Password can be reset with a valid token | Pass | 0.07 s |
| AUTH-12 | AuthenticationTest | Password reset rejects invalid token | Pass | 0.26 s |
| AUTH-13 | AuthenticationTest | User can change password with current password | Pass | 0.07 s |
| REG-01 | RegistrationTest | Registration page renders | Pass | 0.07 s |
| REG-02 | RegistrationTest | Patient can register | Pass | 0.06 s |
| REG-03 | RegistrationTest | Public registration cannot grant a role or status | Pass | 0.09 s |
| REG-04 | RegistrationTest | Registration requires valid input | Pass | 0.05 s |
| REG-05 | RegistrationTest | Email must be unique | Pass | 0.05 s |
| REG-06 | RegistrationTest | Unverified patient cannot book | Pass | 0.05 s |
| AZ-01 | AuthorizationTest | Patients cannot open staff or admin pages | Pass | 0.14 s |
| AZ-02 | AuthorizationTest | Schedulers can use staff pages but not administration | Pass | 0.21 s |
| AZ-03 | AuthorizationTest | Administrators can open every page | Pass | 0.39 s |
| AZ-04 | AuthorizationTest | Patient cannot see or change another patients appointment | Pass | 0.17 s |
| AZ-05 | AuthorizationTest | Patient cannot use staff actions on their own appointment | Pass | 0.12 s |
| AZ-06 | AuthorizationTest | Staff with view only access cannot change appointments | Pass | 0.16 s |
| AZ-07 | AuthorizationTest | Scheduler cannot change roles | Pass | 0.06 s |
| AZ-08 | AuthorizationTest | Profile update cannot change role or status | Pass | 0.10 s |
| AZ-09 | AuthorizationTest | Extra permission grants report export to a scheduler | Pass | 0.10 s |
| AV-01 | AvailabilityServiceTest | Slots follow windows and duration and leave breaks | Pass | 0.06 s |
| AV-02 | AvailabilityServiceTest | Slots inside minimum notice are excluded | Pass | 0.06 s |
| AV-03 | AvailabilityServiceTest | Dates outside the booking window have no slots | Pass | 0.05 s |
| AV-04 | AvailabilityServiceTest | Closures remove overlapping slots only | Pass | 0.06 s |
| AV-05 | AvailabilityServiceTest | Service specific closure does not affect other services | Pass | 0.07 s |
| AV-06 | AvailabilityServiceTest | Remaining capacity reflects active bookings | Pass | 0.11 s |
| AV-07 | AvailabilityServiceTest | Inactive service has no slots | Pass | 0.04 s |
| BK-01 | BookingTest | Booking pages render | Pass | 0.21 s |
| BK-02 | BookingTest | Patient can request an appointment | Pass | 0.08 s |
| BK-03 | BookingTest | Auto approval mode confirms immediately | Pass | 0.12 s |
| BK-04 | BookingTest | A full slot cannot be booked again | Pass | 0.14 s |
| BK-05 | BookingTest | Slot capacity allows exactly that many patients | Pass | 0.27 s |
| BK-06 | BookingTest | Cancelled appointment frees its place | Pass | 0.24 s |
| BK-07 | BookingTest | Times outside opening hours are rejected | Pass | 0.10 s |
| BK-08 | BookingTest | Closure dates are rejected | Pass | 0.07 s |
| BK-09 | BookingTest | Minimum notice and maximum advance are enforced | Pass | 0.08 s |
| BK-10 | BookingTest | Patient cannot hold overlapping appointments | Pass | 0.13 s |
| BK-11 | BookingTest | Patient upcoming appointment limit is enforced | Pass | 0.19 s |
| BK-12 | BookingTest | Inactive service cannot be booked | Pass | 0.07 s |
| BK-13 | BookingTest | Review page redirects when slot is no longer free | Pass | 0.13 s |
| BK-14 | BookingTest | Invalid booking input is rejected | Pass | 0.06 s |
| BK-15 | BookingTest | Staff cannot use the patient booking flow | Pass | 0.05 s |
| CC-01 | ConcurrentBookingTest | Only one of many simultaneous requests gets a single place slot | Pass | 6.39 s |
| CC-02 | ConcurrentBookingTest | Simultaneous requests never exceed slot capacity | Pass | 7.79 s |
| DI-01 | DataIntegrityTest | Database rejects a second booking of the same seat | Pass | 1.22 s |
| DI-02 | DataIntegrityTest | Released seats do not conflict | Pass | 0.07 s |
| DI-03 | DataIntegrityTest | References are unique | Pass | 0.06 s |
| DI-04 | DataIntegrityTest | Invalid status values are rejected | Pass | 0.05 s |
| DI-05 | DataIntegrityTest | Foreign keys are enforced | Pass | 0.05 s |
| DI-06 | DataIntegrityTest | Patients with appointments cannot be deleted | Pass | 0.06 s |
| DI-07 | DataIntegrityTest | Required fields are enforced | Pass | 0.05 s |
| DI-08 | DataIntegrityTest | Failed booking rolls back every write | Pass | 0.08 s |
| NT-01 | NotificationTest | In app notification is stored and shown | Pass | 0.14 s |
| NT-02 | NotificationTest | Email contains no staff reason | Pass | 0.08 s |
| NT-03 | NotificationTest | Request email states status accurately | Pass | 0.06 s |
| NT-04 | NotificationTest | Reminders are sent once within the window | Pass | 0.15 s |
| NT-05 | NotificationTest | Reschedule resets the reminder | Pass | 0.10 s |
| PG-01 | PagesTest | Public pages render | Pass | 0.20 s |
| PG-02 | PagesTest | Security headers are sent | Pass | 0.05 s |
| PG-03 | PagesTest | User input is escaped in pages | Pass | 0.15 s |
| PG-04 | PagesTest | Search input is treated as text | Pass | 0.08 s |
| PG-05 | PagesTest | Staff and admin pages render with data | Pass | 0.29 s |
| PG-06 | PagesTest | Unknown pages show the custom error page | Pass | 0.04 s |
| RP-01 | ReportTest | Status counts match records in range | Pass | 0.08 s |
| RP-02 | ReportTest | Date status and service filters | Pass | 0.08 s |
| RP-03 | ReportTest | Per service breakdown and no show rate | Pass | 0.07 s |
| RP-04 | ReportTest | Daily totals include empty days | Pass | 0.07 s |
| RP-05 | ReportTest | Report page shows filtered figures | Pass | 0.12 s |
| RP-06 | ReportTest | Invalid report filters are rejected | Pass | 0.09 s |
| RP-07 | ReportTest | Csv export contains rows but no contact details | Pass | 0.10 s |
| RP-08 | ReportTest | Csv cells that look like formulas are neutralised | Pass | 0.10 s |
| RP-09 | ReportTest | Admin dashboard figures come from the database | Pass | 0.13 s |

---

## 5. Manual and visual checks

| ID | Check | Method | Result |
|---|---|---|---|
| MAN-01 | Pages render correctly at desktop width (1366 px): public, patient, staff, admin | Headless Chrome screenshots, reviewed | Pass. See `docs/screenshots/*_1366_*.png` |
| MAN-02 | Mobile layout (390 px): booking calendar, patient overview, staff week schedule | Headless Chrome screenshots, reviewed | Pass, after a fix: the week schedule now stacks days vertically on phones |
| MAN-03 | Dashboard chart renders under the Content-Security-Policy | Screenshot of admin overview | Pass |
| MAN-04 | No JavaScript errors in the browser console on the captured pages | Console captured by the screenshot script | Pass, no errors reported |
| MAN-05 | Form control contrast | Visual review | Fixed: checkbox and radio borders were darkened after review |
| MAN-06 | Full keyboard-only walkthrough of booking and staff actions | Manual | **Not yet executed** |
| MAN-07 | Browser compatibility in Firefox and Edge | Manual | **Not yet executed** (only Chrome tested) |
| MAN-08 | Clean installation on a second computer by following the README | Manual | **Not yet executed** |
| MAN-09 | Email delivery through Mailpit | Manual | **Not yet executed**. The log driver is configured, and emails are written to `storage/logs/laravel.log`. |
| MAN-10 | Usability test with participants (task completion, SUS questionnaire) | Field study | **Not yet executed**. Requires participants and consent. |

---

## 6. Defects found and fixed during testing

| # | Defect | Found by | Fix |
|---|---|---|---|
| 1 | Newly created services and users were treated as inactive within the same request, because column defaults were not on the model instance | Demo seeder | Model `$attributes` defaults that mirror the schema |
| 2 | Queued notifications could not be restored (readonly properties) | Demo seeder | Plain public properties on notification classes |
| 3 | Schedule navigation links ignored the requested date and view (array union order) | `PagesTest` | Overrides placed first in the union |
| 4 | Staff with view-only access received 404 instead of 403 on actions | `AuthorizationTest` | Policy distinguishes staff from other users |
| 5 | Staff "new account" page failed due to mass assignment of `is_active` | `AuthorizationTest` | Rely on the model default |
| 6 | Demo history could give one patient several appointments on the same morning | Visual review | Seeder picks a patient who is free that day |
| 7 | Fortify's default password-reset response revealed whether an email is registered | Security review | Identical response for both cases (`PasswordResetLinkResponse`) |
