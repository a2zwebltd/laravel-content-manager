<?php

declare(strict_types=1);

namespace A2ZWeb\ContentManager\Support;

use Illuminate\Support\Str;

/**
 * One place for turning stored markdown into HTML and for estimating how long
 * a post takes to read, so the website, the feed and the PDF never disagree.
 */
class Markdown
{
    public static function render(?string $markdown): string
    {
        if (blank($markdown)) {
            return '';
        }

        return Str::markdown($markdown);
    }

    /** Whole minutes at the configured reading speed, never less than one. */
    public static function readingTime(?string $markdown): int
    {
        $wpm = max(1, (int) config('content-manager.blog.words_per_minute', 220));

        return max(1, (int) round(self::wordCount($markdown) / $wpm));
    }

    /**
     * Words in any script. str_word_count() knows only ASCII letters: it
     * counted a Ukrainian post as a handful of words and split every accented
     * Latin word in two. Runs of letters, digits and joining marks count as
     * one word; scripts written without spaces count a word per character.
     */
    public static function wordCount(?string $markdown): int
    {
        // Link and image targets are addresses, not words the reader reads.
        $text = (string) preg_replace('/\]\([^)\s]*(?:\s+"[^"]*")?\)/u', ']', strip_tags((string) $markdown));

        $ideographs = (int) preg_match_all('/[\p{Han}\p{Hiragana}\p{Katakana}]/u', $text);
        $text = (string) preg_replace('/[\p{Han}\p{Hiragana}\p{Katakana}]/u', ' ', $text);

        return $ideographs + (int) preg_match_all("/[\p{L}\p{N}][\p{L}\p{N}\p{M}'’-]*/u", $text);
    }

    /** Plain text, for meta descriptions and search snippets. */
    public static function excerpt(?string $markdown, int $characters = 220): string
    {
        $text = trim(preg_replace('/\s+/', ' ', strip_tags(self::render($markdown))) ?? '');

        return Str::limit($text, $characters);
    }
}
