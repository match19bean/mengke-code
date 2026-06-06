<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    /**
     * 移除 courses 表的 meeting_url 欄位。
     *
     * 會議連結改由獨立的 course_meetings 表持有（一門課對多場會議），
     * courses 不再直接保存單一上課連結，故將此欄位刪除。
     */
    public function up(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->dropColumn('meeting_url');
        });
    }

    /**
     * 回滾：還原 courses 表的 meeting_url 欄位。
     */
    public function down(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            // 還原為可為空字串欄位，並維持原本位於 subtitle 之後的位置
            $table->string('meeting_url')->nullable()->after('subtitle');
        });
    }
};
