<?php

namespace App\Support;

/**
 * Phép tính tiền/số thập phân bằng bcmath trên chuỗi — KHÔNG dùng float.
 * Tiền VNĐ được làm tròn về đồng (0 chữ số thập phân) theo kiểu half-up.
 */
final class Money
{
    public const SCALE = 6;

    public static function of(int|float|string|null $value): string
    {
        if ($value === null || $value === '') {
            return '0';
        }
        if (is_float($value)) {
            // chỉ chấp nhận float từ nguồn tin cậy; chuyển qua chuỗi cố định
            $value = number_format($value, self::SCALE, '.', '');
        }
        $value = trim((string) $value);

        if (! preg_match('/^-?\d+(\.\d+)?$/', $value)) {
            throw new \InvalidArgumentException("Giá trị số không hợp lệ: {$value}");
        }

        return $value;
    }

    public static function add(int|string|null ...$values): string
    {
        $sum = '0';
        foreach ($values as $v) {
            $sum = bcadd($sum, self::of($v), self::SCALE);
        }

        return self::trim($sum);
    }

    public static function sub(int|string|null $a, int|string|null $b): string
    {
        return self::trim(bcsub(self::of($a), self::of($b), self::SCALE));
    }

    public static function mul(int|string|null $a, int|string|null $b, int $scale = self::SCALE): string
    {
        return self::trim(bcmul(self::of($a), self::of($b), $scale));
    }

    public static function div(int|string|null $a, int|string|null $b, int $scale = self::SCALE): string
    {
        $b = self::of($b);
        if (bccomp($b, '0', self::SCALE) === 0) {
            throw new \DivisionByZeroError('Chia cho 0');
        }

        return self::trim(bcdiv(self::of($a), $b, $scale));
    }

    /** Làm tròn half-up (đối xứng với số âm). */
    public static function round(int|string|null $value, int $places = 0): string
    {
        $value = self::of($value);
        $half = '0.'.str_repeat('0', $places).'5';
        $result = bccomp($value, '0', self::SCALE + 2) >= 0
            ? bcadd($value, $half, $places)
            : bcsub($value, $half, $places);

        return self::trim($result);
    }

    public static function cmp(int|string|null $a, int|string|null $b): int
    {
        return bccomp(self::of($a), self::of($b), self::SCALE);
    }

    public static function isZero(int|string|null $a): bool
    {
        return self::cmp($a, '0') === 0;
    }

    public static function max(int|string|null $a, int|string|null $b): string
    {
        return self::cmp($a, $b) >= 0 ? self::of($a) : self::of($b);
    }

    public static function min(int|string|null $a, int|string|null $b): string
    {
        return self::cmp($a, $b) <= 0 ? self::of($a) : self::of($b);
    }

    public static function neg(int|string|null $a): string
    {
        return self::sub('0', $a);
    }

    /** Phân bổ $total theo tỷ trọng $weights, phần dư dồn vào phần tử cuối. Trả về số đồng nguyên. */
    public static function allocate(int|string $total, array $weights): array
    {
        $total = self::round($total);
        $sumWeights = self::add(...array_values($weights));
        $keys = array_keys($weights);
        $result = array_fill_keys($keys, '0');

        if ($keys === [] || self::isZero($sumWeights)) {
            return $result;
        }

        $allocated = '0';
        $last = end($keys);
        foreach ($keys as $key) {
            if ($key === $last) {
                $result[$key] = self::sub($total, $allocated);
                break;
            }
            $share = self::round(self::div(self::mul($total, $weights[$key]), $sumWeights));
            $result[$key] = $share;
            $allocated = self::add($allocated, $share);
        }

        return $result;
    }

    /** Định dạng vi-VN: 1.250.000 ₫ */
    public static function format(int|string|null $value, bool $withSymbol = true): string
    {
        $rounded = self::round($value ?? '0');
        $negative = str_starts_with($rounded, '-');
        $digits = ltrim($rounded, '-');
        $formatted = strrev(implode('.', str_split(strrev($digits), 3)));

        return ($negative ? '-' : '').$formatted.($withSymbol ? ' ₫' : '');
    }

    /** Định dạng số thập phân kiểu Việt Nam: 1.234,56 */
    public static function number(int|string|null $value, int $decimals = 2): string
    {
        $value = self::round($value ?? '0', $decimals);
        $negative = str_starts_with($value, '-');
        [$int, $frac] = array_pad(explode('.', ltrim($value, '-'), 2), 2, '');
        $int = strrev(implode('.', str_split(strrev($int), 3)));
        $frac = rtrim(str_pad($frac, $decimals, '0'), '0');

        return ($negative ? '-' : '').$int.($frac !== '' ? ','.$frac : '');
    }

    /** Chuyển chuỗi người dùng nhập ("1.250.000", "1250000", "1,5") về dạng chuẩn bcmath. */
    public static function parseInput(?string $input): string
    {
        $s = trim((string) $input);
        if ($s === '') {
            return '0';
        }
        $s = str_replace([' ', '₫', 'đ'], '', $s);
        // Có cả '.' và ',' → '.' là ngăn cách nghìn, ',' là thập phân
        if (str_contains($s, ',') && str_contains($s, '.')) {
            $s = str_replace('.', '', $s);
            $s = str_replace(',', '.', $s);
        } elseif (str_contains($s, ',')) {
            $s = str_replace(',', '.', $s);
        } elseif (preg_match('/^\d{1,3}(\.\d{3})+$/', $s)) {
            $s = str_replace('.', '', $s);
        }

        return self::of($s);
    }

    private static function trim(string $value): string
    {
        if (str_contains($value, '.')) {
            $value = rtrim(rtrim($value, '0'), '.');
        }
        if ($value === '-0' || $value === '') {
            return '0';
        }

        return $value;
    }
}
