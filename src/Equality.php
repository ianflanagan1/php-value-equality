<?php

declare(strict_types=1);

namespace IanFlanagan\PhpValueEquality;

use IanFlanagan\PhpResultType\Value;
use UnitEnum;

/**
 * The shared equality function: whether two values have the same type and hold the same data.
 * It is the only comparison of two objects, or of two arrays that hold objects, since PHP has no
 * operator that compares them by their fields without converting what the fields hold.
 *
 * The class only holds the function, since Composer autoloads classes and not functions. It has
 * no state, and nothing builds one.
 */
final readonly class Equality
{
    private function __construct()
    {
    }

    /**
     * Two arrays are equal when they have the same keys and the values under each key are equal,
     * in whatever order the keys were added. Two values, which implement Value, are equal when
     * they have the same class and their public properties are equal. Any other two are equal
     * when === says so: 0.0 equals -0.0, NAN equals nothing, and an enum case equals itself.
     *
     * Equality is defined on values alone, so the parameters take nothing else. An array or a
     * value may still hold an object that is no value, such as a DateTimeImmutable or a function,
     * which keeps its data where no property shows it. Such an object equals only the same
     * instance, so two of them are never found equal for want of anything to compare.
     *
     * A property that isn't public is left out of the comparison, so every property of a value
     * is public.
     *
     * @param  Value|UnitEnum|array<array-key, mixed>|string|int|float|bool|null  $a
     * @param  Value|UnitEnum|array<array-key, mixed>|string|int|float|bool|null  $b
     */
    public static function equal(
        Value|UnitEnum|array|string|int|float|bool|null $a,
        Value|UnitEnum|array|string|int|float|bool|null $b,
    ): bool {
        return self::same($a, $b);
    }

    /**
     * What an array or a property holds has no type until it is tested.
     */
    private static function same(mixed $a, mixed $b): bool
    {
        if (is_array($a) && is_array($b)) {
            return count($a) === count($b) && array_all(
                array: $a,
                callback: static fn (mixed $value, int|string $key): bool => array_key_exists($key, $b) && self::same(
                    a: $value,
                    b: $b[$key],
                ),
            );
        }

        if ($a instanceof Value && $b instanceof Value) {
            return $a::class === $b::class && self::same(get_object_vars($a), get_object_vars($b));
        }

        return $a === $b;
    }
}
