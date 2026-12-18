<?php

declare(strict_types=1);

namespace A2ZWeb\ContentManager\Nova;

use A2ZWeb\ContentManager\Nova\Presets\JsonListPreset;
use A2ZWeb\ContentManager\Nova\Presets\SafeMarkdownPreset;
use A2ZWeb\ContentManager\Nova\Repeatables\Question;
use A2ZWeb\ContentManager\Nova\Repeatables\Source;
use A2ZWeb\ContentManager\Support\Models;
use Illuminate\Database\Eloquent\Model;
use Laravel\Nova\Fields\BelongsToMany;
use Laravel\Nova\Fields\Boolean;
use Laravel\Nova\Fields\DateTime;
use Laravel\Nova\Fields\ID;
use Laravel\Nova\Fields\Image;
use Laravel\Nova\Fields\Markdown;
use Laravel\Nova\Fields\MorphToMany;
use Laravel\Nova\Fields\Repeater;
use Laravel\Nova\Fields\Slug;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Fields\Textarea;
use Laravel\Nova\Http\Requests\NovaRequest;

class BlogPost extends Resource
{
    /** @var class-string<Model> */
    public static $model = \A2ZWeb\ContentManager\Models\BlogPost::class;

    public static $title = 'title';

    public static $search = ['id', 'title', 'slug', 'intro', 'content'];

    public static function newModel()
    {
        $model = Models::blogPost();

        return new $model;
    }

    /** @return array<int, mixed> */
    public function fields(NovaRequest $request): array
    {
        return [
            ID::make()->sortable(),

            DateTime::make('Published At', 'published_at')
                ->default(now())
                ->sortable(),

            Boolean::make('Promoted', 'is_promoted'),

            Text::make('Title')
                ->rules('required', 'max:255')
                ->sortable(),

            Slug::make('Slug')
                ->from('Title')
                ->rules('required')
                ->hideFromIndex(),

            Text::make('Subtitle')
                ->rules('max:255')
                ->hideFromIndex(),

            Textarea::make('Intro', 'intro')
                ->hideFromIndex(),

            Markdown::make('Content', 'content')
                // Previewed without raw HTML: content can be written over /mcp/content.
                ->preset('safe', SafeMarkdownPreset::class)
                ->hideFromIndex(),

            Text::make('YouTube Embed', 'youtube_embed')
                ->hideFromIndex(),

            // Stored through the media library so the admin upload and whatever
            // the front end renders are the same file. A plain disk-backed
            // Image field would write somewhere nothing reads.
            Image::make('Featured Image', 'featured_image')
                ->store(function (NovaRequest $request, $model) {
                    $model->addMediaFromRequest('featured_image')
                        ->toMediaCollection((string) config('content-manager.media.collection', 'main'));

                    // A new image leaves the post itself clean, so no updated
                    // event fires and cached pages keep the old one. Nova runs a
                    // returned closure after the save, once the post exists, so
                    // announcing there is safe when creating a post as well.
                    return fn () => $model->announceContentChange();
                })
                ->preview(fn ($value, $disk, $model) => $model?->getFirstMediaUrl('main', 'preview') ?: null)
                ->thumbnail(fn ($value, $disk, $model) => $model?->getFirstMediaUrl('main', 'thumb') ?: null)
                ->delete(function (NovaRequest $request, $model) {
                    $model->clearMediaCollection((string) config('content-manager.media.collection', 'main'));

                    // Nova saves the post after this, but nothing on it changed,
                    // so the removal would go unannounced. Only an existing post
                    // has an image to delete, so announcing here is safe.
                    $model->announceContentChange();

                    return true;
                })
                ->hideFromIndex(),

            ...$this->listFields(),

            BelongsToMany::make('Categories', 'categories', ContentCategory::class),

            MorphToMany::make('Tags', 'tags', Tag::class),

            Text::make('META Title', 'meta_title')
                ->rules('max:255')
                ->hideFromIndex(),

            Textarea::make('META Description', 'meta_description')
                ->hideFromIndex(),

            Text::make('META Keywords', 'meta_keywords')
                ->hideFromIndex(),

            DateTime::make('Created At')
                ->hideWhenCreating()
                ->hideWhenUpdating()
                ->hideFromIndex()
                ->sortable(),

            DateTime::make('Updated At')
                ->hideWhenCreating()
                ->hideWhenUpdating()
                ->hideFromIndex(),

            Text::make('UUID')
                ->onlyOnDetail()
                ->hideWhenCreating()
                ->readonly()
                ->copyable(),
        ];
    }

    /**
     * Sources and the question and answer block, as repeaters stored as plain
     * JSON lists. Nova added the Repeater field in 4.28; on an older Nova the
     * two lists stay editable over MCP only.
     *
     * @return array<int, mixed>
     */
    protected function listFields(): array
    {
        if (! class_exists(Repeater::class)) {
            return [];
        }

        return [
            Repeater::make('Sources', 'sources')
                ->repeatables([Source::make()])
                ->preset(new JsonListPreset)
                ->help('The statutes, rulings and documents the post names, linked to their official text. Shown under the post and emitted as citation in the structured data.')
                ->hideFromIndex(),

            Repeater::make('Questions & answers', 'questions')
                ->repeatables([Question::make()])
                ->preset(new JsonListPreset)
                ->help('Optional. Shown at the end of the post and emitted as an FAQPage; only what is shown goes into the structured data.')
                ->hideFromIndex(),
        ];
    }

    /** @return array<int, mixed> */
    public function cards(NovaRequest $request): array
    {
        return [];
    }

    /** @return array<int, mixed> */
    public function filters(NovaRequest $request): array
    {
        return [];
    }

    /** @return array<int, mixed> */
    public function lenses(NovaRequest $request): array
    {
        return [];
    }

    /** @return array<int, mixed> */
    public function actions(NovaRequest $request): array
    {
        return [];
    }
}
