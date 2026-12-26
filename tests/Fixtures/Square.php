<?php

declare(strict_types=1);

namespace IanFlanagan\PhpValueEquality\Tests\Fixtures;

final readonly class Square implements Shape
{
    private function __construct(public int $size)
    {
    }

    public static function of(int $size): self
    {
        return new self($size);
    }
}
