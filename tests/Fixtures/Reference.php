<?php

declare(strict_types=1);

namespace IanFlanagan\PhpValueEquality\Tests\Fixtures;

use IanFlanagan\PhpResultObject\Core\Value;

/**
 * A value object whose fields each hold one of two types.
 */
final readonly class Reference implements Value
{
    private function __construct(
        public int|string $number,
        public ?bool $confirmed,
    ) {
    }

    public static function of(int|string $number, ?bool $confirmed): self
    {
        return new self($number, $confirmed);
    }
}
