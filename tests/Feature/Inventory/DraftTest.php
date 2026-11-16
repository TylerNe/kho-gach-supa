<?php

namespace Tests\Feature\Inventory;

use App\Models\Profile;
use App\Services\CurrentProfile;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\Grammars\SQLiteGrammar;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class DraftTest extends TestCase
{
    private string $store;
    private string $supplier;
    private string $product;
    private Profile $profile;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'database.connections.sqlite.url' => null]);
        DB::purge('sqlite');
        Schema::create('suppliers', function (Blueprint $t) { $t->uuid('id')->primary(); $t->uuid('store_id'); $t->string('name'); $t->string('phone')->nullable(); $t->string('address')->nullable(); $t->boolean('is_active'); $t->timestamps(); });
        Schema::create('products', function (Blueprint $t) { $t->uuid('id')->primary(); $t->uuid('store_id'); $t->string('name'); $t->string('sku')->default('G01'); $t->decimal('minimum_stock', 18, 4)->default(0); $t->decimal('square_meters_per_piece', 18, 8); $t->decimal('pieces_per_box', 18, 4); $t->boolean('is_active'); });
        Schema::create('purchase_receipts', function (Blueprint $t) { $t->uuid('id')->primary(); $t->uuid('store_id'); $t->uuid('supplier_id'); $t->string('receipt_number'); $t->string('status'); $t->date('receipt_date'); $t->text('notes')->nullable(); $t->decimal('total_amount', 32, 8)->nullable(); $t->uuid('created_by'); $t->uuid('confirmed_by')->nullable(); $t->uuid('cancelled_by')->nullable(); $t->timestamp('confirmed_at')->nullable(); $t->timestamp('cancelled_at')->nullable(); $t->text('cancellation_reason')->nullable(); $t->timestamps(); $t->unique(['store_id', 'receipt_number']); });
        Schema::create('purchase_receipt_lines', function (Blueprint $t) { $t->uuid('id')->primary(); $t->uuid('store_id'); $t->uuid('receipt_id'); $t->uuid('product_id'); $t->decimal('quantity', 18, 4); $t->string('unit'); $t->decimal('square_meters_per_piece', 18, 8); $t->decimal('pieces_per_box', 18, 4); $t->decimal('quantity_m2', 32, 16); $t->decimal('unit_price', 28, 8)->nullable(); $t->decimal('line_amount', 32, 8)->nullable(); $t->string('lot_color_note')->nullable(); $t->integer('sort_order')->default(0); $t->timestamps(); $t->unique(['store_id', 'receipt_id', 'product_id']); });
        Schema::create('inventory_operations', function (Blueprint $t) { $t->uuid('id')->primary(); $t->uuid('store_id'); $t->uuid('receipt_id'); $t->string('operation_type'); $t->string('idempotency_key'); $t->string('request_hash'); $t->string('status'); $t->uuid('performed_by'); $t->timestamps(); $t->unique(['store_id', 'operation_type', 'idempotency_key']); });
        Schema::create('stock_movements', function (Blueprint $t) { $t->uuid('id')->primary(); foreach (['store_id', 'product_id', 'operation_id', 'purchase_line_id', 'performed_by'] as $field) $t->uuid($field); $t->uuid('reverses_movement_id')->nullable(); $t->string('movement_type'); $t->integer('sequence_no'); foreach (['quantity_delta_m2', 'quantity_before_m2', 'quantity_after_m2', 'value_delta', 'value_before', 'value_after', 'average_cost_before', 'average_cost_after'] as $field) $t->decimal($field, 32, 8); $t->text('reason')->nullable(); $t->timestamps(); });
        $this->store = (string) Str::uuid(); $this->supplier = (string) Str::uuid(); $this->product = (string) Str::uuid();
        DB::table('suppliers')->insert(['id' => $this->supplier, 'store_id' => $this->store, 'name' => 'NCC', 'is_active' => true]);
        DB::table('products')->insert(['id' => $this->product, 'store_id' => $this->store, 'name' => 'Gạch', 'square_meters_per_piece' => '0.36', 'pieces_per_box' => '4', 'is_active' => true]);
        $this->profile = new Profile;
        $this->profile->forceFill(['id' => (string) Str::uuid(), 'auth_user_id' => 'user', 'store_id' => $this->store, 'name' => 'Người dùng', 'role' => 'owner', 'is_active' => true]);
        $this->mock(CurrentProfile::class)->shouldReceive('forUser')->andReturn($this->profile);
        $this->withSession(['supabase' => ['user_id' => 'user', 'refresh_token' => 'test', 'expires_at' => time() + 3600]]);
    }

    private function receipt(): string
    {
        $response = $this->post(route('inventory.receipts.store'), ['supplier_id' => $this->supplier, 'receipt_date' => '2026-11-13'])->assertRedirect();
        return basename($response->headers->get('Location'));
    }

    public function test_owner_creates_draft_and_converts_area(): void
    {
        $id = $this->receipt();
        $this->post(route('inventory.receipts.line', $id), ['product_id' => $this->product, 'quantity' => '2', 'unit' => 'box', 'unit_price' => '123.45678901'])->assertRedirect();
        $line = DB::table('purchase_receipt_lines')->first();
        $this->assertSame(0, bccomp((string) $line->quantity_m2, '2.88', 8));
        $this->assertStringStartsWith('PN-', DB::table('purchase_receipts')->value('receipt_number'));
    }

    public function test_staff_cannot_see_price_or_manage_suppliers(): void
    {
        $id = $this->receipt();
        $this->post(route('inventory.receipts.line', $id), ['product_id' => $this->product, 'quantity' => '1', 'unit' => 'box', 'unit_price' => '876543.21'])->assertRedirect();
        $this->profile->role = 'staff';
        $queries = [];
        DB::listen(function ($event) use (&$queries) { if (str_starts_with(strtolower(trim($event->sql)), 'select')) $queries[] = $event->sql; });
        $this->get(route('inventory.receipts.show', $id))->assertOk()->assertDontSee('876543.21')->assertDontSee('876,543.21')->assertDontSee('Đơn giá')->assertDontSee('unit_price');
        foreach ($queries as $sql) {
            $this->assertStringNotContainsString('unit_price', $sql);
            $this->assertStringNotContainsString('line_amount', $sql);
            $this->assertStringNotContainsString('total_amount', $sql);
        }
        $this->post(route('inventory.suppliers.store'), ['name' => 'Mới'])->assertForbidden();
        $this->post(route('inventory.receipts.line', $id), ['product_id' => $this->product, 'quantity' => '2', 'unit' => 'box', 'unit_price' => '1'])->assertSessionHasErrors('unit_price');
    }

    public function test_cross_store_and_confirmed_draft_edits_are_rejected(): void
    {
        $id = $this->receipt();
        DB::table('purchase_receipts')->where('id', $id)->update(['status' => 'confirmed']);
        $this->put(route('inventory.receipts.update', $id), ['supplier_id' => $this->supplier, 'receipt_date' => '2026-11-13'])->assertSessionHasErrors('receipt');
        $this->profile->store_id = (string) Str::uuid();
        $this->get(route('inventory.receipts.show', $id))->assertNotFound();
    }

    public function test_confirm_is_idempotent_and_cancel_reverses_last_movement(): void
    {
        $id = $this->receipt();
        $this->post(route('inventory.receipts.line', $id), ['product_id' => $this->product, 'quantity' => '2', 'unit' => 'box', 'unit_price' => '10'])->assertRedirect();
        $this->post(route('inventory.receipts.confirm', $id), ['idempotency_key' => 'confirm-1'])->assertSessionHasNoErrors();
        $this->post(route('inventory.receipts.confirm', $id), ['idempotency_key' => 'confirm-1'])->assertSessionHasNoErrors();
        $this->assertSame(1, DB::table('stock_movements')->count());
        $this->post(route('inventory.receipts.cancel', $id), ['idempotency_key' => 'cancel-1', 'reason' => 'Nhập nhầm'])->assertSessionHasNoErrors();
        $this->assertSame(2, DB::table('stock_movements')->count());
        $this->assertSame('cancelled', DB::table('purchase_receipts')->where('id', $id)->value('status'));
    }

    public function test_inactive_supplier_rejects_confirmation_without_movements_or_operation(): void
    {
        $id = $this->receipt();
        $this->post(route('inventory.receipts.line', $id), ['product_id' => $this->product, 'quantity' => '2', 'unit' => 'm2', 'unit_price' => '100000'])->assertSessionHasNoErrors();
        $this->delete(route('inventory.suppliers.destroy', $this->supplier))->assertRedirect();

        $this->post(route('inventory.receipts.confirm', $id), ['idempotency_key' => 'inactive-supplier'])->assertSessionHasErrors(['receipt' => 'Nhà cung cấp đã ngừng hoạt động.']);

        $this->assertSame('draft', DB::table('purchase_receipts')->where('id', $id)->value('status'));
        $this->assertNull(DB::table('purchase_receipts')->where('id', $id)->value('confirmed_at'));
        $this->assertSame(0, DB::table('stock_movements')->count());
        $this->assertSame(0, DB::table('inventory_operations')->count());
    }

    public function test_active_supplier_confirmation_locks_supplier_receipt_and_sorted_products_in_one_transaction(): void
    {
        $id = $this->receipt();
        $other = '00000000-0000-4000-8000-000000000001';
        DB::table('products')->insert(['id' => $other, 'store_id' => $this->store, 'name' => 'Gạch TEST 2', 'square_meters_per_piece' => '1', 'pieces_per_box' => '1', 'is_active' => true]);
        foreach ([$this->product, $other] as $product) {
            $this->post(route('inventory.receipts.line', $id), ['product_id' => $product, 'quantity' => '2', 'unit' => 'm2', 'unit_price' => '100000'])->assertSessionHasNoErrors();
        }
        // SQLite không khóa dòng; marker chỉ kiểm tra lời gọi khóa và thứ tự query.
        $connection = DB::connection();
        $connection->setQueryGrammar(new class($connection) extends SQLiteGrammar
        {
            protected function compileLock(Builder $query, $value)
            {
                return $value === true ? '/* for update */' : '';
            }
        });
        $queries = [];
        DB::listen(function ($event) use (&$queries) {
            $queries[] = ['sql' => $event->sql, 'bindings' => $event->bindings, 'transaction' => $event->connection->transactionLevel()];
        });

        $this->post(route('inventory.receipts.confirm', $id), ['idempotency_key' => 'active-supplier'])->assertSessionHasNoErrors();

        $locks = array_values(array_filter($queries, fn ($query) => str_contains($query['sql'], '/* for update */')));
        $this->assertCount(4, $locks);
        foreach (['suppliers', 'purchase_receipts', 'inventory_operations', 'products'] as $index => $table) {
            $this->assertStringContainsString('from "'.$table.'"', $locks[$index]['sql']);
            $this->assertSame(1, $locks[$index]['transaction']);
            $this->assertContains($this->store, $locks[$index]['bindings']);
        }
        $this->assertContains($this->supplier, $locks[0]['bindings']);
        $this->assertStringNotContainsString('and "is_active" =', $locks[0]['sql']);
        $this->assertStringContainsString('order by "id" asc', $locks[3]['sql']);
        $writes = array_values(array_filter($queries, fn ($query) => str_starts_with($query['sql'], 'insert into "stock_movements"')));
        $this->assertCount(2, $writes);
        foreach ($writes as $query) $this->assertSame(1, $query['transaction']);
        $this->assertSame('confirmed', DB::table('purchase_receipts')->where('id', $id)->value('status'));
        $movements = DB::table('stock_movements')->get();
        $this->assertSame([$other, $this->product], $movements->pluck('product_id')->all());
        foreach ($movements as $movement) {
            $this->assertSame(0, bccomp((string) $movement->quantity_after_m2, '2', 8));
            $this->assertSame(0, bccomp((string) $movement->value_after, '200000', 8));
            $this->assertSame(0, bccomp((string) $movement->average_cost_after, '100000', 8));
        }
        $this->assertSame('completed', DB::table('inventory_operations')->value('status'));
    }

    public function test_completed_confirmation_replays_and_cancels_after_supplier_deactivation(): void
    {
        $id = $this->receipt();
        $this->post(route('inventory.receipts.line', $id), ['product_id' => $this->product, 'quantity' => '2', 'unit' => 'm2', 'unit_price' => '100000'])->assertSessionHasNoErrors();
        $this->post(route('inventory.receipts.confirm', $id), ['idempotency_key' => 'supplier-replay'])->assertSessionHasNoErrors();
        $operation = DB::table('inventory_operations')->first();
        $this->assertSame(hash('sha256', json_encode([$id, $this->profile->id, 'confirm', null], JSON_THROW_ON_ERROR)), $operation->request_hash);
        $this->delete(route('inventory.suppliers.destroy', $this->supplier))->assertRedirect();

        $this->post(route('inventory.receipts.confirm', $id), ['idempotency_key' => 'supplier-replay'])->assertSessionHasNoErrors();
        $this->assertSame(1, DB::table('stock_movements')->count());
        $this->assertSame(1, DB::table('inventory_operations')->count());
        $this->assertEquals($operation, DB::table('inventory_operations')->first());
        $this->post(route('inventory.receipts.cancel', $id), ['idempotency_key' => 'supplier-cancel', 'reason' => 'Kiểm tra TEST'])->assertSessionHasNoErrors();
        $last = DB::table('stock_movements')->orderByDesc('sequence_no')->first();
        $this->assertSame('purchase_reversal', $last->movement_type);
        $this->assertSame(0, bccomp((string) $last->quantity_after_m2, '0', 8));
        $this->assertSame(0, bccomp((string) $last->value_after, '0', 8));
        $this->assertSame(0, bccomp((string) $last->average_cost_after, '0', 8));
    }

    public function test_supplier_change_before_receipt_lock_rejects_confirmation(): void
    {
        $id = $this->receipt();
        $this->post(route('inventory.receipts.line', $id), ['product_id' => $this->product, 'quantity' => '2', 'unit' => 'm2', 'unit_price' => '100000'])->assertSessionHasNoErrors();
        $other = (string) Str::uuid();
        DB::table('suppliers')->insert(['id' => $other, 'store_id' => $this->store, 'name' => 'NCC TEST 2', 'is_active' => true]);
        $changed = false;
        // Mô phỏng nháp đổi NCC sau bước đọc ID, không phải test đồng thời PostgreSQL.
        DB::connection()->beforeExecuting(function ($sql) use ($id, $other, &$changed) {
            if (! $changed && str_starts_with($sql, 'select * from "purchase_receipts"')) {
                $changed = true;
                DB::table('purchase_receipts')->where('id', $id)->update(['supplier_id' => $other]);
            }
        });

        $this->post(route('inventory.receipts.confirm', $id), ['idempotency_key' => 'supplier-changed'])->assertSessionHasErrors(['receipt' => 'Nhà cung cấp của phiếu đã thay đổi. Vui lòng tải lại và xác nhận lại.']);

        $this->assertTrue($changed);
        $this->assertSame('draft', DB::table('purchase_receipts')->where('id', $id)->value('status'));
        $this->assertSame(0, DB::table('stock_movements')->count());
        $this->assertSame(0, DB::table('inventory_operations')->count());
    }

    public function test_cancel_rejects_later_movement_and_staff_cannot_confirm(): void
    {
        $id = $this->receipt();
        $this->post(route('inventory.receipts.line', $id), ['product_id' => $this->product, 'quantity' => '1', 'unit' => 'box', 'unit_price' => '10']);
        $this->profile->role = 'staff';
        $this->post(route('inventory.receipts.confirm', $id), ['idempotency_key' => 'blocked'])->assertForbidden();
        $this->profile->role = 'owner';
        $this->post(route('inventory.receipts.confirm', $id), ['idempotency_key' => 'confirm-1'])->assertSessionHasNoErrors();
        $next = $this->receipt();
        $this->post(route('inventory.receipts.line', $next), ['product_id' => $this->product, 'quantity' => '1', 'unit' => 'box', 'unit_price' => '10']);
        $this->post(route('inventory.receipts.confirm', $next), ['idempotency_key' => 'confirm-2'])->assertSessionHasNoErrors();
        $this->post(route('inventory.receipts.cancel', $id), ['idempotency_key' => 'cancel-1', 'reason' => 'Nhầm'])->assertSessionHasErrors('receipt');
        $this->assertSame(2, DB::table('stock_movements')->count());
    }

    public function test_stock_history_permissions_and_store_isolation(): void
    {
        $id = $this->receipt();
        $this->post(route('inventory.receipts.line', $id), ['product_id' => $this->product, 'quantity' => '1', 'unit' => 'm2', 'unit_price' => '876543']);
        $this->post(route('inventory.receipts.confirm', $id), ['idempotency_key' => 'stock-test'])->assertSessionHasNoErrors();
        $this->get(route('inventory.stock.index'))->assertOk()->assertSee('876,543');
        $this->get(route('inventory.stock.history', $this->product))->assertOk()->assertSee('876,543');
        $this->profile->role = 'staff';
        $queries = [];
        DB::listen(function ($event) use (&$queries) { $queries[] = $event->sql; });
        $this->get(route('inventory.stock.index'))->assertOk()->assertDontSee('876,543')->assertDontSee('Giá vốn');
        $this->get(route('inventory.stock.history', $this->product))->assertOk()->assertDontSee('876,543')->assertDontSee('giá trị');
        foreach ($queries as $sql) {
            $this->assertStringNotContainsString('average_cost', $sql);
            $this->assertStringNotContainsString('value_after', $sql);
            $this->assertStringNotContainsString('value_delta', $sql);
        }
        $this->profile->store_id = (string) Str::uuid();
        $this->get(route('inventory.stock.history', $this->product))->assertNotFound();
        $this->get(route('inventory.stock.index'))->assertDontSee('Gạch');
    }

    public function test_confirm_requires_prices_and_key_cannot_be_reused_for_another_receipt(): void
    {
        $id = $this->receipt();
        $this->post(route('inventory.receipts.line', $id), ['product_id' => $this->product, 'quantity' => '1', 'unit' => 'm2']);
        $this->post(route('inventory.receipts.confirm', $id), ['idempotency_key' => 'missing'])->assertSessionHasErrors('receipt');
        $this->assertSame(0, DB::table('stock_movements')->count());
        $this->post(route('inventory.receipts.line', $id), ['product_id' => $this->product, 'quantity' => '1', 'unit' => 'm2', 'unit_price' => '0']);
        $this->post(route('inventory.receipts.confirm', $id), ['idempotency_key' => 'same-key'])->assertSessionHasNoErrors();
        $other = $this->receipt();
        $this->post(route('inventory.receipts.confirm', $other), ['idempotency_key' => 'same-key'])->assertSessionHasErrors('idempotency_key');
        $this->assertSame(1, DB::table('stock_movements')->count());
    }

    public function test_staff_change_clears_existing_price_without_querying_it(): void
    {
        $id = $this->receipt();
        $this->post(route('inventory.receipts.line', $id), ['product_id' => $this->product, 'quantity' => '1', 'unit' => 'box', 'unit_price' => '25']);
        $this->profile->role = 'staff';
        $queries = [];
        DB::listen(function ($event) use (&$queries) { if (str_starts_with(strtolower(trim($event->sql)), 'select')) $queries[] = $event->sql; });
        $this->post(route('inventory.receipts.line', $id), ['product_id' => $this->product, 'quantity' => '2', 'unit' => 'box'])->assertSessionHasNoErrors();
        foreach ($queries as $sql) $this->assertStringNotContainsString('unit_price', $sql);
        $this->assertNull(DB::table('purchase_receipt_lines')->value('unit_price'));
    }

    public function test_supplier_lifecycle_and_draft_delete_are_scoped(): void
    {
        $this->post(route('inventory.suppliers.store'), ['name' => 'Nhà cung cấp mới', 'phone' => '123'])->assertRedirect();
        $supplier = DB::table('suppliers')->where('name', 'Nhà cung cấp mới')->value('id');
        $this->put(route('inventory.suppliers.update', $supplier), ['name' => 'Tên đã sửa'])->assertRedirect();
        $this->delete(route('inventory.suppliers.destroy', $supplier))->assertRedirect();
        $this->assertFalse((bool) DB::table('suppliers')->where('id', $supplier)->value('is_active'));
        $this->post(route('inventory.receipts.store'), ['supplier_id' => $supplier, 'receipt_date' => '2026-11-13'])->assertSessionHasErrors('supplier_id');
        $id = $this->receipt();
        $this->delete(route('inventory.receipts.destroy', $id))->assertRedirect();
        $this->assertFalse(DB::table('purchase_receipts')->where('id', $id)->exists());
    }

    public function test_invalid_price_and_duplicate_product_line(): void
    {
        $id = $this->receipt();
        $this->post(route('inventory.receipts.line', $id), ['product_id' => $this->product, 'quantity' => '1', 'unit' => 'piece', 'unit_price' => '1.123456789'])->assertSessionHasErrors('unit_price');
        $this->post(route('inventory.receipts.line', $id), ['product_id' => $this->product, 'quantity' => '1.0001', 'unit' => 'piece', 'unit_price' => '1.12345678'])->assertSessionHasNoErrors();
        $this->post(route('inventory.receipts.line', $id), ['product_id' => $this->product, 'quantity' => '2', 'unit' => 'piece', 'unit_price' => '1'])->assertSessionHasNoErrors();
        $this->assertSame(1, DB::table('purchase_receipt_lines')->count());
    }

    public function test_moving_average_for_two_receipts(): void
    {
        foreach (['100000', '120000'] as $index => $price) {
            $id = $this->receipt();
            $this->post(route('inventory.receipts.line', $id), ['product_id' => $this->product, 'quantity' => '10', 'unit' => 'm2', 'unit_price' => $price])->assertSessionHasNoErrors();
            $this->post(route('inventory.receipts.confirm', $id), ['idempotency_key' => 'average-'.$index])->assertSessionHasNoErrors();
        }
        $last = DB::table('stock_movements')->orderByDesc('sequence_no')->first();
        $this->assertSame(0, bccomp((string) $last->quantity_after_m2, '20', 8));
        $this->assertSame(0, bccomp((string) $last->value_after, '2200000', 8));
        $this->assertSame(0, bccomp((string) $last->average_cost_after, '110000', 8));
    }

    public function test_staff_cannot_cancel_confirmed_receipt_even_with_json_request(): void
    {
        $id = $this->receipt();
        $this->post(route('inventory.receipts.line', $id), ['product_id' => $this->product, 'quantity' => '1', 'unit' => 'm2', 'unit_price' => '876543']);
        $this->post(route('inventory.receipts.confirm', $id), ['idempotency_key' => 'owner-confirm'])->assertSessionHasNoErrors();
        $this->profile->role = 'staff';
        $response = $this->postJson(route('inventory.receipts.cancel', $id), ['idempotency_key' => 'staff-cancel', 'reason' => 'Kiểm tra']);
        $response->assertForbidden()->assertDontSee('876543');
        $this->assertSame(1, DB::table('stock_movements')->count());
        $this->assertSame('confirmed', DB::table('purchase_receipts')->where('id', $id)->value('status'));
    }

    public function test_cancel_rejects_movement_with_wrong_product_line_store_or_receipt(): void
    {
        $id = $this->receipt();
        $this->post(route('inventory.receipts.line', $id), ['product_id' => $this->product, 'quantity' => '1', 'unit' => 'm2', 'unit_price' => '100']);
        $this->post(route('inventory.receipts.confirm', $id), ['idempotency_key' => 'owner-confirm'])->assertSessionHasNoErrors();
        $movement = DB::table('stock_movements')->first();
        $operation = DB::table('inventory_operations')->where('id', $movement->operation_id)->first();

        foreach (['product_id', 'purchase_line_id', 'store_id'] as $field) {
            DB::table('stock_movements')->where('id', $movement->id)->update([$field => (string) Str::uuid()]);
            $this->post(route('inventory.receipts.cancel', $id), ['idempotency_key' => 'cancel-'.$field, 'reason' => 'Kiểm tra'])->assertSessionHasErrors('receipt');
            $this->assertSame(1, DB::table('stock_movements')->count());
            DB::table('stock_movements')->where('id', $movement->id)->update([$field => $movement->{$field}]);
        }

        DB::table('inventory_operations')->where('id', $operation->id)->update(['receipt_id' => (string) Str::uuid()]);
        $this->post(route('inventory.receipts.cancel', $id), ['idempotency_key' => 'cancel-receipt', 'reason' => 'Kiểm tra'])->assertSessionHasErrors('receipt');
        $this->assertSame(1, DB::table('stock_movements')->count());
    }

    public function test_unit_price_rejects_formatted_input_and_stores_raw_decimal(): void
    {
        $id = $this->receipt();
        $url = route('inventory.receipts.line', $id);
        foreach (['100,000', '1e3', ' 100', '100.123456789', '-1', '100.'] as $invalid) {
            $this->post($url, ['product_id' => $this->product, 'quantity' => '1', 'unit' => 'm2', 'unit_price' => $invalid])
                ->assertSessionHasErrors('unit_price');
        }
        $this->postJson($url, ['product_id' => $this->product, 'quantity' => '1', 'unit' => 'm2', 'unit_price' => '100,000'])
            ->assertUnprocessable()->assertJsonPath('errors.unit_price.0', 'Đơn giá phải là số không âm, không có dấu phẩy và có tối đa 8 chữ số thập phân.');
        $this->post($url, ['product_id' => $this->product, 'quantity' => '1', 'unit' => 'm2', 'unit_price' => '100000'])->assertSessionHasNoErrors();
        $this->assertSame(0, bccomp((string) DB::table('purchase_receipt_lines')->value('unit_price'), '100000', 8));
        $this->post($url, ['product_id' => $this->product, 'quantity' => '1', 'unit' => 'm2', 'unit_price' => '1234.56789012'])->assertSessionHasNoErrors();
        $this->assertSame(0, bccomp((string) DB::table('purchase_receipt_lines')->value('unit_price'), '1234.56789012', 8));
        $this->get(route('inventory.receipts.show', $id))->assertOk()->assertSee('1,234.56789012 ₫');
    }

    public function test_invalid_precision_and_cross_store_product_are_rejected(): void
    {
        $id = $this->receipt();
        $this->post(route('inventory.receipts.line', $id), ['product_id' => $this->product, 'quantity' => '1.00001', 'unit' => 'box'])->assertSessionHasErrors('quantity');
        $this->post(route('inventory.receipts.line', $id), ['product_id' => (string) Str::uuid(), 'quantity' => '1', 'unit' => 'box'])->assertSessionHasErrors('product_id');
    }
}
