<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Warehouse extends Model
{
    use HasFactory;

    protected $fillable = ['code', 'name', 'address', 'is_default', 'is_active'];

    protected $casts = ['is_default' => 'boolean', 'is_active' => 'boolean'];

    public function lots(): HasMany
    {
        return $this->hasMany(StockLot::class);
    }

    public static function default(): self
    {
        return static::where('is_default', true)->first()
            ?? static::where('is_active', true)->orderBy('id')->firstOrFail();
    }
}
