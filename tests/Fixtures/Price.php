<?php

declare(strict_types=1);

namespace IanFlanagan\PhpValueEquality\Tests\Fixtures;

use IanFlanagan\PhpResultObject\Core\Value;

/**
 * A value object with the same fields as Money, and another class.
 */
final readonly class Price implements Value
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
