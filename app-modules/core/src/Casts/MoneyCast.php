<?php

declare(strict_types=1);

namespace Finishing\Core\Casts;

use Finishing\Core\ValueObjects\Money;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

/**
 * Casts an integer piasters column to a Money value object.
 *
 * Usage: protected function casts(): array { return ['total' => MoneyCast::class]; }
 *
 * @implements CastsAttributes<Money|null, Money|int|string|null>
 */
final class MoneyCast implements CastsAttributes
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function get(Model $model, string $key, mixed $value, array $attributes): ?Money
    {
        if ($value === null) {
            return null;
        }

        if (! is_int($value) && ! (is_string($value) && ctype_digit(ltrim($value, '-')))) {
            throw new InvalidArgumentException(
                "Column [{$key}] on ".$model::class." must hold integer piasters, got ".get_debug_type($value).'.'
            );
        }

        return Money::fromPiasters((int) $value);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function set(Model $model, string $key, mixed $value, array $attributes): ?int
    {
        if ($value === null) {
            return null;
        }

        if ($value instanceof Money) {
            return $value->piasters;
        }

        if (is_int($value)) {
            return $value;
        }

        if (is_string($value)) {
            return Money::fromString($value)->piasters;
        }

        throw new InvalidArgumentException(
            "Column [{$key}] on ".$model::class.' only accepts Money, int piasters or a decimal string, got '
            .get_debug_type($value).'. Floats are never accepted.'
        );
    }
}
