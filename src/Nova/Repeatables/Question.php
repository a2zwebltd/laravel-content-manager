<?php

declare(strict_types=1);

namespace A2ZWeb\ContentManager\Nova\Repeatables;

use A2ZWeb\ContentManager\Casts\AsQuestionList;
use Laravel\Nova\Fields\Repeater\Repeatable;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Fields\Textarea;
use Laravel\Nova\Http\Requests\NovaRequest;

/** One question and its answer, shown at the end of the post and emitted as an FAQPage. */
class Question extends Repeatable
{
    public static $icon = 'question-mark-circle';

    /** @return array<int, mixed> */
    public function fields(NovaRequest $request): array
    {
        return [
            Text::make('Question', 'question')
                ->rules('required', 'string', 'max:'.AsQuestionList::MAX_QUESTION),

            Textarea::make('Answer', 'answer')
                ->rules('required', 'string', 'max:'.AsQuestionList::MAX_ANSWER)
                ->help('Plain text, no markdown: the page and the FAQPage structured data show it word for word.'),
        ];
    }
}
