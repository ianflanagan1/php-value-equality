<?php

declare(strict_types=1);

namespace IanFlanagan\PhpValueEquality\Tests\Fixtures;

use IanFlanagan\PhpResultObject\Core\Value;

/**
 * A value object that holds a float its factory method doesn't test, which no value object
 * should: it may hold NAN.
 */
final readonly class Reading implements Value
{
    private function __construct(public float $level)
    {
    }

    public static function of(float $level): self
    {
        return new self($level);
    }
}
