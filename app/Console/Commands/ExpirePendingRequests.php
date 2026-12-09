<?php

namespace App\Console\Commands;

use App\Enums\AppointmentStatus;
use App\Exceptions\SchedulingException;
use App\Models\Appointment;
use App\Services\AppointmentLifecycle;
use Illuminate\Console\Command;

class ExpirePendingRequests extends Command
{
    public const REASON = 'The request was not reviewed before the appointment time. Please book a new time.';

    protected $signature = 'appointments:expire-pending';

    protected $description = 'Decline pending requests whose start time has passed without staff review, releasing the slot and notifying the patient';

    public function handle(AppointmentLifecycle $lifecycle): int
    {
        $expired = 0;

        Appointment::query()
            ->where('status', AppointmentStatus::Pending)
            ->where('starts_at', '<=', now())
            ->chunkById(100, function ($appointments) use ($lifecycle, &$expired) {
                foreach ($appointments as $appointment) {
                    try {
                        $lifecycle->transition($appointment, AppointmentStatus::Declined, null, self::REASON);
                        $expired++;
                    } catch (SchedulingException) {
                        // Changed by staff while this ran; nothing to do.
                    }
                }
            });

        $this->info("Expired requests: {$expired}");

        return self::SUCCESS;
    }
}
