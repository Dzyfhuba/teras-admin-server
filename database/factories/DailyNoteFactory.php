<?php

namespace Database\Factories;

use App\Models\DailyNote;
use App\Models\Employee;
use App\Models\Section;
use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DailyNote>
 */
class DailyNoteFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'student_id' => Student::factory(),
            'section_id' => Section::factory(),
            'employee_id' => Employee::factory(),
            'academic_year_id' => fn (array $attributes): int => Section::query()
                ->findOrFail($attributes['section_id'])
                ->academic_year_id,
            'date' => fake()->date(),
            'title' => fake()->sentence(4),
            'content' => fake()->paragraph(),
            'category' => fake()->randomElement(['akademik', 'perilaku', 'kesehatan']),
            'status' => fake()->randomElement(['draft', 'published']),
        ];
    }
}
