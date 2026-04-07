<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\UserTeacher;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UserTeacher>
 */
class UserTeacherFactory extends Factory
{
    protected $model = UserTeacher::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'display_name' => fake()->name(),
            'bio' => fake()->paragraph(),
            'expertise_tags' => [
                fake()->randomElement(['聽力', '口說', '閱讀', '寫作']),
            ],
            'active' => true,
            'created_by' => 1,
        ];
    }
}
