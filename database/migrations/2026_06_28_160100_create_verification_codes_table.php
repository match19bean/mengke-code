<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('verification_codes', function (Blueprint $table) {
            $table->id();
            $table->string('type')->comment('驗證管道：sms / email');
            $table->string('identifier')->comment('手機號或 email（依 type）');
            $table->string('code', 6)->comment('6 位數字驗證碼');
            $table->timestamp('expires_at')->comment('過期時間');
            $table->timestamp('verified_at')->nullable()->comment('驗證成功時間');
            $table->unsignedTinyInteger('attempts')->default(0)->comment('錯誤嘗試次數');
            $table->timestamps();

            $table->index(['type', 'identifier']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('verification_codes');
    }
};
