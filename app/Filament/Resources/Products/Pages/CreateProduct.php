<?php

namespace App\Filament\Resources\Products\Pages;

use App\Enums\ProductTypeEnum;
use App\Filament\Resources\Products\ProductResource;
use App\Models\Product;
use App\Traits\CreateWithSpatieMediaUpload;
use BackedEnum;
use Cache;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Filament\Support\Exceptions\Halt;
use Filament\Support\Facades\FilamentView;
use LogicException;
use Throwable;

use function Filament\Support\is_app_url;

/**
 * @property ?Product $record
 */
class CreateProduct extends CreateRecord
{
    use CreateWithSpatieMediaUpload;

    protected static string $resource = ProductResource::class;

    /** @var array<string, int|string> */
    public array $categories = [];

    protected function getRedirectUrl(): string
    {
        $record = $this->record;

        if ($record instanceof Product && in_array($record->type, [ProductTypeEnum::EPUB_FLOATING, ProductTypeEnum::EPUB_FIXED])) {
            return $this->getResource()::getUrl('view', ['record' => $record->id]);
        }

        return $this->getResource()::getUrl('index');
    }

    protected function getFormActions(): array
    {
        return [
//            $this->getCreateFormAction(),
//            ...(static::canCreateAnother() ? [$this->getCreateAnotherFormAction()] : []),
            $this->getCancelFormAction(),
        ];
    }

    public function create(bool $another = false): void
    {
        $this->authorizeAccess();

        try {
            $this->beginDatabaseTransaction();

            $this->callHook('beforeValidate');

            $data = $this->form->getState();

            $this->callHook('afterValidate');

            $data = $this->mutateFormDataBeforeCreate($data);

            $this->callHook('beforeCreate');

            $record = $this->handleRecordCreation($data);

            if (! $record instanceof Product) {
                throw new LogicException('建立 Product 紀錄失敗');
            }

            $this->record = $record;

            $this->form->model($this->getRecord())->saveRelationships();

            $this->callHook('afterCreate');

            unset($this->categories['prev1'], $this->categories['prev2']);
            $currentRecord = $this->record;
            if ($currentRecord instanceof Product) {
                $currentRecord->categories()->syncWithPivotValues(array_filter($this->categories), ['created_by' => auth()->id()]);
            }

            $this->commitDatabaseTransaction();
        } catch (Halt $exception) {
            $exception->shouldRollbackDatabaseTransaction() ?
                $this->rollBackDatabaseTransaction() :
                $this->commitDatabaseTransaction();

            return;
        } catch (Throwable $exception) {
            $this->rollBackDatabaseTransaction();

            throw $exception;
        }

        $this->rememberData();

        $this->getCreatedNotification()?->send();

        if ($another) {
            // Ensure that the form record is anonymized so that relationships aren't loaded.
            $this->form->model(static::getModel());
            $this->record = null;

            $this->fillForm();

            return;
        }

        $redirectUrl = $this->getRedirectUrl();

        $this->redirect($redirectUrl, navigate: FilamentView::hasSpaMode() && is_app_url($redirectUrl));

    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $typeState = $data['type'] ?? null;

        if ($typeState instanceof BackedEnum) {
            $data['type'] = ProductTypeEnum::from($typeState->value);
        } else {
            $data['type'] = ProductTypeEnum::from((int) $typeState);
        }

        return $data;
    }

    protected function afterCreate(): void
    {
        //新上架電子書 cache 清除
        Cache::forget('latestProducts');
    }

    protected function getCreatedNotification(): ?Notification
    {
        return Notification::make()
            ->success()
            ->title(trans('cruds.product.title') . '商品新增成功')
            ->body('下一步：設定' . trans('cruds.productContributor.title') . '(作者/譯者/繪者 ...)')
            ->persistent()
            ->actions([
                Action::make('前往設定')
                ->button()
                ->url(ProductResource::getUrl('view', ['record' => $this->record]))
            ]);
    }
}
