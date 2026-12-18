<?php

declare(strict_types=1);

namespace A2ZWeb\ContentManager\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * A post's sources as a JSON list of `{title, url, note?}`.
 *
 * Every read and every write goes through normalize(), so the front end, the
 * JSON-LD and the MCP tools only ever see complete entries: an entry without a
 * title, or with an address that is not http(s), is dropped rather than
 * rendered as a dead or unsafe link. An empty list is stored as NULL.
 *
 * @implements CastsAttributes<list<array{title: string, url: string, note?: string}>, mixed>
 */
class AsSourceList implements CastsAttributes
{
    public const MAX_TITLE = 255;

    public const MAX_URL = 2048;

    public const MAX_NOTE = 255;

    /** @return list<array{title: string, url: string, note?: string}> */
    public function get(Model $model, string $key, mixed $value, array $attributes): array
    {
        return self::normalize(is_string($value) ? json_decode($value, true) : $value);
    }

    /** @return array<string, string|null> */
    public function set(Model $model, string $key, mixed $value, array $attributes): array
    {
        $sources = self::normalize($value);

        return [$key => $sources === [] ? null : json_encode($sources, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)];
    }

    /** @return list<array{title: string, url: string, note?: string}> */
    public static function normalize(mixed $value): array
    {
        if (is_string($value)) {
            $value = json_decode($value, true);
        }

        if (! is_iterable($value)) {
            return [];
        }

        $sources = [];

        foreach ($value as $item) {
            $item = is_object($item) ? (array) $item : $item;

            if (! is_array($item)) {
                continue;
            }

            $title = trim((string) ($item['title'] ?? ''));
            $url = trim((string) ($item['url'] ?? ''));
            $note = trim((string) ($item['note'] ?? ''));

            if ($title === '' || ! self::isWebAddress($url)) {
                continue;
            }

            $sources[] = array_filter([
                'title' => mb_substr($title, 0, self::MAX_TITLE),
                'url' => $url,
                'note' => $note === '' ? null : mb_substr($note, 0, self::MAX_NOTE),
            ], static fn ($field) => $field !== null);
        }

        return $sources;
    }

    private static function isWebAddress(string $url): bool
    {
        return strlen($url) <= self::MAX_URL
            && filter_var($url, FILTER_VALIDATE_URL) !== false
            && in_array(strtolower((string) parse_url($url, PHP_URL_SCHEME)), ['http', 'https'], true);
    }
}
