<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Services\AuditLogger;
use App\Services\BookingService;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DataIntegrityTest extends TestCase
{
    private function row(array $overrides = []): array
    {
        $patient = $overrides['patient_id'] ?? $this->patient()->id;
        $service = $overrides['service_id'] ?? $this->service()->id;

        return array_merge([
            'reference' => Appointment::newReference(),
            'patient_id' => $patient,
            'service_id' => $service,
            'starts_at' => '2026-11-05 10:00:00',
            'ends_at' => '2026-11-05 10:30:00',
            'status' => 'confirmed',
            'seat_number' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ], $overrides);
    }

    public function test_database_rejects_a_second_booking_of_the_same_seat(): void
    {
        $first = $this->row();
        DB::table('appointments')->insert($first);

        $this->expectException(UniqueConstraintViolationException::class);
        DB::table('appointments')->insert($this->row(['service_id' => $first['service_id']]));
    }

    public function test_released_seats_do_not_conflict(): void
    {
        $first = $this->row(['seat_number' => null, 'status' => 'cancelled']);
        DB::table('appointments')->insert($first);
        DB::table('appointments')->insert($this->row(['service_id' => $first['service_id'], 'seat_number' => null, 'status' => 'cancelled']));
        DB::table('appointments')->insert($this->row(['service_id' => $first['service_id']]));

        $this->assertSame(3, Appointment::count());
    }

    public function test_references_are_unique(): void
    {
        DB::table('appointments')->insert($this->row(['reference' => 'APT-AAAAAA']));

        $this->expectException(UniqueConstraintViolationException::class);
        DB::table('appointments')->insert($this->row(['reference' => 'APT-AAAAAA', 'starts_at' => '2026-11-06 10:00:00']));
    }

    public function test_invalid_status_values_are_rejected(): void
    {
        $this->expectException(QueryException::class);
        DB::table('appointments')->insert($this->row(['status' => 'approved']));
    }

    public function test_foreign_keys_are_enforced(): void
    {
        $this->expectException(QueryException::class);
        DB::table('appointments')->insert($this->row(['patient_id' => 999999]));
    }

    public function test_patients_with_appointments_cannot_be_deleted(): void
    {
        $patient = $this->patient();
        DB::table('appointments')->insert($this->row(['patient_id' => $patient->id]));

        $this->expectException(QueryException::class);
        $patient->delete();
    }

    public function test_required_fields_are_enforced(): void
    {
        $this->expectException(QueryException::class);
        DB::table('appointments')->insert($this->row(['starts_at' => null]));
    }

    public function test_failed_booking_rolls_back_every_write(): void
    {
        $patient = $this->patient();
        $service = $this->service();

        // Make the final step of the booking transaction fail.
        $this->mock(AuditLogger::class)->shouldReceive('log')->andThrow(new \RuntimeException('audit store unavailable'));

        try {
            app(BookingService::class)->book($patient, $service, $this->at('2026-11-05 10:00'), null, $patient);
            $this->fail('Booking should have failed');
        } catch (\RuntimeException $e) {
            $this->assertSame('audit store unavailable', $e->getMessage());
        }

        $this->assertSame(0, Appointment::count());
        $this->assertSame(0, DB::table('appointment_status_changes')->count());
        $this->assertSame(0, $patient->notifications()->count());
    }
}
