<?php

declare(strict_types=1);

namespace IanFlanagan\PhpValueEquality\Tests\Fixtures;

use IanFlanagan\PhpResultObject\Core\Value;

/**
 * A value object that holds a sealed union.
 */
final readonly class Drawing implements Value
{
    private function __construct(public Shape $shape)
    {
    }

    public static function of(Shape $shape): self
    {
        return new self($shape);
    }
}
