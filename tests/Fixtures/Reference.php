<?php

declare(strict_types=1);

namespace IanFlanagan\PhpValueEquality\Tests\Fixtures;

use IanFlanagan\PhpResultType\Value;

/**
 * A value object whose fields each hold one of two types.
 */
final readonly class Reference implements Value
{
    private function __construct(
        public int|string $number,
        public int|float $quantity,
    ) {
    }

    public static function of(int|string $number, int|float $quantity): self
    {
        return new self($number, $quantity);
    }
}
