<?php

namespace App\Services\Catalog;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ProductImages
{
    public function __construct(private ProductCatalog $catalog, private ProductStorage $storage) {}

    public function all(string $store, string $product)
    {
        $this->catalog->find($store, $product);
        return DB::table('product_images')->where('store_id', $store)->where('product_id', $product)->where('is_active', true)->orderBy('sort_order')->orderBy('id')->get();
    }

    private function image(string $store, string $product, string $id): object
    {
        $this->catalog->find($store, $product);
        return DB::table('product_images')->where('store_id', $store)->where('product_id', $product)->where('id', $id)->where('is_active', true)->first() ?? abort(404);
    }

    public function signedUrl(string $store, string $product, string $id, string $token): string
    {
        $image = $this->image($store, $product, $id);
        return $this->storage->signedUrl($token, $image->storage_path);
    }

    public function upload(string $store, string $product, UploadedFile $file, string $token): void
    {
        Gate::authorize('manage-store');
        $this->catalog->find($store, $product);
        $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        $extension = $extensions[$file->getMimeType()] ?? abort(422);
        $id = (string) Str::uuid();
        $path = $store.'/'.$product.'/'.$id.'.'.$extension;
        $context = ['store_id' => $store, 'product_id' => $product, 'image_id' => $id, 'path' => $path];
        Log::warning('product_image.upload_started', $context);
        $stage = 'storage';
        try {
            $this->storage->upload($token, $path, $file);
            $stage = 'metadata';
            DB::transaction(function () use ($store, $product, $id, $path) {
                DB::table('products')->where('store_id', $store)->where('id', $product)->lockForUpdate()->first() ?? abort(404);
                $query = DB::table('product_images')->where('store_id', $store)->where('product_id', $product)->where('is_active', true);
                $order = (int) (clone $query)->max('sort_order') + 1;
                DB::table('product_images')->insert(['id' => $id, 'store_id' => $store, 'product_id' => $product, 'storage_path' => $path, 'sort_order' => $order, 'is_primary' => ! (clone $query)->exists(), 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
            });
        } catch (\Throwable) {
            if ($stage === 'metadata') Log::error('product_image.upload_metadata_unconfirmed', $context);
            Log::error('product_image.upload_unconfirmed', $context);
            throw new ProductStorageException('Không thể xác nhận tải ảnh. Cần kiểm tra đối soát trước khi thử lại.');
        }
        Log::warning('product_image.upload_completed', $context);
    }

    public function primary(string $store, string $product, string $id): void
    {
        Gate::authorize('manage-store');
        $this->image($store, $product, $id);
        DB::transaction(function () use ($store, $product, $id) {
            DB::table('products')->where('store_id', $store)->where('id', $product)->lockForUpdate()->first() ?? abort(404);
            $query = DB::table('product_images')->where('store_id', $store)->where('product_id', $product)->where('is_active', true);
            abort_unless((clone $query)->where('id', $id)->exists(), 404);
            (clone $query)->update(['is_primary' => false, 'updated_at' => now()]);
            (clone $query)->where('id', $id)->update(['is_primary' => true, 'updated_at' => now()]);
        });
    }

    public function move(string $store, string $product, string $id, string $direction): void
    {
        Gate::authorize('manage-store');
        $this->image($store, $product, $id);
        DB::transaction(function () use ($store, $product, $id, $direction) {
            DB::table('products')->where('store_id', $store)->where('id', $product)->lockForUpdate()->first() ?? abort(404);
            $items = DB::table('product_images')->where('store_id', $store)->where('product_id', $product)->where('is_active', true)->orderBy('sort_order')->orderBy('id')->get();
            $index = $items->search(fn ($item) => $item->id === $id);
            abort_if($index === false, 404);
            $other = $direction === 'up' ? $index - 1 : $index + 1;
            if ($other < 0 || $other >= $items->count()) return;
            $array = $items->all();
            [$array[$index], $array[$other]] = [$array[$other], $array[$index]];
            foreach ($array as $position => $item) {
                DB::table('product_images')->where('store_id', $store)->where('product_id', $product)->where('id', $item->id)->update(['sort_order' => $position + 1, 'updated_at' => now()]);
            }
        });
    }

    public function delete(string $store, string $product, string $id, string $token): void
    {
        Gate::authorize('manage-store');
        $image = $this->image($store, $product, $id);
        $safePath = preg_match('/\A'.preg_quote($store.'/'.$product.'/'.$id, '/').'\.(jpg|png|webp)\z/', $image->storage_path) ? $image->storage_path : '[invalid]';
        $context = ['store_id' => $store, 'product_id' => $product, 'image_id' => $id, 'path' => $safePath];
        Log::warning('product_image.delete_started', $context);
        $stage = 'before_storage';
        try {
            DB::transaction(function () use ($store, $product, $id, $token, &$stage) {
                DB::table('products')->where('store_id', $store)->where('id', $product)->lockForUpdate()->first() ?? abort(404);
                $image = $this->image($store, $product, $id);
                $stage = 'storage';
                $this->storage->delete($token, $image->storage_path);
                $stage = 'metadata';
                DB::table('product_images')->where('store_id', $store)->where('product_id', $product)->where('id', $id)->update(['is_active' => false, 'is_primary' => false, 'updated_at' => now()]);
                if ($image->is_primary) {
                    $next = DB::table('product_images')->where('store_id', $store)->where('product_id', $product)->where('is_active', true)->orderBy('sort_order')->orderBy('id')->first();
                    if ($next) DB::table('product_images')->where('store_id', $store)->where('product_id', $product)->where('id', $next->id)->update(['is_primary' => true, 'updated_at' => now()]);
                }
            });
        } catch (\Throwable) {
            if ($stage !== 'storage') Log::error('product_image.delete_'.$stage.'_unconfirmed', $context);
            Log::error('product_image.delete_unconfirmed', $context);
            throw new ProductStorageException('Không thể xác nhận xóa ảnh. Cần kiểm tra đối soát trước khi thử lại.');
        }
        Log::warning('product_image.delete_completed', $context);
    }
}
