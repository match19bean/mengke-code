<?php

namespace App\Filament\Resources\Visit;

use App\Models\Visit;
use BackedEnum;
use Filament\Infolists;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Enums\IconPosition;
use Filament\Support\Icons\Heroicon;
use Filament\Tables;
use Filament\Tables\Table;

class VisitResource extends Resource
{
    protected static ?string $model = Visit::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::Eye;

    protected static string | \UnitEnum | null $navigationGroup = '全站管理';

    protected static ?int $navigationSort = 6;

    public static function getModelLabel(): string
    {
        return '瀏覽紀錄';
    }

    public static function getNavigationLabel(): string
    {
        return '瀏覽紀錄';
    }

    public static function shouldRegisterNavigation(): bool
    {
        $user = auth()->user();

        if (!$user) {
            return false;
        }

        return $user->is_platform_staff && $user->can('ViewAny:Visit');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Infolists\Components\TextEntry::make('method')
                    ->placeholder('-'),
                Infolists\Components\TextEntry::make('request')
                    ->formatStateUsing(fn (mixed $state): ?string => static::stringifyState($state))
                    ->placeholder('-')
                    ->columnSpanFull(),
                Infolists\Components\TextEntry::make('url')
                    ->placeholder('-')
                    ->columnSpanFull(),
                Infolists\Components\TextEntry::make('referer')
                    ->placeholder('-')
                    ->columnSpanFull(),
                Infolists\Components\TextEntry::make('languages')
                    ->formatStateUsing(fn (mixed $state): ?string => static::stringifyState($state))
                    ->placeholder('-')
                    ->columnSpanFull(),
                Infolists\Components\TextEntry::make('useragent')
                    ->placeholder('-')
                    ->columnSpanFull(),
                Infolists\Components\TextEntry::make('headers')
                    ->formatStateUsing(fn (mixed $state): ?string => static::stringifyState($state))
                    ->placeholder('-')
                    ->columnSpanFull(),
                Infolists\Components\TextEntry::make('device')
                    ->placeholder('-')
                    ->columnSpanFull(),
                Infolists\Components\TextEntry::make('platform')
                    ->placeholder('-')
                    ->columnSpanFull(),
                Infolists\Components\TextEntry::make('browser')
                    ->placeholder('-')
                    ->columnSpanFull(),
                Infolists\Components\TextEntry::make('ip')
                    ->placeholder('-'),
                Infolists\Components\TextEntry::make('visitable_type')
                    ->placeholder('-'),
                Infolists\Components\TextEntry::make('visitable_id')
                    ->placeholder('-'),
                Infolists\Components\TextEntry::make('visitor_type')
                    ->placeholder('-'),
                Infolists\Components\TextEntry::make('visitor_id')
                    ->placeholder('-'),
                Infolists\Components\TextEntry::make('created_at')
                    ->dateTime()
                    ->placeholder('-'),
                Infolists\Components\TextEntry::make('updated_at')
                    ->dateTime()
                    ->placeholder('-'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('created_at')
                    ->label('時間')
                    ->dateTime()
                    ->sortable(),

                Tables\Columns\TextColumn::make('user.name')
                    ->label('User')
                    ->toggleable(),

                Tables\Columns\TextColumn::make('visitor_type')
                    ->label('Visitor 類型')
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('ip')
                    ->label('IP')
                    ->searchable(),

                Tables\Columns\TextColumn::make('browser')
                    ->label('Browser')
                    ->toggleable(),

                Tables\Columns\TextColumn::make('platform')
                    ->label('OS')
                    ->toggleable(),

                Tables\Columns\TextColumn::make('url')
                    ->label('URL')
                    ->url(fn (Visit $record): string => $record->url ?? '')
                    ->openUrlInNewTab()
                    ->extraAttributes(['class' => 'underline'])
                    ->icon('heroicon-o-link')
                    ->iconPosition(IconPosition::After)
                    ->iconColor('primary')
                    ->wrap()
                    ->searchable(),

                Tables\Columns\TextColumn::make('visitable_type')
                    ->label('內容類型')
                    ->formatStateUsing(fn ($state) => class_basename($state))
                    ->sortable(),

//                Tables\Columns\TextColumn::make('visitable_id')
//                    ->label('內容 ID'),
            ])
            ->filters([
                // 可加上依 Model / User 過濾
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListVisits::route('/'),
            'view'  => Pages\ViewVisit::route('/{record}'),
        ];
    }

    /**
     * 將陣列或物件狀態轉為字串，避免 Infolist 渲染錯誤。
     */
    public static function stringifyState(mixed $state): ?string
    {
        if ($state === null) {
            return null;
        }

        if (is_string($state)) {
            return $state;
        }

        $json = json_encode($state, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return $json === false ? null : $json;
    }
}
