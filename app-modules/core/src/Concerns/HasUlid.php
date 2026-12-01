<?php

declare(strict_types=1);

namespace Finishing\Core\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

/**
 * Gives a model a public ULID alongside its internal auto-increment id.
 *
 * CLAUDE.md: "Every table: bigint id + ulid (used in public URLs/APIs)". The
 * ulid is the route key, so a URL never leaks how many leads or projects
 * exist, while joins and foreign keys keep using the cheap integer id.
 *
 * @phpstan-require-extends \Illuminate\Database\Eloquent\Model
 */
trait HasUlid
{
    public static function bootHasUlid(): void
    {
        static::creating(function (object $model): void {
            /** @var \Illuminate\Database\Eloquent\Model $model */
            $column = $model->getUlidColumn();

            if (blank($model->getAttribute($column))) {
                $model->setAttribute($column, (string) Str::ulid());
            }
        });
    }

    public function getUlidColumn(): string
    {
        return 'ulid';
    }

    /**
     * Public URLs and API routes bind on the ulid, never the id.
     */
    public function getRouteKeyName(): string
    {
        return $this->getUlidColumn();
    }

    /**
     * @param  Builder<covariant \Illuminate\Database\Eloquent\Model>  $query
     * @return Builder<covariant \Illuminate\Database\Eloquent\Model>
     */
    public function scopeWhereUlid(Builder $query, string $ulid): Builder
    {
        return $query->where($this->getUlidColumn(), $ulid);
    }
}
