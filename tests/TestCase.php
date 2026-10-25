<?php

namespace Tests;

use App\Models\Service;
use App\Models\User;
use App\Support\BookingRules;
use Carbon\CarbonImmutable;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected string $seeder = RolesAndPermissionsSeeder::class;

    /** Every test starts on Monday 2 November 2026 at 07:00 (Africa/Kampala). */
    public const NOW = '2026-11-02 07:00:00';

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(CarbonImmutable::parse(self::NOW));
    }

    protected function patient(array $attributes = []): User
    {
        return User::factory()->patient()->create($attributes);
    }

    protected function scheduler(array $attributes = []): User
    {
        return User::factory()->scheduler()->create($attributes);
    }

    protected function admin(array $attributes = []): User
    {
        return User::factory()->admin()->create($attributes);
    }

    /** A service open every day 08:00–17:00 with 30-minute slots. */
    protected function service(int $capacity = 1, array $attributes = []): Service
    {
        return Service::factory()->capacity($capacity)->openDaily()->create($attributes);
    }

    protected function at(string $dateTime): CarbonImmutable
    {
        return CarbonImmutable::parse($dateTime);
    }

    protected function setRules(array $values): void
    {
        app(BookingRules::class)->update($values);
    }
}
