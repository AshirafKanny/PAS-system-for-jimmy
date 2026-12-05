# User Guide: Patient Appointment System

## 1. Starting the system

1. Open the **XAMPP Control Panel** and click **Start** next to **MySQL**.
2. Open a terminal in the project folder (`PAS system for jimmy`) and run:
   ```bash
   php artisan serve
   ```
3. Open **http://127.0.0.1:8000** in your browser.
4. Leave the terminal open while you use the system. Closing it stops the system.

Optional, for emails and reminders: run `php artisan queue:work` and `php artisan schedule:work` in two more terminals.

**Before a presentation:** run `php artisan migrate:fresh --seed` the day before to rebuild the demo data with current dates. This deletes everything, including accounts you created yourself.

### Demo accounts (password for all: `Password123`)

| Role | Email |
|---|---|
| Patient | `patient@pas.test` |
| Scheduler (staff) | `scheduler@pas.test` |
| Administrator | `admin@pas.test` |

Everyone uses the same **Sign in** page. The system shows each user the menus for their role.

---

## 2. Patient

### Create an account
1. On the home page, click **Create account**.
2. Enter your name, email, phone number, date of birth and a password (at least 8 characters, with letters and numbers).
3. Tick the box to accept the privacy notice, then click **Create account**.
4. Confirm your email address before you can book. In development mode, emails are not sent to a real inbox. Open `storage/logs/laravel.log` in the project folder, find the most recent "Verify Email Address" link, and open it in your browser.

### Book an appointment
1. Click **Book appointment**.
2. **Step 1:** choose a service and click **Choose a time**.
3. **Step 2:** pick a highlighted date on the calendar, then click a free time. Greyed-out times marked **Full** are taken. Use the arrows to change month.
4. **Step 3:** check the details. Optionally add a short note for staff (practical information only, never medical details), then click **Send request**.
5. You receive a reference number, such as `APT-7K3M9Q`. The appointment shows as **Pending** until staff confirm it.

### View your appointments
- **Overview** shows your upcoming appointments and new notifications.
- **My appointments** has two tabs: **Upcoming**, and **Past and cancelled**. Click **View** to open an appointment and see its details and history.
- The **bell icon** shows notifications, for example when staff confirm or change an appointment.

### Reschedule or cancel
1. Open the appointment from **My appointments**.
2. Under **Change this appointment**:
   - **Choose a different time:** pick a new date and time, then click **Move my appointment**. If staff approval is switched on, the appointment goes back to **Pending**.
   - **Cancel appointment:** optionally give a reason, click the button, then confirm in the pop-up.
3. Online changes are only possible until the cut-off, which is 24 hours before by default. After that, the page explains that you must contact the facility.

### Account settings
Click your name (top right) and choose **Account settings** to update your details or change your password. Click your name and choose **Sign out** to leave.

---

## 3. Scheduler (staff)

### Today
The page you land on after signing in. It shows:
- today's appointments and counts
- **Requests awaiting review**, with a quick **Confirm** button
- **Attendance not yet recorded**, with **Attended** and **No-show** buttons
- recent cancellations and changes

### Review a request
1. Click the patient's name, or **Review**, to open the appointment.
2. Choose one action:
   - **Confirm appointment:** the patient is notified.
   - **Move to another time:** pick a new slot and enter a reason for the patient.
   - **Decline request:** enter a reason (required), then confirm.

### Cancel a confirmed appointment
Open it, expand **Cancel appointment**, enter a reason, and confirm. Staff can cancel at any time, even inside the patient cut-off.

### Record attendance
Once an appointment's start time has passed, open it (or use the **Today** page) and click **Mark attended** or **Mark no-show**.

### Schedule
Click **Schedule**, then:
- switch between **Day**, **Week** and **Month**
- use the arrows or **Today** to move between dates
- filter by service with the dropdown

The day view includes patient phone numbers. In the month view, click a count to open that day.

### Find appointments
Click **Appointments**. Search by reference, patient name, email or phone, and filter by status, service and date. The number badge on the menu shows how many requests are pending.

### Reports
Click **Reports**, choose a date range, status and service, then click **Apply**. You'll see totals by status, a breakdown by service with no-show rates, and the matching appointments.

---

## 4. Administrator

Administrators can do everything a scheduler can, plus the following.

### Overview dashboard
Patient numbers, appointments in the selected period, no-show rate, an appointments-per-day chart and service usage. Change the period with the dropdown (7, 30 or 90 days). All figures come from the live database.

### Services and opening hours
Go to **Administration → Services & opening hours**.
- **New service:** enter a name (use a neutral name that doesn't reveal a medical condition), a description, the appointment length in minutes, and patients per slot.
- **Hours:** add opening periods per day. To leave a lunch break, add two periods on the same day, for example 08:00–12:30 and 14:00–17:00.
- **Edit:** switch **Accepting bookings** off to stop new bookings. The appointment length cannot be changed while a service has upcoming appointments.

### Closures and holidays
Go to **Administration → Closures & holidays**, then **Add closure**. Choose the service (or all services), the dates, whole day or specific hours, and a reason. If existing appointments fall in that period, the system lists them and asks you to confirm. It never cancels them automatically: reschedule or cancel each one so the patient is notified.

### Booking rules
Go to **Administration → Booking rules** to set:
- whether staff must confirm requests, or bookings confirm automatically
- minimum notice and the furthest date ahead a patient can book
- the cancel and reschedule cut-offs
- the maximum number of upcoming appointments per patient
- when reminders are sent

### Staff accounts
Go to **Administration → Staff accounts**, then **New staff account**. Enter the details and an initial password, choose a role (**Scheduler** or **Administrator**), and optionally tick extra permissions, for example **Export reports to CSV** for a scheduler. Use **Edit** to change a role or to deactivate an account. You cannot remove your own administrator role or deactivate yourself.

### Patient accounts
Go to **Administration → Patient accounts** to search for patients and **Deactivate** or **Reactivate** them. A deactivated patient cannot sign in, but their appointment history is kept.

### Export reports
On **Reports**, click **Export CSV** to download the filtered list. The file contains no phone numbers or email addresses.

### Audit log
Go to **Administration → Audit log** to see who did what and when: sign-ins, bookings, confirmations, configuration changes and role changes. Filter by type, person and date. Entries cannot be edited or deleted.

---

## 5. Suggested demonstration (5–7 minutes)

1. **Public pages:** home, services and the privacy notice. Point out the "academic prototype" notice.
2. **Patient** (`patient@pas.test`): book an appointment and show the reference and the **Pending** status.
3. **Admin** (`admin@pas.test`, in a private window, Ctrl+Shift+N): on **Today**, confirm the request.
4. **Patient window:** refresh to show **Confirmed**, the notification and the history entry.
5. **Admin:** add a closure over a booked day to show the warning, look at the dashboard and reports, and export a CSV.
6. **Audit log:** show every step you just took, recorded with who did it and when.

---

## 6. Troubleshooting

| Problem | Fix |
|---|---|
| Page won't load | Start MySQL in XAMPP, then run `php artisan serve` |
| "Confirm your email address" page | Open the newest link in `storage/logs/laravel.log` |
| A patient can't cancel or reschedule | They are inside the cut-off; staff can still do it |
| "Too many attempts" when signing in | Wait one minute |
| No upcoming appointments in the demo | Run `php artisan migrate:fresh --seed` |
| Emails never appear | Run `php artisan queue:work`; emails are written to the log, not sent |
