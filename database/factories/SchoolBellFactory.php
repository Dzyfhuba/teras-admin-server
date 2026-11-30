<?php

namespace Database\Factories;

use App\Models\SchoolBell;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SchoolBell>
 */
class SchoolBellFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->randomElement(['Bel Masuk','Bel Istirahat','Bel Pulang']),
            'day' => fake()->randomElement(['senin','selasa','rabu','kamis','jumat','sabtu']),
            'time' => fake()->time('H:i'),
            'duration_seconds' => fake()->numberBetween (0,30),
            'schedule_type' => fake()->randomElement(['masuk','istirahat','pulang']),
            'is_active' => true,

        ];
    }
}
