<?php

declare(strict_types=1);

namespace A2ZWeb\ContentManager\Mcp\Concerns;

use A2ZWeb\ContentManager\Casts\AsQuestionList;
use A2ZWeb\ContentManager\Casts\AsSourceList;
use Illuminate\Contracts\JsonSchema\JsonSchema;

/**
 * The `sources` and `questions` parameters shared by create-post and
 * update-post: their validation rules and their JSON schema.
 */
trait HandlesPostLists
{
    /** @return array<string, string> */
    protected function postListRules(): array
    {
        return [
            'sources' => 'array|max:50',
            'sources.*' => 'array',
            'sources.*.title' => 'required|string|max:'.AsSourceList::MAX_TITLE,
            'sources.*.url' => 'required|url:http,https|max:'.AsSourceList::MAX_URL,
            'sources.*.note' => 'nullable|string|max:'.AsSourceList::MAX_NOTE,
            'questions' => 'array|max:20',
            'questions.*' => 'array',
            'questions.*.question' => 'required|string|max:'.AsQuestionList::MAX_QUESTION,
            'questions.*.answer' => 'required|string|max:'.AsQuestionList::MAX_ANSWER,
        ];
    }

    /** @return array<string, mixed> */
    protected function postListSchema(JsonSchema $schema, bool $replaces = false): array
    {
        $replace = $replaces ? ' Replaces the current list; pass [] to remove it.' : '';

        return [
            'sources' => $schema->array()
                ->items($schema->object([
                    'title' => $schema->string()->description('The document\'s name, e.g. "Code of Civil Procedure".')->required(),
                    'url' => $schema->string()->description('Its official text: the legislation portal, the court or the issuing body. http(s) only.')->required(),
                    'note' => $schema->string()->description('Optional, e.g. the articles the post relies on.'),
                ]))
                ->description('The statutes, rulings and documents the post names, shown under it and emitted as schema.org citation. List only what the text actually relies on.'.$replace),
            'questions' => $schema->array()
                ->items($schema->object([
                    'question' => $schema->string()->required(),
                    'answer' => $schema->string()->description('Plain text, no markdown: shown on the page and copied word for word into the FAQPage structured data.')->required(),
                ]))
                ->description('Optional question and answer block at the end of the post, emitted as an FAQPage. Answer only what the post itself says.'.$replace),
        ];
    }
}
