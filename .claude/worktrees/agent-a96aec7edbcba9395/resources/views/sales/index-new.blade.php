<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-xl font-semibold text-slate-900">Bán hàng</h2>
                <p class="mt-1 text-sm text-slate-500">Danh sách đơn bán và trạng thái thanh toán</p>
            </div>
            <a href="{{ route('sales.create') }}" class="inline-flex items-center gap-2 rounded-xl bg-orange-500 px-5 py-2.5 text-sm font-semibold text-white hover:bg-orange-600 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:ring-offset-2 transition-colors">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                Tạo đơn hàng
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-5 sm:px-6 lg:px-8">
            <!-- Search & Filter -->
            <form method="GET" class="flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:flex-row">
                <input name="q" value="{{ request('q') }}" placeholder="Tìm mã đơn, khách hàng, số điện thoại..." class="w-full rounded-xl border-slate-200 text-sm focus:border-orange-500 focus:ring-orange-500">
                <select name="status" class="rounded-xl border-slate-200 text-sm focus:border-orange-500 focus:ring-orange-500">
                    <option value="">Tất cả trạng thái</option>
                    @foreach(\App\Enums\SaleStatus::cases() as $status)
                        <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
                    @endforeach
                </select>
                <button class="rounded-xl bg-slate-900 px-5 py-2 text-sm font-semibold text-white hover:bg-slate-700">Lọc</button>
            </form>

            <!-- Sales Table -->
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-100 text-sm">
                        <thead class="bg-slate-50 text-left text-xs uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="px-5 py-3">Mã đơn</th>
                                <th class="px-5 py-3">Khách hàng</th>
                                <th class="px-5 py-3">Ngày bán</th>
                                <th class="px-5 py-3">Trạng thái</th>
                                <th class="px-5 py-3 text-right">Tổng tiền</th>
                                <th class="px-5 py-3 text-right">Còn nợ</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($sales as $sale)
                                <tr class="hover:bg-slate-50">
                                    <td class="px-5 py-4">
                                        <a href="{{ route('sales.show', $sale) }}" class="font-semibold text-orange-600">{{ $sale->code }}</a>
                                        <div class="text-xs text-slate-400">{{ $sale->warehouse?->name }}</div>
                                    </td>
                                    <td class="px-5 py-4 text-slate-700">
                                        {{ $sale->customer_name ?: ($sale->customer?->name ?: 'Khách lẻ') }}
                                        <div class="text-xs text-slate-400">{{ $sale->customer_phone ?: $sale->customer?->phone }}</div>
                                    </td>
                                    <td class="px-5 py-4 text-slate-600">{{ $sale->sold_at?->format('d/m/Y H:i') }}</td>
                                    <td class="px-5 py-4">
                                        @if($sale->status->value === 'draft')
                                            <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-700">{{ $sale->status->label() }}</span>
                                        @elseif($sale->status->value === 'confirmed')
                                            <span class="inline-flex items-center rounded-full bg-sky-100 px-2.5 py-0.5 text-xs font-medium text-sky-700">{{ $sale->status->label() }}</span>
                                        @elseif($sale->status->value === 'partially_delivered')
                                            <span class="inline-flex items-center rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-medium text-amber-700">{{ $sale->status->label() }}</span>
                                        @elseif($sale->status->value === 'completed')
                                            <span class="inline-flex items-center rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-medium text-emerald-700">{{ $sale->status->label() }}</span>
                                        @else
                                            <span class="inline-flex items-center rounded-full bg-rose-100 px-2.5 py-0.5 text-xs font-medium text-rose-700">{{ $sale->status->label() }}</span>
                                        @endif
                                        <div class="mt-1">
                                            @if($sale->payment_status === 'pending')
                                                <span class="inline-flex items-center text-xs text-slate-500">Chưa thanh toán</span>
                                            @elseif($sale->payment_status === 'partial')
                                                <span class="inline-flex items-center text-xs text-amber-600">Thanh toán 1 phần</span>
                                            @else
                                                <span class="inline-flex items-center text-xs text-emerald-600">Đã thanh toán</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="px-5 py-4 text-right font-medium text-slate-900">{{ number_format($sale->total, 0, ',', '.') }} đ</td>
                                    <td class="px-5 py-4 text-right">
                                        @if($sale->balance > 0)
                                            <span class="font-medium text-rose-600">{{ number_format($sale->balance, 0, ',', '.') }} đ</span>
                                        @else
                                            <span class="text-slate-400">0 đ</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-5 py-10 text-center text-slate-500">
                                        <svg class="mx-auto h-12 w-12 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                        </svg>
                                        <p class="mt-2">Chưa có đơn bán nào</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="flex items-center justify-between">
                {{ $sales->links() }}
            </div>
        </div>
    </div>
</x-app-layout>
