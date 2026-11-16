<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-xl font-semibold text-slate-900">Báo cáo thống kê</h2>
                <p class="mt-1 text-sm text-slate-500">Phân tích doanh thu, lợi nhuận và sản phẩm bán chạy</p>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-6 sm:px-6 lg:px-8">
            <!-- Period Filter -->
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <form method="GET" class="flex flex-wrap items-end gap-3">
                    <div class="flex-1 min-w-[200px]">
                        <label class="block text-sm font-medium text-slate-700">Khoảng thời gian</label>
                        <select name="period" onchange="toggleCustomDates(this.value)" class="mt-1 block w-full rounded-lg border-slate-300 focus:border-orange-500 focus:ring-orange-500">
                            <option value="week" @selected($period === 'week')>Tuần này</option>
                            <option value="month" @selected($period === 'month')>Tháng này</option>
                            <option value="year" @selected($period === 'year')>Năm nay</option>
                            <option value="custom" @selected($period === 'custom')>Tùy chỉnh</option>
                        </select>
                    </div>

                    <div id="custom-dates" class="flex gap-3 {{ $period === 'custom' ? '' : 'hidden' }}">
                        <div>
                            <label class="block text-sm font-medium text-slate-700">Từ ngày</label>
                            <input type="date" name="start" value="{{ request('start', $startDate->format('Y-m-d')) }}" class="mt-1 block rounded-lg border-slate-300 focus:border-orange-500 focus:ring-orange-500">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700">Đến ngày</label>
                            <input type="date" name="end" value="{{ request('end', $endDate->format('Y-m-d')) }}" class="mt-1 block rounded-lg border-slate-300 focus:border-orange-500 focus:ring-orange-500">
                        </div>
                    </div>

                    <button type="submit" class="rounded-lg bg-orange-500 px-5 py-2 font-semibold text-white hover:bg-orange-600">
                        Xem báo cáo
                    </button>
                </form>
            </div>

            <!-- Period Display -->
            <div class="text-center">
                <p class="text-sm text-slate-500">Báo cáo từ</p>
                <p class="mt-1 text-lg font-semibold text-slate-900">
                    {{ $startDate->format('d/m/Y') }} - {{ $endDate->format('d/m/Y') }}
                </p>
            </div>

            <!-- Sales Metrics -->
            <div>
                <h3 class="mb-3 text-lg font-semibold text-slate-900">Doanh thu bán hàng</h3>
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <p class="text-sm text-slate-500">Số đơn hàng</p>
                        <p class="mt-2 text-3xl font-bold text-slate-900">{{ number_format($salesCount) }}</p>
                        <p class="mt-1 text-xs text-slate-400">Đơn đã xác nhận</p>
                    </div>

                    <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-5 shadow-sm">
                        <p class="text-sm text-emerald-700">Tổng doanh thu</p>
                        <p class="mt-2 text-3xl font-bold text-emerald-900">{{ number_format($salesTotal, 0, ',', '.') }} đ</p>
                        <p class="mt-1 text-xs text-emerald-600">Sau thuế</p>
                    </div>

                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <p class="text-sm text-slate-500">Giá trị trước thuế</p>
                        <p class="mt-2 text-3xl font-bold text-slate-900">{{ number_format($salesSubtotal, 0, ',', '.') }} đ</p>
                        <p class="mt-1 text-xs text-slate-400">Subtotal</p>
                    </div>

                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <p class="text-sm text-slate-500">Giảm giá</p>
                        <p class="mt-2 text-3xl font-bold text-rose-600">{{ number_format($salesDiscount, 0, ',', '.') }} đ</p>
                        <p class="mt-1 text-xs text-slate-400">Discount</p>
                    </div>
                </div>
            </div>

            <!-- Payment & Profit -->
            <div>
                <h3 class="mb-3 text-lg font-semibold text-slate-900">Thu chi & Lợi nhuận</h3>
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <p class="text-sm text-slate-500">Đã thu tiền</p>
                        <p class="mt-2 text-3xl font-bold text-blue-600">{{ number_format($salesPaid, 0, ',', '.') }} đ</p>
                        <p class="mt-1 text-xs text-slate-400">Từ đơn hàng</p>
                    </div>

                    <div class="rounded-2xl border border-rose-200 bg-rose-50 p-5 shadow-sm">
                        <p class="text-sm text-rose-700">Còn nợ</p>
                        <p class="mt-2 text-3xl font-bold text-rose-900">{{ number_format($salesBalance, 0, ',', '.') }} đ</p>
                        <p class="mt-1 text-xs text-rose-600">Chưa thanh toán</p>
                    </div>

                    <div class="rounded-2xl border border-violet-200 bg-violet-50 p-5 shadow-sm">
                        <p class="text-sm text-violet-700">Lợi nhuận gộp</p>
                        <p class="mt-2 text-3xl font-bold text-violet-900">{{ number_format($grossProfit, 0, ',', '.') }} đ</p>
                        <p class="mt-1 text-xs text-violet-600">Gross Profit</p>
                    </div>

                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <p class="text-sm text-slate-500">Biên lợi nhuận</p>
                        <p class="mt-2 text-3xl font-bold text-slate-900">{{ number_format($profitMargin, 1) }}%</p>
                        <p class="mt-1 text-xs text-slate-400">Profit Margin</p>
                    </div>
                </div>
            </div>

            <!-- Cash Flow -->
            <div>
                <h3 class="mb-3 text-lg font-semibold text-slate-900">Dòng tiền</h3>
                <div class="grid gap-4 sm:grid-cols-3">
                    <div class="rounded-2xl border border-emerald-200 bg-white p-5 shadow-sm">
                        <p class="text-sm text-slate-500">Thu vào</p>
                        <p class="mt-2 text-3xl font-bold text-emerald-600">{{ number_format($paymentsIn, 0, ',', '.') }} đ</p>
                        <p class="mt-1 text-xs text-slate-400">Payments In</p>
                    </div>

                    <div class="rounded-2xl border border-rose-200 bg-white p-5 shadow-sm">
                        <p class="text-sm text-slate-500">Chi ra</p>
                        <p class="mt-2 text-3xl font-bold text-rose-600">{{ number_format($paymentsOut, 0, ',', '.') }} đ</p>
                        <p class="mt-1 text-xs text-slate-400">Payments Out</p>
                    </div>

                    <div class="rounded-2xl border border-blue-200 bg-blue-50 p-5 shadow-sm">
                        <p class="text-sm text-blue-700">Dòng tiền ròng</p>
                        <p class="mt-2 text-3xl font-bold text-blue-900">{{ number_format($netCashFlow, 0, ',', '.') }} đ</p>
                        <p class="mt-1 text-xs text-blue-600">Net Cash Flow</p>
                    </div>
                </div>
            </div>

            <!-- Chart -->
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h3 class="mb-4 text-lg font-semibold text-slate-900">Biểu đồ doanh thu</h3>
                <canvas id="salesChart" height="80"></canvas>
            </div>

            <!-- Top Products -->
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-100 bg-slate-50 px-6 py-4">
                    <h3 class="font-semibold text-slate-900">Top 10 sản phẩm bán chạy</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-100 text-sm">
                        <thead class="bg-slate-50 text-left text-xs uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="px-5 py-3">#</th>
                                <th class="px-5 py-3">Sản phẩm</th>
                                <th class="px-5 py-3">SKU</th>
                                <th class="px-5 py-3 text-right">Số lượng</th>
                                <th class="px-5 py-3 text-right">Doanh thu</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($topProducts as $index => $item)
                                <tr class="hover:bg-slate-50">
                                    <td class="px-5 py-4 font-semibold text-slate-900">{{ $index + 1 }}</td>
                                    <td class="px-5 py-4">
                                        @if($item->product)
                                            <a href="{{ route('products.show', $item->product) }}" class="font-medium text-orange-600 hover:text-orange-700">
                                                {{ $item->product->name }}
                                            </a>
                                        @else
                                            <span class="text-slate-400">(Sản phẩm đã xóa)</span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-4 text-slate-600">{{ $item->product?->sku ?? '-' }}</td>
                                    <td class="px-5 py-4 text-right font-medium text-slate-900">{{ number_format($item->total_qty, 0) }}</td>
                                    <td class="px-5 py-4 text-right font-semibold text-emerald-600">{{ number_format($item->total_revenue, 0, ',', '.') }} đ</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-5 py-12 text-center text-slate-500">
                                        Không có dữ liệu trong khoảng thời gian này
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4"></script>
    <script>
        function toggleCustomDates(value) {
            document.getElementById('custom-dates').classList.toggle('hidden', value !== 'custom');
        }

        const ctx = document.getElementById('salesChart').getContext('2d');
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: @json($chartData['labels']),
                datasets: [
                    {
                        label: 'Doanh thu',
                        data: @json($chartData['sales']),
                        borderColor: '#f97316',
                        backgroundColor: 'rgba(249, 115, 22, 0.1)',
                        tension: 0.3,
                        fill: true
                    },
                    {
                        label: 'Đã thu',
                        data: @json($chartData['payments']),
                        borderColor: '#10b981',
                        backgroundColor: 'rgba(16, 185, 129, 0.1)',
                        tension: 0.3,
                        fill: true
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                plugins: {
                    legend: {
                        position: 'top',
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return context.dataset.label + ': ' + new Intl.NumberFormat('vi-VN').format(context.parsed.y) + ' đ';
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return new Intl.NumberFormat('vi-VN', {notation: 'compact'}).format(value);
                            }
                        }
                    }
                }
            }
        });
    </script>
    @endpush
</x-app-layout>