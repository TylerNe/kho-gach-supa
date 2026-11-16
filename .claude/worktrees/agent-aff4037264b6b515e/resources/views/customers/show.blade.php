<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <div>
                <a href="{{ route('customers.index') }}" class="text-slate-400 hover:text-slate-300 text-sm mb-2 inline-block">
                    ← Quay lại danh sách
                </a>
                <h2 class="font-semibold text-xl text-slate-100 leading-tight">
                    {{ $customer->name }}
                </h2>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <!-- Customer Info Card -->
            <div class="bg-slate-800 rounded-2xl border border-slate-700 p-6 mb-6">
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                    <!-- Basic Info -->
                    <div>
                        <h3 class="text-sm font-semibold text-slate-400 mb-3">Thông tin cơ bản</h3>
                        <div class="space-y-2">
                            <div>
                                <p class="text-xs text-slate-500">Mã khách hàng</p>
                                <p class="text-sm text-slate-200 font-medium">{{ $customer->code }}</p>
                            </div>
                            @if($customer->phone)
                                <div>
                                    <p class="text-xs text-slate-500">Số điện thoại</p>
                                    <p class="text-sm text-slate-200">{{ $customer->phone }}</p>
                                </div>
                            @endif
                            @if($customer->email)
                                <div>
                                    <p class="text-xs text-slate-500">Email</p>
                                    <p class="text-sm text-slate-200">{{ $customer->email }}</p>
                                </div>
                            @endif
                        </div>
                    </div>

                    <!-- Address -->
                    @if($customer->address)
                        <div>
                            <h3 class="text-sm font-semibold text-slate-400 mb-3">Địa chỉ</h3>
                            <p class="text-sm text-slate-200">{{ $customer->address }}</p>
                        </div>
                    @endif

                    <!-- Tax & Payment Terms -->
                    <div>
                        <h3 class="text-sm font-semibold text-slate-400 mb-3">Thông tin khác</h3>
                        <div class="space-y-2">
                            @if($customer->tax_code)
                                <div>
                                    <p class="text-xs text-slate-500">Mã số thuế</p>
                                    <p class="text-sm text-slate-200">{{ $customer->tax_code }}</p>
                                </div>
                            @endif
                            @if($customer->payment_term_days)
                                <div>
                                    <p class="text-xs text-slate-500">Hạn thanh toán</p>
                                    <p class="text-sm text-slate-200">{{ $customer->payment_term_days }} ngày</p>
                                </div>
                            @endif
                            @if($customer->credit_limit)
                                <div>
                                    <p class="text-xs text-slate-500">Hạn mức công nợ</p>
                                    <p class="text-sm text-slate-200">{{ number_format($customer->credit_limit) }} đ</p>
                                </div>
                            @endif
                        </div>
                    </div>

                    <!-- Status -->
                    <div>
                        <h3 class="text-sm font-semibold text-slate-400 mb-3">Trạng thái</h3>
                        @if($customer->is_active)
                            <span class="inline-flex px-3 py-1 bg-green-500/10 text-green-400 text-sm rounded-lg">
                                ✓ Đang hoạt động
                            </span>
                        @else
                            <span class="inline-flex px-3 py-1 bg-slate-600 text-slate-400 text-sm rounded-lg">
                                Ngưng hoạt động
                            </span>
                        @endif
                    </div>
                </div>

                @if($customer->notes)
                    <div class="mt-6 pt-6 border-t border-slate-700">
                        <h3 class="text-sm font-semibold text-slate-400 mb-2">Ghi chú</h3>
                        <p class="text-sm text-slate-300">{{ $customer->notes }}</p>
                    </div>
                @endif
            </div>

            <!-- Statistics Cards -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
                <div class="bg-slate-800 rounded-xl border border-slate-700 p-5">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-sm text-slate-400">Tổng đơn hàng</span>
                        <span class="text-2xl">📦</span>
                    </div>
                    <p class="text-2xl font-bold text-slate-100">{{ $stats['total_sales'] }}</p>
                </div>

                <div class="bg-slate-800 rounded-xl border border-slate-700 p-5">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-sm text-slate-400">Tổng doanh thu</span>
                        <span class="text-2xl">💰</span>
                    </div>
                    <p class="text-2xl font-bold text-cyan-400">{{ number_format($stats['total_revenue']) }} đ</p>
                </div>

                <div class="bg-slate-800 rounded-xl border border-slate-700 p-5">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-sm text-slate-400">Đã thanh toán</span>
                        <span class="text-2xl">💵</span>
                    </div>
                    <p class="text-2xl font-bold text-green-400">{{ number_format($stats['total_paid']) }} đ</p>
                </div>

                <div class="bg-slate-800 rounded-xl border border-slate-700 p-5">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-sm text-slate-400">Còn nợ</span>
                        <span class="text-2xl">⏳</span>
                    </div>
                    <p class="text-2xl font-bold text-orange-400">{{ number_format($stats['total_balance']) }} đ</p>
                </div>
            </div>

            <!-- Sales History -->
            <div class="bg-slate-800 rounded-2xl border border-slate-700 overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-700">
                    <h3 class="text-lg font-semibold text-slate-100">Lịch sử mua hàng</h3>
                </div>

                @if($sales->count())
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead class="bg-slate-900/50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-slate-400 uppercase tracking-wider">Mã đơn</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-slate-400 uppercase tracking-wider">Ngày bán</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-slate-400 uppercase tracking-wider">Sản phẩm</th>
                                    <th class="px-6 py-3 text-right text-xs font-medium text-slate-400 uppercase tracking-wider">Tổng tiền</th>
                                    <th class="px-6 py-3 text-right text-xs font-medium text-slate-400 uppercase tracking-wider">Đã trả</th>
                                    <th class="px-6 py-3 text-right text-xs font-medium text-slate-400 uppercase tracking-wider">Còn lại</th>
                                    <th class="px-6 py-3 text-center text-xs font-medium text-slate-400 uppercase tracking-wider">Trạng thái</th>
                                    <th class="px-6 py-3 text-center text-xs font-medium text-slate-400 uppercase tracking-wider"></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-700">
                                @foreach($sales as $sale)
                                    <tr class="hover:bg-slate-700/30 transition-colors">
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <span class="text-sm font-medium text-slate-200">{{ $sale->code }}</span>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <span class="text-sm text-slate-300">{{ $sale->sold_at->format('d/m/Y') }}</span>
                                        </td>
                                        <td class="px-6 py-4">
                                            <div class="text-sm text-slate-300">
                                                @if($sale->items->count() === 1)
                                                    {{ $sale->items->first()->product->name }}
                                                @else
                                                    {{ $sale->items->count() }} sản phẩm
                                                @endif
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-right">
                                            <span class="text-sm font-medium text-slate-200">{{ number_format($sale->total) }} đ</span>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-right">
                                            <span class="text-sm text-green-400">{{ number_format($sale->paid_amount) }} đ</span>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-right">
                                            <span class="text-sm {{ $sale->balance > 0 ? 'text-orange-400 font-semibold' : 'text-slate-500' }}">
                                                {{ number_format($sale->balance) }} đ
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-center">
                                            @if($sale->status->value === 'completed')
                                                <span class="inline-flex px-2 py-1 text-xs rounded-md bg-green-500/10 text-green-400">Hoàn thành</span>
                                            @elseif($sale->status->value === 'pending')
                                                <span class="inline-flex px-2 py-1 text-xs rounded-md bg-yellow-500/10 text-yellow-400">Chờ xử lý</span>
                                            @elseif($sale->status->value === 'cancelled')
                                                <span class="inline-flex px-2 py-1 text-xs rounded-md bg-red-500/10 text-red-400">Đã hủy</span>
                                            @else
                                                <span class="inline-flex px-2 py-1 text-xs rounded-md bg-slate-600 text-slate-300">{{ $sale->status->value }}</span>
                                            @endif
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-center">
                                            <a href="{{ route('sales.show', $sale) }}" class="text-cyan-400 hover:text-cyan-300 text-sm font-medium">
                                                Chi tiết →
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    @if($sales->hasPages())
                        <div class="px-6 py-4 border-t border-slate-700">
                            {{ $sales->links() }}
                        </div>
                    @endif
                @else
                    <div class="px-6 py-16 text-center">
                        <svg class="w-16 h-16 mx-auto text-slate-600 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
                        </svg>
                        <p class="text-slate-400">Khách hàng chưa có đơn hàng nào</p>
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>