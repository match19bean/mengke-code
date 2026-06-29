<?php

namespace App\Models;

use App\Enums\StudentTeacherRoleEnum;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserStudentTeacherBinding extends Model
{
    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'role' => StudentTeacherRoleEnum::class,
        ];
    }

    /**
     * @return BelongsTo<UserStudent, UserStudentTeacherBinding>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(UserStudent::class, 'user_student_id');
    }

    /**
     * @return BelongsTo<UserTeacher, UserStudentTeacherBinding>
     */
    public function teacher(): BelongsTo
    {
        return $this->belongsTo(UserTeacher::class, 'user_teacher_id');
    }
}
