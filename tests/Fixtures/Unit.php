<?php

declare(strict_types=1);

namespace IanFlanagan\PhpValueEquality\Tests\Fixtures;

/**
 * An enum whose cases have no values.
 */
enum Unit
{
    case Each;
    case Kilogram;
}
