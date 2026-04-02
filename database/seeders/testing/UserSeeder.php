<?php

namespace Database\Seeders\testing;

use App\Enums\RolesEnum;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class UserSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Schema::disableForeignKeyConstraints();
        User::query()->truncate();
        DB::table('model_has_roles')->truncate();
        Schema::enableForeignKeyConstraints();

        $user = User::query()
            ->create(
                [
                    'ulid'              => (string) Str::ulid(),
                    'name'              => 'admin',
                    'email'             => 'admin@cuteclass.test',
                    'password'          => bcrypt('1qazXSW@'),
                    'email_verified_at' => now(),
                    'company_id'        => 1,
                    'created_by'        => 0,
                ]
            );
        $user->assignRole(RolesEnum::SUPER_ADMIN);
        // 手動觸發 Love Reacter 註冊
        $user->registerAsLoveReacter();

        //網站類型公司主管
        $user = User::query()
            ->create(
                [
                    'ulid'              => (string) Str::ulid(),
                    'name'              => 'manager',
                    'email'             => 'manager@test.test',
                    'password'          => bcrypt('1qazXSW@'),
                    'email_verified_at' => now(),
                    'company_id'        => 2,
                    'created_by'        => 1,
                ]
            );
        $user->assignRole(RolesEnum::ADMIN);
        // 手動觸發 Love Reacter 註冊
        $user->registerAsLoveReacter();

        //網站類型公司編輯
        $user = User::query()
            ->create(
                [
                    'ulid'              => (string) Str::ulid(),
                    'name'              => 'editor',
                    'email'             => 'editor@test.test',
                    'password'          => bcrypt('1qazXSW@'),
                    'email_verified_at' => now(),
                    'company_id'        => 2,
                    'created_by'        => 1,
                ]
            );
        $user->assignRole(RolesEnum::EDITOR);
        // 手動觸發 Love Reacter 註冊
        $user->registerAsLoveReacter();


        //平台主管
        $user = User::query()
            ->create(
                [
                    'ulid'              => (string) Str::ulid(),
                    'name'              => 'manager',
                    'email'             => 'manager@platform.test',
                    'password'          => bcrypt('1qazXSW@'),
                    'email_verified_at' => now(),
                    'company_id'        => 4,
                    'created_by'        => 1,
                ]
            );
        $user->assignRole(RolesEnum::ADMIN);
        // 手動觸發 Love Reacter 註冊
        $user->registerAsLoveReacter();
        //平台編輯
        $user = User::query()
            ->create(
                [
                    'ulid'              => (string) Str::ulid(),
                    'name'              => 'editor',
                    'email'             => 'editor@platform.test',
                    'password'          => bcrypt('1qazXSW@'),
                    'email_verified_at' => now(),
                    'company_id'        => 4,
                    'created_by'        => 1,
                ]
            );
        $user->assignRole(RolesEnum::EDITOR);
        // 手動觸發 Love Reacter 註冊
        $user->registerAsLoveReacter();
        //平台會員
        $user = User::query()
            ->create(
                [
                    'ulid'              => (string) Str::ulid(),
                    'name'              => 'member',
                    'email'             => 'member@platform.test',
                    'password'          => bcrypt('1qazXSW@'),
                    'email_verified_at' => now(),
                    'company_id'        => 4,
                    'created_by'        => 1,
                ]
            );
        $user->assignRole(RolesEnum::MEMBER);
        // 手動觸發 Love Reacter 註冊
        $user->registerAsLoveReacter();

        //出版社主管
        $user = User::query()
            ->create(
                [
                    'ulid'              => (string) Str::ulid(),
                    'name'              => 'manager',
                    'email'             => 'manager@cptw.test',
                    'password'          => bcrypt('1qazXSW@'),
                    'email_verified_at' => now(),
                    'company_id'        => 5,
                    'created_by'        => 1,
                ]
            );
        $user->assignRole(RolesEnum::ADMIN);
        // 手動觸發 Love Reacter 註冊
        $user->registerAsLoveReacter();
        //平台編輯
        $user = User::query()
            ->create(
                [
                    'ulid'              => (string) Str::ulid(),
                    'name'              => 'editor',
                    'email'             => 'editor@cptw.test',
                    'password'          => bcrypt('1qazXSW@'),
                    'email_verified_at' => now(),
                    'company_id'        => 5,
                    'created_by'        => 1,
                ]
            );
        $user->assignRole(RolesEnum::EDITOR);
        // 手動觸發 Love Reacter 註冊
        $user->registerAsLoveReacter();
    }
}
