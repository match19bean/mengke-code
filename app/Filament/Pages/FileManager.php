<?php

namespace App\Filament\Pages;

use Filament\Pages\Page;
use Illuminate\Contracts\Support\Htmlable;

class FileManager extends Page
{
    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-document-text';

    protected static string | \UnitEnum | null $navigationGroup = '全站管理';

    protected string $view = 'filament.pages.file-manager';

    protected static ?string $title = '影片管理';

    protected static ?int $navigationSort = 3;

    public function getTitle(): string|Htmlable
    {
        return trans('file-manager.title');
    }

    public static function shouldRegisterNavigation(): bool
    {
        $user = auth()->user();

        if (!$user) {
            return false;
        }

        return $user->can_access_e_c && $user->can('ViewAny:Folder');
    }
}
