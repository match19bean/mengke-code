<?php

namespace App\Filament\Pages;

use App\Exports\ProdIdImportSampleExport;
use App\Filament\Actions\CustomExcelImportAction;
use App\Imports\ManyToManyProductImport;
use App\Models\Campaign;
use App\Models\CampaignProduct;
use App\Models\Product;
use App\Services\ToolService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;
use Symfony\Component\HttpFoundation\Response;

class BindCampaignProduct extends Page
{
    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-document-text';

    protected string $view = 'filament.pages.bind-campaign-product';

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

    public string $exportFileName;

    public function getTitle(): string|Htmlable
    {
        $title = '活動頁增減商品';

        if ($this->selectedId) {
            $campaignTitle = Campaign::query()->find($this->selectedId)?->campaign_title;

            if ($campaignTitle !== null) {
                $title = $campaignTitle;
            }
        }
        if (session()->has('target')) {
            $title = match (session('target')) {
                1       => $title . '(' . trans('cruds.campaign.primary_target') . ')',
                2       => $title . '(' . trans('cruds.campaign.secondary_target') . ')',
                3       => $title . '(' . trans('cruds.campaign.additional_target') . ')',
                default => $title,
            };
        }

        return $title;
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
                        'pivot_table'     => 'campaign_product',
                        'foreign_key'     => 'campaign_id',
                        'target'          => session('target'),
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
        if (is_null(session()->get('campaignId')) || is_null(session()->get('target'))) {
            return redirect('/admin');
        }

        $this->intermediateModel = new CampaignProduct();
        $this->selectedRelation = 'campaigns';
        $this->selectedModel = new Campaign();
        $this->selectedId = session()->get('campaignId');
        $this->selectedPK = 'campaign_id';
        $this->targetModel = new Product();
        $this->targetModelName = 'product';
        $this->targetPK = 'product_id';
        $this->targetRelation = 'products';
        $this->pageUrl = BindCampaignProduct::getUrl();
        $this->previousUrl = session('previousUrl', url()->previous());
        $this->permission = 'Update:Campaign';
        $title = $this->getTitle();
        $sanitizationInput = $title instanceof Htmlable ? $title->toHtml() : (string) $title;
        $this->exportFileName = ToolService::sanitization($sanitizationInput);

        return null;
    }
}
