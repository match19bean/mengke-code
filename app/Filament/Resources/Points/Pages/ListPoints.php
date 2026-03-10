<?php

namespace App\Filament\Resources\Points\Pages;

use Filament\Actions\CreateAction;
use App\Filament\Resources\Points\PointResource;
use Filament\Resources\Pages\ListRecords;

class ListPoints extends ListRecords
{
    protected static string $resource = PointResource::class;


    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('增減點數')   // ← 換成你要的文字
            // ->icon('heroicon-o-plus') // 需要也可改圖示
            ,
        ];
    }
}
