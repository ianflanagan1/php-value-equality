<?php

declare(strict_types=1);

namespace IanFlanagan\PhpValueEquality\Tests\Fixtures;

use IanFlanagan\PhpResultType\Value;

/**
 * A value object that holds a string, another value object and a list.
 */
final readonly class LineItem implements Value
{
    /**
     * @param  list<string>  $tags
     */
    private function __construct(
        public string $sku,
        public Money $price,
        public array $tags,
    ) {
    }

    /**
     * @param  list<string>  $tags
     */
    public static function of(string $sku, Money $price, array $tags): self
    {
        return new self(
            sku: $sku,
            price: $price,
            tags: $tags,
        );
    }
}
