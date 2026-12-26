<?php

declare(strict_types=1);

namespace IanFlanagan\PhpValueEquality\Tests\Fixtures;

/**
 * A class with the form of a value object that doesn't implement Value, so it is no value.
 */
final readonly class Unmarked
{
    private function __construct(public int $size)
    {
    }

    public static function of(int $size): self
    {
        return new self($size);
    }
}
