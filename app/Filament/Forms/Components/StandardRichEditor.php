<?php

namespace App\Filament\Forms\Components;

use App\Filament\Plugins\YoutubeRichContentPlugin;
use App\Services\Tiptap\TiptapService;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\RichEditor\RichEditorTool;
use Filament\Support\Icons\Heroicon;

class StandardRichEditor extends RichEditor
{
    public function setUp(): void
    {
        parent::setUp();

        $this
            ->mutateDehydratedStateUsing(fn ($state) => TiptapService::sanitizeBackground($state))
            ->plugins([
                YoutubeRichContentPlugin::make(),
            ])
            ->toolbarButtons([
                ['bold', 'italic', 'link', 'textColor'],
                ['h1', 'h2', 'h3', 'alignStart', 'alignCenter', 'alignEnd'],
                ['bulletList', 'orderedList'],
                ['attachFiles', 'youtube'],
                ['undo', 'redo'],
            ])
            ->tools([
                RichEditorTool::make('attachFiles')
                    ->label(__('insert_image'))
                    ->action(arguments: '{ alt: $getEditor().getAttributes(\'image\')?.alt, id: $getEditor().getAttributes(\'image\')?.id, src: $getEditor().getAttributes(\'image\')?.src }')
                    ->activeKey('image')
                    ->icon(Heroicon::Photo)
                    ->iconAlias('forms:components.rich-editor.toolbar.attach-files'),
            ])
            ->floatingToolbars([
                'paragraph' => [
                    'bold', 'italic',
                ],
            ])
            ->fileAttachmentsDisk(config('filament.default_filesystem_disk'))
            ->fileAttachmentsVisibility('public')
            ->fileAttachmentsAcceptedFileTypes(['image/*'])
            ->resizableImages();
    }
}
