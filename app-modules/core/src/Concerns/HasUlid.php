<?php

declare(strict_types=1);

namespace Finishing\Core\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Gives a model a public ULID alongside its internal auto-increment id.
 *
 * CLAUDE.md: "Every table: bigint id + ulid (used in public URLs/APIs)". The
 * ulid is the route key, so a URL never leaks how many leads or projects
 * exist, while joins and foreign keys keep using the cheap integer id.
 *
 * @phpstan-require-extends Model
 */
trait HasUlid
{
    /**
     * Static rather than an instance method so the boot closure can read it
     * without the model's concrete type being known inside the trait.
     * Override in a model whose column is named differently.
     */
    public static function ulidColumn(): string
    {
        return 'ulid';
    }

    public static function bootHasUlid(): void
    {
        $column = static::ulidColumn();

        static::creating(static function (Model $model) use ($column): void {
            if (blank($model->getAttribute($column))) {
                $model->setAttribute($column, (string) Str::ulid());
            }
        });
    }

    /**
     * Public URLs and API routes bind on the ulid, never the id.
     */
    public function getRouteKeyName(): string
    {
        return static::ulidColumn();
    }

    /**
     * @param  Builder<Model>  $query
     * @return Builder<Model>
     */
    public function scopeWhereUlid(Builder $query, string $ulid): Builder
    {
        return $query->where(static::ulidColumn(), $ulid);
    }
}
