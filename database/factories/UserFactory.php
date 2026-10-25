<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => '07'.fake()->numerify('########'),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'is_active' => true,
            'remember_token' => Str::random(10),
        ];
    }

    public function unverified(): static
    {
        return $this->state(fn () => ['email_verified_at' => null]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }

    public function patient(): static
    {
        return $this->afterCreating(function (User $user) {
            $user->assignRole(User::ROLE_PATIENT);
            $user->patientProfile()->create([
                'date_of_birth' => fake()->dateTimeBetween('-80 years', '-18 years')->format('Y-m-d'),
            ]);
        });
    }

    public function scheduler(): static
    {
        return $this->afterCreating(fn (User $user) => $user->assignRole(User::ROLE_SCHEDULER));
    }

    public function admin(): static
    {
        return $this->afterCreating(fn (User $user) => $user->assignRole(User::ROLE_ADMIN));
    }
}
