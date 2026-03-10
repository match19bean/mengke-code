<?php

namespace App\Filament\Resources\MerchantProduct;

use App\Actions\Merchants\SearchRelatedProductsAction;
use App\Jobs\EmbedProductJob;
use App\Models\MerchantProduct;
use BackedEnum;
use Filament\Actions;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;

class MerchantProductResource extends Resource
{
    protected static ?string $model = MerchantProduct::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    protected static string|\UnitEnum|null $navigationGroup = '推薦管理';

    protected static ?string $navigationLabel = '商家商品';

    protected static ?string $modelLabel = '商家商品';

    protected static ?string $pluralModelLabel = '商家商品';

    public static function table(Table $table): Table
    {
        $isSuperAdmin = (bool) (auth()->user()?->is_super_admin);

        return $table
            ->columns([
                Tables\Columns\TextColumn::make('merchant.name')
                    ->label('商家')
                    ->searchable(),
                Tables\Columns\TextColumn::make('external_id')
                    ->label('原始 ID')
                    ->searchable(),
                Tables\Columns\TextColumn::make('title')
                    ->label('商品標題')
                    ->wrap()
                    ->searchable(),
                Tables\Columns\TextColumn::make('category')
                    ->label('分類')
                    ->badge()
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('price')
                    ->label('價格')
                    ->money('TWD')
                    ->sortable()
                    ->placeholder('—'),
                Tables\Columns\IconColumn::make('id')
                    ->label('Embedding')
                    ->boolean()
                    ->trueIcon(Heroicon::OutlinedCheckCircle)
                    ->falseIcon(Heroicon::OutlinedXCircle)
                    ->state(fn (MerchantProduct $record): bool => $record->embedded_at !== null),
                Tables\Columns\TextColumn::make('embedded_at')
                    ->label('Embedding 時間')
                    ->dateTime('Y-m-d H:i')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('建立時間')
                    ->dateTime('Y-m-d H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('merchant_id')
                    ->label('商家')
                    ->options(fn (): array => \App\Models\Merchant::query()->pluck('name', 'id')->all())
                    ->searchable(),
                Tables\Filters\TernaryFilter::make('embedded_at')
                    ->label('Embedding')
                    ->nullable()
                    ->placeholder('全部')
                    ->trueLabel('已完成')
                    ->falseLabel('未完成'),
            ])
            ->defaultSort('id', 'desc')
            ->recordActions([
                ActionGroup::make([
                    Action::make('relatedProducts')
                        ->label('相關商品')
                        ->icon('heroicon-o-sparkles')
                        ->modalHeading(fn (MerchantProduct $record): string => "相關商品：{$record->title}")
                        ->modalWidth('lg')
                        ->modalSubmitAction(false)
                        ->modalCancelActionLabel('關閉')
                        ->modalContent(function (MerchantProduct $record, SearchRelatedProductsAction $searchRelatedProductsAction): View {
                            $products = [];

                            if ($record->embedded_at !== null) {
                                try {
                                    $products = $searchRelatedProductsAction->execute($record, 5);
                                } catch (\Throwable) {
                                    // Qdrant 不可用
                                }
                            }

                            return view('filament.resources.merchant-product-resource.related-products', [
                                'products'   => $products,
                                'isEmbedded' => $record->embedded_at !== null,
                            ]);
                        }),
                    Action::make('embedding')
                        ->label('更新embedding')
                        ->icon('ri-refresh-line')
                        ->requiresConfirmation()
                        ->action(function (array $data, MerchantProduct $product) {
                            EmbedProductJob::dispatch($product->id)
                                ->onConnection('redis-long-running')
                                ->onQueue('long-running-queue');

                            Notification::make()
                                ->success()
                                ->title('已排程更新')
                                ->body('系統將在背景更新。')
                                ->icon('heroicon-o-check')
                                ->send();
                        })
                        ->visible($isSuperAdmin),
                    DeleteAction::make(),
                    RestoreAction::make(),
                ])
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('更新embedding')
                        ->icon('ri-refresh-line')
                        ->requiresConfirmation()
                        ->modalHeading('更新embedding')
                        ->modalDescription(trans('global.areYouSure'))
                        ->modalSubmitActionLabel(trans('global.confirm'))
                        ->action(function (Collection $records): void {
                            /** @var Collection<int, MerchantProduct> $records */
                            if ($records->isEmpty()) {
                                Notification::make()->title('請先勾選欲更新的資料')->warning()->send();
                                return;
                            }

                            // 取得被勾選的訂單 id（空陣列代表「沒有勾」，可視需求改為全選或直接擋掉）
                            $records->each(function (MerchantProduct $product): void {
                                EmbedProductJob::dispatch($product->id)
                                    ->onConnection('redis-long-running')
                                    ->onQueue('long-running-queue');
                            });

                            // 通知使用者：任務已建立，提供快速前往「我的報表」按鈕
                            Notification::make()
                                ->title('已排程更新')
                                ->body('系統將在背景更新。')
                                ->success()
                                ->send();
                        })
                        ->visible($isSuperAdmin),
                    Actions\DeleteBulkAction::make(),
                ])
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageMerchantProducts::route('/'),
        ];
    }
}
