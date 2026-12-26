<?php

declare(strict_types=1);

namespace IanFlanagan\PhpValueEquality\Tests\Fixtures;

use DateTimeImmutable;
use IanFlanagan\PhpResultObject\Core\Value;

/**
 * A value object that holds an object that is no value, which no value object should: PHP's
 * DateTimeImmutable keeps its data out of its properties.
 */
final readonly class Appointment implements Value
{
    private function __construct(public DateTimeImmutable $at)
    {
    }

    public static function at(DateTimeImmutable $at): self
    {
        return new self($at);
    }
}
