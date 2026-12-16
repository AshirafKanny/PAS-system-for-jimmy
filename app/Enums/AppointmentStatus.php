<?php

namespace App\Enums;

enum AppointmentStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Declined = 'declined';
    case Cancelled = 'cancelled';
    case Completed = 'completed';
    case NoShow = 'no_show';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Confirmed => 'Confirmed',
            self::Declined => 'Declined',
            self::Cancelled => 'Cancelled',
            self::Completed => 'Completed',
            self::NoShow => 'No-show',
        };
    }

    /** Active appointments occupy a seat in their slot. */
    public function isActive(): bool
    {
        return in_array($this, self::active(), true);
    }

    public function canTransitionTo(self $to): bool
    {
        return in_array($to, self::TRANSITIONS[$this->value] ?? [], true);
    }

    /** @return list<self> */
    public static function active(): array
    {
        return [self::Pending, self::Confirmed];
    }

    /** @return list<string> */
    public static function activeValues(): array
    {
        return array_map(fn (self $s) => $s->value, self::active());
    }

    /** Colour used for this status in charts; matches the badge colours. */
    public function chartColor(): string
    {
        return match ($this) {
            self::Pending => '#f2a93b',
            self::Confirmed => '#14a39a',
            self::Completed => '#3b6fd8',
            self::Declined => '#9aa8b3',
            self::Cancelled => '#c6d0d7',
            self::NoShow => '#e5566b',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Pending => 'status-pending',
            self::Confirmed => 'status-confirmed',
            self::Completed => 'status-completed',
            self::Declined, self::Cancelled => 'status-closed',
            self::NoShow => 'status-noshow',
        };
    }

    /**
     * Allowed status changes. Rescheduling is handled separately by the booking
     * service because it moves the appointment rather than changing its outcome.
     */
    private const TRANSITIONS = [
        'pending' => [self::Confirmed, self::Declined, self::Cancelled],
        'confirmed' => [self::Cancelled, self::Completed, self::NoShow],
    ];
}
