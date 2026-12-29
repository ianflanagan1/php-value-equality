<?php

declare(strict_types=1);

namespace IanFlanagan\PhpValueEquality\Tests\Testing;

use IanFlanagan\PhpResultType\Value;
use IanFlanagan\PhpValueEquality\Testing\EqualityAssertion;
use IanFlanagan\PhpValueEquality\Tests\Fixtures\Currency;
use IanFlanagan\PhpValueEquality\Tests\Fixtures\LineItem;
use IanFlanagan\PhpValueEquality\Tests\Fixtures\Money;
use IanFlanagan\PhpValueEquality\Tests\Fixtures\Order;
use IanFlanagan\PhpValueEquality\Tests\Fixtures\Price;
use IanFlanagan\PhpValueEquality\Tests\Fixtures\Reference;
use PHPUnit\Framework\Assert;
use PHPUnit\Framework\ExpectationFailedException;
use PHPUnit\Framework\TestCase;
use UnitEnum;

final class EqualityAssertionTest extends TestCase
{
    public function test_two_instances_with_the_same_values_pass(): void
    {
        EqualityAssertion::assertEqual(
            expected: Money::of(minorUnits: 500, currency: Currency::Eur),
            actual: Money::of(minorUnits: 500, currency: Currency::Eur),
        );
    }

    public function test_two_maps_with_their_keys_in_another_order_pass(): void
    {
        EqualityAssertion::assertEqual(
            expected: ['north' => Money::of(minorUnits: 500, currency: Currency::Eur), 'south' => Money::of(
                minorUnits: 120,
                currency: Currency::Eur,
            )],
            actual: ['south' => Money::of(minorUnits: 120, currency: Currency::Eur), 'north' => Money::of(
                minorUnits: 500,
                currency: Currency::Eur,
            )],
        );
    }

    public function test_two_instances_holding_equal_lists_and_maps_of_value_objects_pass(): void
    {
        EqualityAssertion::assertEqual(
            expected: Order::of(
                items: [LineItem::of(
                    sku: 'A1',
                    price: Money::of(minorUnits: 500, currency: Currency::Eur),
                    tags: ['new'],
                )],
                totalsByRegion: ['north' => Money::of(minorUnits: 500, currency: Currency::Eur)],
            ),
            actual: Order::of(
                items: [LineItem::of(
                    sku: 'A1',
                    price: Money::of(minorUnits: 500, currency: Currency::Eur),
                    tags: ['new'],
                )],
                totalsByRegion: ['north' => Money::of(minorUnits: 500, currency: Currency::Eur)],
            ),
        );
    }

    public function test_a_pass_counts_as_one_assertion(): void
    {
        $before = Assert::getCount();

        EqualityAssertion::assertEqual(
            expected: Money::of(minorUnits: 500, currency: Currency::Eur),
            actual: Money::of(minorUnits: 500, currency: Currency::Eur),
        );

        $this->assertSame($before + 1, Assert::getCount());
    }

    public function test_two_classes_with_the_same_fields_fail_with_both_classes_in_the_diff(): void
    {
        $diff = $this->diffOf(
            expected: Money::of(minorUnits: 500, currency: Currency::Eur),
            actual: Price::of(minorUnits: 500, currency: Currency::Eur),
        );

        $this->assertStringContainsString('-'.Money::class.' Object', $diff);
        $this->assertStringContainsString('+'.Price::class.' Object', $diff);
    }

    public function test_an_integer_and_the_float_of_the_same_number_fail(): void
    {
        $diff = $this->diffOf(expected: 1, actual: 1.0);

        $this->assertStringContainsString("-1\n", $diff);
        $this->assertStringContainsString("+1.0\n", $diff);
    }

    public function test_an_integer_and_the_string_of_the_same_number_fail(): void
    {
        $diff = $this->diffOf(expected: 1, actual: '1');

        $this->assertStringContainsString("-1\n", $diff);
        $this->assertStringContainsString("+'1'\n", $diff);
    }

    public function test_null_and_false_fail(): void
    {
        $diff = $this->diffOf(expected: null, actual: false);

        $this->assertStringContainsString("-null\n", $diff);
        $this->assertStringContainsString("+false\n", $diff);
    }

    public function test_two_strings_that_read_as_the_same_number_fail(): void
    {
        $diff = $this->diffOf('1e3', '1000');

        $this->assertStringContainsString("-'1e3'\n", $diff);
        $this->assertStringContainsString("+'1000'\n", $diff);
    }

    public function test_two_instances_whose_fields_hold_the_same_number_as_different_types_fail(): void
    {
        $diff = $this->diffOf(
            expected: Reference::of(number: 1, quantity: 1),
            actual: Reference::of(number: '1', quantity: 1.0),
        );

        $this->assertStringContainsString("-    'number' => 1,\n", $diff);
        $this->assertStringContainsString("+    'number' => '1',\n", $diff);
        $this->assertStringContainsString("-    'quantity' => 1,\n", $diff);
        $this->assertStringContainsString("+    'quantity' => 1.0,\n", $diff);
    }

    public function test_two_lists_with_the_same_elements_in_another_order_fail(): void
    {
        $diff = $this->diffOf(
            expected: ['new', 'sale'],
            actual: ['sale', 'new'],
        );

        $this->assertStringContainsString("-    0 => 'new',\n", $diff);
        $this->assertStringContainsString("+    0 => 'sale',\n", $diff);
    }

    public function test_two_instances_that_differ_in_one_field_fail_with_that_field_in_the_diff(): void
    {
        $diff = $this->diffOf(
            expected: Money::of(minorUnits: 500, currency: Currency::Eur),
            actual: Money::of(minorUnits: 501, currency: Currency::Eur),
        );

        $this->assertStringContainsString("-    'minorUnits' => 500,\n", $diff);
        $this->assertStringContainsString("+    'minorUnits' => 501,\n", $diff);
    }

    public function test_a_failure_says_the_two_values_are_not_equal(): void
    {
        $failure = $this->failureOf(
            expected: Money::of(minorUnits: 500, currency: Currency::Eur),
            actual: Money::of(minorUnits: 501, currency: Currency::Eur),
        );

        $this->assertSame('Failed asserting that two values are equal.', $failure->getMessage());
    }

    public function test_a_failure_carries_the_expected_and_the_actual_value(): void
    {
        $comparison = $this->failureOf(
            expected: Money::of(minorUnits: 500, currency: Currency::Eur),
            actual: Money::of(minorUnits: 501, currency: Currency::Eur),
        )->getComparisonFailure();

        $expected = $comparison?->getExpected();
        $actual = $comparison?->getActual();

        $this->assertInstanceOf(Money::class, $expected);
        $this->assertInstanceOf(Money::class, $actual);
        EqualityAssertion::assertEqual(
            expected: Money::of(minorUnits: 500, currency: Currency::Eur),
            actual: $expected,
        );
        EqualityAssertion::assertEqual(
            expected: Money::of(minorUnits: 501, currency: Currency::Eur),
            actual: $actual,
        );
    }

    /**
     * @param  Value|UnitEnum|array<array-key, mixed>|string|int|float|bool|null  $expected
     * @param  Value|UnitEnum|array<array-key, mixed>|string|int|float|bool|null  $actual
     */
    private function failureOf(
        Value|UnitEnum|array|string|int|float|bool|null $expected,
        Value|UnitEnum|array|string|int|float|bool|null $actual,
    ): ExpectationFailedException {
        try {
            EqualityAssertion::assertEqual($expected, $actual);
        } catch (ExpectationFailedException $failure) {
            return $failure;
        }

        $this->fail('The assertion passed.');
    }

    /**
     * @param  Value|UnitEnum|array<array-key, mixed>|string|int|float|bool|null  $expected
     * @param  Value|UnitEnum|array<array-key, mixed>|string|int|float|bool|null  $actual
     */
    private function diffOf(
        Value|UnitEnum|array|string|int|float|bool|null $expected,
        Value|UnitEnum|array|string|int|float|bool|null $actual,
    ): string {
        $comparison = $this->failureOf($expected, $actual)->getComparisonFailure();
        if ($comparison === null) {
            $this->fail('The failure has no comparison.');
        }

        return $comparison->getDiff();
    }
}
