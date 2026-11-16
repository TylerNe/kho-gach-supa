<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ReportPasscode extends Model
{
    use HasFactory;

    protected $fillable = [
        'passcode',
        'description',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * Get the active passcode
     */
    public static function getActivePasscode(): ?string
    {
        return self::where('is_active', true)
            ->orderByDesc('created_at')
            ->value('passcode');
    }

    /**
     * Verify passcode
     */
    public static function verify(string $passcode): bool
    {
        return self::where('passcode', $passcode)
            ->where('is_active', true)
            ->exists();
    }
}
