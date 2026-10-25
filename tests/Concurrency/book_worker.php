<?php

/*
 * Worker for ConcurrentBookingTest: boots the application in its own PHP
 * process, waits until a shared start time, then attempts one booking.
 *
 * Usage: php book_worker.php <patientId> <serviceId> <Y-m-d H:i> <startAtMicrotime>
 * Prints BOOKED, REJECTED or ERROR:<message>.
 */

use App\Exceptions\SchedulingException;
use App\Models\Service;
use App\Models\User;
use App\Services\BookingService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Console\Kernel;

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

[, $patientId, $serviceId, $start, $startAt] = $argv;

$patient = User::findOrFail($patientId);
$service = Service::findOrFail($serviceId);
$booking = $app->make(BookingService::class);

while (microtime(true) < (float) $startAt) {
    usleep(500);
}

try {
    $booking->book($patient, $service, CarbonImmutable::parse($start), null, $patient);
    echo 'BOOKED';
} catch (SchedulingException) {
    echo 'REJECTED';
} catch (Throwable $e) {
    echo 'ERROR:'.$e->getMessage();
}
