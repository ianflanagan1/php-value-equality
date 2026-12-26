<?php

declare(strict_types=1);

namespace IanFlanagan\PhpValueEquality\Tests\Fixtures;

use IanFlanagan\PhpResultObject\Core\Value;

/**
 * A sealed union, whose two variants have the same fields.
 *
 * @phpstan-sealed Circle|Square
 */
interface Shape extends Value
{
}
