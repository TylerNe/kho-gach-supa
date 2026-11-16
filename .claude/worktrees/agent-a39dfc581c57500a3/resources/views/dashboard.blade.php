<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Tổng quan kho hàng
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="mb-8 flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
                <div>
                    <p class="text-sm font-medium uppercase tracking-wider text-orange-600">Xin chào, {{ auth()->user()->name }}</p>
                    <h1 class="mt-1 text-3xl font-bold tracking-tight text-slate-900">Bức tranh kinh doanh hôm nay</h1>
                    <p class="mt-2 text-sm text-slate-500">Theo dõi hàng hóa, tồn kho và công nợ trong một màn hình.</p>
                </div>
                <a href="{{ route('products.create') }}" class="inline-flex items-center justify-center rounded-xl bg-orange-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-orange-700">+ Thêm sản phẩm</a>
            </div>

            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
                @foreach ([
                    ['label' => 'Sản phẩm hoạt động', 'value' => number_format($productCount), 'hint' => 'Mã hàng đang kinh doanh', 'color' => 'orange'],
                    ['label' => 'Tổng tồn kho', 'value' => number_format($stockPieces), 'hint' => 'Viên trong tất cả kho', 'color' => 'blue'],
                    ['label' => 'Bán hôm nay', 'value' => number_format($todaySales, 0, ',', '.').' đ', 'hint' => 'Doanh thu đã ghi nhận', 'color' => 'emerald'],
                    ['label' => 'Công nợ bán hàng', 'value' => number_format($outstandingBalance, 0, ',', '.').' đ', 'hint' => 'Số tiền khách còn nợ', 'color' => 'violet'],
                    ['label' => 'Sắp hết hàng', 'value' => number_format($lowStockCount), 'hint' => 'Sản phẩm dưới định mức', 'color' => 'rose'],
                ] as $stat)
                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <p class="text-sm text-slate-500">{{ $stat['label'] }}</p>
                        <p class="mt-3 text-2xl font-bold text-slate-900">{{ $stat['value'] }}</p>
                        <p class="mt-2 text-xs text-slate-400">{{ $stat['hint'] }}</p>
                    </div>
                @endforeach
            </div>

            <div class="mt-8 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                    <div>
                        <h2 class="font-semibold text-slate-900">Đơn bán gần đây</h2>
                        <p class="mt-1 text-xs text-slate-500">Các chứng từ mới nhất trong hệ thống</p>
                    </div>
                    <a href="{{ route('sales.index') }}" class="text-sm font-semibold text-orange-600 hover:text-orange-700">Xem tất cả →</a>
                </div>
                @if ($recentSales->isEmpty())
                    <div class="px-5 py-12 text-center text-sm text-slate-500">Chưa có đơn bán nào. Hãy bắt đầu bằng việc tạo chứng từ bán hàng.</div>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-100 text-sm">
                            <thead class="bg-slate-50 text-left text-xs uppercase tracking-wider text-slate-500"><tr><th class="px-5 py-3">Mã đơn</th><th class="px-5 py-3">Khách hàng</th><th class="px-5 py-3">Trạng thái</th><th class="px-5 py-3 text-right">Tổng tiền</th></tr></thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($recentSales as $sale)
                                    <tr class="hover:bg-slate-50"><td class="px-5 py-4"><a class="font-semibold text-orange-600" href="{{ route('sales.show', $sale) }}">{{ $sale->code }}</a><div class="text-xs text-slate-400">{{ $sale->sold_at?->format('d/m/Y H:i') }}</div></td><td class="px-5 py-4 text-slate-700">{{ $sale->customer_name ?: ($sale->customer?->name ?: 'Khách lẻ') }}</td><td class="px-5 py-4"><span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-600">{{ $sale->status->label() }}</span></td><td class="px-5 py-4 text-right font-semibold text-slate-900">{{ number_format($sale->total, 0, ',', '.') }} đ</td></tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
