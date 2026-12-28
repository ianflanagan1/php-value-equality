<?php

declare(strict_types=1);

namespace IanFlanagan\PhpValueEquality;

use IanFlanagan\PhpResultType\Failure;
use IanFlanagan\PhpResultType\Success;
use IanFlanagan\PhpResultType\Value;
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
     * @return Success<string>|Failure<KeyError>
     */
    public static function of(Value|UnitEnum|array|string|int|float|bool|null $value): Success|Failure
    {
        return self::keyOf($value);
    }

    /**
     * What an array or a property holds has no type until it is tested.
     *
     * @return Success<string>|Failure<KeyError>
     */
    private static function keyOf(mixed $value): Success|Failure
    {
        return match (true) {
            $value === null => Success::of('n'),
            is_bool($value) => Success::of($value ? 'b1' : 'b0'),
            is_int($value) => Success::of(self::ofInteger($value)),
            is_float($value) => self::ofFloat($value),
            is_string($value) => Success::of(self::ofString($value)),
            is_array($value) => self::ofArray($value),
            $value instanceof UnitEnum => Success::of(
                'e' . self::ofString($value::class) . self::ofString($value->name),
            ),
            $value instanceof Value => self::ofValue($value),
            default => Failure::of(KeyError::NotAValue),
        };
    }

    /**
     * @return Success<string>|Failure<KeyError>
     */
    private static function ofValue(Value $value): Success|Failure
    {
        $properties = self::ofArray(get_object_vars($value));

        return $properties instanceof Success
            ? Success::of('o' . self::ofString($value::class) . $properties->value)
            : $properties;
    }

    private static function ofInteger(int $value): string
    {
        return 'i' . $value . ';';
    }

    /**
     * @return Success<string>|Failure<KeyError>
     */
    private static function ofFloat(float $value): Success|Failure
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
     * @return Success<string>|Failure<KeyError>
     */
    private static function ofArray(array $value): Success|Failure
    {
        $underIntegers = [];
        $underStrings = [];
        foreach ($value as $key => $element) {
            $elementKey = self::keyOf($element);
            if (! $elementKey instanceof Success) {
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

        return Success::of(
            'a' . count($value) . ':' . implode(separator: '', array: $underIntegers) . implode(
                separator: '',
                array: $underStrings,
            ),
        );
    }
}
