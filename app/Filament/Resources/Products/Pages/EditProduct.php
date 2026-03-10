<?php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Resources\Products\ProductResource;
use App\Models\Product;
use App\Services\Products\ProductCategoryService;
use App\Traits\FilamentRedirect;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Resources\Pages\Enums\ContentTabPosition;
use Filament\Support\Exceptions\Halt;
use Filament\Support\Facades\FilamentView;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Cache;
use LogicException;
use Throwable;

use function Filament\Support\is_app_url;

/**
 * @property ?Product $record
 */
class EditProduct extends EditRecord
{
    use FilamentRedirect;

    protected static string $resource = ProductResource::class;

    /** @var array<int|string, int|string> */
    public array $categories = [];

    /** @var array<int, mixed> */
    public array $allCategories = [];

    public function getContentTabPosition(): ?ContentTabPosition
    {
        return ContentTabPosition::Before;
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function getFormActions(): array
    {
        return [
//            $this->getSaveFormAction(),
            $this->getCancelFormAction(),
        ];
    }

    public function mount(int | string $record): void
    {
        $resolvedRecord = $this->resolveRecord($record);

        if (! $resolvedRecord instanceof Product) {
            throw new LogicException('無法載入指定的產品資料');
        }

        $this->record = $resolvedRecord;

        $this->authorizeAccess();

        $this->fillForm();

        $this->previousUrl = url()->previous();

        $this->allCategories = ProductCategoryService::getAllProductCategory(1);
    }

    public function save(bool $shouldRedirect = true, bool $shouldSendSavedNotification = true): void
    {
        $this->authorizeAccess();

        try {
            $this->beginDatabaseTransaction();

            $this->callHook('beforeValidate');

            $data = $this->form->getState(afterValidate: function () {
                $this->callHook('afterValidate');

                $this->callHook('beforeSave');
            });

            $data = $this->mutateFormDataBeforeSave($data);

            $this->handleRecordUpdate($this->getRecord(), $data);

            $this->callHook('afterSave');

            $currentRecord = $this->record;
            $currentCategories = $currentRecord?->categoryProducts?->pluck('category_id')->toArray() ?? [];
            unset($this->categories['prev1'], $this->categories['prev2']);
            $categories = array_merge(array_filter($this->categories), $currentCategories);

            if ($currentRecord instanceof Product) {
                $currentRecord->categories()->syncWithPivotValues($categories, ['created_by' => auth()->id()]);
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

        if ($shouldSendSavedNotification) {
            $this->getSavedNotification()?->send();
        }

        if ($shouldRedirect && ($redirectUrl = $this->getRedirectUrl())) {
            $this->redirect($redirectUrl, navigate: FilamentView::hasSpaMode() && is_app_url($redirectUrl));
        }
    }

    public function getTitle(): string | Htmlable
    {
        if (filled(static::$title)) {
            return static::$title;
        }

        $recordTitle = $this->getRecordTitle();
        $recordLabel = $recordTitle instanceof Htmlable ? $recordTitle->toHtml() : (string) $recordTitle;
        $currentTitle = (string) ($this->data['title'] ?? '');

        return __('filament-panels::resources/pages/edit-record.title', [
            'label' => $recordLabel . '：' . $currentTitle,
        ]);
    }

    protected function afterSave(): void
    {
        Cache::forget('latestProducts');
        Cache::tags(['campaign', 'product'])->flush();
    }
}
