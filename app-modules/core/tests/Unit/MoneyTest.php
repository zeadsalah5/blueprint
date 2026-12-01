<?php

declare(strict_types=1);

use Finishing\Core\ValueObjects\Money;

it('stores whole pounds as piasters', function (): void {
    expect(Money::fromPounds(250)->piasters)->toBe(25_000);
});

it('parses decimal strings without floating point error', function (): void {
    expect(Money::fromString('1234.56')->piasters)->toBe(123_456)
        ->and(Money::fromString('0.07')->piasters)->toBe(7)
        ->and(Money::fromString('0.1')->piasters)->toBe(10)
        ->and(Money::fromString('-5.25')->piasters)->toBe(-525)
        ->and(Money::fromString('  12  ')->piasters)->toBe(1_200);
});

it('rejects anything that is not a money amount', function (string $bad): void {
    expect(fn (): Money => Money::fromString($bad))->toThrow(InvalidArgumentException::class);
})->with(['abc', '1.234', '', '1.2.3', '12,', '1e3']);

it('refuses floats at the type boundary', function (): void {
    // @phpstan-ignore-next-line argument.type - proving strict_types rejects it at runtime
    expect(fn (): Money => Money::fromPounds(10.5))->toThrow(TypeError::class);
});

it('adds and subtracts exactly', function (): void {
    $a = Money::fromString('0.1');
    $b = Money::fromString('0.2');

    // The classic float trap: 0.1 + 0.2 !== 0.3 in floating point.
    expect($a->plus($b)->piasters)->toBe(30)
        ->and($a->plus($b)->equals(Money::fromString('0.3')))->toBeTrue()
        ->and($b->minus($a)->piasters)->toBe(10);
});

it('multiplies by a whole quantity', function (): void {
    expect(Money::fromString('137.50')->times(12)->piasters)->toBe(165_000);
});

it('applies a percentage in basis points', function (): void {
    // 14% VAT on EGP 1,000.00
    expect(Money::fromPounds(1_000)->percentage(1_400)->format())->toBe('140 ج.م');
});

it('splits without losing or inventing a piaster', function (): void {
    $parts = Money::fromString('100.00')->split(3);

    expect($parts)->toHaveCount(3)
        ->and(array_sum(array_map(fn (Money $m): int => $m->piasters, $parts)))->toBe(10_000)
        ->and($parts[0]->piasters)->toBe(3_334)
        ->and($parts[2]->piasters)->toBe(3_333);
});

it('refuses a split into fewer than one part', function (): void {
    expect(fn (): array => Money::fromPounds(10)->split(0))->toThrow(InvalidArgumentException::class);
});

it('formats with western digits and the Egyptian pound suffix', function (): void {
    expect(Money::fromString('1234567.80')->format())->toBe('1,234,567.80 ج.م')
        ->and(Money::fromPounds(250)->format())->toBe('250 ج.م')
        ->and(Money::fromPounds(250)->format(withCurrency: false))->toBe('250')
        ->and(Money::fromPounds(250)->format(omitZeroFraction: false))->toBe('250.00 ج.م')
        ->and(Money::fromString('-5.25')->format())->toBe('-5.25 ج.م');
});

it('round-trips through a decimal string', function (): void {
    expect(Money::fromString('99.99')->toDecimalString())->toBe('99.99')
        ->and(Money::fromPounds(7)->toDecimalString())->toBe('7.00')
        ->and((string) Money::fromString('0.05'))->toBe('0.05');
});

it('serialises to json as integer piasters', function (): void {
    expect(json_encode(['total' => Money::fromString('12.34')]))->toBe('{"total":1234}');
});

it('reports zero and negative amounts', function (): void {
    expect(Money::zero()->isZero())->toBeTrue()
        ->and(Money::fromString('-0.01')->isNegative())->toBeTrue()
        ->and(Money::fromPounds(5)->greaterThan(Money::fromPounds(4)))->toBeTrue();
});
