<?php

namespace App\Console\Commands;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Notifications\AppointmentReminder;
use App\Support\BookingRules;
use Illuminate\Console\Command;

class SendAppointmentReminders extends Command
{
    protected $signature = 'appointments:send-reminders';

    protected $description = 'Notify patients of confirmed appointments starting within the configured reminder window';

    public function handle(BookingRules $rules): int
    {
        $sent = 0;

        Appointment::query()
            ->where('status', AppointmentStatus::Confirmed)
            ->whereNull('reminder_sent_at')
            ->whereBetween('starts_at', [now(), now()->addHours($rules->get('reminder_hours_before'))])
            ->with(['patient', 'service'])
            ->chunkById(100, function ($appointments) use (&$sent) {
                foreach ($appointments as $appointment) {
                    // Mark first so a failure part-way through never produces duplicates.
                    $appointment->forceFill(['reminder_sent_at' => now()])->save();
                    $appointment->patient->notify(new AppointmentReminder($appointment));
                    $sent++;
                }
            });

        $this->info("Reminders queued: {$sent}");

        return self::SUCCESS;
    }
}
