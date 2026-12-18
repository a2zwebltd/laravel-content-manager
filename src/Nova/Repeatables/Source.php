<?php

declare(strict_types=1);

namespace A2ZWeb\ContentManager\Nova\Repeatables;

use A2ZWeb\ContentManager\Casts\AsSourceList;
use Laravel\Nova\Fields\Repeater\Repeatable;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Fields\URL;
use Laravel\Nova\Http\Requests\NovaRequest;

/** One source of a post: the document's name, its official address and an optional note. */
class Source extends Repeatable
{
    public static $icon = 'link';

    /** @return array<int, mixed> */
    public function fields(NovaRequest $request): array
    {
        return [
            Text::make('Title', 'title')
                ->rules('required', 'string', 'max:'.AsSourceList::MAX_TITLE)
                ->help('The document\'s name, e.g. "Code of Civil Procedure".'),

            URL::make('URL', 'url')
                ->rules('required', 'url:http,https', 'max:'.AsSourceList::MAX_URL)
                ->help('The official text: the legislation portal, the court or the issuing body.'),

            Text::make('Note', 'note')
                ->nullable()
                ->rules('nullable', 'string', 'max:'.AsSourceList::MAX_NOTE)
                ->help('Optional, e.g. the articles the post relies on.'),
        ];
    }
}
