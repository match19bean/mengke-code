<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        DB::table('courses')
            ->whereNotNull('goal')
            ->orderBy('id')
            ->chunkById(200, function ($courses): void {
                foreach ($courses as $course) {
                    $currentGoal = $course->goal;

                    if (! is_string($currentGoal) || trim($currentGoal) === '') {
                        continue;
                    }

                    json_decode($currentGoal, true);

                    if (json_last_error() === JSON_ERROR_NONE) {
                        continue;
                    }

                    DB::table('courses')
                        ->where('id', $course->id)
                        ->update([
                            'goal' => json_encode(['content' => $currentGoal], JSON_UNESCAPED_UNICODE),
                        ]);
                }
            });

        Schema::table('courses', function (Blueprint $table): void {
            $table->json('goal')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('courses', function (Blueprint $table): void {
            $table->text('goal')->nullable()->change();
        });

        DB::table('courses')
            ->whereNotNull('goal')
            ->orderBy('id')
            ->chunkById(200, function ($courses): void {
                foreach ($courses as $course) {
                    $currentGoal = $course->goal;

                    if (! is_string($currentGoal) || trim($currentGoal) === '') {
                        continue;
                    }

                    $decodedGoal = json_decode($currentGoal, true);

                    if (! is_array($decodedGoal) || ! array_key_exists('content', $decodedGoal)) {
                        continue;
                    }

                    DB::table('courses')
                        ->where('id', $course->id)
                        ->update([
                            'goal' => (string) $decodedGoal['content'],
                        ]);
                }
            });
    }
};
