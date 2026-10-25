<?php

namespace Tests\Feature;

use App\Models\Closure;
use App\Models\Service;
use App\Services\AvailabilityService;
use App\Services\BookingService;
use App\Support\Slot;
use Tests\TestCase;

class AvailabilityServiceTest extends TestCase
{
    private function availability(): AvailabilityService
    {
        return app(AvailabilityService::class);
    }

    private function times(Service $service, string $date): array
    {
        return $this->availability()->slotsForDate($service, $this->at($date))
            ->map(fn (Slot $s) => $s->start->format('H:i'))
            ->all();
    }

    public function test_slots_follow_windows_and_duration_and_leave_breaks(): void
    {
        $service = Service::factory()->create(['duration_minutes' => 45]);
        $service->availabilityWindows()->create(['day_of_week' => 2, 'start_time' => '08:00', 'end_time' => '10:00']);
        $service->availabilityWindows()->create(['day_of_week' => 2, 'start_time' => '14:00', 'end_time' => '15:30']);

        // Tuesday 3 Nov: 08:00, 08:45 (09:30 would end after 10:00), then 14:00, 14:45.
        $this->assertSame(['08:00', '08:45', '14:00', '14:45'], $this->times($service, '2026-11-03'));
        // Wednesday has no windows.
        $this->assertSame([], $this->times($service, '2026-11-04'));
    }

    public function test_slots_inside_minimum_notice_are_excluded(): void
    {
        $service = $this->service();

        // Now is 07:00 with 2 hours' notice, so the first bookable slot today is 09:00.
        $this->assertSame('09:00', $this->times($service, '2026-11-02')[0]);
    }

    public function test_dates_outside_the_booking_window_have_no_slots(): void
    {
        $service = $this->service();
        $this->setRules(['max_advance_days' => 10]);

        $this->assertNotEmpty($this->times($service, '2026-11-12'));
        $this->assertSame([], $this->times($service, '2026-11-13'));
        $this->assertSame([], $this->times($service, '2026-11-01'));
    }

    public function test_closures_remove_overlapping_slots_only(): void
    {
        $service = $this->service();
        Closure::create(['starts_at' => '2026-11-03 10:00', 'ends_at' => '2026-11-03 12:00', 'reason' => 'Training']);

        $times = $this->times($service, '2026-11-03');

        $this->assertContains('09:30', $times);
        $this->assertNotContains('10:00', $times);
        $this->assertNotContains('11:30', $times);
        $this->assertContains('12:00', $times);
    }

    public function test_service_specific_closure_does_not_affect_other_services(): void
    {
        $closed = $this->service();
        $open = $this->service();
        Closure::create(['service_id' => $closed->id, 'starts_at' => '2026-11-03 00:00', 'ends_at' => '2026-11-04 00:00', 'reason' => 'Clinic away']);

        $this->assertSame([], $this->times($closed, '2026-11-03'));
        $this->assertNotEmpty($this->times($open, '2026-11-03'));
    }

    public function test_remaining_capacity_reflects_active_bookings(): void
    {
        $service = $this->service(capacity: 2);
        app(BookingService::class)->book($p = $this->patient(), $service, $this->at('2026-11-03 10:00'), null, $p);

        $slot = $this->availability()->slotsForDate($service, $this->at('2026-11-03'))
            ->first(fn (Slot $s) => $s->start->format('H:i') === '10:00');

        $this->assertSame(1, $slot->booked);
        $this->assertSame(1, $slot->remaining());
    }

    public function test_inactive_service_has_no_slots(): void
    {
        $service = $this->service(attributes: ['is_active' => false]);

        $this->assertSame([], $this->times($service, '2026-11-03'));
    }
}
