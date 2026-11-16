<?php

namespace Tests\Feature\Inventory;

use App\Models\Profile;
use App\Services\CurrentProfile;
use App\Services\Inventory\Adjustments;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdjustmentTest extends TestCase
{
    private string $store;
    private string $product;
    private string $supplier;
    private Profile $profile;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'database.connections.sqlite.url' => null]);
        DB::purge('sqlite');
        Schema::create('suppliers', function (Blueprint $t) { $t->uuid('id')->primary(); $t->uuid('store_id'); $t->string('name'); $t->boolean('is_active'); $t->timestamps(); });
        Schema::create('products', function (Blueprint $t) { $t->uuid('id')->primary(); $t->uuid('store_id'); $t->string('name'); $t->string('sku'); $t->text('minimum_stock')->default('0'); $t->text('square_meters_per_piece')->default('1'); $t->text('pieces_per_box')->default('1'); $t->boolean('is_active'); });
        Schema::create('stock_adjustments', function (Blueprint $t) { $t->uuid('id')->primary(); $t->uuid('store_id'); $t->uuid('count_id')->nullable(); $t->string('adjustment_type'); $t->string('status'); $t->text('reason'); $t->uuid('created_by'); foreach (['confirmed', 'cancelled'] as $action) { $t->uuid($action.'_by')->nullable(); $t->timestamp($action.'_at')->nullable(); } $t->text('cancellation_reason')->nullable(); $t->timestamps(); });
        Schema::create('stock_adjustment_lines', function (Blueprint $t) { $t->uuid('id')->primary(); $t->uuid('store_id'); $t->uuid('adjustment_id'); $t->uuid('product_id'); $t->string('direction'); $t->text('quantity_m2'); $t->text('unit_cost')->nullable(); $t->boolean('zero_cost_confirmed'); $t->timestamps(); $t->unique(['store_id', 'adjustment_id', 'product_id']); });
        Schema::create('inventory_operations', function (Blueprint $t) { $t->uuid('id')->primary(); $t->uuid('store_id'); foreach (['receipt_id', 'adjustment_id', 'inventory_count_id'] as $field) $t->uuid($field)->nullable(); $t->string('operation_type'); $t->string('idempotency_key'); $t->string('request_hash'); $t->string('status'); $t->uuid('performed_by'); $t->timestamps(); $t->unique(['store_id', 'operation_type', 'idempotency_key']); });
        // TEXT bảo toàn chuỗi decimal: SQLite NUMERIC không tương đương PostgreSQL.
        Schema::create('stock_movements', function (Blueprint $t) { $t->uuid('id')->primary(); foreach (['store_id', 'product_id', 'operation_id', 'performed_by'] as $field) $t->uuid($field); foreach (['purchase_line_id', 'adjustment_line_id', 'reverses_movement_id'] as $field) $t->uuid($field)->nullable(); $t->string('movement_type'); $t->integer('sequence_no'); foreach (['quantity_delta_m2', 'quantity_before_m2', 'quantity_after_m2', 'value_delta', 'value_before', 'value_after', 'average_cost_before', 'average_cost_after'] as $field) $t->text($field); $t->text('reason')->nullable(); $t->timestamps(); $t->unique(['store_id', 'product_id', 'sequence_no']); $t->unique(['store_id', 'adjustment_line_id']); });
        Schema::create('purchase_receipts', function (Blueprint $t) { $t->uuid('id')->primary(); $t->uuid('store_id'); $t->uuid('supplier_id'); $t->string('receipt_number'); $t->string('status'); $t->date('receipt_date'); $t->text('notes')->nullable(); $t->text('total_amount')->nullable(); $t->uuid('created_by'); foreach (['confirmed', 'cancelled'] as $action) { $t->uuid($action.'_by')->nullable(); $t->timestamp($action.'_at')->nullable(); } $t->text('cancellation_reason')->nullable(); $t->timestamps(); });
        Schema::create('purchase_receipt_lines', function (Blueprint $t) { $t->uuid('id')->primary(); $t->uuid('store_id'); $t->uuid('receipt_id'); $t->uuid('product_id'); $t->string('unit'); foreach (['quantity', 'square_meters_per_piece', 'pieces_per_box', 'quantity_m2'] as $field) $t->text($field); $t->text('unit_price')->nullable(); $t->text('line_amount')->nullable(); $t->text('lot_color_note')->nullable(); $t->integer('sort_order')->default(0); $t->timestamps(); });
        $this->store = (string) Str::uuid();
        $this->product = $this->product();
        $this->supplier = (string) Str::uuid();
        DB::table('suppliers')->insert(['id' => $this->supplier, 'store_id' => $this->store, 'name' => 'NCC TEST', 'is_active' => true]);
        $this->profile = new Profile;
        $this->profile->forceFill(['id' => (string) Str::uuid(), 'auth_user_id' => 'user', 'store_id' => $this->store, 'name' => 'Owner TEST', 'role' => 'owner', 'is_active' => true]);
        $this->mock(CurrentProfile::class)->shouldReceive('forUser')->andReturn($this->profile);
        $this->withSession(['supabase' => ['user_id' => 'user', 'refresh_token' => 'test', 'expires_at' => time() + 3600]]);
    }

    private function product(?string $id = null): string
    {
        $id ??= (string) Str::uuid();
        DB::table('products')->insert(['id' => $id, 'store_id' => $this->store, 'name' => 'Gạch TEST', 'sku' => $id, 'is_active' => true]);
        return $id;
    }

    private function draft(string $type = 'increase', string $reason = 'Điều chỉnh TEST'): string
    {
        $response = $this->post(route('inventory.adjustments.store'), ['adjustment_type' => $type, 'reason' => $reason])->assertSessionHasNoErrors()->assertRedirect();
        return basename($response->headers->get('Location'));
    }

    private function line(string $id, string $quantity = '2', ?string $cost = '100000', bool $zero = false, ?string $product = null)
    {
        return $this->post(route('inventory.adjustments.line', $id), ['product_id' => $product ?? $this->product, 'quantity_m2' => $quantity, 'unit_cost' => $cost, 'zero_cost_confirmed' => $zero ? '1' : '0']);
    }

    private function confirm(string $id, ?string $key = null, ?string $baseline = null)
    {
        return $this->post(route('inventory.adjustments.confirm', $id), ['idempotency_key' => $key ?? (string) Str::uuid(), 'baseline' => $baseline ?? app(Adjustments::class)->baseline($this->store, $id)]);
    }

    private function last(): object { return DB::table('stock_movements')->where('product_id', $this->product)->orderByDesc('sequence_no')->first(); }

    public function test_opening_and_increase_use_shared_ledger_and_source(): void
    {
        $id = $this->draft('opening');
        $this->line($id, '10', '100000')->assertSessionHasNoErrors();
        $this->assertSame(0, DB::table('stock_movements')->count());
        $this->get(route('inventory.adjustments.show', $id))->assertOk()->assertSee('Chốt điều chỉnh kho');
        $this->confirm($id)->assertSessionHasNoErrors();
        $movement = $this->last();
        $this->assertSame('adjustment_in', $movement->movement_type);
        $this->assertNull($movement->purchase_line_id);
        $this->assertSame(DB::table('stock_adjustment_lines')->value('id'), $movement->adjustment_line_id);
        $this->assertSame($this->product, $movement->product_id);
        $this->assertSame($this->store, $movement->store_id);
        $this->assertSame($this->profile->id, $movement->performed_by);
        $next = $this->draft();
        $this->line($next, '10', '120000')->assertSessionHasNoErrors();
        $this->confirm($next)->assertSessionHasNoErrors();
        $this->assertSame('20.0000000000000000', $this->last()->quantity_after_m2);
        $this->assertSame('2200000.00000000', $this->last()->value_after);
        $this->assertSame('110000.00000000', $this->last()->average_cost_after);
        $this->assertSame(2, $this->last()->sequence_no);
        $this->get(route('inventory.stock.history', $this->product).'?type=adjustment_in')->assertOk()->assertSee('Điều chỉnh tăng');
    }

    public function test_missing_average_requires_cost_and_inherited_zero_requires_confirmation(): void
    {
        $id = $this->draft();
        $this->line($id, '2', null)->assertSessionHasNoErrors();
        $this->confirm($id)->assertSessionHasErrors('unit_cost');
        $this->assertSame(0, DB::table('inventory_operations')->count());
        $this->line($id, '2', '0')->assertSessionHasErrors('zero_cost_confirmed');
        $this->line($id, '2', '0', true)->assertSessionHasNoErrors();
        $this->confirm($id)->assertSessionHasNoErrors();
        $next = $this->draft();
        $this->line($next, '1', null)->assertSessionHasNoErrors();
        $this->confirm($next)->assertSessionHasErrors('zero_cost_confirmed');
        $this->line($next, '1', null, true)->assertSessionHasNoErrors();
        $this->confirm($next)->assertSessionHasNoErrors();
        $this->assertSame('3.0000000000000000', $this->last()->quantity_after_m2);
        $this->assertSame('0.00000000', $this->last()->value_after);
    }

    public function test_partial_reduction_and_exhaustion_remove_exact_residual(): void
    {
        $id = $this->draft('opening');
        $this->line($id, '3', '0.33333333')->assertSessionHasNoErrors();
        $this->confirm($id)->assertSessionHasNoErrors();
        $increase = $this->draft();
        $this->line($increase, '0.0001', '0.0001')->assertSessionHasNoErrors();
        $this->confirm($increase)->assertSessionHasNoErrors();
        // 3.0001 m² trị giá đúng 1, không suy ngược từ average làm tròn.
        $this->assertSame('1.00000000', $this->last()->value_after);
        $decrease = $this->draft('decrease');
        $this->line($decrease, '1', null)->assertSessionHasNoErrors();
        $this->confirm($decrease)->assertSessionHasNoErrors();
        $this->assertSame('-0.33332222', $this->last()->value_delta);
        $this->assertSame('0.66667778', $this->last()->value_after);
        $damage = $this->draft('damage');
        $this->line($damage, '2.0001', null)->assertSessionHasNoErrors();
        $this->confirm($damage)->assertSessionHasNoErrors();
        $this->assertSame('0.0000000000000000', $this->last()->quantity_after_m2);
        $this->assertSame('0.00000000', $this->last()->value_after);
        $this->assertSame('0.00000000', $this->last()->average_cost_after);
        $opening = $this->draft('opening');
        $this->line($opening)->assertSessionHasNoErrors();
        $this->confirm($opening)->assertSessionHasErrors('adjustment');
    }

    public function test_replay_conflicting_payload_new_key_and_stale_baseline(): void
    {
        $id = $this->draft();
        $this->line($id)->assertSessionHasNoErrors();
        $baseline = app(Adjustments::class)->baseline($this->store, $id);
        $this->confirm($id, 'same', $baseline)->assertSessionHasNoErrors();
        $operation = DB::table('inventory_operations')->first();
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $operation->request_hash);
        $this->confirm($id, 'same', $baseline)->assertSessionHasNoErrors();
        $this->assertEquals($operation, DB::table('inventory_operations')->first());
        $this->confirm($id, 'other', $baseline)->assertSessionHasErrors('adjustment');
        $this->assertSame(1, DB::table('stock_movements')->count());
        $other = $this->draft();
        $this->line($other)->assertSessionHasNoErrors();
        $old = app(Adjustments::class)->baseline($this->store, $other);
        $this->line($other, '3')->assertSessionHasNoErrors();
        $this->confirm($other, 'stale', $old)->assertSessionHasErrors('baseline');
        $this->confirm($other, 'same')->assertSessionHasErrors('idempotency_key');
        $this->assertSame(1, DB::table('inventory_operations')->count());
    }

    public function test_multi_line_failure_rolls_back_every_movement_and_operation(): void
    {
        $first = $this->product('00000000-0000-4000-8000-000000000001');
        $id = $this->draft();
        $this->line($id, '2', '100', false, $first)->assertSessionHasNoErrors();
        $this->line($id, '2', null)->assertSessionHasNoErrors();
        $this->confirm($id)->assertSessionHasErrors('unit_cost');
        $this->assertSame(0, DB::table('stock_movements')->count());
        $this->assertSame(0, DB::table('inventory_operations')->count());
        $this->assertSame('draft', DB::table('stock_adjustments')->where('id', $id)->value('status'));
        $this->assertNull(DB::table('stock_adjustments')->where('id', $id)->value('confirmed_at'));
    }

    public function test_validation_duplicate_lines_and_immutable_confirmed_or_cancelled(): void
    {
        $id = $this->draft();
        foreach (['0', '-1', '1.00001', '1e3', '1,000', ' 1', '10000000000000000'] as $quantity) $this->line($id, $quantity)->assertSessionHasErrors('quantity_m2');
        foreach (['1,000', ' 1', '1e3', '1.123456789', '-1', '1.', '100000000000000000000'] as $cost) $this->line($id, '1', $cost)->assertSessionHasErrors('unit_cost');
        $this->line($id)->assertSessionHasNoErrors();
        $this->line($id, '3')->assertSessionHasNoErrors();
        $this->assertSame(1, DB::table('stock_adjustment_lines')->count());
        $this->confirm($id)->assertSessionHasNoErrors();
        $this->line($id)->assertSessionHasErrors('adjustment');
        $line = DB::table('stock_adjustment_lines')->value('id');
        $this->delete(route('inventory.adjustments.line.destroy', [$id, $line]))->assertSessionHasErrors('adjustment');
        $this->post(route('inventory.adjustments.cancel', $id), ['reason' => 'Sai', 'idempotency_key' => app(Adjustments::class)->cancellationKey($this->store, $this->profile->id, $id)])->assertSessionHasErrors('adjustment');
        $cancelled = $this->draft();
        $this->post(route('inventory.adjustments.cancel', $cancelled), ['reason' => ''])->assertSessionHasErrors('reason');
        $cancelKey = app(Adjustments::class)->cancellationKey($this->store, $this->profile->id, $cancelled);
        $this->post(route('inventory.adjustments.cancel', $cancelled), ['reason' => 'Hủy TEST', 'idempotency_key' => $cancelKey])->assertSessionHasNoErrors();
        $saved = DB::table('stock_adjustments')->where('id', $cancelled)->first();
        $this->post(route('inventory.adjustments.cancel', $cancelled), ['reason' => 'Hủy TEST', 'idempotency_key' => $cancelKey])->assertSessionHasNoErrors();
        $this->assertEquals($saved, DB::table('stock_adjustments')->where('id', $cancelled)->first());
        $this->post(route('inventory.adjustments.cancel', $cancelled), ['reason' => 'Lý do khác', 'idempotency_key' => $cancelKey])->assertSessionHasErrors('adjustment');
        $this->line($cancelled)->assertSessionHasErrors('adjustment');
        $this->confirm($cancelled)->assertSessionHasErrors('adjustment');
    }

    public function test_negative_stock_cost_on_outbound_inactive_and_store_are_rejected(): void
    {
        $id = $this->draft('damage');
        $this->line($id)->assertSessionHasErrors('unit_cost');
        $this->line($id, '1', null)->assertSessionHasNoErrors();
        $this->confirm($id)->assertSessionHasErrors('quantity_m2');
        DB::table('products')->where('id', $this->product)->update(['is_active' => false]);
        $this->confirm($id)->assertSessionHasErrors('product_id');
        $this->line($id, '1', null)->assertSessionHasErrors('product_id');
        $this->line($id, '1', null, false, (string) Str::uuid())->assertSessionHasErrors('product_id');
        $this->profile->store_id = (string) Str::uuid();
        $this->get(route('inventory.adjustments.show', $id))->assertNotFound();
        $this->profile->role = 'staff';
        $this->getJson(route('inventory.adjustments.index'))->assertForbidden();
        $this->postJson(route('inventory.adjustments.store'), ['adjustment_type' => 'increase', 'reason' => 'TEST'])->assertForbidden();
    }

    public function test_purchase_adjustment_sequences_and_purchase_cancel_regression(): void
    {
        $response = $this->post(route('inventory.receipts.store'), ['supplier_id' => $this->supplier, 'receipt_date' => '2026-11-16'])->assertSessionHasNoErrors();
        $receipt = basename($response->headers->get('Location'));
        $this->post(route('inventory.receipts.line', $receipt), ['product_id' => $this->product, 'quantity' => '10', 'unit' => 'm2', 'unit_price' => '100000'])->assertSessionHasNoErrors();
        $this->post(route('inventory.receipts.confirm', $receipt), ['idempotency_key' => 'purchase'])->assertSessionHasNoErrors();
        $opening = $this->draft('opening');
        $this->line($opening)->assertSessionHasNoErrors();
        $this->confirm($opening)->assertSessionHasErrors('adjustment');
        $id = $this->draft();
        $this->line($id, '2', null)->assertSessionHasNoErrors();
        $this->confirm($id)->assertSessionHasNoErrors();
        $this->assertSame('1200000.00000000', $this->last()->value_after);
        $this->assertSame(2, $this->last()->sequence_no);
        $this->post(route('inventory.receipts.cancel', $receipt), ['idempotency_key' => 'cancel', 'reason' => 'TEST'])->assertSessionHasErrors('receipt');
        $this->post(route('inventory.receipts.confirm', $receipt), ['idempotency_key' => 'purchase'])->assertSessionHasNoErrors();
        $this->assertSame(2, DB::table('stock_movements')->count());
    }

    public function test_forms_header_edits_line_deletion_and_final_read_only_state(): void
    {
        $this->get(route('inventory.adjustments.index'))->assertOk()->assertSee('Chưa có phiếu điều chỉnh');
        $this->get(route('inventory.adjustments.create'))->assertOk()->assertSee('Tạo phiếu điều chỉnh');
        $id = $this->draft();
        $this->get(route('inventory.adjustments.edit', $id))->assertOk();
        $this->put(route('inventory.adjustments.update', $id), ['adjustment_type' => 'opening', 'reason' => 'Sửa lý do TEST'])->assertSessionHasNoErrors();
        $this->line($id)->assertSessionHasNoErrors();
        $this->put(route('inventory.adjustments.update', $id), ['adjustment_type' => 'damage', 'reason' => 'Đổi loại'])->assertSessionHasErrors('adjustment_type');
        $line = DB::table('stock_adjustment_lines')->where('adjustment_id', $id)->value('id');
        $this->delete(route('inventory.adjustments.line.destroy', [$id, $line]))->assertSessionHasNoErrors();
        $this->confirm($id)->assertSessionHasErrors('adjustment');
        $this->line($id)->assertSessionHasNoErrors();
        $this->get(route('inventory.adjustments.show', $id))->assertOk()->assertSee('moneyInput')->assertSee('zero_cost_confirmed');
        $this->confirm($id)->assertSessionHasNoErrors();
        $this->get(route('inventory.adjustments.show', $id))->assertOk()->assertSee('Đã chốt')->assertDontSee('Chốt điều chỉnh kho')->assertDontSee('name="unit_cost"', false);
        $this->get(route('inventory.adjustments.index'))->assertOk()->assertSee('Sửa lý do TEST');
        $this->put(route('inventory.adjustments.update', $id), ['adjustment_type' => 'opening', 'reason' => 'Không được sửa'])->assertSessionHasErrors('adjustment');
    }

    public function test_adjustment_locks_header_operation_then_sorted_products_inside_transaction(): void
    {
        $id = $this->draft();
        $this->line($id)->assertSessionHasNoErrors();
        $baseline = app(Adjustments::class)->baseline($this->store, $id);
        $connection = DB::connection();
        $connection->setQueryGrammar(new class($connection) extends \Illuminate\Database\Query\Grammars\SQLiteGrammar
        {
            protected function compileLock(\Illuminate\Database\Query\Builder $query, $value) { return $value === true ? '/* for update */' : ''; }
        });
        $locks = [];
        DB::listen(function ($event) use (&$locks) { if (str_contains($event->sql, '/* for update */')) $locks[] = ['sql' => $event->sql, 'transaction' => $event->connection->transactionLevel()]; });
        $this->confirm($id, 'locks', $baseline)->assertSessionHasNoErrors();
        $this->assertCount(3, $locks);
        foreach (['stock_adjustments', 'inventory_operations', 'products'] as $index => $table) {
            $this->assertStringContainsString('from "'.$table.'"', $locks[$index]['sql']);
            $this->assertSame(1, $locks[$index]['transaction']);
        }
        $this->assertStringContainsString('order by "id" asc', $locks[2]['sql']);
    }

    public function test_purchase_after_adjustment_continues_sequence_then_reversal_blocks_opening(): void
    {
        $opening = $this->draft('opening');
        $this->line($opening, '1', '100')->assertSessionHasNoErrors();
        $this->confirm($opening)->assertSessionHasNoErrors();
        $response = $this->post(route('inventory.receipts.store'), ['supplier_id' => $this->supplier, 'receipt_date' => '2026-11-16'])->assertSessionHasNoErrors();
        $receipt = basename($response->headers->get('Location'));
        $this->post(route('inventory.receipts.line', $receipt), ['product_id' => $this->product, 'quantity' => '1', 'unit' => 'm2', 'unit_price' => '200'])->assertSessionHasNoErrors();
        $this->post(route('inventory.receipts.confirm', $receipt), ['idempotency_key' => 'after-adjustment'])->assertSessionHasNoErrors();
        $this->assertSame(2, $this->last()->sequence_no);
        $this->assertSame('150.00000000', $this->last()->average_cost_after);
        $this->post(route('inventory.receipts.cancel', $receipt), ['idempotency_key' => 'reverse', 'reason' => 'TEST'])->assertSessionHasNoErrors();
        $this->assertSame(3, $this->last()->sequence_no);
        $this->assertSame('100.00000000', $this->last()->value_after);
        $out = $this->draft('decrease');
        $this->line($out, '1', null)->assertSessionHasNoErrors();
        $this->confirm($out)->assertSessionHasNoErrors();
        $id = $this->draft('opening');
        $this->line($id)->assertSessionHasNoErrors();
        $this->confirm($id)->assertSessionHasErrors('adjustment');
    }

    public function test_headers_count_sources_and_overflow_are_rejected(): void
    {
        $this->post(route('inventory.adjustments.store'), ['adjustment_type' => 'count', 'reason' => 'TEST'])->assertSessionHasErrors('adjustment_type');
        $this->post(route('inventory.adjustments.store'), ['adjustment_type' => 'increase', 'reason' => ' '])->assertSessionHasErrors('reason');
        $id = $this->draft();
        $this->line($id, '9999999999999999', '99999999999999999999')->assertSessionHasNoErrors();
        $this->confirm($id)->assertSessionHasErrors('unit_cost');
        $this->assertSame(0, DB::table('stock_movements')->count());
    }
}
