<?php

namespace App\Support;

use App\Models\Appointment;
use App\Models\Setting;
use Carbon\CarbonImmutable;

/**
 * Administrator-configurable scheduling rules, stored in the settings table
 * and falling back to the defaults below.
 */
class BookingRules
{
    public const APPROVAL_MANUAL = 'manual';

    public const APPROVAL_AUTO = 'auto';

    public const DEFAULTS = [
        'approval_mode' => self::APPROVAL_MANUAL,
        'min_notice_hours' => 2,
        'max_advance_days' => 60,
        'cancellation_cutoff_hours' => 24,
        'reschedule_cutoff_hours' => 24,
        'max_active_per_patient' => 3,
        'reminder_hours_before' => 24,
    ];

    private ?array $values = null;

    public function all(): array
    {
        if ($this->values === null) {
            $stored = Setting::query()->whereIn('key', array_keys(self::DEFAULTS))->pluck('value', 'key')->all();

            $this->values = [];
            foreach (self::DEFAULTS as $key => $default) {
                $value = $stored[$key] ?? $default;
                $this->values[$key] = is_int($default) ? (int) $value : (string) $value;
            }
        }

        return $this->values;
    }

    public function get(string $key): int|string
    {
        return $this->all()[$key];
    }

    /** @param  array<string, int|string>  $values */
    public function update(array $values): void
    {
        foreach (array_intersect_key($values, self::DEFAULTS) as $key => $value) {
            Setting::query()->updateOrCreate(['key' => $key], ['value' => (string) $value]);
        }

        $this->values = null;
    }

    public function requiresApproval(): bool
    {
        return $this->get('approval_mode') === self::APPROVAL_MANUAL;
    }

    public function earliestBookableStart(): CarbonImmutable
    {
        return CarbonImmutable::now()->addHours($this->get('min_notice_hours'));
    }

    public function lastBookableDate(): CarbonImmutable
    {
        return CarbonImmutable::today()->addDays($this->get('max_advance_days'));
    }

    public function patientMayCancel(Appointment $appointment): bool
    {
        return $appointment->starts_at->gte(CarbonImmutable::now()->addHours($this->get('cancellation_cutoff_hours')));
    }

    public function patientMayReschedule(Appointment $appointment): bool
    {
        return $appointment->starts_at->gte(CarbonImmutable::now()->addHours($this->get('reschedule_cutoff_hours')));
    }
}
