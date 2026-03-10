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
        Schema::create('ratings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->comment('使用者ID');
            $table->morphs('rateable'); // 多態關聯字段，包含 rateable_type 和 rateable_id
            $table->integer('score')->unsigned()->comment('評分（1-5 星）');
            $table->text('title')->nullable()->comment('評論標題');
            $table->text('comment')->nullable()->comment('評論內容');
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['user_id', 'rateable_type', 'rateable_id'], 'user_rateable_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ratings');
    }
};
