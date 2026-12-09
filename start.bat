@echo off
rem Starts the web server, the email queue worker and the scheduler (reminders, expiring requests).
cd /d "%~dp0"
start "Appointments - web server" php artisan serve --host=127.0.0.1 --port=8000
start "Appointments - email queue" php artisan queue:work --tries=3
start "Appointments - scheduler" php artisan schedule:work
timeout /t 3 /nobreak >nul
start "" http://127.0.0.1:8000
