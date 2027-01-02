<?php

declare(strict_types=1);

namespace JsonSchema\Tool;

/**
 * @internal
 */
class Divisibility
{
    /** The tolerance grows with the quotient, above this one it would accept numbers that are clearly not multiples */
    private const MAX_QUOTIENT_WITH_TOLERANCE = 1e12;

    /**
     * Whether the number is an integer multiple of the divisor, nothing is a multiple of zero
     *
     * @param int|float $number
     * @param int|float $divisor
     */
    public static function isMultipleOf($number, $divisor): bool
    {
        if ($divisor == 0) {
            return false;
        }

        if (is_int($number) && is_int($divisor)) {
            return $number % $divisor === 0;
        }

        if ($number == 0) {
            return true;
        }

        if (!is_finite((float) $number) || !is_finite((float) $divisor)) {
            return false;
        }

        if (self::isDecimalMultipleOf($number, $divisor)) {
            return true;
        }

        $isIntegral = floor((float) $number) === (float) $number && floor((float) $divisor) === (float) $divisor;

        return !$isIntegral && self::isWithinRoundingError($number, $divisor);
    }

    /**
     * A calculated value such as 0.1 + 0.2 is not exactly the decimal it stands for. It needs more than 15 significant
     * digits then, while a decimal with up to 15 digits is never changed by reading it as a float.
     *
     * @param int|float $number
     * @param int|float $divisor
     */
    private static function isWithinRoundingError($number, $divisor): bool
    {
        $quotient = abs($number / $divisor);
        $multiple = round($quotient);

        return $multiple > 0
            && $quotient < self::MAX_QUOTIENT_WITH_TOLERANCE
            && abs($quotient - $multiple) <= 4 * PHP_FLOAT_EPSILON * $quotient
            && (strlen(self::toDecimal($number)[0]) > PHP_FLOAT_DIG || strlen(self::toDecimal($divisor)[0]) > PHP_FLOAT_DIG);
    }

    /**
     * Compares the shortest decimals of the numbers exactly, since a float such as 0.01 or 1e23 is only close to the
     * decimal it was read from. Digits that a float cannot hold, such as the last ones of a 20-digit integer, are lost.
     *
     * @param int|float $number
     * @param int|float $divisor
     */
    private static function isDecimalMultipleOf($number, $divisor): bool
    {
        [$digits, $exponent] = self::toDecimal($number);
        [$divisorDigits, $divisorExponent] = self::toDecimal($divisor);

        // The digits do not end with a zero, so a number with more decimal places than the divisor is not its multiple
        $zeros = $exponent - $divisorExponent;
        if ($zeros < 0) {
            return false;
        }

        $modulus = (int) $divisorDigits;
        if ((string) $modulus !== $divisorDigits || $modulus > intdiv(PHP_INT_MAX, 10)) {
            // the long division below would overflow
            return fmod((float) $number, (float) $divisor) == 0.0;
        }

        $remainder = 0;
        foreach (str_split($digits) as $digit) {
            $remainder = ($remainder * 10 + (int) $digit) % $modulus;
        }
        for (; $zeros > 0 && $remainder !== 0; $zeros--) {
            $remainder = $remainder * 10 % $modulus;
        }

        return $remainder === 0;
    }

    /**
     * The shortest decimal that is read as the same number, without its sign
     *
     * @param int|float $number A finite number other than zero
     *
     * @return array{string, int} Digits without leading and trailing zeros, and the power of ten they are multiplied by
     */
    private static function toDecimal($number): array
    {
        if (is_int($number)) {
            $digits = ltrim((string) $number, '-');
            $exponent = 0;
        } else {
            // 15 to 17 significant digits, or fewer for subnormal numbers, independent of the serialize_precision
            // setting and of the locale
            $precision = abs($number) < PHP_FLOAT_MIN ? 0 : 14;
            do {
                $decimal = str_replace(',', '.', sprintf('%.' . $precision . 'e', abs($number)));
            } while ((float) $decimal !== abs($number) && ++$precision <= 16);

            [$mantissa, $power] = explode('e', $decimal);
            $digits = str_replace('.', '', $mantissa);
            $exponent = (int) $power - strlen($digits) + 1;
        }

        $significant = rtrim($digits, '0');

        return [$significant, $exponent + strlen($digits) - strlen($significant)];
    }
}
