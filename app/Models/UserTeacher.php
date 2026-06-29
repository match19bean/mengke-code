<?php

namespace App\Models;

use App\Traits\HasUlid;
use Database\Factories\UserTeacherFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @use HasFactory<UserTeacherFactory>
 */
class UserTeacher extends Model
{
    use HasFactory;
    use HasUlid;
    use SoftDeletes;

    protected $table = 'user_teacher';

    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'expertise_tags' => 'array',
            'active'         => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<User, UserTeacher>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<Course, UserTeacher>
     */
    public function courses(): HasMany
    {
        return $this->hasMany(Course::class);
    }

    /**
     * @return HasMany<UserStudentTeacherBinding, UserTeacher>
     */
    public function studentBindings(): HasMany
    {
        return $this->hasMany(UserStudentTeacherBinding::class, 'user_teacher_id');
    }
}
