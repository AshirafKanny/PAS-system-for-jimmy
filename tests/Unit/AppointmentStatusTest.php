<?php

namespace Tests\Unit;

use App\Enums\AppointmentStatus;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class AppointmentStatusTest extends TestCase
{
    public static function allowed(): array
    {
        return [
            'pending → confirmed' => ['pending', 'confirmed'],
            'pending → declined' => ['pending', 'declined'],
            'pending → cancelled' => ['pending', 'cancelled'],
            'confirmed → cancelled' => ['confirmed', 'cancelled'],
            'confirmed → completed' => ['confirmed', 'completed'],
            'confirmed → no_show' => ['confirmed', 'no_show'],
        ];
    }

    public static function forbidden(): array
    {
        return [
            'pending → completed' => ['pending', 'completed'],
            'pending → no_show' => ['pending', 'no_show'],
            'confirmed → pending' => ['confirmed', 'pending'],
            'confirmed → declined' => ['confirmed', 'declined'],
            'cancelled → confirmed' => ['cancelled', 'confirmed'],
            'declined → confirmed' => ['declined', 'confirmed'],
            'completed → no_show' => ['completed', 'no_show'],
            'no_show → completed' => ['no_show', 'completed'],
            'completed → cancelled' => ['completed', 'cancelled'],
        ];
    }

    #[DataProvider('allowed')]
    public function test_allowed_transitions(string $from, string $to): void
    {
        $this->assertTrue(AppointmentStatus::from($from)->canTransitionTo(AppointmentStatus::from($to)));
    }

    #[DataProvider('forbidden')]
    public function test_forbidden_transitions(string $from, string $to): void
    {
        $this->assertFalse(AppointmentStatus::from($from)->canTransitionTo(AppointmentStatus::from($to)));
    }

    public function test_only_pending_and_confirmed_are_active(): void
    {
        $active = array_filter(AppointmentStatus::cases(), fn ($s) => $s->isActive());

        $this->assertEqualsCanonicalizing([AppointmentStatus::Pending, AppointmentStatus::Confirmed], array_values($active));
    }

    public function test_terminal_statuses_have_no_outgoing_transitions(): void
    {
        foreach ([AppointmentStatus::Declined, AppointmentStatus::Cancelled, AppointmentStatus::Completed, AppointmentStatus::NoShow] as $terminal) {
            foreach (AppointmentStatus::cases() as $to) {
                $this->assertFalse($terminal->canTransitionTo($to), "{$terminal->value} → {$to->value} should be impossible");
            }
        }
    }
}
