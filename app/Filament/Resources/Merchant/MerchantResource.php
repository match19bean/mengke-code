<?php

namespace App\Filament\Resources\Merchant;

use App\Actions\Merchants\ImportMerchantProductsAction;
use App\Enums\BillingCycle;
use App\Enums\MerchantStatus;
use App\Exports\MerchantProductImportSampleExport;
use App\Imports\MerchantProductsImport;
use App\Models\Merchant;
use App\Models\SubscriptionPlan;
use App\Services\Subscriptions\SubscriptionService;
use BackedEnum;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use Maatwebsite\Excel\Validators\ValidationException;

class MerchantResource extends Resource
{
    protected static ?string $model = Merchant::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingStorefront;

    protected static string|\UnitEnum|null $navigationGroup = '推薦管理';

    protected static ?string $navigationLabel = '商家';

    protected static ?string $modelLabel = '商家';

    protected static ?string $pluralModelLabel = '商家';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Forms\Components\Select::make('user_id')
                    ->label('帳號')
                    ->relationship('user', 'email')
                    ->searchable()
                    ->required(),
                Forms\Components\TextInput::make('name')
                    ->label('商家名稱')
                    ->required()
                    ->maxLength(255),
                Forms\Components\TextInput::make('slug')
                    ->label('網址代碼')
                    ->required()
                    ->unique(ignoreRecord: true)
                    ->maxLength(255),
                Forms\Components\TextInput::make('email')
                    ->label('Email')
                    ->email()
                    ->required()
                    ->unique(ignoreRecord: true)
                    ->maxLength(255),
                Forms\Components\TextInput::make('website')
                    ->label('網站網址')
                    ->url()
                    ->nullable()
                    ->maxLength(255),
                Forms\Components\Select::make('status')
                    ->label('狀態')
                    ->options(MerchantStatus::class)
                    ->required()
                    ->default(MerchantStatus::Pending),
                Forms\Components\TextInput::make('product_limit')
                    ->label('商品數上限')
                    ->numeric()
                    ->required()
                    ->default(5000),
                Forms\Components\Repeater::make('allowed_domains')
                    ->label('允許的網域')
                    ->schema([
                        Forms\Components\TextInput::make('domain')
                            ->label('')
                            ->placeholder('example.com 或 *.example.com')
                            ->required()
                            ->maxLength(255)
                            ->rule('regex:/^(\*\.)?[a-zA-Z0-9]([a-zA-Z0-9-]{0,61}[a-zA-Z0-9])?(\.[a-zA-Z0-9]([a-zA-Z0-9-]{0,61}[a-zA-Z0-9])?)*$/'),
                    ])
                    ->helperText('輸入允許嵌入 Widget 的網域，支援萬用字元 (例如: *.example.com)')
                    ->addActionLabel('新增網域')
                    ->reorderable()
                    ->collapsible()
                    ->itemLabel(fn (array $state): ?string => $state['domain'] ?? null)
                    ->defaultItems(0)
                    ->nullable()
                    ->mutateDehydratedStateUsing(function (?array $state): ?array {
                        if (! $state) {
                            return null;
                        }

                        return collect($state)
                            ->pluck('domain')
                            ->filter()
                            ->unique()
                            ->values()
                            ->toArray();
                    })
                    ->afterStateHydrated(function (Forms\Components\Repeater $component, ?array $state): void {
                        if (! $state) {
                            return;
                        }

                        $component->state(
                            collect($state)
                                ->map(fn (string $domain) => ['domain' => $domain])
                                ->toArray()
                        );
                    }),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('商家名稱')
                    ->searchable(),
                Tables\Columns\TextColumn::make('slug')
                    ->label('網址代碼')
                    ->searchable(),
                Tables\Columns\TextColumn::make('email')
                    ->label('Email')
                    ->searchable(),
                Tables\Columns\TextColumn::make('status')
                    ->label('狀態')
                    ->badge(),
                Tables\Columns\TextColumn::make('products_count')
                    ->label('商品數')
                    ->state(fn (Merchant $record): int => $record->products()->count())
                    ->numeric(),
                Tables\Columns\TextColumn::make('product_limit')
                    ->label('商品上限')
                    ->numeric(),
                Tables\Columns\TextColumn::make('api_calls_count')
                    ->label('API 呼叫次數')
                    ->state(
                        fn (Merchant $record): int => $record->merchantApiLogs()
                        ->where('endpoint', '!=', 'auth/token')
                        ->count()
                    )
                    ->numeric()
                    ->sortable(
                        query: fn (Builder $query, string $direction): Builder => $query
                        ->withCount(['merchantApiLogs' => fn (Builder $q) => $q->where('endpoint', '!=', 'auth/token')])
                        ->orderBy('merchant_api_logs_count', $direction)
                    ),
                Tables\Columns\TextColumn::make('activeSubscription.plan.name')
                    ->label('訂閱方案')
                    ->placeholder('無')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('activeSubscription.expires_at')
                    ->label('訂閱到期日')
                    ->date('Y-m-d')
                    ->placeholder('無')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('allowed_domains')
                    ->label('允許網域')
                    ->badge()
                    ->state(fn (Merchant $record): array => Arr::wrap($record->allowed_domains))
                    ->placeholder('未設定')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('建立時間')
                    ->dateTime('Y-m-d H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\TrashedFilter::make(),
                Tables\Filters\SelectFilter::make('status')
                    ->options(MerchantStatus::class),
            ])
            ->recordActions([
                Actions\EditAction::make(),
                Actions\Action::make('importProducts')
                    ->label('匯入商品')
                    ->icon(Heroicon::OutlinedArrowUpTray)
                    ->form([
                        \Filament\Schemas\Components\Actions::make([
                            Actions\Action::make('downloadSample')
                                ->label('下載範例檔')
                                ->color('secondary')
                                ->icon(Heroicon::OutlinedClipboard)
                                ->action(fn () => Excel::download(
                                    new MerchantProductImportSampleExport(),
                                    '商家商品匯入範例.xlsx',
                                )),
                        ]),
                        Forms\Components\FileUpload::make('file')
                            ->label('XLSX 檔案')
                            ->disk('local')
                            ->acceptedFileTypes(['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'])
                            ->required(),
                        Forms\Components\Select::make('import_mode')
                            ->label('匯入模式')
                            ->options([
                                MerchantProductsImport::MODE_FULL_REPLACE  => '全量替換（重跑 embedding）',
                                MerchantProductsImport::MODE_METADATA_ONLY => '僅更新 URL / 圖片（不重跑 embedding）',
                            ])
                            ->default(MerchantProductsImport::MODE_FULL_REPLACE)
                            ->helperText('若只調整商品連結或圖片，請選擇「僅更新 URL / 圖片」。')
                            ->required(),
                    ])
                    ->action(function (Merchant $record, array $data): void {
                        try {
                            $action = new ImportMerchantProductsAction();
                            $result = $action->execute($record, $data['file'], $data['import_mode']);
                        } catch (ValidationException $e) {
                            $errors = collect($e->failures())
                                ->map(fn ($failure) => '第 ' . $failure->row() . ' 行：' . $failure->errors()[0])
                                ->unique()
                                ->take(10)
                                ->implode("\n");

                            Notification::make()
                                ->title('匯入驗證失敗')
                                ->body($errors)
                                ->danger()
                                ->send();

                            return;
                        } finally {
                            if (is_string($data['file'])) {
                                Storage::disk('local')->delete($data['file']);
                            }
                        }

                        Notification::make()
                            ->title('匯入完成')
                            ->body(
                                $result['mode'] === MerchantProductsImport::MODE_METADATA_ONLY
                                    ? "成功更新 {$result['imported_count']} 個商品欄位，未重跑 embedding。"
                                    : "成功匯入 {$result['imported_count']} 個商品，正在處理 embedding..."
                            )
                            ->success()
                            ->send();
                    }),
                Actions\Action::make('grantSubscription')
                    ->label('贈送訂閱')
                    ->icon(Heroicon::OutlinedGift)
                    ->color('success')
                    ->form([
                        Forms\Components\Select::make('subscription_plan_id')
                            ->label('訂閱方案')
                            ->options(SubscriptionPlan::query()->where('is_active', true)->pluck('name', 'id'))
                            ->required(),
                        Forms\Components\Select::make('billing_cycle')
                            ->label('付款週期')
                            ->options(BillingCycle::class)
                            ->required(),
                    ])
                    ->action(function (Merchant $record, array $data): void {
                        $planId = (int) $data['subscription_plan_id'];
                        $plan = SubscriptionPlan::query()->findOrFail($planId);
                        $billingCycleInput = $data['billing_cycle'];
                        $billingCycle = $billingCycleInput instanceof BillingCycle
                            ? $billingCycleInput
                            : BillingCycle::from((string) $billingCycleInput);

                        $subscriptionService = new SubscriptionService();
                        $subscriptionService->grantSubscription($record, $plan, $billingCycle);

                        Notification::make()
                            ->title('訂閱贈送成功')
                            ->body("已為 {$record->name} 贈送 {$plan->name} 方案")
                            ->success()
                            ->send();
                    }),
                Actions\DeleteAction::make(),
                Actions\ForceDeleteAction::make(),
                Actions\RestoreAction::make(),
            ])
            ->toolbarActions([
                Actions\BulkActionGroup::make([
                    Actions\DeleteBulkAction::make(),
                    Actions\ForceDeleteBulkAction::make(),
                    Actions\RestoreBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageMerchants::route('/'),
        ];
    }

    /**
     * @return Builder<Merchant>
     */
    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        /** @var Builder<Merchant> $query */
        $query = parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);

        return $query;
    }
}
