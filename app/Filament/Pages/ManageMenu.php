<?php

namespace App\Filament\Pages;

use App\Settings\MenuSettings;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;

class ManageMenu extends SettingsPage
{
    protected static string | \BackedEnum | null $navigationIcon = 'ri-menu-fold-2-fill';

    protected static string | \UnitEnum | null $navigationGroup = '全站管理';

    protected static string $settings = MenuSettings::class;

    protected static ?string $title = '目錄設定';

    protected static ?int $navigationSort = 5;

    public static function canAccess(): bool
    {
        $user = auth()->user();

        if ($user === null) {
            return false;
        }

        return $user->is_super_admin || $user->is_platform_admin;
    }

    public static function shouldRegisterNavigation(): bool
    {
        return static::canAccess();
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('Tabs')
                    ->tabs([
                        Tab::make('主目錄')
                            ->schema([
                                Repeater::make('main_menu')
                                    ->label(trans('cruds.settings.menu.label'))
                                    ->schema([
                                        TextInput::make('title')
                                            ->label(trans('cruds.settings.menu.title'))
                                            ->required(),
                                        TextInput::make('slug')
                                            ->label(trans('cruds.settings.menu.slug'))
                                            ->required(),
                                        Toggle::make('active')
                                            ->label(trans('global.active'))
                                            ->required()
                                            ->default(true)
                                            ->inline(false),
                                    ])
                                    ->columns(3)
                                    ->columnSpanFull()
                                    ->orderColumn('sort'),
                            ]),
                        Tab::make('市集目錄')
                            ->schema([
                                Repeater::make('shop_menu')
                                    ->label(trans('cruds.settings.menu.label'))
                                    ->schema([
                                        TextInput::make('title')
                                            ->label(trans('cruds.settings.menu.title'))
                                            ->required(),
                                        TextInput::make('slug')
                                            ->label(trans('cruds.settings.menu.slug'))
                                            ->required(),
                                        Toggle::make('active')
                                            ->label(trans('global.active'))
                                            ->required()
                                            ->default(true)
                                            ->inline(false),
                                    ])
                                    ->columns(3)
                                    ->columnSpanFull()
                                    ->orderColumn('sort'),
                            ]),
                        Tab::make('專欄目錄')
                            ->schema([
                                Repeater::make('posts_menu')
                                    ->label(trans('cruds.settings.menu.label'))
                                    ->schema([
                                        TextInput::make('title')
                                            ->label(trans('cruds.settings.menu.title'))
                                            ->required(),
                                        TextInput::make('slug')
                                            ->label(trans('cruds.settings.menu.slug'))
                                            ->required(),
                                        Toggle::make('active')
                                            ->label(trans('global.active'))
                                            ->required()
                                            ->default(true)
                                            ->inline(false),
                                    ])
                                    ->columns(3)
                                    ->columnSpanFull()
                                    ->orderColumn('sort'),
                            ]),
                    ])
                    ->columnSpanFull(),
            ]);
    }
}
