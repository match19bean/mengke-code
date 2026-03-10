<?php

namespace App\Filament\Resources\MerchantApiKey;

use App\Models\MerchantApiKey;
use BackedEnum;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables;
use Filament\Tables\Table;

class MerchantApiKeyResource extends Resource
{
    protected static ?string $model = MerchantApiKey::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedKey;

    protected static string|\UnitEnum|null $navigationGroup = '推薦管理';

    protected static ?string $navigationLabel = '商家 API 金鑰';

    protected static ?string $modelLabel = '商家 API 金鑰';

    protected static ?string $pluralModelLabel = '商家 API 金鑰';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Forms\Components\Select::make('merchant_id')
                    ->label('商家')
                    ->relationship('merchant', 'name')
                    ->searchable()
                    ->required(),
                Forms\Components\TextInput::make('name')
                    ->label('金鑰名稱')
                    ->required()
                    ->maxLength(255),
                Forms\Components\TextInput::make('public_key')
                    ->label('公開金鑰')
                    ->disabled()
                    ->dehydrated(false)
                    ->visibleOn('edit'),
                Forms\Components\Select::make('scopes')
                    ->label('Scopes')
                    ->multiple()
                    ->options([
                        'widget:read'   => 'widget:read',
                        'catalog:write' => 'catalog:write',
                    ])
                    ->default(['widget:read', 'catalog:write'])
                    ->required(),
                Forms\Components\Toggle::make('is_active')
                    ->label('啟用')
                    ->default(true),
                Forms\Components\DateTimePicker::make('expires_at')
                    ->label('過期時間')
                    ->nullable(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('merchant.name')
                    ->label('商家')
                    ->searchable(),
                Tables\Columns\TextColumn::make('name')
                    ->label('金鑰名稱')
                    ->searchable(),
                Tables\Columns\TextColumn::make('public_key')
                    ->label('公開金鑰')
                    ->copyable(),
                Tables\Columns\TextColumn::make('scopes')
                    ->label('Scopes')
                    ->badge(),
                Tables\Columns\ToggleColumn::make('is_active')
                    ->label('啟用'),
                Tables\Columns\TextColumn::make('api_calls_count')
                    ->label('API 呼叫次數')
                    ->state(
                        fn (MerchantApiKey $record): int => $record->merchantApiLogs()
                        ->where('endpoint', '!=', 'auth/token')
                        ->count()
                    )
                    ->numeric(),
                Tables\Columns\TextColumn::make('last_used_at')
                    ->label('最後使用')
                    ->dateTime('Y-m-d H:i')
                    ->placeholder('未使用')
                    ->sortable(),
                Tables\Columns\TextColumn::make('expires_at')
                    ->label('過期時間')
                    ->dateTime('Y-m-d H:i')
                    ->placeholder('永久')
                    ->sortable()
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
                Tables\Filters\SelectFilter::make('is_active')
                    ->label('啟用狀態')
                    ->options([
                        '1' => '啟用',
                        '0' => '停用',
                    ]),
            ])
            ->recordActions([
                Actions\Action::make('rotateSecretKey')
                    ->label('重發 Secret')
                    ->icon('heroicon-o-arrow-path')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->modalHeading('重發 Secret Key')
                    ->modalDescription('重發後舊的 secret 會立即失效，新的 secret 僅顯示一次，請立即複製保存。')
                    ->modalSubmitActionLabel('確認重發')
                    ->action(function (MerchantApiKey $record): void {
                        $newSecretKey = $record->rotateSecretKey();

                        Notification::make()
                            ->warning()
                            ->title('Secret Key 已重發（僅顯示一次）')
                            ->body("請立即保存：{$newSecretKey}")
                            ->persistent()
                            ->send();
                    }),
                Actions\EditAction::make(),
                Actions\DeleteAction::make(),
            ])
            ->toolbarActions([
                Actions\BulkActionGroup::make([
                    Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageMerchantApiKeys::route('/'),
        ];
    }
}
