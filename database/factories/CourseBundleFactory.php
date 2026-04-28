<?php

namespace Database\Factories;

use App\Models\CourseBundle;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CourseBundle>
 */
class CourseBundleFactory extends Factory
{
    protected $model = CourseBundle::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title'       => fake()->unique()->sentence(3),
            'description' => fake()->paragraph(),
            'is_active'   => true,
            'created_by'  => 1,
        ];
    }
}
