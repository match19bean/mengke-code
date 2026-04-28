<?php

namespace App\Models;

use App\Traits\HasUlid;
use Database\Factories\CourseBundleFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @use HasFactory<CourseBundleFactory>
 */
class CourseBundle extends Model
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
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsToMany<Course, CourseBundle>
     */
    public function courses(): BelongsToMany
    {
        return $this->belongsToMany(Course::class, 'course_bundle_course')
            ->withPivot(['sort_order'])
            ->withTimestamps();
    }
}
