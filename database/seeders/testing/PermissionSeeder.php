<?php

namespace Database\Seeders\testing;

use App\Models\Permission;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class PermissionSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        Schema::disableForeignKeyConstraints();
        Permission::query()->truncate();
        Schema::enableForeignKeyConstraints();

        $actions = [
            'View',
            'ViewAny',
            'Create',
            'Update',
            'Replicate',
            'Reorder',
            'Delete',
            'DeleteAny',
            'Restore',
            'RestoreAny',
            'ForceDelete',
            'ForceDeleteAny',
        ];
        //        $models = [
        //            'Ad',
        //            'AudioBook', //有聲書
        //            'Campaign',
        //            'Coupon',
        //            'Course',
        //            'Author',
        //            'Category',
        //            'Celebrities',
        //            'Company',
        //            'CourseCategory',
        //            'Event',
        //            'FilamentComment',
        //            'Folder', //影片管理
        //            'Installment',
        //            'InvoiceDonation',
        //            'News',
        //            'NewsCategory',
        //            'NewsEmployee', //團隊成員
        //            'NewsLatest', //最新消息
        //            'Order',
        //            'OrderDetail',
        //            'Post',
        //            'PostsCategory',
        //            'Product',
        //            'ProductContributor',
        //            'ProductDetail',
        //            'Report',
        //            'Role',
        //            'Serial',
        //            'SerialCategory',
        //            'SerialChapter',
        //            'SerialUnits', //章節內容
        //            'Teacher',
        //            'User',
        //            'Video',
        //            'Visit',
        //        ];
        $models = $this->resolveModels($actions);

        if ($models === []) {
            $this->command?->warn('No permission models found from policies.');
        }

        $permissionNames = [];
        foreach ($models as $model) {
            foreach ($actions as $action) {
                $permissionNames[] = $action . ':' . $model;
            }
        }
        $permissionNames = array_merge($permissionNames, $this->customPermissions());
        $permissionNames = array_values(array_unique($permissionNames));

        $permissions = array_map(function (string $name) {
            return [
                'name'       => $name,
                'guard_name' => 'web',
            ];
        }, $permissionNames);
        Permission::query()->upsert($permissions, ['name', 'guard_name']);
    }

    private function resolveModels(array $actions): array
    {
        $models = [];
        $sortedActions = $actions;
        usort($sortedActions, fn (string $a, string $b) => strlen($b) <=> strlen($a));
        $policyFiles = File::glob(app_path('Policies/*.php')) ?: [];

        foreach ($policyFiles as $path) {
            $contents = File::get($path);
            preg_match_all('/->can\\([\'"]([^\'"]+)[\'"]\\)/', $contents, $matches);

            foreach ($matches[1] ?? [] as $permissionName) {
                foreach ($sortedActions as $action) {
                    if (! str_starts_with($permissionName, $action . ':')) {
                        continue;
                    }

                    $models[] = Str::after($permissionName, $action . ':');
                    break;
                }
            }
        }

        $models = array_values(array_unique($models));
        sort($models);

        return $models;
    }

    /**
     * 新增非 policy 派生的自訂權限（方便未來擴充）
     */
    private function customPermissions(): array
    {
        return [
            // 'approve_book::contract',
        ];
    }
}
