<?php

declare(strict_types=1);

use App\Support\Money\Currency;

it('convertit les saisies en unités mineures sans flottant', function (?string $input, string $currency, ?int $expected): void {
    expect(Currency::toMinor($input, $currency))->toBe($expected);
})->with([
    ['15000', 'XOF', 15000],
    ['1 500 000', 'XOF', 1500000],
    ['12,50', 'EUR', 1250],
    ['12.5', 'EUR', 1250],
    ['0,07', 'EUR', 7],
    ['', 'XOF', null],
    [null, 'EUR', null],
]);

it('refuse les montants mal formés ou trop précis', function (string $input, string $currency): void {
    expect(fn () => Currency::toMinor($input, $currency))->toThrow(InvalidArgumentException::class);
})->with([['12,5', 'XOF'], ['1,234', 'EUR'], ['-5', 'XOF'], ['abc', 'EUR']]);

it('restitue la valeur éditable', function (): void {
    expect(Currency::toInput(1250, 'EUR'))->toBe('12,50')
        ->and(Currency::toInput(7, 'EUR'))->toBe('0,07')
        ->and(Currency::toInput(15000, 'XOF'))->toBe('15000')
        ->and(Currency::toInput(null, 'XOF'))->toBe('');
});
