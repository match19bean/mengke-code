<?php

namespace App\Filament\Resources\MerchantSubscription;

use App\Enums\SubscriptionStatus;
use App\Models\MerchantSubscription;
use BackedEnum;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables;
use Filament\Tables\Table;

class MerchantSubscriptionResource extends Resource
{
    protected static ?string $model = MerchantSubscription::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static string|\UnitEnum|null $navigationGroup = '推薦管理';

    protected static ?string $navigationLabel = '訂閱記錄';

    protected static ?string $modelLabel = '訂閱記錄';

    protected static ?int $navigationSort = 11;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Forms\Components\Select::make('status')
                    ->label('狀態')
                    ->options(SubscriptionStatus::class)
                    ->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('merchant.name')
                    ->label('商家')
                    ->searchable(),
                Tables\Columns\TextColumn::make('plan.name')
                    ->label('方案')
                    ->searchable(),
                Tables\Columns\TextColumn::make('billing_cycle')
                    ->label('週期')
                    ->badge(),
                Tables\Columns\TextColumn::make('price')
                    ->label('金額')
                    ->numeric()
                    ->prefix('NT$ ')
                    ->sortable(),
                Tables\Columns\TextColumn::make('status')
                    ->label('狀態')
                    ->badge(),
                Tables\Columns\TextColumn::make('starts_at')
                    ->label('生效日')
                    ->date('Y-m-d')
                    ->sortable(),
                Tables\Columns\TextColumn::make('expires_at')
                    ->label('到期日')
                    ->date('Y-m-d')
                    ->sortable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('建立時間')
                    ->dateTime('Y-m-d H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('狀態')
                    ->options(SubscriptionStatus::class),
            ])
            ->recordActions([
                Actions\EditAction::make(),
            ])
            ->toolbarActions([
                Actions\BulkActionGroup::make([]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageMerchantSubscriptions::route('/'),
        ];
    }
}
