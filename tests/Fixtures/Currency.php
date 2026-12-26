<?php

declare(strict_types=1);

namespace IanFlanagan\PhpValueEquality\Tests\Fixtures;

/**
 * An enum whose cases have values.
 */
enum Currency: string
{
    case Eur = 'EUR';
    case Usd = 'USD';
}
