<?php

namespace Tests\Feature\Catalog;

use App\Services\Catalog\ProductStorage;
use App\Services\Catalog\ProductStorageException;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class ProductStorageTest extends TestCase
{
    public function test_storage_requests_use_user_token_and_private_endpoints(): void
    {
        config(['services.supabase.url' => 'https://example.supabase.co', 'services.supabase.key' => 'public-test-key']);
        Http::fake([
            '*/object/sign/*' => Http::response(['signedURL' => '/object/sign/product-images/a/b.jpg?token=temporary'], 200),
            '*' => Http::response([['name' => 'a/b.jpg']], 200),
        ]);
        $storage = app(ProductStorage::class);
        $storage->upload('user-test-token', 'a/b.jpg', UploadedFile::fake()->image('tile.jpg'));
        $url = $storage->signedUrl('user-test-token', 'a/b.jpg');
        $storage->delete('user-test-token', 'a/b.jpg');
        $this->assertStringStartsWith('https://example.supabase.co/storage/v1/object/sign/product-images/', $url);
        Http::assertSentCount(3);
        Http::assertSent(fn (Request $request) => $request->hasHeader('Authorization', 'Bearer user-test-token') && $request->method() === 'DELETE' && $request['prefixes'] === ['a/b.jpg']);
    }

    public function test_upload_logs_safe_supabase_http_error_details(): void
    {
        config(['services.supabase.url' => 'https://example.supabase.co', 'services.supabase.key' => 'public-test-key']);
        Http::fake(['*' => Http::response(['statusCode' => '403', 'error' => 'unauthorized', 'message' => 'new row violates row-level security policy'], 403)]);
        Log::spy();
        $id = 'aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaaa';
        $path = "bbbbbbbb-bbbb-4bbb-8bbb-bbbbbbbbbbbb/cccccccc-cccc-4ccc-8ccc-cccccccccccc/$id.jpg";
        try {
            app(ProductStorage::class)->upload('user-test-token', $path, UploadedFile::fake()->image('tile.jpg'));
            $this->fail('Expected a Storage failure.');
        } catch (ProductStorageException) {
            Log::shouldHaveReceived('error')->once()->with('product_storage.request_failed', [
                'operation' => 'upload', 'image_id' => $id, 'kind' => 'http_response', 'http_status' => 403,
                'error_code' => 'unauthorized', 'message' => 'new row violates row-level security policy',
            ]);
        }
    }

    public function test_untrusted_error_fields_and_signed_urls_are_never_logged(): void
    {
        config(['services.supabase.url' => 'https://example.supabase.co', 'services.supabase.key' => 'public-test-key']);
        Http::fake(['*' => Http::response(['code' => 'user-test-token', 'message' => 'https://example.invalid/?token=user-test-token'], 403)]);
        Log::spy();
        try {
            app(ProductStorage::class)->signedUrl('user-test-token', 'not-a-valid-path');
            $this->fail('Expected a Storage failure.');
        } catch (ProductStorageException) {
            Log::shouldHaveReceived('error')->once()->with('product_storage.request_failed', [
                'operation' => 'signed_url', 'image_id' => null, 'kind' => 'http_response', 'http_status' => 403,
                'error_code' => '[redacted]', 'message' => '[redacted]',
            ]);
        }
    }

    public function test_connection_failure_is_distinct_from_http_response(): void
    {
        config(['services.supabase.url' => 'https://example.supabase.co', 'services.supabase.key' => 'public-test-key']);
        Http::fake(['*' => Http::failedConnection('sensitive connection details')]);
        Log::spy();
        try {
            app(ProductStorage::class)->delete('user-test-token', 'not-a-valid-path');
            $this->fail('Expected a Storage failure.');
        } catch (ProductStorageException) {
            Log::shouldHaveReceived('error')->once()->with('product_storage.request_failed', [
                'operation' => 'delete', 'image_id' => null, 'kind' => 'connection', 'http_status' => null,
                'error_code' => null, 'message' => null,
            ]);
        }
    }

    public function test_empty_storage_delete_result_is_treated_as_failure(): void
    {
        config(['services.supabase.url' => 'https://example.supabase.co', 'services.supabase.key' => 'public-test-key']);
        Http::fake(['*' => Http::response([], 200)]);
        $this->expectException(ProductStorageException::class);
        app(ProductStorage::class)->delete('user-test-token', 'a/b.jpg');
    }
}
