<?php

namespace App\Models;

use App\Enums\CourseCategoryEnum;
use App\Enums\CourseDifficultyEnum;
use App\Enums\CourseLanguageEnum;
use App\Enums\CourseStatusEnum;
use App\Enums\CourseTypeEnum;
use App\Traits\HasUlid;
use Database\Factories\CourseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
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
            'primary_tags'             => 'array',
            'schedule_days'            => 'array',
            'goal'                     => 'array',
            'outline'                  => 'array',
            'is_limited_time'          => 'boolean',
            'allow_repeat_enrollment'  => 'boolean',
            'requires_homework_review' => 'boolean',
            'limited_until'            => 'datetime',
            'published_at'             => 'datetime',
            'language'                 => CourseLanguageEnum::class,
            'category'                 => CourseCategoryEnum::class,
            'difficulty'               => CourseDifficultyEnum::class,
            'status'                   => CourseStatusEnum::class,
            'type'                     => CourseTypeEnum::class,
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

    /**
     * 課程的所有上課會議場次（一門課對多場會議）。
     *
     * @return HasMany<CourseMeeting, Course>
     */
    public function meetings(): HasMany
    {
        // 外鍵 course_id 由 Eloquent 依慣例自動推導
        return $this->hasMany(CourseMeeting::class);
    }

    /**
     * @return BelongsToMany<CourseBundle, Course>
     */
    public function bundles(): BelongsToMany
    {
        return $this->belongsToMany(CourseBundle::class, 'course_bundle_course')
            ->withPivot(['sort_order'])
            ->withTimestamps();
    }

    /**
     * @return HasMany<CourseChapter, Course>
     */
    public function chapters(): HasMany
    {
        return $this->hasMany(CourseChapter::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * @return HasMany<CourseUnit, Course>
     */
    public function units(): HasMany
    {
        return $this->hasMany(CourseUnit::class)->orderBy('sort_order')->orderBy('id');
    }
}
