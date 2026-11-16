<?php

namespace App\Http\Controllers\Catalog;

use App\Http\Controllers\Controller;
use App\Http\Requests\Catalog\ProductImageRequest;
use App\Services\Catalog\ProductImages;
use Illuminate\Http\Request;
use App\Services\Catalog\ProductStorageException;

class ProductImageController extends Controller
{
    private function token(Request $request): string
    {
        return (string) $request->session()->get('supabase.access_token', '');
    }

    public function show(Request $request, string $product, string $image, ProductImages $images)
    {
        try {
            $url = $images->signedUrl($request->user()->store_id, $product, $image, $this->token($request));
            return redirect()->away($url)->header('Cache-Control', 'private, no-store');
        } catch (ProductStorageException) {
            return response('Không thể tải ảnh.', 503)->header('Cache-Control', 'no-store');
        }
    }

    public function store(ProductImageRequest $request, string $product, ProductImages $images)
    {
        try {
            $images->upload($request->user()->store_id, $product, $request->file('image'), $this->token($request));
            return back()->with('success', 'Đã tải ảnh lên.');
        } catch (ProductStorageException $e) {
            return back()->withErrors(['image' => $e->getMessage()]);
        }
    }

    public function primary(Request $request, string $product, string $image, ProductImages $images)
    {
        $images->primary($request->user()->store_id, $product, $image);
        return back()->with('success', 'Đã chọn ảnh đại diện.');
    }

    public function move(Request $request, string $product, string $image, ProductImages $images)
    {
        $data = $request->validate(['direction' => ['required', 'in:up,down']]);
        $images->move($request->user()->store_id, $product, $image, $data['direction']);
        return back()->with('success', 'Đã sắp xếp ảnh.');
    }

    public function destroy(Request $request, string $product, string $image, ProductImages $images)
    {
        try {
            $images->delete($request->user()->store_id, $product, $image, $this->token($request));
            return back()->with('success', 'Đã xóa ảnh.');
        } catch (ProductStorageException $e) {
            return back()->withErrors(['image' => $e->getMessage()]);
        }
    }
}
