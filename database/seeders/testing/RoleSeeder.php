<?php

namespace Database\Seeders\testing;

use App\Enums\RolesEnum;
use App\Models\Role;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;

class RoleSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Run the database seeds.
     * php artisan db:seed --class=Database\\Seeders\\testing\\RoleSeeder
     */
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        $roles = [];
        foreach (RolesEnum::values() as $value) {
            $roles[] = ['name' => $value, 'guard_name' => 'web'];
        }
        Schema::disableForeignKeyConstraints();
        Role::query()->truncate();
        DB::table('role_has_permissions')->truncate();
        Schema::enableForeignKeyConstraints();

        Role::query()->upsert($roles, ['name', 'guard_name']);

        $role = Role::query()->where('name', RolesEnum::SUPER_ADMIN->value)->first();
        $role->givePermissionTo(Permission::all());
        $role->users()->update(['company_id' => 4]);

        $role = Role::query()->where('name', RolesEnum::ADMIN->value)->first();
        $role->givePermissionTo(
            Permission::query()
                //ADMIN 不包含權限
                ->where('name', 'not like', '%Company')
                ->where('name', 'not like', '%Permission')
                ->where('name', 'not like', '%Role')
                ->where('name', 'not like', '%NewsCategory')
                ->where('name', 'not like', '%InvoiceDonation')
                ->where('name', 'not like', 'ForceDelete%')
                ->where('name', 'not like', 'Delete%')
                ->where('name', 'not like', 'Restore%')
                ->get()
        );
        //增加 ADMIN 額外權限
        $role->givePermissionTo(
            Permission::query()
                //刪除
                ->where('name', 'like', 'Delete:ProductContributor')
                ->orWhere('name', 'like', 'DeleteAny:ProductContributor')
                ->orWhere('name', 'like', 'Restore:ProductContributor')
                ->orWhere('name', 'like', 'RestoreAny:ProductContributor')
                //檔案管理
                ->orWhere('name', 'like', 'Page:FileManager')
                ->get()
        );
        //Manager 移除特定權限
        //	    $role->revokePermissionTo(
        //		    Permission::query()
        //			    ->where('name', 'like', 'ViewAny:Folder')
        //			    ->get()
        //	    );
        $role = Role::query()->where('name', RolesEnum::EDITOR->value)->first();
        $role->givePermissionTo(
            Permission::query()
                //與 Admin 相同
                ->where('name', 'not like', '%Company')
                ->where('name', 'not like', '%Permission')
                ->where('name', 'not like', '%Role')
                ->where('name', 'not like', '%NewsCategory')
                ->where('name', 'not like', '%InvoiceDonation')
                ->where('name', 'not like', 'ForceDelete%')
                ->where('name', 'not like', 'Delete%')
                ->where('name', 'not like', 'Restore%')
                //Editor 不包含權限
                ->where('name', 'not like', '%Category')
                ->where('name', 'not like', '%User')
                //不包含影響售價或訂單金額
                ->where('name', 'not like', '%Coupon')
                ->where('name', 'not like', '%Event')
                ->get()
        );

        //Editor 移除特定權限
        //	    $role->revokePermissionTo(
        //		    Permission::query()
        //			    //Editor 移除特定權限
        //			    ->where('name', 'like', 'ViewAny:Folder')
        //			    ->get()
        //	    );

        $role = Role::query()->where('name', RolesEnum::MEMBER->value)->first();

        $role->givePermissionTo(
            Permission::query()
                ->where(function ($query) {
                    $query->where('name', 'Create:FilamentComment')
                        ->orWhere('name', 'like', '%Post');
                })
                ->where('name', 'not like', 'ForceDelete%')
                ->where('name', 'not like', 'Delete%')
                ->where('name', 'not like', 'Restore%')
                ->get()
        );
    }
}
