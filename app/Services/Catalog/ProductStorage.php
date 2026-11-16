<?php

namespace App\Services\Catalog;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ProductStorage
{
    private function request(string $token)
    {
        $url = config('services.supabase.url');
        $key = config('services.supabase.key');
        if (! is_string($url) || ! str_starts_with($url, 'https://') || ! is_string($key) || $key === '' || $token === '') {
            throw new ProductStorageException('Storage chưa được cấu hình.');
        }
        return Http::baseUrl(rtrim($url, '/').'/storage/v1')
            ->withHeaders(['apikey' => $key])->withToken($token)->timeout(20);
    }

    private function objectPath(string $path): string
    {
        return implode('/', array_map('rawurlencode', explode('/', $path)));
    }

    private function diagnostic(string $operation, string $path, string $kind, ?Response $response = null): void
    {
        $imageId = preg_match('/\A[0-9a-f-]{36}\/[0-9a-f-]{36}\/([0-9a-f-]{36})\.(jpg|png|webp)\z/', $path, $matches) ? $matches[1] : null;
        $codes = ['AccessDenied', 'unauthorized', 'Unauthorized', 'InvalidJWT', 'NoSuchBucket', 'NoSuchKey', 'EntityTooLarge', 'InvalidMimeType', 'Duplicate', 'ResourceAlreadyExists', 'SlowDown', 'InvalidRequest', 'InternalError'];
        $messages = [
            'new row violates row-level security policy',
            'new row violates row-level security policy for table "objects"',
            'The resource already exists',
            'Bucket not found',
            'The resource was not found',
            'Invalid JWT',
            'jwt expired',
            'Unauthorized',
            'Access denied',
        ];
        $code = $response?->json('code') ?? $response?->json('error');
        $message = $response?->json('message');
        Log::error('product_storage.request_failed', [
            'operation' => $operation,
            'image_id' => $imageId,
            'kind' => $kind,
            'http_status' => $response?->status(),
            'error_code' => is_string($code) && in_array($code, $codes, true) ? $code : ($code === null ? null : '[redacted]'),
            'message' => is_string($message) && in_array($message, $messages, true) ? $message : ($message === null ? null : '[redacted]'),
        ]);
    }

    public function upload(string $token, string $path, UploadedFile $file): void
    {
        try {
            $response = $this->request($token)->withBody(file_get_contents($file->getRealPath()), $file->getMimeType())
                ->post('/object/product-images/'.$this->objectPath($path));
        } catch (ProductStorageException) {
            $this->diagnostic('upload', $path, 'configuration');
            throw new ProductStorageException('Không thể tải ảnh lên Storage. Kiểm tra quyền và kết nối.');
        } catch (ConnectionException) {
            $this->diagnostic('upload', $path, 'connection');
            throw new ProductStorageException('Không thể tải ảnh lên Storage. Kiểm tra quyền và kết nối.');
        } catch (\Throwable) {
            $this->diagnostic('upload', $path, 'local_error');
            throw new ProductStorageException('Không thể tải ảnh lên Storage. Kiểm tra quyền và kết nối.');
        }
        if (! $response->successful()) {
            $this->diagnostic('upload', $path, 'http_response', $response);
            throw new ProductStorageException('Không thể tải ảnh lên Storage. Kiểm tra quyền và kết nối.');
        }
    }

    public function delete(string $token, string $path): void
    {
        try {
            $response = $this->request($token)->delete('/object/product-images', ['prefixes' => [$path]]);
        } catch (ProductStorageException) {
            $this->diagnostic('delete', $path, 'configuration');
            throw new ProductStorageException('Không thể xóa ảnh khỏi Storage. Kiểm tra quyền và kết nối.');
        } catch (ConnectionException) {
            $this->diagnostic('delete', $path, 'connection');
            throw new ProductStorageException('Không thể xóa ảnh khỏi Storage. Kiểm tra quyền và kết nối.');
        } catch (\Throwable) {
            $this->diagnostic('delete', $path, 'local_error');
            throw new ProductStorageException('Không thể xóa ảnh khỏi Storage. Kiểm tra quyền và kết nối.');
        }
        if (! $response->successful() || ! is_array($response->json()) || count($response->json()) === 0) {
            $this->diagnostic('delete', $path, $response->successful() ? 'response_invalid' : 'http_response', $response);
            throw new ProductStorageException('Không thể xóa ảnh khỏi Storage. Kiểm tra quyền và kết nối.');
        }
    }

    public function signedUrl(string $token, string $path): string
    {
        try {
            $response = $this->request($token)->post('/object/sign/product-images/'.$this->objectPath($path), ['expiresIn' => 300]);
        } catch (ProductStorageException) {
            $this->diagnostic('signed_url', $path, 'configuration');
            throw new ProductStorageException('Không thể xem ảnh từ Storage. Kiểm tra quyền và kết nối.');
        } catch (ConnectionException) {
            $this->diagnostic('signed_url', $path, 'connection');
            throw new ProductStorageException('Không thể xem ảnh từ Storage. Kiểm tra quyền và kết nối.');
        } catch (\Throwable) {
            $this->diagnostic('signed_url', $path, 'local_error');
            throw new ProductStorageException('Không thể xem ảnh từ Storage. Kiểm tra quyền và kết nối.');
        }
        $signed = $response->json('signedURL');
        if (! $response->successful() || ! is_string($signed) || ! str_starts_with($signed, '/object/sign/product-images/')) {
            $this->diagnostic('signed_url', $path, $response->successful() ? 'response_invalid' : 'http_response', $response);
            throw new ProductStorageException('Không thể xem ảnh từ Storage. Kiểm tra quyền và kết nối.');
        }
        return rtrim(config('services.supabase.url'), '/').'/storage/v1'.$signed;
    }
}
