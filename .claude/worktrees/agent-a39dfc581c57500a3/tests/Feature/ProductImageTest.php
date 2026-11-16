<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductImage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductImageTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected ProductCategory $category;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->user = User::factory()->create();
        $this->category = ProductCategory::factory()->create();
        Storage::fake('public');
    }

    /** @test */
    public function it_can_upload_single_image_when_creating_product(): void
    {
        $image = UploadedFile::fake()->image('tile.jpg', 800, 800)->size(1024);

        $response = $this->actingAs($this->user)->post(route('products.store'), [
            'sku' => 'TEST001',
            'name' => 'Test Tile',
            'category_id' => $this->category->id,
            'pieces_per_box' => 10,
            'm2_per_box' => 1.5,
            'price_unit' => 'box',
            'retail_price' => 100000,
            'images' => [$image],
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('products', ['sku' => 'TEST001']);
        
        $product = Product::where('sku', 'TEST001')->first();
        $this->assertCount(1, $product->images);
        
        $productImage = $product->images->first();
        $this->assertTrue($productImage->is_primary);
        $this->assertEquals(1, $productImage->sort_order);
        
        Storage::disk('public')->assertExists($productImage->path);
    }

    /** @test */
    public function it_can_upload_multiple_images(): void
    {
        $product = Product::factory()->create(['category_id' => $this->category->id]);
        
        $images = [
            UploadedFile::fake()->image('tile1.jpg', 800, 800)->size(1024),
            UploadedFile::fake()->image('tile2.jpg', 800, 800)->size(1024),
            UploadedFile::fake()->image('tile3.png', 800, 800)->size(1024),
        ];

        $response = $this->actingAs($this->user)->patch(route('products.update', $product), [
            'sku' => $product->sku,
            'name' => $product->name,
            'category_id' => $product->category_id,
            'pieces_per_box' => $product->pieces_per_box,
            'm2_per_box' => $product->m2_per_box,
            'price_unit' => $product->price_unit->value,
            'retail_price' => $product->retail_price,
            'images' => $images,
        ]);

        $response->assertRedirect();
        $product->refresh();
        
        $this->assertCount(3, $product->images);
        $this->assertEquals(1, $product->images->where('is_primary', true)->count());
        
        foreach ($product->images as $image) {
            Storage::disk('public')->assertExists($image->path);
        }
    }

    /** @test */
    public function it_can_delete_images(): void
    {
        $product = Product::factory()->create(['category_id' => $this->category->id]);
        
        $image1 = ProductImage::factory()->create([
            'product_id' => $product->id,
            'path' => 'products/test1.jpg',
            'is_primary' => true,
            'sort_order' => 1,
        ]);
        
        $image2 = ProductImage::factory()->create([
            'product_id' => $product->id,
            'path' => 'products/test2.jpg',
            'is_primary' => false,
            'sort_order' => 2,
        ]);

        Storage::disk('public')->put('products/test1.jpg', 'fake content');
        Storage::disk('public')->put('products/test2.jpg', 'fake content');

        $response = $this->actingAs($this->user)->patch(route('products.update', $product), [
            'sku' => $product->sku,
            'name' => $product->name,
            'category_id' => $product->category_id,
            'pieces_per_box' => $product->pieces_per_box,
            'm2_per_box' => $product->m2_per_box,
            'price_unit' => $product->price_unit->value,
            'retail_price' => $product->retail_price,
            'delete_images' => [$image1->id],
        ]);

        $response->assertRedirect();
        
        $this->assertDatabaseMissing('product_images', ['id' => $image1->id]);
        $this->assertDatabaseHas('product_images', ['id' => $image2->id]);
        
        Storage::disk('public')->assertMissing('products/test1.jpg');
        Storage::disk('public')->assertExists('products/test2.jpg');
        
        $image2->refresh();
        $this->assertTrue($image2->is_primary);
    }

    /** @test */
    public function it_can_change_primary_image(): void
    {
        $product = Product::factory()->create(['category_id' => $this->category->id]);
        
        $image1 = ProductImage::factory()->create([
            'product_id' => $product->id,
            'is_primary' => true,
            'sort_order' => 1,
        ]);
        
        $image2 = ProductImage::factory()->create([
            'product_id' => $product->id,
            'is_primary' => false,
            'sort_order' => 2,
        ]);

        $response = $this->actingAs($this->user)->patch(route('products.update', $product), [
            'sku' => $product->sku,
            'name' => $product->name,
            'category_id' => $product->category_id,
            'pieces_per_box' => $product->pieces_per_box,
            'm2_per_box' => $product->m2_per_box,
            'price_unit' => $product->price_unit->value,
            'retail_price' => $product->retail_price,
            'primary_image_id' => $image2->id,
        ]);

        $response->assertRedirect();
        
        $image1->refresh();
        $image2->refresh();
        
        $this->assertFalse($image1->is_primary);
        $this->assertTrue($image2->is_primary);
    }
}
