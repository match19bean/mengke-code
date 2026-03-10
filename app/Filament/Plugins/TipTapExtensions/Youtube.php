<?php

namespace App\Filament\Plugins\TipTapExtensions;

use Tiptap\Core\Node;
use Tiptap\Utils\HTML;

class Youtube extends Node
{
    /** @var string */
    public static $name = 'youtube';

    /**
     * @return array<string, mixed>
     */
    public function addOptions(): array
    {
        return [
            'HTMLAttributes' => [
                'frameborder'     => '0',
                'allow'           => 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share',
                'allowfullscreen' => 'true',
                'style'           => 'display: block; width: 100%; height: auto; aspect-ratio: 16 / 9;',
            ],
        ];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function addAttributes(): array
    {
        return [
            'src' => [
                'default' => null,
            ],
            'width' => [
                'default' => '1120',
            ],
            'height' => [
                'default' => '630',
            ],
            'style' => [
                'default' => 'display: block; width: 100%; height: auto; aspect-ratio: 16 / 9;',
            ],
            'layout' => [
                'default' => 'full',
            ],
        ];
    }

    /**
     * @return array<int, array<string, string>>
     */
    public function parseHTML(): array
    {
        return [
            [
                'tag' => 'iframe[src]',
            ],
        ];
    }

    /**
     * @param  array<string, mixed>|object  $node
     * @param  array<string, mixed>  $HTMLAttributes
     * @return array{0:string,1:array<string, mixed>}
     */
    public function renderHTML($node, array $HTMLAttributes = []): array
    {
        $attrs = is_array($node) ? ($node['attrs'] ?? []) : ($node->attrs ?? []);
        if (is_object($attrs)) {
            $attrs = get_object_vars($attrs);
        }
        $src = $this->convertToEmbedUrl($attrs['src'] ?? null);
        $style = trim((string) ($attrs['style'] ?? ''));
        $style = $style === '' ? 'display: block; width: 100%; height: auto; aspect-ratio: 16 / 9;' : $style;
        $layout = $attrs['layout'] ?? 'full';

        return [
            'iframe',
            HTML::mergeAttributes(
                $this->options['HTMLAttributes'],
                [
                    'src'         => $src,
                    'width'       => $attrs['width'],
                    'height'      => $attrs['height'],
                    'style'       => $style,
                    'data-layout' => $layout,
                ],
                $HTMLAttributes,
            ),
        ];
    }

    protected function convertToEmbedUrl(?string $url): ?string
    {
        if ($url === null) {
            return null;
        }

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
            $videoId = is_string($query['v'] ?? null) ? $query['v'] : null;

            if (! is_string($videoId) || $videoId === '') {
                if (preg_match('/^shorts\/([^\/?]+)/', $path, $matches)) {
                    $videoId = $matches[1];
                }
            }

            if ($videoId) {
                return sprintf('https://www.youtube.com/embed/%s', $videoId);
            }
        }

        if (str_contains($host, 'vimeo.com')) {
            parse_str($parsedUrl['query'] ?? '', $query);
            $videoId = null;

            if (preg_match('/(\\d+)/', $path, $matches)) {
                $videoId = $matches[1];
            }

            $videoId ??= is_string($query['clip_id'] ?? null) ? $query['clip_id'] : null;

            if ($videoId) {
                $hash = isset($query['h']) && is_scalar($query['h']) ? (string) $query['h'] : null;
                $embed = sprintf('https://player.vimeo.com/video/%s', (string) $videoId);

                return $hash ? "{$embed}?h={$hash}" : $embed;
            }
        }

        return $url;
    }
}
