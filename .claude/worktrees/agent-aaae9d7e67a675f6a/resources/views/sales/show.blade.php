<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-xl font-semibold text-slate-900">Đơn bán {{ $sale->code }}</h2>
                <p class="mt-1 text-sm text-slate-500">{{ $sale->sold_at?->format('d/m/Y H:i') }} · {{ $sale->warehouse?->name }}</p>
            </div>
            <div class="flex items-center gap-3">
                <span class="rounded-full bg-slate-100 px-3 py-1.5 text-sm font-medium text-slate-600">{{ $sale->status->label() }}</span>
                <!-- Debug: View version 2.0 with action buttons -->
                <a href="{{ route('sales.print-delivery', $sale) }}" target="_blank" class="inline-flex items-center rounded-lg bg-sky-500 px-4 py-2 text-sm font-medium text-white hover:bg-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-500 focus:ring-offset-2">
                    <svg class="mr-2 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                    </svg>
                    In phiếu giao hàng
                </a>
                <a href="{{ route('sales.print-invoice', $sale) }}" target="_blank" class="inline-flex items-center rounded-lg bg-orange-500 px-4 py-2 text-sm font-medium text-white hover:bg-orange-600 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:ring-offset-2">
                    <svg class="mr-2 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                    In phiếu bán hàng
                </a>
                
                <!-- Dropdown menu cho actions -->
                <div x-data="{ open: false }" class="relative">
                    <button @click="open = !open" class="inline-flex items-center rounded-lg bg-slate-600 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700 focus:outline-none focus:ring-2 focus:ring-slate-500 focus:ring-offset-2">
                        <svg class="mr-2 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 5v.01M12 12v.01M12 19v.01M12 6a1 1 0 110-2 1 1 0 010 2zm0 7a1 1 0 110-2 1 1 0 010 2zm0 7a1 1 0 110-2 1 1 0 010 2z"/>
                        </svg>
                        Hành động
                    </button>
                    
                    <div x-show="open" @click.outside="open = false" x-transition class="absolute right-0 z-10 mt-2 w-56 rounded-lg border border-slate-200 bg-white shadow-lg">
                        <div class="p-1">
                            <!-- Cập nhật trạng thái -->
                            @if($sale->status->value !== 'completed')
                            <form action="{{ route('sales.update-status', $sale) }}" method="POST" class="block">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status" value="completed">
                                <button type="submit" class="w-full rounded-md px-3 py-2 text-left text-sm text-slate-700 hover:bg-emerald-50 hover:text-emerald-700">
                                    <svg class="mr-2 inline-block h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                    </svg>
                                    Đánh dấu hoàn tất
                                </button>
                            </form>
                            @endif
                            
                            @if($sale->status->value === 'draft' || $sale->status->value === 'confirmed')
                            <form action="{{ route('sales.update-status', $sale) }}" method="POST" class="block">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status" value="partially_delivered">
                                <button type="submit" class="w-full rounded-md px-3 py-2 text-left text-sm text-slate-700 hover:bg-amber-50 hover:text-amber-700">
                                    <svg class="mr-2 inline-block h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"/>
                                    </svg>
                                    Đánh dấu đang giao
                                </button>
                            </form>
                            @endif
                            
                            @if($sale->status->value !== 'cancelled')
                            <form action="{{ route('sales.update-status', $sale) }}" method="POST" class="block">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status" value="cancelled">
                                <button type="submit" class="w-full rounded-md px-3 py-2 text-left text-sm text-slate-700 hover:bg-rose-50 hover:text-rose-700" onclick="return confirm('Bạn có chắc muốn hủy đơn này?')">
                                    <svg class="mr-2 inline-block h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                    </svg>
                                    Hủy đơn
                                </button>
                            </form>
                            @endif
                            
                            <!-- Xóa đơn -->
                            @if($sale->status->value === 'draft' || $sale->status->value === 'cancelled')
                            <div class="my-1 border-t border-slate-200"></div>
                            <form action="{{ route('sales.destroy', $sale) }}" method="POST" class="block">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="w-full rounded-md px-3 py-2 text-left text-sm text-rose-600 hover:bg-rose-50" onclick="return confirm('Bạn có chắc muốn xóa đơn này? Hành động này không thể hoàn tác.')">
                                    <svg class="mr-2 inline-block h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                    </svg>
                                    Xóa đơn
                                </button>
                            </form>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-5 sm:px-6 lg:px-8">
            <div class="grid gap-5 md:grid-cols-3">
                <div class="stat-card md:col-span-2">
                    <p>Khách hàng</p>
                    <strong class="!text-lg">{{ $sale->customer_name ?: ($sale->customer?->name ?: 'Khách lẻ') }}</strong>
                    <small>{{ $sale->customer_phone ?: 'Không có số điện thoại' }} · {{ $sale->customer_address ?: 'Không có địa chỉ' }}</small>
                </div>
                <div class="stat-card">
                    <p>Còn phải thu</p>
                    <strong class="!text-lg {{ $sale->balance > 0 ? '!text-rose-600' : '!text-emerald-600' }}">{{ number_format($sale->balance, 0, ',', '.') }} đ</strong>
                    <small>{{ $sale->payment_status === 'paid' ? 'Đã thanh toán đủ' : 'Chưa thanh toán đủ' }}</small>
                    @if($sale->balance > 0)
                        <button 
                            onclick="openPaymentModal()"
                            class="mt-3 w-full rounded-lg bg-emerald-500 px-4 py-2 text-sm font-medium text-white hover:bg-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2 transition-colors">
                            <svg class="inline-block mr-1.5 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            Thanh toán
                        </button>
                    @endif
                </div>
            </div>

            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-100 px-5 py-4">
                    <h3 class="font-semibold text-slate-900">Chi tiết hàng bán</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-100 text-sm">
                        <thead class="bg-slate-50 text-left text-xs uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="px-5 py-3">Sản phẩm</th>
                                <th class="px-5 py-3 text-right">Số lượng</th>
                                <th class="px-5 py-3 text-right">Đơn giá</th>
                                <th class="px-5 py-3 text-right">Thành tiền</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($sale->items as $item)
                            <tr>
                                <td class="px-5 py-4">
                                    <div class="font-medium text-slate-900">{{ $item->product?->name }}</div>
                                    <div class="text-xs text-slate-400">{{ $item->product?->sku }}</div>
                                </td>
                                <td class="px-5 py-4 text-right">
                                    {{ $item->billed_quantity }} {{ $item->unit->label() }}
                                    <div class="text-xs text-slate-400">{{ number_format($item->quantity) }} viên</div>
                                </td>
                                <td class="px-5 py-4 text-right">{{ number_format($item->unit_price, 0, ',', '.') }} đ</td>
                                <td class="px-5 py-4 text-right font-semibold">{{ number_format($item->line_total, 0, ',', '.') }} đ</td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="4" class="px-5 py-12 text-center text-slate-500">Đơn bán chưa có mặt hàng.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="border-t border-slate-100 bg-slate-50 px-5 py-4">
                    <div class="ml-auto max-w-xs space-y-2 text-sm">
                        <div class="flex justify-between">
                            <span class="text-slate-500">Tạm tính</span>
                            <strong>{{ number_format($sale->subtotal, 0, ',', '.') }} đ</strong>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500">Giảm giá</span>
                            <strong>-{{ number_format($sale->discount_amount, 0, ',', '.') }} đ</strong>
                        </div>
                        <div class="flex justify-between border-t border-slate-200 pt-2 text-base">
                            <span class="font-semibold">Tổng cộng</span>
                            <strong>{{ number_format($sale->total, 0, ',', '.') }} đ</strong>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal thanh toán -->
    <div id="paymentModal" class="fixed inset-0 z-50 hidden overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
        <div class="flex min-h-screen items-end justify-center px-4 pb-20 pt-4 text-center sm:block sm:p-0">
            <!-- Overlay -->
            <div class="fixed inset-0 bg-slate-900/75 transition-opacity" onclick="closePaymentModal()"></div>

            <!-- Modal panel -->
            <div class="inline-block transform overflow-hidden rounded-2xl bg-white text-left align-bottom shadow-xl transition-all sm:my-8 sm:w-full sm:max-w-lg sm:align-middle">
                <form id="paymentForm" method="POST" action="{{ route('sales.payments.store', $sale) }}">
                    @csrf
                    <div class="bg-white px-6 pb-4 pt-5">
                        <div class="flex items-start justify-between pb-4">
                            <h3 class="text-lg font-semibold text-slate-900" id="modal-title">Thanh toán đơn hàng</h3>
                            <button type="button" onclick="closePaymentModal()" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-500">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                </svg>
                            </button>
                        </div>

                        <div class="space-y-4">
                            <!-- Thông tin đơn -->
                            <div class="rounded-lg bg-slate-50 p-4">
                                <div class="flex justify-between text-sm">
                                    <span class="text-slate-600">Mã đơn:</span>
                                    <strong class="text-slate-900">{{ $sale->code }}</strong>
                                </div>
                                <div class="mt-2 flex justify-between text-sm">
                                    <span class="text-slate-600">Tổng tiền:</span>
                                    <strong class="text-slate-900">{{ number_format($sale->total, 0, ',', '.') }} đ</strong>
                                </div>
                                <div class="mt-2 flex justify-between text-sm">
                                    <span class="text-slate-600">Đã thanh toán:</span>
                                    <strong class="text-emerald-600">{{ number_format($sale->paid_amount, 0, ',', '.') }} đ</strong>
                                </div>
                                <div class="mt-2 flex justify-between border-t border-slate-200 pt-2">
                                    <span class="font-medium text-slate-900">Còn phải thu:</span>
                                    <strong class="text-lg text-rose-600">{{ number_format($sale->balance, 0, ',', '.') }} đ</strong>
                                </div>
                            </div>

                            <!-- Form thanh toán -->
                            <div>
                                <label for="amount" class="block text-sm font-medium text-slate-700">Số tiền thanh toán <span class="text-rose-500">*</span></label>
                                <input 
                                    type="text" 
                                    id="amount_display" 
                                    class="mt-1 block w-full rounded-lg border-slate-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                                    placeholder="Nhập số tiền"
                                    value="{{ number_format($sale->balance, 0, ',', '.') }}">
                                <input 
                                    type="hidden" 
                                    name="amount" 
                                    id="amount"
                                    value="{{ $sale->balance }}">
                                <p class="mt-1 text-xs text-slate-500">Tối đa: {{ number_format($sale->balance, 0, ',', '.') }} đ</p>
                            </div>

                            <div>
                                <label for="payment_method" class="block text-sm font-medium text-slate-700">Phương thức thanh toán <span class="text-rose-500">*</span></label>
                                <select 
                                    name="payment_method" 
                                    id="payment_method" 
                                    required
                                    class="mt-1 block w-full rounded-lg border-slate-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                                    <option value="cash">Tiền mặt</option>
                                    <option value="bank_transfer">Chuyển khoản</option>
                                    <option value="card">Thẻ</option>
                                    <option value="other">Khác</option>
                                </select>
                            </div>

                            <div>
                                <label for="paid_at" class="block text-sm font-medium text-slate-700">Ngày thanh toán <span class="text-rose-500">*</span></label>
                                <input 
                                    type="datetime-local" 
                                    name="paid_at" 
                                    id="paid_at" 
                                    required
                                    value="{{ now()->format('Y-m-d\TH:i') }}"
                                    class="mt-1 block w-full rounded-lg border-slate-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                            </div>

                            <div>
                                <label for="note" class="block text-sm font-medium text-slate-700">Ghi chú</label>
                                <textarea 
                                    name="note" 
                                    id="note" 
                                    rows="2"
                                    class="mt-1 block w-full rounded-lg border-slate-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                                    placeholder="Ghi chú về thanh toán..."></textarea>
                            </div>
                        </div>
                    </div>

                    <div class="bg-slate-50 px-6 py-3 sm:flex sm:flex-row-reverse sm:gap-3">
                        <button 
                            type="submit"
                            class="inline-flex w-full justify-center rounded-lg bg-emerald-500 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2 sm:w-auto">
                            Xác nhận thanh toán
                        </button>
                        <button 
                            type="button"
                            onclick="closePaymentModal()"
                            class="mt-3 inline-flex w-full justify-center rounded-lg bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-500 focus:ring-offset-2 sm:mt-0 sm:w-auto">
                            Hủy
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
        // Format number with thousand separators
        function formatNumber(num) {
            return num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        }

        // Parse formatted number back to integer
        function parseFormattedNumber(str) {
            return parseInt(str.replace(/\./g, '')) || 0;
        }

        // Handle amount input formatting
        const amountDisplay = document.getElementById('amount_display');
        const amountHidden = document.getElementById('amount');
        const maxAmount = {{ $sale->balance }};

        amountDisplay.addEventListener('input', function(e) {
            // Remove non-digit characters
            let value = e.target.value.replace(/[^\d]/g, '');
            
            // Parse to number
            let numValue = parseInt(value) || 0;
            
            // Limit to max balance
            if (numValue > maxAmount) {
                numValue = maxAmount;
            }
            
            // Update hidden input with raw number
            amountHidden.value = numValue;
            
            // Format display with thousand separators
            e.target.value = numValue > 0 ? formatNumber(numValue) : '';
        });

        // Validate before submit
        document.getElementById('paymentForm').addEventListener('submit', function(e) {
            const amount = parseInt(amountHidden.value);
            if (!amount || amount <= 0) {
                e.preventDefault();
                alert('Vui lòng nhập số tiền thanh toán hợp lệ');
                amountDisplay.focus();
                return false;
            }
            if (amount > maxAmount) {
                e.preventDefault();
                alert('Số tiền thanh toán không được vượt quá số còn thiếu: ' + formatNumber(maxAmount) + ' đ');
                amountDisplay.focus();
                return false;
            }
        });

        function openPaymentModal() {
            document.getElementById('paymentModal').classList.remove('hidden');
            document.body.style.overflow = 'hidden';
        }

        function closePaymentModal() {
            document.getElementById('paymentModal').classList.add('hidden');
            document.body.style.overflow = '';
        }

        // Đóng modal khi nhấn ESC
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closePaymentModal();
            }
        });
    </script>
    @endpush
</x-app-layout>