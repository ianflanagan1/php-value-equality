<?php

declare(strict_types=1);

namespace IanFlanagan\PhpValueEquality\Testing;

use IanFlanagan\PhpResultType\Value;
use IanFlanagan\PhpTestOnly\TestOnly;
use IanFlanagan\PhpValueEquality\Equality;
use PHPUnit\Framework\Assert;
use PHPUnit\Framework\ExpectationFailedException;
use PHPUnit\Util\Exporter;
use SebastianBergmann\Comparator\ComparisonFailure;
use UnitEnum;

/**
 * The shared equality assertion: the one way a test compares two objects, or two arrays that
 * hold objects, so that a test and the code it tests mean the same thing by equal.
 *
 * The class only holds the function, since Composer autoloads classes and not functions.
 */
#[TestOnly]
final readonly class EqualityAssertion
{
    private function __construct()
    {
    }

    /**
     * Passes when the shared equality function finds the two values equal, and otherwise fails
     * the test with both values, which PHPUnit shows as its diff of the two.
     *
     * @param  Value|UnitEnum|array<array-key, mixed>|string|int|float|bool|null  $expected
     * @param  Value|UnitEnum|array<array-key, mixed>|string|int|float|bool|null  $actual
     */
    public static function assertEqual(
        Value|UnitEnum|array|string|int|float|bool|null $expected,
        Value|UnitEnum|array|string|int|float|bool|null $actual,
    ): void {
        $equal = Equality::equal($expected, $actual);
        if (! $equal) {
            throw new ExpectationFailedException(
                'Failed asserting that two values are equal.',
                new ComparisonFailure(
                    $expected,
                    $actual,
                    Exporter::export($expected),
                    Exporter::export($actual),
                ),
            );
        }

        // PHPUnit counts assertions only through its own, and calls a test that makes none risky.
        Assert::assertThat($equal, Assert::isTrue());
    }
}
