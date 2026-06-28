<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('sms_send', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('system_id')->comment('來源系統 ID');
            $table->string('system_name')->comment('來源系統名稱');
            $table->string('sms_id')->nullable()->comment('簡訊批次識別代碼（廠商 API 回傳）');
            $table->string('phone')->comment('台灣手機號碼（09XXXXXXXX）');
            $table->string('subject')->comment('簡訊主旨');
            $table->text('content')->comment('簡訊內容');
            $table->text('request_json')->nullable()->comment('送出 API Json 內容');
            $table->text('response_json')->nullable()->comment('回傳 API Json 內容');
            $table->integer('cost')->default(0)->comment('簡訊使用點數（廠商 API 回傳）');
            $table->string('status', 20)->nullable()->comment('簡訊發送狀態（代碼詳見 API 文件）');
            $table->integer('get_delivery_status')->default(0)->comment('排程 SMS 發送狀態查詢（0：尚未查詢過, 1：已查詢, 2：已查詢失敗狀態）');
            $table->dateTime('send_time')->nullable()->comment('發送時間');
            $table->timestamps();
            $table->softDeletes();

            // 新增索引
            $table->index('id');
            $table->index('system_id');
            $table->index('sms_id');
            $table->index('phone');
            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sms_send');
    }
};
