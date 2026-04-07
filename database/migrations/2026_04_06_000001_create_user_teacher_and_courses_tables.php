<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('user_teacher', function (Blueprint $table) {
            $table->id();
            $table->ulid();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('display_name');
            $table->text('bio')->nullable();
            $table->json('expertise_tags')->nullable();
            $table->boolean('active')->default(true);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('courses', function (Blueprint $table) {
            $table->id();
            $table->ulid();
            $table->foreignId('user_teacher_id')->nullable()->constrained('user_teacher')->nullOnDelete();
            $table->string('title');
            $table->string('subtitle')->nullable();
            $table->string('meeting_url')->nullable();
            $table->string('cover_image')->nullable();
            $table->string('language', 50)->nullable();
            $table->string('category', 100)->nullable();
            $table->string('difficulty', 50)->nullable();
            $table->json('primary_tags')->nullable();
            $table->json('schedule_days')->nullable();
            $table->string('schedule_text')->nullable();
            $table->unsignedInteger('max_students')->nullable();
            $table->boolean('is_limited_time')->default(false);
            $table->timestamp('limited_until')->nullable();
            $table->boolean('allow_repeat_enrollment')->default(false);
            $table->unsignedTinyInteger('repeat_enrollment_limit')->nullable();
            $table->boolean('requires_homework_review')->default(false);
            $table->text('goal')->nullable();
            $table->json('outline')->nullable();
            $table->string('status', 30)->default('draft');
            $table->timestamp('published_at')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('user_student', function (Blueprint $table) {
            $table->id();
            $table->ulid();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('student_no')->nullable()->unique();
            $table->string('display_name');
            $table->string('gender', 20)->default('unset');
            $table->date('birthday')->nullable();
            $table->string('city')->nullable();
            $table->string('district')->nullable();
            $table->string('address')->nullable();
            $table->string('phone')->nullable();
            $table->string('occupation')->nullable();
            $table->string('highest_education')->nullable();
            $table->string('school_name')->nullable();
            $table->string('major')->nullable();
            $table->string('target_language', 50)->nullable();
            $table->string('current_level', 50)->nullable();
            $table->string('goal_level', 50)->nullable();
            $table->foreignId('advisor_teacher_id')->nullable()->constrained('user_teacher')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->boolean('active')->default(true);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('course_user_student', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_student_id')->constrained('user_student')->cascadeOnDelete();
            $table->string('status', 30)->default('active');
            $table->timestamp('enrolled_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['course_id', 'user_student_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('course_user_student');
        Schema::dropIfExists('user_student');
        Schema::dropIfExists('courses');
        Schema::dropIfExists('user_teacher');
    }
};
