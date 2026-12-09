# Patient Appointment System

An online patient appointment scheduling system for clinics. Patients request and manage appointments online. Scheduling staff review, confirm, reschedule and track appointments. Administrators configure services, opening hours, closures, booking rules and staff access.

| Document | Contents |
|---|---|
| [docs/01-discovery-and-srs.md](docs/01-discovery-and-srs.md) | Problem statement, objectives, requirements, assumptions |
| [docs/02-system-design.md](docs/02-system-design.md) | Architecture, permissions, lifecycle, booking algorithm, ERD, data dictionary, security controls |
| [docs/03-testing.md](docs/03-testing.md) | Test approach, traceability, results of the latest run, manual checks |
| [docs/screenshots/](docs/screenshots/) | Screenshots of the running application |

---

## Requirements

| Software | Version used | Notes |
|---|---|---|
| XAMPP | 8.2.x | Provides PHP 8.2 and MariaDB 10.4 |
| PHP | 8.2 or newer | Extensions: `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `zip`, `intl` |
| Composer | 2.x | https://getcomposer.org |
| Node.js | 20 or newer | Only for building the CSS and JavaScript |
| Git | any | |

## Installation (Windows + XAMPP)

**1. Enable PHP extensions.** Open `C:\xampp\php\php.ini` and make sure these lines are **not** commented out (no leading `;`):

```ini
extension=intl
extension=zip
```

**2. Make `php` and `composer` available in the terminal.** Add `C:\xampp\php` to your user `PATH`, install Composer, and open a new terminal. Check:

```bash
php -v
composer --version
```

**3. Start MySQL** (MariaDB) from the XAMPP Control Panel.

**4. Create the databases and a dedicated user.** Run this in phpMyAdmin (SQL tab) or with `C:\xampp\mysql\bin\mysql -u root`. Choose your own password:

```sql
CREATE DATABASE pas_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE pas_testing CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'pas_app'@'localhost' IDENTIFIED BY 'choose-a-password';
CREATE USER 'pas_app'@'127.0.0.1' IDENTIFIED BY 'choose-a-password';
GRANT ALL PRIVILEGES ON pas_db.* TO 'pas_app'@'localhost', 'pas_app'@'127.0.0.1';
GRANT ALL PRIVILEGES ON pas_testing.* TO 'pas_app'@'localhost', 'pas_app'@'127.0.0.1';
FLUSH PRIVILEGES;
```

**5. Install the application:**

```bash
git clone <repository-url> pas
cd pas
composer install
copy .env.example .env          # on Git Bash: cp .env.example .env
php artisan key:generate
```

Edit `.env` and set `DB_PASSWORD` to the password you chose in step 4.

**6. Create the tables and the demonstration data:**

```bash
php artisan migrate --seed
```

**7. Build the front-end assets:**

```bash
npm install
npm run build
```

**8. Run it.** On Windows, double-click `start.bat`. It opens three windows and then the browser at http://127.0.0.1:8000:

| Window | Command | Needed for |
|---|---|---|
| Web server | `php artisan serve` | The website itself |
| Email queue | `php artisan queue:work` | Sending emails (confirmations, changes, password resets) |
| Scheduler | `php artisan schedule:work` | Reminders, and declining requests that were never reviewed before their time |

Keep all three open while the system is in use. On other systems, run the three commands in separate terminals.

**9. Enter your facility details.** Sign in as an administrator and open **Facility details**. The name, telephone, email, address, reception hours and emergency number appear on the public website, the contact page and in emails. Empty fields are hidden.

## Sample accounts

Created by `php artisan migrate --seed` in non-production environments only. All passwords are `Password123`.

| Role | Email | What to try |
|---|---|---|
| Patient | `patient@pas.test` | Book an appointment, reschedule, cancel, view notifications |
| Scheduler | `scheduler@pas.test` | Review pending requests, schedule views, record attendance, reports |
| Administrator | `admin@pas.test` | Everything above, plus services, opening hours, closures, booking rules, staff accounts, audit log |

The seeder also creates 24 more synthetic patients, about 60 days of appointment history, about 25 upcoming bookings (made through the real booking service), and closures for 25 and 26 December.

To start again from a clean database:

```bash
php artisan migrate:fresh --seed
```

## Sending real email

Out of the box, `MAIL_MAILER=log` writes every email (including verification and password-reset links) to `storage/logs/laravel.log` instead of sending it. To send real email, put your provider's SMTP details in `.env`, for example:

```ini
MAIL_MAILER=smtp
MAIL_HOST=smtp.your-provider.com
MAIL_PORT=587
MAIL_USERNAME=your-username
MAIL_PASSWORD=your-password
MAIL_FROM_ADDRESS=bookings@your-domain.com
MAIL_FROM_NAME="Your Facility Name"
```

Then run `php artisan config:clear`. Emails are queued, so the email queue window from `start.bat` must be running.

## Tests

```bash
php artisan test
```

The tests use the `pas_testing` database (configured in `phpunit.xml`) and never touch `pas_db`. `tests/Feature/ConcurrentBookingTest.php` starts separate PHP processes to book the same slot simultaneously. It needs no extra setup but takes about 15 seconds. Run it alone with `php artisan test --group=concurrency`.

## Configuration reference

Booking behaviour is changed in the app under **Administration → Booking rules**, not in `.env`.

| Rule | Default |
|---|---|
| Approval | Staff must confirm each request |
| Minimum notice | 2 hours |
| Furthest ahead | 60 days |
| Cancel / reschedule online until | 24 hours before |
| Upcoming appointments per patient | 3 |
| Reminder | 24 hours before |

The application time zone is `Africa/Kampala`, set in `config/app.php` and overridable with `APP_TIMEZONE`.

## Current scope

- SMS and WhatsApp notifications are not implemented.
- There is no provider/clinician role. Slots belong to services, not to individual clinicians.
- Staff accounts receive an initial password from the administrator, not an emailed invitation.
- Patients cannot delete their own accounts. An administrator can deactivate them.
- Manual keyboard-only, cross-browser and usability testing have not yet been carried out (see `docs/03-testing.md`).
