<?php

namespace App\Filament\Forms\Components;

use App\Services\Tiptap\TiptapService;
use Filament\Forms\Components\RichEditor;

class SimpleRichEditor extends RichEditor
{
    public function setUp(): void
    {
        parent::setUp();

        $this
            ->mutateDehydratedStateUsing(fn ($state) => TiptapService::sanitizeBackground($state))
            ->toolbarButtons([
                ['bold', 'italic', 'link'],
                ['bulletList', 'orderedList'],
                ['undo', 'redo'],
            ])
            ->floatingToolbars([
                'paragraph' => [
                    'bold', 'italic',
                ],
            ]);
    }
}
