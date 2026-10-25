<?php

namespace Database\Factories;

use App\Models\AvailabilityWindow;
use App\Models\Service;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Service>
 */
class ServiceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->words(2, true).' visit',
            'description' => fake()->sentence(),
            'duration_minutes' => 30,
            'capacity' => 1,
            'is_active' => true,
        ];
    }

    public function capacity(int $capacity): static
    {
        return $this->state(fn () => ['capacity' => $capacity]);
    }

    /** Open every day of the week between the given times. */
    public function openDaily(string $from = '08:00', string $to = '17:00'): static
    {
        return $this->afterCreating(function (Service $service) use ($from, $to) {
            foreach (array_keys(AvailabilityWindow::DAY_NAMES) as $day) {
                $service->availabilityWindows()->create([
                    'day_of_week' => $day,
                    'start_time' => $from,
                    'end_time' => $to,
                ]);
            }
        });
    }
}
