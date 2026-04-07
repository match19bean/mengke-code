<?php

namespace App\Models;

use App\Enums\CourseCategoryEnum;
use App\Enums\CourseDifficultyEnum;
use App\Enums\CourseLanguageEnum;
use App\Enums\CourseStatusEnum;
use App\Traits\HasUlid;
use Database\Factories\CourseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @use HasFactory<CourseFactory>
 */
class Course extends Model
{
    use HasFactory;
    use HasUlid;
    use SoftDeletes;

    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'primary_tags' => 'array',
            'schedule_days' => 'array',
            'outline' => 'array',
            'is_limited_time' => 'boolean',
            'allow_repeat_enrollment' => 'boolean',
            'requires_homework_review' => 'boolean',
            'limited_until' => 'datetime',
            'published_at' => 'datetime',
            'language' => CourseLanguageEnum::class,
            'category' => CourseCategoryEnum::class,
            'difficulty' => CourseDifficultyEnum::class,
            'status' => CourseStatusEnum::class,
        ];
    }

    /**
     * @return BelongsTo<UserTeacher, Course>
     */
    public function teacher(): BelongsTo
    {
        return $this->belongsTo(UserTeacher::class, 'user_teacher_id');
    }

    /**
     * @return BelongsToMany<UserStudent, Course>
     */
    public function students(): BelongsToMany
    {
        return $this->belongsToMany(UserStudent::class, 'course_user_student')
            ->withPivot(['status', 'enrolled_at', 'ended_at', 'notes'])
            ->withTimestamps();
    }
}
