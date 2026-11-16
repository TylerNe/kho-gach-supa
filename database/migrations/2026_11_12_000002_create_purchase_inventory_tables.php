<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            throw new RuntimeException('Migration này yêu cầu PostgreSQL/Supabase.');
        }

        Schema::create('purchase_receipts', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('store_id');
            $table->uuid('supplier_id');
            $table->string('receipt_number');
            $table->string('status', 16)->default('draft');
            $table->date('receipt_date');
            $table->text('notes')->nullable();
            $table->decimal('total_amount', 32, 8)->nullable();
            $table->uuid('created_by');
            $table->uuid('confirmed_by')->nullable();
            $table->timestampTz('confirmed_at')->nullable();
            $table->uuid('cancelled_by')->nullable();
            $table->timestampTz('cancelled_at')->nullable();
            $table->text('cancellation_reason')->nullable();
            $table->timestampsTz();
            $table->foreign('store_id')->references('id')->on('stores');
            $table->foreign(['store_id', 'supplier_id'])->references(['store_id', 'id'])->on('suppliers');
            $table->foreign('created_by')->references('id')->on('profiles');
            $table->foreign('confirmed_by')->references('id')->on('profiles');
            $table->foreign('cancelled_by')->references('id')->on('profiles');
            $table->unique(['store_id', 'id']);
            $table->unique(['store_id', 'receipt_number']);
            $table->index(['store_id', 'status', 'created_at']);
            $table->index(['store_id', 'supplier_id']);
            $table->index('created_by');
            $table->index('confirmed_by');
            $table->index('cancelled_by');
        });
        DB::statement("ALTER TABLE public.purchase_receipts ADD CONSTRAINT purchase_receipts_status_check CHECK (status IN ('draft', 'confirmed', 'cancelled'))");
        DB::statement('ALTER TABLE public.purchase_receipts ADD CONSTRAINT purchase_receipts_total_check CHECK (total_amount IS NULL OR total_amount >= 0)');
        DB::statement("ALTER TABLE public.purchase_receipts ADD CONSTRAINT purchase_receipts_state_check CHECK (
            (status = 'draft' AND confirmed_by IS NULL AND confirmed_at IS NULL AND cancelled_by IS NULL AND cancelled_at IS NULL AND cancellation_reason IS NULL)
            OR (status = 'confirmed' AND confirmed_by IS NOT NULL AND confirmed_at IS NOT NULL AND total_amount IS NOT NULL AND cancelled_by IS NULL AND cancelled_at IS NULL AND cancellation_reason IS NULL)
            OR (status = 'cancelled' AND cancelled_by IS NOT NULL AND cancelled_at IS NOT NULL AND cancellation_reason IS NOT NULL AND length(trim(cancellation_reason)) > 0 AND ((confirmed_by IS NULL AND confirmed_at IS NULL) OR (confirmed_by IS NOT NULL AND confirmed_at IS NOT NULL AND total_amount IS NOT NULL)))
        )");

        Schema::create('purchase_receipt_lines', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('store_id');
            $table->uuid('receipt_id');
            $table->uuid('product_id');
            $table->decimal('quantity', 18, 4);
            $table->string('unit', 16);
            $table->decimal('square_meters_per_piece', 18, 8);
            $table->decimal('pieces_per_box', 18, 4);
            $table->decimal('quantity_m2', 32, 16);
            $table->decimal('unit_price', 28, 8)->nullable();
            $table->decimal('line_amount', 32, 8)->nullable();
            $table->string('lot_color_note')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestampsTz();
            $table->foreign('store_id')->references('id')->on('stores');
            $table->foreign(['store_id', 'receipt_id'])->references(['store_id', 'id'])->on('purchase_receipts');
            $table->foreign(['store_id', 'product_id'])->references(['store_id', 'id'])->on('products');
            $table->unique(['store_id', 'id']);
            $table->unique(['store_id', 'receipt_id', 'product_id']);
            $table->index(['store_id', 'product_id']);
        });
        DB::statement("ALTER TABLE public.purchase_receipt_lines ADD CONSTRAINT purchase_lines_unit_check CHECK (unit IN ('box', 'piece', 'm2'))");
        DB::statement('ALTER TABLE public.purchase_receipt_lines ADD CONSTRAINT purchase_lines_quantity_check CHECK (quantity > 0 AND square_meters_per_piece > 0 AND pieces_per_box > 0 AND quantity_m2 > 0 AND sort_order >= 0)');
        DB::statement("ALTER TABLE public.purchase_receipt_lines ADD CONSTRAINT purchase_lines_conversion_check CHECK (quantity_m2 = CASE unit WHEN 'm2' THEN quantity WHEN 'piece' THEN quantity * square_meters_per_piece WHEN 'box' THEN quantity * square_meters_per_piece * pieces_per_box END)");
        DB::statement('ALTER TABLE public.purchase_receipt_lines ADD CONSTRAINT purchase_lines_price_check CHECK ((unit_price IS NULL AND line_amount IS NULL) OR (unit_price IS NOT NULL AND line_amount IS NOT NULL AND unit_price >= 0 AND line_amount >= 0))');

        Schema::create('inventory_operations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('store_id');
            $table->string('operation_type', 32);
            $table->string('idempotency_key', 128);
            $table->char('request_hash', 64);
            $table->string('status', 16);
            $table->uuid('receipt_id');
            $table->uuid('performed_by');
            $table->timestampsTz();
            $table->foreign('store_id')->references('id')->on('stores');
            $table->foreign(['store_id', 'receipt_id'])->references(['store_id', 'id'])->on('purchase_receipts');
            $table->foreign('performed_by')->references('id')->on('profiles');
            $table->unique(['store_id', 'id']);
            $table->unique(['store_id', 'operation_type', 'idempotency_key'], 'inventory_ops_idempotency_unique');
            $table->index(['store_id', 'receipt_id']);
            $table->index('performed_by');
        });
        DB::statement("ALTER TABLE public.inventory_operations ADD CONSTRAINT inventory_ops_type_check CHECK (operation_type IN ('purchase_confirm', 'purchase_cancel'))");
        DB::statement("ALTER TABLE public.inventory_operations ADD CONSTRAINT inventory_ops_status_check CHECK (status IN ('processing', 'completed'))");
        DB::statement("ALTER TABLE public.inventory_operations ADD CONSTRAINT inventory_ops_key_check CHECK (length(trim(idempotency_key)) > 0 AND request_hash ~ '^[0-9a-f]{64}$')");

        Schema::create('stock_movements', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('store_id');
            $table->uuid('product_id');
            $table->uuid('operation_id');
            $table->uuid('purchase_line_id');
            $table->uuid('reverses_movement_id')->nullable();
            $table->string('movement_type', 32);
            $table->bigInteger('sequence_no');
            $table->decimal('quantity_delta_m2', 32, 16);
            $table->decimal('quantity_before_m2', 32, 16);
            $table->decimal('quantity_after_m2', 32, 16);
            $table->decimal('value_delta', 32, 8);
            $table->decimal('value_before', 32, 8);
            $table->decimal('value_after', 32, 8);
            $table->decimal('average_cost_before', 28, 8);
            $table->decimal('average_cost_after', 28, 8);
            $table->uuid('performed_by');
            $table->text('reason')->nullable();
            $table->timestampsTz();
            $table->foreign('store_id')->references('id')->on('stores');
            $table->foreign(['store_id', 'product_id'])->references(['store_id', 'id'])->on('products');
            $table->foreign(['store_id', 'operation_id'])->references(['store_id', 'id'])->on('inventory_operations');
            $table->foreign(['store_id', 'purchase_line_id'])->references(['store_id', 'id'])->on('purchase_receipt_lines');
            $table->foreign('performed_by')->references('id')->on('profiles');
            $table->unique(['store_id', 'id']);
            $table->unique(['store_id', 'product_id', 'sequence_no'], 'stock_movements_product_sequence_unique');
            $table->unique(['store_id', 'purchase_line_id', 'movement_type'], 'stock_movements_purchase_type_unique');
            $table->index(['store_id', 'operation_id']);
            $table->index('performed_by');
        });
        Schema::table('stock_movements', function (Blueprint $table) {
            $table->foreign(['store_id', 'reverses_movement_id'], 'stock_movements_reversal_fk')->references(['store_id', 'id'])->on('stock_movements');
        });
        DB::statement('CREATE UNIQUE INDEX stock_movements_reversal_unique ON public.stock_movements (store_id, reverses_movement_id) WHERE reverses_movement_id IS NOT NULL');
        DB::statement("ALTER TABLE public.stock_movements ADD CONSTRAINT stock_movements_type_check CHECK ((movement_type = 'purchase_in' AND quantity_delta_m2 > 0 AND value_delta >= 0 AND reverses_movement_id IS NULL) OR (movement_type = 'purchase_reversal' AND quantity_delta_m2 < 0 AND value_delta <= 0 AND reverses_movement_id IS NOT NULL AND reason IS NOT NULL AND length(trim(reason)) > 0))");
        DB::statement('ALTER TABLE public.stock_movements ADD CONSTRAINT stock_movements_balance_check CHECK (sequence_no > 0 AND quantity_before_m2 >= 0 AND quantity_after_m2 >= 0 AND value_before >= 0 AND value_after >= 0 AND average_cost_before >= 0 AND average_cost_after >= 0 AND quantity_after_m2 = quantity_before_m2 + quantity_delta_m2 AND value_after = value_before + value_delta AND (quantity_before_m2 <> 0 OR (value_before = 0 AND average_cost_before = 0)) AND (quantity_after_m2 <> 0 OR (value_after = 0 AND average_cost_after = 0)))');
        DB::statement('ALTER TABLE public.stock_movements ADD CONSTRAINT stock_movements_not_self_reversal_check CHECK (reverses_movement_id IS NULL OR reverses_movement_id <> id)');

        foreach (['purchase_receipts', 'purchase_receipt_lines', 'inventory_operations', 'stock_movements'] as $name) {
            DB::statement("ALTER TABLE public.{$name} ENABLE ROW LEVEL SECURITY");
            DB::statement("REVOKE ALL ON TABLE public.{$name} FROM PUBLIC, anon, authenticated");
        }
    }

    public function down(): void
    {
        throw new RuntimeException('Không hỗ trợ rollback phá hủy dữ liệu. Tạo migration khắc phục riêng.');
    }
};
