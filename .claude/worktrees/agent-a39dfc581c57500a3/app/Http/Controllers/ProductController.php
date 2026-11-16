<?php

namespace App\Http\Controllers;

use App\Enums\Unit;
use App\Models\Product;
use App\Models\ProductCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $products = Product::with('category', 'images')
            ->withSum('lots', 'quantity')
            ->search($request->string('q')->toString())
            ->when($request->filled('category'), fn ($query) => $query->where('category_id', $request->integer('category')))
            ->when($request->filled('size'), fn ($query) => $query->where('size', $request->string('size')->toString()))
            ->when($request->filled('status'), fn ($query) => $query->where('is_active', $request->string('status')->toString() === 'active'))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('products.index', compact('products'));
    }

    public function create(): View
    {
        return view('products.create', [
            'product' => new Product(['is_active' => true, 'pieces_per_box' => 1, 'm2_per_box' => 1]),
            'categories' => ProductCategory::where('is_active', true)->orderBy('name')->get(),
            'units' => Unit::options(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validated($request);
        
        $product = Product::create($validated);
        
        // Handle image uploads
        if ($request->hasFile('images')) {
            $this->handleImageUploads($product, $request->file('images'));
        }

        return redirect()->route('products.show', $product)->with('success', 'Đã tạo sản phẩm.');
    }

    public function show(Product $product): View
    {
        $product->load('category', 'images');
        $product->loadSum('lots', 'quantity');
        $lots = $product->lots()->with('warehouse')->orderByDesc('quantity')->get();

        return view('products.show', compact('product', 'lots'));
    }

    public function edit(Product $product): View
    {
        $product->load('images');
        
        return view('products.edit', [
            'product' => $product,
            'categories' => ProductCategory::where('is_active', true)->orderBy('name')->get(),
            'units' => Unit::options(),
        ]);
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $validated = $this->validated($request, $product);
        
        $product->update($validated);
        
        // Handle new image uploads
        if ($request->hasFile('images')) {
            $this->handleImageUploads($product, $request->file('images'));
        }
        
        // Handle image deletion
        if ($request->filled('delete_images')) {
            $this->handleImageDeletion($product, $request->input('delete_images'));
        }
        
        // Update primary image
        if ($request->filled('primary_image_id')) {
            $this->updatePrimaryImage($product, $request->input('primary_image_id'));
        }

        return redirect()->route('products.show', $product)->with('success', 'Đã cập nhật sản phẩm.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        if ($product->hasTransactions()) {
            return back()->with('error', 'Sản phẩm đã phát sinh giao dịch, hãy chuyển sang ngừng kinh doanh thay vì xóa.');
        }

        $product->delete();

        return redirect()->route('products.index')->with('success', 'Đã xóa sản phẩm.');
    }

    private function validated(Request $request, ?Product $product = null): array
    {
        $skuRule = 'unique:products,sku'.($product ? ','.$product->id : '');

        $validated = $request->validate([
            'sku' => ['required', 'string', 'max:50', $skuRule],
            'name' => ['required', 'string', 'max:200'],
            'category_id' => ['nullable', 'exists:product_categories,id'],
            'brand' => ['nullable', 'string', 'max:100'],
            'size' => ['nullable', 'string', 'max:30'],
            'width_cm' => ['nullable', 'numeric', 'min:0'],
            'length_cm' => ['nullable', 'numeric', 'min:0'],
            'material' => ['nullable', 'string', 'max:100'],
            'surface' => ['nullable', 'string', 'max:50'],
            'color' => ['nullable', 'string', 'max:50'],
            'pieces_per_box' => ['required', 'integer', 'min:1'],
            'm2_per_box' => ['required', 'numeric', 'gt:0'],
            'price_unit' => ['required', 'in:box,m2,piece'],
            'reference_cost' => ['required', 'numeric', 'min:0'],
            'retail_price' => ['required', 'numeric', 'min:0'],
            'wholesale_price' => ['required', 'numeric', 'min:0'],
            'min_stock' => ['required', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string'],
        ]);

        $validated['is_active'] = $request->boolean('is_active');

        return $validated;
    }
    
    private function handleImageUploads(Product $product, array $images): void
    {
        $maxOrder = $product->images()->max('sort_order') ?? 0;
        $isFirstImage = $product->images()->count() === 0;
        
        foreach ($images as $index => $image) {
            // Validate MIME type
            $allowedMimes = ['image/jpeg', 'image/png', 'image/webp'];
            if (!in_array($image->getMimeType(), $allowedMimes)) {
                continue;
            }
            
            // Validate file size (max 5MB)
            if ($image->getSize() > 5 * 1024 * 1024) {
                continue;
            }
            
            // Generate safe filename
            $extension = $image->getClientOriginalExtension();
            $filename = 'product_' . $product->id . '_' . time() . '_' . uniqid() . '.' . $extension;
            
            // Store file
            $path = $image->storeAs('products', $filename, 'public');
            
            // Create database record
            $product->images()->create([
                'path' => $path,
                'alt_text' => $product->name,
                'is_primary' => $isFirstImage && $index === 0,
                'sort_order' => $maxOrder + $index + 1,
            ]);
        }
    }
    
    private function handleImageDeletion(Product $product, $imageIds): void
    {
        if (!is_array($imageIds)) {
            $imageIds = [$imageIds];
        }
        
        $images = $product->images()->whereIn('id', $imageIds)->get();
        
        foreach ($images as $image) {
            // Delete file from storage
            if (Storage::disk('public')->exists($image->path)) {
                Storage::disk('public')->delete($image->path);
            }
            
            // Delete database record
            $image->delete();
        }
        
        // If primary image was deleted, set first remaining image as primary
        if ($product->images()->where('is_primary', true)->count() === 0) {
            $firstImage = $product->images()->orderBy('sort_order')->first();
            if ($firstImage) {
                $firstImage->update(['is_primary' => true]);
            }
        }
    }
    
    private function updatePrimaryImage(Product $product, int $imageId): void
    {
        // Remove primary from all images
        $product->images()->update(['is_primary' => false]);
        
        // Set new primary
        $product->images()->where('id', $imageId)->update(['is_primary' => true]);
    }
}