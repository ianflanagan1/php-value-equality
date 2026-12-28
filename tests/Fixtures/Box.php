<?php

declare(strict_types=1);

namespace IanFlanagan\PhpValueEquality\Tests\Fixtures;

use IanFlanagan\PhpResultType\Value;

/**
 * A value object that holds one of anything. Nothing checks what its type argument is, so it can
 * hold an object that is no value, such as PHP's DateTimeImmutable, which keeps its data out of
 * its properties.
 *
 * @template-covariant T
 */
final readonly class Box implements Value
{
    /**
     * @param  T  $held
     */
    private function __construct(public mixed $held)
    {
    }

    /**
     * @template U
     *
     * @param  U  $held
     * @return self<U>
     */
    public static function of(mixed $held): self
    {
        return new self($held);
    }
}
