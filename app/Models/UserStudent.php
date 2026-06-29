<?php

namespace App\Models;

use App\Enums\CourseDifficultyEnum;
use App\Enums\CourseLanguageEnum;
use App\Enums\StudentGenderEnum;
use App\Traits\HasUlid;
use Database\Factories\UserStudentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @use HasFactory<UserStudentFactory>
 */
class UserStudent extends Model
{
    use HasFactory;
    use HasUlid;
    use SoftDeletes;

    protected $table = 'user_student';

    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'birthday'        => 'date',
            'active'          => 'boolean',
            'gender'          => StudentGenderEnum::class,
            'target_language' => CourseLanguageEnum::class,
            'current_level'   => CourseDifficultyEnum::class,
            'goal_level'      => CourseDifficultyEnum::class,
        ];
    }

    /**
     * @return BelongsTo<User, UserStudent>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsToMany<Course, UserStudent>
     */
    public function courses(): BelongsToMany
    {
        return $this->belongsToMany(Course::class, 'course_user_student')
            ->withPivot(['status', 'enrolled_at', 'ended_at', 'notes'])
            ->withTimestamps();
    }

    /**
     * @return HasMany<UserStudentTeacherBinding, UserStudent>
     */
    public function teacherBindings(): HasMany
    {
        return $this->hasMany(UserStudentTeacherBinding::class, 'user_student_id');
    }
}
