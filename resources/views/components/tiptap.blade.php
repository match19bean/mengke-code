@props(['content'])

@php
    $html = null;

    if (is_array($content)) {
        try {
            $html = \Filament\Forms\Components\RichEditor\RichContentRenderer::make($content)->toHtml();
        } catch (\Throwable) {
            $html = '';
        }
    } elseif (is_string($content)) {
        $decoded = json_decode($content, true);

        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded) && ! array_is_list($decoded)) {
            try {
                $html = \Filament\Forms\Components\RichEditor\RichContentRenderer::make($decoded)->toHtml();
            } catch (\Throwable) {
                $html = $content;
            }
        } else {
            $html = $content;
        }
    }
@endphp

<div class="tiptap-editor">
    <div class="ProseMirror">
        {!! $html !!}
    </div>
</div>
