<?php

declare(strict_types=1);

namespace A2ZWeb\ContentManager\Support;

use Illuminate\Support\Str;

/**
 * Turns stored content into HTML that cannot run script.
 *
 * Posts, pages and FAQ answers can be written over `/mcp/content` with a
 * content key, and the Nova panel shares its origin with the host app, so
 * stored content is never trusted as HTML there. Posts and pages
 * are Markdown: raw HTML in them is dropped and `javascript:`-style links are
 * not linked (headings, lists, tables and ordinary links all still render).
 * FAQ answers are stored as simple HTML (`<p>`, `<strong>`), so they keep an
 * allowlist of formatting tags, with no attributes except a safe `href`.
 */
final class SafeHtml
{
    /** @var list<string> Tags an FAQ answer may keep, all without attributes. */
    public const FAQ_TAGS = ['p', 'br', 'strong', 'b', 'em', 'i', 'u', 'ul', 'ol', 'li', 'code'];

    public static function markdown(?string $markdown): string
    {
        return Str::markdown((string) $markdown, [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ]);
    }

    /**
     * Rebuild an FAQ answer from its allowed tags and escaped text.
     *
     * Every tag is rebuilt from its name alone (an `<a>` keeps only an http,
     * https, mailto, relative or fragment `href`); any other tag is dropped and
     * every piece of text between tags is escaped, so no markup survives that
     * this method did not write itself.
     */
    public static function faqAnswer(?string $html): string
    {
        $pieces = preg_split('/(<\/?[a-z][^>]*>?)/i', (string) $html, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY) ?: [];

        return collect($pieces)
            ->map(fn (string $piece): string => preg_match('/^<\/?[a-z]/i', $piece) === 1
                ? self::rebuildTag($piece)
                : htmlspecialchars($piece, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8', false))
            ->implode('');
    }

    private static function rebuildTag(string $tag): string
    {
        preg_match('/^<(\/?)([a-z][a-z0-9]*)(.*)$/is', $tag, $match);

        [, $closing, $name, $attributes] = $match;
        $name = strtolower($name);

        if (in_array($name, self::FAQ_TAGS, true)) {
            return '<'.$closing.$name.'>';
        }

        if ($name !== 'a') {
            return '';
        }

        if ($closing !== '') {
            return '</a>';
        }

        $href = self::safeHref($attributes);

        return $href === null
            ? '<a>'
            : '<a href="'.e($href).'" rel="nofollow noopener">';
    }

    private static function safeHref(string $attributes): ?string
    {
        if (! preg_match('/\bhref\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s>]+))/i', $attributes, $match)) {
            return null;
        }

        $href = trim(html_entity_decode($match[1] ?: ($match[2] ?? '') ?: ($match[3] ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8'));

        return preg_match('~^(https?://|mailto:|/(?!/)|#)~i', $href) === 1 ? $href : null;
    }
}
