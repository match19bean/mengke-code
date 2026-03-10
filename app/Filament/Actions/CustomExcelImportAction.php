<?php

namespace App\Filament\Actions;

use Throwable;
use Closure;
use EightyNine\ExcelImport\Concerns\HasExcelImportAction;
use EightyNine\ExcelImport\DefaultImport;
use EightyNine\ExcelImport\ExcelImportAction as DefaultExcelImportAction;
use Illuminate\Http\UploadedFile;
use Maatwebsite\Excel\Facades\Excel;
use Maatwebsite\Excel\Validators\Failure;
use Maatwebsite\Excel\Validators\ValidationException;

class CustomExcelImportAction extends DefaultExcelImportAction
{
    use HasExcelImportAction;

    protected string $importClass = DefaultImport::class;

    protected function importData(): Closure
    {
        return function (array $data, $livewire): bool {
            if (is_callable($this->beforeImportClosure)) {
                call_user_func($this->beforeImportClosure, $data, $livewire, $this);
            }
            $model = null;
            if (is_object($livewire) && method_exists($livewire, 'getModel')) {
                $model = $livewire->getModel();
            }

            $importObject = new $this->importClass(
                $model,
                $this->importClassAttributes,
                $this->additionalData
            );

            if (method_exists($importObject, 'setAdditionalData') && isset($this->additionalData)) {
                $importObject->setAdditionalData($this->additionalData);
            }

            if (method_exists($importObject, 'setCustomImportData') && isset($this->customImportData)) {
                $importObject->setCustomImportData($this->customImportData);
            }

            if (method_exists($importObject, 'setCollectionMethod') && isset($this->collectionMethod)) {
                $importObject->setCollectionMethod($this->collectionMethod);
            }

            if (
                method_exists($importObject, 'setAfterValidationMutator')
                && (isset($this->afterValidationMutator) || $this->shouldRetainBeforeValidationMutation)
            ) {
                $afterValidationMutator = $this->shouldRetainBeforeValidationMutation ?
                    $this->beforeValidationMutator :
                    $this->afterValidationMutator;
                $importObject->setAfterValidationMutator($afterValidationMutator);
            }

            $errMsg = '';
            try {
                $upload = $data['upload'];

                if ($upload instanceof UploadedFile) {
                    Excel::import($importObject, $upload->getRealPath(), $this->disk);
                } else {
                    Excel::import($importObject, $upload, $this->disk);
                }
            } catch (Throwable $exception) {
                if ($exception instanceof ValidationException) {
                    $errMsg = $this->transformErrors($exception->failures());
                } else {
                    $errMsg = $exception->getMessage();
                }
            }
            if (strlen($errMsg) > 0) {
                session(['import_result' => ['status' => 0, 'errMsg' => $errMsg]]);
            }
            if (is_callable($this->afterImportClosure)) {
                call_user_func($this->afterImportClosure, $data, $livewire);
            }
            return true;
        };
    }

    /**
     * @param array<int, Failure> $failures
     */
    public function transformErrors(array $failures): string
    {
        $transformed = [];

        foreach ($failures as $failure) {
            $transformed[] = '第' .$failure->row() . '行：' .$failure->errors()[0];
            //$failure->row(); // row that went wrong
            //$failure->attribute(); // either heading key (if using heading row concern) or column index
            //$failure->errors(); // Actual error messages from Laravel validator
            //$failure->values(); // The values of the row that has failed.
        }
        return implode("\n", $transformed);
    }
}
