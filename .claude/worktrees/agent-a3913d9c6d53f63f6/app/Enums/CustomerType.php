<?php

namespace App\Enums;

enum CustomerType: string
{
    case Retail = 'retail';
    case Contractor = 'contractor';
    case Dealer = 'dealer';

    public function label(): string
    {
        return match ($this) {
            self::Retail => 'Khách lẻ',
            self::Contractor => 'Khách công trình',
            self::Dealer => 'Đại lý',
        };
    }

    public function defaultPriceTier(): string
    {
        return $this === self::Retail ? 'retail' : 'wholesale';
    }

    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn ($c) => [$c->value => $c->label()])->all();
    }
}
