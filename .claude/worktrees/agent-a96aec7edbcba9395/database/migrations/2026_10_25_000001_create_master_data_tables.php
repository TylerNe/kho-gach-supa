<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Dữ liệu danh mục: cài đặt, nhóm hàng, sản phẩm, kho, lô hàng,
 * khách hàng, nhà cung cấp, phương thức thanh toán, đánh số chứng từ.
 *
 * Quy ước:
 *  - Số lượng tồn lưu theo VIÊN (BIGINT, số nguyên).
 *  - Tiền lưu DECIMAL(15,2); giá vốn đơn vị/viên DECIMAL(18,4).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('store_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 100)->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        Schema::create('document_sequences', function (Blueprint $table) {
            $table->id();
            $table->string('prefix', 10);
            $table->string('period', 10);
            $table->unsignedInteger('last_number')->default(0);
            $table->timestamps();
            $table->unique(['prefix', 'period']);
        });

        Schema::create('product_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150)->unique();
            $table->string('description', 500)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('sku', 50)->unique();
            $table->string('name', 200)->index();
            $table->foreignId('category_id')->nullable()->constrained('product_categories')->nullOnDelete();
            $table->string('brand', 100)->nullable()->index();
            $table->string('size', 30)->nullable()->index();          // "60x60"
            $table->decimal('width_cm', 6, 1)->nullable();
            $table->decimal('length_cm', 6, 1)->nullable();
            $table->string('material', 100)->nullable();             // Porcelain, Ceramic, Granite...
            $table->string('surface', 50)->nullable();               // Bóng, mờ, nhám...
            $table->string('color', 50)->nullable()->index();
            $table->string('image_path')->nullable();
            $table->unsignedInteger('pieces_per_box');               // viên/thùng
            $table->decimal('m2_per_box', 10, 4);                    // m²/thùng
            $table->string('price_unit', 10)->default('m2');          // đơn vị của giá: m2|box|piece
            $table->decimal('reference_cost', 15, 2)->default(0);    // giá vốn tham chiếu (theo price_unit), chỉ để tham khảo
            $table->decimal('retail_price', 15, 2)->default(0);
            $table->decimal('wholesale_price', 15, 2)->default(0);
            $table->decimal('average_cost', 18, 4)->default(0);      // giá vốn bình quân / VIÊN do hệ thống tính
            $table->unsignedBigInteger('min_stock')->default(0);     // tồn tối thiểu (viên)
            $table->boolean('is_active')->default(true)->index();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('warehouses', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name', 150);
            $table->string('address', 300)->nullable();
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('stock_lots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->foreignId('warehouse_id')->constrained()->restrictOnDelete();
            $table->string('lot_code', 50);
            $table->string('shade_code', 30);
            $table->string('caliber_code', 30);
            $table->bigInteger('quantity')->default(0);              // tồn hiện tại (viên) = tổng ledger
            $table->timestamp('first_received_at')->nullable();
            $table->timestamp('last_movement_at')->nullable();
            $table->timestamps();
            $table->unique(['product_id', 'warehouse_id', 'lot_code', 'shade_code', 'caliber_code'], 'stock_lots_identity_unique');
            $table->index(['product_id', 'quantity']);
        });

        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name', 200)->index();
            $table->string('phone', 30)->nullable()->index();
            $table->string('email', 150)->nullable();
            $table->string('address', 300)->nullable();
            $table->string('tax_code', 20)->nullable();
            $table->string('contact_person', 100)->nullable();
            $table->unsignedSmallInteger('payment_term_days')->default(0);
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name', 200)->index();
            $table->string('type', 20)->default('retail')->index();  // retail|contractor|dealer
            $table->string('phone', 30)->nullable()->index();
            $table->string('email', 150)->nullable();
            $table->string('address', 300)->nullable();
            $table->string('tax_code', 20)->nullable();
            $table->unsignedSmallInteger('payment_term_days')->default(0);
            $table->decimal('credit_limit', 15, 2)->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('payment_methods', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name', 100);
            $table->boolean('is_system')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_methods');
        Schema::dropIfExists('customers');
        Schema::dropIfExists('suppliers');
        Schema::dropIfExists('stock_lots');
        Schema::dropIfExists('warehouses');
        Schema::dropIfExists('products');
        Schema::dropIfExists('product_categories');
        Schema::dropIfExists('document_sequences');
        Schema::dropIfExists('store_settings');
    }
};
