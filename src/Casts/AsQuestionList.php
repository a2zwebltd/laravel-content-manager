<?php

declare(strict_types=1);

namespace A2ZWeb\ContentManager\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * A post's question and answer block as a JSON list of `{question, answer}`.
 *
 * Both are plain text: the answer is what the page shows and, word for word,
 * what the FAQPage JSON-LD carries, so markup in it would either leak into the
 * structured data or differ from the visible text. Entries missing either half
 * are dropped; an empty list is stored as NULL.
 *
 * @implements CastsAttributes<list<array{question: string, answer: string}>, mixed>
 */
class AsQuestionList implements CastsAttributes
{
    public const MAX_QUESTION = 255;

    public const MAX_ANSWER = 2000;

    /** @return list<array{question: string, answer: string}> */
    public function get(Model $model, string $key, mixed $value, array $attributes): array
    {
        return self::normalize(is_string($value) ? json_decode($value, true) : $value);
    }

    /** @return array<string, string|null> */
    public function set(Model $model, string $key, mixed $value, array $attributes): array
    {
        $questions = self::normalize($value);

        return [$key => $questions === [] ? null : json_encode($questions, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)];
    }

    /** @return list<array{question: string, answer: string}> */
    public static function normalize(mixed $value): array
    {
        if (is_string($value)) {
            $value = json_decode($value, true);
        }

        if (! is_iterable($value)) {
            return [];
        }

        $questions = [];

        foreach ($value as $item) {
            $item = is_object($item) ? (array) $item : $item;

            if (! is_array($item)) {
                continue;
            }

            $question = trim((string) ($item['question'] ?? ''));
            $answer = trim(str_replace("\r\n", "\n", (string) ($item['answer'] ?? '')));

            if ($question === '' || $answer === '') {
                continue;
            }

            $questions[] = [
                'question' => mb_substr($question, 0, self::MAX_QUESTION),
                'answer' => mb_substr($answer, 0, self::MAX_ANSWER),
            ];
        }

        return $questions;
    }
}
