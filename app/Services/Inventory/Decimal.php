<?php

namespace App\Services\Inventory;

use Illuminate\Validation\ValidationException;

class Decimal
{
    public static function input(string $value, int $precision, int $scale, string $field, bool $positive = false): string
    {
        if (! preg_match('/^(?:0|[1-9][0-9]*)(?:\.[0-9]+)?$/D', $value)) {
            throw ValidationException::withMessages([$field => 'Vui lòng nhập số thập phân không âm hợp lệ.']);
        }
        [$whole, $fraction] = array_pad(explode('.', $value, 2), 2, '');
        if (strlen($whole) > $precision - $scale || strlen($fraction) > $scale || ($positive && bccomp($value, '0', $scale) <= 0)) {
            throw ValidationException::withMessages([$field => 'Số vượt giới hạn hoặc không lớn hơn 0.']);
        }
        return $value;
    }

    public static function fit(string $value, int $precision, int $scale, string $field): string
    {
        $unsigned = ltrim($value, '-');
        [$whole, $fraction] = array_pad(explode('.', $unsigned, 2), 2, '');
        if (strlen(ltrim($whole, '0')) > $precision - $scale || strlen(rtrim($fraction, '0')) > $scale) {
            throw ValidationException::withMessages([$field => 'Kết quả vượt giới hạn lưu trữ.']);
        }
        return bcadd($value, '0', $scale);
    }

    public static function round(string $value, int $scale): string
    {
        $increment = '0.'.str_repeat('0', $scale).'5';
        return bcadd($value, str_starts_with($value, '-') ? '-'.$increment : $increment, $scale);
    }

    public static function vnd(string $value): string
    {
        [$whole, $fraction] = array_pad(explode('.', $value, 2), 2, '');
        $fraction = rtrim($fraction, '0');
        return preg_replace('/\B(?=(\d{3})+(?!\d))/', ',', $whole).($fraction === '' ? '' : '.'.$fraction).' ₫';
    }

    public static function area(string $quantity, string $unit, string $area, string $pieces): string
    {
        $result = match ($unit) {
            'm2' => $quantity,
            'piece' => bcmul($quantity, $area, 16),
            'box' => bcmul(bcmul($quantity, $area, 12), $pieces, 16),
            default => throw ValidationException::withMessages(['unit' => 'Đơn vị không hợp lệ.']),
        };
        return self::fit($result, 32, 16, 'quantity');
    }
}
