<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Chứng từ kho, mua hàng, bán hàng, trả hàng.
 * Ledger (stock_movements) là bất biến: không update/xóa, hủy bằng bút toán đảo.
 */
return new class extends Migration
{
    public function up(): void
    {
        // ---------- Mua hàng ----------
        Schema::create('purchase_orders', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->foreignId('supplier_id')->constrained()->restrictOnDelete();
            $table->foreignId('warehouse_id')->constrained()->restrictOnDelete();
            $table->string('status', 20)->default('draft')->index();   // draft|confirmed|cancelled
            $table->dateTime('ordered_at')->index();
            $table->string('supplier_invoice_no', 50)->nullable();
            $table->decimal('subtotal', 15, 2)->default(0);
            $table->decimal('discount_amount', 15, 2)->default(0);
            $table->decimal('shipping_fee', 15, 2)->default(0);
            $table->decimal('other_fee', 15, 2)->default(0);
            $table->boolean('allocate_costs')->default(true);           // phân bổ phí vào giá vốn
            $table->decimal('total', 15, 2)->default(0);
            $table->decimal('paid_amount', 15, 2)->default(0);
            $table->string('payment_status', 20)->default('unpaid')->index();
            $table->date('due_date')->nullable();
            $table->text('note')->nullable();
            $table->foreignId('created_by')->constrained('users');
            $table->timestamp('confirmed_at')->nullable();
            $table->foreignId('confirmed_by')->nullable()->constrained('users');
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users');
            $table->string('cancel_reason', 500)->nullable();
            $table->timestamps();
        });

        Schema::create('purchase_order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->foreignId('stock_lot_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('lot_code', 50);
            $table->string('shade_code', 30);
            $table->string('caliber_code', 30);
            $table->string('unit', 10);                                  // box|m2|piece
            $table->decimal('quantity_input', 14, 4);
            $table->unsignedBigInteger('quantity');                      // viên
            $table->decimal('billed_quantity', 14, 4);
            $table->decimal('unit_price', 15, 2);
            $table->decimal('discount_amount', 15, 2)->default(0);
            $table->decimal('line_total', 15, 2);
            $table->decimal('allocated_cost', 15, 2)->default(0);
            $table->decimal('unit_cost', 18, 4)->default(0);             // giá vốn nhập / viên
            $table->string('note', 300)->nullable();
            $table->timestamps();
        });

        // ---------- Điều chỉnh / kiểm kê / xuất khác ----------
        Schema::create('stock_adjustments', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('type', 20)->index();                         // count|issue
            $table->foreignId('warehouse_id')->constrained()->restrictOnDelete();
            $table->string('status', 20)->default('draft')->index();
            $table->dateTime('adjusted_at')->index();
            $table->string('reason', 300);
            $table->text('note')->nullable();
            $table->foreignId('created_by')->constrained('users');
            $table->timestamp('confirmed_at')->nullable();
            $table->foreignId('confirmed_by')->nullable()->constrained('users');
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users');
            $table->string('cancel_reason', 500)->nullable();
            $table->timestamps();
        });

        Schema::create('stock_adjustment_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_adjustment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->foreignId('stock_lot_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('lot_code', 50);
            $table->string('shade_code', 30);
            $table->string('caliber_code', 30);
            $table->bigInteger('system_quantity')->default(0);           // tồn hệ thống tại lúc xác nhận
            $table->bigInteger('counted_quantity')->nullable();          // số thực tế (kiểm kê)
            $table->bigInteger('quantity')->default(0);                  // chênh lệch (+/-) ghi ledger
            $table->decimal('unit_cost', 18, 4)->default(0);
            $table->string('note', 300)->nullable();
            $table->timestamps();
        });

        // ---------- Báo giá ----------
        Schema::create('sales_quotes', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->foreignId('customer_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('customer_name', 200)->nullable();
            $table->string('customer_phone', 30)->nullable();
            $table->string('customer_address', 300)->nullable();
            $table->string('status', 20)->default('draft')->index();    // draft|sent|accepted|rejected|converted
            $table->dateTime('quoted_at')->index();
            $table->date('valid_until')->nullable();
            $table->string('price_tier', 20)->default('retail');
            $table->decimal('subtotal', 15, 2)->default(0);
            $table->decimal('items_discount', 15, 2)->default(0);
            $table->decimal('discount_amount', 15, 2)->default(0);
            $table->decimal('net_amount', 15, 2)->default(0);
            $table->decimal('tax_rate', 5, 2)->default(0);
            $table->decimal('tax_amount', 15, 2)->default(0);
            $table->decimal('shipping_fee', 15, 2)->default(0);
            $table->decimal('total', 15, 2)->default(0);
            $table->text('note')->nullable();
            $table->unsignedBigInteger('converted_sale_id')->nullable();
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();
        });

        Schema::create('sales_quote_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sales_quote_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->string('unit', 10);
            $table->decimal('quantity_input', 14, 4);
            $table->unsignedBigInteger('quantity');
            $table->decimal('billed_quantity', 14, 4);
            $table->decimal('unit_price', 15, 2);
            $table->decimal('discount_amount', 15, 2)->default(0);
            $table->decimal('line_total', 15, 2);
            $table->string('note', 300)->nullable();
            $table->timestamps();
        });

        // ---------- Đơn bán ----------
        Schema::create('sales', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->foreignId('sales_quote_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('customer_name', 200)->nullable();
            $table->string('customer_phone', 30)->nullable();
            $table->string('customer_address', 300)->nullable();
            $table->string('customer_tax_code', 20)->nullable();
            $table->foreignId('warehouse_id')->constrained()->restrictOnDelete();
            $table->string('status', 30)->default('draft')->index();     // draft|confirmed|partially_delivered|completed|cancelled
            $table->dateTime('sold_at')->index();
            $table->string('price_tier', 20)->default('retail');
            $table->decimal('subtotal', 15, 2)->default(0);              // tổng tiền hàng trước CK
            $table->decimal('items_discount', 15, 2)->default(0);        // tổng CK dòng
            $table->decimal('discount_amount', 15, 2)->default(0);       // CK toàn đơn
            $table->decimal('net_revenue', 15, 2)->default(0);           // doanh thu thuần (chưa thuế, chưa VC)
            $table->decimal('tax_rate', 5, 2)->default(0);
            $table->decimal('tax_amount', 15, 2)->default(0);
            $table->decimal('shipping_fee', 15, 2)->default(0);          // thu thêm, không tính doanh thu hàng
            $table->decimal('total', 15, 2)->default(0);                 // phải thu
            $table->decimal('returned_amount', 15, 2)->default(0);       // giảm trừ do trả hàng (gồm thuế)
            $table->decimal('paid_amount', 15, 2)->default(0);           // thu ròng (thu - hoàn)
            $table->decimal('balance', 15, 2)->default(0);               // còn nợ = total - returned - paid
            $table->string('payment_status', 20)->default('unpaid')->index();
            $table->decimal('cogs_amount', 15, 2)->default(0);           // giá vốn snapshot
            $table->date('due_date')->nullable()->index();
            $table->text('note')->nullable();
            $table->foreignId('created_by')->constrained('users');
            $table->timestamp('confirmed_at')->nullable();
            $table->foreignId('confirmed_by')->nullable()->constrained('users');
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users');
            $table->string('cancel_reason', 500)->nullable();
            $table->unsignedBigInteger('replaced_by_sale_id')->nullable();
            $table->timestamps();
            $table->index(['customer_id', 'status']);
        });

        Schema::create('sale_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->foreignId('stock_lot_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('product_sku', 50);
            $table->string('product_name', 200);
            $table->string('lot_code', 50)->nullable();
            $table->string('shade_code', 30)->nullable();
            $table->string('caliber_code', 30)->nullable();
            $table->unsignedInteger('pieces_per_box');
            $table->decimal('m2_per_box', 10, 4);
            $table->string('unit', 10);
            $table->decimal('quantity_input', 14, 4);
            $table->unsignedBigInteger('quantity');                      // viên
            $table->decimal('billed_quantity', 14, 4);
            $table->decimal('unit_price', 15, 2);
            $table->decimal('discount_amount', 15, 2)->default(0);
            $table->decimal('line_total', 15, 2);                        // sau CK dòng
            $table->decimal('allocated_discount', 15, 2)->default(0);    // phần CK toàn đơn phân bổ
            $table->decimal('net_amount', 15, 2)->default(0);            // doanh thu thuần của dòng
            $table->decimal('unit_cost', 18, 4)->default(0);             // snapshot giá vốn / viên
            $table->decimal('cost_amount', 15, 2)->default(0);
            $table->unsignedBigInteger('delivered_quantity')->default(0);
            $table->unsignedBigInteger('returned_quantity')->default(0);
            $table->string('note', 300)->nullable();
            $table->timestamps();
        });

        // ---------- Trả hàng ----------
        Schema::create('sales_returns', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->foreignId('sale_id')->constrained()->restrictOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('warehouse_id')->constrained()->restrictOnDelete();
            $table->string('status', 20)->default('confirmed')->index();
            $table->dateTime('returned_at')->index();
            $table->decimal('net_amount', 15, 2)->default(0);            // giảm doanh thu thuần
            $table->decimal('tax_amount', 15, 2)->default(0);
            $table->decimal('total', 15, 2)->default(0);                 // giảm công nợ/hoàn tiền
            $table->decimal('cost_amount', 15, 2)->default(0);           // giá vốn nhập lại kho
            $table->string('reason', 500);
            $table->text('note')->nullable();
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();
        });

        Schema::create('sales_return_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sales_return_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sale_item_id')->constrained()->restrictOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->foreignId('stock_lot_id')->nullable()->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('quantity');                      // viên trả
            $table->unsignedBigInteger('restock_quantity');              // viên nhập lại kho
            $table->string('condition', 20)->default('good');            // good|damaged
            $table->decimal('net_amount', 15, 2);
            $table->decimal('tax_amount', 15, 2)->default(0);
            $table->decimal('unit_cost', 18, 4)->default(0);
            $table->decimal('cost_amount', 15, 2)->default(0);
            $table->timestamps();
        });

        // ---------- Sổ kho (ledger) ----------
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->dateTime('moved_at')->index();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->foreignId('warehouse_id')->constrained()->restrictOnDelete();
            $table->foreignId('stock_lot_id')->constrained()->restrictOnDelete();
            $table->string('type', 30)->index();
            $table->bigInteger('quantity');                              // viên, có dấu
            $table->decimal('unit_cost', 18, 4)->default(0);
            $table->decimal('total_cost', 18, 2)->default(0);            // có dấu
            $table->bigInteger('balance_after');                         // tồn lô sau bút toán
            $table->string('source_type', 100);
            $table->unsignedBigInteger('source_id');
            $table->unsignedBigInteger('source_line_id')->nullable();
            $table->foreignId('reversal_of_id')->nullable()->constrained('stock_movements')->restrictOnDelete();
            $table->string('note', 300)->nullable();
            $table->foreignId('created_by')->constrained('users');
            $table->timestamp('created_at')->useCurrent();
            $table->index(['source_type', 'source_id']);
            $table->index(['product_id', 'moved_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('sales_return_items');
        Schema::dropIfExists('sales_returns');
        Schema::dropIfExists('sale_items');
        Schema::dropIfExists('sales');
        Schema::dropIfExists('sales_quote_items');
        Schema::dropIfExists('sales_quotes');
        Schema::dropIfExists('stock_adjustment_items');
        Schema::dropIfExists('stock_adjustments');
        Schema::dropIfExists('purchase_order_items');
        Schema::dropIfExists('purchase_orders');
    }
};
