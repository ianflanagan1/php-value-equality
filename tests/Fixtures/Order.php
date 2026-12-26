<?php

declare(strict_types=1);

namespace IanFlanagan\PhpValueEquality\Tests\Fixtures;

use IanFlanagan\PhpResultObject\Core\Value;

/**
 * A value object that holds a list of value objects and a map of them.
 */
final readonly class Order implements Value
{
    /**
     * @param  list<LineItem>  $items
     * @param  array<string, Money>  $totalsByRegion
     */
    private function __construct(
        public array $items,
        public array $totalsByRegion,
    ) {
    }

    /**
     * @param  list<LineItem>  $items
     * @param  array<string, Money>  $totalsByRegion
     */
    public static function of(array $items, array $totalsByRegion): self
    {
        return new self($items, $totalsByRegion);
    }
}
