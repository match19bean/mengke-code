<?php

namespace Database\Factories;

use App\Enums\CourseCategoryEnum;
use App\Enums\CourseDifficultyEnum;
use App\Enums\CourseLanguageEnum;
use App\Enums\CoursePrimaryTagEnum;
use App\Enums\CourseScheduleDayEnum;
use App\Enums\CourseStatusEnum;
use App\Enums\CourseTypeEnum;
use App\Models\Course;
use App\Models\UserTeacher;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Course>
 */
class CourseFactory extends Factory
{
    protected $model = Course::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_teacher_id' => UserTeacher::factory(),
            'type'            => CourseTypeEnum::FlippedLearning->value,
            'title'           => fake()->sentence(3),
            'subtitle'        => fake()->sentence(6),
            'meeting_url'     => fake()->url(),
            'language'        => fake()->randomElement(CourseLanguageEnum::values()),
            'category'        => fake()->randomElement(CourseCategoryEnum::values()),
            'difficulty'      => fake()->randomElement(CourseDifficultyEnum::values()),
            'primary_tags'    => [
                fake()->randomElement(CoursePrimaryTagEnum::values()),
                fake()->randomElement(CoursePrimaryTagEnum::values()),
            ],
            'schedule_days'            => [fake()->randomElement(CourseScheduleDayEnum::values())],
            'schedule_text'            => '每週三 20:00 - 21:30',
            'max_students'             => fake()->numberBetween(5, 30),
            'is_limited_time'          => false,
            'allow_repeat_enrollment'  => false,
            'requires_homework_review' => false,
            'goal'                     => [
                'content' => fake()->paragraph(),
            ],
            'outline' => [
                [
                    'chapter_title' => fake()->sentence(2),
                    'units'         => [
                        [
                            'title'     => fake()->sentence(3),
                            'video_url' => fake()->url(),
                            'is_free'   => fake()->boolean(),
                        ],
                    ],
                ],
            ],
            'status'     => CourseStatusEnum::Draft->value,
            'created_by' => 1,
        ];
    }
}
