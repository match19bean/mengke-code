<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::table('user_student', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('advisor_teacher_id');
        });
    }

    public function down(): void
    {
        Schema::table('user_student', function (Blueprint $table): void {
            $table->foreignId('advisor_teacher_id')->nullable()->constrained('user_teacher')->nullOnDelete();
        });
    }
};
