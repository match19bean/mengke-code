<?php

namespace App\Filament\Resources\Users\Pages;

use Filament\Actions\CreateAction;
use App\Models\User;
use RuntimeException;
use Filament\Schemas\Components\Tabs\Tab;
use App\Enums\ActiveEnum;
use App\Filament\Resources\Users\UserResource;
use App\Models\Role;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListUsers extends ListRecords
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }

    public function getTabs(): array
    {
        $authUser = auth()->user();

        if (! $authUser instanceof User) {
            throw new RuntimeException('Authenticated user instance required.');
        }

        $models = static::getResource()::getEloquentQuery();
        $currentUserRoleId = (int) optional($authUser->roles->first())->id;
        $tabs = [];

        if ($currentUserRoleId === 1) {
            $tabs = [
                'all' => Tab::make(trans('global.all') . trans('global.active'))
                    ->badge($models->count()),
            ];
        }

        $roles = Role::withCount([
            'users' => function (Builder $query) use ($authUser) {
                if (! $authUser->is_platform_staff) {
                    $query->where('company_id', $authUser->company_id);
                }
                $query->where('active', ActiveEnum::TRUE)
                    ->whereNull('deleted_at');
            }])
            ->where('id', '>=', $currentUserRoleId)
            ->orderBy('id', 'desc')->get();

        foreach ($roles as $role) {
            $tabs[$role->id] = Tab::make($role->name)
                ->badge($role->users_count)
                ->modifyQueryUsing(function (Builder $query) use ($role) {
                    return $query
                        ->whereHas('roles', function (Builder $query) use ($role) {
                            $query->where('name', $role->name);
                        });
                });
        }
        return $tabs;
    }
}
