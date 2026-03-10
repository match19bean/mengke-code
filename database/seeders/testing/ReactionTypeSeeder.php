<?php

namespace Database\Seeders\testing;

use Cog\Laravel\Love\ReactionType\Models\ReactionType;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;

class ReactionTypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Check if default reaction types (Like, Dislike) exist
        if (! ReactionType::where('name', 'Like')->exists() || ! ReactionType::where('name', 'Dislike')->exists()) {
            // Add default reaction types
            Artisan::call('love:reaction-type-add --default');
        }

        // Add custom reaction type "Bookmark" if it doesn't exist
        // 避免在並行測試時刪除後重建，這會導致 ID 不一致
        if (! ReactionType::where('name', 'Bookmark')->exists()) {
            Artisan::call('love:reaction-type-add', [
                '--name' => 'Bookmark',
                '--mass' => 3,
            ]);
        }
    }
}
