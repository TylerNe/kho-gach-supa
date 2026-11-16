<?php

namespace App\Support;

use App\Enums\Unit;

/**
 * Quy đổi đơn vị gạch. Đơn vị tồn chuẩn = VIÊN (số nguyên).
 *
 * Quy tắc làm tròn (đã thống nhất với chủ cửa hàng):
 *  - Nhập theo THÙNG: phải là số nguyên thùng.
 *  - Nhập theo m²: làm tròn LÊN số thùng nguyên, rồi đổi ra viên.
 *  - Nhập theo VIÊN: số nguyên viên (bán lẻ viên).
 */
final class Units
{
    public static function toPieces(Unit $unit, string|int $quantityInput, int $piecesPerBox, string $m2PerBox): int
    {
        $qty = Money::of($quantityInput);
        if (Money::cmp($qty, '0') <= 0) {
            throw new \InvalidArgumentException('Số lượng phải lớn hơn 0.');
        }
        if ($piecesPerBox <= 0 || Money::cmp($m2PerBox, '0') <= 0) {
            throw new \InvalidArgumentException('Quy cách sản phẩm không hợp lệ.');
        }

        return match ($unit) {
            Unit::Box => self::requireInteger($qty, 'thùng') * $piecesPerBox,
            Unit::Piece => self::requireInteger($qty, 'viên'),
            Unit::M2 => self::boxesForM2($qty, $m2PerBox) * $piecesPerBox,
        };
    }

    /** Số thùng cần để phủ diện tích (làm tròn lên). */
    public static function boxesForM2(string $m2, string $m2PerBox): int
    {
        $raw = bcdiv(Money::of($m2), Money::of($m2PerBox), 8);
        $floor = bcadd($raw, '0', 0);

        return (int) (bccomp($raw, $floor, 8) > 0 ? bcadd($floor, '1', 0) : $floor);
    }

    /** Số lượng tính tiền theo đơn vị đã chọn, từ số viên thực tế. */
    public static function billedQuantity(Unit $unit, int $pieces, int $piecesPerBox, string $m2PerBox): string
    {
        return match ($unit) {
            Unit::Piece => (string) $pieces,
            Unit::Box => Money::round(Money::div((string) $pieces, (string) $piecesPerBox, 8), 4),
            Unit::M2 => self::m2($pieces, $piecesPerBox, $m2PerBox),
        };
    }

    public static function m2(int $pieces, int $piecesPerBox, string $m2PerBox): string
    {
        return Money::round(Money::div(Money::mul((string) $pieces, $m2PerBox), (string) $piecesPerBox, 8), 4);
    }

    /** Số viên tương ứng 1 đơn vị (có thể là số thập phân với m²). */
    public static function piecesPerUnit(Unit $unit, int $piecesPerBox, string $m2PerBox): string
    {
        return match ($unit) {
            Unit::Piece => '1',
            Unit::Box => (string) $piecesPerBox,
            Unit::M2 => Money::div((string) $piecesPerBox, $m2PerBox, 8),
        };
    }

    /** Quy đổi đơn giá giữa các đơn vị, làm tròn đến đồng. */
    public static function convertPrice(string|int $price, Unit $from, Unit $to, int $piecesPerBox, string $m2PerBox): string
    {
        if ($from === $to) {
            return Money::round($price);
        }
        $perPiece = Money::div($price, self::piecesPerUnit($from, $piecesPerBox, $m2PerBox), 8);

        return Money::round(Money::mul($perPiece, self::piecesPerUnit($to, $piecesPerBox, $m2PerBox), 8));
    }

    /** Giá theo đơn vị → giá / viên (giữ 4 chữ số thập phân). */
    public static function pricePerPiece(string|int $price, Unit $unit, int $piecesPerBox, string $m2PerBox): string
    {
        return Money::round(Money::div($price, self::piecesPerUnit($unit, $piecesPerBox, $m2PerBox), 8), 4);
    }

    /** "12 thùng 3 viên" */
    public static function describe(int $pieces, int $piecesPerBox): string
    {
        $negative = $pieces < 0;
        $abs = abs($pieces);
        $boxes = intdiv($abs, max($piecesPerBox, 1));
        $rest = $abs % max($piecesPerBox, 1);
        $parts = [];
        if ($boxes > 0) {
            $parts[] = number_format($boxes, 0, ',', '.').' thùng';
        }
        if ($rest > 0 || $boxes === 0) {
            $parts[] = number_format($rest, 0, ',', '.').' viên';
        }

        return ($negative ? '-' : '').implode(' ', $parts);
    }

    private static function requireInteger(string $qty, string $label): int
    {
        if (bccomp($qty, bcadd($qty, '0', 0), 8) !== 0) {
            throw new \InvalidArgumentException("Số lượng theo {$label} phải là số nguyên.");
        }

        return (int) bcadd($qty, '0', 0);
    }
}
