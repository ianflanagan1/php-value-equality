<?php

declare(strict_types=1);

namespace IanFlanagan\PhpValueEquality\Core;

use IanFlanagan\PhpResultObject\Core\Failure;
use IanFlanagan\PhpResultObject\Core\Results;
use IanFlanagan\PhpResultObject\Core\ResultUnion;
use IanFlanagan\PhpResultObject\Core\Success;
use IanFlanagan\PhpResultObject\Core\Value;
use NoDiscard;
use UnitEnum;

/**
 * The shared key function: a string that two values have in common exactly when
 * Equality::equal() finds them equal. The shared collection types find a member or a key by it,
 * since PHP finds nothing by its fields: an array's keys are integers and strings alone.
 *
 * The class only holds the function, since Composer autoloads classes and not functions. It has
 * no state, and nothing builds one.
 */
final readonly class Key
{
    private function __construct()
    {
    }

    /**
     * Returns a Success holding the value's key, or a Failure holding why it has none. It reads what Equality::equal() reads: a
     * value's public properties, and never through reflection.
     *
     * A key says its value's type and then its data, each part with its length or an end mark, so
     * that no two values that differ run together to one text:
     *
     * - null is "n", and a boolean "b1" or "b0";
     * - an integer is "i", its digits and ";";
     * - a float is "f" and its eight bytes, big-endian, in hexadecimal, with -0.0 as 0.0, which it
     *   equals;
     * - a string is "s", its length in bytes, ":" and its bytes;
     * - an enum case is "e", its enum's name and its own, each as a string is;
     * - a value, which implements Value, is "o", its class's name as a string is, and its public
     *   properties as an array is;
     * - an array is "a", its count, ":" and each of its keys with the key of the value under it:
     *   the integer keys in order and then the string keys in order of their bytes. So the order
     *   in which a map was filled doesn't count, and a list has the key of the map with its
     *   positions as keys, as equal() finds the two equal.
     *
     * Every key starts with a letter, so PHP never turns one into an integer when it is an
     * array's key.
     *
     * A value has no key when it holds, at any depth, something equality doesn't compare by its
     * data: an object that is no value and no enum case, or a resource, which equal only the
     * same instance, or NAN, which equals nothing.
     *
     * @param  Value|UnitEnum|array<array-key, mixed>|string|int|float|bool|null  $value
     * @return ResultUnion<string, KeyError>
     */
    #[NoDiscard]
    public static function of(Value|UnitEnum|array|string|int|float|bool|null $value): ResultUnion
    {
        return self::keyOf($value);
    }

    /**
     * What an array or a property holds has no type until it is tested.
     *
     * @return ResultUnion<string, KeyError>
     */
    private static function keyOf(mixed $value): ResultUnion
    {
        if ($value === null) {
            return Success::of('n');
        }

        if (is_bool($value)) {
            return Success::of($value ? 'b1' : 'b0');
        }

        if (is_int($value)) {
            return Success::of(self::ofInteger($value));
        }

        if (is_float($value)) {
            return self::ofFloat($value);
        }

        if (is_string($value)) {
            return Success::of(self::ofString($value));
        }

        if (is_array($value)) {
            return self::ofArray($value);
        }

        if ($value instanceof UnitEnum) {
            return Success::of('e' . self::ofString($value::class) . self::ofString($value->name));
        }

        if ($value instanceof Value) {
            $properties = self::ofArray(get_object_vars($value));

            return Results::isSuccess($properties)
                ? Success::of('o' . self::ofString($value::class) . $properties->value)
                : $properties;
        }

        return Failure::of(KeyError::NotAValue);
    }

    private static function ofInteger(int $value): string
    {
        return 'i' . $value . ';';
    }

    /**
     * @return ResultUnion<string, KeyError>
     */
    private static function ofFloat(float $value): ResultUnion
    {
        if (is_nan($value)) {
            return Failure::of(KeyError::NotANumber);
        }

        // -0.0 === 0.0, and the two have different bytes.
        return Success::of('f' . bin2hex(pack('E', $value === 0.0 ? 0.0 : $value)));
    }

    private static function ofString(string $value): string
    {
        return 's' . strlen($value) . ':' . $value;
    }

    /**
     * @param  array<array-key, mixed>  $value
     * @return ResultUnion<string, KeyError>
     */
    private static function ofArray(array $value): ResultUnion
    {
        $underIntegers = [];
        $underStrings = [];
        foreach ($value as $key => $element) {
            $elementKey = self::keyOf($element);
            if (! Results::isSuccess($elementKey)) {
                return $elementKey;
            }

            if (is_int($key)) {
                $underIntegers[$key] = self::ofInteger($key) . $elementKey->value;
            } else {
                $underStrings[$key] = self::ofString($key) . $elementKey->value;
            }
        }

        // A list's keys are in order already.
        if (! array_is_list($value)) {
            ksort($underIntegers, SORT_NUMERIC);
            ksort($underStrings, SORT_STRING);
        }

        return Success::of('a' . count($value) . ':' . implode(separator: '', array: $underIntegers) . implode(separator: '', array: $underStrings));
    }
}
