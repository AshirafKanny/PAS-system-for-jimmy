<?php

namespace App\Support;

use App\Models\Setting;

/**
 * Public details of the facility (name, contact information, reception hours),
 * edited by administrators and shown on public pages, emails and the app shell.
 */
class Facility
{
    public const FIELDS = [
        'facility_name',
        'facility_short_name',
        'facility_phone',
        'facility_email',
        'facility_address',
        'facility_reception_hours',
        'facility_emergency_phone',
        'facility_about',
        // Internal: receives an email for every new online booking. Never shown to patients.
        'request_alert_email',
    ];

    private ?array $values = null;

    public function all(): array
    {
        if ($this->values === null) {
            try {
                $stored = Setting::query()->whereIn('key', self::FIELDS)->pluck('value', 'key')->all();
            } catch (\Throwable) {
                // Error pages must still render when the database is unavailable.
                $stored = [];
            }

            $this->values = [];
            foreach (self::FIELDS as $key) {
                $value = trim((string) ($stored[$key] ?? ''));
                $this->values[$key] = $value === '' ? null : $value;
            }
        }

        return $this->values;
    }

    public function get(string $key): ?string
    {
        return $this->all()[$key] ?? null;
    }

    public function name(): string
    {
        return $this->get('facility_name') ?? config('app.name');
    }

    public function shortName(): string
    {
        return $this->get('facility_short_name') ?? $this->name();
    }

    public function initials(): string
    {
        $words = preg_split('/\s+/', $this->shortName(), -1, PREG_SPLIT_NO_EMPTY);
        $initials = collect($words)->filter(fn ($w) => ctype_alpha($w[0]))->take(2)->map(fn ($w) => mb_strtoupper($w[0]))->join('');

        return $initials !== '' ? $initials : 'PA';
    }

    public function hasContactDetails(): bool
    {
        return collect(['facility_phone', 'facility_email', 'facility_address', 'facility_reception_hours'])
            ->contains(fn ($key) => $this->get($key) !== null);
    }

    /** Value suitable for a tel: link. */
    public function telLink(?string $number): ?string
    {
        return $number === null ? null : 'tel:'.preg_replace('/[^0-9+]/', '', $number);
    }

    /** @param  array<string, ?string>  $values */
    public function update(array $values): void
    {
        foreach (array_intersect_key($values, array_flip(self::FIELDS)) as $key => $value) {
            $value = trim((string) $value);

            if ($value === '') {
                Setting::query()->whereKey($key)->delete();
            } else {
                Setting::query()->updateOrCreate(['key' => $key], ['value' => $value]);
            }
        }

        $this->values = null;
    }
}
