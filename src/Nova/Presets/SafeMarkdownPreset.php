<?php

declare(strict_types=1);

namespace A2ZWeb\ContentManager\Nova\Presets;

use A2ZWeb\ContentManager\Support\SafeHtml;
use Laravel\Nova\Fields\Markdown\MarkdownPreset;

/**
 * Nova's Markdown preview without raw HTML or unsafe links.
 *
 * Nova's default preset passes raw HTML through, so a post or page written over
 * `/mcp/content` with `<img onerror>` in it would run script in an operator's
 * Nova session.
 */
class SafeMarkdownPreset implements MarkdownPreset
{
    public function convert(string $content)
    {
        return SafeHtml::markdown($content);
    }
}
