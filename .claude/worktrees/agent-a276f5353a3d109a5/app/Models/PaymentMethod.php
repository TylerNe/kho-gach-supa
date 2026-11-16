<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentMethod extends Model
{
    protected $fillable = ['code', 'name', 'is_system', 'is_active'];

    protected $casts = ['is_system' => 'boolean', 'is_active' => 'boolean'];

    public static function options(): array
    {
        return static::where('is_active', true)->orderBy('id')->pluck('name', 'id')->all();
    }
}
