<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class SupabaseAuth
{
    private function request()
    {
        $url = config('services.supabase.url');
        $key = config('services.supabase.key');
        if (! is_string($url) || ! str_starts_with($url, 'https://') || ! is_string($key) || $key === '') {
            throw new RuntimeException('Dịch vụ đăng nhập chưa được cấu hình.');
        }

        return Http::baseUrl(rtrim($url, '/').'/auth/v1')
            ->withHeaders(['apikey' => $key])->acceptJson()->timeout(10);
    }

    public function login(string $email, string $password): ?array
    {
        try {
            $response = $this->request()->post('/token?grant_type=password', compact('email', 'password'));
        } catch (ConnectionException) {
            throw new RuntimeException('Không kết nối được dịch vụ đăng nhập.');
        }
        if ($response->status() === 400 || $response->status() === 401) {
            return null;
        }
        if (! $response->successful()) {
            throw new RuntimeException('Dịch vụ đăng nhập hiện không khả dụng.');
        }

        return $this->tokens($response->json());
    }

    public function refresh(string $refreshToken): ?array
    {
        try {
            $response = $this->request()->post('/token?grant_type=refresh_token', ['refresh_token' => $refreshToken]);
        } catch (ConnectionException) {
            throw new RuntimeException('Không kết nối được dịch vụ đăng nhập.');
        }
        if ($response->status() === 400 || $response->status() === 401) {
            return null;
        }
        if (! $response->successful()) {
            throw new RuntimeException('Dịch vụ đăng nhập hiện không khả dụng.');
        }

        return $this->tokens($response->json());
    }

    private function tokens(mixed $data): array
    {
        if (! is_array($data) || ! is_string($data['access_token'] ?? null) || ! is_string($data['refresh_token'] ?? null)
            || ! is_numeric($data['expires_in'] ?? null) || ! is_string($data['user']['id'] ?? null)) {
            throw new RuntimeException('Phản hồi đăng nhập không hợp lệ.');
        }

        return ['access_token' => $data['access_token'], 'refresh_token' => $data['refresh_token'],
            'expires_at' => time() + (int) $data['expires_in'], 'user_id' => $data['user']['id']];
    }

    public function logout(string $accessToken): void
    {
        try {
            $this->request()->withToken($accessToken)->post('/logout?scope=local');
        } catch (\Throwable) {
            // Xóa session cục bộ ngay cả khi Supabase không truy cập được.
        }
    }
}
