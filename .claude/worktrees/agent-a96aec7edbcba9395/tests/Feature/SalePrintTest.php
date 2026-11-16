<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\User;
use App\Models\Warehouse;
use App\Enums\SaleStatus;
use App\Enums\Unit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SalePrintTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Sale $sale;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        
        $customer = Customer::factory()->create([
            'name' => 'Nguyễn Văn Test',
            'phone' => '0901234567',
            'address' => '123 Test Street',
        ]);

        $warehouse = Warehouse::factory()->create();
        $product = Product::factory()->create([
            'pieces_per_box' => 10,
            'm2_per_box' => 1.44,
        ]);

        $this->sale = Sale::factory()->create([
            'customer_id' => $customer->id,
            'customer_name' => $customer->name,
            'customer_phone' => $customer->phone,
            'customer_address' => $customer->address,
            'warehouse_id' => $warehouse->id,
            'status' => SaleStatus::Confirmed,
            'created_by' => $this->user->id,
            'confirmed_by' => $this->user->id,
            'delivery_address' => '456 Delivery Address',
            'construction_site' => 'Test Construction Site',
        ]);

        SaleItem::factory()->create([
            'sale_id' => $this->sale->id,
            'product_id' => $product->id,
            'product_sku' => $product->sku,
            'product_name' => $product->name,
            'pieces_per_box' => $product->pieces_per_box,
            'm2_per_box' => $product->m2_per_box,
            'unit' => Unit::Box,
            'quantity' => 100,
            'billed_quantity' => 10,
        ]);
    }

    public function test_authenticated_user_can_view_delivery_print(): void
    {
        $response = $this->actingAs($this->user)
            ->get(route('sales.print-delivery', $this->sale));

        $response->assertOk();
        $response->assertSee('Phiếu giao hàng');
        $response->assertSee($this->sale->code);
        $response->assertSee($this->sale->customer_name);
        $response->assertSee($this->sale->delivery_address);
    }

    public function test_authenticated_user_can_view_invoice_print(): void
    {
        $response = $this->actingAs($this->user)
            ->get(route('sales.print-invoice', $this->sale));

        $response->assertOk();
        $response->assertSee('Phiếu bán hàng');
        $response->assertSee($this->sale->code);
        $response->assertSee($this->sale->customer_name);
        $response->assertSee(number_format($this->sale->total, 0, ',', '.'));
    }

    public function test_guest_cannot_access_print_pages(): void
    {
        $response = $this->get(route('sales.print-delivery', $this->sale));
        $response->assertRedirect(route('login'));

        $response = $this->get(route('sales.print-invoice', $this->sale));
        $response->assertRedirect(route('login'));
    }

    public function test_print_delivery_shows_product_details(): void
    {
        $response = $this->actingAs($this->user)
            ->get(route('sales.print-delivery', $this->sale));

        $response->assertOk();
        $item = $this->sale->items->first();
        $response->assertSee($item->product_name);
        $response->assertSee($item->product_sku);
    }

    public function test_print_invoice_shows_payment_details(): void
    {
        $response = $this->actingAs($this->user)
            ->get(route('sales.print-invoice', $this->sale));

        $response->assertOk();
        $response->assertSee('Đã thanh toán');
        $response->assertSee('Còn phải thu');
        $response->assertSee(number_format($this->sale->paid_amount, 0, ',', '.'));
        $response->assertSee(number_format($this->sale->balance, 0, ',', '.'));
    }
}