<?php

namespace App\Enums;

enum Unit: string
{
    case Box = 'box';
    case M2 = 'm2';
    case Piece = 'piece';

    public function label(): string
    {
        return match ($this) {
            self::Box => 'Thùng',
            self::M2 => 'm²',
            self::Piece => 'Viên',
        };
    }

    public static function options(): array
    {
        return array_combine(
            array_map(fn (self $c) => $c->value, self::cases()),
            array_map(fn (self $c) => $c->label(), self::cases()),
        );
    }
}
