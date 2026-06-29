<?php

namespace Database\Factories;

use App\Enums\CourseDifficultyEnum;
use App\Enums\CourseLanguageEnum;
use App\Enums\StudentGenderEnum;
use App\Models\User;
use App\Models\UserStudent;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UserStudent>
 */
class UserStudentFactory extends Factory
{
    protected $model = UserStudent::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id'           => User::factory(),
            'student_no'        => fake()->unique()->numerify('20########'),
            'display_name'      => fake()->name(),
            'gender'            => fake()->randomElement(StudentGenderEnum::values()),
            'birthday'          => fake()->date(),
            'city'              => fake()->city(),
            'district'          => fake()->citySuffix(),
            'address'           => fake()->address(),
            'phone'             => fake()->phoneNumber(),
            'occupation'        => fake()->jobTitle(),
            'highest_education' => fake()->randomElement(['高中', '大學', '碩士', '博士']),
            'school_name'       => fake()->company(),
            'major'             => fake()->word(),
            'target_language'   => fake()->randomElement(CourseLanguageEnum::values()),
            'current_level'     => fake()->randomElement(CourseDifficultyEnum::values()),
            'goal_level'        => fake()->randomElement(CourseDifficultyEnum::values()),
            'notes'             => fake()->paragraph(),
            'active'            => true,
            'created_by'        => 1,
        ];
    }
}
