<?php

namespace App\Services\Payroll;

/**
 * Decimal-safe arbitrary precision arithmetic using BCMath (with scale-aware rounding)
 * to eliminate IEEE-754 floating-point drift in financial and Excel parity calculations.
 */
final class DecimalMath
{
    public const INTERNAL_SCALE = 10;

    public static function normalize(int|float|string|null $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_int($value)) {
            return (string) $value;
        }

        if (is_float($value)) {
            return sprintf('%.10F', $value);
        }

        $trimmed = trim((string) $value);
        if ($trimmed === '' || !is_numeric($trimmed)) {
            return null;
        }

        // Convert scientific notation if present
        if (stripos($trimmed, 'e') !== false) {
            return sprintf('%.10F', (float) $trimmed);
        }

        return $trimmed;
    }

    public static function add(int|float|string $a, int|float|string $b, int $scale = self::INTERNAL_SCALE): string
    {
        return bcadd(self::normalize($a) ?? '0', self::normalize($b) ?? '0', $scale);
    }

    public static function sub(int|float|string $a, int|float|string $b, int $scale = self::INTERNAL_SCALE): string
    {
        return bcsub(self::normalize($a) ?? '0', self::normalize($b) ?? '0', $scale);
    }

    public static function mul(int|float|string $a, int|float|string $b, int $scale = self::INTERNAL_SCALE): string
    {
        return bcmul(self::normalize($a) ?? '0', self::normalize($b) ?? '0', $scale);
    }

    public static function div(int|float|string $a, int|float|string $b, int $scale = self::INTERNAL_SCALE): ?string
    {
        $denom = self::normalize($b);
        if ($denom === null || bccomp($denom, '0', self::INTERNAL_SCALE) === 0) {
            return null;
        }

        return bcdiv(self::normalize($a) ?? '0', $denom, $scale);
    }

    public static function comp(int|float|string $a, int|float|string $b, int $scale = self::INTERNAL_SCALE): int
    {
        return bccomp(self::normalize($a) ?? '0', self::normalize($b) ?? '0', $scale);
    }

    /**
     * Round a decimal string half-up (standard accounting / Excel ROUND behavior).
     */
    public static function round(int|float|string $value, int $precision = 2): string
    {
        $normalized = self::normalize($value) ?? '0';
        $isNegative = str_starts_with($normalized, '-');
        $abs = ltrim($normalized, '-+');

        $factor = '0.' . str_repeat('0', $precision) . '5';
        $adjusted = bcadd($abs, $factor, $precision + 2);

        $parts = explode('.', $adjusted, 2);
        $intPart = $parts[0] === '' ? '0' : $parts[0];
        $decPart = substr(str_pad($parts[1] ?? '', $precision, '0'), 0, $precision);

        $result = $precision > 0 ? "{$intPart}.{$decPart}" : $intPart;
        if ($isNegative && bccomp($result, '0', $precision) !== 0) {
            return '-' . $result;
        }

        return $result;
    }

    /**
     * Sum non-null numeric inputs. Returns null if ALL inputs are null.
     *
     * @param array<int, int|float|string|null> $values
     */
    public static function sumNonNull(array $values, int $precision = 2): ?string
    {
        $hasAny = false;
        $total = '0';

        foreach ($values as $v) {
            $norm = self::normalize($v);
            if ($norm !== null) {
                $hasAny = true;
                $total = bcadd($total, $norm, self::INTERNAL_SCALE);
            }
        }

        return $hasAny ? self::round($total, $precision) : null;
    }
}
