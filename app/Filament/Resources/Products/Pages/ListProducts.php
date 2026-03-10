<?php

namespace App\Filament\Resources\Products\Pages;

use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Schemas\Components\Tabs\Tab;
use App\Enums\ProductTabsTypeEnum;
use App\Exports\ProductImportSampleExport;
use App\Filament\Actions\CustomExcelImportAction;
use App\Filament\Resources\Products\ProductResource;
use App\Imports\ProductImport;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

//use EightyNine\ExcelImport\CustomExcelImportAction;

class ListProducts extends ListRecords
{
    protected static string $resource = ProductResource::class;

    protected function getHeaderActions(): array
    {
        $user = auth()->user();
        $isSuperAdmin = (bool) ($user?->is_super_admin);

        return [
            CustomExcelImportAction::make()
                ->label('批次上傳')
                ->color("primary")
                ->icon('heroicon-o-arrow-up-tray')
                ->modalIcon('heroicon-o-arrow-up-tray')
//                ->slideOver()
                ->use(ProductImport::class)
                ->afterImport(function ($data, $livewire) {
                    if (session()->has('import_result') && isset(session()->get('import_result')['count'])) {
                        Notification::make()
                            ->success()
                            ->title('上傳成功')
                            ->body('共新增' . session()->pull('import_result')['count'] . '筆')
                            ->persistent()
                            ->send();
                    } else {
                        if (session()->has('import_result') && isset(session()->get('import_result')['errMsg'])) {
                            $msg = session()->pull('import_result')['errMsg'];
                        } else {
                            $msg = '請洽系統管理員';
                        }
                        Notification::make()
                            ->danger()
                            ->title('上傳失敗')
                            ->body($msg)
                            ->persistent()
                            ->send();
                    }

                })
                ->sampleExcel(
                    sampleData: [],
                    fileName: '解鎖商品批次上傳檔.xlsx',
                    exportClass: ProductImportSampleExport::class,
                    sampleButtonLabel: '下載範例檔',
                    customiseActionUsing: fn (Action $action) => $action->color('secondary')
                        ->icon('heroicon-m-clipboard')
                        ->requiresConfirmation(),
                )
                ->visible(fn () => $isSuperAdmin),
            CreateAction::make(),
        ];
    }

    public function getTabs(): array
    {
        $user = auth()->user();
        $isPlatformStaff = (bool) ($user?->is_platform_staff);

        $models = static::getResource()::getEloquentQuery();

        $tabs = [];

        if ($isPlatformStaff) {
            $tabs = [
                'all' => Tab::make(trans('global.all'))
                    ->badge($models->count())
            ];

            foreach (ProductTabsTypeEnum::cases() as $type) {
                $tabs[$type->getLabel()] = Tab::make($type->getLabel())
                    ->badge($models->clone()->where('type', $type)
                        ->count())
                    ->modifyQueryUsing(function ($query) use ($type) {
                        return $query->where('type', $type->value);
                    });
            }
        } else {
            foreach (ProductTabsTypeEnum::cases() as $type) {
                if (in_array($type, [ProductTabsTypeEnum::EPUB_FLOATING, ProductTabsTypeEnum::EPUB_FIXED])) {
                    $tabs[$type->getLabel()] = Tab::make($type->getLabel())
                        ->badge($models->clone()->where('type', $type)
                            ->count())
                        ->modifyQueryUsing(function ($query) use ($type) {
                            return $query->where('type', $type->value);
                        });
                }
            }
        }


        return $tabs;
    }
}
