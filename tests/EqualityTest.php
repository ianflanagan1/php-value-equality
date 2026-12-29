<?php

declare(strict_types=1);

namespace IanFlanagan\PhpValueEquality\Tests;

use Closure;
use DateTimeImmutable;
use IanFlanagan\PhpResultType\Failure;
use IanFlanagan\PhpResultType\Success;
use IanFlanagan\PhpValueEquality\Equality;
use IanFlanagan\PhpValueEquality\KeyError;
use IanFlanagan\PhpValueEquality\Tests\Fixtures\Box;
use IanFlanagan\PhpValueEquality\Tests\Fixtures\Circle;
use IanFlanagan\PhpValueEquality\Tests\Fixtures\Currency;
use IanFlanagan\PhpValueEquality\Tests\Fixtures\Drawing;
use IanFlanagan\PhpValueEquality\Tests\Fixtures\LineItem;
use IanFlanagan\PhpValueEquality\Tests\Fixtures\Money;
use IanFlanagan\PhpValueEquality\Tests\Fixtures\Order;
use IanFlanagan\PhpValueEquality\Tests\Fixtures\Price;
use IanFlanagan\PhpValueEquality\Tests\Fixtures\Reference;
use IanFlanagan\PhpValueEquality\Tests\Fixtures\Sku;
use IanFlanagan\PhpValueEquality\Tests\Fixtures\Square;
use IanFlanagan\PhpValueEquality\Tests\Fixtures\Unit;
use IanFlanagan\PhpValueEquality\Tests\Fixtures\Unmarked;
use PHPUnit\Framework\TestCase;

final class EqualityTest extends TestCase
{
    // KeyTest holds every pair compared here, to hold Key::of() to agreeing with equal().
    // COUPLED:equality-pairs: equality
    public function test_a_scalar_equals_the_same_scalar(): void
    {
        $this->assertTrue(Equality::equal(a: 7, b: 7));
        $this->assertTrue(Equality::equal(a: 1.5, b: 1.5));
        $this->assertTrue(Equality::equal(a: true, b: true));
        $this->assertTrue(Equality::equal(a: null, b: null));
    }

    public function test_a_scalar_differs_from_another_of_its_type(): void
    {
        $this->assertFalse(Equality::equal(a: 7, b: 8));
        $this->assertFalse(Equality::equal(a: 1.5, b: 1.25));
        $this->assertFalse(Equality::equal(a: true, b: false));
    }

    public function test_a_string_equals_the_same_string(): void
    {
        $this->assertTrue(Equality::equal('sale', 'sale'));
    }

    public function test_a_string_differs_from_another_string(): void
    {
        $this->assertFalse(Equality::equal('sale', 'Sale'));
    }

    public function test_two_strings_that_read_as_the_same_number_differ(): void
    {
        $this->assertFalse(Equality::equal('1e3', '1000'));
        $this->assertFalse(Equality::equal('1', '01'));
        $this->assertFalse(Equality::equal('abc', ' abc'));
    }

    public function test_an_integer_a_float_and_a_string_of_the_same_number_all_differ(): void
    {
        $this->assertFalse(Equality::equal(a: 1, b: 1.0));
        $this->assertFalse(Equality::equal(a: 1, b: '1'));
        $this->assertFalse(Equality::equal(a: 1.0, b: '1'));
    }

    public function test_null_differs_from_every_empty_value(): void
    {
        $this->assertFalse(Equality::equal(a: null, b: false));
        $this->assertFalse(Equality::equal(a: null, b: 0));
        $this->assertFalse(Equality::equal(a: null, b: ''));
        $this->assertFalse(Equality::equal(a: null, b: []));
    }

    public function test_zero_equals_negative_zero(): void
    {
        $this->assertTrue(Equality::equal(a: 0.0, b: -0.0));
    }

    public function test_a_float_that_is_not_a_number_equals_nothing_not_even_itself(): void
    {
        $this->assertFalse(Equality::equal(NAN, NAN));
        $this->assertFalse(Equality::equal(a: NAN, b: 0.0));
        $this->assertFalse(Equality::equal([NAN], [NAN]));
    }

    public function test_an_enum_case_equals_itself(): void
    {
        $this->assertTrue(Equality::equal(Currency::Eur, Currency::Eur));
        $this->assertTrue(Equality::equal(Unit::Each, Unit::Each));
    }

    public function test_an_enum_case_differs_from_another_case(): void
    {
        $this->assertFalse(Equality::equal(Currency::Eur, Currency::Usd));
        $this->assertFalse(Equality::equal(Unit::Each, Unit::Kilogram));
    }

    public function test_an_enum_case_differs_from_the_value_it_holds(): void
    {
        $this->assertFalse(Equality::equal(Currency::Eur, 'EUR'));
    }

    public function test_two_instances_of_one_class_with_equal_fields_are_equal(): void
    {
        $this->assertTrue(Equality::equal(
            a: Money::of(minorUnits: 500, currency: Currency::Eur),
            b: Money::of(minorUnits: 500, currency: Currency::Eur),
        ));
    }

    public function test_two_instances_that_differ_in_one_field_differ(): void
    {
        $this->assertFalse(Equality::equal(
            a: Money::of(minorUnits: 500, currency: Currency::Eur),
            b: Money::of(minorUnits: 501, currency: Currency::Eur),
        ));
        $this->assertFalse(Equality::equal(
            a: Money::of(minorUnits: 500, currency: Currency::Eur),
            b: Money::of(minorUnits: 500, currency: Currency::Usd),
        ));
    }

    public function test_two_classes_with_the_same_fields_differ(): void
    {
        $this->assertFalse(Equality::equal(
            a: Money::of(minorUnits: 500, currency: Currency::Eur),
            b: Price::of(minorUnits: 500, currency: Currency::Eur),
        ));
    }

    public function test_two_instances_whose_string_fields_read_as_the_same_number_differ(): void
    {
        $price = Money::of(minorUnits: 500, currency: Currency::Eur);

        $this->assertFalse(Equality::equal(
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
        ));
    }

    public function test_two_instances_whose_fields_hold_the_same_number_as_different_types_differ(): void
    {
        $this->assertFalse(Equality::equal(
            a: Reference::of(number: 1, quantity: 1),
            b: Reference::of(number: '1', quantity: 1),
        ));
        $this->assertFalse(Equality::equal(
            a: Reference::of(number: 1, quantity: 1),
            b: Reference::of(number: 1, quantity: 1.0),
        ));
    }

    public function test_two_instances_holding_equal_value_objects_are_equal(): void
    {
        $this->assertTrue(Equality::equal(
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
        ));
    }

    public function test_two_instances_holding_value_objects_that_differ_differ(): void
    {
        $this->assertFalse(Equality::equal(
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
        ));
    }

    public function test_two_instances_holding_the_same_list_in_another_order_differ(): void
    {
        $price = Money::of(minorUnits: 500, currency: Currency::Eur);

        $this->assertFalse(Equality::equal(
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
        ));
    }

    public function test_an_object_differs_from_a_value_that_is_not_an_object(): void
    {
        $money = Money::of(minorUnits: 500, currency: Currency::Eur);

        $this->assertFalse(Equality::equal(
            a: $money,
            b: ['minorUnits' => 500, 'currency' => Currency::Eur],
        ));
        $this->assertFalse(Equality::equal(
            a: ['minorUnits' => 500, 'currency' => Currency::Eur],
            b: $money,
        ));
        $this->assertFalse(Equality::equal(a: $money, b: null));
        $this->assertFalse(Equality::equal(a: 500, b: $money));
    }

    public function test_two_values_of_one_variant_of_a_sealed_union_with_equal_fields_are_equal(): void
    {
        $this->assertTrue(Equality::equal(Circle::of(3), Circle::of(3)));
        $this->assertTrue(Equality::equal(Drawing::of(Square::of(3)), Drawing::of(Square::of(3))));
    }

    public function test_two_values_of_one_variant_that_differ_in_a_field_differ(): void
    {
        $this->assertFalse(Equality::equal(Circle::of(3), Circle::of(4)));
        $this->assertFalse(Equality::equal(Drawing::of(Square::of(3)), Drawing::of(Square::of(4))));
    }

    public function test_two_variants_of_a_sealed_union_with_the_same_fields_differ(): void
    {
        $this->assertFalse(Equality::equal(Circle::of(3), Square::of(3)));
        $this->assertFalse(Equality::equal(Drawing::of(Circle::of(3)), Drawing::of(Square::of(3))));
    }

    public function test_two_lists_with_equal_elements_in_the_same_order_are_equal(): void
    {
        $this->assertTrue(Equality::equal(
            a: [1, 'two', 3.0],
            b: [1, 'two', 3.0],
        ));
        $this->assertTrue(Equality::equal(a: [], b: []));
    }

    public function test_two_lists_with_the_same_elements_in_another_order_differ(): void
    {
        $this->assertFalse(Equality::equal(
            a: ['new', 'sale'],
            b: ['sale', 'new'],
        ));
    }

    public function test_two_lists_of_different_lengths_differ(): void
    {
        $this->assertFalse(Equality::equal(
            a: ['new'],
            b: ['new', 'sale'],
        ));
        $this->assertFalse(Equality::equal(
            a: ['new', 'sale'],
            b: ['new'],
        ));
    }

    public function test_two_lists_of_equal_value_objects_are_equal(): void
    {
        $this->assertTrue(Equality::equal(
            a: [Money::of(minorUnits: 500, currency: Currency::Eur), Money::of(minorUnits: 120, currency: Currency::Usd)],
            b: [Money::of(minorUnits: 500, currency: Currency::Eur), Money::of(minorUnits: 120, currency: Currency::Usd)],
        ));
    }

    public function test_two_lists_of_value_objects_that_differ_in_one_element_differ(): void
    {
        $this->assertFalse(Equality::equal(
            a: [Money::of(minorUnits: 500, currency: Currency::Eur), Money::of(minorUnits: 120, currency: Currency::Usd)],
            b: [Money::of(minorUnits: 500, currency: Currency::Eur), Money::of(minorUnits: 121, currency: Currency::Usd)],
        ));
    }

    public function test_two_lists_holding_the_same_number_as_different_types_differ(): void
    {
        $this->assertFalse(Equality::equal([1], [1.0]));
        $this->assertFalse(Equality::equal([1], ['1']));
        $this->assertFalse(Equality::equal([null], [false]));
    }

    public function test_two_maps_with_the_same_keys_and_equal_values_are_equal(): void
    {
        $this->assertTrue(Equality::equal(
            a: ['north' => Money::of(minorUnits: 500, currency: Currency::Eur), 'south' => Money::of(
                minorUnits: 120,
                currency: Currency::Eur,
            )],
            b: ['north' => Money::of(minorUnits: 500, currency: Currency::Eur), 'south' => Money::of(
                minorUnits: 120,
                currency: Currency::Eur,
            )],
        ));
    }

    public function test_two_maps_with_their_keys_in_another_order_are_equal(): void
    {
        $this->assertTrue(Equality::equal(
            a: ['x' => 1, 'y' => 2],
            b: ['y' => 2, 'x' => 1],
        ));
        $this->assertTrue(Equality::equal(
            a: ['north' => Money::of(minorUnits: 500, currency: Currency::Eur), 'south' => Money::of(
                minorUnits: 120,
                currency: Currency::Eur,
            )],
            b: ['south' => Money::of(minorUnits: 120, currency: Currency::Eur), 'north' => Money::of(
                minorUnits: 500,
                currency: Currency::Eur,
            )],
        ));
    }

    public function test_two_maps_that_differ_in_one_value_differ(): void
    {
        $this->assertFalse(Equality::equal(
            a: ['x' => 1, 'y' => 2],
            b: ['x' => 1, 'y' => 3],
        ));
    }

    public function test_two_maps_that_differ_in_one_key_differ(): void
    {
        $this->assertFalse(Equality::equal(
            a: ['x' => 1, 'y' => 2],
            b: ['x' => 1, 'z' => 2],
        ));
    }

    public function test_a_map_differs_from_one_with_a_key_more(): void
    {
        $this->assertFalse(Equality::equal(
            a: ['x' => 1],
            b: ['x' => 1, 'y' => 2],
        ));
        $this->assertFalse(Equality::equal(
            a: ['x' => 1, 'y' => 2],
            b: ['x' => 1],
        ));
    }

    public function test_a_key_that_holds_null_differs_from_a_key_that_is_missing(): void
    {
        $this->assertFalse(Equality::equal(['x' => null], ['y' => null]));
        $this->assertFalse(Equality::equal(
            a: ['x' => 1, 'y' => null],
            b: ['x' => 1, 'z' => 2],
        ));
    }

    public function test_two_instances_holding_equal_lists_and_maps_of_value_objects_are_equal(): void
    {
        $this->assertTrue(Equality::equal(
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
        ));
    }

    public function test_two_instances_that_differ_in_one_value_object_deep_inside_differ(): void
    {
        $this->assertFalse(Equality::equal(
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
        ));
        $this->assertFalse(Equality::equal(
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
        ));
    }

    public function test_two_lists_of_maps_of_lists_are_compared_all_the_way_down(): void
    {
        $this->assertTrue(Equality::equal(
            a: [['tags' => ['new', 'sale']]],
            b: [['tags' => ['new', 'sale']]],
        ));
        $this->assertFalse(Equality::equal(
            a: [['tags' => ['new', 'sale']]],
            b: [['tags' => ['new', 'sold']]],
        ));
    }

    public function test_an_object_that_is_no_value_equals_only_the_same_instance(): void
    {
        $date = new DateTimeImmutable('2026-01-01');

        $this->assertTrue(Equality::equal([$date], [$date]));
        $this->assertFalse(Equality::equal([$date], [new DateTimeImmutable('2026-01-01')]));
        $this->assertFalse(Equality::equal([$date], [new DateTimeImmutable('2027-06-30')]));
    }

    public function test_two_value_objects_holding_two_objects_that_are_no_values_differ_whatever_those_hold(): void
    {
        $date = new DateTimeImmutable('2026-01-01');

        $this->assertTrue(Equality::equal(Box::of($date), Box::of($date)));
        $this->assertFalse(Equality::equal(Box::of($date), Box::of(new DateTimeImmutable('2026-01-01'))));
        $this->assertFalse(Equality::equal(Box::of($date), Box::of(new DateTimeImmutable('2027-06-30'))));
    }

    public function test_a_function_equals_only_the_same_instance(): void
    {
        $double = static fn (int $number): int => $number * 2;

        $this->assertTrue(Equality::equal([$double], [$double]));
        $this->assertFalse(Equality::equal([$double], [static fn (int $number): int => $number * 2]));
        $this->assertFalse(Equality::equal([$double], [Closure::fromCallable(strlen(...))]));
    }

    public function test_an_object_with_the_form_of_a_value_object_that_is_not_marked_as_one_equals_only_the_same_instance(): void
    {
        $unmarked = Unmarked::of(3);

        $this->assertTrue(Equality::equal([$unmarked], [$unmarked]));
        $this->assertFalse(Equality::equal([$unmarked], [Unmarked::of(3)]));
    }
    // COUPLED:equality-pairs:END

    public function test_two_successes_holding_equal_values_are_equal(): void
    {
        $this->assertTrue(Equality::equal(Success::of(Sku::of('A1')), Success::of(Sku::of('A1'))));
        $this->assertTrue(Equality::equal(
            a: Success::of([1, 2]),
            b: Success::of([1, 2]),
        ));
    }

    public function test_two_successes_holding_different_values_differ(): void
    {
        $this->assertFalse(Equality::equal(Success::of(Sku::of('A1')), Success::of(Sku::of('B2'))));
        $this->assertFalse(Equality::equal(Success::of(1), Success::of('1')));
    }

    public function test_two_failures_holding_the_same_error_are_equal(): void
    {
        $this->assertTrue(Equality::equal(Failure::of(KeyError::NotAValue), Failure::of(KeyError::NotAValue)));
    }

    public function test_two_failures_holding_different_errors_differ(): void
    {
        $this->assertFalse(Equality::equal(Failure::of(KeyError::NotAValue), Failure::of(KeyError::NotANumber)));
    }

    public function test_a_success_never_equals_a_failure(): void
    {
        $this->assertFalse(Equality::equal(Success::of(KeyError::NotAValue), Failure::of(KeyError::NotAValue)));
    }
}
