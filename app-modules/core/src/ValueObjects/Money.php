<?php

declare(strict_types=1);

namespace Finishing\Core\ValueObjects;

use InvalidArgumentException;
use JsonSerializable;
use Stringable;

/**
 * An amount of Egyptian pounds, held as an integer number of piasters.
 *
 * CLAUDE.md: "Money = integer piasters (EGP x 100). Never floats." Every
 * constructor here takes an int, so passing a float is a TypeError under
 * strict_types rather than a silent rounding bug.
 *
 * @immutable
 */
final class Money implements JsonSerializable, Stringable
{
    private function __construct(
        public readonly int $piasters,
    ) {}

    public static function fromPiasters(int $piasters): self
    {
        return new self($piasters);
    }

    /**
     * Build from whole pounds. 250 means EGP 250.00.
     */
    public static function fromPounds(int $pounds): self
    {
        return new self($pounds * 100);
    }

    /**
     * Parse a decimal string such as "1234.56". Strings are used instead of
     * floats so no value is ever rounded on the way in.
     */
    public static function fromString(string $amount): self
    {
        $trimmed = trim($amount);

        if (! preg_match('/^(-?)(\d+)(?:[.,](\d{1,2}))?$/', $trimmed, $m)) {
            throw new InvalidArgumentException("Not a valid money amount: [{$amount}].");
        }

        $sign = $m[1] === '-' ? -1 : 1;
        $pounds = (int) $m[2];
        $fraction = str_pad($m[3] ?? '0', 2, '0', STR_PAD_RIGHT);

        return new self($sign * ($pounds * 100 + (int) $fraction));
    }

    public static function zero(): self
    {
        return new self(0);
    }

    public function plus(self $other): self
    {
        return new self($this->piasters + $other->piasters);
    }

    public function minus(self $other): self
    {
        return new self($this->piasters - $other->piasters);
    }

    /**
     * Multiply by a whole quantity, e.g. 12 square metres.
     */
    public function times(int $quantity): self
    {
        return new self($this->piasters * $quantity);
    }

    /**
     * Apply a percentage held in basis points: 1450 means 14.5%.
     * Rounds half up, so the result is still an exact integer of piasters.
     */
    public function percentage(int $basisPoints): self
    {
        return new self((int) round($this->piasters * $basisPoints / 10_000));
    }

    /**
     * Split into $parts, distributing the remainder one piaster at a time so
     * the parts always sum back to the original.
     *
     * @return list<self>
     */
    public function split(int $parts): array
    {
        if ($parts < 1) {
            throw new InvalidArgumentException('Cannot split money into fewer than one part.');
        }

        $base = intdiv($this->piasters, $parts);
        $remainder = $this->piasters - ($base * $parts);

        $result = [];
        for ($i = 0; $i < $parts; $i++) {
            $result[] = new self($base + ($i < abs($remainder) ? ($remainder <=> 0) : 0));
        }

        return $result;
    }

    public function isZero(): bool
    {
        return $this->piasters === 0;
    }

    public function isNegative(): bool
    {
        return $this->piasters < 0;
    }

    public function equals(self $other): bool
    {
        return $this->piasters === $other->piasters;
    }

    public function greaterThan(self $other): bool
    {
        return $this->piasters > $other->piasters;
    }

    /**
     * Decimal string, never a float: "1234.56".
     */
    public function toDecimalString(): string
    {
        $sign = $this->piasters < 0 ? '-' : '';
        $abs = abs($this->piasters);

        return $sign.intdiv($abs, 100).'.'.str_pad((string) ($abs % 100), 2, '0', STR_PAD_LEFT);
    }

    /**
     * Human-readable amount. Western digits by default, as the design system
     * requires, with a thousands separator and the Egyptian pound suffix.
     */
    public function format(bool $withCurrency = true, bool $omitZeroFraction = true): string
    {
        $sign = $this->piasters < 0 ? '-' : '';
        $abs = abs($this->piasters);
        $pounds = number_format(intdiv($abs, 100), 0, '.', ',');
        $fraction = $abs % 100;

        $amount = $omitZeroFraction && $fraction === 0
            ? $pounds
            : $pounds.'.'.str_pad((string) $fraction, 2, '0', STR_PAD_LEFT);

        return $sign.$amount.($withCurrency ? ' ج.م' : '');
    }

    public function __toString(): string
    {
        return $this->toDecimalString();
    }

    public function jsonSerialize(): int
    {
        return $this->piasters;
    }
}
