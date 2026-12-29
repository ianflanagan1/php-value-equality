<?php

declare(strict_types=1);

namespace IanFlanagan\PhpValueEquality\Tests;

use Closure;
use DateTimeImmutable;
use IanFlanagan\PhpResultType\Failure;
use IanFlanagan\PhpResultType\Success;
use IanFlanagan\PhpResultType\Value;
use IanFlanagan\PhpValueEquality\Equality;
use IanFlanagan\PhpValueEquality\Key;
use IanFlanagan\PhpValueEquality\KeyError;
use IanFlanagan\PhpValueEquality\Testing\EqualityAssertion;
use IanFlanagan\PhpValueEquality\Tests\Fixtures\Box;
use IanFlanagan\PhpValueEquality\Tests\Fixtures\Circle;
use IanFlanagan\PhpValueEquality\Tests\Fixtures\Currency;
use IanFlanagan\PhpValueEquality\Tests\Fixtures\Drawing;
use IanFlanagan\PhpValueEquality\Tests\Fixtures\LineItem;
use IanFlanagan\PhpValueEquality\Tests\Fixtures\Money;
use IanFlanagan\PhpValueEquality\Tests\Fixtures\Order;
use IanFlanagan\PhpValueEquality\Tests\Fixtures\Price;
use IanFlanagan\PhpValueEquality\Tests\Fixtures\Reading;
use IanFlanagan\PhpValueEquality\Tests\Fixtures\Reference;
use IanFlanagan\PhpValueEquality\Tests\Fixtures\Square;
use IanFlanagan\PhpValueEquality\Tests\Fixtures\Unit;
use IanFlanagan\PhpValueEquality\Tests\Fixtures\Unmarked;
use PHPUnit\Framework\TestCase;
use UnitEnum;

/**
 * The tests named test_it_agrees_that_… hold the key function to the shared equality function:
 * each takes the pairs of the test of that name in EqualityTest, and passes only when the two
 * keys are the same for a pair equal() finds equal and differ for a pair it finds unequal. A pair
 * added to one file is added to the other, which the equality-pairs tags in both mark.
 */
final class KeyTest extends TestCase
{
    // Every pair EqualityTest compares, and more of the values that have no key.
    // COUPLED:equality-pairs: key
    public function test_it_agrees_that_a_scalar_equals_the_same_scalar(): void
    {
        $this->assertOneKey(a: 7, b: 7);
        $this->assertOneKey(a: 1.5, b: 1.5);
        $this->assertOneKey(a: true, b: true);
        $this->assertOneKey(a: null, b: null);
    }

    public function test_it_agrees_that_a_scalar_differs_from_another_of_its_type(): void
    {
        $this->assertTwoKeys(a: 7, b: 8);
        $this->assertTwoKeys(a: 1.5, b: 1.25);
        $this->assertTwoKeys(a: true, b: false);
    }

    public function test_it_agrees_that_a_string_equals_the_same_string(): void
    {
        $this->assertOneKey('sale', 'sale');
    }

    public function test_it_agrees_that_a_string_differs_from_another_string(): void
    {
        $this->assertTwoKeys('sale', 'Sale');
    }

    public function test_it_agrees_that_two_strings_that_read_as_the_same_number_differ(): void
    {
        $this->assertTwoKeys('1e3', '1000');
        $this->assertTwoKeys('1', '01');
        $this->assertTwoKeys('abc', ' abc');
    }

    public function test_it_agrees_that_an_integer_a_float_and_a_string_of_the_same_number_all_differ(): void
    {
        $this->assertTwoKeys(a: 1, b: 1.0);
        $this->assertTwoKeys(a: 1, b: '1');
        $this->assertTwoKeys(a: 1.0, b: '1');
    }

    public function test_it_agrees_that_null_differs_from_every_empty_value(): void
    {
        $this->assertTwoKeys(a: null, b: false);
        $this->assertTwoKeys(a: null, b: 0);
        $this->assertTwoKeys(a: null, b: '');
        $this->assertTwoKeys(a: null, b: []);
    }

    public function test_it_agrees_that_zero_equals_negative_zero(): void
    {
        $this->assertOneKey(a: 0.0, b: -0.0);
    }

    public function test_a_float_that_is_not_a_number_has_no_key_since_it_equals_nothing_not_even_itself(): void
    {
        $this->assertFalse(Equality::equal(NAN, NAN));

        EqualityAssertion::assertEqual(Failure::of(KeyError::NotANumber), Key::of(NAN));
        EqualityAssertion::assertEqual(Failure::of(KeyError::NotANumber), Key::of([NAN]));
        EqualityAssertion::assertEqual(
            expected: Failure::of(KeyError::NotANumber),
            actual: Key::of(['reading' => [1.5, NAN]]),
        );
        EqualityAssertion::assertEqual(Failure::of(KeyError::NotANumber), Key::of(Reading::of(NAN)));
        EqualityAssertion::assertEqual(Failure::of(KeyError::NotANumber), Key::of([Reading::of(NAN)]));
    }

    public function test_it_agrees_that_an_enum_case_equals_itself(): void
    {
        $this->assertOneKey(Currency::Eur, Currency::Eur);
        $this->assertOneKey(Unit::Each, Unit::Each);
    }

    public function test_it_agrees_that_an_enum_case_differs_from_another_case(): void
    {
        $this->assertTwoKeys(Currency::Eur, Currency::Usd);
        $this->assertTwoKeys(Unit::Each, Unit::Kilogram);
    }

    public function test_it_agrees_that_an_enum_case_differs_from_the_value_it_holds(): void
    {
        $this->assertTwoKeys(Currency::Eur, 'EUR');
    }

    public function test_it_agrees_that_two_instances_of_one_class_with_equal_fields_are_equal(): void
    {
        $this->assertOneKey(
            a: Money::of(minorUnits: 500, currency: Currency::Eur),
            b: Money::of(minorUnits: 500, currency: Currency::Eur),
        );
    }

    public function test_it_agrees_that_two_instances_that_differ_in_one_field_differ(): void
    {
        $this->assertTwoKeys(
            a: Money::of(minorUnits: 500, currency: Currency::Eur),
            b: Money::of(minorUnits: 501, currency: Currency::Eur),
        );
        $this->assertTwoKeys(
            a: Money::of(minorUnits: 500, currency: Currency::Eur),
            b: Money::of(minorUnits: 500, currency: Currency::Usd),
        );
    }

    public function test_it_agrees_that_two_classes_with_the_same_fields_differ(): void
    {
        $this->assertTwoKeys(
            a: Money::of(minorUnits: 500, currency: Currency::Eur),
            b: Price::of(minorUnits: 500, currency: Currency::Eur),
        );
    }

    public function test_it_agrees_that_two_instances_whose_string_fields_read_as_the_same_number_differ(): void
    {
        $price = Money::of(minorUnits: 500, currency: Currency::Eur);

        $this->assertTwoKeys(
            a: LineItem::of(
                sku: '1e3',
                price: $price,
                tags: [],
            ),
            b: LineItem::of(
                sku: '1000',
                price: $price,
                tags: [],
            ),
        );
    }

    public function test_it_agrees_that_two_instances_whose_fields_hold_the_same_number_as_different_types_differ(): void
    {
        $this->assertTwoKeys(
            a: Reference::of(number: 1, quantity: 1),
            b: Reference::of(number: '1', quantity: 1),
        );
        $this->assertTwoKeys(
            a: Reference::of(number: 1, quantity: 1),
            b: Reference::of(number: 1, quantity: 1.0),
        );
    }

    public function test_it_agrees_that_two_instances_holding_equal_value_objects_are_equal(): void
    {
        $this->assertOneKey(
            a: LineItem::of(
                sku: 'A1',
                price: Money::of(minorUnits: 500, currency: Currency::Eur),
                tags: ['new', 'sale'],
            ),
            b: LineItem::of(
                sku: 'A1',
                price: Money::of(minorUnits: 500, currency: Currency::Eur),
                tags: ['new', 'sale'],
            ),
        );
    }

    public function test_it_agrees_that_two_instances_holding_value_objects_that_differ_differ(): void
    {
        $this->assertTwoKeys(
            a: LineItem::of(
                sku: 'A1',
                price: Money::of(minorUnits: 500, currency: Currency::Eur),
                tags: ['new', 'sale'],
            ),
            b: LineItem::of(
                sku: 'A1',
                price: Money::of(minorUnits: 500, currency: Currency::Usd),
                tags: ['new', 'sale'],
            ),
        );
    }

    public function test_it_agrees_that_two_instances_holding_the_same_list_in_another_order_differ(): void
    {
        $price = Money::of(minorUnits: 500, currency: Currency::Eur);

        $this->assertTwoKeys(
            a: LineItem::of(
                sku: 'A1',
                price: $price,
                tags: ['new', 'sale'],
            ),
            b: LineItem::of(
                sku: 'A1',
                price: $price,
                tags: ['sale', 'new'],
            ),
        );
    }

    public function test_it_agrees_that_an_object_differs_from_a_value_that_is_not_an_object(): void
    {
        $money = Money::of(minorUnits: 500, currency: Currency::Eur);

        $this->assertTwoKeys(
            a: $money,
            b: ['minorUnits' => 500, 'currency' => Currency::Eur],
        );
        $this->assertTwoKeys(
            a: ['minorUnits' => 500, 'currency' => Currency::Eur],
            b: $money,
        );
        $this->assertTwoKeys(a: $money, b: null);
        $this->assertTwoKeys(a: 500, b: $money);
    }

    public function test_it_agrees_that_two_values_of_one_variant_of_a_sealed_union_with_equal_fields_are_equal(): void
    {
        $this->assertOneKey(Circle::of(3), Circle::of(3));
        $this->assertOneKey(Drawing::of(Square::of(3)), Drawing::of(Square::of(3)));
    }

    public function test_it_agrees_that_two_values_of_one_variant_that_differ_in_a_field_differ(): void
    {
        $this->assertTwoKeys(Circle::of(3), Circle::of(4));
        $this->assertTwoKeys(Drawing::of(Square::of(3)), Drawing::of(Square::of(4)));
    }

    public function test_it_agrees_that_two_variants_of_a_sealed_union_with_the_same_fields_differ(): void
    {
        $this->assertTwoKeys(Circle::of(3), Square::of(3));
        $this->assertTwoKeys(Drawing::of(Circle::of(3)), Drawing::of(Square::of(3)));
    }

    public function test_it_agrees_that_two_lists_with_equal_elements_in_the_same_order_are_equal(): void
    {
        $this->assertOneKey(
            a: [1, 'two', 3.0],
            b: [1, 'two', 3.0],
        );
        $this->assertOneKey(a: [], b: []);
    }

    public function test_it_agrees_that_two_lists_with_the_same_elements_in_another_order_differ(): void
    {
        $this->assertTwoKeys(
            a: ['new', 'sale'],
            b: ['sale', 'new'],
        );
    }

    public function test_it_agrees_that_two_lists_of_different_lengths_differ(): void
    {
        $this->assertTwoKeys(
            a: ['new'],
            b: ['new', 'sale'],
        );
        $this->assertTwoKeys(
            a: ['new', 'sale'],
            b: ['new'],
        );
    }

    public function test_it_agrees_that_two_lists_of_equal_value_objects_are_equal(): void
    {
        $this->assertOneKey(
            a: [Money::of(minorUnits: 500, currency: Currency::Eur), Money::of(minorUnits: 120, currency: Currency::Usd)],
            b: [Money::of(minorUnits: 500, currency: Currency::Eur), Money::of(minorUnits: 120, currency: Currency::Usd)],
        );
    }

    public function test_it_agrees_that_two_lists_of_value_objects_that_differ_in_one_element_differ(): void
    {
        $this->assertTwoKeys(
            a: [Money::of(minorUnits: 500, currency: Currency::Eur), Money::of(minorUnits: 120, currency: Currency::Usd)],
            b: [Money::of(minorUnits: 500, currency: Currency::Eur), Money::of(minorUnits: 121, currency: Currency::Usd)],
        );
    }

    public function test_it_agrees_that_two_lists_holding_the_same_number_as_different_types_differ(): void
    {
        $this->assertTwoKeys([1], [1.0]);
        $this->assertTwoKeys([1], ['1']);
        $this->assertTwoKeys([null], [false]);
    }

    public function test_it_agrees_that_two_maps_with_the_same_keys_and_equal_values_are_equal(): void
    {
        $this->assertOneKey(
            a: ['north' => Money::of(minorUnits: 500, currency: Currency::Eur), 'south' => Money::of(
                minorUnits: 120,
                currency: Currency::Eur,
            )],
            b: ['north' => Money::of(minorUnits: 500, currency: Currency::Eur), 'south' => Money::of(
                minorUnits: 120,
                currency: Currency::Eur,
            )],
        );
    }

    public function test_it_agrees_that_two_maps_with_their_keys_in_another_order_are_equal(): void
    {
        $this->assertOneKey(
            a: ['x' => 1, 'y' => 2],
            b: ['y' => 2, 'x' => 1],
        );
        $this->assertOneKey(
            a: ['north' => Money::of(minorUnits: 500, currency: Currency::Eur), 'south' => Money::of(
                minorUnits: 120,
                currency: Currency::Eur,
            )],
            b: ['south' => Money::of(minorUnits: 120, currency: Currency::Eur), 'north' => Money::of(
                minorUnits: 500,
                currency: Currency::Eur,
            )],
        );
    }

    public function test_it_agrees_that_two_maps_that_differ_in_one_value_differ(): void
    {
        $this->assertTwoKeys(
            a: ['x' => 1, 'y' => 2],
            b: ['x' => 1, 'y' => 3],
        );
    }

    public function test_it_agrees_that_two_maps_that_differ_in_one_key_differ(): void
    {
        $this->assertTwoKeys(
            a: ['x' => 1, 'y' => 2],
            b: ['x' => 1, 'z' => 2],
        );
    }

    public function test_it_agrees_that_a_map_differs_from_one_with_a_key_more(): void
    {
        $this->assertTwoKeys(
            a: ['x' => 1],
            b: ['x' => 1, 'y' => 2],
        );
        $this->assertTwoKeys(
            a: ['x' => 1, 'y' => 2],
            b: ['x' => 1],
        );
    }

    public function test_it_agrees_that_a_key_that_holds_null_differs_from_a_key_that_is_missing(): void
    {
        $this->assertTwoKeys(['x' => null], ['y' => null]);
        $this->assertTwoKeys(
            a: ['x' => 1, 'y' => null],
            b: ['x' => 1, 'z' => 2],
        );
    }

    public function test_it_agrees_that_two_instances_holding_equal_lists_and_maps_of_value_objects_are_equal(): void
    {
        $this->assertOneKey(
            a: Order::of(
                items: [LineItem::of(
                    sku: 'A1',
                    price: Money::of(minorUnits: 500, currency: Currency::Eur),
                    tags: ['new'],
                )],
                totalsByRegion: ['north' => Money::of(minorUnits: 500, currency: Currency::Eur), 'south' => Money::of(
                    minorUnits: 0,
                    currency: Currency::Eur,
                )],
            ),
            b: Order::of(
                items: [LineItem::of(
                    sku: 'A1',
                    price: Money::of(minorUnits: 500, currency: Currency::Eur),
                    tags: ['new'],
                )],
                totalsByRegion: ['south' => Money::of(minorUnits: 0, currency: Currency::Eur), 'north' => Money::of(
                    minorUnits: 500,
                    currency: Currency::Eur,
                )],
            ),
        );
    }

    public function test_it_agrees_that_two_instances_that_differ_in_one_value_object_deep_inside_differ(): void
    {
        $this->assertTwoKeys(
            a: Order::of(
                items: [LineItem::of(
                    sku: 'A1',
                    price: Money::of(minorUnits: 500, currency: Currency::Eur),
                    tags: ['new'],
                )],
                totalsByRegion: ['north' => Money::of(minorUnits: 500, currency: Currency::Eur)],
            ),
            b: Order::of(
                items: [LineItem::of(
                    sku: 'A1',
                    price: Money::of(minorUnits: 500, currency: Currency::Usd),
                    tags: ['new'],
                )],
                totalsByRegion: ['north' => Money::of(minorUnits: 500, currency: Currency::Eur)],
            ),
        );
        $this->assertTwoKeys(
            a: Order::of(
                items: [LineItem::of(
                    sku: 'A1',
                    price: Money::of(minorUnits: 500, currency: Currency::Eur),
                    tags: ['new'],
                )],
                totalsByRegion: ['north' => Money::of(minorUnits: 500, currency: Currency::Eur)],
            ),
            b: Order::of(
                items: [LineItem::of(
                    sku: 'A1',
                    price: Money::of(minorUnits: 500, currency: Currency::Eur),
                    tags: ['new'],
                )],
                totalsByRegion: ['north' => Money::of(minorUnits: 499, currency: Currency::Eur)],
            ),
        );
    }

    public function test_it_agrees_that_two_lists_of_maps_of_lists_are_compared_all_the_way_down(): void
    {
        $this->assertOneKey(
            a: [['tags' => ['new', 'sale']]],
            b: [['tags' => ['new', 'sale']]],
        );
        $this->assertTwoKeys(
            a: [['tags' => ['new', 'sale']]],
            b: [['tags' => ['new', 'sold']]],
        );
    }

    public function test_an_object_that_is_no_value_has_no_key_since_it_equals_only_the_same_instance(): void
    {
        $date = new DateTimeImmutable('2026-01-01');

        $this->assertTrue(Equality::equal([$date], [$date]));
        $this->assertFalse(Equality::equal([$date], [new DateTimeImmutable('2026-01-01')]));

        EqualityAssertion::assertEqual(Failure::of(KeyError::NotAValue), Key::of([$date]));
        EqualityAssertion::assertEqual(Failure::of(KeyError::NotAValue), Key::of([new DateTimeImmutable('2027-06-30')]));
        EqualityAssertion::assertEqual(
            expected: Failure::of(KeyError::NotAValue),
            actual: Key::of(['at' => [1, $date]]),
        );
    }

    public function test_a_value_object_holding_an_object_that_is_no_value_has_no_key(): void
    {
        $date = new DateTimeImmutable('2026-01-01');

        EqualityAssertion::assertEqual(Failure::of(KeyError::NotAValue), Key::of(Box::of($date)));
        EqualityAssertion::assertEqual(Failure::of(KeyError::NotAValue), Key::of([Box::of($date)]));
    }

    public function test_a_function_has_no_key(): void
    {
        $double = static fn (int $number): int => $number * 2;

        EqualityAssertion::assertEqual(Failure::of(KeyError::NotAValue), Key::of([$double]));
        EqualityAssertion::assertEqual(Failure::of(KeyError::NotAValue), Key::of([Closure::fromCallable(strlen(...))]));
    }

    public function test_an_object_with_the_form_of_a_value_object_that_is_not_marked_as_one_has_no_key(): void
    {
        EqualityAssertion::assertEqual(Failure::of(KeyError::NotAValue), Key::of([Unmarked::of(3)]));
    }
    // COUPLED:equality-pairs:END

    public function test_it_agrees_that_a_list_equals_a_map_with_its_positions_as_keys_in_another_order(): void
    {
        $this->assertOneKey(
            a: ['a', 'b'],
            b: [1 => 'b', 0 => 'a'],
        );
        $this->assertTwoKeys(
            a: ['a', 'b'],
            b: [1 => 'a', 0 => 'b'],
        );
        $this->assertTwoKeys(
            a: ['a', 'b'],
            b: [1 => 'a', 2 => 'b'],
        );
    }

    public function test_it_agrees_that_maps_with_integer_and_string_keys_are_equal_in_any_order(): void
    {
        $this->assertOneKey(
            a: [10 => 'a', 2 => 'b', 'x' => 'c', '02' => 'd', -1 => 'e'],
            b: ['02' => 'd', -1 => 'e', 'x' => 'c', 2 => 'b', 10 => 'a'],
        );
        $this->assertTwoKeys(
            a: [2 => 'b', 10 => 'a'],
            b: [2 => 'a', 10 => 'b'],
        );
        $this->assertTwoKeys([2 => 'b'], ['02' => 'b']);
    }

    public function test_the_key_of_null_and_of_each_boolean_is_its_type_letter_and_its_value(): void
    {
        $this->assertSame('n', $this->keyOf(null));
        $this->assertSame('b1', $this->keyOf(true));
        $this->assertSame('b0', $this->keyOf(false));
    }

    public function test_the_key_of_an_integer_is_i_its_digits_and_a_semicolon(): void
    {
        $this->assertSame('i500;', $this->keyOf(500));
        $this->assertSame('i-7;', $this->keyOf(-7));
    }

    public function test_the_key_of_a_float_is_f_and_its_eight_bytes_big_endian_in_hexadecimal_with_negative_zero_as_zero(): void
    {
        $this->assertSame('f3ff8000000000000', $this->keyOf(1.5));
        $this->assertSame('f3ff0000000000000', $this->keyOf(1.0));
        $this->assertSame('f0000000000000000', $this->keyOf(0.0));
        $this->assertSame('f0000000000000000', $this->keyOf(-0.0));
    }

    public function test_the_key_of_a_string_is_s_its_length_in_bytes_a_colon_and_its_bytes(): void
    {
        $this->assertSame('s4:sale', $this->keyOf('sale'));
        $this->assertSame('s0:', $this->keyOf(''));
        $this->assertSame("s6:\u{7528}\u{6237}", $this->keyOf("\u{7528}\u{6237}"));
    }

    public function test_the_key_of_an_enum_case_is_e_and_its_enums_name_and_its_own_each_as_a_string(): void
    {
        $this->assertSame('es48:IanFlanagan\PhpValueEquality\Tests\Fixtures\Units4:Each', $this->keyOf(Unit::Each));
    }

    public function test_the_key_of_a_value_is_o_its_class_name_as_a_string_and_its_public_properties_as_an_array(): void
    {
        $this->assertSame(
            'os49:IanFlanagan\PhpValueEquality\Tests\Fixtures\Moneya2:s8:currency'
                . 'es52:IanFlanagan\PhpValueEquality\Tests\Fixtures\Currencys3:Eurs10:minorUnitsi500;',
            $this->keyOf(Money::of(minorUnits: 500, currency: Currency::Eur)),
        );
    }

    public function test_the_key_of_an_array_is_a_its_count_a_colon_and_each_key_with_the_key_of_its_value(): void
    {
        $this->assertSame('a0:', $this->keyOf([]));
        $this->assertSame(
            'a2:i0;s1:xi1;s1:y',
            $this->keyOf(['x', 'y']),
        );
    }

    public function test_the_key_of_a_map_lists_its_integer_keys_in_order_and_then_its_string_keys_in_order(): void
    {
        $this->assertSame(
            'a4:i-1;ni3;b1s1:as1:Ns1:bs0:',
            $this->keyOf(['b' => '', 3 => true, 'a' => 'N', -1 => null]),
        );
    }

    public function test_the_same_value_built_twice_has_the_same_key(): void
    {
        $build = static fn (): Order => Order::of(
            items: [LineItem::of(
                sku: 'A1',
                price: Money::of(minorUnits: 500, currency: Currency::Eur),
                tags: ['new'],
            ), LineItem::of(
                sku: 'B2',
                price: Money::of(minorUnits: 120, currency: Currency::Usd),
                tags: [],
            )],
            totalsByRegion: ['north' => Money::of(minorUnits: 500, currency: Currency::Eur)],
        );

        $this->assertSame($this->keyOf($build()), $this->keyOf($build()));
    }

    public function test_a_value_has_the_same_key_each_time_it_is_asked(): void
    {
        $money = Money::of(minorUnits: 500, currency: Currency::Eur);

        $this->assertSame($this->keyOf($money), $this->keyOf($money));
    }

    public function test_no_key_is_all_digits_so_php_keeps_each_as_a_string_when_it_is_an_array_key(): void
    {
        $values = ['42', '007', '0', '', 42, 0, -7, 4.0, true, null, [], ['42'], Unit::Each, Money::of(
            minorUnits: 500,
            currency: Currency::Eur,
        )];

        foreach ($values as $value) {
            $key = $this->keyOf($value);

            $this->assertDoesNotMatchRegularExpression('/\A-?[0-9]*\z/', $key);
            $this->assertSame([$key], array_keys([$key => true]));
        }
    }

    public function test_strings_of_digits_that_php_would_make_one_array_key_have_different_keys(): void
    {
        $this->assertTwoKeys(a: '42', b: 42);
        $this->assertTwoKeys('007', '7');
        $this->assertTwoKeys(a: '7', b: 7.0);
    }

    public function test_values_whose_parts_run_together_to_the_same_text_have_different_keys(): void
    {
        $this->assertTwoKeys(
            a: ['ab', 'c'],
            b: ['a', 'bc'],
        );
        $this->assertTwoKeys(
            a: ['a', 'b'],
            b: ['ab'],
        );
        $this->assertTwoKeys(
            a: [['a'], 'b'],
            b: [['a', 'b']],
        );
        $this->assertTwoKeys(
            a: [1, 23],
            b: [12, 3],
        );
        $this->assertTwoKeys(['x' => 'y'], ['xy' => '']);
        $this->assertTwoKeys(
            a: [[], []],
            b: [[[]]],
        );
        $this->assertTwoKeys(
            a: LineItem::of(
                sku: 'A',
                price: Money::of(minorUnits: 1, currency: Currency::Eur),
                tags: ['B'],
            ),
            b: LineItem::of(
                sku: 'AB',
                price: Money::of(minorUnits: 1, currency: Currency::Eur),
                tags: [],
            ),
        );
    }

    public function test_a_string_that_reads_as_the_key_of_another_value_has_a_different_key(): void
    {
        $this->assertTwoKeys(a: $this->keyOf(7), b: 7);
        $this->assertTwoKeys($this->keyOf(['new']), ['new']);
        $this->assertTwoKeys(
            a: $this->keyOf(Money::of(minorUnits: 500, currency: Currency::Eur)),
            b: Money::of(minorUnits: 500, currency: Currency::Eur),
        );
    }

    public function test_the_infinities_have_keys_since_each_equals_itself(): void
    {
        $this->assertOneKey(INF, INF);
        $this->assertOneKey(-INF, -INF);
        $this->assertTwoKeys(INF, -INF);
        $this->assertTwoKeys(INF, PHP_FLOAT_MAX);
    }

    public function test_floats_that_differ_by_the_least_a_float_can_have_different_keys(): void
    {
        $this->assertTwoKeys(a: 0.1 + 0.2, b: 0.3);
        $this->assertTwoKeys(a: 1.0, b: 1.0 + PHP_FLOAT_EPSILON);
        $this->assertTwoKeys(a: 0.0, b: PHP_FLOAT_MIN);
    }

    /**
     * @param  Value|UnitEnum|array<array-key, mixed>|string|int|float|bool|null  $a
     * @param  Value|UnitEnum|array<array-key, mixed>|string|int|float|bool|null  $b
     */
    private function assertOneKey(
        Value|UnitEnum|array|string|int|float|bool|null $a,
        Value|UnitEnum|array|string|int|float|bool|null $b,
    ): void {
        $this->assertTrue(Equality::equal($a, $b));
        $this->assertSame($this->keyOf($a), $this->keyOf($b));
    }

    /**
     * @param  Value|UnitEnum|array<array-key, mixed>|string|int|float|bool|null  $a
     * @param  Value|UnitEnum|array<array-key, mixed>|string|int|float|bool|null  $b
     */
    private function assertTwoKeys(
        Value|UnitEnum|array|string|int|float|bool|null $a,
        Value|UnitEnum|array|string|int|float|bool|null $b,
    ): void {
        $this->assertFalse(Equality::equal($a, $b));
        $this->assertNotSame($this->keyOf($a), $this->keyOf($b));
    }

    /**
     * @param  Value|UnitEnum|array<array-key, mixed>|string|int|float|bool|null  $value
     */
    private function keyOf(Value|UnitEnum|array|string|int|float|bool|null $value): string
    {
        $result = Key::of($value);
        if (! $result instanceof Success) {
            $this->fail('Expected a key.');
        }

        return $result->value;
    }
}
