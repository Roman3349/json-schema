<?php

declare(strict_types=1);

namespace JsonSchema\Tests\Tool;

use JsonSchema\Tool\Divisibility;
use PHPUnit\Framework\TestCase;

class DivisibilityTest extends TestCase
{
    /**
     * @dataProvider multipleDataProvider
     *
     * @param int|float $number
     * @param int|float $divisor
     */
    public function testMultiple($number, $divisor): void
    {
        self::assertTrue(Divisibility::isMultipleOf($number, $divisor));
    }

    /**
     * @dataProvider notMultipleDataProvider
     *
     * @param int|float $number
     * @param int|float $divisor
     */
    public function testNotMultiple($number, $divisor): void
    {
        self::assertFalse(Divisibility::isMultipleOf($number, $divisor));
    }

    public static function multipleDataProvider(): \Generator
    {
        yield 'Integers' => [10, 2];
        yield 'Largest integer' => [PHP_INT_MAX, PHP_INT_MAX];
        yield 'Smallest integer and minus one' => [PHP_INT_MIN, -1];
        yield 'Integer and float' => [10, 2.5];
        yield 'Negative number' => [-7.5, 2.5];
        yield 'Negative divisor' => [7.5, -2.5];
        yield 'Zero' => [0, 1.5];
        yield 'Zero as float' => [0.0, 0.1];
        yield 'Decimals' => [0.0075, 0.0001];
        yield 'Large decimal' => [1000000.07, 0.01];
        yield 'Very small numbers' => [4e-8, 1e-8];
        yield 'Large number and very small divisor' => [12391239123.0, 1e-8];
        yield 'Calculated float with a rounding error' => [0.1 + 0.2, 0.1];
        yield 'Integral floats above 2^53' => [3e20, 3];
        yield 'Quotient that overflows, but the number is a multiple' => [1e308, 0.5];
        yield 'Quotient that overflows, decimal divisor' => [1e308, 0.01];
        yield 'Integer above the integer range' => [12345678901234567890, 10];
        yield 'Largest unsigned 64-bit integer' => [18446744073709551615, 5];
        yield 'Power of ten that is not exact as a float' => [1e23, 10];
        yield 'Large quotient' => [123456789012.34, 0.01];
        yield 'Negative number with a large quotient' => [-1e15, 0.5];
        yield 'Subnormal numbers' => [1e-320, 1e-321];
        yield 'Calculated sum' => [array_sum(array_fill(0, 10, 0.1)), 0.1];
    }

    public static function notMultipleDataProvider(): \Generator
    {
        yield 'Integers' => [7, 2];
        yield 'Largest integer' => [PHP_INT_MAX, 2];
        yield 'Integer and float' => [35, 1.5];
        yield 'Decimals' => [0.00751, 0.0001];
        yield 'Large decimal' => [1000000.075, 0.01];
        yield 'Very small numbers' => [1.5e-8, 1e-8];
        yield 'Very close to a multiple' => [8.75000000000001, 0.25];
        yield 'Much smaller than the divisor' => [1e-20, 1];
        yield 'Integral floats above 2^53' => [1e20, 3];
        yield 'Quotient that overflows' => [1e308, 0.123456789];
        yield 'Fraction with a large quotient' => [562949953421313.5, 1];
        yield 'Decimal with a large quotient' => [1234567890123.4505, 0.01];
        yield 'Large number and a divisor that is not its divisor' => [1e15, 0.3];
        yield 'Integer very close to a multiple of a decimal' => [900089990000, 1.0001];
        yield 'Decimal very close to a multiple' => [1000001.0001, 1.0000000001];
        yield 'Divisor with 15 digits' => [9.99999990999995, 0.123456789012345];
        yield 'Quotient that underflows' => [1e-300, 1e30];
        yield 'Infinite number' => [INF, 2];
        yield 'Zero divisor' => [5, 0];
        yield 'Zero divisor as float' => [5.5, 0.0];
    }
}
