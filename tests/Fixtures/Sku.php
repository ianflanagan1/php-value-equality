<?php

declare(strict_types=1);

namespace IanFlanagan\PhpValueEquality\Tests\Fixtures;

use IanFlanagan\PhpResultObject\Core\Value;

/**
 * An ID that wraps its text, of the kind a set holds and a map is keyed by.
 */
final readonly class Sku implements Value
{
    private function __construct(public string $code)
    {
    }

    public static function of(string $code): self
    {
        return new self($code);
    }
}
