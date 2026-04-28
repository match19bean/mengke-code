<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Model;

class CourseChapter extends Model
{
    protected $guarded = [];

    /**
     * @return BelongsTo<Course, CourseChapter>
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /**
     * @return HasMany<CourseUnit, CourseChapter>
     */
    public function units(): HasMany
    {
        return $this->hasMany(CourseUnit::class)->orderBy('sort_order')->orderBy('id');
    }
}
