<?php

namespace Database\Seeders\testing;

use App\Enums\CourseStatusEnum;
use App\Models\Course;
use App\Models\UserStudent;
use App\Models\UserTeacher;
use Illuminate\Database\Seeder;

class FilamentResourceSeeder extends Seeder
{
    public function run(): void
    {
        $teachers = UserTeacher::factory()->count(8)->create();
        $students = UserStudent::factory()->count(30)->create();

        Course::factory()
            ->count(12)
            ->create()
            ->each(function (Course $course) use ($teachers, $students): void {
                $course->user_teacher_id = $teachers->random()->id;
                $course->status = fake()->randomElement(CourseStatusEnum::values());
                $course->save();

                $studentIds = $students
                    ->shuffle()
                    ->take(fake()->numberBetween(3, 12))
                    ->pluck('id')
                    ->all();

                $course->students()->sync($studentIds);
            });
    }
}
