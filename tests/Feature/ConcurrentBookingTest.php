<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Service;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

/**
 * Launches several PHP processes that try to book the same slot at the same
 * moment. Data must be committed so the workers can see it, so this class does
 * not wrap tests in a transaction and forces a fresh migration afterwards.
 */
#[Group('concurrency')]
class ConcurrentBookingTest extends TestCase
{
    public function connectionsToTransact(): array
    {
        return [];
    }

    protected function setUp(): void
    {
        parent::setUp();

        // Workers run on the real clock, so the test does too.
        $this->travelBack();
    }

    protected function tearDown(): void
    {
        RefreshDatabaseState::$migrated = false;

        parent::tearDown();
    }

    /** @return array<int, string> one result per worker */
    private function race(Service $service, int $workers): array
    {
        $start = CarbonImmutable::today()->addDays(3)->setTime(10, 0)->format('Y-m-d H:i');
        $startAt = microtime(true) + 6;
        $env = array_merge(getenv(), [
            'APP_ENV' => 'testing',
            'DB_CONNECTION' => config('database.default'),
            'DB_DATABASE' => config('database.connections.'.config('database.default').'.database'),
            'QUEUE_CONNECTION' => 'sync',
            'MAIL_MAILER' => 'array',
            'CACHE_STORE' => 'array',
        ]);

        $processes = [];
        for ($i = 0; $i < $workers; $i++) {
            $patient = $this->patient();
            $command = [PHP_BINARY, base_path('tests/Concurrency/book_worker.php'), (string) $patient->id, (string) $service->id, $start, (string) $startAt];
            $process = proc_open($command, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, base_path(), $env);
            $processes[] = [$process, $pipes];
        }

        $results = [];
        foreach ($processes as [$process, $pipes]) {
            $results[] = trim(stream_get_contents($pipes[1]).stream_get_contents($pipes[2]));
            fclose($pipes[1]);
            fclose($pipes[2]);
            proc_close($process);
        }

        return $results;
    }

    public function test_only_one_of_many_simultaneous_requests_gets_a_single_place_slot(): void
    {
        $service = $this->service(capacity: 1);

        $results = $this->race($service, workers: 8);

        $this->assertSame([], array_values(array_filter($results, fn ($r) => ! in_array($r, ['BOOKED', 'REJECTED'], true))), 'Unexpected worker output');
        $this->assertSame(1, count(array_keys($results, 'BOOKED')));
        $this->assertSame(7, count(array_keys($results, 'REJECTED')));
        $this->assertSame(1, Appointment::where('service_id', $service->id)->active()->count());
    }

    public function test_simultaneous_requests_never_exceed_slot_capacity(): void
    {
        $service = $this->service(capacity: 3);

        $results = $this->race($service, workers: 10);

        $this->assertSame(3, count(array_keys($results, 'BOOKED')), implode(', ', $results));
        $this->assertSame(7, count(array_keys($results, 'REJECTED')));
        $this->assertSame([1, 2, 3], Appointment::where('service_id', $service->id)->orderBy('seat_number')->pluck('seat_number')->all());
    }
}
