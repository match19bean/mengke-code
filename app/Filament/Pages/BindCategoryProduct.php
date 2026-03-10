<?php

namespace App\Filament\Pages;

use App\Exports\ProdIdImportSampleExport;
use App\Filament\Actions\CustomExcelImportAction;
use App\Imports\ManyToManyProductImport;
use App\Models\Category;
use App\Models\CategoryProduct;
use App\Models\Product;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;
use Symfony\Component\HttpFoundation\Response;

class BindCategoryProduct extends Page
{
    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-document-text';

    protected string $view = 'filament.pages.bind-category-product';

    protected static bool $shouldRegisterNavigation = false;

    public Model $intermediateModel;
    public Model $selectedModel;
    public string $selectedRelation;

    public ?string $selectedId = null;
    public string $selectedPK;
    public string $pageUrl;
    public Model $targetModel;
    public string $targetModelName;
    public string $targetPK;
    public string $targetRelation;

    public string $previousUrl;

    public string $permission;

    public function getTitle(): string|Htmlable
    {
        if (! $this->selectedId) {
            return '';
        }

        $category = Category::query()->find($this->selectedId);

        if ($category === null) {
            return '';
        }

        return $category->name;
    }

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            CustomExcelImportAction::make()
                ->label('批次上傳')
                ->color("primary")
                ->icon('heroicon-o-arrow-up-tray')
                ->modalIcon('heroicon-o-arrow-up-tray')
                ->use(ManyToManyProductImport::class)
                ->beforeImport(function (array $data, $livewire, $excelImportAction) {
                    $excelImportAction->customImportData([
                        'source_model'    => $livewire->selectedModel,
                        'source_model_id' => $livewire->selectedId,
                    ]);
                })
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
                    $this->redirect(url()->previous());
                })
                ->sampleExcel(
                    sampleData: [],
                    fileName: 'sample.xlsx',
                    exportClass: ProdIdImportSampleExport::class,
                    sampleButtonLabel: '下載範例檔',
                    customiseActionUsing: fn (Action $action) => $action->color('secondary')
                        ->icon('heroicon-m-clipboard')
                        ->requiresConfirmation(),
                ),
        ];
    }


    public function mount(): ?Response
    {
        if (is_null(session()->get('categoryId'))) {
            return redirect('/admin');
        }

        $this->selectedModel = new Category();
        $this->selectedRelation = 'categories';
        $this->selectedId = session()->get('categoryId');
        $this->selectedPK = 'category_id';
        $this->intermediateModel = new CategoryProduct();
        $this->targetModel = new Product();
        $this->targetModelName = 'product';
        $this->targetPK = 'product_id';
        $this->targetRelation = 'products';
        $this->pageUrl = BindCategoryProduct::getUrl();
        $this->previousUrl = session('previousUrl', url()->previous());
        $this->permission = 'Update:Category';

        return null;
    }
}
