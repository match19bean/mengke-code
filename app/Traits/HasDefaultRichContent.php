<?php

namespace App\Traits;

use App\Filament\Plugins\YoutubeRichContentPlugin;
use Filament\Forms\Components\RichEditor\FileAttachmentProviders\SpatieMediaLibraryFileAttachmentProvider;

trait HasDefaultRichContent
{
    protected function registerDefaultRichContent(string $attribute = 'content'): void
    {
        /** @phpstan-ignore-next-line method.exists */
        if (! method_exists($this, 'registerRichContent')) {
            return;
        }

        $this->registerRichContent($attribute)
            ->fileAttachmentProvider(
                SpatieMediaLibraryFileAttachmentProvider::make()
                    ->collection('tiptap-media'),
            )
            ->plugins([
                YoutubeRichContentPlugin::make(),
            ]);
    }
}
