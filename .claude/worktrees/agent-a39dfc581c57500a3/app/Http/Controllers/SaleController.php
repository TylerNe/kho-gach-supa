<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use App\Models\StoreSetting;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Customer;
use App\Models\Warehouse;
use App\Models\Product;
use App\Models\SaleItem;
use App\Enums\PaymentKind;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;

class SaleController extends Controller
{
    public function index(Request $request): View
    {
        $sales = Sale::with(['customer', 'warehouse'])
            ->search($request->string('q')->toString())
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')->toString()))
            ->latest('sold_at')
            ->paginate(15)
            ->withQueryString();

        return view('sales.index', compact('sales'));
    }

    public function create(): View
    {
        $customers = Customer::where('is_active', true)->orderBy('name')->get();
        $warehouses = Warehouse::where('is_active', true)->orderBy('name')->get();
        $products = Product::with(['category', 'images'])
            ->withSum('lots', 'quantity')
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('sales.create-v2', compact('customers', 'warehouses', 'products'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'customer_id' => 'nullable|exists:customers,id',
            'customer_name' => 'required_without:customer_id|string|max:255',
            'customer_phone' => 'nullable|string|max:20',
            'customer_address' => 'nullable|string|max:500',
            'warehouse_id' => 'required|exists:warehouses,id',
            'sold_at' => 'required|date',
            'notes' => 'nullable|string|max:1000',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.unit_price' => 'required|numeric|min:0',
        ]);

        DB::beginTransaction();
        try {
            // Auto-create or find customer
            $customerId = $validated['customer_id'] ?? null;
            
            if (!$customerId && !empty($validated['customer_name'])) {
                // Try to find existing customer by phone or name
                $existingCustomer = null;
                
                if (!empty($validated['customer_phone'])) {
                    $existingCustomer = Customer::where('phone', $validated['customer_phone'])->first();
                }
                
                if (!$existingCustomer) {
                    $existingCustomer = Customer::where('name', $validated['customer_name'])->first();
                }
                
                if ($existingCustomer) {
                    // Use existing customer
                    $customerId = $existingCustomer->id;
                } else {
                    // Create new customer
                    $latestCustomer = Customer::where('code', 'like', 'KH%')->latest('id')->first();
                    $nextNumber = $latestCustomer 
                        ? intval(substr($latestCustomer->code, 2)) + 1 
                        : 1;
                    $customerCode = 'KH' . str_pad($nextNumber, 3, '0', STR_PAD_LEFT);
                    
                    $newCustomer = Customer::create([
                        'code' => $customerCode,
                        'name' => $validated['customer_name'],
                        'phone' => $validated['customer_phone'] ?? null,
                        'address' => $validated['customer_address'] ?? null,
                        'type' => 'retail', // Default type for auto-created customers
                        'is_active' => true,
                        'payment_term_days' => 0,
                    ]);
                    
                    $customerId = $newCustomer->id;
                }
            }

            // Generate sale code
            $latestSale = Sale::where('code', 'like', 'DH-%')->latest('id')->first();
            $nextNumber = $latestSale 
                ? intval(substr($latestSale->code, 3)) + 1 
                : 1;
            $code = 'DH-' . str_pad($nextNumber, 9, '0', STR_PAD_LEFT);

            // Calculate totals
            $subtotal = 0;
            $items = [];
            foreach ($validated['items'] as $item) {
                $product = Product::find($item['product_id']);
                $quantity = $item['quantity'];
                $unitPrice = $item['unit_price'];
                $lineTotal = $quantity * $unitPrice;
                $subtotal += $lineTotal;

                $items[] = [
                    'product_id' => $product->id,
                    'product_sku' => $product->sku,
                    'product_name' => $product->name,
                    'quantity_input' => $quantity,
                    'quantity' => $quantity,
                    'billed_quantity' => $quantity,
                    'unit' => 'box',
                    'unit_price' => $unitPrice,
                    'line_total' => $lineTotal,
                    'net_amount' => $lineTotal,
                    'pieces_per_box' => $product->pieces_per_box,
                    'm2_per_box' => $product->m2_per_box,
                ];
            }

            // Create sale
            $sale = Sale::create([
                'code' => $code,
                'customer_id' => $customerId,
                'customer_name' => $validated['customer_name'],
                'customer_phone' => $validated['customer_phone'] ?? null,
                'customer_address' => $validated['customer_address'] ?? null,
                'warehouse_id' => $validated['warehouse_id'],
                'sold_at' => $validated['sold_at'],
                'status' => 'draft',
                'subtotal' => $subtotal,
                'discount_amount' => 0,
                'tax_rate' => 0,
                'tax_amount' => 0,
                'total' => $subtotal,
                'paid_amount' => 0,
                'balance' => $subtotal,
                'payment_status' => 'pending',
                'note' => $validated['notes'] ?? null,
                'created_by' => auth()->id(),
            ]);

            // Create sale items
            foreach ($items as $itemData) {
                SaleItem::create(array_merge(['sale_id' => $sale->id], $itemData));
            }

            DB::commit();

            return redirect()->route('sales.show', $sale)->with('success', 'Đã tạo đơn hàng thành công.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->withInput()->with('error', 'Có lỗi xảy ra: ' . $e->getMessage());
        }
    }

    public function show(Sale $sale): View
    {
        $sale->load(['customer', 'warehouse', 'items.product', 'payments.paymentMethod']);

        return view('sales.show', compact('sale'));
    }

    public function printDelivery(Sale $sale): View
    {
        $sale->load(['customer', 'warehouse', 'items.product']);
        $storeSettings = StoreSetting::pluck('value', 'key')->toArray();

        return view('sales.print-delivery', compact('sale', 'storeSettings'));
    }

    public function printInvoice(Sale $sale): View
    {
        $sale->load(['customer', 'warehouse', 'items.product', 'payments.paymentMethod']);
        $storeSettings = StoreSetting::pluck('value', 'key')->toArray();

        return view('sales.print-invoice', compact('sale', 'storeSettings'));
    }

    public function updateStatus(Request $request, Sale $sale)
    {
        $request->validate([
            'status' => 'required|string|in:confirmed,partially_delivered,completed,cancelled',
        ]);

        $sale->status = $request->status;
        $sale->save();

        // Cập nhật payment_status tự động
        $sale->updatePaymentStatus();

        return redirect()->route('sales.show', $sale)->with('success', 'Đã cập nhật trạng thái đơn bán.');
    }

    public function storePayment(Request $request, Sale $sale)
    {
        $request->validate([
            'amount' => 'required|numeric|min:1|max:' . $sale->balance,
            'payment_method' => 'required|string|in:cash,bank_transfer,card,other',
            'paid_at' => 'required|date',
            'note' => 'nullable|string|max:500',
        ]);

        DB::beginTransaction();
        try {
            // Tạo mã thanh toán tự động
            $latestPayment = Payment::where('code', 'like', 'PAY-%')->latest('id')->first();
            $nextNumber = $latestPayment 
                ? intval(substr($latestPayment->code, 4)) + 1 
                : 1;
            $code = 'PAY-' . str_pad($nextNumber, 6, '0', STR_PAD_LEFT);

            // Lấy payment_method_id từ code
            $paymentMethodMap = [
                'cash' => 'cash',
                'bank_transfer' => 'bank_transfer',
                'card' => 'card',
                'other' => 'other',
            ];
            
            $paymentMethod = PaymentMethod::where('code', $paymentMethodMap[$request->payment_method])->first();
            
            if (!$paymentMethod) {
                // Tạo mới nếu chưa có
                $paymentMethod = PaymentMethod::create([
                    'code' => $paymentMethodMap[$request->payment_method],
                    'name' => ucfirst(str_replace('_', ' ', $request->payment_method)),
                    'is_system' => true,
                    'is_active' => true,
                ]);
            }

            // Tạo payment record
            $payment = Payment::create([
                'code' => $code,
                'direction' => 'in',
                'kind' => PaymentKind::SalePayment,
                'customer_id' => $sale->customer_id,
                'payable_type' => Sale::class,
                'payable_id' => $sale->id,
                'payment_method_id' => $paymentMethod->id,
                'amount' => $request->amount,
                'paid_at' => $request->paid_at,
                'note' => $request->note,
                'status' => 'valid',
                'created_by' => auth()->id(),
            ]);

            // Cập nhật paid_amount và payment_status của sale
            $totalPaid = $sale->payments()->where('status', 'valid')->sum('amount');
            $sale->paid_amount = $totalPaid;
            $sale->balance = $sale->total - $totalPaid;
            $sale->save();
            
            $sale->updatePaymentStatus();

            DB::commit();

            return redirect()->route('sales.show', $sale)->with('success', 'Đã ghi nhận thanh toán thành công.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Có lỗi xảy ra: ' . $e->getMessage());
        }
    }

    public function destroy(Sale $sale)
    {
        // Kiểm tra có thể xóa không
        if ($sale->status->isEffective()) {
            return redirect()->route('sales.show', $sale)->with('error', 'Không thể xóa đơn bán đã xác nhận. Vui lòng hủy đơn trước.');
        }

        // Xóa các items trước
        $sale->items()->delete();
        
        // Xóa đơn bán
        $sale->delete();

        return redirect()->route('sales.index')->with('success', 'Đã xóa đơn bán thành công.');
    }
}