<?php

namespace App\Services;

use App\Models\Profile;

class CurrentProfile
{
    public function forUser(string $userId): ?Profile
    {
        return Profile::query()->select('profiles.*')
            ->join('stores', 'stores.id', '=', 'profiles.store_id')
            ->where('profiles.auth_user_id', $userId)
            ->where('profiles.is_active', true)
            ->where('stores.is_active', true)
            ->first();
    }
}
