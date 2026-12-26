<?php

declare(strict_types=1);

namespace IanFlanagan\PhpValueEquality\Tests\Fixtures;

use IanFlanagan\PhpResultObject\Core\Value;

/**
 * A value object that holds a scalar and an enum.
 */
final readonly class Money implements Value
{
    private function __construct(
        public int $minorUnits,
        public Currency $currency,
    ) {
    }

    public static function of(int $minorUnits, Currency $currency): self
    {
        return new self($minorUnits, $currency);
    }
}
