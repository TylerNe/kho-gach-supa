<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        \Illuminate\Support\Facades\Gate::define('manage-store', fn (\App\Models\Profile $profile) => $profile->is_active && $profile->role === 'owner');
        \Illuminate\Support\Facades\Gate::define('access-store', fn (\App\Models\Profile $profile, string $storeId) => $profile->is_active && $profile->store_id === $storeId);
        \Illuminate\Support\Facades\Gate::define('manage-purchase-draft', fn (\App\Models\Profile $profile) => $profile->is_active && in_array($profile->role, ['owner', 'staff'], true));
    }
}
