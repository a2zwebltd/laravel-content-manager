<?php

declare(strict_types=1);

namespace A2ZWeb\ContentManager\Nova\Presets;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Laravel\Nova\Fields\Field;
use Laravel\Nova\Fields\FieldCollection;
use Laravel\Nova\Fields\Repeater\Presets\Preset;
use Laravel\Nova\Fields\Repeater\RepeatableCollection;
use Laravel\Nova\Http\Requests\NovaRequest;
use Laravel\Nova\Support\Fluent;

/**
 * Stores a one-type Repeater as a plain JSON list of its fields' values.
 *
 * Nova's own JSON preset wraps every row as `{type, fields: {...}}`, which
 * would make that wrapper the storage format the MCP tools, the casts and the
 * front end all have to read. Here a row is stored as its values only
 * (`{title, url, note}`), the same shape an agent sends over `/mcp/content`.
 */
class JsonListPreset implements Preset
{
    /**
     * @param  Model|Fluent  $model
     */
    public function set(
        NovaRequest $request,
        string $requestAttribute,
        $model,
        string $attribute,
        RepeatableCollection $repeatables,
        string|int|null $uniqueField
    ): callable {
        $rows = collect($request->input($requestAttribute, []))
            ->values()
            ->map(function ($row, int $index) use ($request, $requestAttribute, $repeatables): array {
                $repeatable = $repeatables->findByKey($row['type'] ?? null) ?? $repeatables->first();
                $data = new Fluent;

                FieldCollection::make($repeatable->fields($request))
                    ->withoutUnfillable()
                    ->withoutMissingValues()
                    ->each(static fn (Field $field) => $field->fillInto(
                        $request,
                        $data,
                        $field->attribute,
                        "{$requestAttribute}.{$index}.fields.{$field->attribute}",
                    ));

                return $data->getAttributes();
            })
            ->all();

        $model->setAttribute($attribute, $rows);

        return static function (): void {};
    }

    /**
     * @param  Model|Fluent  $model
     */
    public function get(NovaRequest $request, $model, string $attribute, RepeatableCollection $repeatables): Collection
    {
        $key = $repeatables->first()::key();

        return RepeatableCollection::make($model->{$attribute} ?? [])
            ->map(static fn ($row) => $repeatables->newRepeatableByKey($key, (array) $row));
    }
}
