<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('user_student_teacher_bindings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_student_id')->constrained('user_student')->cascadeOnDelete();
            $table->foreignId('user_teacher_id')->constrained('user_teacher')->cascadeOnDelete();
            $table->string('role', 50);
            $table->timestamps();

            $table->unique(['user_student_id', 'role']);
            $table->unique(['user_student_id', 'user_teacher_id', 'role'], 'user_student_teacher_role_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_student_teacher_bindings');
    }
};
