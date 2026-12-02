<?php

namespace Database\Factories;

use App\Models\Booking;
use App\Models\Field;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Booking>
 */
class BookingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'field_id' => Field::factory(),
            'booking_date' => now()->addDays(fake()->numberBetween(1, 30))->toDateString(),
            'start_hour' => fake()->numberBetween(8, 20),
            'duration_hours' => fake()->numberBetween(1, 2),
            'total_price' => 100000,
            'status' => Booking::STATUS_CONFIRMED,
        ];
    }

    public function cancelled(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => Booking::STATUS_CANCELLED,
        ]);
    }
}
