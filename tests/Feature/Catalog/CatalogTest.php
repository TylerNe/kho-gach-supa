<?php

namespace Tests\Feature\Catalog;

use App\Models\Profile;
use App\Services\CurrentProfile;
use App\Services\Catalog\ProductStorage;
use Illuminate\Http\UploadedFile;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Tests\TestCase;

class CatalogTest extends TestCase
{
    private string $store;
    private string $other;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'database.connections.sqlite.url' => null]);
        DB::purge('sqlite');
        foreach (['product_groups', 'brands'] as $table) {
            Schema::create($table, function (Blueprint $table) {
                $table->uuid('id')->primary(); $table->uuid('store_id'); $table->string('name'); $table->boolean('is_active')->default(true); $table->timestamps();
            });
        }
        Schema::create('products', function (Blueprint $table) {
            $table->uuid('id')->primary(); $table->uuid('store_id'); $table->uuid('product_group_id')->nullable(); $table->uuid('brand_id')->nullable();
            foreach (['sku', 'name'] as $field) $table->string($field);
            foreach (['barcode', 'size', 'color', 'surface', 'material', 'origin', 'description'] as $field) $table->string($field)->nullable();
            foreach (['square_meters_per_piece', 'pieces_per_box', 'sale_price', 'minimum_stock'] as $field) $table->decimal($field, 18, 8);
            $table->boolean('is_active'); $table->timestamps(); $table->unique(['store_id', 'sku']);
        });
        Schema::create('product_images', function (Blueprint $table) {
            $table->uuid('id')->primary(); $table->uuid('store_id'); $table->uuid('product_id'); $table->string('storage_path');
            $table->boolean('is_active'); $table->boolean('is_primary'); $table->integer('sort_order'); $table->timestamps();
        });
        $this->store = (string) Str::uuid(); $this->other = (string) Str::uuid();
        $profile = new Profile;
        $profile->forceFill(['id' => (string) Str::uuid(), 'auth_user_id' => 'user', 'store_id' => $this->store, 'name' => 'Owner', 'role' => 'owner', 'is_active' => true]);
        $this->mock(CurrentProfile::class)->shouldReceive('forUser')->andReturn($profile);
        $this->withSession(['supabase' => ['user_id' => 'user', 'refresh_token' => 'test', 'expires_at' => time() + 3600]]);
    }

    private function product(array $overrides = []): array
    {
        return array_merge(['sku' => 'G01', 'name' => 'Gạch', 'square_meters_per_piece' => '0.36', 'pieces_per_box' => '4', 'sale_price' => '50000', 'minimum_stock' => '1', 'is_active' => '1'], $overrides);
    }

    public function test_create_update_and_duplicate_sku_are_scoped(): void
    {
        $this->post(route('catalog.products.store'), $this->product(['store_id' => $this->other]))->assertRedirect();
        $item = DB::table('products')->first();
        $this->assertSame($this->store, $item->store_id);
        $this->post(route('catalog.products.store'), $this->product())->assertSessionHasErrors('sku');
        $this->put(route('catalog.products.update', $item->id), $this->product(['name' => 'Gạch mới']))->assertRedirect();
        $this->assertSame('Gạch mới', DB::table('products')->where('id', $item->id)->value('name'));
    }

    public function test_invalid_factors_and_cross_store_group_are_rejected(): void
    {
        $id = (string) Str::uuid();
        DB::table('product_groups')->insert(['id' => $id, 'store_id' => $this->other, 'name' => 'Nhóm khác']);
        $this->post(route('catalog.products.store'), $this->product(['product_group_id' => $id, 'pieces_per_box' => '0']))->assertSessionHasErrors(['product_group_id', 'pieces_per_box']);
        $this->assertSame(0, DB::table('products')->count());
    }

    public function test_cross_store_product_cannot_be_edited(): void
    {
        $id = (string) Str::uuid();
        DB::table('products')->insert($this->product() + ['id' => $id, 'store_id' => $this->other]);
        $this->get(route('catalog.products.edit', $id))->assertNotFound();
        $this->put(route('catalog.products.update', $id), $this->product(['name' => 'Sai']))->assertNotFound();
        $this->assertSame('Gạch', DB::table('products')->where('id', $id)->value('name'));
    }

    public function test_search_filter_and_pagination_are_scoped_to_store(): void
    {
        foreach (range(1, 22) as $number) {
            DB::table('products')->insert($this->product(['sku' => 'SKU-'.$number, 'name' => 'Gach '.$number]) + ['id' => (string) Str::uuid(), 'store_id' => $this->store]);
        }
        DB::table('products')->insert($this->product(['sku' => 'SECRET', 'name' => 'Gach khac']) + ['id' => (string) Str::uuid(), 'store_id' => $this->other]);
        $this->get(route('catalog.products.index', ['q' => 'SKU-1']))->assertOk()->assertSee('SKU-1')->assertDontSee('SECRET');
        $this->get(route('catalog.products.index', ['page' => 2]))->assertOk()->assertSee('SKU-')->assertDontSee('SECRET');
        $this->get(route('catalog.products.index', ['status' => '0']))->assertOk()->assertSee('Không có sản phẩm phù hợp');
    }

    public function test_forged_stock_cost_and_box_area_are_rejected(): void
    {
        $this->post(route('catalog.products.store'), $this->product(['stock' => '99', 'cost_price' => '100', 'square_meters_per_box' => '10']))
            ->assertSessionHasErrors(['stock', 'cost_price', 'square_meters_per_box']);
        $this->assertSame(0, DB::table('products')->count());
    }

    public function test_brand_can_be_renamed_and_deactivated_with_store_isolation(): void
    {
        $this->post(route('catalog.names.store', 'brands'), ['name' => 'Brand A'])->assertRedirect();
        $id = DB::table('brands')->value('id');
        $this->put(route('catalog.names.update', ['brands', $id]), ['name' => 'Brand B'])->assertRedirect();
        $this->assertSame('Brand B', DB::table('brands')->where('id', $id)->value('name'));
        $this->delete(route('catalog.names.destroy', ['brands', $id]))->assertRedirect();
        $this->assertFalse((bool) DB::table('brands')->where('id', $id)->value('is_active'));
        $other = (string) Str::uuid();
        DB::table('brands')->insert(['id' => $other, 'store_id' => $this->other, 'name' => 'Khác', 'is_active' => true]);
        $this->put(route('catalog.names.update', ['brands', $other]), ['name' => 'Sai'])->assertNotFound();
        $this->delete(route('catalog.names.destroy', ['brands', $other]))->assertNotFound();
    }

    public function test_product_forms_render_and_never_expose_stock_or_cost_inputs(): void
    {
        $this->get(route('catalog.products.create'))->assertOk()->assertSee('Tạo nhóm')->assertDontSee('name="stock"', false)->assertDontSee('name="cost_price"', false);
        $id = (string) Str::uuid();
        DB::table('products')->insert($this->product() + ['id' => $id, 'store_id' => $this->store]);
        $this->get(route('catalog.products.edit', $id))->assertOk()->assertSee('Ảnh sản phẩm');
    }

    public function test_upload_validation_storage_failure_and_image_permissions(): void
    {
        $id = (string) Str::uuid();
        DB::table('products')->insert($this->product() + ['id' => $id, 'store_id' => $this->store]);
        $this->post(route('catalog.images.store', $id), ['image' => UploadedFile::fake()->create('bad.pdf', 10, 'application/pdf')])->assertSessionHasErrors('image');
        $this->post(route('catalog.images.store', $id), ['image' => UploadedFile::fake()->create('large.jpg', 6000, 'image/jpeg')])->assertSessionHasErrors('image');
        $storage = $this->mock(ProductStorage::class);
        $storage->shouldReceive('upload')->once();
        $this->post(route('catalog.images.store', $id), ['image' => UploadedFile::fake()->image('tile.jpg')])->assertRedirect();
        $image = DB::table('product_images')->first();
        $this->assertTrue((bool) $image->is_primary);
        $this->assertSame($this->store, $image->store_id);
        $otherId = (string) Str::uuid();
        DB::table('products')->insert($this->product(['sku' => 'OTHER']) + ['id' => $otherId, 'store_id' => $this->other]);
        $this->get(route('catalog.images.show', [$otherId, $image->id]))->assertNotFound();
        $this->delete(route('catalog.images.destroy', [$otherId, $image->id]))->assertNotFound();
    }

    public function test_image_upload_validation_messages_are_vietnamese(): void
    {
        $url = route('catalog.images.store', (string) Str::uuid());
        $this->mock(ProductStorage::class)->shouldNotReceive('upload');

        $this->post($url)->assertSessionHasErrors(['image' => 'Vui lòng chọn ảnh để tải lên. Giới hạn 5 MB (5.242.880 byte).']);
        $this->post($url, ['image' => UploadedFile::fake()->create('bad.pdf', 10, 'application/pdf')])
            ->assertSessionHasErrors(['image' => 'Ảnh không đúng định dạng. Chỉ chấp nhận JPEG, PNG hoặc WebP; tối đa 5 MB (5.242.880 byte).']);
        $this->post($url, ['image' => UploadedFile::fake()->image('large.jpg')->size(5121)])
            ->assertSessionHasErrors(['image' => 'Ảnh vượt quá giới hạn 5 MB (5.242.880 byte).']);

        $fake = UploadedFile::fake()->image('tile.jpg');
        $tooLarge = new UploadedFile($fake->getPathname(), 'tile.jpg', 'image/jpeg', UPLOAD_ERR_INI_SIZE, true);
        $this->post($url, ['image' => $tooLarge])->assertSessionHasErrors([
            'image' => 'Không thể tải ảnh: tệp vượt giới hạn upload_max_filesize của PHP. Ảnh tối đa 5 MB (5.242.880 byte); hãy kiểm tra php.ini.',
        ]);
        $partial = new UploadedFile($fake->getPathname(), 'tile.jpg', 'image/jpeg', UPLOAD_ERR_PARTIAL, true);
        $this->post($url, ['image' => $partial])->assertSessionHasErrors([
            'image' => 'Không thể tải ảnh lên do lỗi tải tệp. Ảnh tối đa 5 MB (5.242.880 byte); vui lòng thử lại.',
        ]);
    }

    public function test_post_max_size_error_is_reported_before_upload(): void
    {
        $this->app->bind(\Illuminate\Http\Middleware\ValidatePostSize::class, fn () => new class extends \Illuminate\Http\Middleware\ValidatePostSize {
            protected function getPostMaxSize() { return 1024; }
        });
        $this->mock(ProductStorage::class)->shouldNotReceive('upload');
        $url = route('catalog.images.store', (string) Str::uuid());
        $server = ['CONTENT_LENGTH' => '1025'];

        $this->call('POST', $url, [], [], [], $server)->assertStatus(413)
            ->assertSee('post_max_size')->assertSee('5 MB')->assertSee('php.ini');
        $this->call('POST', $url, [], [], [], $server + ['HTTP_ACCEPT' => 'application/json'])->assertStatus(413)
            ->assertJsonPath('message', 'Không thể tải ảnh: toàn bộ yêu cầu vượt giới hạn post_max_size của PHP. Ảnh tối đa 5 MB (5.242.880 byte); hãy kiểm tra php.ini.');
    }

    public function test_storage_failure_reports_error_without_image_record(): void
    {
        $id = (string) Str::uuid();
        DB::table('products')->insert($this->product() + ['id' => $id, 'store_id' => $this->store]);
        $this->mock(ProductStorage::class)->shouldReceive('upload')->once()->andThrow(new \App\Services\Catalog\ProductStorageException('Không thể tải ảnh.'));
        $this->post(route('catalog.images.store', $id), ['image' => UploadedFile::fake()->image('tile.jpg')])->assertSessionHasErrors('image');
        $this->assertSame(0, DB::table('product_images')->count());
    }

    public function test_image_order_primary_and_removal_with_mock_storage(): void
    {
        $product = (string) Str::uuid();
        DB::table('products')->insert($this->product() + ['id' => $product, 'store_id' => $this->store]);
        $first = (string) Str::uuid(); $second = (string) Str::uuid();
        foreach ([[$first, true, 1], [$second, false, 2]] as [$id, $primary, $order]) {
            DB::table('product_images')->insert(['id' => $id, 'store_id' => $this->store, 'product_id' => $product, 'storage_path' => "test/{$id}.jpg", 'is_active' => true, 'is_primary' => $primary, 'sort_order' => $order]);
        }
        $storage = $this->mock(ProductStorage::class);
        $storage->shouldReceive('signedUrl')->once()->andReturn('https://example.supabase.co/storage/v1/object/sign/example');
        $storage->shouldReceive('delete')->once();
        $this->get(route('catalog.images.show', [$product, $second]))->assertRedirect();
        $this->post(route('catalog.images.move', [$product, $second]), ['direction' => 'up'])->assertRedirect();
        $this->assertSame($second, DB::table('product_images')->orderBy('sort_order')->value('id'));
        $this->post(route('catalog.images.primary', [$product, $second]))->assertRedirect();
        $this->assertSame($second, DB::table('product_images')->where('is_primary', true)->value('id'));
        $this->delete(route('catalog.images.destroy', [$product, $second]))->assertRedirect();
        $this->assertSame($first, DB::table('product_images')->where('is_primary', true)->value('id'));
    }

    public function test_upload_database_failure_records_path_without_deleting_an_uncertain_object(): void
    {
        $product = (string) Str::uuid();
        DB::table('products')->insert($this->product() + ['id' => $product, 'store_id' => $this->store]);
        DB::unprepared("CREATE TRIGGER reject_image_insert BEFORE INSERT ON product_images BEGIN SELECT RAISE(FAIL, 'simulated'); END");
        Log::spy();
        $storage = $this->mock(ProductStorage::class);
        $storage->shouldReceive('upload')->once();
        $storage->shouldNotReceive('delete');
        $this->post(route('catalog.images.store', $product), ['image' => UploadedFile::fake()->image('tile.jpg')])
            ->assertSessionHasErrors('image')->assertSessionMissing('success');
        $this->assertSame(0, DB::table('product_images')->count());
        Log::shouldHaveReceived('error')->with('product_image.upload_metadata_unconfirmed', \Mockery::on(fn ($context) => $context['product_id'] === $product));
        Log::shouldHaveReceived('error')->with('product_image.upload_unconfirmed', \Mockery::on(
            fn ($context) => $context['store_id'] === $this->store && $context['product_id'] === $product
                && $context['path'] === $this->store.'/'.$product.'/'.$context['image_id'].'.jpg'
                && count($context) === 4
        ));
    }

    public function test_upload_storage_failure_is_logged_as_uncertain(): void
    {
        $product = (string) Str::uuid();
        DB::table('products')->insert($this->product() + ['id' => $product, 'store_id' => $this->store]);
        Log::spy();
        $storage = $this->mock(ProductStorage::class);
        $storage->shouldReceive('upload')->once()->andThrow(new \App\Services\Catalog\ProductStorageException('simulated'));
        $storage->shouldNotReceive('delete');
        $this->post(route('catalog.images.store', $product), ['image' => UploadedFile::fake()->image('tile.jpg')])
            ->assertSessionHasErrors('image')->assertSessionMissing('success');
        $this->assertSame(0, DB::table('product_images')->count());
        Log::shouldHaveReceived('error')->once()->with('product_image.upload_unconfirmed', \Mockery::on(
            fn ($context) => $context['product_id'] === $product && count($context) === 4
        ));
    }

    public function test_delete_storage_failure_keeps_database_record_and_logs_reconciliation(): void
    {
        $product = (string) Str::uuid(); $image = (string) Str::uuid();
        $path = "$this->store/$product/$image.jpg";
        DB::table('products')->insert($this->product() + ['id' => $product, 'store_id' => $this->store]);
        DB::table('product_images')->insert(['id' => $image, 'store_id' => $this->store, 'product_id' => $product, 'storage_path' => $path, 'is_active' => true, 'is_primary' => true, 'sort_order' => 1]);
        Log::spy();
        $this->mock(ProductStorage::class)->shouldReceive('delete')->once()->andThrow(new \App\Services\Catalog\ProductStorageException('simulated'));
        $this->delete(route('catalog.images.destroy', [$product, $image]))->assertSessionHasErrors('image')->assertSessionMissing('success');
        $this->assertTrue((bool) DB::table('product_images')->where('id', $image)->value('is_active'));
        Log::shouldHaveReceived('error')->once()->with('product_image.delete_unconfirmed', ['store_id' => $this->store, 'product_id' => $product, 'image_id' => $image, 'path' => $path]);
    }

    public function test_delete_database_failure_after_storage_deletion_is_reported(): void
    {
        $product = (string) Str::uuid(); $image = (string) Str::uuid();
        $path = "$this->store/$product/$image.jpg";
        DB::table('products')->insert($this->product() + ['id' => $product, 'store_id' => $this->store]);
        DB::table('product_images')->insert(['id' => $image, 'store_id' => $this->store, 'product_id' => $product, 'storage_path' => $path, 'is_active' => true, 'is_primary' => true, 'sort_order' => 1]);
        DB::unprepared("CREATE TRIGGER reject_image_update BEFORE UPDATE ON product_images BEGIN SELECT RAISE(FAIL, 'simulated'); END");
        Log::spy();
        $this->mock(ProductStorage::class)->shouldReceive('delete')->once();
        $this->delete(route('catalog.images.destroy', [$product, $image]))->assertSessionHasErrors('image')->assertSessionMissing('success');
        $this->assertTrue((bool) DB::table('product_images')->where('id', $image)->value('is_active'));
        Log::shouldHaveReceived('error')->with('product_image.delete_metadata_unconfirmed', ['store_id' => $this->store, 'product_id' => $product, 'image_id' => $image, 'path' => $path]);
        Log::shouldHaveReceived('error')->with('product_image.delete_unconfirmed', ['store_id' => $this->store, 'product_id' => $product, 'image_id' => $image, 'path' => $path]);
    }

    public function test_invalid_database_path_is_not_written_to_reconciliation_log(): void
    {
        $product = (string) Str::uuid(); $image = (string) Str::uuid();
        DB::table('products')->insert($this->product() + ['id' => $product, 'store_id' => $this->store]);
        DB::table('product_images')->insert(['id' => $image, 'store_id' => $this->store, 'product_id' => $product, 'storage_path' => 'https://example.invalid/?token=secret', 'is_active' => true, 'is_primary' => true, 'sort_order' => 1]);
        Log::spy();
        $this->mock(ProductStorage::class)->shouldReceive('delete')->once()->andThrow(new \App\Services\Catalog\ProductStorageException('simulated'));
        $this->delete(route('catalog.images.destroy', [$product, $image]))->assertSessionHasErrors('image');
        Log::shouldHaveReceived('error')->once()->with('product_image.delete_unconfirmed', ['store_id' => $this->store, 'product_id' => $product, 'image_id' => $image, 'path' => '[invalid]']);
    }

    public function test_sale_price_accepts_raw_strings_and_rejects_formatted_values(): void
    {
        foreach (['100,000', '1e3', ' 100', '100.123', '-1', '100.'] as $invalid) {
            $this->post(route('catalog.products.store'), $this->product(['sale_price' => $invalid]))
                ->assertSessionHasErrors('sale_price');
        }
        $this->postJson(route('catalog.products.store'), $this->product(['sale_price' => '100,000']))
            ->assertUnprocessable()->assertJsonPath('errors.sale_price.0', 'Giá bán phải là số không âm, không có dấu phẩy và có tối đa 2 chữ số thập phân.');
        $this->post(route('catalog.products.store'), $this->product(['sku' => 'INT', 'sale_price' => '100000']))->assertSessionHasNoErrors();
        $this->post(route('catalog.products.store'), $this->product(['sku' => 'DEC', 'sale_price' => '1234.56']))->assertSessionHasNoErrors();
        $this->assertSame(0, bccomp((string) DB::table('products')->where('store_id', $this->store)->where('sku', 'INT')->value('sale_price'), '100000', 2));
        $this->assertSame(0, bccomp((string) DB::table('products')->where('store_id', $this->store)->where('sku', 'DEC')->value('sale_price'), '1234.56', 2));
    }

    public function test_group_modal_endpoint_creates_and_rejects_duplicate_names(): void
    {
        $this->postJson(route('catalog.names.store', 'groups'), ['name' => 'Nhóm A', 'store_id' => $this->other])->assertCreated()->assertJsonPath('name', 'Nhóm A');
        $this->postJson(route('catalog.names.store', 'groups'), ['name' => ' nhóm a '])->assertUnprocessable()->assertJsonValidationErrors('name');
        $this->assertSame($this->store, DB::table('product_groups')->value('store_id'));
    }

    public function test_brand_modal_creates_for_current_store_and_rejects_duplicate_names(): void
    {
        DB::table('brands')->insert(['id' => (string) Str::uuid(), 'store_id' => $this->other, 'name' => 'ACME', 'is_active' => true]);
        $response = $this->postJson(route('catalog.names.store', 'brands'), ['name' => ' Acme ', 'store_id' => $this->other]);
        $response->assertCreated()->assertJsonPath('name', 'Acme')->assertJsonStructure(['id', 'name']);
        $this->assertSame($this->store, DB::table('brands')->where('id', $response->json('id'))->value('store_id'));
        $this->postJson(route('catalog.names.store', 'brands'), ['name' => ' aCmE '])->assertUnprocessable()->assertJsonValidationErrors('name')->assertJsonPath('errors.name.0', 'Tên đã tồn tại trong cửa hàng.');
        $this->postJson(route('catalog.names.store', 'brands'), ['name' => ''])->assertUnprocessable()->assertJsonPath('errors.name.0', 'Vui lòng nhập tên.');
        $this->assertSame(2, DB::table('brands')->count());
    }

    public function test_staff_cannot_create_brand_from_product_form(): void
    {
        $profile = new Profile;
        $profile->forceFill(['id' => (string) Str::uuid(), 'auth_user_id' => 'user', 'store_id' => $this->store, 'name' => 'Staff', 'role' => 'staff', 'is_active' => true]);
        $currentProfile = \Mockery::mock(CurrentProfile::class);
        $currentProfile->shouldReceive('forUser')->andReturn($profile);
        $this->app->instance(CurrentProfile::class, $currentProfile);
        $this->postJson(route('catalog.names.store', 'brands'), ['name' => 'Nhãn mới'])->assertForbidden();
        $this->assertSame(0, DB::table('brands')->count());
    }

    public function test_product_form_exposes_brand_modal_and_preserves_existing_selection(): void
    {
        $id = (string) Str::uuid();
        DB::table('brands')->insert(['id' => $id, 'store_id' => $this->store, 'name' => 'Nhãn cũ', 'is_active' => true]);
        $product = (string) Str::uuid();
        DB::table('products')->insert($this->product(['brand_id' => $id]) + ['id' => $product, 'store_id' => $this->store]);
        $this->get(route('catalog.products.edit', $product))->assertOk()
            ->assertSee('Tạo thương hiệu')->assertSee('x-model="brand"', false)
            ->assertSee('x-for="item in newBrands"', false)->assertSee('@click="openBrand()"', false)
            ->assertSee('value="'.$id.'" selected', false);
    }
}
