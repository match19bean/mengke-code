<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    /**
     * 建立 course_meetings 表。
     *
     * 一門課程（course）對多場上課會議（course_meeting），
     * 每一場會議獨立持有上課時間與 Zoom 連結資訊。
     */
    public function up(): void
    {
        Schema::create('course_meetings', function (Blueprint $table) {
            $table->id();
            // HasUlid 會自動填入，提供對外可公開的識別碼
            $table->ulid();
            // 所屬課程；課程刪除時連帶刪除其所有會議
            $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
            // 會議標題；留空時由 Service 沿用課程名稱
            $table->string('title')->nullable();
            // 這一場上課的開始時間
            $table->dateTime('start_at');
            // 這一場上課的結束時間
            $table->dateTime('end_at');
            // Zoom 會議 ID，用於後續更新／刪除／取得 start_url；建立失敗時為 null
            $table->string('zoom_meeting_id')->nullable();
            // 學生用的永久 join_url；Zoom 建立失敗時為 null
            $table->string('join_url')->nullable();
            // 會議狀態：scheduled / started / ended / cancelled
            $table->string('status', 30)->default('scheduled');
            // 稽核欄位：建立者／更新者
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            // 依課程與開始時間查詢列表時最常用，建立複合索引避免全表掃描
            $table->index(['course_id', 'start_at']);
        });
    }

    /**
     * 回滾：移除 course_meetings 表。
     */
    public function down(): void
    {
        Schema::dropIfExists('course_meetings');
    }
};
