<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->string('delivery_address', 500)->nullable()->after('customer_address');
            $table->string('construction_site', 300)->nullable()->after('delivery_address');
            $table->text('delivery_note')->nullable()->after('note');
            $table->dateTime('scheduled_delivery_at')->nullable()->after('sold_at');
            $table->string('delivery_status', 20)->default('pending')->index()->after('payment_status');
        });
    }

    public function down(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->dropColumn(['delivery_address', 'construction_site', 'delivery_note', 'scheduled_delivery_at', 'delivery_status']);
        });
    }
};