<?php

namespace App\Filament\Plugins;

use App\Filament\Plugins\TipTapExtensions\Youtube;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\RichEditor\EditorCommand;
use Filament\Forms\Components\RichEditor\Plugins\Contracts\RichContentPlugin;
use Filament\Forms\Components\RichEditor\RichEditorTool;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Support\Enums\Width;
use Filament\Support\Facades\FilamentAsset;
use Filament\Support\Icons\Heroicon;
use Tiptap\Core\Extension;

class YoutubeRichContentPlugin implements RichContentPlugin
{
    public static function make(): static
    {
        return app(static::class);
    }

    /**
     * @return array<Extension>
     */
    public function getTipTapPhpExtensions(): array
    {
        return [
            new Youtube(),
        ];
    }

    /**
     * @return array<string>
     */
    public function getTipTapJsExtensions(): array
    {
        return [
            FilamentAsset::getScriptSrc('rich-content-plugins/youtube'),
        ];
    }

    /**
     * @return array<RichEditorTool>
     */
    public function getEditorTools(): array
    {
        return [
            RichEditorTool::make('youtube')
                ->label(__('insert_video'))
                ->action()
                ->icon(Heroicon::Film),
        ];
    }

    /**
     * @return array<Action>
     */
    public function getEditorActions(): array
    {
        return [
            Action::make('youtube')
                ->modalWidth(Width::Large)
                ->modalHeading(__('insert_video'))
                ->form([
                    TextInput::make('url')
                        ->label('影片連結')
                        ->placeholder('https://www.youtube.com/watch?v=...')
                        ->required()
                        ->rules(fn (): array => [
                            function (string $attribute, mixed $value, Closure $fail): void {
                                if (! $this->isSupportedVideoUrl((string) $value)) {
                                    $fail('請輸入有效的 Youtube 或 Vimeo 影片連結。');
                                }
                            },
                        ])
                        ->hint('支援 Youtube 與 Vimeo 影片')
                        ->url(),
                    Select::make('layout')
                        ->label('寬度配置')
                        ->options([
                            'full' => '滿版',
                            'half' => '半版',
                        ])
                        ->default('full'),
                ])
                ->action(function (array $arguments, array $data, RichEditor $component): void {
                    $layout = $data['layout'] ?? 'full';
                    $widthStyle = $layout === 'half' ? '50%' : '100%';
                    [$width, $height] = $layout === 'half'
                        ? [560, 320]
                        : [1120, 630];

                    $attributes = [
                        'src'    => $this->convertToEmbedUrl($data['url']),
                        'layout' => $layout,
                        'width'  => $width,
                        'height' => $height,
                        'style'  => "display: block; width: {$widthStyle}; height: auto; aspect-ratio: 16 / 9;",
                    ];

                    $component->runCommands(
                        [
                            EditorCommand::make(
                                'setYoutubeVideo',
                                arguments: [$attributes],
                            ),
                        ],
                        editorSelection: $arguments['editorSelection'],
                    );
                }),
        ];
    }

    protected function convertToEmbedUrl(string $url): string
    {
        $parsedUrl = parse_url($url);

        if (! isset($parsedUrl['host'])) {
            return $url;
        }

        $host = strtolower($parsedUrl['host']);
        $path = ltrim($parsedUrl['path'] ?? '', '/');

        if (in_array($host, ['youtu.be', 'www.youtu.be'], true)) {
            return sprintf(
                'https://www.youtube.com/embed/%s',
                $path,
            );
        }

        if (str_contains($host, 'youtube.com')) {
            parse_str($parsedUrl['query'] ?? '', $query);
            $videoId = $query['v'] ?? null;

            if (is_string($videoId) && $videoId !== '') {
                return sprintf('https://www.youtube.com/embed/%s', $videoId);
            }

            if (preg_match('/^shorts\/([^\/?]+)/', $path, $matches) === 1) {
                return sprintf('https://www.youtube.com/embed/%s', $matches[1]);
            }
        }

        if (str_contains($host, 'vimeo.com')) {
            parse_str($parsedUrl['query'] ?? '', $query);
            $videoId = null;

            if (preg_match('/(\\d+)/', $path, $matches)) {
                $videoId = $matches[1];
            }

            $videoId ??= $query['clip_id'] ?? null;

            if (is_string($videoId) && $videoId !== '') {
                $hash = $query['h'] ?? null;
                $embed = sprintf('https://player.vimeo.com/video/%s', $videoId);

                if (! is_string($hash) || $hash === '') {
                    return $embed;
                }

                return "{$embed}?h={$hash}";
            }
        }

        return $url;
    }

    protected function isSupportedVideoUrl(string $url): bool
    {
        if (! filter_var($url, FILTER_VALIDATE_URL)) {
            return false;
        }

        $parsedUrl = parse_url($url);

        if (! isset($parsedUrl['host'])) {
            return false;
        }

        $host = strtolower($parsedUrl['host']);
        $path = ltrim($parsedUrl['path'] ?? '', '/');
        parse_str($parsedUrl['query'] ?? '', $query);

        if (str_contains($host, 'youtube.com')) {
            if (filled($query['v'] ?? null)) {
                return true;
            }

            return preg_match('/^shorts\/[^\/?]+/', $path) === 1;
        }

        if (in_array($host, ['youtu.be', 'www.youtu.be'], true)) {
            return filled($path);
        }

        if (str_contains($host, 'vimeo.com')) {
            return filled($path) || filled($query['clip_id'] ?? null);
        }

        return false;
    }
}
